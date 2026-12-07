<?php

namespace App\Http\Controllers\Accounting;

use App\Http\Controllers\Controller;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/**
 * Amortisasi.
 *
 * Header DBAMORTISASI (Kode, keterangan, Nilai, Tipe, Tanggal, lama, Metode, Persen) dipecah
 * menjadi `lama` baris jadwal di DBAMORTISASIDET (kode, Tanggal, Nilai, Status).
 *
 * - Tipe   : 0 = Bulan (jadwal tiap bulan), 1 = Tahun (jadwal tiap tahun).
 * - Metode : 0 / NULL = Garis Lurus, 1 = Saldo Menurun.
 * - Persen : tarif per tahun (%), hanya diisi untuk Saldo Menurun (NULL untuk Garis Lurus).
 * - Status : 0 = Belum, 1 = Tereksekusi, 2 = Batal.
 *
 * DBAMORTISASIDET tidak punya primary key maupun kolom urut. Satu baris jadwal
 * dikenali dari kode + Tanggal (unik karena jarak antarbaris selalu 1 bulan / 1 tahun).
 *
 * DBAMORTISASI.coadebet / coakredit (opsional) diisi dari DBPERKIRAAN Tipe = 1. Nama akun
 * tidak disimpan, hanya ditampilkan lewat left join DBPERKIRAAN.
 *
 * Master Amortisasi = default bulanan yang berulang tanpa batas akhir, terdiri dari:
 * - DBMASTERAMORTISASI           : satu baris per master (Kode MA+5 digit berjalan, Keterangan,
 *                                  TanggalAwal). Tidak ada COA / nominal di header.
 * - DBMASTERAMORTISASIDET        : rincian template, 1 s/d 100 baris per master, PK (Kode, Urut):
 *                                  coadebet + coakredit + Devisi + Valas + Kurs + Jumlah (mata uang
 *                                  valas) + JumlahRp (= Jumlah x Kurs, selalu dihitung server) +
 *                                  Keterangan + KetDetail. Kedua COA wajib dan harus berbeda.
 * - DBMASTERAMORTISASINONAKTIF   : riwayat nonaktif (TglNonaktif, TglAktif). TglAktif NULL = masih
 *                                  nonaktif. Status Aktif diturunkan dari ada / tidaknya periode
 *                                  terbuka, bukan disimpan sebagai flag.
 * - DBMASTERAMORTISASIEKS        : hanya bulan yang sudah tereksekusi (Status 1) atau batal (Status 2).
 *                                  PK (Kode, Tanggal).
 * - DBMASTERAMORTISASIEKSDET     : snapshot rincian yang dipakai bulan itu (nominal Eksekusi, atau
 *                                  nominal default untuk Batal). PK (Kode, Tanggal, Urut).
 * Bulan yang belum diproses TIDAK disimpan: jadwalMaster() menghitungnya saat Jadwal dibuka
 * (TanggalAwal + i bulan, addMonthsNoOverflow dari TanggalAwal) dan menyembunyikan tanggal
 * yang jatuh di periode nonaktif. Baris EKS selalu tampil walau berada di periode nonaktif.
 * Satu eksekusi / batal memproses SEMUA baris rincian bulan itu.
 *
 * Semua tanggal dikirim ke SQL Server dalam format 'Ymd' (mis. 20261105) karena hanya
 * format itu yang dibaca sama oleh tipe datetime di setting bahasa server mana pun.
 */
class AmortisasiController extends Controller
{
    // href di DBMENUWEB. Dipatok (bukan $req->path()) supaya hak akses tetap terbaca
    // dari route AJAX seperti /amortisasispadd.
    const HREF = 'amortisasi';

    const KODEMENU = '0209';

    const MAX_LAMA = 600;

    // Maksimal baris rincian COA per master.
    const MAX_BARIS_MASTER = 100;

    private function akses()
    {
        return app('App\Http\Controllers\GlobalController')->getAkses(self::KODEMENU, self::HREF);
    }

    // Hak per tombol: ISTAMBAH, ISKOREKSI, ISHAPUS, IsOtorisasi1 (eksekusi), IsBatal.
    private function punyaHak($kolom)
    {
        $akses = $this->akses();

        return $akses && $akses->HASACCESS && (int) $akses->{$kolom} === 1;
    }

    private function gagal($pesan, $status = 422)
    {
        return response()->json(['message' => $pesan], $status);
    }

    // Tanggal 'Y-m-d' dari request -> Carbon, atau null kalau tidak valid.
    private function tanggalDariInput($nilai)
    {
        $nilai = (string) $nilai;
        if (! preg_match('/^\d{4}-\d{2}-\d{2}$/', $nilai)) {
            return null;
        }
        try {
            $tgl = Carbon::createFromFormat('!Y-m-d', $nilai);
        } catch (\Exception $e) {
            return null;
        }

        return $tgl->format('Y-m-d') === $nilai ? $tgl : null;
    }

    // Rentang default: tanggal 1 bulan berjalan s/d hari ini.
    private function rentangTanggal(Request $req, $awalKey = 'tglawal', $akhirKey = 'tglakhir')
    {
        $awal = $this->tanggalDariInput($req->input($awalKey)) ?: Carbon::today()->startOfMonth();
        $akhir = $this->tanggalDariInput($req->input($akhirKey)) ?: Carbon::today();
        if ($awal->gt($akhir)) {
            $akhir = $awal->copy();
        }

        return [$awal, $akhir];
    }

    // COA opsional. Kosong -> [null, null]. Selain itu maksimal 20 karakter (lebar kolom
    // coadebet / coakredit) dan harus ada di DBPERKIRAAN dengan Tipe = 1. Yang dikembalikan
    // adalah penulisan di DBPERKIRAAN. Hasil: [kode, pesan error]; $label = 'Debet' / 'Kredit'.
    private function cekCoa($kode, $label)
    {
        $kode = trim((string) $kode);
        if ($kode === '') {
            return [null, null];
        }

        $pesan = 'COA '.$label.' tidak valid';
        if (mb_strlen($kode) > 20) {
            return [null, $pesan];
        }

        $row = DB::connection('SML')->select(
            'select Perkiraan from DBPERKIRAAN where Perkiraan = :kode and Tipe = 1', ['kode' => $kode]
        );
        if (! $row) {
            return [null, $pesan];
        }

        return [rtrim($row[0]->Perkiraan), null];
    }

    // Peta [kode perkiraan => nama] untuk sekumpulan kode, satu query per 500 kode.
    private function namaPerkiraan(array $daftarKode)
    {
        $daftarKode = array_values(array_unique(array_filter(array_map(
            fn ($k) => $k === null ? '' : rtrim((string) $k), $daftarKode
        ), fn ($k) => $k !== '')));

        $peta = [];
        foreach (array_chunk($daftarKode, 500) as $bagian) {
            $tanda = implode(',', array_fill(0, count($bagian), '?'));
            $rows = DB::connection('SML')->select(
                'select Perkiraan, Keterangan from DBPERKIRAAN where Perkiraan in ('.$tanda.')', $bagian
            );
            foreach ($rows as $r) {
                $peta[rtrim($r->Perkiraan)] = $r->Keterangan;
            }
        }

        return $peta;
    }

    // Selisih bulan kalender (tahun x 12 + bulan) antara dua tanggal; negatif bila $b sebelum $a.
    private function selisihBulan(Carbon $a, Carbon $b)
    {
        return ($b->year - $a->year) * 12 + ($b->month - $a->month);
    }

    // Apakah $tanggal adalah tanggal jadwal master: TanggalAwal + n bulan (n >= 0),
    // dihitung dari TanggalAwal dengan addMonthsNoOverflow (31 Jan -> 28 Feb -> 31 Mar).
    private function tanggalJadwalMaster(Carbon $tanggalAwal, Carbon $tanggal)
    {
        $n = $this->selisihBulan($tanggalAwal, $tanggal);
        if ($n < 0) {
            return false;
        }

        return $tanggalAwal->copy()->addMonthsNoOverflow($n)->format('Y-m-d') === $tanggal->format('Y-m-d');
    }

    // Apakah tanggal ('Y-m-d') jatuh di salah satu periode nonaktif:
    // TglNonaktif <= tanggal dan (TglAktif NULL atau tanggal < TglAktif).
    // $periode = daftar objek / array ber-key TglNonaktif dan TglAktif ('Y-m-d' atau null).
    private function dalamPeriodeNonaktif(array $periode, $ymd)
    {
        foreach ($periode as $p) {
            $p = (array) $p;
            if ($p['TglNonaktif'] <= $ymd && ($p['TglAktif'] === null || $ymd < $p['TglAktif'])) {
                return true;
            }
        }

        return false;
    }

    // Periode nonaktif satu master (untuk Eksekusi / Batal).
    private function periodeNonaktif($kode)
    {
        return DB::connection('SML')->select(
            'select convert(varchar(10), TglNonaktif, 23) as TglNonaktif,
                    convert(varchar(10), TglAktif, 23) as TglAktif
             from DBMASTERAMORTISASINONAKTIF where Kode = :kode', ['kode' => $kode]
        );
    }

    /**
     * Baris jadwal yang dibuat dari satu header.
     *
     * Tanggal baris ke-i = tanggal header + i bulan/tahun, selalu dihitung dari tanggal
     * awal (bukan dari baris sebelumnya), supaya 31 Jan -> 28 Feb -> 31 Mar tidak
     * bergeser menjadi 28 Mar.
     *
     * Nilai dihitung dalam sen sehingga jumlah semua baris persis sama dengan Nilai header:
     * - Garis Lurus (metode 0): tiap baris = floor(total / lama), sisa pembulatan masuk
     *   ke baris terakhir.
     * - Saldo Menurun (metode 1): lihat nilaiSaldoMenurun().
     * Aturan yang sama dipakai preview di amortisasi.blade.php (amBuatJadwal).
     */
    private function buatJadwal($nilai, $tipe, Carbon $tanggal, $lama, $metode = 0, $persen = null)
    {
        $totalSen = (int) round($nilai * 100);
        $perBaris = intdiv($totalSen, $lama);
        $nilaiMenurun = (int) $metode === 1 ? $this->nilaiSaldoMenurun($nilai, $tipe, $lama, $persen) : null;
        $jadwal = [];

        for ($i = 0; $i < $lama; $i++) {
            $tgl = (int) $tipe === 1
                ? $tanggal->copy()->addYearsNoOverflow($i)
                : $tanggal->copy()->addMonthsNoOverflow($i);

            if ($nilaiMenurun !== null) {
                $nilaiBaris = $nilaiMenurun[$i];
            } else {
                $sen = ($i === $lama - 1) ? $totalSen - $perBaris * ($lama - 1) : $perBaris;
                $nilaiBaris = $sen / 100;
            }

            $jadwal[] = ['tanggal' => $tgl, 'nilai' => $nilaiBaris];
        }

        return $jadwal;
    }

    /**
     * Nilai tiap baris metode Saldo Menurun (dalam sen, hasil dibagi 100).
     *
     * Persen = tarif per tahun. Tiap baris kecuali yang terakhir = sisa x persen / 1200
     * (Tipe Bulan) atau sisa x persen / 100 (Tipe Tahun), dibulatkan ke sen (half-up)
     * dan dibatasi paling besar sisa. Baris terakhir mengambil seluruh sisa, sehingga
     * jumlahnya persis sama dengan Nilai header.
     * Hitungannya bilangan bulat murni (persen dalam basis point, pembagian + sisa bagi)
     * supaya hasilnya identik dengan amBuatJadwal() di amortisasi.blade.php (BigInt).
     */
    private function nilaiSaldoMenurun($nilai, $tipe, $lama, $persen)
    {
        $p = (int) round((float) $persen * 100);
        $den = (int) $tipe === 1 ? 10000 : 120000;
        $sisa = (int) round($nilai * 100);
        $hasil = [];

        for ($i = 0; $i < $lama; $i++) {
            if ($i === $lama - 1) {
                $sen = $sisa;
            } else {
                $num = $sisa * $p;
                $sen = intdiv($num, $den);
                if (($num - $sen * $den) * 2 >= $den) {
                    $sen++;
                }
                $sen = min($sen, $sisa);
            }

            $sisa -= $sen;
            $hasil[] = $sen / 100;
        }

        return $hasil;
    }

    // Validasi isian form Tambah / Koreksi. Hasil: [data, pesan error].
    private function validasiForm(Request $req)
    {
        $keterangan = trim((string) $req->input('keterangan'));
        $nilai = round((float) $req->input('nilai'), 2);
        $tipe = (string) $req->input('tipe');
        $tanggal = $this->tanggalDariInput($req->input('tanggal'));
        $lama = filter_var($req->input('lama'), FILTER_VALIDATE_INT);
        $metode = (string) $req->input('metode');
        $persen = null;

        if ($keterangan === '') {
            return [null, 'Keterangan harus diisi'];
        }
        if (mb_strlen($keterangan) > 50) {
            return [null, 'Keterangan maksimal 50 karakter'];
        }
        if (! is_numeric($req->input('nilai')) || $nilai <= 0) {
            return [null, 'Nilai harus lebih dari 0'];
        }
        if ($tipe !== '0' && $tipe !== '1') {
            return [null, 'Tipe tidak valid'];
        }
        if (! $tanggal) {
            return [null, 'Tanggal tidak valid'];
        }
        if ($lama === false || $lama < 1 || $lama > self::MAX_LAMA) {
            return [null, 'Lama harus antara 1 dan '.self::MAX_LAMA];
        }
        if ($metode !== '0' && $metode !== '1') {
            return [null, 'Metode tidak valid'];
        }
        if ($metode === '1') {
            // Hitungan sen x basis point memakai int 64-bit; di atas batas ini bisa meluap.
            if ($nilai > 999999999999.99) {
                return [null, 'Nilai maksimal 999,999,999,999.99 untuk Saldo Menurun'];
            }
            $persenInput = $req->input('persen');
            if (! is_numeric($persenInput) || (float) $persenInput <= 0 || (float) $persenInput > 100) {
                return [null, 'Persen harus lebih dari 0 dan maksimal 100'];
            }
            $persen = round((float) $persenInput, 2);
            if ($persen <= 0) {
                return [null, 'Persen harus lebih dari 0 dan maksimal 100'];
            }
        } elseif ((int) round($nilai * 100) < $lama) {
            // Hanya Garis Lurus yang membagi rata; Saldo Menurun boleh menghasilkan baris 0.
            return [null, 'Nilai terlalu kecil untuk dibagi '.$lama.' baris'];
        }

        [$coaDebet, $pesanDebet] = $this->cekCoa($req->input('coadebet'), 'Debet');
        if ($pesanDebet) {
            return [null, $pesanDebet];
        }
        [$coaKredit, $pesanKredit] = $this->cekCoa($req->input('coakredit'), 'Kredit');
        if ($pesanKredit) {
            return [null, $pesanKredit];
        }

        return [[
            'keterangan' => $keterangan,
            'nilai' => $nilai,
            'tipe' => (int) $tipe,
            'tanggal' => $tanggal,
            'lama' => $lama,
            'metode' => (int) $metode,
            'persen' => $persen,
            'coadebet' => $coaDebet,
            'coakredit' => $coaKredit,
        ], null];
    }

    // Cache per request untuk validasi rincian master (satu query per kode yang berbeda).
    private $cacheCoaUser = [];

    private $cacheDevisi = [];

    private $cacheValas = [];

    // COA rincian master: wajib, maksimal 20 karakter, dan harus ada di DBPERKIRAAN dengan
    // Tipe = 1 DAN punya baris dbAksesPerkiraan untuk user yang login (aturan sama dengan daftar
    // listPerkiraanUser). Hasil: [kode di DBPERKIRAAN, pesan error]; $label = 'Debet' / 'Kredit'.
    private function cekCoaUser($kode, $label)
    {
        $kode = trim((string) $kode);
        if ($kode === '') {
            return [null, 'COA '.$label.' wajib diisi'];
        }

        if (! array_key_exists($kode, $this->cacheCoaUser)) {
            $hasil = false;
            if (mb_strlen($kode) <= 20) {
                $row = DB::connection('SML')->select(
                    'select distinct a.Perkiraan from dbPerkiraan a
                     left join dbAksesPerkiraan b on b.Perkiraan = a.Perkiraan
                     where a.Tipe = 1 and b.UserID = :username and a.Perkiraan = :kode', [
                        'username' => Auth::user()->username,
                        'kode' => $kode,
                    ]
                );
                $hasil = $row ? rtrim($row[0]->Perkiraan) : false;
            }
            $this->cacheCoaUser[$kode] = $hasil;
        }

        return $this->cacheCoaUser[$kode] === false
            ? [null, 'COA '.$label.' tidak valid']
            : [$this->cacheCoaUser[$kode], null];
    }

    // Devisi wajib dan harus ada di dbdevisi. Hasil: [kode devisi, pesan error].
    private function cekDevisi($devisi)
    {
        $devisi = trim((string) $devisi);
        if ($devisi === '') {
            return [null, 'Devisi wajib diisi'];
        }
        if (! array_key_exists($devisi, $this->cacheDevisi)) {
            $row = mb_strlen($devisi) > 15 ? [] : DB::connection('SML')->select(
                'select Devisi from dbdevisi where Devisi = :devisi', ['devisi' => $devisi]
            );
            $this->cacheDevisi[$devisi] = $row ? rtrim($row[0]->Devisi) : false;
        }

        return $this->cacheDevisi[$devisi] === false ? [null, 'Devisi tidak valid'] : [$this->cacheDevisi[$devisi], null];
    }

    // Valas wajib dan harus ada di DBVALAS. Hasil: [kode valas, pesan error].
    private function cekValas($valas)
    {
        $valas = trim((string) $valas);
        if ($valas === '') {
            return [null, 'Valas wajib diisi'];
        }
        if (! array_key_exists($valas, $this->cacheValas)) {
            $row = mb_strlen($valas) > 15 ? [] : DB::connection('SML')->select(
                'select KODEVLS from DBVALAS where KODEVLS = :valas', ['valas' => $valas]
            );
            $this->cacheValas[$valas] = $row ? rtrim($row[0]->KODEVLS) : false;
        }

        return $this->cacheValas[$valas] === false ? [null, 'Valas tidak valid'] : [$this->cacheValas[$valas], null];
    }

    // Angka desimal positif: harus angka, > 0, paling banyak $skala desimal dan $digitBulat digit
    // bilangan bulat. Hasil: [string dengan tepat $skala desimal, pesan error].
    private function cekDesimal($nilai, $skala, $digitBulat, $label)
    {
        $teks = trim((string) $nilai);
        if ($teks === '' || ! is_numeric($teks)) {
            return [null, $label.' harus berupa angka'];
        }
        if ((float) $teks <= 0) {
            return [null, $label.' harus lebih dari 0'];
        }
        if (! preg_match('/^\+?(\d*)(?:\.(\d*))?$/', $teks, $m)) {
            return [null, $label.' harus berupa angka'];
        }

        $bulat = ltrim($m[1], '0');
        $desimal = rtrim($m[2] ?? '', '0');
        if (strlen($desimal) > $skala) {
            return [null, $label.' maksimal '.$skala.' desimal'];
        }
        if (strlen($bulat) > $digitBulat) {
            return [null, $label.' terlalu besar'];
        }

        return [($bulat === '' ? '0' : $bulat).'.'.str_pad($desimal, $skala, '0'), null];
    }

    // Nominal numeric (string dari SQL Server / hasil cekDesimal) -> string digit tanpa titik
    // pada skala tetap, mis. ('1500.5', 2) -> '150050'.
    private function keSkala($nilai, $skala)
    {
        $teks = trim((string) $nilai);
        // Bagian bulat boleh kosong: SQL Server membuang nol di depan nilai < 1 ('.63').
        if (! preg_match('/^(\d*)(?:\.(\d*))?$/', $teks, $m)) {
            $teks = number_format(abs((float) $teks), $skala, '.', '');
            preg_match('/^(\d*)(?:\.(\d*))?$/', $teks, $m);
        }
        $digit = ltrim($m[1].str_pad(substr($m[2] ?? '', 0, $skala), $skala, '0'), '0');

        return $digit === '' ? '0' : $digit;
    }

    // Perkalian dua bilangan bulat (string digit) tanpa ekstensi bcmath.
    private function kaliDigit($a, $b)
    {
        $x = array_reverse(array_map('intval', str_split($a)));
        $y = array_reverse(array_map('intval', str_split($b)));
        $hasil = array_fill(0, count($x) + count($y), 0);
        foreach ($x as $i => $dx) {
            foreach ($y as $j => $dy) {
                $hasil[$i + $j] += $dx * $dy;
            }
        }
        $carry = 0;
        foreach ($hasil as $i => $v) {
            $v += $carry;
            $hasil[$i] = $v % 10;
            $carry = intdiv($v, 10);
        }
        $digit = ltrim(implode('', array_reverse($hasil)), '0');

        return $digit === '' ? '0' : $digit;
    }

    // Jumlah (2 desimal) x Kurs (maks 4 desimal) -> Jumlah Rp, dibulatkan half-up ke 2 desimal,
    // dihitung eksak (tanpa float). Hasil: string '0.00' atau null bila hasilnya >= 10^16
    // (tidak muat numeric(18,2)).
    private function hitungJumlahRp($jumlah, $kurs)
    {
        $j = $this->keSkala($jumlah, 2);
        $k = $this->keSkala($kurs, 4);
        $p = extension_loaded('bcmath') ? bcmul($j, $k, 0) : $this->kaliDigit($j, $k);

        // $p = jumlah x kurs pada skala 10^6. Buang 4 digit terakhir (-> sen); digit pertama yang
        // dibuang >= 5 membulatkan ke atas.
        $p = str_pad($p, 5, '0', STR_PAD_LEFT);
        $sen = ltrim(substr($p, 0, -4), '0');
        if (strlen($sen) > 18) {
            return null;
        }
        $sen = (int) $sen + ((int) substr($p, -4, 1) >= 5 ? 1 : 0);
        if ($sen >= 1000000000000000000) {
            return null;
        }

        return $this->dariSen($sen);
    }

    // Validasi header Master Amortisasi (keterangan + tanggalawal). Hasil: [data, pesan error].
    private function validasiHeaderMaster(Request $req)
    {
        $keterangan = trim((string) $req->input('keterangan'));
        $tanggalAwal = $this->tanggalDariInput($req->input('tanggalawal'));

        if ($keterangan === '') {
            return [null, 'Keterangan harus diisi'];
        }
        if (mb_strlen($keterangan) > 50) {
            return [null, 'Keterangan maksimal 50 karakter'];
        }
        if (! $tanggalAwal) {
            return [null, 'Tanggal Awal tidak valid'];
        }

        return [['keterangan' => $keterangan, 'tanggalawal' => $tanggalAwal], null];
    }

    // Validasi satu baris rincian master: {devisi, valas, kurs, jumlah, keterangan, ketdetail,
    // coadebet, coakredit}. $no = nomor baris untuk awalan pesan "Baris N: " (null = tanpa awalan).
    // Kurs dari client diterima (divalidasi, tidak diambil ulang dari DBVALAS) supaya baris lama
    // tetap memakai kurs tersimpan; Jumlah Rp SELALU dihitung server. Hasil: [baris, pesan error].
    private function validasiBarisMaster($d, $no = null)
    {
        $awalan = $no === null ? '' : 'Baris '.$no.': ';
        if (! is_array($d)) {
            return [null, $awalan.'data tidak valid'];
        }
        $ambil = fn ($kunci) => isset($d[$kunci]) && is_scalar($d[$kunci]) ? (string) $d[$kunci] : '';

        [$devisi, $pesan] = $this->cekDevisi($ambil('devisi'));
        if ($pesan) {
            return [null, $awalan.$pesan];
        }
        [$valas, $pesan] = $this->cekValas($ambil('valas'));
        if ($pesan) {
            return [null, $awalan.$pesan];
        }
        [$kurs, $pesan] = $this->cekDesimal($ambil('kurs'), 4, 14, 'Kurs');
        if ($pesan) {
            return [null, $awalan.$pesan];
        }
        [$jumlah, $pesan] = $this->cekDesimal($ambil('jumlah'), 2, 16, 'Jumlah');
        if ($pesan) {
            return [null, $awalan.$pesan];
        }
        $jumlahRp = $this->hitungJumlahRp($jumlah, $kurs);
        if ($jumlahRp === null) {
            return [null, $awalan.'Jumlah Rp terlalu besar'];
        }

        $ket = trim($ambil('keterangan'));
        if (mb_strlen($ket) > 200) {
            return [null, $awalan.'Keterangan maksimal 200 karakter'];
        }
        $ketDetail = trim($ambil('ketdetail'));
        if (mb_strlen($ketDetail) > 200) {
            return [null, $awalan.'Ket. Det maksimal 200 karakter'];
        }

        [$coaDebet, $pesan] = $this->cekCoaUser($ambil('coadebet'), 'Debet');
        if ($pesan) {
            return [null, $awalan.$pesan];
        }
        [$coaKredit, $pesan] = $this->cekCoaUser($ambil('coakredit'), 'Kredit');
        if ($pesan) {
            return [null, $awalan.$pesan];
        }
        if (strcasecmp($coaDebet, $coaKredit) === 0) {
            return [null, $awalan.'COA Debet dan Kredit tidak boleh sama'];
        }

        return [[
            'devisi' => $devisi,
            'valas' => $valas,
            'kurs' => $kurs,
            'jumlah' => $jumlah,
            'jumlahrp' => $jumlahRp,
            'keterangan' => $ket === '' ? null : $ket,
            'ketdetail' => $ketDetail === '' ? null : $ketDetail,
            'coadebet' => $coaDebet,
            'coakredit' => $coaKredit,
        ], null];
    }

    // Param bersama insert / update satu baris rincian master (DBMASTERAMORTISASIDET).
    private function paramItemMaster($kode, $urut, array $b)
    {
        return [
            'kode' => $kode,
            'urut' => $urut,
            'coadebet' => $b['coadebet'],
            'coakredit' => $b['coakredit'],
            'devisi' => $b['devisi'],
            'valas' => $b['valas'],
            'kurs' => $b['kurs'],
            'jumlah' => $b['jumlah'],
            'jumlahrp' => $b['jumlahrp'],
            'keterangan' => $b['keterangan'],
            'ketdetail' => $b['ketdetail'],
        ];
    }

    private function tulisItemMaster($kode, $urut, array $b)
    {
        DB::connection('SML')->insert(
            'insert into DBMASTERAMORTISASIDET (Kode, Urut, coadebet, coakredit, Devisi, Valas, Kurs, Jumlah, JumlahRp, Keterangan, KetDetail)
             values (:kode, :urut, :coadebet, :coakredit, :devisi, :valas, :kurs, :jumlah, :jumlahrp, :keterangan, :ketdetail)',
            $this->paramItemMaster($kode, $urut, $b)
        );
    }

    private function ubahItemMaster($kode, $urut, array $b)
    {
        return DB::connection('SML')->update(
            'update DBMASTERAMORTISASIDET set coadebet = :coadebet, coakredit = :coakredit, Devisi = :devisi,
             Valas = :valas, Kurs = :kurs, Jumlah = :jumlah, JumlahRp = :jumlahrp,
             Keterangan = :keterangan, KetDetail = :ketdetail
             where Kode = :kode and Urut = :urut',
            $this->paramItemMaster($kode, $urut, $b)
        );
    }

    // Perbarui header master yang sudah ada (di dalam transaksi, header sudah dikunci updlock).
    // Tanggal Awal terkunci setelah ada baris EKS. Hasil: pesan error, atau null bila berhasil.
    private function perbaruiHeaderMaster($kode, array $header, $tanggalAwalLama)
    {
        if ($tanggalAwalLama !== $header['tanggalawal']->format('Y-m-d') && $this->jumlahDiprosesMaster($kode) > 0) {
            return 'Sudah ada bulan yang tereksekusi / batal, Tanggal Awal tidak bisa diubah';
        }

        DB::connection('SML')->update(
            'update DBMASTERAMORTISASI set Keterangan = :keterangan, TanggalAwal = :tanggalawal where Kode = :kode', [
                'keterangan' => $header['keterangan'],
                'tanggalawal' => $header['tanggalawal']->format('Ymd'),
                'kode' => $kode,
            ]);

        return null;
    }

    // Nominal numeric(18,2) (string dari SQL Server) -> jumlah sen (int), tanpa float.
    private function keSen($nilai)
    {
        $teks = trim((string) $nilai);
        // Bagian bulat boleh kosong: SQL Server membuang nol di depan nilai < 1 ('.63').
        if (preg_match('/^(-?)(\d*)(?:\.(\d*))?$/', $teks, $m)) {
            $sen = ((int) $m[2]) * 100 + (int) str_pad(substr($m[3] ?? '', 0, 2), 2, '0');

            return $m[1] === '-' ? -$sen : $sen;
        }

        return (int) round((float) $teks * 100);
    }

    private function dariSen($sen)
    {
        $tanda = $sen < 0 ? '-' : '';
        $sen = abs($sen);

        return $tanda.intdiv($sen, 100).'.'.str_pad((string) ($sen % 100), 2, '0', STR_PAD_LEFT);
    }

    // Jumlah daftar nominal secara eksak, hasil string 2 desimal. bcadd bila ekstensi bcmath
    // aktif (tanpa batas ukuran), selain itu hitung dalam sen (int).
    private function jumlahNominal(array $nilai)
    {
        if (extension_loaded('bcmath')) {
            $total = '0.00';
            foreach ($nilai as $n) {
                $teks = trim((string) $n);
                if (! preg_match('/^-?\d+(\.\d+)?$/', $teks)) {
                    $teks = $this->dariSen($this->keSen($teks));
                }
                $total = bcadd($total, $teks, 2);
            }

            return $total;
        }

        $sen = 0;
        foreach ($nilai as $n) {
            $sen += $this->keSen($n);
        }

        return $this->dariSen($sen);
    }

    // Ringkasan satu kumpulan baris rincian (objek ber-field JumlahRp): [jumlah baris, total Rp].
    private function ringkasRincian(array $baris)
    {
        return [
            count($baris),
            $this->jumlahNominal(array_map(fn ($b) => $b->JumlahRp, $baris)),
        ];
    }

    // Rincian + nama akun / devisi. $tabel selalu konstanta dari kode ini (bukan input user):
    // DBMASTERAMORTISASIDET (template) atau DBMASTERAMORTISASIEKSDET (snapshot bulan; $ymd diisi).
    // Tidak memakai select * pada DBPERKIRAAN / dbdevisi (kolom MyID biner membuat JSON gagal).
    private function rincianMaster($tabel, $kode, $ymd = null)
    {
        $sql = 'select D.Urut, D.Devisi, DV.NamaDevisi, D.Valas, D.Kurs, D.Jumlah, D.JumlahRp,
                       D.Keterangan, D.KetDetail,
                       D.coadebet, PD.Keterangan as NamaDebet,
                       D.coakredit, PK.Keterangan as NamaKredit
                from '.$tabel.' D
                left join dbdevisi DV on DV.Devisi = D.Devisi
                left join DBPERKIRAAN PD on PD.Perkiraan = D.coadebet
                left join DBPERKIRAAN PK on PK.Perkiraan = D.coakredit
                where D.Kode = :kode';
        $param = ['kode' => $kode];
        if ($ymd !== null) {
            $sql .= ' and D.Tanggal = :tanggal';
            $param['tanggal'] = $ymd;
        }

        return DB::connection('SML')->select($sql.' order by D.Urut', $param);
    }

    private function simpanJadwal($kode, array $data)
    {
        $jadwal = $this->buatJadwal(
            $data['nilai'], $data['tipe'], $data['tanggal'], $data['lama'], $data['metode'], $data['persen']
        );

        foreach ($jadwal as $baris) {
            DB::connection('SML')->insert(
                'insert into DBAMORTISASIDET (kode, Tanggal, Nilai, Status) values (:kode, :tanggal, :nilai, 0)',
                ['kode' => $kode, 'tanggal' => $baris['tanggal']->format('Ymd'), 'nilai' => $baris['nilai']]
            );
        }
    }

    // Kode baru: AM + nomor urut 5 digit berjalan terus tanpa tahun / bulan (AM00001, AM00002, ...).
    // Dipanggil di dalam transaksi; UPDLOCK + HOLDLOCK mencegah dua user mendapat nomor sama.
    private function kodeBaru()
    {
        return $this->nomorKode('DBAMORTISASI', 'AM', 'Nomor amortisasi');
    }

    // Kode master: MA + nomor urut 5 digit berjalan terus (MA00001, MA00002, ...).
    private function kodeBaruMaster()
    {
        return $this->nomorKode('DBMASTERAMORTISASI', 'MA', 'Nomor master amortisasi');
    }

    // Pembuat kode bersama. $tabel dan $awalan selalu konstanta dari kode ini (bukan input user).
    // Hanya kode berformat baru (awalan + 5 digit) yang dihitung, kode lama berformat lain diabaikan.
    // Lebarnya tetap, jadi max() secara leksikografis sama dengan max() numerik.
    private function nomorKode($tabel, $awalan, $namaNomor)
    {
        $row = DB::connection('SML')->select(
            'select max(Kode) as kode from '.$tabel.' with (updlock, holdlock)
             where Kode like \''.$awalan.'[0-9][0-9][0-9][0-9][0-9]\' and len(Kode) = '.(strlen($awalan) + 5)
        );

        $terakhir = $row[0]->kode ?? null;
        $urut = $terakhir ? ((int) substr($terakhir, strlen($awalan))) + 1 : 1;

        if ($urut > 99999) {
            throw new \RuntimeException($namaNomor.' sudah penuh');
        }

        return $awalan.str_pad((string) $urut, 5, '0', STR_PAD_LEFT);
    }

    // Jumlah baris jadwal yang sudah tidak Belum (tereksekusi / batal).
    private function jumlahDiproses($kode)
    {
        $row = DB::connection('SML')->select(
            'select count(*) as n from DBAMORTISASIDET where kode = :kode and isnull(Status, 0) <> 0',
            ['kode' => $kode]
        );

        return (int) $row[0]->n;
    }

    public function index(Request $req)
    {
        $akses = $this->akses();
        if (! $akses || ! $akses->HASACCESS) {
            return redirect('/home');
        }

        $periode = app('App\Http\Controllers\GlobalController')->getPeriode();
        $menul0 = app('App\Http\Controllers\NewMenuController')->getMenuL0(5);

        // Devisi untuk dropdown form Master. Tidak memakai select * (dbdevisi punya kolom MyID).
        $devisi = DB::connection('SML')->select('select Devisi, NamaDevisi from dbdevisi order by Devisi');

        return view('accounting.amortisasi', [
            'menul0' => $menul0,
            'periode' => $periode,
            'akses' => $akses,
            'devisi' => $devisi,
            'tglAwal' => date('Y-m-01', mktime(0, 0, 0, (int) $periode->bulan, 1, (int) $periode->tahun)),
            'tglAkhir' => date('Y-m-t', mktime(0, 0, 0, (int) $periode->bulan, 1, (int) $periode->tahun)),
        ]);
    }

    // Tab "Daftar Amortisasi": header pada rentang DBAMORTISASI.Tanggal + progres jadwalnya.
    public function loadAll(Request $req)
    {
        [$awal, $akhir] = $this->rentangTanggal($req);

        return DB::connection('SML')->select('
            select A.Kode, A.keterangan as Keterangan, A.Nilai, isnull(A.Tipe, 0) as Tipe,
                   convert(varchar(10), A.Tanggal, 23) as Tanggal, A.lama as Lama,
                   isnull(A.Metode, 0) as Metode, A.Persen,
                   A.coadebet, PD.Keterangan as NamaDebet,
                   A.coakredit, PK.Keterangan as NamaKredit,
                   isnull(D.JmlJadwal, 0) as JmlJadwal,
                   isnull(D.JmlEksekusi, 0) as JmlEksekusi,
                   isnull(D.JmlBatal, 0) as JmlBatal
            from DBAMORTISASI A
            left join DBPERKIRAAN PD on PD.Perkiraan = A.coadebet
            left join DBPERKIRAAN PK on PK.Perkiraan = A.coakredit
            left join (
                select kode, count(*) as JmlJadwal,
                       sum(case when Status = 1 then 1 else 0 end) as JmlEksekusi,
                       sum(case when Status = 2 then 1 else 0 end) as JmlBatal
                from DBAMORTISASIDET
                group by kode
            ) D on D.kode = A.Kode
            where A.Tanggal >= :awal and A.Tanggal < dateadd(day, 1, cast(:akhir as datetime))
            order by A.Tanggal desc, A.Kode desc', [
            'awal' => $awal->format('Ymd'),
            'akhir' => $akhir->format('Ymd'),
        ]);
    }

    // Tab "Jadwal Amortisasi": baris jadwal (semua status) pada rentang DBAMORTISASIDET.Tanggal.
    // Sisa = nilai buku rencana setelah baris ini (Nilai header - jumlah baris s/d tanggal ini).
    // Dihitung dari seluruh jadwal kode itu dan mengabaikan Status (Batal tetap dihitung).
    // Subquery berkorelasi karena SQL Server 2008 R2 tidak punya SUM() OVER (ORDER BY).
    // Baris Daftar (Jenis 'A') digabung dengan baris master (Jenis 'M', jadwalMaster()),
    // lalu diurutkan Tanggal, Kode. Baris Daftar membawa Nilai (Rp).
    public function loadDetail(Request $req)
    {
        [$awal, $akhir] = $this->rentangTanggal($req);

        $baris = array_merge($this->jadwalDaftar($awal, $akhir), $this->jadwalMaster($awal, $akhir));
        usort($baris, function ($a, $b) {
            return strcmp($a->Tanggal, $b->Tanggal) ?: strcmp((string) $a->Kode, (string) $b->Kode);
        });

        return $baris;
    }

    // Baris Daftar (Jenis 'A') pada rentang [awal, akhir]. $hanyaBelum = true membatasi ke
    // Status 0 (dipakai preview Eksekusi Bulan Ini); selain itu semua status (Jadwal).
    private function jadwalDaftar(Carbon $awal, Carbon $akhir, $hanyaBelum = false)
    {
        return DB::connection('SML')->select('
            select D.kode as Kode, A.keterangan as Keterangan,
                   convert(varchar(10), D.Tanggal, 23) as Tanggal, D.Nilai,
                   A.coadebet, PD.Keterangan as NamaDebet,
                   A.coakredit, PK.Keterangan as NamaKredit,
                   A.Nilai - (select sum(X.Nilai) from DBAMORTISASIDET X
                              where X.kode = D.kode and X.Tanggal <= D.Tanggal) as Sisa,
                   isnull(D.Status, 0) as Status,
                   \'A\' as Jenis
            from DBAMORTISASIDET D
            left join DBAMORTISASI A on A.Kode = D.kode
            left join DBPERKIRAAN PD on PD.Perkiraan = A.coadebet
            left join DBPERKIRAAN PK on PK.Perkiraan = A.coakredit
            where D.Tanggal >= :awal and D.Tanggal < dateadd(day, 1, cast(:akhir as datetime))'
            .($hanyaBelum ? ' and isnull(D.Status, 0) = 0' : ''), [
                'awal' => $awal->format('Ymd'),
                'akhir' => $akhir->format('Ymd'),
            ]);
    }

    /**
     * Baris jadwal semua master pada rentang [awal, akhir] (tidak menulis apa pun).
     *
     * Per master: tanggal ke-i = TanggalAwal + i bulan (addMonthsNoOverflow, selalu dari
     * TanggalAwal), mulai dari bulan sebelum $awal supaya tidak berputar dari i = 0 untuk
     * master lama, berhenti setelah $akhir. Untuk tiap tanggal:
     * - ada baris DBMASTERAMORTISASIEKS -> pakai Status + snapshot DBMASTERAMORTISASIEKSDET
     *   (tetap tampil walau berada di periode nonaktif);
     * - selain itu, di dalam periode nonaktif mana pun -> dilewati;
     * - selain itu -> rincian DBMASTERAMORTISASIDET saat ini, Status 0 (Belum).
     * Satu baris per master per bulan: JmlCoa = jumlah baris rincian, Nilai =
     * total rincian, COA + nama hanya diisi bila JmlCoa = 1. Key baris sama dengan baris Daftar
     * di loadDetail(); Sisa selalu null.
     */
    private function jadwalMaster(Carbon $awal, Carbon $akhir)
    {
        $db = DB::connection('SML');

        $master = $db->select('
            select Kode, keterangan as Keterangan,
                   convert(varchar(10), TanggalAwal, 23) as TanggalAwal
            from DBMASTERAMORTISASI
            where TanggalAwal < dateadd(day, 1, cast(:akhir as datetime))
            order by Kode', ['akhir' => $akhir->format('Ymd')]);

        if (! $master) {
            return [];
        }

        $nonaktif = [];
        $rows = $db->select('
            select Kode, convert(varchar(10), TglNonaktif, 23) as TglNonaktif,
                   convert(varchar(10), TglAktif, 23) as TglAktif
            from DBMASTERAMORTISASINONAKTIF');
        foreach ($rows as $r) {
            $nonaktif[$r->Kode][] = $r;
        }

        // Rincian template saat ini, per Kode.
        $rincian = [];
        $rows = $db->select('
            select Kode, Urut, coadebet, coakredit, isnull(JumlahRp, 0) as JumlahRp
            from DBMASTERAMORTISASIDET
            order by Kode, Urut');
        foreach ($rows as $r) {
            $rincian[$r->Kode][] = $r;
        }

        $paramRentang = [
            'awal' => $awal->format('Ymd'),
            'akhir' => $akhir->format('Ymd'),
        ];

        // Bulan yang sudah diproses: key Kode|Y-m-d.
        $eks = [];
        $rows = $db->select('
            select Kode, convert(varchar(10), Tanggal, 23) as Tanggal, Status
            from DBMASTERAMORTISASIEKS
            where Tanggal >= :awal and Tanggal < dateadd(day, 1, cast(:akhir as datetime))', $paramRentang);
        foreach ($rows as $r) {
            $eks[$r->Kode.'|'.$r->Tanggal] = $r;
        }

        // Snapshot rincian bulan yang sudah diproses: key Kode|Y-m-d.
        $eksDet = [];
        $rows = $db->select('
            select Kode, convert(varchar(10), Tanggal, 23) as Tanggal, Urut,
                   coadebet, coakredit, isnull(JumlahRp, 0) as JumlahRp
            from DBMASTERAMORTISASIEKSDET
            where Tanggal >= :awal and Tanggal < dateadd(day, 1, cast(:akhir as datetime))
            order by Kode, Tanggal, Urut', $paramRentang);
        foreach ($rows as $r) {
            $eksDet[$r->Kode.'|'.$r->Tanggal][] = $r;
        }

        $awalYmd = $awal->format('Y-m-d');
        $akhirYmd = $akhir->format('Y-m-d');
        $hasil = [];

        foreach ($master as $m) {
            $tanggalAwal = $this->tanggalDariInput($m->TanggalAwal);
            if (! $tanggalAwal) {
                continue;
            }
            $periode = $nonaktif[$m->Kode] ?? [];
            $rincianSaatIni = $rincian[$m->Kode] ?? [];
            $ringkasSaatIni = null;

            for ($i = max(0, $this->selisihBulan($tanggalAwal, $awal) - 1); ; $i++) {
                $ymd = $tanggalAwal->copy()->addMonthsNoOverflow($i)->format('Y-m-d');
                if ($ymd > $akhirYmd) {
                    break;
                }
                if ($ymd < $awalYmd) {
                    continue;
                }

                $e = $eks[$m->Kode.'|'.$ymd] ?? null;
                if ($e) {
                    $status = (int) $e->Status;
                    $baris = $eksDet[$m->Kode.'|'.$ymd] ?? [];
                    $ringkas = $this->ringkasRincian($baris);
                } elseif ($this->dalamPeriodeNonaktif($periode, $ymd)) {
                    continue;
                } else {
                    $status = 0;
                    $baris = $rincianSaatIni;
                    $ringkasSaatIni ??= $this->ringkasRincian($rincianSaatIni);
                    $ringkas = $ringkasSaatIni;
                }

                [$jmlCoa, $total] = $ringkas;
                $satu = $jmlCoa === 1 ? $baris[0] : null;

                $hasil[] = (object) [
                    'Jenis' => 'M',
                    'Kode' => $m->Kode,
                    'Keterangan' => $m->Keterangan,
                    'Tanggal' => $ymd,
                    'JmlCoa' => $jmlCoa,
                    'coadebet' => $satu ? $satu->coadebet : null,
                    'NamaDebet' => null,
                    'coakredit' => $satu ? $satu->coakredit : null,
                    'NamaKredit' => null,
                    'Nilai' => $total,
                    'Sisa' => null,
                    'Status' => $status,
                ];
            }
        }

        // Nama COA: satu query untuk semua kode yang dipakai (hanya baris dengan 1 COA).
        $kodeCoa = [];
        foreach ($hasil as $h) {
            $kodeCoa[] = $h->coadebet;
            $kodeCoa[] = $h->coakredit;
        }
        $nama = $this->namaPerkiraan($kodeCoa);
        foreach ($hasil as $h) {
            $h->NamaDebet = $h->coadebet === null ? null : ($nama[rtrim((string) $h->coadebet)] ?? null);
            $h->NamaKredit = $h->coakredit === null ? null : ($nama[rtrim((string) $h->coakredit)] ?? null);
        }

        return $hasil;
    }

    // Daftar perkiraan untuk picker COA. Tidak memakai select * karena DBPERKIRAAN punya
    // kolom MyID (timestamp, biner) yang membuat JSON gagal di-encode.
    public function listPerkiraan(Request $req)
    {
        return DB::connection('SML')->select(
            'select Perkiraan, Keterangan, Simbol from DBPERKIRAAN where Tipe = 1 order by Perkiraan'
        );
    }

    // Daftar perkiraan untuk picker COA rincian master: hanya perkiraan Tipe = 1 yang punya akses
    // user yang login (dbAksesPerkiraan), sama seperti MemorialKoreksiController::listPerkiraan.
    public function listPerkiraanUser(Request $req)
    {
        return DB::connection('SML')->select(
            'select distinct a.Perkiraan, a.Keterangan, a.Simbol from dbPerkiraan a
             left join dbAksesPerkiraan b on b.Perkiraan = a.Perkiraan
             where a.Tipe = 1 and b.UserID = :username
             order by a.Perkiraan', ['username' => Auth::user()->username]
        );
    }

    // Daftar valas untuk dropdown form Master (KURS = kurs default valas).
    public function listValas(Request $req)
    {
        return DB::connection('SML')->select(
            'select KODEVLS, NAMAVLS, KURS from DBVALAS order by KODEVLS'
        );
    }

    // Satu header + seluruh jadwalnya (untuk form Koreksi).
    public function spDetail(Request $req)
    {
        $header = DB::connection('SML')->select('
            select A.Kode, A.keterangan as Keterangan, A.Nilai, isnull(A.Tipe, 0) as Tipe,
                   convert(varchar(10), A.Tanggal, 23) as Tanggal, A.lama as Lama,
                   isnull(A.Metode, 0) as Metode, A.Persen,
                   A.coadebet, PD.Keterangan as NamaDebet,
                   A.coakredit, PK.Keterangan as NamaKredit
            from DBAMORTISASI A
            left join DBPERKIRAAN PD on PD.Perkiraan = A.coadebet
            left join DBPERKIRAAN PK on PK.Perkiraan = A.coakredit
            where A.Kode = :kode', ['kode' => $req->input('kode')]);

        if (! $header) {
            return $this->gagal('Data amortisasi tidak ditemukan', 404);
        }

        $detail = DB::connection('SML')->select('
            select convert(varchar(10), Tanggal, 23) as Tanggal, Nilai, isnull(Status, 0) as Status
            from DBAMORTISASIDET where kode = :kode order by Tanggal', ['kode' => $req->input('kode')]);

        return ['header' => $header[0], 'detail' => $detail];
    }

    public function spAdd(Request $req)
    {
        if (! $this->punyaHak('ISTAMBAH')) {
            return $this->gagal('Anda tidak punya hak tambah', 403);
        }

        [$data, $pesan] = $this->validasiForm($req);
        if ($pesan) {
            return $this->gagal($pesan);
        }

        try {
            $kode = DB::connection('SML')->transaction(function () use ($data) {
                $kode = $this->kodeBaru();

                DB::connection('SML')->insert(
                    'insert into DBAMORTISASI (Kode, keterangan, Nilai, Tipe, Tanggal, lama, Metode, Persen, coadebet, coakredit)
                     values (:kode, :keterangan, :nilai, :tipe, :tanggal, :lama, :metode, :persen, :coadebet, :coakredit)', [
                        'kode' => $kode,
                        'keterangan' => $data['keterangan'],
                        'nilai' => $data['nilai'],
                        'tipe' => $data['tipe'],
                        'tanggal' => $data['tanggal']->format('Ymd'),
                        'lama' => $data['lama'],
                        'metode' => $data['metode'],
                        'persen' => $data['persen'],
                        'coadebet' => $data['coadebet'],
                        'coakredit' => $data['coakredit'],
                    ]);

                $this->simpanJadwal($kode, $data);

                return $kode;
            });
        } catch (\RuntimeException $e) {
            return $this->gagal($e->getMessage());
        }

        return ['ok' => 1, 'kode' => $kode];
    }

    // Koreksi: hanya boleh selama semua jadwal masih Belum. Jadwal lama dihapus dan
    // dibuat ulang dari isian baru. Kode tidak berubah walaupun bulan tanggalnya berubah.
    public function spEdit(Request $req)
    {
        if (! $this->punyaHak('ISKOREKSI')) {
            return $this->gagal('Anda tidak punya hak koreksi', 403);
        }

        $kode = (string) $req->input('kode');

        [$data, $pesan] = $this->validasiForm($req);
        if ($pesan) {
            return $this->gagal($pesan);
        }

        return DB::connection('SML')->transaction(function () use ($kode, $data) {
            $ada = DB::connection('SML')->select(
                'select Kode from DBAMORTISASI with (updlock) where Kode = :kode', ['kode' => $kode]
            );
            if (! $ada) {
                return $this->gagal('Data amortisasi tidak ditemukan', 404);
            }
            if ($this->jumlahDiproses($kode) > 0) {
                return $this->gagal('Sudah ada jadwal yang tereksekusi / batal, tidak bisa dikoreksi');
            }

            DB::connection('SML')->update(
                'update DBAMORTISASI set keterangan = :keterangan, Nilai = :nilai, Tipe = :tipe,
                 Tanggal = :tanggal, lama = :lama, Metode = :metode, Persen = :persen,
                 coadebet = :coadebet, coakredit = :coakredit
                 where Kode = :kode', [
                    'keterangan' => $data['keterangan'],
                    'nilai' => $data['nilai'],
                    'tipe' => $data['tipe'],
                    'tanggal' => $data['tanggal']->format('Ymd'),
                    'lama' => $data['lama'],
                    'metode' => $data['metode'],
                    'persen' => $data['persen'],
                    'coadebet' => $data['coadebet'],
                    'coakredit' => $data['coakredit'],
                    'kode' => $kode,
                ]);

            DB::connection('SML')->delete('delete from DBAMORTISASIDET where kode = :kode', ['kode' => $kode]);
            $this->simpanJadwal($kode, $data);

            return ['ok' => 1, 'kode' => $kode];
        });
    }

    public function spDelete(Request $req)
    {
        if (! $this->punyaHak('ISHAPUS')) {
            return $this->gagal('Anda tidak punya hak hapus', 403);
        }

        $kode = (string) $req->input('kode');

        return DB::connection('SML')->transaction(function () use ($kode) {
            $ada = DB::connection('SML')->select(
                'select Kode from DBAMORTISASI with (updlock) where Kode = :kode', ['kode' => $kode]
            );
            if (! $ada) {
                return $this->gagal('Data amortisasi tidak ditemukan', 404);
            }
            if ($this->jumlahDiproses($kode) > 0) {
                return $this->gagal('Sudah ada jadwal yang tereksekusi / batal, tidak bisa dihapus');
            }

            DB::connection('SML')->delete('delete from DBAMORTISASIDET where kode = :kode', ['kode' => $kode]);
            DB::connection('SML')->delete('delete from DBAMORTISASI where Kode = :kode', ['kode' => $kode]);

            return ['ok' => 1];
        });
    }

    // Tombol centang: satu baris jadwal Belum -> Tereksekusi.
    public function spEksekusi(Request $req)
    {
        if (! $this->punyaHak('IsOtorisasi1')) {
            return $this->gagal('Anda tidak punya hak eksekusi', 403);
        }

        $tanggal = $this->tanggalDariInput($req->input('tanggal'));
        if (! $tanggal) {
            return $this->gagal('Tanggal tidak valid');
        }

        $n = $this->eksekusiDaftar((string) $req->input('kode'), $tanggal);

        if ($n === 0) {
            return $this->gagal('Jadwal sudah tidak berstatus Belum. Data dimuat ulang.');
        }

        return ['ok' => 1, 'jumlah' => $n];
    }

    // Satu baris jadwal Daftar Belum -> Tereksekusi. Satu UPDATE bersyarat (Status Belum),
    // jadi sekaligus pengecekan dan penguncian baris. Hasil: jumlah baris berubah (0 = sudah
    // bukan Belum / tidak ada). Dipakai spEksekusi dan spEksekusiBulan.
    private function eksekusiDaftar($kode, Carbon $tanggal)
    {
        return DB::connection('SML')->update(
            'update DBAMORTISASIDET set Status = 1
             where kode = :kode and Tanggal = :tanggal and isnull(Status, 0) = 0', [
                'kode' => $kode,
                'tanggal' => $tanggal->format('Ymd'),
            ]);
    }

    // Tombol silang: baris Belum -> Batal. mode 'satu' = baris ini saja,
    // mode 'sisa' = baris ini dan semua baris sesudahnya pada kode yang sama.
    // Baris yang sudah tereksekusi tidak pernah ikut berubah.
    public function spBatal(Request $req)
    {
        if (! $this->punyaHak('IsBatal')) {
            return $this->gagal('Anda tidak punya hak batal', 403);
        }

        $tanggal = $this->tanggalDariInput($req->input('tanggal'));
        if (! $tanggal) {
            return $this->gagal('Tanggal tidak valid');
        }

        $mode = $req->input('mode') === 'sisa' ? 'sisa' : 'satu';
        $operator = $mode === 'sisa' ? '>=' : '=';

        $n = DB::connection('SML')->update(
            "update DBAMORTISASIDET set Status = 2
             where kode = :kode and Tanggal {$operator} :tanggal and isnull(Status, 0) = 0", [
                'kode' => (string) $req->input('kode'),
                'tanggal' => $tanggal->format('Ymd'),
            ]);

        if ($n === 0) {
            return $this->gagal('Tidak ada jadwal Belum yang bisa dibatalkan. Data dimuat ulang.');
        }

        return ['ok' => 1, 'jumlah' => $n];
    }

    // Tombol batalkan proses: satu baris jadwal Daftar Tereksekusi / Batal -> Belum. Satu UPDATE
    // bersyarat (Status 1 atau 2) sekaligus pengecekan dan penguncian baris. Tiap bulan bisa
    // dikembalikan sendiri-sendiri, urutannya bebas. Setelah semua baris Belum, Koreksi / Hapus
    // header terbuka lagi.
    public function spBatalProses(Request $req)
    {
        if (! $this->punyaHak('IsOtorisasi1')) {
            return $this->gagal('Anda tidak punya hak eksekusi', 403);
        }

        $tanggal = $this->tanggalDariInput($req->input('tanggal'));
        if (! $tanggal) {
            return $this->gagal('Tanggal tidak valid');
        }

        $n = DB::connection('SML')->transaction(function () use ($req, $tanggal) {
            return DB::connection('SML')->update(
                'update DBAMORTISASIDET set Status = 0
                 where kode = :kode and Tanggal = :tanggal and isnull(Status, 0) in (1, 2)', [
                    'kode' => (string) $req->input('kode'),
                    'tanggal' => $tanggal->format('Ymd'),
                ]);
        });

        if ($n === 0) {
            return $this->gagal('Jadwal tidak ditemukan atau masih Belum. Data dimuat ulang.');
        }

        return ['ok' => true];
    }

    /* ======================================================================
     * Master Amortisasi
     * ====================================================================== */

    // Jumlah bulan master yang sudah diproses (baris DBMASTERAMORTISASIEKS, Status 1 atau 2).
    private function jumlahDiprosesMaster($kode)
    {
        $row = DB::connection('SML')->select(
            'select count(*) as n from DBMASTERAMORTISASIEKS where Kode = :kode', ['kode' => $kode]
        );

        return (int) $row[0]->n;
    }

    // Tab "Master Amortisasi": semua master. Aktif = tidak ada periode nonaktif yang terbuka
    // (TglAktif NULL); TglNonaktif = tanggal mulai periode terbuka itu (null bila aktif).
    // JmlCoa / Total (jumlah JumlahRp, Rp) = ringkasan rincian template (DBMASTERAMORTISASIDET).
    public function loadMaster(Request $req)
    {
        return DB::connection('SML')->select('
            select M.Kode, M.keterangan as Keterangan,
                   convert(varchar(10), M.TanggalAwal, 23) as TanggalAwal,
                   isnull(L.JmlCoa, 0) as JmlCoa,
                   isnull(L.Total, 0) as Total,
                   case when N.Kode is null then 1 else 0 end as Aktif,
                   N.TglNonaktif,
                   isnull(D.JmlEksekusi, 0) as JmlEksekusi,
                   isnull(D.JmlBatal, 0) as JmlBatal
            from DBMASTERAMORTISASI M
            left join (
                select Kode, count(*) as JmlCoa,
                       sum(isnull(JumlahRp, 0)) as Total
                from DBMASTERAMORTISASIDET
                group by Kode
            ) L on L.Kode = M.Kode
            left join (
                select Kode, convert(varchar(10), max(TglNonaktif), 23) as TglNonaktif
                from DBMASTERAMORTISASINONAKTIF
                where TglAktif is null
                group by Kode
            ) N on N.Kode = M.Kode
            left join (
                select Kode,
                       sum(case when Status = 1 then 1 else 0 end) as JmlEksekusi,
                       sum(case when Status = 2 then 1 else 0 end) as JmlBatal
                from DBMASTERAMORTISASIEKS
                group by Kode
            ) D on D.Kode = M.Kode
            order by M.Kode desc');
    }

    // Satu master + rincian COA-nya (untuk form Koreksi). JmlDiproses > 0 = Tanggal Awal terkunci.
    public function spDetailMaster(Request $req)
    {
        $kode = (string) $req->input('kode');

        $header = DB::connection('SML')->select('
            select Kode, keterangan as Keterangan,
                   convert(varchar(10), TanggalAwal, 23) as TanggalAwal
            from DBMASTERAMORTISASI
            where Kode = :kode', ['kode' => $kode]);

        if (! $header) {
            return $this->gagal('Data master amortisasi tidak ditemukan', 404);
        }

        return [
            'header' => $header[0],
            'detail' => $this->rincianMaster('DBMASTERAMORTISASIDET', $kode),
            'JmlDiproses' => $this->jumlahDiprosesMaster($kode),
        ];
    }

    // Rincian satu bulan master (untuk modal Eksekusi / Rincian). Bulan yang sudah diproses
    // -> snapshot DBMASTERAMORTISASIEKSDET + Status-nya. Bulan Belum -> rincian template saat
    // ini (Status 0), setelah tanggalnya dicek sebagai tanggal jadwal yang tidak nonaktif.
    public function spDetailBulanMaster(Request $req)
    {
        $kode = (string) $req->input('kode');
        $mentah = (string) $req->input('tanggal');
        if (preg_match('/^\d{8}$/', $mentah)) {
            $mentah = substr($mentah, 0, 4).'-'.substr($mentah, 4, 2).'-'.substr($mentah, 6, 2);
        }
        $tanggal = $this->tanggalDariInput($mentah);
        if (! $tanggal) {
            return $this->gagal('Tanggal tidak valid');
        }
        $ymd = $tanggal->format('Ymd');

        $master = DB::connection('SML')->select(
            'select keterangan as Keterangan, convert(varchar(10), TanggalAwal, 23) as TanggalAwal
             from DBMASTERAMORTISASI where Kode = :kode', ['kode' => $kode]
        );
        if (! $master) {
            return $this->gagal('Data master amortisasi tidak ditemukan', 404);
        }
        $master = $master[0];

        $eks = DB::connection('SML')->select(
            'select Status from DBMASTERAMORTISASIEKS where Kode = :kode and Tanggal = :tanggal',
            ['kode' => $kode, 'tanggal' => $ymd]
        );
        if ($eks) {
            return [
                'Kode' => $kode,
                'Keterangan' => $master->Keterangan,
                'Tanggal' => $tanggal->format('Y-m-d'),
                'Status' => (int) $eks[0]->Status,
                'detail' => $this->rincianMaster('DBMASTERAMORTISASIEKSDET', $kode, $ymd),
            ];
        }

        $tanggalAwal = $this->tanggalDariInput($master->TanggalAwal);
        if (! $tanggalAwal || ! $this->tanggalJadwalMaster($tanggalAwal, $tanggal)) {
            return $this->gagal('Tanggal bukan jadwal master ini');
        }
        if ($this->dalamPeriodeNonaktif($this->periodeNonaktif($kode), $tanggal->format('Y-m-d'))) {
            return $this->gagal('Master nonaktif pada tanggal ini. Data dimuat ulang.');
        }

        return [
            'Kode' => $kode,
            'Keterangan' => $master->Keterangan,
            'Tanggal' => $tanggal->format('Y-m-d'),
            'Status' => 0,
            'detail' => $this->rincianMaster('DBMASTERAMORTISASIDET', $kode),
        ];
    }

    // Simpan SATU item rincian master (seperti Memorial/Koreksi, tiap item langsung ke DB) beserta
    // header (Keterangan, Tanggal Awal). kode kosong = master baru: kode baru + header + item Urut 1.
    // urut kosong = item baru (Urut = max + 1, tanpa renumber); urut terisi = ubah item itu.
    // Tanggal Awal terkunci setelah ada baris EKS. Hasil: {ok, kode, urut}.
    public function spSimpanItemMaster(Request $req)
    {
        $kode = trim((string) $req->input('kode'));
        $baru = $kode === '';
        if (! $this->punyaHak($baru ? 'ISTAMBAH' : 'ISKOREKSI')) {
            return $this->gagal($baru ? 'Anda tidak punya hak tambah' : 'Anda tidak punya hak koreksi', 403);
        }

        [$header, $pesan] = $this->validasiHeaderMaster($req);
        if ($pesan) {
            return $this->gagal($pesan);
        }
        [$baris, $pesan] = $this->validasiBarisMaster($req->input('item'));
        if ($pesan) {
            return $this->gagal($pesan);
        }

        $urut = null;
        $urutMentah = trim((string) $req->input('urut'));
        if ($urutMentah !== '') {
            $urut = filter_var($urutMentah, FILTER_VALIDATE_INT);
            if ($urut === false || $urut < 1 || $baru) {
                return $this->gagal('Urut tidak valid');
            }
        }

        try {
            return DB::connection('SML')->transaction(function () use ($kode, $baru, $header, $baris, $urut) {
                if ($baru) {
                    $kode = $this->kodeBaruMaster();

                    DB::connection('SML')->insert(
                        'insert into DBMASTERAMORTISASI (Kode, Keterangan, TanggalAwal)
                         values (:kode, :keterangan, :tanggalawal)', [
                            'kode' => $kode,
                            'keterangan' => $header['keterangan'],
                            'tanggalawal' => $header['tanggalawal']->format('Ymd'),
                        ]);
                    $this->tulisItemMaster($kode, 1, $baris);

                    return ['ok' => 1, 'kode' => $kode, 'urut' => 1];
                }

                $ada = DB::connection('SML')->select(
                    'select convert(varchar(10), TanggalAwal, 23) as TanggalAwal
                     from DBMASTERAMORTISASI with (updlock) where Kode = :kode', ['kode' => $kode]
                );
                if (! $ada) {
                    return $this->gagal('Data master amortisasi tidak ditemukan. Data dimuat ulang.', 404);
                }

                // Semua pengecekan item dulu, baru menulis (gagal() tidak me-rollback transaksi).
                if ($urut === null) {
                    $hitung = DB::connection('SML')->select(
                        'select count(*) as n, isnull(max(Urut), 0) as maks
                         from DBMASTERAMORTISASIDET with (updlock, holdlock) where Kode = :kode', ['kode' => $kode]
                    );
                    if ((int) $hitung[0]->n >= self::MAX_BARIS_MASTER) {
                        return $this->gagal('Rincian COA maksimal '.self::MAX_BARIS_MASTER.' baris');
                    }
                    $urutTulis = (int) $hitung[0]->maks + 1;
                } else {
                    $item = DB::connection('SML')->select(
                        'select Urut from DBMASTERAMORTISASIDET with (updlock, holdlock)
                         where Kode = :kode and Urut = :urut', ['kode' => $kode, 'urut' => $urut]
                    );
                    if (! $item) {
                        return $this->gagal('Item sudah tidak ada. Data dimuat ulang.');
                    }
                    $urutTulis = $urut;
                }

                $pesan = $this->perbaruiHeaderMaster($kode, $header, $ada[0]->TanggalAwal);
                if ($pesan) {
                    return $this->gagal($pesan);
                }

                if ($urut === null) {
                    $this->tulisItemMaster($kode, $urutTulis, $baris);
                } else {
                    $this->ubahItemMaster($kode, $urutTulis, $baris);
                }

                return ['ok' => 1, 'kode' => $kode, 'urut' => $urutTulis];
            });
        } catch (\RuntimeException $e) {
            return $this->gagal($e->getMessage());
        }
    }

    // Simpan header master yang SUDAH ada saja (Keterangan, Tanggal Awal), dipakai simpan otomatis
    // saat header diubah. Tanggal Awal terkunci setelah ada baris EKS. Hasil: {ok, keterangan, tanggalawal}.
    public function spSimpanHeaderMaster(Request $req)
    {
        if (! $this->punyaHak('ISKOREKSI')) {
            return $this->gagal('Anda tidak punya hak koreksi', 403);
        }

        $kode = trim((string) $req->input('kode'));
        if ($kode === '') {
            return $this->gagal('Master belum tersimpan');
        }

        [$header, $pesan] = $this->validasiHeaderMaster($req);
        if ($pesan) {
            return $this->gagal($pesan);
        }

        return DB::connection('SML')->transaction(function () use ($kode, $header) {
            $ada = DB::connection('SML')->select(
                'select convert(varchar(10), TanggalAwal, 23) as TanggalAwal
                 from DBMASTERAMORTISASI with (updlock) where Kode = :kode', ['kode' => $kode]
            );
            if (! $ada) {
                return $this->gagal('Data master amortisasi tidak ditemukan. Data dimuat ulang.', 404);
            }

            $pesan = $this->perbaruiHeaderMaster($kode, $header, $ada[0]->TanggalAwal);
            if ($pesan) {
                return $this->gagal($pesan);
            }

            return [
                'ok' => 1,
                'keterangan' => $header['keterangan'],
                'tanggalawal' => $header['tanggalawal']->format('Y-m-d'),
            ];
        });
    }

    // Hapus SATU item rincian master beserta simpan header (Keterangan, Tanggal Awal). Bila itu item
    // TERAKHIR, seluruh master dihapus (butuh ISHAPUS) dan ditolak jika sudah ada baris EKS.
    // Urut item lain tidak di-renumber. Hasil: {ok, kode, masterDihapus 0|1}.
    public function spHapusItemMaster(Request $req)
    {
        if (! $this->punyaHak('ISKOREKSI')) {
            return $this->gagal('Anda tidak punya hak koreksi', 403);
        }

        $kode = trim((string) $req->input('kode'));
        $urut = filter_var(trim((string) $req->input('urut')), FILTER_VALIDATE_INT);
        if ($kode === '' || $urut === false || $urut < 1) {
            return $this->gagal('Item tidak valid');
        }

        [$header, $pesan] = $this->validasiHeaderMaster($req);
        if ($pesan) {
            return $this->gagal($pesan);
        }

        return DB::connection('SML')->transaction(function () use ($kode, $urut, $header) {
            $ada = DB::connection('SML')->select(
                'select convert(varchar(10), TanggalAwal, 23) as TanggalAwal
                 from DBMASTERAMORTISASI with (updlock) where Kode = :kode', ['kode' => $kode]
            );
            if (! $ada) {
                return $this->gagal('Data master amortisasi tidak ditemukan. Data dimuat ulang.', 404);
            }

            $item = DB::connection('SML')->select(
                'select Urut from DBMASTERAMORTISASIDET with (updlock, holdlock) where Kode = :kode', ['kode' => $kode]
            );
            $urutAda = array_map(fn ($r) => (int) $r->Urut, $item);
            if (! in_array($urut, $urutAda, true)) {
                return $this->gagal('Item sudah tidak ada. Data dimuat ulang.');
            }

            if (count($urutAda) === 1) {
                if (! $this->punyaHak('ISHAPUS')) {
                    return $this->gagal('Anda tidak punya hak hapus', 403);
                }
                if ($this->jumlahDiprosesMaster($kode) > 0) {
                    return $this->gagal('Master sudah memiliki bulan yang diproses, minimal 1 item harus tetap ada.');
                }

                DB::connection('SML')->delete('delete from DBMASTERAMORTISASINONAKTIF where Kode = :kode', ['kode' => $kode]);
                DB::connection('SML')->delete('delete from DBMASTERAMORTISASIDET where Kode = :kode', ['kode' => $kode]);
                DB::connection('SML')->delete('delete from DBMASTERAMORTISASI where Kode = :kode', ['kode' => $kode]);

                return ['ok' => 1, 'kode' => $kode, 'masterDihapus' => 1];
            }

            $pesan = $this->perbaruiHeaderMaster($kode, $header, $ada[0]->TanggalAwal);
            if ($pesan) {
                return $this->gagal($pesan);
            }

            DB::connection('SML')->delete(
                'delete from DBMASTERAMORTISASIDET where Kode = :kode and Urut = :urut', ['kode' => $kode, 'urut' => $urut]
            );

            return ['ok' => 1, 'kode' => $kode, 'masterDihapus' => 0];
        });
    }

    public function spDeleteMaster(Request $req)
    {
        if (! $this->punyaHak('ISHAPUS')) {
            return $this->gagal('Anda tidak punya hak hapus', 403);
        }

        $kode = (string) $req->input('kode');

        return DB::connection('SML')->transaction(function () use ($kode) {
            $ada = DB::connection('SML')->select(
                'select Kode from DBMASTERAMORTISASI with (updlock) where Kode = :kode', ['kode' => $kode]
            );
            if (! $ada) {
                return $this->gagal('Data master amortisasi tidak ditemukan', 404);
            }
            if ($this->jumlahDiprosesMaster($kode) > 0) {
                return $this->gagal('Sudah ada bulan yang tereksekusi / batal, tidak bisa dihapus');
            }

            DB::connection('SML')->delete('delete from DBMASTERAMORTISASIDET where Kode = :kode', ['kode' => $kode]);
            DB::connection('SML')->delete('delete from DBMASTERAMORTISASINONAKTIF where Kode = :kode', ['kode' => $kode]);
            DB::connection('SML')->delete('delete from DBMASTERAMORTISASI where Kode = :kode', ['kode' => $kode]);

            return ['ok' => 1];
        });
    }

    // Nonaktifkan / aktifkan master dengan tanggal hari ini.
    // mode 'nonaktif': buka periode (TglNonaktif = hari ini, TglAktif NULL) bila belum ada
    // periode terbuka. mode 'aktif': tutup periode terbuka (TglAktif = hari ini).
    // Bulan yang terlewat selama nonaktif tidak pernah muncul lagi.
    public function spAktifMaster(Request $req)
    {
        if (! $this->punyaHak('ISKOREKSI')) {
            return $this->gagal('Anda tidak punya hak koreksi', 403);
        }

        $kode = (string) $req->input('kode');
        $mode = (string) $req->input('mode');
        if ($mode !== 'nonaktif' && $mode !== 'aktif') {
            return $this->gagal('Mode tidak valid');
        }

        $hariIni = Carbon::today()->format('Ymd');

        return DB::connection('SML')->transaction(function () use ($kode, $mode, $hariIni) {
            $ada = DB::connection('SML')->select(
                'select Kode from DBMASTERAMORTISASI with (updlock) where Kode = :kode', ['kode' => $kode]
            );
            if (! $ada) {
                return $this->gagal('Data master amortisasi tidak ditemukan', 404);
            }

            if ($mode === 'nonaktif') {
                $terbuka = DB::connection('SML')->select(
                    'select count(*) as n from DBMASTERAMORTISASINONAKTIF with (updlock, holdlock)
                     where Kode = :kode and TglAktif is null', ['kode' => $kode]
                );
                if ((int) $terbuka[0]->n > 0) {
                    return $this->gagal("Master {$kode} sudah nonaktif. Data dimuat ulang.");
                }

                DB::connection('SML')->insert(
                    'insert into DBMASTERAMORTISASINONAKTIF (Kode, TglNonaktif, TglAktif) values (:kode, :tgl, null)',
                    ['kode' => $kode, 'tgl' => $hariIni]
                );
            } else {
                $n = DB::connection('SML')->update(
                    'update DBMASTERAMORTISASINONAKTIF set TglAktif = :tgl
                     where Kode = :kode and TglAktif is null', ['kode' => $kode, 'tgl' => $hariIni]
                );
                if ($n === 0) {
                    return $this->gagal("Master {$kode} sudah aktif. Data dimuat ulang.");
                }
            }

            return ['ok' => 1];
        });
    }

    // Tombol centang pada baris master: bulan Belum -> Tereksekusi (Status 1) untuk SEMUA baris
    // rincian bulan itu. detail[] = {urut, jumlah}: Jumlah (mata uang valas) boleh diedit user
    // (hanya untuk bulan ini); COA, valas, kurs dan himpunan baris tidak bisa diubah (urut harus
    // persis sama dengan rincian master saat ini). Jumlah Rp dihitung server dari Kurs tersimpan.
    public function spEksekusiMaster(Request $req)
    {
        if (! $this->punyaHak('IsOtorisasi1')) {
            return $this->gagal('Anda tidak punya hak eksekusi', 403);
        }

        $detail = $req->input('detail');
        if (! is_array($detail) || count($detail) < 1) {
            return $this->gagal('Rincian amortisasi tidak valid. Data dimuat ulang.');
        }
        if (count($detail) > self::MAX_BARIS_MASTER) {
            return $this->gagal('Rincian COA maksimal '.self::MAX_BARIS_MASTER.' baris');
        }

        $nominal = [];
        $no = 0;
        foreach (array_values($detail) as $d) {
            $no++;
            $awalan = 'Baris '.$no.': ';
            if (! is_array($d)) {
                return $this->gagal($awalan.'data tidak valid');
            }
            $ambil = fn ($kunci) => isset($d[$kunci]) && is_scalar($d[$kunci]) ? (string) $d[$kunci] : '';

            $urut = filter_var($ambil('urut'), FILTER_VALIDATE_INT);
            if ($urut === false || $urut < 1 || isset($nominal[$urut])) {
                return $this->gagal($awalan.'urut tidak valid');
            }
            [$jumlah, $pesan] = $this->cekDesimal($ambil('jumlah'), 2, 16, 'Jumlah');
            if ($pesan) {
                return $this->gagal($awalan.$pesan);
            }

            // Lines yang ditampilkan modal (dari spDetailBulanMaster): dipakai prosesBulanMaster
            // untuk memastikan Jumlah ini masih berlaku untuk baris yang sama.
            $tampil = [];
            foreach (['coadebet', 'coakredit', 'valas', 'kurs'] as $kunci) {
                $tampil[$kunci] = trim($ambil($kunci));
                if ($tampil[$kunci] === '') {
                    return $this->gagal('Rincian amortisasi tidak valid. Data dimuat ulang.');
                }
            }
            if (! is_numeric($tampil['kurs'])) {
                return $this->gagal('Rincian amortisasi tidak valid. Data dimuat ulang.');
            }

            $nominal[$urut] = ['jumlah' => $jumlah] + $tampil;
        }

        return $this->prosesBulanMaster($req, 1, $nominal);
    }

    // Tombol silang pada baris master: bulan Belum -> Batal (Status 2), hanya bulan itu.
    // Rincian yang disimpan = rincian master saat ini dengan nominal default.
    public function spBatalMaster(Request $req)
    {
        if (! $this->punyaHak('IsBatal')) {
            return $this->gagal('Anda tidak punya hak batal', 403);
        }

        return $this->prosesBulanMaster($req, 2, null);
    }

    // Tombol batalkan proses pada baris master: bulan Tereksekusi / Batal -> Belum. Baris
    // DBMASTERAMORTISASIEKS + snapshot EKSDET bulan itu dihapus, sehingga jadwalMaster() menghitung
    // bulan itu lagi (Belum, memakai rincian master saat ini). Tiap bulan bisa dikembalikan
    // sendiri-sendiri. Bila tanggalnya berada di periode nonaktif, bulan itu tidak tampil lagi di
    // Jadwal sampai master diaktifkan kembali (sengaja diizinkan).
    public function spBatalProsesMaster(Request $req)
    {
        if (! $this->punyaHak('IsOtorisasi1')) {
            return $this->gagal('Anda tidak punya hak eksekusi', 403);
        }

        $kode = (string) $req->input('kode');
        $tanggal = $this->tanggalDariInput($req->input('tanggal'));
        if (! $tanggal) {
            return $this->gagal('Tanggal tidak valid');
        }

        return DB::connection('SML')->transaction(function () use ($kode, $tanggal) {
            $ada = DB::connection('SML')->select(
                'select Kode from DBMASTERAMORTISASIEKS with (updlock, holdlock)
                 where Kode = :kode and Tanggal = :tanggal', [
                    'kode' => $kode,
                    'tanggal' => $tanggal->format('Ymd'),
                ]
            );
            if (! $ada) {
                return $this->gagal('Jadwal tidak ditemukan atau masih Belum. Data dimuat ulang.');
            }

            foreach (['DBMASTERAMORTISASIEKSDET', 'DBMASTERAMORTISASIEKS'] as $tabel) {
                DB::connection('SML')->delete(
                    'delete from '.$tabel.' where Kode = :kode and Tanggal = :tanggal', [
                        'kode' => $kode,
                        'tanggal' => $tanggal->format('Ymd'),
                    ]);
            }

            return ['ok' => true];
        });
    }

    // Pengecekan bersama satu bulan master (Eksekusi / Batal / Eksekusi Bulan Ini); harus di dalam
    // transaksi. Urutan cek: master ada (updlock) -> tanggal jadwal -> tidak nonaktif -> belum ada
    // baris EKS (updlock, holdlock) -> punya rincian (updlock). Hasil: [alasan, rincian]; alasan
    // null = lolos, selain itu salah satu 'master' / 'tanggal' / 'nonaktif' / 'sudah' / 'kosong'.
    private function cekBulanMaster($kode, Carbon $tanggal)
    {
        $master = DB::connection('SML')->select(
            'select convert(varchar(10), TanggalAwal, 23) as TanggalAwal
             from DBMASTERAMORTISASI with (updlock) where Kode = :kode', ['kode' => $kode]
        );
        if (! $master) {
            return ['master', []];
        }

        $tanggalAwal = $this->tanggalDariInput($master[0]->TanggalAwal);
        if (! $tanggalAwal || ! $this->tanggalJadwalMaster($tanggalAwal, $tanggal)) {
            return ['tanggal', []];
        }
        if ($this->dalamPeriodeNonaktif($this->periodeNonaktif($kode), $tanggal->format('Y-m-d'))) {
            return ['nonaktif', []];
        }

        $sudah = DB::connection('SML')->select(
            'select count(*) as n from DBMASTERAMORTISASIEKS with (updlock, holdlock)
             where Kode = :kode and Tanggal = :tanggal', [
                'kode' => $kode,
                'tanggal' => $tanggal->format('Ymd'),
            ]
        );
        if ((int) $sudah[0]->n > 0) {
            return ['sudah', []];
        }

        $rincian = DB::connection('SML')->select(
            'select Urut, coadebet, coakredit, Devisi, Valas, Kurs, Jumlah, Keterangan, KetDetail
             from DBMASTERAMORTISASIDET with (updlock) where Kode = :kode order by Urut', ['kode' => $kode]
        );
        if (! $rincian) {
            return ['kosong', []];
        }

        return [null, $rincian];
    }

    // Alasan cekBulanMaster -> respons error untuk jalur satu bulan (Eksekusi / Batal).
    private function gagalBulanMaster($alasan)
    {
        switch ($alasan) {
            case 'master':
                return $this->gagal('Data master amortisasi tidak ditemukan', 404);
            case 'tanggal':
                return $this->gagal('Tanggal bukan jadwal master ini');
            case 'nonaktif':
                return $this->gagal('Master nonaktif pada tanggal ini. Data dimuat ulang.');
            case 'sudah':
                return $this->gagal('Jadwal sudah tidak berstatus Belum. Data dimuat ulang.');
            default:
                return $this->gagal('Master belum memiliki rincian COA.');
        }
    }

    // Baris snapshot bulan dari rincian template ($rincian dari cekBulanMaster).
    // $nominal = [urut => jumlah (string 2 desimal)] untuk Eksekusi; null = Jumlah default rincian
    // master (Batal / Eksekusi Bulan Ini). COA, Devisi, Valas, Kurs, Keterangan dan KetDetail
    // selalu disalin dari rincian; JumlahRp SELALU dihitung ulang = Jumlah x Kurs tersimpan.
    // Hasil: [baris, pesan error]; pesan terisi bila Jumlah Rp tidak muat numeric(18,2).
    private function siapkanBarisBulan(array $rincian, $nominal)
    {
        $baris = [];
        foreach ($rincian as $i => $l) {
            $jumlah = $nominal !== null ? $nominal[(int) $l->Urut]['jumlah'] : $this->dariSen($this->keSen($l->Jumlah));
            $jumlahRp = $this->hitungJumlahRp($jumlah, $l->Kurs);
            if ($jumlahRp === null) {
                return [null, 'Baris '.($i + 1).': Jumlah Rp terlalu besar'];
            }
            $baris[] = [
                'urut' => (int) $l->Urut,
                'coadebet' => $l->coadebet,
                'coakredit' => $l->coakredit,
                'devisi' => $l->Devisi,
                'valas' => $l->Valas,
                'kurs' => $l->Kurs,
                'jumlah' => $jumlah,
                'jumlahrp' => $jumlahRp,
                'keterangan' => $l->Keterangan,
                'ketdetail' => $l->KetDetail,
            ];
        }

        return [$baris, null];
    }

    // Tulis satu baris DBMASTERAMORTISASIEKS + satu baris DBMASTERAMORTISASIEKSDET per baris
    // ($baris dari siapkanBarisBulan).
    private function tulisBulanMaster($kode, Carbon $tanggal, $status, array $baris)
    {
        DB::connection('SML')->insert(
            'insert into DBMASTERAMORTISASIEKS (Kode, Tanggal, Status) values (:kode, :tanggal, :status)', [
                'kode' => $kode,
                'tanggal' => $tanggal->format('Ymd'),
                'status' => $status,
            ]);

        foreach ($baris as $b) {
            DB::connection('SML')->insert(
                'insert into DBMASTERAMORTISASIEKSDET (Kode, Tanggal, Urut, coadebet, coakredit, Devisi, Valas, Kurs, Jumlah, JumlahRp, Keterangan, KetDetail)
                 values (:kode, :tanggal, :urut, :coadebet, :coakredit, :devisi, :valas, :kurs, :jumlah, :jumlahrp, :keterangan, :ketdetail)', [
                    'kode' => $kode,
                    'tanggal' => $tanggal->format('Ymd'),
                    'urut' => $b['urut'],
                    'coadebet' => $b['coadebet'],
                    'coakredit' => $b['coakredit'],
                    'devisi' => $b['devisi'],
                    'valas' => $b['valas'],
                    'kurs' => $b['kurs'],
                    'jumlah' => $b['jumlah'],
                    'jumlahrp' => $b['jumlahrp'],
                    'keterangan' => $b['keterangan'],
                    'ketdetail' => $b['ketdetail'],
                ]);
        }
    }

    // Bagian bersama Eksekusi / Batal master. $nominal = [urut => {jumlah, coadebet, coakredit,
    // valas, kurs}] untuk Eksekusi (lines yang ditampilkan modal); null (Batal) = pakai Jumlah
    // default rincian master.
    private function prosesBulanMaster(Request $req, $status, $nominal)
    {
        $kode = (string) $req->input('kode');
        $tanggal = $this->tanggalDariInput($req->input('tanggal'));
        if (! $tanggal) {
            return $this->gagal('Tanggal tidak valid');
        }

        return DB::connection('SML')->transaction(function () use ($kode, $tanggal, $status, $nominal) {
            [$alasan, $rincian] = $this->cekBulanMaster($kode, $tanggal);
            if ($alasan) {
                return $this->gagalBulanMaster($alasan);
            }

            if ($nominal !== null) {
                $urutDet = array_map(fn ($l) => (int) $l->Urut, $rincian);
                $urutKirim = array_keys($nominal);
                sort($urutDet);
                sort($urutKirim);
                if ($urutDet !== $urutKirim) {
                    return $this->gagal('Rincian master sudah berubah. Data dimuat ulang.');
                }

                // Urut yang sama belum tentu baris yang sama (item dihapus lalu urut dipakai item
                // baru, atau COA / valas / kurs diubah): bandingkan dengan yang ditampilkan modal.
                foreach ($rincian as $l) {
                    $k = $nominal[(int) $l->Urut];
                    if (trim($k['coadebet']) !== trim((string) $l->coadebet)
                        || trim($k['coakredit']) !== trim((string) $l->coakredit)
                        || trim($k['valas']) !== trim((string) $l->Valas)
                        || $this->keSkala($k['kurs'], 4) !== $this->keSkala($l->Kurs, 4)) {
                        return $this->gagal('Rincian master sudah berubah. Data dimuat ulang.');
                    }
                }
            }

            [$baris, $pesan] = $this->siapkanBarisBulan($rincian, $nominal);
            if ($pesan) {
                return $this->gagal($pesan);
            }

            $this->tulisBulanMaster($kode, $tanggal, $status, $baris);

            return ['ok' => 1];
        });
    }

    /* ======================================================================
     * Eksekusi Bulan Ini (Jadwal): semua jadwal Belum pada bulan kalender berjalan
     * ====================================================================== */

    private const NAMA_BULAN = [
        1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April', 5 => 'Mei', 6 => 'Juni',
        7 => 'Juli', 8 => 'Agustus', 9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
    ];

    // Batas jumlah item satu permintaan Eksekusi Bulan Ini.
    private const MAX_ITEM_BULAN = 2000;

    // Preview Eksekusi Bulan Ini: baris Belum pada bulan kalender berjalan (Carbon::now(), apa pun
    // filter Jadwal): Daftar (Status 0) + bulan master (Status 0, JmlCoa > 0, tidak nonaktif),
    // diurutkan Tanggal, Kode. Tidak menulis apa pun.
    public function previewEksekusiBulan(Request $req)
    {
        if (! $this->punyaHak('IsOtorisasi1')) {
            return $this->gagal('Anda tidak punya hak eksekusi', 403);
        }

        $sekarang = Carbon::now();
        $awal = $sekarang->copy()->startOfMonth()->startOfDay();
        $akhir = $sekarang->copy()->endOfMonth()->startOfDay();

        $master = array_filter(
            $this->jadwalMaster($awal, $akhir),
            fn ($r) => (int) $r->Status === 0 && (int) $r->JmlCoa > 0
        );
        $baris = array_merge($this->jadwalDaftar($awal, $akhir, true), array_values($master));
        usort($baris, function ($a, $b) {
            return strcmp($a->Tanggal, $b->Tanggal) ?: strcmp((string) $a->Kode, (string) $b->Kode);
        });

        return [
            'Bulan' => self::NAMA_BULAN[(int) $awal->format('n')].' '.$awal->format('Y'),
            'Awal' => $awal->format('Y-m-d'),
            'Akhir' => $akhir->format('Y-m-d'),
            'rows' => $baris,
        ];
    }

    // Eksekusi Bulan Ini: items[] = {jenis 'A'|'M', kode, tanggal 'Y-m-d'}. Satu transaksi; item yang
    // sudah bukan Belum / tidak valid / di luar bulan berjalan DILEWATI (tidak melempar). Master
    // memakai nominal default rincian saat ini.
    public function spEksekusiBulan(Request $req)
    {
        if (! $this->punyaHak('IsOtorisasi1')) {
            return $this->gagal('Anda tidak punya hak eksekusi', 403);
        }

        $item = $req->input('items');
        if (! is_array($item) || count($item) < 1) {
            return $this->gagal('Tidak ada jadwal yang dipilih');
        }
        if (count($item) > self::MAX_ITEM_BULAN) {
            return $this->gagal('Jumlah jadwal maksimal '.self::MAX_ITEM_BULAN);
        }

        $daftar = [];
        foreach ($item as $i) {
            $jenis = is_array($i) && isset($i['jenis']) && is_scalar($i['jenis']) ? (string) $i['jenis'] : '';
            $kode = is_array($i) && isset($i['kode']) && is_scalar($i['kode']) ? (string) $i['kode'] : '';
            $tanggal = is_array($i) && isset($i['tanggal']) && is_scalar($i['tanggal'])
                ? $this->tanggalDariInput($i['tanggal']) : null;
            if (($jenis !== 'A' && $jenis !== 'M') || $kode === '' || mb_strlen($kode) > 10 || ! $tanggal) {
                return $this->gagal('Data jadwal tidak valid');
            }
            $daftar[] = [$jenis, $kode, $tanggal];
        }

        $bulanIni = Carbon::now()->format('Y-m');

        [$ok, $lewat] = DB::connection('SML')->transaction(function () use ($daftar, $bulanIni) {
            $ok = 0;
            $lewat = 0;
            foreach ($daftar as [$jenis, $kode, $tanggal]) {
                if ($tanggal->format('Y-m') !== $bulanIni) {
                    $lewat++;

                    continue;
                }

                if ($jenis === 'A') {
                    $berhasil = $this->eksekusiDaftar($kode, $tanggal) > 0;
                } else {
                    [$alasan, $rincian] = $this->cekBulanMaster($kode, $tanggal);
                    $berhasil = $alasan === null;
                    if ($berhasil) {
                        [$baris, $pesan] = $this->siapkanBarisBulan($rincian, null);
                        $berhasil = $pesan === null;
                        if ($berhasil) {
                            $this->tulisBulanMaster($kode, $tanggal, 1, $baris);
                        }
                    }
                }

                $berhasil ? $ok++ : $lewat++;
            }

            return [$ok, $lewat];
        });

        return [
            'ok' => 1,
            'dieksekusi' => $ok,
            'dilewati' => $lewat,
            'message' => $ok.' jadwal dieksekusi, '.$lewat.' dilewati',
        ];
    }
}

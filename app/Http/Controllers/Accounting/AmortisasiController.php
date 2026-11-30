<?php

namespace App\Http\Controllers\Accounting;

use App\Http\Controllers\Controller;
use Carbon\Carbon;
use Illuminate\Http\Request;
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
 * - DBMASTERAMORTISASI        : satu baris per master (Kode MA+yymm+4 digit, TanggalAwal,
 *                               coadebet + NilaiDebet, coakredit + NilaiKredit). Semua opsional
 *                               kecuali Keterangan dan TanggalAwal; tidak ada cek debet = kredit.
 * - DBMASTERAMORTISASINONAKTIF: riwayat nonaktif (TglNonaktif, TglAktif). TglAktif NULL = masih
 *                               nonaktif. Status Aktif diturunkan dari ada / tidaknya periode
 *                               terbuka, bukan disimpan sebagai flag.
 * - DBMASTERAMORTISASIDET     : hanya bulan yang sudah tereksekusi (Status 1) atau batal (Status 2),
 *                               beserta COA + nominal yang dipakai bulan itu. PK (Kode, Tanggal).
 * Bulan yang belum diproses TIDAK disimpan: jadwalMaster() menghitungnya saat Jadwal dibuka
 * (TanggalAwal + i bulan, addMonthsNoOverflow dari TanggalAwal) dan menyembunyikan tanggal
 * yang jatuh di periode nonaktif. Baris DET selalu tampil walau berada di periode nonaktif.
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

    // Nominal master: kosong = 0, harus angka, 0 s/d (kurang dari) 10^16 (numeric(18,2)),
    // dibulatkan 2 desimal. Hasil: [string '0.00', pesan error].
    private function nominalMaster($nilai, $label)
    {
        $teks = trim((string) $nilai);
        if ($teks === '') {
            return ['0.00', null];
        }
        if (! is_numeric($teks)) {
            return [null, $label.' harus berupa angka'];
        }

        $angka = round((float) $teks, 2);
        if ($angka < 0) {
            return [null, $label.' tidak boleh negatif'];
        }
        if ($angka >= 10000000000000000) {
            return [null, $label.' maksimal 9,999,999,999,999,999.99'];
        }

        return [number_format($angka, 2, '.', ''), null];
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

    // Validasi isian form Master Amortisasi. Hasil: [data, pesan error].
    private function validasiMaster(Request $req)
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

        [$coaDebet, $pesan] = $this->cekCoa($req->input('coadebet'), 'Debet');
        if ($pesan) {
            return [null, $pesan];
        }
        [$coaKredit, $pesan] = $this->cekCoa($req->input('coakredit'), 'Kredit');
        if ($pesan) {
            return [null, $pesan];
        }
        [$nilaiDebet, $pesan] = $this->nominalMaster($req->input('nilaidebet'), 'Nominal Debet');
        if ($pesan) {
            return [null, $pesan];
        }
        [$nilaiKredit, $pesan] = $this->nominalMaster($req->input('nilaikredit'), 'Nominal Kredit');
        if ($pesan) {
            return [null, $pesan];
        }

        return [[
            'keterangan' => $keterangan,
            'tanggalawal' => $tanggalAwal,
            'coadebet' => $coaDebet,
            'nilaidebet' => $nilaiDebet,
            'coakredit' => $coaKredit,
            'nilaikredit' => $nilaiKredit,
        ], null];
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

    // Kode baru: AM + yymm tanggal header + nomor urut 4 digit per bulan (AM26110001).
    // Dipanggil di dalam transaksi; UPDLOCK + HOLDLOCK mencegah dua user mendapat nomor sama.
    private function kodeBaru(Carbon $tanggal)
    {
        return $this->nomorKode('DBAMORTISASI', 'AM', $tanggal, 'Nomor amortisasi');
    }

    // Kode master: MA + yymm TanggalAwal + nomor urut 4 digit per bulan (MA26110001).
    private function kodeBaruMaster(Carbon $tanggal)
    {
        return $this->nomorKode('DBMASTERAMORTISASI', 'MA', $tanggal, 'Nomor master amortisasi');
    }

    // Pembuat kode bersama. $tabel dan $awalan selalu konstanta dari kode ini (bukan input user).
    private function nomorKode($tabel, $awalan, Carbon $tanggal, $namaNomor)
    {
        $prefix = $awalan.$tanggal->format('ym');

        $row = DB::connection('SML')->select(
            'select max(Kode) as kode from '.$tabel.' with (updlock, holdlock) where Kode like :prefix',
            ['prefix' => $prefix.'%']
        );

        $terakhir = $row[0]->kode ?? null;
        $urut = $terakhir ? ((int) substr($terakhir, strlen($prefix))) + 1 : 1;

        if ($urut > 9999) {
            throw new \RuntimeException($namaNomor.' bulan '.$tanggal->format('m/Y').' sudah penuh');
        }

        return $prefix.str_pad((string) $urut, 4, '0', STR_PAD_LEFT);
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

        return view('accounting.amortisasi', [
            'menul0' => $menul0,
            'periode' => $periode,
            'akses' => $akses,
            'tglAwal' => Carbon::today()->startOfMonth()->format('Y-m-d'),
            'tglAkhir' => Carbon::today()->format('Y-m-d'),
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
    // lalu diurutkan Tanggal, Kode. Baris Daftar: NilaiDebet = NilaiKredit = Nilai.
    public function loadDetail(Request $req)
    {
        [$awal, $akhir] = $this->rentangTanggal($req);

        $daftar = DB::connection('SML')->select('
            select D.kode as Kode, A.keterangan as Keterangan,
                   convert(varchar(10), D.Tanggal, 23) as Tanggal, D.Nilai,
                   D.Nilai as NilaiDebet, D.Nilai as NilaiKredit,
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
            where D.Tanggal >= :awal and D.Tanggal < dateadd(day, 1, cast(:akhir as datetime))', [
            'awal' => $awal->format('Ymd'),
            'akhir' => $akhir->format('Ymd'),
        ]);

        $baris = array_merge($daftar, $this->jadwalMaster($awal, $akhir));
        usort($baris, function ($a, $b) {
            return strcmp($a->Tanggal, $b->Tanggal) ?: strcmp((string) $a->Kode, (string) $b->Kode);
        });

        return $baris;
    }

    /**
     * Baris jadwal semua master pada rentang [awal, akhir] (tidak menulis apa pun).
     *
     * Per master: tanggal ke-i = TanggalAwal + i bulan (addMonthsNoOverflow, selalu dari
     * TanggalAwal), mulai dari bulan sebelum $awal supaya tidak berputar dari i = 0 untuk
     * master lama, berhenti setelah $akhir. Untuk tiap tanggal:
     * - ada baris DBMASTERAMORTISASIDET -> pakai COA / nominal / Status tersimpan (tetap
     *   tampil walau berada di periode nonaktif);
     * - selain itu, di dalam periode nonaktif mana pun -> dilewati;
     * - selain itu -> COA + nominal master saat ini, Status 0 (Belum).
     * Key baris sama dengan baris Daftar di loadDetail(); Sisa selalu null.
     */
    private function jadwalMaster(Carbon $awal, Carbon $akhir)
    {
        $db = DB::connection('SML');

        $master = $db->select('
            select Kode, keterangan as Keterangan,
                   convert(varchar(10), TanggalAwal, 23) as TanggalAwal,
                   coadebet, isnull(NilaiDebet, 0) as NilaiDebet,
                   coakredit, isnull(NilaiKredit, 0) as NilaiKredit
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

        $det = [];
        $rows = $db->select('
            select Kode, convert(varchar(10), Tanggal, 23) as Tanggal,
                   coadebet, isnull(NilaiDebet, 0) as NilaiDebet,
                   coakredit, isnull(NilaiKredit, 0) as NilaiKredit, Status
            from DBMASTERAMORTISASIDET
            where Tanggal >= :awal and Tanggal < dateadd(day, 1, cast(:akhir as datetime))', [
            'awal' => $awal->format('Ymd'),
            'akhir' => $akhir->format('Ymd'),
        ]);
        foreach ($rows as $r) {
            $det[$r->Kode.'|'.$r->Tanggal] = $r;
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

            for ($i = max(0, $this->selisihBulan($tanggalAwal, $awal) - 1); ; $i++) {
                $ymd = $tanggalAwal->copy()->addMonthsNoOverflow($i)->format('Y-m-d');
                if ($ymd > $akhirYmd) {
                    break;
                }
                if ($ymd < $awalYmd) {
                    continue;
                }

                $d = $det[$m->Kode.'|'.$ymd] ?? null;
                if ($d) {
                    $sumber = $d;
                    $status = (int) $d->Status;
                } elseif ($this->dalamPeriodeNonaktif($periode, $ymd)) {
                    continue;
                } else {
                    $sumber = $m;
                    $status = 0;
                }

                $hasil[] = (object) [
                    'Jenis' => 'M',
                    'Kode' => $m->Kode,
                    'Keterangan' => $m->Keterangan,
                    'Tanggal' => $ymd,
                    'coadebet' => $sumber->coadebet,
                    'NamaDebet' => null,
                    'NilaiDebet' => $sumber->NilaiDebet,
                    'coakredit' => $sumber->coakredit,
                    'NamaKredit' => null,
                    'NilaiKredit' => $sumber->NilaiKredit,
                    'Nilai' => $sumber->NilaiDebet,
                    'Sisa' => null,
                    'Status' => $status,
                ];
            }
        }

        // Nama COA: satu query untuk semua kode yang dipakai.
        $kodeCoa = [];
        foreach ($hasil as $h) {
            $kodeCoa[] = $h->coadebet;
            $kodeCoa[] = $h->coakredit;
        }
        $nama = $this->namaPerkiraan($kodeCoa);
        foreach ($hasil as $h) {
            $h->NamaDebet = $nama[rtrim((string) $h->coadebet)] ?? null;
            $h->NamaKredit = $nama[rtrim((string) $h->coakredit)] ?? null;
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
                $kode = $this->kodeBaru($data['tanggal']);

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

        $n = DB::connection('SML')->update(
            'update DBAMORTISASIDET set Status = 1
             where kode = :kode and Tanggal = :tanggal and isnull(Status, 0) = 0', [
                'kode' => (string) $req->input('kode'),
                'tanggal' => $tanggal->format('Ymd'),
            ]);

        if ($n === 0) {
            return $this->gagal('Jadwal sudah tidak berstatus Belum. Data dimuat ulang.');
        }

        return ['ok' => 1, 'jumlah' => $n];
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

    /* ======================================================================
     * Master Amortisasi
     * ====================================================================== */

    // Jumlah bulan master yang sudah diproses (baris DBMASTERAMORTISASIDET, Status 1 atau 2).
    private function jumlahDiprosesMaster($kode)
    {
        $row = DB::connection('SML')->select(
            'select count(*) as n from DBMASTERAMORTISASIDET where Kode = :kode', ['kode' => $kode]
        );

        return (int) $row[0]->n;
    }

    // Tab "Master Amortisasi": semua master. Aktif = tidak ada periode nonaktif yang terbuka
    // (TglAktif NULL); TglNonaktif = tanggal mulai periode terbuka itu (null bila aktif).
    public function loadMaster(Request $req)
    {
        return DB::connection('SML')->select('
            select M.Kode, M.keterangan as Keterangan,
                   convert(varchar(10), M.TanggalAwal, 23) as TanggalAwal,
                   M.coadebet, PD.Keterangan as NamaDebet, isnull(M.NilaiDebet, 0) as NilaiDebet,
                   M.coakredit, PK.Keterangan as NamaKredit, isnull(M.NilaiKredit, 0) as NilaiKredit,
                   case when N.Kode is null then 1 else 0 end as Aktif,
                   N.TglNonaktif,
                   isnull(D.JmlEksekusi, 0) as JmlEksekusi,
                   isnull(D.JmlBatal, 0) as JmlBatal
            from DBMASTERAMORTISASI M
            left join DBPERKIRAAN PD on PD.Perkiraan = M.coadebet
            left join DBPERKIRAAN PK on PK.Perkiraan = M.coakredit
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
                from DBMASTERAMORTISASIDET
                group by Kode
            ) D on D.Kode = M.Kode
            order by M.Kode desc');
    }

    // Satu master (untuk form Koreksi). JmlDiproses > 0 = Tanggal Awal terkunci.
    public function spDetailMaster(Request $req)
    {
        $kode = (string) $req->input('kode');

        $header = DB::connection('SML')->select('
            select M.Kode, M.keterangan as Keterangan,
                   convert(varchar(10), M.TanggalAwal, 23) as TanggalAwal,
                   M.coadebet, PD.Keterangan as NamaDebet, isnull(M.NilaiDebet, 0) as NilaiDebet,
                   M.coakredit, PK.Keterangan as NamaKredit, isnull(M.NilaiKredit, 0) as NilaiKredit
            from DBMASTERAMORTISASI M
            left join DBPERKIRAAN PD on PD.Perkiraan = M.coadebet
            left join DBPERKIRAAN PK on PK.Perkiraan = M.coakredit
            where M.Kode = :kode', ['kode' => $kode]);

        if (! $header) {
            return $this->gagal('Data master amortisasi tidak ditemukan', 404);
        }

        return ['header' => $header[0], 'JmlDiproses' => $this->jumlahDiprosesMaster($kode)];
    }

    public function spAddMaster(Request $req)
    {
        if (! $this->punyaHak('ISTAMBAH')) {
            return $this->gagal('Anda tidak punya hak tambah', 403);
        }

        [$data, $pesan] = $this->validasiMaster($req);
        if ($pesan) {
            return $this->gagal($pesan);
        }

        try {
            $kode = DB::connection('SML')->transaction(function () use ($data) {
                $kode = $this->kodeBaruMaster($data['tanggalawal']);

                DB::connection('SML')->insert(
                    'insert into DBMASTERAMORTISASI (Kode, Keterangan, TanggalAwal, coadebet, NilaiDebet, coakredit, NilaiKredit)
                     values (:kode, :keterangan, :tanggalawal, :coadebet, :nilaidebet, :coakredit, :nilaikredit)', [
                        'kode' => $kode,
                        'keterangan' => $data['keterangan'],
                        'tanggalawal' => $data['tanggalawal']->format('Ymd'),
                        'coadebet' => $data['coadebet'],
                        'nilaidebet' => $data['nilaidebet'],
                        'coakredit' => $data['coakredit'],
                        'nilaikredit' => $data['nilaikredit'],
                    ]);

                return $kode;
            });
        } catch (\RuntimeException $e) {
            return $this->gagal($e->getMessage());
        }

        return ['ok' => 1, 'kode' => $kode];
    }

    // Koreksi master: boleh kapan saja, tetapi Tanggal Awal terkunci setelah ada bulan yang
    // tereksekusi / batal. Nilai baru hanya berlaku untuk bulan yang belum diproses.
    public function spEditMaster(Request $req)
    {
        if (! $this->punyaHak('ISKOREKSI')) {
            return $this->gagal('Anda tidak punya hak koreksi', 403);
        }

        $kode = (string) $req->input('kode');

        [$data, $pesan] = $this->validasiMaster($req);
        if ($pesan) {
            return $this->gagal($pesan);
        }

        return DB::connection('SML')->transaction(function () use ($kode, $data) {
            $ada = DB::connection('SML')->select(
                'select convert(varchar(10), TanggalAwal, 23) as TanggalAwal
                 from DBMASTERAMORTISASI with (updlock) where Kode = :kode', ['kode' => $kode]
            );
            if (! $ada) {
                return $this->gagal('Data master amortisasi tidak ditemukan', 404);
            }
            if ($ada[0]->TanggalAwal !== $data['tanggalawal']->format('Y-m-d') && $this->jumlahDiprosesMaster($kode) > 0) {
                return $this->gagal('Sudah ada bulan yang tereksekusi / batal, Tanggal Awal tidak bisa diubah');
            }

            DB::connection('SML')->update(
                'update DBMASTERAMORTISASI set Keterangan = :keterangan, TanggalAwal = :tanggalawal,
                 coadebet = :coadebet, NilaiDebet = :nilaidebet,
                 coakredit = :coakredit, NilaiKredit = :nilaikredit
                 where Kode = :kode', [
                    'keterangan' => $data['keterangan'],
                    'tanggalawal' => $data['tanggalawal']->format('Ymd'),
                    'coadebet' => $data['coadebet'],
                    'nilaidebet' => $data['nilaidebet'],
                    'coakredit' => $data['coakredit'],
                    'nilaikredit' => $data['nilaikredit'],
                    'kode' => $kode,
                ]);

            return ['ok' => 1, 'kode' => $kode];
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

    // Tombol centang pada baris master: bulan Belum -> Tereksekusi (Status 1) dengan
    // nominal yang dikirim (boleh diedit user). COA = COA master saat ini.
    public function spEksekusiMaster(Request $req)
    {
        if (! $this->punyaHak('IsOtorisasi1')) {
            return $this->gagal('Anda tidak punya hak eksekusi', 403);
        }

        [$nilaiDebet, $pesan] = $this->nominalMaster($req->input('nilaidebet'), 'Nominal Debet');
        if ($pesan) {
            return $this->gagal($pesan);
        }
        [$nilaiKredit, $pesan] = $this->nominalMaster($req->input('nilaikredit'), 'Nominal Kredit');
        if ($pesan) {
            return $this->gagal($pesan);
        }

        return $this->prosesBulanMaster($req, 1, $nilaiDebet, $nilaiKredit);
    }

    // Tombol silang pada baris master: bulan Belum -> Batal (Status 2), hanya bulan itu.
    // Nominal yang disimpan = nominal default master.
    public function spBatalMaster(Request $req)
    {
        if (! $this->punyaHak('IsBatal')) {
            return $this->gagal('Anda tidak punya hak batal', 403);
        }

        return $this->prosesBulanMaster($req, 2, null, null);
    }

    // Bagian bersama Eksekusi / Batal master. $nilaiDebet / $nilaiKredit null = pakai default master.
    private function prosesBulanMaster(Request $req, $status, $nilaiDebet, $nilaiKredit)
    {
        $kode = (string) $req->input('kode');
        $tanggal = $this->tanggalDariInput($req->input('tanggal'));
        if (! $tanggal) {
            return $this->gagal('Tanggal tidak valid');
        }

        return DB::connection('SML')->transaction(function () use ($kode, $tanggal, $status, $nilaiDebet, $nilaiKredit) {
            $master = DB::connection('SML')->select(
                'select convert(varchar(10), TanggalAwal, 23) as TanggalAwal,
                        coadebet, isnull(NilaiDebet, 0) as NilaiDebet,
                        coakredit, isnull(NilaiKredit, 0) as NilaiKredit
                 from DBMASTERAMORTISASI with (updlock) where Kode = :kode', ['kode' => $kode]
            );
            if (! $master) {
                return $this->gagal('Data master amortisasi tidak ditemukan', 404);
            }
            $master = $master[0];

            $tanggalAwal = $this->tanggalDariInput($master->TanggalAwal);
            if (! $tanggalAwal || ! $this->tanggalJadwalMaster($tanggalAwal, $tanggal)) {
                return $this->gagal('Tanggal bukan jadwal master ini');
            }
            if ($this->dalamPeriodeNonaktif($this->periodeNonaktif($kode), $tanggal->format('Y-m-d'))) {
                return $this->gagal('Master nonaktif pada tanggal ini. Data dimuat ulang.');
            }

            $sudah = DB::connection('SML')->select(
                'select count(*) as n from DBMASTERAMORTISASIDET with (updlock, holdlock)
                 where Kode = :kode and Tanggal = :tanggal', [
                    'kode' => $kode,
                    'tanggal' => $tanggal->format('Ymd'),
                ]
            );
            if ((int) $sudah[0]->n > 0) {
                return $this->gagal('Jadwal sudah tidak berstatus Belum. Data dimuat ulang.');
            }

            DB::connection('SML')->insert(
                'insert into DBMASTERAMORTISASIDET (Kode, Tanggal, coadebet, NilaiDebet, coakredit, NilaiKredit, Status)
                 values (:kode, :tanggal, :coadebet, :nilaidebet, :coakredit, :nilaikredit, :status)', [
                    'kode' => $kode,
                    'tanggal' => $tanggal->format('Ymd'),
                    'coadebet' => $master->coadebet,
                    'nilaidebet' => $nilaiDebet ?? $master->NilaiDebet,
                    'coakredit' => $master->coakredit,
                    'nilaikredit' => $nilaiKredit ?? $master->NilaiKredit,
                    'status' => $status,
                ]);

            return ['ok' => 1];
        });
    }
}

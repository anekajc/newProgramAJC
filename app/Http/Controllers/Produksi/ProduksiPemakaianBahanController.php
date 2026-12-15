<?php

namespace App\Http\Controllers\Produksi;
use App\Http\Controllers\Controller;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

// Pemakaian Bahan (Penyerahan Bahan / BP) -- halaman browse dua tab, mengikuti tampilan desktop
// lama (Trade Exchange > Penyerahan Bahan(BP)): tab "OutStanding SPK" (bahan baku SPK yang
// belum habis dipakai) dan tab "BP" (daftar bukti penyerahan bahan). Baru tahap browse --
// tab BP masih placeholder (loadBP() mengembalikan kosong) menunggu query/SP dari senior,
// Tambah/Koreksi/Otorisasi belum ada.
class ProduksiPemakaianBahanController extends Controller
{
  public function index(Request $req) {
    $akses = app('App\Http\Controllers\GlobalController')->getAkses1('', $req->path());
    if (!$akses || !$akses->HASACCESS) {
        return redirect('/home');
    }

    $periode = app('App\Http\Controllers\GlobalController')->getPeriode();

    return view('produksi.produksipemakaianbahan', [
      "periode" => $periode,
      "akses" => $akses,
    ]);
  }

  // Tab "OutStanding SPK" -- satu baris per SPK (bukan per baris Bahan Baku): SPK yang masih punya
  // Bahan Baku outstanding (vwOutSPK_Pakai.QntSPK - QntPakai > 0 -- Qnt SPK vs Qnt yang sudah
  // diserahkan lewat BP, DBPenyerahanBhnDET, SEMUA BP yang pernah tersimpan terhadap baris itu, bukan
  // cuma "belum pernah dipakai sama sekali" -- SPK yang sudah SEBAGIAN diambil tetap tampil selama
  // masih ada sisa; begitu SEMUA baris Bahan Baku-nya habis (QntPakai >= QntSPK di semua baris), SPK
  // itu hilang dari daftar ini. KODEBRG/NAMABRG/Satuan/Qty adalah Barang Jadi SPK (DBSPKJD, kini
  // dibatasi 1 per NoBukti -- lihat produksispk -- jadi DISTINCT di sini aman, tidak melipatgandakan
  // baris walau SPK itu punya banyak baris Bahan Baku outstanding). Rincian tiap Bahan Baku (Qty
  // SPK/Pakai/Sisa per baris) tidak ada di sini -- itu muncul di grid form Tambah BP setelah tombol
  // "+" diklik (lihat ambilSPK()). Seluruh hasil dikirim sekaligus (tabel di blade client-side, pola
  // sama dengan mastergiro).
  public function loadOutstanding() {
    // Parameter aplikasi lama :0 (pPotong) dan :1 (pProses) diisi 0 dan 0 -- SPK reguler (bukan
    // potong, bukan proses), sama dengan nilai yang disimpan sp_SPKJD dari halaman SPK. Subquery
    // meng-agregasi vwOutSPK_Pakai per NoBukti+Urut (abaikan KodePrs) -- lihat catatan di ambilSPK()
    // soal view ini pecah dua baris per NoBukti+Urut begitu SPK sudah punya BP tersimpan, yang kalau
    // tidak diagregasi bikin baris "hantu" QntPakai=0 selalu lolos filter walau sudah habis dipakai.
    return DB::connection('SML')->select(
      "SELECT DISTINCT A.NOBUKTI, B.TANGGAL, J.KodeBrg AS KODEBRG, BrJD.NAMABRG AS NAMABRG,
              J.Satuan AS Satuan, J.Qnt AS Qty, B.pBJ
       FROM (
         SELECT NoBukti, Urut, SUM(QntSPK) AS QntSPK, SUM(QntPakai) AS QntPakai
         FROM vwOutSPK_Pakai GROUP BY NoBukti, Urut
       ) A
       LEFT OUTER JOIN DBSPK B ON B.NOBUKTI = A.NoBukti
       LEFT OUTER JOIN DBSPKJD J ON J.NOBUKTI = A.NoBukti
       LEFT OUTER JOIN DBBARANG BrJD ON BrJD.KODEBRG = J.KodeBrg
       WHERE (A.QntSPK - A.QntPakai) > 0.005
         AND B.pPotong = 0
         AND B.pProses = 0 AND YEAR(B.TANGGAL) > 2022
       ORDER BY B.TANGGAL, A.NoBukti"
    );
  }

  // ===================== Form Tambah BP (tombol "+" OutStanding / Tambah di tab BP) =====================

  // Nomor Bukti BP -- pola BP/<NoUrut 5 digit>/<MMYY>/MM/<WIP|BJ>, sama dengan daftar di tab BP
  // (BP/00001/1026/MM/WIP, BP/00001/1026/MM/BJ). WIP dan BJ punya urutan sendiri-sendiri per
  // bulan+tahun; NoUrut = MAX(DBPenyerahanBhn.NoUrut)+1 untuk Nobukti yang polanya cocok. Pola
  // 'BP%/...' sengaja juga mencakup nomor berawalan BPS/ (mis. BPS/00006/1026/MM/WIP dari form
  // desktop) supaya urutannya tidak bentrok/mengulang.
  private function hitungNoBuktiBP($tipe, $bulan, $tahun) {
    $tipe = $tipe === 'BJ' ? 'BJ' : 'WIP';
    $mmyy = str_pad((int) $bulan, 2, '0', STR_PAD_LEFT) . str_pad(((int) $tahun) % 100, 2, '0', STR_PAD_LEFT);

    $row = DB::connection('SML')->selectOne(
      "SELECT MAX(CASE WHEN ISNUMERIC(NoUrut) = 1 THEN CAST(NoUrut AS INT) END) AS MaxUrut
       FROM DBPenyerahanBhn WHERE NoBukti LIKE :p",
      ['p' => "BP%/%/{$mmyy}/MM/{$tipe}"]
    );
    $urut = str_pad(((int) ($row->MaxUrut ?? 0)) + 1, 5, '0', STR_PAD_LEFT);

    return ['nobukti' => "BP/{$urut}/{$mmyy}/MM/{$tipe}", 'nourut' => $urut];
  }

  // Dipanggil blade tiap form dibuka (WIP/BJ ikut akhiran No. SPK). Belum disimpan ke mana pun.
  public function nextNoBukti(Request $req) {
    return response()->json($this->hitungNoBuktiBP($req->tipe, $req->bulan, $req->tahun));
  }

  // "Ambil SPK" -- baris yang akan diambil BP dari satu SPK. Isi & rumus sama dengan SELECT di
  // SP_INSPEMAKAI: Qnt yang ditampilkan = A.QNT (SP: Qnt1 NoSat=1 ? QNT : QNT*ISI, Qnt2 = QNT/ISI-
  // satuan; yang tampil di grid desktop = NoSat=1 ? Qnt1 : Qnt2, ujungnya sama dengan QNT SPK).
  // Satuan kosong di SPK (mis. dari BOM) ditampilkan dengan Sat1 barang. QntSPK/QntPakai/QntSisa
  // (dari vwOutSPK_Pakai, lihat loadOutstanding()) ikut dikirim di sini sebagai info per baris Bahan
  // Baku -- kolom yang sebelumnya ada di tabel OutStanding SPK, kini cuma tampil di grid form ini.
  // Baris yang sisanya sudah habis (QntPakai >= QntSPK, mis. sudah diambil penuh lewat BP lain)
  // DIKECUALIKAN di sini -- tidak ada gunanya ditawarkan lagi di form Tambah BP. $req->semua=1
  // (dipakai Detail dari tab OutStanding SPK, buttonDetailDariOS) MEMATIKAN pengecualian itu supaya
  // user bisa melihat SEMUA Bahan Baku SPK ini, dipakai atau belum -- cuma pratinjau, tidak menyimpan
  // apa pun baik dengan maupun tanpa semua=1.
  public function ambilSPK(Request $req) {
    // vwOutSPK_Pakai di-GROUP BY sampai ke KodePrs, dan KodePrs di DBPenyerahanBhn (header BP) tidak
    // pernah diisi SP_INSPEMAKAI (selalu NULL) sementara DBSPKDET.KodePrs terisi -- begitu SPK ini
    // sudah punya BP tersimpan, baris di view jadi PECAH dua per NoBukti+Urut (KodePrs beda).
    // Di-agregasi ulang di sini (abaikan KodePrs) supaya JOIN tidak melipatgandakan baris.
    $semua = $req->boolean('semua');
    return DB::connection('SML')->select(
      "SELECT A.URUT, A.NOBUKTI AS NoSPK, A.KODEBRG, Br.NAMABRG, A.NOSAT,
              ISNULL(NULLIF(A.SATUAN, ''), Br.SAT1) AS Sat, A.QNT AS Qnt,
              V.QntSPK, V.QntPakai, V.QntSisa
       FROM DBSPKDET A
       LEFT OUTER JOIN DBBARANG Br ON Br.KODEBRG = A.KODEBRG
       LEFT OUTER JOIN (
         SELECT NoBukti, Urut, SUM(QntSPK) AS QntSPK, SUM(QntPakai) AS QntPakai, SUM(QntSisa) AS QntSisa
         FROM vwOutSPK_Pakai GROUP BY NoBukti, Urut
       ) V ON V.NoBukti = A.NOBUKTI AND V.Urut = A.URUT
       WHERE A.NOBUKTI = :nospk"
         . ($semua ? '' : ' AND (ISNULL(V.QntSPK, A.QNT) - ISNULL(V.QntPakai, 0)) > 0.005') . "
       ORDER BY A.URUT",
      ['nospk' => $req->nospk]
    );
  }

  // Simpan BP -- meniru tombol "Ambil SPK" desktop: Exec SP_INSPEMAKAI (Nobukti, Nourut, NOSPK,
  // Tanggal, Kodegdg, PBHN, Shift, PBPRS, php02), di sini dipanggil saat Simpan (bukan saat form
  // dibuka) karena SP-nya langsung menulis header + semua baris ke DBPenyerahanBhn/DET -- memanggilnya
  // otomatis tiap "+" diklik akan meninggalkan BP yatim kalau form ditutup, dan Gudang belum dipilih
  // (FK ke DBGUDANG). PBHN, Shift, PBPRS, php02 = 0 untuk sementara (pBJ dihitung SP sendiri dari
  // 'BJ' di Nobukti). Nomor Bukti dihitung ULANG di sini supaya tidak bentrok kalau BP lain
  // tersimpan lebih dulu.
  public function simpanBP(Request $req) {
    $db = DB::connection('SML');
    $nospk = trim((string) $req->nospk);
    $kodegdg = trim((string) $req->kodegdg);

    if ($nospk === '') {
      return response()->json(['message' => 'Pilih SPK dari tab OutStanding SPK (tombol +)'], 422);
    }
    if ($kodegdg === '') {
      return response()->json(['message' => 'Pilih Gudang terlebih dahulu'], 422);
    }
    if (!$db->selectOne('SELECT 1 AS x FROM DBSPK WHERE NOBUKTI = ?', [$nospk])) {
      return response()->json(['message' => 'SPK tidak ditemukan'], 404);
    }
    if ((int) $db->selectOne('SELECT COUNT(*) AS n FROM DBSPKDET WHERE NOBUKTI = ?', [$nospk])->n === 0) {
      return response()->json(['message' => 'SPK tidak punya barang'], 422);
    }

    // Qnt yang diubah user di grid (qnt[<Urut baris SPK>] = nilai). SP_INSPEMAKAI selalu menyalin Qnt
    // SPK apa adanya, jadi nilai yang diubah diterapkan ke baris BP SETELAH SP jalan, dalam transaksi
    // yang sama. Tiap Urut harus baris SPK ini dan nilainya angka > 0.
    $qnt = is_array($req->qnt) ? $req->qnt : [];
    if (!$qnt) {
      return response()->json(['message' => 'Pilih setidaknya satu Bahan Baku'], 422);
    }
    $urutSPK = array_map(fn ($r) => (int) $r->URUT, $db->select('SELECT URUT FROM DBSPKDET WHERE NOBUKTI = ?', [$nospk]));

    // Batas Qnt per baris = QntSPK - QntPakai (vwOutSPK_Pakai) -- baris ini belum pernah diambil BP
    // sebelumnya (NOSPK/URUT belum ada di DBPenyerahanBhnDET untuk NoBukti BP yang baru ini), jadi
    // QntPakai di sini murni dari BP lain yang sudah tersimpan lebih dulu, bukan kontribusi sendiri.
    // Diagregasi per Urut (abaikan KodePrs) -- lihat catatan di ambilSPK() soal vwOutSPK_Pakai
    // pecah dua baris per NoBukti+Urut begitu SPK ini sudah punya BP tersimpan sebagian.
    $sisaPerUrut = [];
    foreach ($db->select('SELECT Urut, SUM(QntSPK) AS QntSPK, SUM(QntPakai) AS QntPakai FROM vwOutSPK_Pakai WHERE NoBukti = ? GROUP BY Urut', [$nospk]) as $r) {
      $sisaPerUrut[(int) $r->Urut] = (float) $r->QntSPK - (float) $r->QntPakai;
    }

    // Qnt = 0 berarti Bahan Baku ini sengaja TIDAK dipakai untuk BP ini (lihat tombol "Isi 0
    // Semua"/"Isi Sisa Semua" di grid) -- bukan nilai tidak valid, jadi batas sisa SPK cuma berlaku
    // untuk baris yang Qnt-nya > 0. Baris Qnt = 0 nanti ikut dibuang di bawah (sama seperti baris yang
    // tidak dikirim sama sekali).
    foreach ($qnt as $urut => $q) {
      if (!in_array((int) $urut, $urutSPK, true)) {
        return response()->json(['message' => 'Baris SPK tidak dikenal: ' . $urut], 422);
      }
      if (!is_numeric($q) || (float) $q < 0) {
        return response()->json(['message' => 'Qnt harus berupa angka 0 atau lebih'], 422);
      }
      if ((float) $q > 0) {
        $sisa = $sisaPerUrut[(int) $urut] ?? 0;
        if ((float) $q > $sisa + 0.005) {
          return response()->json(['message' => 'Qnt baris ' . $urut . ' melebihi sisa SPK (' . number_format($sisa, 2) . ')'], 422);
        }
      }
    }

    $qntPositif = array_filter($qnt, fn ($q) => (float) $q > 0);
    if (!$qntPositif) {
      return response()->json(['message' => 'Pilih setidaknya satu Bahan Baku (Qty lebih dari 0)'], 422);
    }

    // Shift: '-' (atau kosong) = 0, selain itu 1-4 (kolom DBPenyerahanBhn.Shif bertipe tinyint).
    $shiftIn = trim((string) $req->shift);
    $shift = ($shiftIn === '' || $shiftIn === '-') ? 0 : (int) $shiftIn;
    if ($shift < 0 || $shift > 4) {
      return response()->json(['message' => 'Shift tidak valid'], 422);
    }

    $tipe = substr($nospk, -3) === '/BJ' ? 'BJ' : 'WIP';
    $no =$this->hitungNoBuktiBP($tipe, $req->bulan, $req->tahun);

    try {
      $db->transaction(function () use ($db, $no, $nospk, $req, $kodegdg, $qntPositif, $shift) {
        $db->statement('exec SP_INSPEMAKAI ?,?,?,?,?,?,?,?,?', [
          $no['nobukti'],
          $no['nourut'],
          $nospk,
          $req->tanggal ?: date('Y-m-d'),
          $kodegdg,
          0,
          $shift,
          0,
          0,
        ]);

        // Rumus Qnt/Qnt2 sama dengan SP_INSPEMAKAI untuk qty yang ditampilkan di grid: NoSat=1 ->
        // Qnt = q; satuan lain -> Qnt = q * Isi; Qnt2 = q.
        foreach ($qntPositif as $urut => $q) {
          $q = round((float) $q, 2);
          $db->update(
            'UPDATE DBPenyerahanBhnDET
             SET Qnt = CASE WHEN NoSat = 1 THEN ? ELSE ? * ISNULL(Isi, 1) END, Qnt2 = ?
             WHERE Nobukti = ? AND Urut = ?',
            [$q, $q, $q, $no['nobukti'], (int) $urut]
          );
        }

        // SP_INSPEMAKAI menyalin SEMUA baris DBSPKDET milik SPK ini ke BP yang baru dibuat, dengan Qnt
        // penuh apa adanya -- SP tidak tahu soal Bahan Baku mana yang sebenarnya dipilih user di grid
        // Tambah BP (ambilSPK() sudah menyembunyikan baris yang sisanya habis dari grid, tapi SP tetap
        // menyisipkannya). Baris yang Urut-nya TIDAK ada di $qntPositif (tidak dipilih/ditampilkan user,
        // atau sengaja diisi 0) harus dibuang di sini -- kalau tidak, baris itu diam-diam memakai lagi
        // jatah Bahan Baku yang sebenarnya tidak dimaksudkan masuk BP ini (dobel pakai).
        $urutDipilih = array_map('intval', array_keys($qntPositif));
        $placeholder = implode(',', array_fill(0, count($urutDipilih), '?'));
        $db->delete(
          "DELETE FROM DBPenyerahanBhnDET WHERE Nobukti = ? AND Urut NOT IN ({$placeholder})",
          array_merge([$no['nobukti']], $urutDipilih)
        );
      });
    } catch (\Throwable $e) {
      return response()->json(['message' => 'Gagal menyimpan BP: ' . $e->getMessage()], 422);
    }

    if (!$db->selectOne('SELECT 1 AS x FROM DBPenyerahanBhn WHERE Nobukti = ?', [$no['nobukti']])) {
      return response()->json(['message' => 'BP tidak tersimpan (SP tidak menghasilkan data)'], 500);
    }

    return response()->json(['success' => true, 'nobukti' => $no['nobukti']]);
  }

  // Dropdown "Gudang" di form Tambah BP -- gudang aktif (DBGUDANG).
  public function listGudang() {
    return DB::connection('SML')->select(
      'SELECT KODEGDG, NAMA FROM DBGUDANG WHERE IsAktif = 1 ORDER BY KODEGDG'
    );
  }

  // Header + baris satu BP -- dipakai buttonDetail() dan buttonEdit() (form dibuka read-only/Koreksi).
  // Query pemuatan dari senior (header di-join ke baris, tidak ada baris = BP tidak ditemukan);
  // kolom placeholder Stok/QntBppB/QntBP/sisa (selalu 0) dan Isi2/NFix tidak dibawa. Qnt = yang
  // tampil di grid (NoSat=1 -> Qnt, selain itu Qnt2). Satuan kosong ditampilkan dengan Sat1 barang.
  // QntSPK/QntPakai ikut dikirim (dari vwOutSPK_Pakai, join NoSPK/UrutSPK) supaya Koreksi bisa
  // menampilkan & membatasi Qnt sama seperti Tambah BP (lihat ambilSPK()) -- QntPakai di sini TOTAL
  // apa adanya (termasuk kontribusi baris ini sendiri), sama persis dengan yang tampil di tab
  // OutStanding SPK/Tambah BP, supaya tidak terlihat seperti "belum pernah dipakai" padahal baris ini
  // sendiri yang memakainya. Batas maksimum Qty yang BOLEH diedit beda dari angka yang ditampilkan --
  // itu dikirim terpisah lewat Sisa (QntSPK - QntPakai baris lain + kontribusi baris ini sendiri),
  // supaya baris ini tetap bisa dikoreksi sampai batas SPK-nya sendiri, bukan "sisa setelah dirinya
  // sendiri" yang akan selalu 0 kalau baris ini sudah memakai semuanya.
  public function loadDetailBP(Request $req) {
    return DB::connection('SML')->select(
      "SELECT A.NoBukti, A.NoUrut, A.Tanggal, A.KodeGdg, A.NoBPPB, A.Shif, A.IsOtorisasi1,
              B.Urut, B.KodeBrg,
              CASE WHEN B.NoSat = 1 THEN B.Qnt ELSE B.Qnt2 END AS Qnt,
              B.Qnt AS Qnt1, B.Qnt2, B.Isi, B.NoSat,
              ISNULL(NULLIF(B.Sat, ''), D.SAT1) AS Sat,
              D.NamaBrg, B.UrutSPK, B.NoSatSPK,
              V.QntSPK,
              V.QntPakai,
              V.QntSPK - V.QntPakai + CASE WHEN B.NoSat = 1 THEN B.Qnt ELSE B.Qnt2 END AS Sisa
       FROM DBPenyerahanBhn A
       LEFT OUTER JOIN DBPenyerahanBhnDET B ON B.NoBukti = A.NoBukti
       LEFT OUTER JOIN DBBARANG D ON D.KodeBrg = B.KodeBrg
       LEFT OUTER JOIN (
         SELECT NoBukti, Urut, SUM(QntSPK) AS QntSPK, SUM(QntPakai) AS QntPakai
         FROM vwOutSPK_Pakai GROUP BY NoBukti, Urut
       ) V ON V.NoBukti = B.NoSPK AND V.Urut = B.UrutSPK
       WHERE A.NoBukti = ?
       ORDER BY B.Urut",
      [$req->nobukti]
    );
  }

  // Koreksi BP -- hanya Qnt per baris yang bisa diubah (qnt[<Urut>] = nilai): header BP (Tanggal,
  // Gudang, No. SPK, ...) tidak punya SP/query ubah, jadi dikunci di form -- sama seperti Koreksi SPK.
  // Rumus Qnt/Qnt2 sama dengan simpanBP(). Ditolak kalau BP sudah diotorisasi.
  public function updateBP(Request $req) {
    $db = DB::connection('SML');
    $nobukti = $req->nobukti;

    $bp = $db->selectOne(
      'SELECT IsOtorisasi1, IsOtorisasi2, IsOtorisasi3, IsOtorisasi4, IsOtorisasi5 FROM DBPenyerahanBhn WHERE Nobukti = ?',
      [$nobukti]
    );
    if (!$bp) {
      return response()->json(['message' => 'BP tidak ditemukan'], 404);
    }
    if ($bp->IsOtorisasi1 || $bp->IsOtorisasi2 || $bp->IsOtorisasi3 || $bp->IsOtorisasi4 || $bp->IsOtorisasi5) {
      return response()->json(['message' => 'BP sudah diotorisasi, tidak bisa dikoreksi'], 422);
    }

    $qnt = is_array($req->qnt) ? $req->qnt : [];
    if (!$qnt) {
      return response()->json(['message' => 'Tidak ada Qnt yang dikirim'], 422);
    }
    $baris = $db->select(
      "SELECT Urut, NoSPK, UrutSPK, CASE WHEN NoSat = 1 THEN Qnt ELSE Qnt2 END AS QntOwn
       FROM DBPenyerahanBhnDET WHERE Nobukti = ?",
      [$nobukti]
    );
    $urutBP = array_map(fn ($r) => (int) $r->Urut, $baris);

    // Batas Qnt per baris = QntSPK - QntPakai + kontribusi baris ini sendiri (QntOwn) -- QntPakai dari
    // vwOutSPK_Pakai sudah menghitung QntOwn baris ini (belum diubah), jadi ditambahkan balik supaya
    // baris ini boleh dikoreksi sampai batas SPK-nya sendiri, bukan sisa setelah dirinya sendiri.
    $baseByUrut = [];
    foreach ($baris as $r) {
      $baseByUrut[(int) $r->Urut] = $r;
    }
    // Qnt = 0 berarti Bahan Baku ini sengaja dihapus dari BP (lihat tombol "Isi 0 Semua"/"Isi Sisa
    // Semua" di grid) -- bukan nilai tidak valid. Baris Qnt = 0 dihapus dari DBPenyerahanBhnDET di
    // bawah (batas sisa SPK cuma berlaku untuk baris yang masih dipakai, Qnt > 0).
    foreach ($qnt as $urut => $q) {
      if (!in_array((int) $urut, $urutBP, true)) {
        return response()->json(['message' => 'Baris BP tidak dikenal: ' . $urut], 422);
      }
      if (!is_numeric($q) || (float) $q < 0) {
        return response()->json(['message' => 'Qnt harus berupa angka 0 atau lebih'], 422);
      }
      if ((float) $q > 0) {
        $r = $baseByUrut[(int) $urut];
        $v = $db->selectOne(
          'SELECT SUM(QntSPK) AS QntSPK, SUM(QntPakai) AS QntPakai FROM vwOutSPK_Pakai WHERE NoBukti = ? AND Urut = ?',
          [$r->NoSPK, $r->UrutSPK]
        );
        $sisa = ((float) ($v->QntSPK ?? 0)) - ((float) ($v->QntPakai ?? 0)) + (float) $r->QntOwn;
        if ((float) $q > $sisa + 0.005) {
          return response()->json(['message' => 'Qnt baris ' . $urut . ' melebihi sisa SPK (' . number_format($sisa, 2) . ')'], 422);
        }
      }
    }

    $qntPositif = array_filter($qnt, fn ($q) => (float) $q > 0);
    if (!$qntPositif) {
      return response()->json(['message' => 'BP harus punya setidaknya satu Bahan Baku (Qty lebih dari 0) -- gunakan Hapus BP untuk menghapus semuanya'], 422);
    }

    try {
      $db->transaction(function () use ($db, $nobukti, $qntPositif) {
        foreach ($qntPositif as $urut => $q) {
          $q = round((float) $q, 2);
          $db->update(
            'UPDATE DBPenyerahanBhnDET
             SET Qnt = CASE WHEN NoSat = 1 THEN ? ELSE ? * ISNULL(Isi, 1) END, Qnt2 = ?
             WHERE Nobukti = ? AND Urut = ?',
            [$q, $q, $q, $nobukti, (int) $urut]
          );
        }

        // Baris yang diisi 0 (atau tidak dikirim sama sekali) berarti sengaja dikeluarkan dari BP ini --
        // dihapus supaya tidak lagi menghitung sebagai pemakaian Bahan Baku (lihat catatan di atas).
        $urutDipilih = array_map('intval', array_keys($qntPositif));
        $placeholder = implode(',', array_fill(0, count($urutDipilih), '?'));
        $db->delete(
          "DELETE FROM DBPenyerahanBhnDET WHERE Nobukti = ? AND Urut NOT IN ({$placeholder})",
          array_merge([$nobukti], $urutDipilih)
        );
      });
    } catch (\Throwable $e) {
      return response()->json(['message' => 'Gagal menyimpan koreksi BP: ' . $e->getMessage()], 422);
    }

    return response()->json(['success' => true, 'nobukti' => $nobukti]);
  }

  // Hapus BP (satu BP utuh dari tab BP) -- sp_PenyerahanBhn Choice 'D' per baris (Nobukti + Urut +
  // NoSPK + UrutSPK); SP ikut menghapus header BP saat baris terakhir terhapus. Ditolak kalau BP tidak
  // ada atau sudah diotorisasi (level mana pun). Semua dalam satu transaksi; kalau header masih tersisa
  // tanpa baris, dihapus langsung.
  public function hapusBP(Request $req) {
    $db = DB::connection('SML');
    $nobukti = trim((string) $req->nobukti);

    $bp = $db->selectOne(
      'SELECT IsOtorisasi1, IsOtorisasi2, IsOtorisasi3, IsOtorisasi4, IsOtorisasi5 FROM DBPenyerahanBhn WHERE Nobukti = ?',
      [$nobukti]
    );
    if (!$bp) {
      return response()->json(['message' => 'BP tidak ditemukan'], 404);
    }
    if ($bp->IsOtorisasi1 || $bp->IsOtorisasi2 || $bp->IsOtorisasi3 || $bp->IsOtorisasi4 || $bp->IsOtorisasi5) {
      return response()->json(['message' => 'BP sudah diotorisasi, tidak bisa dihapus'], 422);
    }

    try {
      $db->transaction(function () use ($db, $nobukti) {
        $rows = $db->select('SELECT Urut, NoSPK, UrutSPK FROM DBPenyerahanBhnDET WHERE Nobukti = ? ORDER BY Urut DESC', [$nobukti]);
        foreach ($rows as $r) {
          $db->statement('exec sp_PenyerahanBhn ?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?', [
            'D', $nobukti, '', '1970-01-01', '', (int) $r->Urut, '', 0, 0, '', 0, (string) $r->NoSPK, 0, (int) $r->UrutSPK, 0, 0, '',
          ]);
        }
        $db->delete('DELETE FROM DBPenyerahanBhn WHERE Nobukti = ?', [$nobukti]);
      });
    } catch (\Throwable $e) {
      return response()->json(['message' => 'Gagal menghapus BP: ' . $e->getMessage()], 422);
    }

    return response()->json(['success' => true]);
  }

  // Otorisasi BP -- pola sama dengan Otorisasi SPK/menu satu-level lain (mis. MemorialKoreksiController):
  // UPDATE langsung header (DBPenyerahanBhn), level 1, MaxOL = 1. Dikembalikan jumlah baris terupdate
  // (1 = berhasil); BP yang sudah diotorisasi atau tidak ada tidak disentuh (0). Hak akses
  // (IsOtorisasi1 menu) dicek di sisi tombol, sama seperti menu lain.
  public function spOtorisasi(Request $req) {
    return DB::connection('SML')->update(
      "UPDATE DBPenyerahanBhn SET IsOtorisasi1 = 1, MaxOL = 1, OtoUser1 = :username, TglOto1 = :tanggal
       WHERE Nobukti = :nobukti AND ISNULL(IsOtorisasi1, 0) = 0",
      ['username' => \Auth::user()->username, 'tanggal' => date('Y-m-d 00:00:00'), 'nobukti' => $req->nobukti]
    );
  }

  // Batal Otorisasi BP -- keterangan (pket) wajib dari sisi tombol, dicatat lewat LoggingData('btloto')
  // seperti menu lain. Hanya BP yang memang sudah diotorisasi.
  public function spBatalOtorisasi(Request $req) {
    $res = DB::connection('SML')->update(
      "UPDATE DBPenyerahanBhn SET IsOtorisasi1 = 0, MaxOL = -1, OtoUser1 = '', TglOto1 = NULL
       WHERE Nobukti = :nobukti AND ISNULL(IsOtorisasi1, 0) = 1",
      ['nobukti' => $req->nobukti]
    );
    if ($res > 0) {
      app('App\Http\Controllers\GlobalController')->LoggingData('btloto', 'BP', $req->nobukti, $req->pket, 0, 'DBPenyerahanBhn');
    }
    return $res;
  }

  // Tab "BP" -- daftar Penyerahan Bahan per periode (bulan+tahun dikirim blade dari periode
  // aktif). Query dari senior; parameter aplikasi lama :0 (PBHN) dan :1 (PAlat) diisi 0 dan 0 untuk
  // sementara (sama dengan yang disimpan simpanBP()). Baris lama yang PBHN-nya masih NULL (mis.
  // nomor 'SML/...') tidak tampil di sini.
  // Periode (rentang Tanggal BP) -- pola sama dengan menu lain yang punya filter tanggal
  // (mis. ProduksiSPKController::loadAll()/ProduksiHasilProduksiController::index()): akhir
  // dibandingkan < hari berikutnya supaya BP yang Tanggal-nya punya jam (bukan 00:00:00) tidak
  // ikut terbuang. Menggantikan filter YEAR/MONTH tetap yang sebelumnya tidak bisa diubah user.
  public function loadBP(Request $req) {
    $kondisi = ['A.PBHN = ?', 'ISNULL(A.PAlat, 0) = ?'];
    $bindings = [0, 0];
    if ($req->filled('tglawal') && $req->filled('tglakhir')) {
      $kondisi[] = 'A.Tanggal >= ? AND A.Tanggal < DATEADD(day, 1, CAST(? AS datetime))';
      $bindings[] = $req->tglawal;
      $bindings[] = $req->tglakhir;
    }
    $where = implode(' AND ', $kondisi);

    return DB::connection('SML')->select(
      "SELECT A.NoBukti, A.Tanggal, A.KodeGdg,
              A.IsOtorisasi1, A.OtoUser1, A.TglOto1, A.IsOtorisasi2, A.OtoUser2, A.TglOto2,
              A.IsOtorisasi3, A.OtoUser3, A.TglOto3, A.IsOtorisasi4, A.OtoUser4, A.TglOto4,
              A.IsOtorisasi5, A.OtoUser5, A.TglOto5,
              CAST(CASE WHEN CASE WHEN A.IsOtorisasi1 = 1 THEN 1 ELSE 0 END +
                             CASE WHEN A.IsOtorisasi2 = 1 THEN 1 ELSE 0 END +
                             CASE WHEN A.IsOtorisasi3 = 1 THEN 1 ELSE 0 END +
                             CASE WHEN A.IsOtorisasi4 = 1 THEN 1 ELSE 0 END +
                             CASE WHEN A.IsOtorisasi5 = 1 THEN 1 ELSE 0 END = A.MaxOL THEN 0
                        ELSE 1
                   END AS BIT) NeedOtorisasi
       FROM DBPenyerahanBhn A
       WHERE {$where}
       ORDER BY A.pBJ, A.NoBukti",
      $bindings
    );
  }
}

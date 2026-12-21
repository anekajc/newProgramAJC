<?php

namespace App\Http\Controllers\Produksi;
use App\Http\Controllers\Controller;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

// Permintaan Tambahan -- REQUEST murni (DBPermintaanTambahan/DBPermintaanTambahanDet), BUKAN lagi
// pemicu langsung ke SPK (versi sebelumnya sempat begitu, 15 Des 2026 diubah atas permintaan user:
// "permintaan tambahan is the request, the acception into SPK comes inside Pemakaian Tambahan").
// User pilih SPK yang sudah diotorisasi -> isi Keterangan -> tambah baris Kode Barang -> Simpan HANYA
// menulis baris request (IsApprove=0, IsReject=0, tiap baris IsProses=0) -- TIDAK ada sp_SPK di sini
// sama sekali. Selama permintaan masih Pending (IsApprove=0 DAN IsReject=0) bisa di-Edit/Hapus penuh
// lewat halaman ini sendiri (CRUD). NoBuktiBP (nama kolom bawaan tabel, dari desain awal yang masih
// berbasis BP) dipakai ulang di sini untuk menyimpan No. SPK target -- bukan bug, kolomnya memang
// cuma itu yang tersedia di skema yang sudah dibuat user.
//
// Otorisasi (yang benar-benar memasukkan baris ke DBSPKDET lewat sp_SPK) dipindah ke Pemakaian
// Tambahan (tab "Outstanding PTB", lihat ProduksiPemakaianTambahanController::otorisasi()) -- begitu
// disetujui di sana, request ini jadi read-only (cuma Detail, Edit/Hapus ditolak server-side).
class ProduksiPermintaanTambahanController extends Controller
{
  public function index(Request $req) {
    $akses = app('App\Http\Controllers\GlobalController')->getAkses1('', $req->path());
    if (!$akses || !$akses->HASACCESS) {
        return redirect('/home');
    }
    $periode = app('App\Http\Controllers\GlobalController')->getPeriode();
    return view('produksi.produksipermintaantambahan', [
      "periode" => $periode,
      "akses" => $akses,
    ]);
  }

  // Nomor Bukti PTB -- pola PTB/<NoUrut 5 digit>/<MMYY>, urut per bulan+tahun (pola sama dengan
  // ProduksiPemakaianBahanController::hitungNoBuktiBP()).
  private function hitungNoBukti($bulan, $tahun) {
    $mmyy = str_pad((int) $bulan, 2, '0', STR_PAD_LEFT) . str_pad(((int) $tahun) % 100, 2, '0', STR_PAD_LEFT);
    $row = DB::connection('SML')->selectOne(
      "SELECT MAX(CASE WHEN ISNUMERIC(Nourut) = 1 THEN CAST(Nourut AS INT) END) AS MaxUrut
       FROM DBPermintaanTambahan WHERE Nobukti LIKE ?",
      ["PTB/%/{$mmyy}"]
    );
    $urut = str_pad(((int) ($row->MaxUrut ?? 0)) + 1, 5, '0', STR_PAD_LEFT);
    return ['nobukti' => "PTB/{$urut}/{$mmyy}", 'nourut' => $urut];
  }

  // Daftar permintaan (landing page), periode aktif (Tanggal header). Status dihitung dari
  // IsApprove/IsReject/QtyOto supaya blade tidak perlu menduplikasi logikanya -- 4 kemungkinan:
  // Ditolak, Sudah (semua baris lunas-oto), Sebagian (ada progres QtyOto tapi belum semua lunas),
  // Belum (belum ada progres sama sekali). Otorisasi (termasuk partial) ada di Pemakaian Tambahan,
  // lihat ProduksiPemakaianTambahanController::otorisasi().
  public function listAll(Request $req) {
    return DB::connection('SML')->select(
      "SELECT H.Nobukti, H.Tanggal, H.NoBuktiBP AS NoSPK, H.UserMinta, H.TglMinta, H.Keterangan,
              ISNULL(H.IsApprove,0) AS IsApprove, ISNULL(H.IsReject,0) AS IsReject, H.OtoUser, H.TglOto, H.KetTolak,
              CASE WHEN ISNULL(H.IsReject,0) = 1 THEN 'Ditolak'
                   WHEN ISNULL(H.IsApprove,0) = 1 THEN 'Sudah'
                   WHEN EXISTS (
                     SELECT 1 FROM DBPermintaanTambahanDet D WHERE D.Nobukti = H.Nobukti AND ISNULL(D.QtyOto,0) > 0
                   ) THEN 'Sebagian'
                   ELSE 'Belum' END AS Status
       FROM DBPermintaanTambahan H
       WHERE YEAR(H.Tanggal) = ? AND MONTH(H.Tanggal) = ?
       ORDER BY H.Tanggal DESC",
      [(int) $req->tahun, (int) $req->bulan]
    );
  }

  // Picker SPK (form Tambah/Edit) -- HANYA SPK yang sudah diotorisasi, periode aktif.
  public function listSPK(Request $req) {
    $search = $req->input('search.value');
    $start = (int) $req->input('start', 0);
    $length = (int) $req->input('length', 10);

    $kondisi = ['ISNULL(a.IsOtorisasi1, 0) = 1', 'YEAR(a.TANGGAL) = ?', 'MONTH(a.TANGGAL) = ?'];
    $bindings = [(int) $req->tahun, (int) $req->bulan];
    if (!empty($search)) {
      $kondisi[] = 'a.NOBUKTI LIKE ?';
      $bindings[] = "%{$search}%";
    }
    $where = 'WHERE ' . implode(' AND ', $kondisi);

    $total = DB::connection('SML')->selectOne(
      "SELECT COUNT(DISTINCT a.NOBUKTI) AS Total FROM DBSPK a {$where}",
      $bindings
    )->Total;

    $data = DB::connection('SML')->select(
      "SELECT NOBUKTI, TANGGAL, IsOtorisasi1, OtoUser1, TglOto1 FROM (
         SELECT a.NOBUKTI, a.TANGGAL, a.IsOtorisasi1, a.OtoUser1, a.TglOto1,
                ROW_NUMBER() OVER (ORDER BY a.NOBUKTI ASC) as RowNum
         FROM DBSPK a
         {$where}
       ) sub
       WHERE RowNum BETWEEN ? AND ?
       ORDER BY RowNum",
      array_merge($bindings, [$start + 1, $start + $length])
    );

    return response()->json([
      "draw" => intval($req->input('draw')),
      "recordsTotal" => $total,
      "recordsFiltered" => $total,
      "data" => $data,
    ]);
  }

  // Kode Barang yang SUDAH ada di satu SPK -- read-only di form Tambah/Edit, cuma referensi supaya
  // user tidak minta Kode Barang yang sebetulnya sudah ada.
  public function loadItemSPK(Request $req) {
    return DB::connection('SML')->select(
      "SELECT A.URUT, A.KODEBRG, B.NAMABRG, A.QNT,
              ISNULL(NULLIF(A.SATUAN, ''), B.SAT1) AS Sat
       FROM DBSPKDET A
       LEFT OUTER JOIN DBBARANG B ON B.KODEBRG = A.KODEBRG
       WHERE A.NOBUKTI = ?
       ORDER BY A.URUT",
      [$req->nobukti]
    );
  }

  // Picker Kode Barang -- sama persis dengan ProduksiPemakaianTambahanController::listBarang() (versi
  // lama).
  public function listBarang(Request $req) {
    $query = DB::connection('SML')->table('DBBARANG')->where('ISAKTIF', 1)->whereIn('KODEGRP', ['BB', 'BP']);
    $search = $req->input('search.value');
    if (!empty($search)) {
      $query->where(function ($q) use ($search) {
        $q->where('KODEBRG', 'like', "%{$search}%")
          ->orWhere('NAMABRG', 'like', "%{$search}%");
      });
    }
    $start = (int) $req->input('start', 0);
    $length = (int) $req->input('length', 10);
    $dataQuery = (clone $query)->select(
      'KODEBRG', 'NAMABRG', 'SAT1', 'ISI1',
      DB::raw('ROW_NUMBER() OVER (ORDER BY KODEBRG) as RowNum'),
      DB::raw('COUNT(*) OVER () as TotalCount')
    );
    $paged = DB::connection('SML')->query()->fromSub($dataQuery, 'sub');
    if ($length >= 0) { $paged->whereBetween('RowNum', [$start + 1, $start + $length]); }
    $data = $paged->get();
    $total = $data->isNotEmpty() ? (int) $data->first()->TotalCount : (clone $query)->count();
    return response()->json([
      "draw" => intval($req->input('draw')),
      "recordsTotal" => $total,
      "recordsFiltered" => $total,
      "data" => $data,
    ]);
  }

  // Detail satu permintaan -- header (termasuk Status Sudah/Sebagian/Belum/Ditolak, logika sama dengan
  // listAll()) + baris. QtyOto per baris = akumulasi Qty yang sudah diotorisasi partial/penuh di
  // Pemakaian Tambahan; IsProses jadi 1 begitu baris itu lunas (QtyOto >= Qnt).
  public function detail(Request $req) {
    $header = DB::connection('SML')->selectOne(
      "SELECT Nobukti, Tanggal, NoBuktiBP AS NoSPK, UserMinta, TglMinta, Keterangan,
              ISNULL(IsApprove,0) AS IsApprove, ISNULL(IsReject,0) AS IsReject, OtoUser, TglOto, KetTolak,
              CASE WHEN ISNULL(IsReject,0) = 1 THEN 'Ditolak'
                   WHEN ISNULL(IsApprove,0) = 1 THEN 'Sudah'
                   WHEN EXISTS (
                     SELECT 1 FROM DBPermintaanTambahanDet D WHERE D.Nobukti = DBPermintaanTambahan.Nobukti AND ISNULL(D.QtyOto,0) > 0
                   ) THEN 'Sebagian'
                   ELSE 'Belum' END AS Status
       FROM DBPermintaanTambahan WHERE Nobukti = ?",
      [$req->nobukti]
    );
    if (!$header) { return response()->json(['message' => 'Permintaan tidak ditemukan'], 404); }

    $items = DB::connection('SML')->select(
      "SELECT D.Urut, D.KodeBrg, B.NAMABRG, D.Qnt, B.SAT1 AS Sat, ISNULL(D.IsProses,0) AS IsProses, ISNULL(D.QtyOto,0) AS QtyOto
       FROM DBPermintaanTambahanDet D
       LEFT OUTER JOIN DBBARANG B ON B.KODEBRG = D.KodeBrg
       WHERE D.Nobukti = ?
       ORDER BY D.Urut",
      [$req->nobukti]
    );

    return response()->json(['header' => $header, 'items' => $items]);
  }

  // Validasi bersama Simpan/Update -- SPK harus ada & diotorisasi, items harus valid (Kode Barang
  // aktif, Qnt > 0, tidak dobel dalam satu submit).
  private function validasiForm($db, $nospk, $keterangan, $items) {
    if ($nospk === '') { return 'Pilih SPK terlebih dahulu'; }
    if ($keterangan === '') { return 'Keterangan wajib diisi'; }
    $spk = $db->selectOne('SELECT NOBUKTI, IsOtorisasi1 FROM DBSPK WHERE NOBUKTI = ?', [$nospk]);
    if (!$spk) { return 'SPK tidak ditemukan'; }
    if (!$spk->IsOtorisasi1) { return 'SPK belum diotorisasi'; }
    if (!$items) { return 'Tambah setidaknya satu Kode Barang'; }

    $kodeDipakai = [];
    foreach ($items as $it) {
      $kodebrg = trim((string) ($it['kodebrg'] ?? ''));
      $q = $it['qnt'] ?? null;
      if ($kodebrg === '') { return 'Kode Barang tidak boleh kosong'; }
      if (isset($kodeDipakai[$kodebrg])) { return 'Kode Barang ' . $kodebrg . ' dipilih dua kali'; }
      $kodeDipakai[$kodebrg] = true;
      if (!is_numeric($q) || (float) $q <= 0) { return 'Qnt ' . $kodebrg . ' harus berupa angka lebih dari 0'; }
      if (!$db->selectOne('SELECT 1 AS x FROM DBBARANG WHERE KODEBRG = ? AND ISAKTIF = 1', [$kodebrg])) { return 'Kode Barang ' . $kodebrg . ' tidak ditemukan atau tidak aktif'; }
    }
    return null;
  }

  // Simpan -- CREATE permintaan baru (header + baris). TIDAK menyentuh SPK sama sekali.
  public function simpan(Request $req) {
    $db = DB::connection('SML');
    $nospk = trim((string) $req->nospk);
    $keterangan = trim((string) $req->keterangan);
    $items = is_array($req->items) ? $req->items : [];

    $err = $this->validasiForm($db, $nospk, $keterangan, $items);
    if ($err) { return response()->json(['message' => $err], 422); }

    $periode = app('App\Http\Controllers\GlobalController')->getPeriode();
    $nb = $this->hitungNoBukti($periode->bulan, $periode->tahun);
    $username = \Auth::user()->username;

    $db->transaction(function () use ($db, $nb, $nospk, $keterangan, $items, $username) {
      $db->insert(
        'INSERT INTO DBPermintaanTambahan (Nobukti, Nourut, Tanggal, NoBuktiBP, UserMinta, TglMinta, Keterangan, IsApprove, IsReject)
         VALUES (?,?,GETDATE(),?,?,GETDATE(),?,0,0)',
        [$nb['nobukti'], $nb['nourut'], $nospk, $username, $keterangan]
      );
      $urut = 1;
      foreach ($items as $it) {
        $db->insert(
          'INSERT INTO DBPermintaanTambahanDet (Nobukti, Urut, KodeBrg, Qnt, IsProses) VALUES (?,?,?,?,0)',
          [$nb['nobukti'], $urut, trim((string) $it['kodebrg']), round((float) $it['qnt'], 2)]
        );
        $urut++;
      }
    });

    return response()->json(['success' => true, 'nobukti' => $nb['nobukti']]);
  }

  // Hanya permintaan yang masih Belum (IsApprove/IsReject keduanya 0 DAN belum ada baris yang
  // diotorisasi sebagian sekalipun, QtyOto semuanya 0) yang boleh diubah/dihapus -- begitu Pemakaian
  // Tambahan sudah menyentuh satu baris pun (Sebagian), Edit/Hapus di sini akan merusak baris SPKDET
  // yang sudah terlanjur masuk, jadi ditolak sama seperti Sudah/Ditolak.
  private function pastikanPending($db, $nobukti) {
    $header = $db->selectOne('SELECT IsApprove, IsReject FROM DBPermintaanTambahan WHERE Nobukti = ?', [$nobukti]);
    if (!$header) { return 'Permintaan tidak ditemukan'; }
    if ($header->IsApprove || $header->IsReject) { return 'Permintaan sudah diproses di Pemakaian Tambahan, tidak bisa diubah/dihapus'; }
    $adaProgres = $db->selectOne('SELECT 1 AS x FROM DBPermintaanTambahanDet WHERE Nobukti = ? AND ISNULL(QtyOto,0) > 0', [$nobukti]);
    if ($adaProgres) { return 'Permintaan sudah sebagian diotorisasi di Pemakaian Tambahan, tidak bisa diubah/dihapus'; }
    return null;
  }

  // Edit -- ganti SPK target/Keterangan/seluruh baris (baris lama dihapus, diganti baris baru).
  public function update(Request $req) {
    $db = DB::connection('SML');
    $nobukti = trim((string) $req->nobukti);

    $err = $this->pastikanPending($db, $nobukti);
    if ($err) { return response()->json(['message' => $err], 422); }

    $nospk = trim((string) $req->nospk);
    $keterangan = trim((string) $req->keterangan);
    $items = is_array($req->items) ? $req->items : [];

    $err = $this->validasiForm($db, $nospk, $keterangan, $items);
    if ($err) { return response()->json(['message' => $err], 422); }

    $db->transaction(function () use ($db, $nobukti, $nospk, $keterangan, $items) {
      $db->update('UPDATE DBPermintaanTambahan SET NoBuktiBP = ?, Keterangan = ? WHERE Nobukti = ?', [$nospk, $keterangan, $nobukti]);
      $db->delete('DELETE FROM DBPermintaanTambahanDet WHERE Nobukti = ?', [$nobukti]);
      $urut = 1;
      foreach ($items as $it) {
        $db->insert(
          'INSERT INTO DBPermintaanTambahanDet (Nobukti, Urut, KodeBrg, Qnt, IsProses) VALUES (?,?,?,?,0)',
          [$nobukti, $urut, trim((string) $it['kodebrg']), round((float) $it['qnt'], 2)]
        );
        $urut++;
      }
    });

    return response()->json(['success' => true, 'nobukti' => $nobukti]);
  }

  // Hapus -- hanya permintaan yang masih Pending.
  public function hapus(Request $req) {
    $db = DB::connection('SML');
    $nobukti = trim((string) $req->nobukti);

    $err = $this->pastikanPending($db, $nobukti);
    if ($err) { return response()->json(['message' => $err], 422); }

    $db->transaction(function () use ($db, $nobukti) {
      $db->delete('DELETE FROM DBPermintaanTambahanDet WHERE Nobukti = ?', [$nobukti]);
      $db->delete('DELETE FROM DBPermintaanTambahan WHERE Nobukti = ?', [$nobukti]);
    });

    return response()->json(['success' => true]);
  }
}

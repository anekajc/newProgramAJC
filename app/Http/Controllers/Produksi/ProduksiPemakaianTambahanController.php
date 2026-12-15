<?php

namespace App\Http\Controllers\Produksi;
use App\Http\Controllers\Controller;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

// Pemakaian Tambahan -- sisi OTORISASI dari Permintaan Tambahan (DBPermintaanTambahan/Det). Dua tab:
// "Outstanding PTB" (request yang masih Pending, IsApprove=0 DAN IsReject=0 -- buttonDetail +
// buttonOtorisasi) dan "Pemakaian Tambahan" (request yang SUDAH disetujui, IsApprove=1 -- riwayat,
// buttonDetail saja). otorisasi() adalah satu-satunya tempat baris Kode Barang permintaan BENAR-BENAR
// masuk ke DBSPKDET (sp_SPK Choice 'I' per baris, ditandai IsProses=1 kalau berhasil) -- menggantikan
// versi lama (BP-level tambahan langsung ke DBPenyerahanBhn, diarsipkan 15 Des 2026, lihat
// ProduksiPemakaianTambahanControllerOldVer15Des2026.php / produksipemakaiantambahanOldVer15Des2026.blade.php).
class ProduksiPemakaianTambahanController extends Controller
{
  public function index(Request $req) {
    $akses = app('App\Http\Controllers\GlobalController')->getAkses1('', $req->path());
    if (!$akses || !$akses->HASACCESS) {
        return redirect('/home');
    }
    $periode = app('App\Http\Controllers\GlobalController')->getPeriode();
    return view('produksi.produksipemakaiantambahan', [
      "periode" => $periode,
      "akses" => $akses,
    ]);
  }

  // Tab "Outstanding PTB" -- permintaan yang masih Pending, periode aktif (Tanggal header).
  public function listOutstanding(Request $req) {
    return DB::connection('SML')->select(
      "SELECT Nobukti, Tanggal, NoBuktiBP AS NoSPK, UserMinta, TglMinta, Keterangan
       FROM DBPermintaanTambahan
       WHERE ISNULL(IsApprove,0) = 0 AND ISNULL(IsReject,0) = 0
         AND YEAR(Tanggal) = ? AND MONTH(Tanggal) = ?
       ORDER BY Tanggal",
      [(int) $req->tahun, (int) $req->bulan]
    );
  }

  // Tab "Pemakaian Tambahan" -- permintaan yang SUDAH disetujui (riwayat), periode aktif.
  public function listApproved(Request $req) {
    return DB::connection('SML')->select(
      "SELECT Nobukti, Tanggal, NoBuktiBP AS NoSPK, UserMinta, TglMinta, Keterangan, OtoUser, TglOto
       FROM DBPermintaanTambahan
       WHERE ISNULL(IsApprove,0) = 1
         AND YEAR(Tanggal) = ? AND MONTH(Tanggal) = ?
       ORDER BY TglOto DESC",
      [(int) $req->tahun, (int) $req->bulan]
    );
  }

  // Detail satu permintaan -- header + baris. IsProses per baris menandai baris yang sudah benar-benar
  // masuk DBSPKDET (dipakai juga oleh ProduksiPermintaanTambahanController::detail(), struktur sama).
  public function detail(Request $req) {
    $header = DB::connection('SML')->selectOne(
      "SELECT Nobukti, Tanggal, NoBuktiBP AS NoSPK, UserMinta, TglMinta, Keterangan,
              ISNULL(IsApprove,0) AS IsApprove, ISNULL(IsReject,0) AS IsReject, OtoUser, TglOto, KetTolak
       FROM DBPermintaanTambahan WHERE Nobukti = ?",
      [$req->nobukti]
    );
    if (!$header) { return response()->json(['message' => 'Permintaan tidak ditemukan'], 404); }

    $items = DB::connection('SML')->select(
      "SELECT D.Urut, D.KodeBrg, B.NAMABRG, D.Qnt, B.SAT1 AS Sat, ISNULL(D.IsProses,0) AS IsProses
       FROM DBPermintaanTambahanDet D
       LEFT OUTER JOIN DBBARANG B ON B.KODEBRG = D.KodeBrg
       WHERE D.Nobukti = ?
       ORDER BY D.Urut",
      [$req->nobukti]
    );

    return response()->json(['header' => $header, 'items' => $items]);
  }

  // Otorisasi -- tiap baris yang IsProses=0 dicoba masuk ke DBSPKDET milik SPK target (sp_SPK Choice
  // 'I', parameter sama persis dengan ProduksiSPKController::spSPK() -- Urut dikirim 0 supaya SP yang
  // menghitung, KodePrs/UrutSPK dikirim kosong/0 karena baris ini manual, bukan hasil ledakan BOM).
  // Baris yang Kode Barang-nya sudah ada di SPK (ditambah manual langsung di SPK, atau lewat Otorisasi
  // permintaan lain) dilewati -- ditandai gagal tapi tidak fatal, SPK itu sendiri sumber kebenarannya.
  // Header ditandai IsApprove=1 begitu ADA SETIDAKNYA satu baris berhasil; kalau SEMUA baris gagal,
  // header TETAP Pending supaya bisa dicoba lagi (mis. kalau SPK-nya sempat belum diotorisasi).
  public function otorisasi(Request $req) {
    $db = DB::connection('SML');
    $nobukti = trim((string) $req->nobukti);

    $header = $db->selectOne(
      'SELECT Nobukti, NoBuktiBP, IsApprove, IsReject FROM DBPermintaanTambahan WHERE Nobukti = ?',
      [$nobukti]
    );
    if (!$header) { return response()->json(['message' => 'Permintaan tidak ditemukan'], 404); }
    if ($header->IsApprove || $header->IsReject) {
      return response()->json(['message' => 'Permintaan sudah diproses'], 422);
    }

    $nospk = trim((string) $header->NoBuktiBP);
    $spk = $db->selectOne('SELECT NOBUKTI, IsOtorisasi1 FROM DBSPK WHERE NOBUKTI = ?', [$nospk]);
    if (!$spk) { return response()->json(['message' => 'SPK target tidak ditemukan'], 404); }
    if (!$spk->IsOtorisasi1) { return response()->json(['message' => 'SPK target belum diotorisasi'], 422); }

    $items = $db->select(
      'SELECT Urut, KodeBrg, Qnt FROM DBPermintaanTambahanDet WHERE Nobukti = ? AND ISNULL(IsProses,0) = 0',
      [$nobukti]
    );
    if (!$items) { return response()->json(['message' => 'Tidak ada baris yang perlu diproses'], 422); }

    $hasil = [];
    $berhasil = 0;
    foreach ($items as $it) {
      $kodebrg = trim((string) $it->KodeBrg);
      $qnt = (float) $it->Qnt;

      $brg = $db->selectOne('SELECT KODEBRG, SAT1, ISI1 FROM DBBARANG WHERE KODEBRG = ? AND ISAKTIF = 1', [$kodebrg]);
      if (!$brg) {
        $hasil[] = ['kodebrg' => $kodebrg, 'sukses' => false, 'pesan' => 'Barang tidak aktif/tidak ditemukan'];
        continue;
      }
      if ($db->selectOne('SELECT 1 AS x FROM DBSPKDET WHERE NOBUKTI = ? AND KODEBRG = ?', [$nospk, $kodebrg])) {
        $hasil[] = ['kodebrg' => $kodebrg, 'sukses' => false, 'pesan' => 'Kode Barang sudah ada di SPK'];
        continue;
      }

      $sebelum = (int) $db->selectOne('SELECT COUNT(*) AS n FROM DBSPKDET WHERE NOBUKTI = ?', [$nospk])->n;
      try {
        $db->statement(
          'exec sp_SPK ?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?',
          [
            'I', $nospk, '1970-01-01', '', 0, 0, 0, '', 0,
            $kodebrg, 0, $brg->ISI1 ?: 1, $qnt, 0, $brg->SAT1, '', '',
            '1970-01-01', '', '', 0, '', 0, '', 0, '', '', '', 0, 0, 0, '', 0,
          ]
        );
      } catch (\Throwable $e) {
        \Log::error('otorisasi PTB ' . $nobukti . ' / ' . $kodebrg . ': ' . $e->getMessage());
      }
      $sesudah = (int) $db->selectOne('SELECT COUNT(*) AS n FROM DBSPKDET WHERE NOBUKTI = ?', [$nospk])->n;

      if ($sesudah > $sebelum) {
        $db->update('UPDATE DBPermintaanTambahanDet SET IsProses = 1 WHERE Nobukti = ? AND Urut = ?', [$nobukti, $it->Urut]);
        $hasil[] = ['kodebrg' => $kodebrg, 'sukses' => true, 'pesan' => 'Masuk ke SPK'];
        $berhasil++;
      } else {
        $hasil[] = ['kodebrg' => $kodebrg, 'sukses' => false, 'pesan' => 'Gagal masuk ke SPK (SP tidak menambah baris)'];
      }
    }

    if ($berhasil > 0) {
      $db->update(
        'UPDATE DBPermintaanTambahan SET IsApprove = 1, OtoUser = ?, TglOto = GETDATE() WHERE Nobukti = ?',
        [\Auth::user()->username, $nobukti]
      );
    }

    return response()->json(['success' => true, 'nobukti' => $nobukti, 'berhasil' => $berhasil, 'hasil' => $hasil]);
  }
}

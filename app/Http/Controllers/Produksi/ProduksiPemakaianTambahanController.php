<?php

namespace App\Http\Controllers\Produksi;
use App\Http\Controllers\Controller;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

// Pemakaian Tambahan -- sisi OTORISASI dari Permintaan Tambahan (DBPermintaanTambahan/Det). Dua tab:
// "Outstanding PTB" (request yang belum lunas-oto, IsApprove=0 DAN IsReject=0, Status Belum/Sebagian
// -- buttonDetail + buttonAdd/otorisasi partial) dan "Pemakaian Tambahan" (request yang SUDAH punya
// progres, Sudah/Sebagian -- riwayat, buttonDetail saja). otorisasi() adalah satu-satunya tempat baris
// Kode Barang permintaan BENAR-BENAR masuk ke BP (DBPenyerahanBhn/DET, sp_PenyerahanBhn Choice 'I' per
// baris, SATU Nobukti BP baru dibuat tiap kali form ini disimpan -- TIDAK PERNAH menyentuh DBSPKDET/SPK
// yang jadi tujuannya, cuma NoSPK = NoBppB di baris BP, UrutSPK/NoSatSPK = 0 karena bukan baris SPK
// literal). Qty boleh kurang dari sisa baris itu (partial), terakumulasi di
// DBPermintaanTambahanDet.QtyOto, baris lunas (IsProses=1) begitu QtyOto >= Qnt. Menggantikan dua
// desain sebelumnya: (1) versi pra-15-Des-2026 yang menambah baris ke BP yang SUDAH ADA (lihat
// ProduksiPemakaianTambahanControllerOldVer15Des2026.php / produksipemakaiantambahanOldVer15Des2026.blade.php)
// dan (2) percobaan 21-Des-2026 yang keliru menulis ke DBSPKDET lewat sp_SPK (dibatalkan/di-rollback
// hari yang sama setelah diketahui "boss"-nya mewajibkan hasil akhir ada di DBPenyerahanBhn/DET).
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

  // Tab "Outstanding PTB" -- permintaan yang masih Pending (BELUM lunas-oto), periode aktif (Tanggal
  // header). Status Belum/Sebagian dihitung dari QtyOto baris -- lihat catatan otorisasi() di bawah.
  public function listOutstanding(Request $req) {
    return DB::connection('SML')->select(
      "SELECT H.Nobukti, H.Tanggal, H.NoBuktiBP AS NoSPK, H.UserMinta, H.TglMinta, H.Keterangan,
              CASE WHEN EXISTS (
                     SELECT 1 FROM DBPermintaanTambahanDet D WHERE D.Nobukti = H.Nobukti AND ISNULL(D.QtyOto,0) > 0
                   ) THEN 'Sebagian' ELSE 'Belum' END AS Status
       FROM DBPermintaanTambahan H
       WHERE ISNULL(H.IsApprove,0) = 0 AND ISNULL(H.IsReject,0) = 0
         AND YEAR(H.Tanggal) = ? AND MONTH(H.Tanggal) = ?
       ORDER BY H.Tanggal",
      [(int) $req->tahun, (int) $req->bulan]
    );
  }

  // Tab "Pemakaian Tambahan" -- permintaan yang SUDAH punya progres otorisasi, lunas ATAU sebagian
  // (pola sama dengan "BP" di Pemakaian Bahan: begitu sebagian Qty-nya terpakai, riwayatnya langsung
  // kelihatan di sini, sementara sisanya TETAP juga tampil di Outstanding PTB -- lihat
  // listOutstanding() -- supaya masih bisa diotorisasi lagi dari sana). Satu Nobukti yang sama BISA
  // muncul di kedua tab sekaligus selama masih Sebagian.
  public function listApproved(Request $req) {
    return DB::connection('SML')->select(
      "SELECT H.Nobukti, H.Tanggal, H.NoBuktiBP AS NoSPK, H.UserMinta, H.TglMinta, H.Keterangan, H.OtoUser, H.TglOto,
              CASE WHEN ISNULL(H.IsApprove,0) = 1 THEN 'Sudah' ELSE 'Sebagian' END AS Status
       FROM DBPermintaanTambahan H
       WHERE (
               ISNULL(H.IsApprove,0) = 1
               OR EXISTS (SELECT 1 FROM DBPermintaanTambahanDet D WHERE D.Nobukti = H.Nobukti AND ISNULL(D.QtyOto,0) > 0)
             )
         AND YEAR(H.Tanggal) = ? AND MONTH(H.Tanggal) = ?
       ORDER BY H.TglOto DESC",
      [(int) $req->tahun, (int) $req->bulan]
    );
  }

  // Detail satu permintaan -- header + baris. QtyOto per baris = akumulasi Qty yang SUDAH berhasil masuk
  // BP (DBPenyerahanBhn/DET) lewat otorisasi() (bisa bertahap/partial, lihat catatan di sana); IsProses
  // jadi 1 begitu QtyOto >= Qnt (baris itu sendiri sudah lunas). Dipakai juga oleh
  // ProduksiPermintaanTambahanController::detail(), struktur sama.
  public function detail(Request $req) {
    $header = DB::connection('SML')->selectOne(
      "SELECT Nobukti, Tanggal, NoBuktiBP AS NoSPK, UserMinta, TglMinta, Keterangan,
              ISNULL(IsApprove,0) AS IsApprove, ISNULL(IsReject,0) AS IsReject, OtoUser, TglOto, KetTolak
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

  // Dropdown "Gudang" di form Otorisasi (sama persis dengan Pemakaian Bahan::listGudang()).
  public function listGudang() {
    return DB::connection('SML')->select(
      'SELECT KODEGDG, NAMA FROM DBGUDANG WHERE IsAktif = 1 ORDER BY KODEGDG'
    );
  }

  // Nomor Bukti BP baru -- pola & query identik dengan
  // ProduksiPemakaianBahanController::hitungNoBuktiBP() (BP/<NoUrut 5 digit>/<MMYY>/MM/<WIP|BJ>,
  // urutan tersendiri per tipe+bulan+tahun, pola 'BP%/...' sengaja mencakup juga BPS/).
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

  // Otorisasi -- PARTIAL, dan sekarang menulis ke BP (DBPenyerahanBhn/DET), BUKAN DBSPKDET. qty[Urut] =
  // jumlah yang mau diotorisasi SAAT INI untuk baris itu (boleh kurang dari sisa Qnt-nya, sisanya tetap
  // outstanding buat diotorisasi belakangan). Satu kali Simpan = SATU Nobukti BP baru (pola nomor sama
  // dengan tombol "+" Pemakaian Bahan, lihat hitungNoBuktiBP()), berisi HANYA baris yang diotorisasi kali
  // ini -- dibuat lewat sp_PenyerahanBhn Choice 'I' per baris (bukan SP_INSPEMAKAI, supaya SPK target
  // TIDAK PERNAH dibaca/disalin/disentuh baris DBSPKDET-nya): @NoBppB = NoSPK target (cuma dicatat di
  // baris BP sebagai referensi, BUKAN tempat insert), @UrutSPK = 0 dan @NoSatSPK = 0 (bukan baris SPK
  // literal, sama seperti pola versi arsip pra-15-Des-2026, lihat
  // ProduksiPemakaianTambahanControllerOldVer15Des2026::tambahItem()). QtyOto baris Permintaan Tambahan
  // BERTAMBAH sebesar jumlah yang berhasil; IsProses jadi 1 begitu QtyOto >= Qnt. Header ditandai
  // IsApprove=1 (Sudah) HANYA kalau SEMUA baris sudah lunas; kalau masih ada sisa di baris manapun,
  // header tetap Belum/Sebagian (lihat listOutstanding()/listApproved()) supaya bisa dicoba lagi.
  public function otorisasi(Request $req) {
    $db = DB::connection('SML');
    $nobukti = trim((string) $req->nobukti);
    $kodegdg = trim((string) $req->kodegdg);
    $qtyInput = is_array($req->qty) ? $req->qty : [];

    $header = $db->selectOne(
      'SELECT Nobukti, NoBuktiBP, IsApprove, IsReject FROM DBPermintaanTambahan WHERE Nobukti = ?',
      [$nobukti]
    );
    if (!$header) { return response()->json(['message' => 'Permintaan tidak ditemukan'], 404); }
    if ($header->IsApprove || $header->IsReject) {
      return response()->json(['message' => 'Permintaan sudah diproses'], 422);
    }
    if ($kodegdg === '') {
      return response()->json(['message' => 'Pilih Gudang terlebih dahulu'], 422);
    }
    if (!$db->selectOne('SELECT 1 AS x FROM DBGUDANG WHERE KODEGDG = ? AND IsAktif = 1', [$kodegdg])) {
      return response()->json(['message' => 'Gudang tidak valid'], 422);
    }

    $nospk = trim((string) $header->NoBuktiBP);
    $spk = $db->selectOne('SELECT NOBUKTI, IsOtorisasi1 FROM DBSPK WHERE NOBUKTI = ?', [$nospk]);
    if (!$spk) { return response()->json(['message' => 'SPK target tidak ditemukan'], 404); }
    if (!$spk->IsOtorisasi1) { return response()->json(['message' => 'SPK target belum diotorisasi'], 422); }

    $allItems = $db->select(
      'SELECT Urut, KodeBrg, Qnt, ISNULL(QtyOto,0) AS QtyOto FROM DBPermintaanTambahanDet WHERE Nobukti = ?',
      [$nobukti]
    );
    if (!$allItems) { return response()->json(['message' => 'Permintaan tidak punya baris'], 422); }
    $byUrut = [];
    foreach ($allItems as $it) { $byUrut[(int) $it->Urut] = $it; }

    $baris = [];
    foreach ($qtyInput as $urutKey => $jumlahMentah) {
      $urut = (int) $urutKey;
      if (!isset($byUrut[$urut])) { continue; }
      $it = $byUrut[$urut];
      $jumlah = round((float) $jumlahMentah, 2);
      if ($jumlah <= 0) { continue; }
      $sisa = round((float) $it->Qnt - (float) $it->QtyOto, 2);
      if ($jumlah > $sisa + 0.01) {
        return response()->json(['message' => 'Qty baris ' . $urut . ' melebihi sisa (' . number_format($sisa, 2) . ')'], 422);
      }
      $kodebrg = trim((string) $it->KodeBrg);
      $brg = $db->selectOne('SELECT KODEBRG, SAT1, ISI1 FROM DBBARANG WHERE KODEBRG = ? AND ISAKTIF = 1', [$kodebrg]);
      if (!$brg) {
        return response()->json(['message' => 'Barang ' . $kodebrg . ' tidak aktif/tidak ditemukan'], 422);
      }
      $baris[] = ['urut' => $urut, 'kodebrg' => $kodebrg, 'jumlah' => $jumlah, 'qtyOtoLama' => (float) $it->QtyOto, 'qnt' => (float) $it->Qnt, 'brg' => $brg];
    }

    if (!$baris) {
      return response()->json(['message' => 'Isi Qty setidaknya satu baris'], 422);
    }

    $tipe = substr($nospk, -3) === '/BJ' ? 'BJ' : 'WIP';
    $tahun = (int) $req->tahun ?: (int) date('Y');
    $bulan = (int) $req->bulan ?: (int) date('n');
    $no = $this->hitungNoBuktiBP($tipe, $bulan, $tahun);
    $tanggal = date('Y-m-d');

    try {
      $db->transaction(function () use ($db, $no, $nospk, $kodegdg, $tanggal, $baris, $nobukti) {
        foreach ($baris as $b) {
          $db->statement('exec sp_PenyerahanBhn ?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?', [
            'I', $no['nobukti'], $no['nourut'], $tanggal, $kodegdg,
            0,                          // @Urut -- dihitung SP
            $b['kodebrg'],
            $b['jumlah'],               // @Qnt
            1,                          // @NoSat
            $b['brg']->SAT1,            // @Sat
            $b['brg']->ISI1 ?: 1,       // @Isi
            $nospk,                     // @NoBppB -> DBPenyerahanBhnDET.NoSPK (referensi saja)
            $b['jumlah'],               // @Qnt2
            0,                          // @UrutSPK -- bukan baris SPK literal
            0,                          // @NoSatSPK
            0,                          // @IsSampel
            '',                         // @KodePrs
          ]);

          $qtyOtoBaru = round($b['qtyOtoLama'] + $b['jumlah'], 2);
          $lunas = $qtyOtoBaru >= round($b['qnt'], 2) - 0.01;
          $db->update(
            'UPDATE DBPermintaanTambahanDet SET QtyOto = ?, IsProses = ? WHERE Nobukti = ? AND Urut = ?',
            [$qtyOtoBaru, $lunas ? 1 : 0, $nobukti, $b['urut']]
          );
        }

        $belumLunas = $db->selectOne(
          'SELECT 1 AS x FROM DBPermintaanTambahanDet WHERE Nobukti = ? AND ISNULL(QtyOto,0) < Qnt - 0.01',
          [$nobukti]
        );
        $db->update(
          'UPDATE DBPermintaanTambahan SET IsApprove = ?, OtoUser = ?, TglOto = GETDATE() WHERE Nobukti = ?',
          [$belumLunas ? 0 : 1, \Auth::user()->username, $nobukti]
        );
      });
    } catch (\Throwable $e) {
      \Log::error('otorisasi PTB ' . $nobukti . ': ' . $e->getMessage());
      return response()->json(['message' => 'Gagal menyimpan ke BP: ' . $e->getMessage()], 422);
    }

    if (!$db->selectOne('SELECT 1 AS x FROM DBPenyerahanBhn WHERE Nobukti = ?', [$no['nobukti']])) {
      return response()->json(['message' => 'BP tidak tersimpan (SP tidak menghasilkan data)'], 500);
    }

    return response()->json(['success' => true, 'nobukti' => $nobukti, 'nobuktibp' => $no['nobukti'], 'jumlahBaris' => count($baris)]);
  }
}

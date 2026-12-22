<?php

namespace App\Http\Controllers\Report;
use App\Http\Controllers\Controller;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use App\Traits\AksesTrait;
use App\Traits\InformasiBarangTrait;

// Report > Gudang > Stock > Informasi Barang (dbmenureportweb 040709, href 'laporanstockinformasibarang').
// Dipindah dari newSML 2026-12-22. Daftar barang aktif beserta stock (1 gudang pilihan user,
// default GSML3), outstanding PO, outstanding SO dan stock marketing (stock + out PO - out SO)
// per hari ini. Query di App\Traits\InformasiBarangTrait (dipakai juga Gudang > Informasi Barang).
class LaporanStockInformasiBarangController extends Controller {
  use AksesTrait;
  use InformasiBarangTrait;

  public function index() {
    $akses = $this->cekAkses("laporanstockinformasibarang");
    if ($akses['userLoggedOut']) { return redirect('/'); }

    if ($akses['akses']->Access) {
      return view('report.reportstockinformasibarang' , [
        "akses" => $akses,
        "listGudang" => $this->listGudangInformasiBarang(),
      ]);
    } else {
      return redirect('/home');
    }
  }

  public function doReport(Request $req) {
    try {
      $gudang = $this->gudangInformasiBarang($req->query('inputGudang'));
      return response()->json($this->queryInformasiBarang($gudang));
    } catch (\Throwable $e) {
      Log::error('LaporanStockInformasiBarang doReport: ' . $e->getMessage());
      return response()->json(['message' => 'Gagal memuat data Informasi Barang'], 500);
    }
  }
}

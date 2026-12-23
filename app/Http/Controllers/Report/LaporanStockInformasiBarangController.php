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

  // Coba ulang + batas waktu PHP longgar ada di jalankanInformasiBarang() (InformasiBarangTrait).
  public function doReport(Request $req) {
    return $this->jalankanInformasiBarang($req->query('inputGudang'), 'LaporanStockInformasiBarang doReport');
  }
}

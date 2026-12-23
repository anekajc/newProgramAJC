<?php

namespace App\Http\Controllers\Gudang;
use App\Http\Controllers\Controller;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use App\Traits\InformasiBarangTrait;

// Gudang > Informasi Barang (DBMENUWEB 0607, href 'informasibarang'). Versi transaksi (layout
// newmasterTest, read-only) dari Report > Stock > Informasi Barang -- data & query sama
// (App\Traits\InformasiBarangTrait): stock 1 gudang pilihan user (default GSML3), out PO,
// out SO, stock marketing per hari ini. Dibuat 2026-12-22.
class InformasiBarangController extends Controller
{
  use InformasiBarangTrait;

  public function index(Request $req) {
    $akses = app('App\Http\Controllers\GlobalController')->getAkses1('0607' , $req->path());
    if(!$akses || !$akses->HASACCESS) {
      return redirect('/home');
    }

    // $periode wajib: dipakai header layout newmasterTest (badge periode).
    $periode = app('App\Http\Controllers\GlobalController')->getPeriode();

    return view('gudang.informasibarang' , [
      "periode" => $periode,
      "akses" => $akses,
      "listGudang" => $this->listGudangInformasiBarang(),
    ]);
  }

  // Coba ulang + batas waktu PHP longgar ada di jalankanInformasiBarang() (InformasiBarangTrait).
  public function loadAll(Request $req) {
    return $this->jalankanInformasiBarang($req->query('gudang'), 'InformasiBarang loadAll');
  }
}

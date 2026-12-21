<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Produksi\ProduksiBomController;
use App\Http\Controllers\Produksi\ProduksiSPKController;
use App\Http\Controllers\Produksi\ProduksiHasilProduksiController;
use App\Http\Controllers\Produksi\ProduksiPemakaianBahanController;
use App\Http\Controllers\Produksi\ProduksiPemakaianTambahanController;
use App\Http\Controllers\Produksi\ProduksiPermintaanTambahanController;

// BOM ==========================================================
Route::get('/produksibom', [ProduksiBomController::class, 'index'])->middleware('auth');
Route::get('/produksibomloadallbarang', [ProduksiBomController::class, 'loadAllBarang'])->middleware('auth');
Route::get('/produksibomnextkodebom', [ProduksiBomController::class, 'nextKodeBom'])->middleware('auth');
Route::post('/produksibomsetdefault', [ProduksiBomController::class, 'setDefault'])->middleware('auth');
Route::post('/produksibomhapusbom', [ProduksiBomController::class, 'hapusBom'])->middleware('auth');
Route::post('/produksibomcleanupemptybom', [ProduksiBomController::class, 'cleanupEmptyBom'])->middleware('auth');
Route::get('/produksibomlistbom', [ProduksiBomController::class, 'listBom'])->middleware('auth');
Route::get('/produksibombundle', [ProduksiBomController::class, 'bomBundle'])->middleware('auth');
Route::get('/produksibomlistproses', [ProduksiBomController::class, 'listProses'])->middleware('auth');
Route::get('/produksibomlistprosesflagged', [ProduksiBomController::class, 'listProsesFlagged'])->middleware('auth');
Route::post('/produksibomspbomproses', [ProduksiBomController::class, 'spBOMProses'])->middleware('auth');
Route::get('/produksibomlistkodebarang', [ProduksiBomController::class, 'listKodeBarang'])->middleware('auth');
Route::post('/produksibomspbom', [ProduksiBomController::class, 'spBOM'])->middleware('auth');
Route::get('/produksibomlistdetail', [ProduksiBomController::class, 'listDetail'])->middleware('auth');
Route::get('/produksibomlistdetailbybom', [ProduksiBomController::class, 'listDetailByBom'])->middleware('auth');

//SPK ===============================================================

Route::get('/produksispk', [ProduksiSPKController::class, 'index'])->middleware('auth');
Route::get('/produksispkloadall', [ProduksiSPKController::class, 'loadAll'])->middleware('auth');
Route::get('/produksispklistdetail', [ProduksiSPKController::class, 'listDetail'])->middleware('auth');
Route::get('/produksispknextnobukti', [ProduksiSPKController::class, 'nextNoBukti'])->middleware('auth');
Route::get('/produksispklistmesin', [ProduksiSPKController::class, 'listMesin'])->middleware('auth');
Route::get('/produksispklistbarangjadi', [ProduksiSPKController::class, 'listBarangJadiBrowse'])->middleware('auth');
Route::get('/produksispklistbombybarang', [ProduksiSPKController::class, 'listBomByBarang'])->middleware('auth');
Route::get('/produksispklistbj', [ProduksiSPKController::class, 'listBJ'])->middleware('auth');
Route::get('/produksispkheader', [ProduksiSPKController::class, 'header'])->middleware('auth');
Route::post('/produksispkhapus', [ProduksiSPKController::class, 'hapusSPK'])->middleware('auth');
Route::post('/produksispkspotorisasi', [ProduksiSPKController::class, 'spOtorisasi'])->middleware('auth');
Route::post('/produksispkspbatalotorisasi', [ProduksiSPKController::class, 'spBatalOtorisasi'])->middleware('auth');
Route::get('/produksispklistproses', [ProduksiSPKController::class, 'listProsesSPK'])->middleware('auth');
Route::post('/produksispkspspkjd', [ProduksiSPKController::class, 'spSPKJD'])->middleware('auth');
Route::post('/produksispkspspk', [ProduksiSPKController::class, 'spSPK'])->middleware('auth');

// HASIL PRODUKSI ======================================================
Route::get('/produksihasilproduksi', [ProduksiHasilProduksiController::class, 'index'])->middleware('auth');
Route::get('/produksihasilproduksiloadall', [ProduksiHasilProduksiController::class, 'loadAll'])->middleware('auth');
Route::get('/produksihasilproduksinextnobukti', [ProduksiHasilProduksiController::class, 'nextNoBukti'])->middleware('auth');
Route::get('/produksihasilproduksidetail', [ProduksiHasilProduksiController::class, 'detail'])->middleware('auth');
Route::get('/produksihasilproduksilistspk', [ProduksiHasilProduksiController::class, 'listSPK'])->middleware('auth');
Route::get('/produksihasilproduksilistbarangavalan', [ProduksiHasilProduksiController::class, 'listBarangAvalan'])->middleware('auth');
Route::get('/produksihasilproduksilistbarangspk', [ProduksiHasilProduksiController::class, 'listBarangSPK'])->middleware('auth');
Route::get('/produksihasilproduksilistgudang', [ProduksiHasilProduksiController::class, 'listGudang'])->middleware('auth');
Route::get('/produksihasilproduksilistproses', [ProduksiHasilProduksiController::class, 'listProses'])->middleware('auth');
Route::post('/produksihasilproduksispitem', [ProduksiHasilProduksiController::class, 'spItem'])->middleware('auth');
Route::post('/produksihasilproduksihapusitem', [ProduksiHasilProduksiController::class, 'spHapusItem'])->middleware('auth');
Route::post('/produksihasilproduksiotorisasi', [ProduksiHasilProduksiController::class, 'updateOtorisasi'])->middleware('auth');
Route::post('/produksihasilproduksibatalotorisasi', [ProduksiHasilProduksiController::class, 'updateBatalOtorisasi'])->middleware('auth');

// PEMAKAIAN BAHAN ======================================

Route::get('/produksipemakaianbahan', [ProduksiPemakaianBahanController::class, 'index'])->middleware('auth');
Route::get('/produksipemakaianbahanloadoutstanding', [ProduksiPemakaianBahanController::class, 'loadOutstanding'])->middleware('auth');
Route::get('/produksipemakaianbahanloadbp', [ProduksiPemakaianBahanController::class, 'loadBP'])->middleware('auth');
Route::get('/produksipemakaianbahannextnobukti', [ProduksiPemakaianBahanController::class, 'nextNoBukti'])->middleware('auth');
Route::get('/produksipemakaianbahanlistgudang', [ProduksiPemakaianBahanController::class, 'listGudang'])->middleware('auth');
Route::get('/produksipemakaianbahanambilspk', [ProduksiPemakaianBahanController::class, 'ambilSPK'])->middleware('auth');
Route::post('/produksipemakaianbahansimpanbp', [ProduksiPemakaianBahanController::class, 'simpanBP'])->middleware('auth');
Route::get('/produksipemakaianbahanloaddetailbp', [ProduksiPemakaianBahanController::class, 'loadDetailBP'])->middleware('auth');
Route::post('/produksipemakaianbahanupdatebp', [ProduksiPemakaianBahanController::class, 'updateBP'])->middleware('auth');
Route::post('/produksipemakaianbahanhapusbp', [ProduksiPemakaianBahanController::class, 'hapusBP'])->middleware('auth');
Route::post('/produksipemakaianbahanspotorisasi', [ProduksiPemakaianBahanController::class, 'spOtorisasi'])->middleware('auth');
Route::post('/produksipemakaianbahanspbatalotorisasi', [ProduksiPemakaianBahanController::class, 'spBatalOtorisasi'])->middleware('auth');

// PEMAKAIAN TAMBAHAN -- sisi otorisasi Permintaan Tambahan (tab Outstanding PTB/Pemakaian Tambahan).
// Versi BP-level lama diarsipkan di ProduksiPemakaianTambahanControllerOldVer15Des2026.php /
// produksipemakaiantambahanOldVer15Des2026.blade.php (tidak dirutekan).
Route::get('/produksipemakaiantambahan', [ProduksiPemakaianTambahanController::class, 'index'])->middleware('auth');
Route::get('/produksipemakaiantambahanlistoutstanding', [ProduksiPemakaianTambahanController::class, 'listOutstanding'])->middleware('auth');
Route::get('/produksipemakaiantambahanlistapproved', [ProduksiPemakaianTambahanController::class, 'listApproved'])->middleware('auth');
Route::get('/produksipemakaiantambahandetail', [ProduksiPemakaianTambahanController::class, 'detail'])->middleware('auth');
Route::get('/produksipemakaiantambahanlistgudang', [ProduksiPemakaianTambahanController::class, 'listGudang'])->middleware('auth');
Route::post('/produksipemakaiantambahanotorisasi', [ProduksiPemakaianTambahanController::class, 'otorisasi'])->middleware('auth');

// PERMINTAAN TAMBAHAN -- request murni (CRUD), tidak lagi menyentuh SPK langsung.
Route::get('/produksipermintaantambahan', [ProduksiPermintaanTambahanController::class, 'index'])->middleware('auth');
Route::get('/produksipermintaantambahanlistall', [ProduksiPermintaanTambahanController::class, 'listAll'])->middleware('auth');
Route::get('/produksipermintaantambahanlistspk', [ProduksiPermintaanTambahanController::class, 'listSPK'])->middleware('auth');
Route::get('/produksipermintaantambahanloaditemspk', [ProduksiPermintaanTambahanController::class, 'loadItemSPK'])->middleware('auth');
Route::get('/produksipermintaantambahanlistbarang', [ProduksiPermintaanTambahanController::class, 'listBarang'])->middleware('auth');
Route::get('/produksipermintaantambahandetail', [ProduksiPermintaanTambahanController::class, 'detail'])->middleware('auth');
Route::post('/produksipermintaantambahansimpan', [ProduksiPermintaanTambahanController::class, 'simpan'])->middleware('auth');
Route::post('/produksipermintaantambahanupdate', [ProduksiPermintaanTambahanController::class, 'update'])->middleware('auth');
Route::post('/produksipermintaantambahanhapus', [ProduksiPermintaanTambahanController::class, 'hapus'])->middleware('auth');

//========================================================================================================================================

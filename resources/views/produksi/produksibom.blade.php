@extends('newmasterTest')
@section('buttons')

@endsection
@section('page-title', 'Bills of Material')

{{-- Browser BOM 4 panel, mengikuti tampilan lama (System Inventory Control > BOM):
     kiri = daftar Barang Jadi/WIP (po-toolbar + data-table server-side, gaya SO/Master),
     kanan = 3 panel bertingkat (Daftar BOM -> Daftar Proses + Detail BOM) yang terisi lewat
     AJAX begitu baris kiri/BOM diklik. Baru tahap browse (Read) -- buttonAdd()/buttonEdit()/
     submitPrint() masih placeholder, menunggu endpoint Tambah/Koreksi/Cetak. --}}
@section('css')
<link rel="stylesheet"
    href="{!! URL::asset('css/report-table.css') !!}?v={{ @filemtime(base_path('public/css/report-table.css')) ?: '1' }}">
<link rel="stylesheet"
    href="{!! URL::asset('css/po-table-header.css') !!}?v={{ @filemtime(base_path('public/css/po-table-header.css')) ?: '1' }}">
<link rel="stylesheet"
    href="{!! URL::asset('css/picker-kas.css') !!}?v={{ @filemtime(base_path('public/css/picker-kas.css')) ?: '1' }}">
<link rel="stylesheet"
    href="{!! URL::asset('css/produksi-oval.css') !!}?v={{ @filemtime(base_path('public/css/produksi-oval.css')) ?: '1' }}">
<style>

  /* Halaman ini harus muat 1 layar (tidak discroll) -- #content adalah wrapper layout
     newmasterTest yang sebenarnya discroll (overflow-y:auto bawaan), tapi dia sendiri
     sudah dibatasi tinggi lewat flex:1 di dalam .main (flex-column, overflow:hidden).
     Jadi rantai flex sebenarnya sudah ada, cuma #content-blade/.po-list-page di
     bawahnya masih div polos (height:auto) -- itu yang bikin isinya meluber dan
     memaksa #content ikut discroll. Override di sini cuma berlaku selagi stylesheet
     halaman ini dimuat (page-scoped), bukan mengedit file css global. */
  #content {
    overflow: hidden !important;
    display: flex;
    flex-direction: column;
  }

  #content-blade {
    flex: 1;
    min-height: 0;
    display: flex;
    flex-direction: column;
  }

  .po-list-page {
    flex: 1;
    min-height: 0;
    display: flex;
    flex-direction: column;
  }

  .pb-panel-title {
    font-weight: 700;
    font-size: 14px;
    color: var(--rt-ink, #1f2430);
    padding: 12px 16px;
    border-bottom: 1px solid var(--rt-border-soft, #EDEEF3);
  }

  .pb-panel-title .pb-sub {
    font-weight: 600;
    color: #2563eb;
  }
/* 
  {{-- Disamakan gayanya dengan .data-table PO (gray thead, garis tipis per baris, tanpa
       kotak per sel -- lihat purchaseOrder.blade.php's #tabel_add/.data-table), tapi padding
       dibikin lebih rapat (6px/10px, bukan 11-12px) karena 3 panel kanan ini jauh lebih
       sempit dari tabel PO -- bukan sekadar pakai class data-table apa adanya. Dipakai juga
       di modalProduksiBOM.blade.php (grid Daftar Proses/Detail BOM) supaya satu gaya. --}} */
  .pb-sub-table {
    width: 100%;
    margin: 0;
    border-collapse: collapse;
    font-size: 13px;
  }

  .pb-sub-table th,
  .pb-sub-table td {
    padding: 6px 10px;
    border-bottom: 1px solid #f3f4f6;
  }

  .pb-sub-table th {
    text-align: left;
    background: #f9fafb;
    color: #6b7280;
    font-weight: 600;
    text-transform: uppercase;
    font-size: 11px;
    letter-spacing: .04em;
    border-bottom: 1px solid #e5e7eb;
  }

  .pb-sub-table tbody tr:last-child td {
    border-bottom: none;
  }

  .pb-sub-table tbody tr:hover td {
    background: #f9fafb;
  }

  .pb-sub-table tbody tr.pb-row-selected td {
    background: #fff3b0;
  }

  #tabel tbody tr {
    cursor: pointer;
  }

  #tabel tbody tr.pb-row-selected {
    background: #fff3b0 !important;
  }

  /* {{-- Grid "Daftar Proses" di modal Tambah/Edit BOM (modalProduksiBOM.blade.php) -- baris
       bisa diklik untuk menentukan KodePrs aktif dipakai Tambah Detail BOM
       (pbModalPilihProses()), styling disorot sama dengan panel kiri/kanan di halaman
       utama (.pb-row-selected). --}} */
  #tabel_proses_modal tbody tr.pb-modal-pilih-proses {
    cursor: pointer;
  }

  #tabel_proses_modal tbody tr:hover {
    background: #f8f9fc;
  }

  #tabel_proses_modal tbody tr.pb-row-selected {
    background: #fff3b0 !important;
  }

  .pb-right-col {
    display: flex;
    flex-direction: column;
    gap: 16px;
  }

  /* Dua kolom (tabel kiri + 3 panel kanan) diregang mengisi 1 layar penuh lewat rantai
     flex murni (#content -> #content-blade -> .po-list-page -> baris ini), bukan lagi JS
     pixel-measurement -- lihat override #content/#content-blade/.po-list-page di atas. */
  .pb-main-row {
    flex: 1;
    min-height: 0;
    align-items: stretch;
  }

  /* Bootstrap .row = flex-wrap:wrap. Di container wrap, tinggi "garis" (line) flex ditentukan
     ISI kolom terpanjang, bukan tinggi container -- jadi kolom kiri berisi 50-100 baris
     membuat garis (dan kolom kanan yang ikut stretch) memanjang melewati layar, walau
     .pb-main-row sudah diberi height inline oleh pbAturTinggi(). nowrap = satu garis yang
     tingginya dipaksa sama dengan tinggi container, kelebihan isi tidak lagi memuaikannya. */
  .row.pb-main-row {
    flex-wrap: nowrap;
    overflow: hidden;
  }

  .pb-left-col,
  .pb-right-col {
    display: flex;
    flex-direction: column;
    min-height: 0;
  }

  .pb-left-col .card {
    flex: 1;
    display: flex;
    flex-direction: column;
    min-height: 0;
  }

  /* po-table-header.css punya :where(.po-list-page) .card { display:block !important },
     jadi .card di atas TIDAK benar-benar jadi flex container (cuma ukurannya sendiri yang
     ikut flex:1 dari .pb-left-col) -- height:100% di sini supaya .card-body tetap dapat
     tinggi pasti dari .card walau .card-nya sendiri bukan flex, lalu .card-body baru yang
     jadi flex container sungguhan untuk #tabel_wrapper di bawahnya. */
  .pb-left-col .card-body {
    height: 100%;
    box-sizing: border-box;
    display: flex;
    flex-direction: column;
    min-height: 0;
  }

  /* overflow:hidden menahan isi #tabel_wrapper (po-table-wrap + baris info/pagination) supaya
     tidak meluber keluar kartu kalau totalnya sedikit lebih tinggi dari ruang yang ada --
     po-table-wrap-nya sendiri yang discroll (overflow:auto bawaan .po-table-wrap), bukan
     keseluruhan wrapper. */
  #tabel_wrapper {
    flex: 1;
    display: flex;
    flex-direction: column;
    min-height: 0;
    overflow: hidden;
  }

  /* max-height:none !important supaya menang atas inline max-height yang ditulis
     MasterList.aturTinggi() (rumusnya untuk layout 1 kolom, tidak cocok di sini) --
     tinggi po-table-wrap yang sebenarnya diatur rantai flex (flex:1 1 auto + min-height:0)
     di atas, bukan nilai inline itu. */
  #tabel_wrapper .po-table-wrap {
    flex: 1 1 auto;
    min-height: 0;
    max-height: none !important;
  }

  /* Baris info ("Showing x to y...") DataTables bawaan (dom cuma 'i' sekarang - token 'p'
     dilepas dari dom string di loadAll(), paginationnya diganti #pbPager custom di bawah).
     flex-shrink:0 supaya baris ini tidak pernah terdesak sampai 0 tinggi oleh po-table-wrap
     di atasnya. */
  .pb-left-col #tabel_wrapper > .row {
    margin: 0;
    flex: 0 0 auto;
    text-align: center;
    padding: 4px 16px;
  }

  /* Pager custom (#pbPager, diisi pbRenderPager()) - tombol kecil & rapat, beda dari
     pagination Bootstrap bawaan DataTables yang lebar/renggang dan gampang meluber untuk
     18 ribuan baris (1840 halaman). Scroll horizontal kalau tetap tidak muat. */
  .pb-pager {
    flex: 0 0 auto;
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 6px;
    flex-wrap: nowrap;
    overflow-x: auto;
    padding: 8px 16px 12px;
  }

  .pb-pg-btn {
    flex: 0 0 auto;
    min-width: 34px;
    height: 34px;
    padding: 0 8px;
    border: 1px solid var(--rt-border, #E7E8F0);
    background: #fff;
    border-radius: 6px;
    font-size: 13.5px;
    line-height: 1;
    color: #1f2430;
    cursor: pointer;
  }

  .pb-pg-btn:hover:not(:disabled) {
    background: #f3f4f8;
  }

  .pb-pg-btn:disabled {
    opacity: .4;
    cursor: default;
  }

  .pb-pg-btn.pb-pg-active {
    background: #2563eb;
    border-color: #2563eb;
    color: #fff;
  }

  .pb-pg-ellipsis {
    flex: 0 0 auto;
    padding: 0 2px;
    color: #9297A8;
    font-size: 13px;
  }

  .pb-right-col .card {
    flex: 1;
    display: flex;
    flex-direction: column;
    min-height: 0;
  }

  /* po-table-header.css punya :where(.po-list-page) .card { display:block !important },
     jadi .card di atas TIDAK benar-benar jadi flex container sendiri (lihat catatan sama
     di .pb-left-col .card-body) -- .pb-card-inner di sini yang jadi flex container
     sungguhan, dapat tinggi pasti dari .card lewat height:100%. */
  .pb-right-col .pb-card-inner {
    height: 100%;
    box-sizing: border-box;
    display: flex;
    flex-direction: column;
    min-height: 0;
  }

  .pb-right-col .pb-card-inner > div[style*="overflow-x"] {
    flex: 1;
    overflow-y: auto;
    min-height: 0;
  }

  /* Tinggi <td> SEMUA tabel di halaman ini disamakan dengan baris Detail BOM (tinggi baris
     "natural" .pb-sub-table: font 13px + padding 6px atas/bawah = ~32px). Sebelumnya beda-beda:
     tombol aksi (.btn-action-sm 30px + margin 2px) membuat baris Daftar BOM jadi ~46px, dan
     #tabel (Kode Barang) ber-padding 12px + tabelnya diregang height:95% sampai ~56px per baris.
     Tinggi dikunci eksplisit di sini (padding vertikal 0 + height 32px) dan tombol aksi
     diperkecil supaya muat di dalam 32px itu, jadi semua tabel punya tinggi baris yang sama
     tanpa tergantung isi selnya. */
  #tabel tbody td,
  .pb-sub-table tbody td {
    height: 32px;
    padding-top: 0;
    padding-bottom: 0;
    font-size: 13px;
    line-height: 1.5;
    vertical-align: middle;
  }

  #tabel tbody td .btn-action-sm,
  .pb-sub-table tbody td .btn-action-sm {
    width: 24px;
    height: 24px;
    margin: 0;
    font-size: 12px;
  }

  /* Panel Detail BOM (3rd panel kanan, #tabel_detailbom_main) dan modal Tambah/Edit lama
     (modalProduksiBOM.blade.php, #tabel_detailbom) sama-sama BUKAN bagian dari 3-panel yang
     baris-tingginya dikunci 32px di atas (keduanya mengambil sisa tinggi kolom / modal lega),
     jadi tombol aksinya dikembalikan ke ukuran normal .btn-action-sm (30px) dan dipaksa satu
     baris (nowrap) supaya pencil+trash sejajar X-axis, bukan numpuk Y-axis. */
  #tabel_detailbom_main tbody td .btn-action-sm,
  #tabel_detailbom tbody td .btn-action-sm {
    width: 30px;
    height: 30px;
    margin: 2px;
    font-size: 13px;
  }

  /* nowrap saja tidak cukup -- automatic table layout tetap bisa menyusutkan kolom Actions
     di bawah lebar 2 tombolnya kalau kolom Nama Barang di baris lain butuh lebih banyak ruang
     (perhitungan lebar kolom dibagi rata per tabel, bukan per baris), jadi kolom terakhir
     dikunci lebarnya eksplisit supaya tidak pernah ikut disusutkan. */
  #tabel_detailbom_main thead th:last-child,
  #tabel_detailbom_main tbody td:last-child,
  #tabel_detailbom thead th:last-child,
  #tabel_detailbom tbody td:last-child {
    white-space: nowrap;
    width: 90px;
  }

  #tabel_detailbom_main tbody td,
  #tabel_detailbom tbody td {
    height: auto;
    padding-top: 6px;
    padding-bottom: 6px;
  }

  /* Ukuran 3 panel kanan: Daftar BOM & Daftar Proses setinggi header + --pb-rows-visible baris
     (3) saja, lebih dari itu discroll vertikal di dalam panelnya (thead dibuat sticky supaya
     tetap kelihatan saat discroll). Detail BOM (panel ke-3) mengambil SISA tinggi kolom, jadi
     otomatis jadi tabel paling tinggi. Ubah --pb-rows-visible di bawah untuk mengganti jumlah
     baris yang terlihat (tinggi baris --pb-row harus sama dengan height td di atas). */
  .pb-right-col {
    --pb-th: 30px;
    --pb-row: 32px;
    --pb-rows-visible: 3;
  }

  .pb-right-col .pb-sub-table thead th {
    height: var(--pb-th);
    padding-top: 0;
    padding-bottom: 0;
    position: sticky;
    top: 0;
    z-index: 1;
  }

  .pb-right-col .card:nth-child(1),
  .pb-right-col .card:nth-child(2) {
    flex: 0 0 auto;
  }

  .pb-right-col .card:nth-child(1) .pb-card-inner > div[style*="overflow-x"],
  .pb-right-col .card:nth-child(2) .pb-card-inner > div[style*="overflow-x"] {
    flex: 0 0 auto;
    height: calc(var(--pb-th) + var(--pb-rows-visible) * var(--pb-row) + 2px);
    overflow-y: auto;
  }

  .pb-right-col .card:nth-child(3) {
    flex: 1 1 0;
  }

</style>
@endsection

@section('content')

<div id="contentContainer" class="container-fluid po-list-page">

  <input type="hidden" name="_token" id="_token" value="{!! csrf_token() !!}" />

  <div class="row pb-main-row">

    <div class="col-md-5 pb-left-col">
      <div class="card">
        <div class="card-body" style="padding:0;">

          @include('master.partials.toolbarMaster')

          <table id="tabel" class="data-table po-aksi-hover">
            <thead>
              <tr>
                <th style="padding: 4px 12px;" scope="col">Actions</th>
                <th style="padding: 4px 12px;" scope="col">Kode Barang</th>
                <th style="padding: 4px 12px;" scope="col">Nama Barang</th>
              </tr>
            </thead>
            <tbody id="tabel_data" class="text-left"></tbody> 
          </table>

          <div id="pbPager" class="pb-pager"></div>

        </div>
      </div>
    </div>

    <div class="col-md-7 pb-right-col">

      <div class="card">
        <div class="pb-card-inner">
          <div class="pb-panel-title">Daftar BOM untuk Kode Barang: <span class="pb-sub" id="pbJudulBarang">-</span></div>
          <div style="overflow-x:auto;">
            <table class="pb-sub-table">
              <thead>
                <tr>
                  <th>Kode BOM</th>
                  <th>Default</th>
                  <th>Actions</th>
                </tr>
              </thead>
              <tbody id="tabel_data_bom">
                <tr><td colspan="3" class="text-center text-muted">Pilih barang di sebelah kiri</td></tr>
              </tbody>
            </table>
          </div>
        </div>
      </div>

      <div class="card">
        <div class="pb-card-inner">
          {{-- SEMUA proses master (DBPRoses) ditampilkan di sini dari cache pbBundle (tidak
               request server lagi) -- kolom Status menandai mana yang sudah punya isi, klik
               baris mana saja langsung lanjut ke panel Detail BOM di bawah.
               Lihat pbPilihProses()/pbRenderDaftarProses(). --}}
          <div class="pb-panel-title">Daftar Proses untuk BOM: <span class="pb-sub" id="pbJudulBom">-</span></div>
          <div style="overflow-x:auto;">
            <table class="pb-sub-table">
              <thead>
                <tr>
                  <th>Kode Proses</th>
                  <th>Nama Proses</th>
                  <th>Status</th>
                </tr>
              </thead>
              <tbody id="tabel_data_proses">
                <tr><td colspan="3" class="text-center text-muted">Pilih BOM di atas</td></tr>
              </tbody>
            </table>
          </div>
        </div>
      </div>

      <div class="card">
        <div class="pb-card-inner">
          <div class="pb-panel-title" style="display:flex; align-items:center; justify-content:space-between;">
            <span>Detail BOM: <span class="pb-sub" id="pbJudulPrs">-</span></span>
            <button type="button" class="btn btn-sm btn-chip-biru" onclick="pbDetMainTambahBaris()">Tambah Detail</button>
          </div>
          <div style="overflow-x:auto;">
            <table id="tabel_detailbom_main" class="pb-sub-table">
              <thead>
                <tr>
                  <th>Kode Barang</th>
                  <th>Nama Barang</th>
                  <th>Sat</th>
                  <th class="text-right">Numerator</th>
                  <th class="text-right">Denominator</th>
                  <th class="text-right">Loss Ratio</th>
                  <th>Actions</th>
                </tr>
              </thead>
              <tbody id="tabel_data_detail">
                <tr><td colspan="7" class="text-center text-muted">Pilih Kode Proses di atas</td></tr>
              </tbody>
            </table>
          </div>
        </div>
      </div>

    </div>

  </div>

</div>

{{-- Picker Kode Barang untuk Detail BOM inline di panel utama -- instance SENDIRI, terpisah
     dari #formKodeBarangDetail milik modalProduksiBOM.blade.php (modal Tambah/Edit BOM lama
     itu sengaja dibiarkan ada tapi TIDAK dipakai lagi di sini, lihat pbDetMain*() di bawah).
     Struktur & cara init sama persis (DataTable serverSide lewat produksibomlistkodebarang). --}}
<div class="modal fade" id="formPilihBarangDetail" tabindex="-1" role="dialog" aria-labelledby="formPilihBarangDetailLabel" aria-hidden="true">
  <div class="modal-dialog modal-lg modal-dialog-centered" role="document">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title" id="formPilihBarangDetailLabel">Kode Barang</h5>
        <button type="button" class="close" data-dismiss="modal" aria-label="Close">
          <span aria-hidden="true">&times;</span>
        </button>
      </div>
      <div class="modal-body">
        {{-- Kotak cari BAWAAN DataTables, kecil & pojok kanan atas kaya picker lain (lihat
             formPilihBahanBaku di produksispk.blade.php) -- kosong = Barang Jadi/WIP (KODEGRP
             WIP/BB/BP), diisi = cari seluruh DBBARANG, lihat
             ProduksiBomController::listKodeBarang(). --}}
        <div class="container-fluid mt-4">
          <div class="row">
            <div class="col-12" style="overflow:auto;">
              <table id="tabel_pilihbarangdetail" class="data-table">
                <thead><tr><th style="padding: 4px 12px;" scope="col">Kode</th><th style="padding: 4px 12px;" scope="col">Nama</th></tr></thead>
                <tbody id="tabel_data_pilihbarangdetail" class="text-left"><tr><td>-</td><td>-</td></tr></tbody>
              </table>
            </div>
          </div>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-lg btn-batal-add" data-dismiss="modal">Batal</button>
      </div>
    </div>
  </div>
</div>

@endsection
@include('produksi.modalProduksiBOM')

@section('js')
<script src="{!! URL::asset('js/report-table.js') !!}?v={{ @filemtime(base_path('public/js/report-table.js')) ?: '1' }}"></script>
<script src="{!! URL::asset('js/master-list.js') !!}?v={{ @filemtime(base_path('public/js/master-list.js')) ?: '1' }}"></script>
<script src="{!! URL::asset('js/picker-kas.js') !!}?v={{ @filemtime(base_path('public/js/picker-kas.js')) ?: '1' }}"></script>

{{-- Modal pemilih Kode Barang (punya sendiri, #formPilihBarangDetail di atas -- #formKodeProses/
     #formKodeBarangDetail punya modalProduksiBOM.blade.php sudah tidak dipakai lagi dari
     halaman ini, lihat catatan di pbDetMain*()) disamakan persis dengan modal pemilih menu
     Kas/SO/PO -- class picker-kas dipasang dari sini (bukan di markup modalnya), pola sama
     dengan so.blade.php/purchaseOrder.blade.php, lihat public/css/picker-kas.css. --}}
<script>
document.addEventListener('DOMContentLoaded', function () {
  jQuery('#formPilihBarangDetail').addClass('picker-kas')
  jQuery('#formPilihBarangDetail .modal-footer .btn').filter(function () {
    return jQuery.trim(jQuery(this).text()) === 'Batal'
  }).addClass('picker-kas-batal')
})
</script>

<script type="text/javascript">

// Separator ribuan buat Numerator/Denominator/Loss Ratio (tabel & input Tambah/Edit Detail
// BOM) -- disalin dari public/js/kas.js (formatAngka/unformatAngka/formatAngkaInput/
// formatAngkaKetik), bukan punya file util bersama jadi disalin per halaman sama seperti
// kas.js/bank.js. formatAngkaKetik() dipasang di oninput supaya separator langsung muncul
// sambil mengetik; formatAngkaInput() di onblur buat menormalkan ke 2 desimal.
function formatAngka (angkaString) {
  let tempAngka = angkaString.split('.')
  let temp1 = ''
  for (let i = 0; i < tempAngka[0].length; i++) {
    if (i != 0 && i % 3 == 0) {
      temp1 = ',' + temp1
    }
    temp1 = tempAngka[0][tempAngka[0].length - i - 1] + temp1
  }
  temp1 += '.' + tempAngka[1]
  return temp1
}

function unformatAngka (angka) {
  if (!angka) return 0
  return parseFloat(String(angka).replace(/,/g, '')) || 0
}

function formatAngkaInput (el) {
  el.value = formatAngka(unformatAngka(el.value).toFixed(2))
}

function formatAngkaKetik (el) {
  let posDariKanan = el.value.length - el.selectionStart
  let minus = el.value.trim().startsWith('-') ? '-' : ''
  let raw = el.value.replace(/[^0-9.]/g, '')

  let titikIndex = raw.indexOf('.')
  let bulat = titikIndex === -1 ? raw : raw.slice(0, titikIndex)
  let desimal = titikIndex === -1 ? '' : raw.slice(titikIndex + 1).replace(/\./g, '').slice(0, 2)

  bulat = bulat.replace(/^0+(?=\d)/, '')
  if (bulat === '') { bulat = '0' }

  let bulatFormatted = ''
  for (let i = 0; i < bulat.length; i++) {
    if (i != 0 && (bulat.length - i) % 3 == 0) { bulatFormatted += ',' }
    bulatFormatted += bulat[i]
  }

  el.value = minus + bulatFormatted + (titikIndex !== -1 ? '.' + desimal : '')

  let posBaru = Math.max(0, el.value.length - posDariKanan)
  el.setSelectionRange(posBaru, posBaru)
}

let pbKodeBarangAktif = null
let pbKodeBomAktif = null
let pbKodePrsAktif = null
let pbKodePrsSudah = false // Status proses yang lagi dipilih -- dipakai pbDetMainSimpanBaris() biar tidak refetch Daftar Proses tiap simpan kalau flag-nya memang tidak berubah
let pbDetMainRows = []        // cache hasil load Detail BOM untuk proses yang sedang aktif
let pbDetMainEditState = null // null | 'new' | <urut> -- baris mana (kalau ada) yang lagi inline-edit

// Seluruh data panel kanan (Daftar BOM + status Proses + Detail BOM) untuk SATU Barang yang
// sedang dipilih, ditarik sekali lewat produksibombundle (pbMuatBundle()) -- klik baris BOM
// atau Proses sesudahnya MURNI filter array di memori (pbHitungProsesFlagged()/
// pbHitungDetail()), tidak request lagi ke server. Lihat komentar lengkap di
// ProduksiBomController::bomBundle(). null sebelum ada Barang yang dipilih.
let pbBundle = null

// Kode BOM yang baru saja dibuat buttonAdd() (lihat ProduksiBomController::nextKodeBom(),
// header DBBOM langsung di-INSERT begitu tombol "+" diklik) tapi belum sempat diisi Kode
// Proses apa pun -- { kodebom, kodebrg } (kodebrg = pemiliknya, dipakai pbPilihBarang() supaya
// tahu ini "ditinggal" atau tidak), disimpan juga ke localStorage supaya tetap "ingat" lewat
// refresh halaman (variabel JS biasa hilang begitu halaman di-reload). Dibersihkan
// (pbBersihkanBomDraftKosong()) begitu: (1) draft ini akhirnya dapat Kode Proses pertamanya
// (pbDetMainSimpanBaris()), (2) user pindah ke baris Barang LAIN (pbPilihBarang()), atau (3)
// halaman ini dibuka lagi/direfresh (window.onload) -- lihat ProduksiBomController::cleanupEmptyBom().
let pbBomDraftKosong = null
try {
  let pbBomDraftKosongRaw = localStorage.getItem('pbBomDraftKosong')
  pbBomDraftKosong = pbBomDraftKosongRaw ? JSON.parse(pbBomDraftKosongRaw) : null
} catch (e) { pbBomDraftKosong = null }

function pbSetBomDraftKosong (kodebom, kodebrg) {
  // Draft lama (kalau ada, mis. user klik "+" dua kali tanpa pernah memilih Kode Proses untuk
  // draft pertama) dibuang dulu sebelum menyimpan yang baru -- supaya cuma 1 draft kosong yang
  // "diingat" dan tidak ada yang nyangkut selamanya.
  if (pbBomDraftKosong && pbBomDraftKosong.kodebom !== kodebom) {
    pbHapusBomDraftKosong(pbBomDraftKosong.kodebom)
  }
  pbBomDraftKosong = { kodebom: kodebom, kodebrg: kodebrg }
  localStorage.setItem('pbBomDraftKosong', JSON.stringify(pbBomDraftKosong))
}

function pbBersihkanBomDraftKosong () {
  pbBomDraftKosong = null
  localStorage.removeItem('pbBomDraftKosong')
}

// Minta server membuang satu Kode BOM INI kalau memang masih belum punya Kode Proses sama
// sekali (dicek ulang di server, lihat ProduksiBomController::cleanupEmptyBom() -- tidak asal
// percaya ke state client). Fire-and-forget: tidak ada UI yang menunggu hasilnya.
function pbHapusBomDraftKosong (kodebom) {
  if (!kodebom) { return }
  $.ajax({
    url: "{!! url('produksibomcleanupemptybom') !!}",
    type: "post",
    data: { _token: $('#_token').val(), kodebom: kodebom },
  })
}

// Tabel kiri (#tabel): server-side karena DBBARANG grup BJ/WIP bisa belasan ribu baris.
// Hanya 3 kolom (Actions, Kode Barang, Nama Barang) -- di bawah ambang MasterList.kolom()
// (>5 kolom), jadi header-nya statis, tidak pakai drag/sembunyikan kolom.
function loadAll () {
  if ($.fn.DataTable.isDataTable('#tabel')) {
    $('#tabel').DataTable().destroy();
  }

  document.getElementById('AddVisibility').hidden = true;

  $('#tabel').DataTable(MasterList.opsi({
    processing: true,
    serverSide: true,
    // Token 'p' (pagination Bootstrap bawaan) dilepas dari dom MasterList - diganti #pbPager
    // custom (pbRenderPager()) yang tombolnya kecil & rapat, lebih cocok untuk 1800+ halaman.
    // Baris info ("Showing x to y of z entries", token 'i') juga dilepas -- pbRenderPager() cuma
    // butuh dt.page.info() (data, bukan elemen DOM-nya).
    dom: "<'po-table-wrap't>",
    ajax: {
      url: "{!! url('produksibomloadallbarang') !!}",
      type: "GET",
    },
    columns: [
      {
        data: null, orderable: false, searchable: false, className: 'text-center',
        render: function (data, type, row) {
          let namaEsc = String(row.NamaBrg || '').replace(/'/g, "\\'").replace(/"/g, '&quot;')
          return `
            <div class="action-buttons-wrap">
              <button title="Tambah" class="btn-action-sm btn-action-primary" type="button" onclick="buttonAdd('${row.KodeBrg}', '${namaEsc}')"><i class="bi bi-plus"></i></button>
            </div>
          `;
        }
      },
      { data: 'KodeBrg' },
      { data: 'NamaBrg' },
    ],
    
              // <button title="Koreksi" class="btn-action-sm btn-action-success" type="button" onclick="buttonEdit('${row.KodeBrg}')"><i class="bi bi-pen"></i></button>
              // <button title="Cetak" class="btn-action-sm btn-action-primary" type="button" onclick="submitPrint('${row.KodeBrg}')"><i class="bi bi-printer"></i></button>
    // MasterList.aturTinggi() tetap menulis max-height INLINE yang rumusnya tidak cocok
    // untuk layout dua kolom ini, tapi sudah dikalahkan oleh `max-height: none !important`
    // di CSS -- tinggi po-table-wrap yang sebenarnya ikut tinggi .card-body (lihat
    // pbAturTinggi()).
    drawCallback: function () { pbRenderPager(); pbAturTinggi() }
  }));

  MasterList.selesai('#tabel')
  pbAturTinggi()
}

// #content/#content-blade/.po-list-page/.pb-main-row sudah dipaksa flex:1+overflow:hidden
// lewat CSS di atas supaya halaman ini muat 1 layar (tidak discroll) -- tapi
// po-table-header.css punya :where(.po-list-page) .card { display:block !important },
// yang memutus rantai flex TEPAT DI .card: boks luarnya sendiri masih benar tingginya
// (ikut flex:1 dari .pb-left-col/.pb-right-col, properti flex-sizing tidak kena blokir
// !important itu), tapi ANAKNYA (.card-body / .pb-card-inner) tidak lagi flex item karena
// parent-nya (.card) bukan flex container -- height:100% CSS sudah dicoba tapi tidak bisa
// diandalkan di semua kondisi render. Jadi di sini tinggi .card-body/.pb-card-inner
// diambil LANGSUNG dari hasil ukur .card-nya sendiri dan dipaksa lewat inline style (inline
// selalu menang atas aturan stylesheet biasa, termasuk yang kena !important display tadi,
// karena yang kita set bukan display tapi height).
function pbAturTinggi () {
  let row = document.querySelector('#contentContainer .pb-main-row')
  if (!row) { return }

  // Dipaksa ulang langsung dari hasil ukur, bukan cuma mengandalkan rantai flex
  // #content->...->.pb-main-row benar-benar tersambung sampai atas -- kalau ternyata ADA
  // titik putus lain yang belum ketahuan, baris ini tetap jadi jaring pengaman supaya row
  // tidak pernah mengecil sependek isinya saja.
  row.style.height = ''
  let wrapReset = document.querySelector('#tabel_wrapper .po-table-wrap')
  if (wrapReset) { wrapReset.style.height = '' }
  // Batas bawah dibatasi tinggi viewport juga (bukan cuma bawah .content): .content itu
  // flex:1 + height:0, tapi kalau induknya (.main) tidak punya tinggi pasti, .content ikut
  // membesar mengikuti isinya -- begitu tabel kiri berisi >10 baris, bawah .content (dan
  // tinggi row) ikut melorot melewati layar, sementara #content overflow:hidden jadi
  // isinya terpotong dan tidak bisa di-scroll.
  let kontenEl = document.querySelector('.content')
  let bawahKonten = window.innerHeight - 20
  if (kontenEl) {
    bawahKonten = Math.min(kontenEl.getBoundingClientRect().bottom, bawahKonten)
  }
  let atas = row.getBoundingClientRect().top
  let tinggiRow = Math.max(300, Math.floor(bawahKonten - atas))
  row.style.height = tinggiRow + 'px'

  document.querySelectorAll('.pb-left-col .card-body').forEach(function (el) {
    el.style.height = ''
  })
  document.querySelectorAll('.pb-right-col .pb-card-inner').forEach(function (el) {
    el.style.height = ''
  })

  document.querySelectorAll('.pb-left-col .card').forEach(function (card) {
    let body = card.querySelector('.card-body')
    let tinggi = Math.floor(card.getBoundingClientRect().height)
    if (body && tinggi > 0) { body.style.height = tinggi + 'px' }
  })

  // Tinggi area scroll tabel kiri dipatok eksplisit (px) = tinggi .card-body dikurangi anak
  // lain di dalamnya (toolbar cari/Tampilkan + pager), supaya tinggi tabel TETAP sama berapa
  // pun jumlah barisnya (10 atau 100) dan kelebihannya discroll di dalam .po-table-wrap
  // (overflow:auto bawaan), bukan melebar ke bawah layar. Tidak mengandalkan rantai flex
  // seperti sebelumnya.
  let bodyKiri = document.querySelector('.pb-left-col .card-body')
  let wrap = document.querySelector('#tabel_wrapper .po-table-wrap')
  if (bodyKiri && wrap) {
    let terpakai = 0
    Array.from(bodyKiri.children).forEach(function (el) {
      if (el.id === 'tabel_wrapper') { return }
      let cs = window.getComputedStyle(el)
      terpakai += el.offsetHeight + (parseFloat(cs.marginTop) || 0) + (parseFloat(cs.marginBottom) || 0)
    })
    wrap.style.flex = '0 0 auto'
    wrap.style.overflowY = 'auto'
    wrap.style.height = Math.max(120, bodyKiri.clientHeight - terpakai) + 'px'
  }

  document.querySelectorAll('.pb-right-col .card').forEach(function (card) {
    let inner = card.querySelector('.pb-card-inner')
    let tinggi = Math.floor(card.getBoundingClientRect().height)
    if (inner && tinggi > 0) { inner.style.height = tinggi + 'px' }
  })
}

$(window).on('resize', pbAturTinggi)

// Pager custom #pbPager, gantinya pagination Bootstrap bawaan DataTables - lihat alasannya
// di komentar dom:'...' pada loadAll(). Dipanggil tiap draw (drawCallback), bukan cuma
// sekali, supaya tombol aktif/disabled-nya tetap benar setiap pindah halaman.
function pbRenderPager () {
  let pager = document.getElementById('pbPager')
  if (!pager || !$.fn.DataTable.isDataTable('#tabel')) { return }

  let dt = $('#tabel').DataTable()
  let info = dt.page.info()
  let total = info.pages
  let current = info.page

  if (total <= 1) {
    pager.innerHTML = ''
    return
  }

  let html = ''
  html += `<button type="button" class="pb-pg-btn" ${current === 0 ? 'disabled' : ''} onclick="pbGoPage(${current - 1})" title="Sebelumnya">&laquo;</button>`

  pbJendelaHalaman(current, total).forEach(function (p) {
    if (p === '...') {
      html += `<span class="pb-pg-ellipsis">&hellip;</span>`
    } else {
      html += `<button type="button" class="pb-pg-btn${p === current ? ' pb-pg-active' : ''}" onclick="pbGoPage(${p})">${p + 1}</button>`
    }
  })

  html += `<button type="button" class="pb-pg-btn" ${current >= total - 1 ? 'disabled' : ''} onclick="pbGoPage(${current + 1})" title="Berikutnya">&raquo;</button>`

  pager.innerHTML = html
}

// Halaman pertama, terakhir, dan 2 di kiri-kanan halaman aktif - sisanya dirangkum "...".
function pbJendelaHalaman (current, total) {
  let set = new Set([0, total - 1, current - 2, current - 1, current, current + 1, current + 2])
  let urut = [...set].filter(function (p) { return p >= 0 && p < total }).sort(function (a, b) { return a - b })

  let hasil = []
  let sebelumnya = null
  urut.forEach(function (p) {
    if (sebelumnya !== null && p - sebelumnya > 1) { hasil.push('...') }
    hasil.push(p)
    sebelumnya = p
  })
  return hasil
}

function pbGoPage (n) {
  $('#tabel').DataTable().page(n).draw('page')
}

// Delegasi lewat document (bukan langsung ke <tbody>) supaya tetap jalan setelah
// loadAll() destroy()+init() ulang DataTables-nya. Klik tombol Actions tidak ikut
// memilih baris (buttonEdit/submitPrint menghentikan sendiri lewat target .action-buttons-wrap).
$(document).on('click', '#tabel tbody tr', function (e) {
  if ($(e.target).closest('.action-buttons-wrap').length) { return; }

  let dt = $('#tabel').DataTable();
  let data = dt.row(this).data();
  if (!data) { return; }

  $('#tabel tbody tr').removeClass('pb-row-selected');
  $(this).addClass('pb-row-selected');

  pbPilihBarang(data.KodeBrg, data.NamaBrg);
});

// Panel kanan sekarang SEPENUHNYA inline (tidak ada lagi modal Tambah/Edit BOM) -- klik baris
// Barang (kiri) -> klik baris Kode BOM -> klik baris Kode Proses -> Tambah/Edit Detail BOM
// langsung di tabel, semuanya di halaman ini. modalProduksiBOM.blade.php (dan #formAddBOM di
// dalamnya) sengaja DIBIARKAN ADA tapi TIDAK PERNAH dibuka lagi dari halaman ini -- fungsi di
// sana (pbModalPilihProses, pbDetTambahBaris, dst.) sudah tidak dipanggil dari sini sama
// sekali, makanya semua fungsi/variabel baru di bawah pakai nama beda (pbDetMain*, dst.) biar
// tidak tabrakan sama punya modal itu yang scriptnya tetap ikut ter-load.
function pbPilihBarang (kodebrg, namabrg) {
  // Pindah ke Barang LAIN (bukan pemilik draft ini) -- draft Kode BOM kosong punya Barang yang
  // DITINGGALKAN (kalau ada, belum sempat dikasih Kode Proses) dibuang di sini (lihat
  // pbBomDraftKosong di atas). Kalau draft itu justru milik Barang yang SEDANG dituju (mis.
  // baru saja dibuat buttonAdd() lalu auto-pindah ke baris ini), biarkan -- bukan "ditinggal".
  if (pbBomDraftKosong && pbBomDraftKosong.kodebrg !== kodebrg) {
    pbHapusBomDraftKosong(pbBomDraftKosong.kodebom)
    pbBersihkanBomDraftKosong()
  }

  pbKodeBarangAktif = kodebrg
  pbKodeBomAktif = null
  pbKodePrsAktif = null
  pbKodePrsSudah = false
  pbDetMainEditState = null

  document.getElementById('pbJudulBarang').textContent = kodebrg + ' - ' + namabrg
  document.getElementById('pbJudulBom').textContent = '-'
  document.getElementById('pbJudulPrs').textContent = '-'
  document.getElementById('tabel_data_proses').innerHTML = '<tr><td colspan="3" class="text-center text-muted">Pilih BOM di atas</td></tr>'
  document.getElementById('tabel_data_detail').innerHTML = '<tr><td colspan="7" class="text-center text-muted">Pilih Kode Proses di atas</td></tr>'

  pbMuatBundle(kodebrg)
}

// Ditarik SEKALI per Barang (pbPilihBarang()) lewat produksibombundle -- isi pbBundle dipakai
// pbRenderDaftarBom()/pbHitungProsesFlagged()/pbHitungDetail() supaya klik baris BOM/Proses
// sesudahnya tidak perlu request lagi (lihat komentar lengkap di pbBundle di atas dan
// ProduksiBomController::bomBundle()). autoPilihKodeBom/autoPilihKodePrs/autoTambah
// (opsional, diteruskan ke pbRenderDaftarBom) -- dipakai buttonAdd()/pbBomHapus()/
// pbDetMainSimpanBaris()/pbDetMainHapusBaris() supaya seleksi yang sedang aktif tetap
// disorot sesudah data dimuat ulang.
function pbMuatBundle (kodebrg, autoPilihKodeBom, autoPilihKodePrs, autoTambah) {
  $.ajax({
    url: "{!! url('produksibombundle') !!}",
    type: "get",
    data: { kodebrg },
    success: function (res) {
      pbBundle = res
      pbRenderDaftarBom(kodebrg, autoPilihKodeBom, autoPilihKodePrs, autoTambah)
    },
    error: function () {
      alertify.error('Gagal memuat data BOM')
    }
  });
}

// Render tabel "Daftar BOM" dari cache pbBundle (tidak request ke server) -- dipanggil
// sesudah pbMuatBundle() selesai, atau langsung sesudah pbBundle di-update manual
// (pbBomSetDefault()) tanpa perlu refetch sama sekali.
function pbRenderDaftarBom (kodebrg, autoPilihKodeBom, autoPilihKodePrs, autoTambah) {
  let boms = (pbBundle && pbBundle.boms) || []
  let rowTable = ''
  boms.forEach((item) => {
    rowTable += `
      <tr class="pb-pilih-bom" data-kodebom="${item.KodeBOM}" onclick="pbPilihBom('${item.KodeBOM}', this)">
        <td>${item.KodeBOM}</td>
        <td class="text-center">
          <input type="checkbox" onclick="event.stopPropagation()" onchange="pbBomSetDefault('${item.KodeBOM}', this.checked)" ${Number(item.IsDefault) ? 'checked' : ''}>
        </td>
        <td class="text-center">
          <button title="Hapus" class="btn-action-sm btn-action-danger" type="button" onclick="event.stopPropagation(); pbBomHapus('${item.KodeBOM}', '${kodebrg}')"><i class="bi bi-trash"></i></button>
        </td>
      </tr>
    `
  });
  if (!boms.length) {
    rowTable = '<tr><td colspan="3" class="text-center text-muted">Belum ada BOM untuk barang ini</td></tr>'
  }
  document.getElementById('tabel_data_bom').innerHTML = rowTable

  if (autoPilihKodeBom) {
    let tr = document.querySelector('#tabel_data_bom tr[data-kodebom="' + autoPilihKodeBom + '"]')
    if (tr) {
      pbPilihBom(autoPilihKodeBom, tr, autoPilihKodePrs, autoTambah)
    } else if (pbKodeBomAktif === autoPilihKodeBom) {
      // KodeBOM yang lagi aktif barusan hilang dari daftar -- ProduksiBomController::spBOM()
      // ikut menghapus KodeBOM ini sendiri karena baru saja kehabisan Kode Proses sama sekali
      // (lihat catatan di sana). Reset panel Daftar Proses/Detail BOM, sama seperti pbBomHapus().
      pbKodeBomAktif = null
      pbKodePrsAktif = null
      pbKodePrsSudah = false
      document.getElementById('pbJudulBom').textContent = '-'
      document.getElementById('pbJudulPrs').textContent = '-'
      document.getElementById('tabel_data_proses').innerHTML = '<tr><td colspan="3" class="text-center text-muted">Pilih BOM di atas</td></tr>'
      document.getElementById('tabel_data_detail').innerHTML = '<tr><td colspan="7" class="text-center text-muted">Pilih Kode Proses di atas</td></tr>'
    }
  }
}

// Checkbox Default -- UPDATE langsung (ProduksiBomController::setDefault()). Baris lain tidak
// perlu dirender ulang (browser sudah mengubah checked-nya sendiri sebelum onchange ini
// jalan) -- cache pbBundle.boms cukup di-update manual di sini biar tetap sinkron kalau
// nanti ada refetch/render ulang lain yang bergantung padanya (mis. pbBomHapus()).
function pbBomSetDefault (kodebom, checked) {
  if (pbBundle && pbBundle.boms) {
    let item = pbBundle.boms.find(function (b) { return b.KodeBOM === kodebom })
    if (item) { item.IsDefault = checked ? 1 : 0 }
  }

  $.ajax({
    url: "{!! url('produksibomsetdefault') !!}",
    type: "post",
    data: {
      _token: $('#_token').val(),
      kodebom: kodebom,
      isdefault: checked ? 1 : 0,
    },
    error: function () {
      alertify.error('Gagal menyimpan Default')
    }
  });
}

// Hapus Kode BOM -- CASCADE: hapus semua DBBOMDET + DBBOMProses baris KodeBOM ini, baru
// header DBBOM-nya sendiri (ProduksiBomController::hapusBom(), satu transaksi). Dikonfirmasi
// dulu lewat alertify.confirm karena tidak bisa dibatalkan. Bundle ditarik ulang sesudahnya
// (strukturnya berubah -- BOM + proses + detail-nya hilang), tidak cukup di-patch di client.
function pbBomHapus (kodebom, kodebrg) {
  alertify.confirm('Hapus BOM', 'Apakah yakin ingin menghapus Kode BOM "' + kodebom + '" beserta seluruh proses dan detailnya? Tindakan ini tidak bisa dibatalkan.',
    function () {
      $.ajax({
        url: "{!! url('produksibomhapusbom') !!}",
        type: "post",
        data: {
          _token: $('#_token').val(),
          kodebom: kodebom,
        },
        success: function () {
          alertify.success('Kode BOM berhasil dihapus')
          if (pbKodeBomAktif === kodebom) {
            pbKodeBomAktif = null
            pbKodePrsAktif = null
            pbKodePrsSudah = false
            document.getElementById('pbJudulBom').textContent = '-'
            document.getElementById('pbJudulPrs').textContent = '-'
            document.getElementById('tabel_data_proses').innerHTML = '<tr><td colspan="3" class="text-center text-muted">Pilih BOM di atas</td></tr>'
            document.getElementById('tabel_data_detail').innerHTML = '<tr><td colspan="7" class="text-center text-muted">Pilih Kode Proses di atas</td></tr>'
          }
          pbMuatBundle(kodebrg)
        },
        error: function () {
          alertify.error('Gagal menghapus Kode BOM')
        }
      });
    },
    function () {
      alertify.error('Gagal menghapus Kode BOM')
    }
  );
}

function pbPilihBom (kodebom, tr, autoPilihKodePrs, autoTambah) {
  pbKodeBomAktif = kodebom
  pbKodePrsAktif = null
  pbKodePrsSudah = false
  pbDetMainEditState = null

  $('#tabel_data_bom tr').removeClass('pb-row-selected')
  if (tr) { $(tr).addClass('pb-row-selected') }

  document.getElementById('pbJudulBom').textContent = kodebom
  document.getElementById('pbJudulPrs').textContent = '-'
  document.getElementById('tabel_data_detail').innerHTML = '<tr><td colspan="7" class="text-center text-muted">Pilih Kode Proses di atas</td></tr>'

  pbRenderDaftarProses(kodebom, autoPilihKodePrs, autoTambah)
}

// Gabungkan pbBundle.prosesMaster (SEMUA proses master DBPRoses, bukan cuma yang sudah
// dipakai BOM ini) dengan pbBundle.prosesUsed (baris DBBOMProses, lintas BOM) jadi satu array
// Sudah/Belum untuk SATU KodeBOM -- murni di memori, gantinya produksibomlistprosesflagged
// yang dulu di-request tiap klik baris BOM.
function pbHitungProsesFlagged (kodebom) {
  if (!pbBundle) { return [] }
  let urutMap = {}
  pbBundle.prosesUsed.forEach(function (u) {
    if (u.KodeBOM === kodebom) { urutMap[u.KodePrs] = u.Urut }
  })
  return pbBundle.prosesMaster.map(function (p) {
    let sudah = Object.prototype.hasOwnProperty.call(urutMap, p.KodePrs)
    return { KodePrs: p.KodePrs, Keterangan: p.Keterangan, Sudah: sudah ? 1 : 0, Urut: sudah ? urutMap[p.KodePrs] : null }
  })
}

// SEMUA proses master ditampilkan di sini (bukan cuma yang sudah dipakai BOM ini) -- kolom
// Status menandai mana yang sudah punya isi. Klik baris mana saja (sudah/belum) langsung
// lanjut ke Detail BOM -- baris yang belum pernah dipakai baru benar-benar dibuat di
// DBBOMProses saat Detail BOM pertamanya disimpan (lihat ProduksiBomController::spBOM()).
// Render dari cache pbBundle (pbHitungProsesFlagged()), tidak request ke server.
// autoPilihKodePrs/autoTambah (opsional) -- dipakai pbDetMainSimpanBaris() (preserve seleksi
// sesudah Status proses berubah).
function pbRenderDaftarProses (kodebom, autoPilihKodePrs, autoTambah) {
  let res = pbHitungProsesFlagged(kodebom)
  let rowTable = ''
  res.forEach((item) => {
    let sudah = Number(item.Sudah)
    let namaEsc = String(item.Keterangan ?? '').replace(/'/g, "\\'").replace(/"/g, '&quot;')
    rowTable += `
      <tr class="pb-pilih-proses" data-kodeprs="${item.KodePrs}" onclick="pbPilihProses('${kodebom}', '${item.KodePrs}', '${namaEsc}', this, ${sudah})">
        <td>${item.KodePrs}</td>
        <td>${item.Keterangan ?? ''}</td>
        <td class="text-center"><span class="sp-badge ${sudah ? 'is-active' : 'is-inactive'}">${sudah ? 'Sudah' : 'Belum'}</span></td>
      </tr>
    `
  });
  if (!res.length) {
    rowTable = '<tr><td colspan="3" class="text-center text-muted">Tidak ada data Kode Proses</td></tr>'
  }
  document.getElementById('tabel_data_proses').innerHTML = rowTable

  if (autoPilihKodePrs) {
    let tr = document.querySelector('#tabel_data_proses tr[data-kodeprs="' + autoPilihKodePrs + '"]')
    if (tr) {
      let item = res.find(function (r) { return r.KodePrs === autoPilihKodePrs })
      pbPilihProses(kodebom, autoPilihKodePrs, item ? item.Keterangan : autoPilihKodePrs, tr, item ? Number(item.Sudah) : false)
      if (autoTambah) { pbDetMainTambahBaris() }
    }
  }
}

function pbPilihProses (kodebom, kodeprs, nama, tr, sudah) {
  pbKodePrsAktif = kodeprs
  pbKodePrsSudah = !!sudah
  pbDetMainEditState = null

  $('#tabel_data_proses tr').removeClass('pb-row-selected')
  if (tr) { $(tr).addClass('pb-row-selected') }

  document.getElementById('pbJudulPrs').textContent = kodeprs + ' - ' + (nama || '')

  pbRenderDetailMain(kodebom, kodeprs)
}

// Detail BOM -- Tambah dan Edit INLINE langsung di baris tabel #tabel_data_detail (tidak ada
// modal sama sekali). Hanya SATU baris yang bisa inline-edit sekaligus (pbDetMainEditState),
// makanya input inline-nya pakai id tetap (input_detmain_inline_*), tidak perlu id unik per
// baris. Render dari cache pbBundle.detail, tidak request ke server.
function pbRenderDetailMain (kodebom, kodeprs) {
  pbDetMainEditState = null
  pbDetMainRows = ((pbBundle && pbBundle.detail) || []).filter(function (d) {
    return d.KodeBOM === kodebom && d.KodePrs === kodeprs
  })
  pbDetMainRenderRows()
}

function pbDetMainRenderRows () {
  let rowTable = ''

  pbDetMainRows.forEach((item) => {
    if (pbDetMainEditState !== null && pbDetMainEditState !== 'new' && pbDetMainEditState == item.Urut) {
      rowTable += pbDetMainBarisInlineHtml(item)
      return
    }

    let namaEsc = String(item.NAMABRG ?? item.KodeBrg ?? '').replace(/'/g, "\\'").replace(/"/g, '&quot;')
    rowTable += `
      <tr>
        <td>${item.KodeBrg ?? ''}</td>
        <td>${item.NAMABRG ?? ''}</td>
        <td>${item.SAT1 ?? ''}</td>
        <td class="text-right">${formatAngka(Number(item.Numerator ?? 0).toFixed(2))}</td>
        <td class="text-right">${formatAngka(Number(item.Denominator ?? 0).toFixed(2))}</td>
        <td class="text-right">${formatAngka(Number(item.LossRatio ?? 0).toFixed(2))}</td>
        <td class="text-center">
          <button class="btn-action-sm btn-action-success" type="button" onclick="pbDetMainEditBaris(${item.Urut})"><i class="bi bi-pen"></i></button>
          <button class="btn-action-sm btn-action-danger" type="button" onclick="pbDetMainHapusBaris(${item.Urut}, '${namaEsc}')"><i class="bi bi-trash"></i></button>
        </td>
      </tr>
    `
  })

  if (pbDetMainEditState === 'new') {
    rowTable += pbDetMainBarisInlineHtml(null)
  }

  if (!rowTable) {
    rowTable = '<tr><td colspan="7" class="text-center text-muted">Belum ada detail</td></tr>'
  }

  document.getElementById('tabel_data_detail').innerHTML = rowTable
}

// item=null -> baris baru (Tambah, Choice='I'); item terisi -> baris sedang diedit di tempat
// (Choice='U'), nilai lama jadi isi awal input. Kode Barang readonly + tombol cari (picker
// SENDIRI #formPilihBarangDetail, bukan punya modal lama) supaya nama/satuan ikut terisi
// otomatis.
function pbDetMainBarisInlineHtml (item) {
  let kodebrg = item ? item.KodeBrg : ''
  let namabrg = item ? (item.NAMABRG ?? '') : ''
  let sat = item ? (item.SAT1 ?? '') : ''
  let numerator = formatAngka(Number(item ? (item.Numerator ?? 0) : 0).toFixed(2))
  let denominator = formatAngka(Number(item ? (item.Denominator ?? 0) : 0).toFixed(2))
  let lossratio = formatAngka(Number(item ? (item.LossRatio ?? 0) : 0).toFixed(2))
  let urutArg = item ? item.Urut : "'new'"

  return `
    <tr>
      <td>
        <div class="input-group input-group-sm">
          <input type="text" class="form-control" id="input_detmain_inline_kodebrg" value="${kodebrg}" readonly>
          <div class="input-group-append">
            <button type="button" class="btn btn-chip-biru btn-select" onclick="buttonKodeBarangDetailMain()" title="Cari Kode Barang"><i class="bi bi-search"></i></button>
          </div>
        </div>
      </td>
      <td><input type="text" class="form-control form-control-sm" id="input_detmain_inline_namabrg" value="${namabrg}" disabled></td>
      <td><input type="text" class="form-control form-control-sm" id="input_detmain_inline_sat" value="${sat}" disabled></td>
      <td><input type="text" inputmode="decimal" class="form-control form-control-sm" id="input_detmain_inline_numerator" value="${numerator}" oninput="formatAngkaKetik(this)" onblur="formatAngkaInput(this)"></td>
      <td><input type="text" inputmode="decimal" class="form-control form-control-sm" id="input_detmain_inline_denominator" value="${denominator}" oninput="formatAngkaKetik(this)" onblur="formatAngkaInput(this)"></td>
      <td><input type="text" inputmode="decimal" class="form-control form-control-sm" id="input_detmain_inline_lossratio" value="${lossratio}" oninput="formatAngkaKetik(this)" onblur="formatAngkaInput(this)"></td>
      <td class="text-center">
        <button class="btn-action-sm btn-action-primary" type="button" onclick="pbDetMainSimpanBaris(${urutArg})" title="Simpan"><i class="bi bi-check2"></i></button>
        <button class="btn-action-sm btn-action-danger" type="button" onclick="pbDetMainBatalInline()" title="Batal"><i class="bi bi-x"></i></button>
      </td>
    </tr>
  `
}

function pbDetMainTambahBaris () {
  if (!pbKodePrsAktif) {
    alertify.warning('Klik salah satu baris di Daftar Proses terlebih dahulu')
    return
  }
  pbDetMainEditState = 'new'
  pbDetMainRenderRows()
}

function pbDetMainEditBaris (urut) {
  pbDetMainEditState = urut
  pbDetMainRenderRows()
}

function pbDetMainBatalInline () {
  pbDetMainEditState = null
  pbDetMainRenderRows()
}

// Simpan Tambah/Edit Detail BOM inline -- sp_BOM Choice='I' (urut 'new') atau Choice='U'
// (urut terisi). Lihat ProduksiBomController::spBOM(): untuk Choice='I', kalau KodePrs ini
// belum pernah dipakai BOM ini (Status masih "Belum"), baris DBBOMProses-nya dibuat dulu di
// server sebelum exec sp_bom.
function pbDetMainSimpanBaris (urut) {
  if (!pbKodePrsAktif) {
    alertify.warning('Klik salah satu baris di Daftar Proses terlebih dahulu')
    return
  }

  let kodebrg = $('#input_detmain_inline_kodebrg').val()
  if (!kodebrg) {
    alertify.warning('Pilih Kode Barang terlebih dahulu')
    return
  }

  let choice = (urut === 'new') ? 'I' : 'U'
  let kodeprsAktif = pbKodePrsAktif
  let kodebomAktif = pbKodeBomAktif

  $.ajax({
    url: "{!! url('produksibomspbom') !!}",
    type: "post",
    data: {
      _token: $('#_token').val(),
      choice: choice,
      kodebom: kodebomAktif,
      kodeprs: kodeprsAktif,
      urut: choice === 'U' ? urut : '',
      kodebrg: kodebrg,
      numerator: unformatAngka($('#input_detmain_inline_numerator').val()),
      denominator: unformatAngka($('#input_detmain_inline_denominator').val()),
      lossratio: unformatAngka($('#input_detmain_inline_lossratio').val()),
    },
    success: function () {
      alertify.success(choice === 'U' ? 'Detail BOM berhasil diubah' : 'Detail BOM berhasil ditambahkan')
      if (choice === 'I' && !pbKodePrsSudah) { pbKodePrsSudah = true }
      // Draft ini baru saja benar-benar dapat Kode Proses (DBBOMProses-nya dibuat server di
      // spBOM() Choice='I') -- bukan draft kosong lagi, batalkan rencana hapusnya.
      if (pbBomDraftKosong && kodebomAktif === pbBomDraftKosong.kodebom) { pbBersihkanBomDraftKosong() }
      // Detail/status Proses baru saja berubah di server -- bundle ditarik ulang (kodebrg aktif
      // tetap sama), BOM+Proses yang lagi dipilih disorot lagi lewat autoPilih* supaya user
      // tidak perlu klik ulang dari atas.
      pbMuatBundle(pbKodeBarangAktif, kodebomAktif, kodeprsAktif)
    },
    error: function () {
      alertify.error('Gagal menyimpan Detail BOM')
    }
  });
}

function pbDetMainHapusBaris (urut, namabrg) {
  alertify.confirm('Hapus Detail BOM', 'Apakah yakin ingin menghapus "' + namabrg + '" dari BOM ini?',
    function () {
      let kodebomAktif = pbKodeBomAktif
      let kodeprsAktif = pbKodePrsAktif

      $.ajax({
        url: "{!! url('produksibomspbom') !!}",
        type: "post",
        data: {
          _token: $('#_token').val(),
          choice: 'D',
          kodebom: kodebomAktif,
          kodeprs: kodeprsAktif,
          urut: urut,
        },
        success: function () {
          alertify.success('Detail BOM berhasil dihapus')
          pbMuatBundle(pbKodeBarangAktif, kodebomAktif, kodeprsAktif)
        },
        error: function () {
          alertify.error('Gagal menghapus Detail BOM')
        }
      });
    },
    function () {
      alertify.error('Gagal menghapus Detail BOM')
    }
  );
}

// Picker Kode Barang punya #tabel_detail inline -- instance SENDIRI (#formPilihBarangDetail,
// didefinisikan di markup atas), terpisah dari #formKodeBarangDetail milik
// modalProduksiBOM.blade.php supaya tidak tergantung sama sekali pada modal yang sudah tidak
// dipakai itu.
let tabelKodeBarangMainDT = null

function buttonKodeBarangDetailMain () {
  if (!tabelKodeBarangMainDT) {
    document.getElementById('tabel_data_pilihbarangdetail').innerHTML = ''
    tabelKodeBarangMainDT = $('#tabel_pilihbarangdetail').DataTable({
      serverSide: true,
      processing: true,
      searching: true,
      ordering: false,
      // Kotak Search bawaan DataTables, kecil & pojok kanan atas seperti picker lain (lihat
      // formPilihBahanBaku/spkPilihBarangJadi di produksispk.blade.php). searchDelay 400ms
      // supaya tidak nembak request tiap ketikan.
      searchDelay: 400,
      ajax: {
        url: "{!! url('produksibomlistkodebarang') !!}",
        type: 'GET',
      },
      columns: [
        { data: 'KODEBRG' },
        { data: 'NAMABRG' },
      ],
      lengthMenu: [[10, 25, 50, 100], [10, 25, 50, 100]],
      pageLength: 10,
      language: {
        lengthMenu: 'Tampilkan _MENU_',
        emptyTable: 'Tidak ada data',
        zeroRecords: 'Tidak ada data yang cocok dengan pencarian',
        processing: 'Memuat...'
      },
      createdRow: function (row, data) {
        $(row).addClass('pick-row').on('click', function () {
          document.getElementById('input_detmain_inline_kodebrg').value = data.KODEBRG
          document.getElementById('input_detmain_inline_namabrg').value = data.NAMABRG
          document.getElementById('input_detmain_inline_sat').value = data.SAT1 || ''
          $('#formPilihBarangDetail').modal('hide')
        })
      }
    })
  }

  tabelKodeBarangMainDT.search('').draw()
  $('#formPilihBarangDetail').modal('show')
}

// Tambah BOM -- dipicu tombol "+" di kolom Actions tabel kiri, langsung bawa KodeBrg+NamaBrg
// baris yang diklik (lewat render() di loadAll()) -- TIDAK butuh baris itu diklik/dipilih
// dulu. Kode BOM dihitung DAN langsung di-INSERT ke DBBOM oleh server
// (produksibomnextkodebom, lihat ProduksiBomController::nextKodeBom()), pola <KodeBrg>-NN.
// TIDAK ADA MODAL lagi -- barang ini langsung ditampilkan di panel kanan (persis seperti klik
// barisnya di tabel kiri) lalu Kode BOM yang baru dibuat langsung disorot/dipilih, supaya user
// tinggal pilih Kode Proses untuk mulai isi Detail BOM.
function buttonAdd (kodebrg, namabrg) {
  if (!kodebrg) { return }

  $.ajax({
    url: "{!! url('produksibomnextkodebom') !!}",
    type: "get",
    data: { kodebrg: kodebrg },
    success: function (res) {
      alertify.success('Kode BOM ' + res.kodebom + ' dibuat')
      pbSetBomDraftKosong(res.kodebom, kodebrg)

      if (kodebrg !== pbKodeBarangAktif) {
        $('#tabel tbody tr').removeClass('pb-row-selected')
        pbPilihBarang(kodebrg, namabrg)
      }

      pbMuatBundle(kodebrg, res.kodebom)
    },
    error: function () {
      alertify.error('Gagal membuat Kode BOM baru')
    }
  });
}

function buttonEdit (kodebrg) {
  alertify.message('Koreksi BOM belum tersedia')
}

// Shim kompatibilitas -- modalProduksiBOM.blade.php (sengaja dibiarkan ada tapi tidak pernah
// dibuka lagi dari halaman ini, lihat catatan di atas pbPilihBarang()) masih memanggil nama
// ini di akhir pbDetSimpanBaris()/buttonHapusDetailBom() miliknya sendiri. Jalur itu memang
// tidak tersentuh selama #formAddBOM tidak pernah dibuka, tapi fungsi ini tetap didefinisikan
// di sini sebagai jaring pengaman supaya tidak ReferenceError kalau suatu saat tersentuh.
function pbRefreshDetailJikaAktif () {}

function submitPrint (kodebrg) {
  alertify.message('Cetak BOM belum tersedia')
}

window.onload = function () {
  // Halaman ini baru dibuka/direfresh -- draft Kode BOM kosong yang nyangkut dari kunjungan
  // SEBELUMNYA (localStorage, lihat pbBomDraftKosong di atas) dibuang di sini; tidak ada
  // barang/BOM yang sedang aktif lagi di state baru ini jadi tidak perlu dicek "ditinggal atau
  // tidak" seperti di pbPilihBarang().
  if (pbBomDraftKosong) {
    pbHapusBomDraftKosong(pbBomDraftKosong.kodebom)
    pbBersihkanBomDraftKosong()
  }

  // Default "Tampilkan" halaman ini 25 baris (bawaan toolbarMaster = 10) -- dropdown disetel
  // SEBELUM loadAll() supaya MasterList.opsi() (pageLength: panjangHalaman()) langsung
  // membaca 25. Cuma saat halaman dibuka; loadAll() yang dipanggil ulang tidak mereset pilihan.
  $('#tabel_length_visual').val('25')
  loadAll();
  // Diulang sekali lagi setelah layout benar-benar settle (font/baris toolbar dsb) --
  // panggilan di dalam loadAll()/drawCallback kadang berjalan sebelum browser selesai
  // menghitung tinggi .card hasil flex:1, jadi hasil pertamanya bisa 0/salah.
  setTimeout(pbAturTinggi, 50)
};

</script>
@endsection

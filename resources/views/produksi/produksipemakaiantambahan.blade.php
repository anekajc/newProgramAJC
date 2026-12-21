@extends('newmasterTest')
@section('buttons')

@endsection
@section('page-title', 'Pemakaian Tambahan')

{{-- Pemakaian Tambahan -- sisi OTORISASI dari Permintaan Tambahan (DBPermintaanTambahan/Det). Dua
     tab: "Outstanding PTB" (permintaan yang masih Pending -- buttonDetail + buttonOtorisasi) dan
     "Pemakaian Tambahan" (permintaan yang SUDAH disetujui -- riwayat, buttonDetail saja). Otorisasi
     adalah satu-satunya tempat baris Kode Barang permintaan BENAR-BENAR masuk ke DBSPKDET (sp_SPK
     Choice 'I', lihat ProduksiPemakaianTambahanController::otorisasi()). Versi BP-level lama
     (tambah Kode Barang langsung ke BP) diarsipkan 15 Des 2026, lihat
     ProduksiPemakaianTambahanControllerOldVer15Des2026.php /
     produksipemakaiantambahanOldVer15Des2026.blade.php (tidak dirutekan). Kerangka tab disamakan
     dengan produksipemakaianbahan.blade.php (.tab-card/.custom-tabs). --}}
@section('css')
<link rel="stylesheet"
    href="{!! URL::asset('css/report-table.css') !!}?v={{ @filemtime(base_path('public/css/report-table.css')) ?: '1' }}">
<link rel="stylesheet"
    href="{!! URL::asset('css/master-list.css') !!}?v={{ @filemtime(base_path('public/css/master-list.css')) ?: '1' }}">
<link rel="stylesheet"
    href="{!! URL::asset('css/produksi-oval.css') !!}?v={{ @filemtime(base_path('public/css/produksi-oval.css')) ?: '1' }}">
<style>

  .pt-grid {
    width: 100%;
    border-collapse: collapse;
    font-size: 13px;
  }
  .pt-grid th,
  .pt-grid td {
    padding: 6px 10px;
    border-bottom: 1px solid #f3f4f6;
  }
  .pt-grid th {
    text-align: left;
    background: #f9fafb;
    color: #6b7280;
    font-weight: 600;
    text-transform: uppercase;
    font-size: 11px;
    letter-spacing: .04em;
    border-bottom: 1px solid #e5e7eb;
  }
  .pt-grid .text-right { text-align: right; }

  .pt-section-title {
    font-weight: 700;
    font-size: 13px;
    color: #374151;
    margin: 18px 0 6px;
  }

  /* Status Outstanding PTB (Belum/Sebagian) -- gaya sama dengan .prm-badge di
     produksipermintaantambahan.blade.php. */
  .pt-badge {
    display: inline-block;
    padding: 3px 10px;
    border-radius: 12px;
    font-size: 11px;
    font-weight: 700;
  }
  .pt-badge-belum { background: #fff7e6; color: #b7791f; }
  .pt-badge-sebagian { background: #e8f0fe; color: #2563eb; }
  .pt-badge-sudah { background: #e6f7ee; color: #2f8a5b; }

  /* Kolom Qty Otorisasi di grid form Tambah (#page2) bisa diedit langsung -- pola sama dengan
     .bp-qnt-input di produksipemakaianbahan.blade.php. */
  #ptFormGrid .pt-grid .pt-qnt-input {
    display: inline-block;
    width: 120px;
    height: 30px;
    padding: 2px 8px;
    text-align: right;
    font-size: 13px;
  }
  #ptFormGrid .pt-grid .pt-qnt-input.is-invalid-qnt {
    border-color: #dc3545;
    background: #fff5f5;
  }

  .btn-pill-pastel-green {
    background: #e6f7ee;
    border: 1px solid #c3ead6;
    color: #2f8a5b;
    font-size: 11px;
    padding: 2px 10px;
  }
  .btn-pill-pastel-green:hover,
  .btn-pill-pastel-green:focus {
    background: #d6f0e3;
    border-color: #b0e0c6;
    color: #256f49;
  }

  /* Header kolom interaktif (report-table.js, lewat MasterList.kolom()) -- po-table-header.css
     cuma menggaya id tabel yang didaftarkan di sana (#tabel, #tabel2, dst, dipakai halaman lain),
     #tabel_out/#tabel_app tidak termasuk jadi th-grip/th-gear tampil polos tanpa ini. Aturan di
     bawah disalin 1:1 dari po-table-header.css, cuma diganti scope -- variabel --rt-indigo/
     --rt-indigo-soft sudah didefinisikan global oleh po-table-header.css (dimuat newmasterTest). */
  #tabel_out thead th.rt-th,
  #tabel_app thead th.rt-th {
    padding: 0;
    vertical-align: middle;
    background-position: right 26px center;
  }
  #tabel_out thead th.rt-th .th-inner,
  #tabel_app thead th.rt-th .th-inner {
    display: flex;
    align-items: center;
    gap: 6px;
    padding: 10px 14px;
    cursor: grab;
  }
  #tabel_out thead th.rt-th .th-inner.dragging,
  #tabel_app thead th.rt-th .th-inner.dragging { opacity: .4; }
  #tabel_out thead th.rt-th.drag-over .th-inner,
  #tabel_app thead th.rt-th.drag-over .th-inner { box-shadow: inset 3px 0 0 var(--rt-indigo); }
  #tabel_out thead th.rt-th .th-label,
  #tabel_app thead th.rt-th .th-label { flex: 1 1 auto; min-width: 0; white-space: nowrap; }
  #tabel_out thead th.rt-th.num .th-label,
  #tabel_app thead th.rt-th.num .th-label { text-align: right; }
  #tabel_out thead th.rt-th .th-grip,
  #tabel_app thead th.rt-th .th-grip {
    display: grid;
    grid-template-columns: repeat(2, 3px);
    gap: 3px;
    flex-shrink: 0;
    opacity: .55;
    transition: opacity .12s;
  }
  #tabel_out thead th.rt-th .th-grip i,
  #tabel_app thead th.rt-th .th-grip i { width: 3px; height: 3px; border-radius: 50%; background: #C7C9D6; }
  #tabel_out thead th.rt-th:hover .th-grip,
  #tabel_app thead th.rt-th:hover .th-grip { opacity: 1; }
  #tabel_out thead th.rt-th .th-gear,
  #tabel_app thead th.rt-th .th-gear {
    display: flex;
    align-items: center;
    justify-content: center;
    width: 20px;
    height: 20px;
    flex-shrink: 0;
    padding: 0;
    border: none;
    border-radius: 6px;
    background: transparent;
    color: #B8BACA;
    font-size: 11px;
    line-height: 1;
    cursor: pointer;
    opacity: 0;
    transition: opacity .12s, background .12s, color .12s;
  }
  #tabel_out thead th.rt-th:hover .th-gear,
  #tabel_app thead th.rt-th:hover .th-gear { opacity: 1; }
  #tabel_out thead th.rt-th .th-gear:hover,
  #tabel_out thead th.rt-th .th-gear.active,
  #tabel_app thead th.rt-th .th-gear:hover,
  #tabel_app thead th.rt-th .th-gear.active {
    opacity: 1;
    background: var(--rt-indigo-soft);
    color: var(--rt-indigo);
  }
  #tabel_out thead th,
  #tabel_app thead th { position: sticky; top: 0; z-index: 20; }
</style>

@include('marketing.partials.tampilan-purchasing-css')
@endsection

@section('content')

<div id="page1">

  <div id="contentContainer" class="">
    <input type="hidden" name="_token" id="_token" value="{!! csrf_token() !!}" />
    <input type="hidden" id="periode_tahun" value="{!! $periode->tahun !!}" />
    <input type="hidden" id="periode_bulan" value="{!! $periode->bulan !!}" />

    <div class="card mb-3 tab-card">
      <div class="card-body">
        <div class="nav nav-tabs border-0 custom-tabs" id="ptTab" role="tablist">

          <a class="nav-item nav-link active"
            id="tab-out-btn"
            data-toggle="tab"
            href="#tab-out"
            role="tab"
            aria-controls="tab-out"
            aria-selected="true">
              Outstanding PTB
          </a>

          <a class="nav-item nav-link"
            id="tab-app-btn"
            data-toggle="tab"
            href="#tab-app"
            role="tab"
            aria-controls="tab-app"
            aria-selected="false">
              Pemakaian Tambahan
          </a>

        </div>
      </div>
    </div>

    <div class="card">
      <div class="card-body" style="padding:0;">
        <div class="tab-content" id="ptTabContent">

          {{-- Outstanding PTB: permintaan Pending -- Detail + Otorisasi. --}}
          <div class="tab-pane fade show active" id="tab-out" role="tabpanel" aria-labelledby="tab-out-btn">
            <div class="row">
              <div class="col-md-12">
                <div class="container-fluid col-sm-12" style="padding:0; margin:0; width:100%;">
                  <div class="po-toolbar">
                    <input type="search" id="outSearch" class="po-search-inp" placeholder="Cari data">
                    <div class="po-len-wrap">
                      <label for="outLen">Tampilkan</label>
                      <select id="outLen" class="po-len-inp">
                        <option value="10">10</option>
                        <option value="25">25</option>
                        <option value="50">50</option>
                        <option value="100">100</option>
                        <option value="-1">Semua</option>
                      </select>
                    </div>
                  </div>
                  <div id="rtBarOut"></div>
                  <table id="tabel_out" class="data-table">
                    <thead id="tabel_out_header" style="white-space:nowrap;"></thead>
                    <tbody id="tabel_data_out" class="text-left"></tbody>
                  </table>
                  <div class="po-rt-hint">
                    <i class="bi bi-info-circle"></i>
                    Seret judul kolom untuk mengubah urutannya. Klik <i class="bi bi-gear"></i> pada judul kolom
                    untuk menyembunyikan kolom atau mengatur jumlah desimal.
                  </div>
                </div>
              </div>
            </div>
          </div>

          {{-- Pemakaian Tambahan: permintaan yang sudah disetujui -- riwayat, Detail saja. --}}
          <div class="tab-pane fade" id="tab-app" role="tabpanel" aria-labelledby="tab-app-btn">
            <div class="row">
              <div class="col-md-12">
                <div class="container-fluid col-sm-12" style="padding:0; margin:0; width:100%;">
                  <div class="po-toolbar">
                    <input type="search" id="appSearch" class="po-search-inp" placeholder="Cari data">
                    <div class="po-len-wrap">
                      <label for="appLen">Tampilkan</label>
                      <select id="appLen" class="po-len-inp">
                        <option value="10">10</option>
                        <option value="25">25</option>
                        <option value="50">50</option>
                        <option value="100">100</option>
                        <option value="-1">Semua</option>
                      </select>
                    </div>
                  </div>
                  <div id="rtBarApp"></div>
                  <table id="tabel_app" class="data-table">
                    <thead id="tabel_app_header" style="white-space:nowrap;"></thead>
                    <tbody id="tabel_data_app" class="text-left"></tbody>
                  </table>
                  <div class="po-rt-hint">
                    <i class="bi bi-info-circle"></i>
                    Seret judul kolom untuk mengubah urutannya. Klik <i class="bi bi-gear"></i> pada judul kolom
                    untuk menyembunyikan kolom atau mengatur jumlah desimal.
                  </div>
                </div>
              </div>
            </div>
          </div>

        </div>
      </div>
    </div>

  </div>
</div>

{{-- ============================================================
     PAGE 2 -- Form Otorisasi (buttonAdd), menggantikan dialog konfirmasi Otorisasi lama. Kerangka
     disamakan dengan form Tambah BP di produksipemakaianbahan.blade.php (#formBsGrid): header
     read-only (No. Bukti/No. SPK/Tanggal/User Minta/Keterangan) + grid Kode Barang dengan kolom Qty
     Otorisasi BISA DIEDIT (pt-qnt-input, dibatasi ke sisa baris itu) supaya otorisasi bisa PARTIAL --
     qty yang tidak diisi penuh tetap outstanding, baris itu bisa dibuka lagi lewat buttonAdd nanti.
     ============================================================ --}}
<div id="page2" class="container-fluid" style="display: none">
<div id="ptFormGrid">
  <div class="row">
    <div class="col-6 text-left">
      <h5 id="ptFormJudul" style="margin:0; font-weight:700;">Otorisasi Permintaan Tambahan</h5>
    </div>
    <div class="col-6 text-right">
      <button type="button" class="btn btn-danger btn-lg" style="
              height: 30px;
              padding: 4px 12px;
              border-radius: 20px;
              font-size: 0.75rem;
              font-weight: 600;
              text-transform: uppercase;
              transition: background-color 0.3s, box-shadow 0.3s;
              box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);"
          onclick="ptTutupForm()">
        Close
      </button>
    </div>
  </div>

  <div class="modal-body" id="ptFormBody" style="padding-left:0; padding-right:0;">
    <div class="row">
      <div class="col-md-3">
        <div class="form-group">
          <label>No. SPK</label>
          <input type="text" class="form-control" id="input_ptform_spk" disabled>
        </div>
      </div>
      <div class="col-md-3">
        <div class="form-group">
          <label>Tanggal</label>
          <input type="text" class="form-control" id="input_ptform_tanggal" disabled>
        </div>
      </div>
      <div class="col-md-3">
        <div class="form-group">
          <label>User Minta</label>
          <input type="text" class="form-control" id="input_ptform_user" disabled>
        </div>
      </div>
      <div class="col-md-3">
        <div class="form-group">
          <label>Gudang <span class="text-danger">*</span></label>
          <select class="form-control" id="input_ptform_gudang"></select>
        </div>
      </div>
    </div>
    <div class="form-group">
      <label>Keterangan</label>
      <textarea class="form-control" id="input_ptform_keterangan" rows="2" disabled></textarea>
    </div>

    <div class="row mt-2">
      <div class="col-12 d-flex justify-content-end gap-2 mb-1" id="ptFormSwitcherQty">
        <button type="button" class="btn btn-sm rounded-pill btn-pill-pastel-green" onclick="ptIsiSemuaQty(0)">Isi 0 Semua</button>
        <button type="button" class="btn btn-sm rounded-pill btn-pill-pastel-green" onclick="ptIsiSemuaQty('sisa')">Isi Sisa Semua</button>
      </div>
      <div class="col-12" style="overflow:auto;">
        <table class="pt-grid">
          <thead>
            <tr>
              <th>Kode Barang</th><th>Nama Barang</th>
              <th class="text-right">Qty Diminta</th><th class="text-right">Qty Sudah Oto</th>
              <th class="text-right">Qty Otorisasi</th><th>Sat</th>
            </tr>
          </thead>
          <tbody id="tabel_data_ptform"><tr><td colspan="6" class="text-center text-muted">Memuat...</td></tr></tbody>
        </table>
      </div>
    </div>

    <div class="text-right mt-3" id="ptFormAksi">
      <button type="button" class="btn btn-sm btn-danger" onclick="ptTutupForm()">Batal</button>
      <button type="button" class="btn btn-sm btn-chip-biru" onclick="ptSimpanOtorisasi()">Simpan</button>
    </div>
  </div>
</div>
</div>

{{-- Detail satu permintaan -- header + baris, dipakai dari kedua tab
     (ProduksiPemakaianTambahanController::detail(), struktur sama dengan
     ProduksiPermintaanTambahanController::detail()). Kolom "Masuk BP" per baris = IsProses. --}}
<div class="modal fade" id="formDetailPT" tabindex="-1" role="dialog" aria-labelledby="formDetailPTLabel" aria-hidden="true">
  <div class="modal-dialog modal-lg modal-dialog-centered" role="document">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title" id="formDetailPTLabel">Detail Permintaan Tambahan</h5>
        <button type="button" class="close" data-dismiss="modal" aria-label="Close">
          <span aria-hidden="true">&times;</span>
        </button>
      </div>
      <div class="modal-body">
        <div class="row">
          <div class="col-md-3">
            <div class="form-group">
              <label>No. Bukti</label>
              <input type="text" class="form-control" id="input_ptdetail_nobukti" disabled>
            </div>
          </div>
          <div class="col-md-3">
            <div class="form-group">
              <label>No. SPK</label>
              <input type="text" class="form-control" id="input_ptdetail_spk" disabled>
            </div>
          </div>
          <div class="col-md-3">
            <div class="form-group">
              <label>Tanggal</label>
              <input type="text" class="form-control" id="input_ptdetail_tanggal" disabled>
            </div>
          </div>
          <div class="col-md-3">
            <div class="form-group">
              <label>User Minta</label>
              <input type="text" class="form-control" id="input_ptdetail_user" disabled>
            </div>
          </div>
        </div>
        <div class="row">
          <div class="col-md-4">
            <div class="form-group">
              <label>Oto User</label>
              <input type="text" class="form-control" id="input_ptdetail_otouser" disabled>
            </div>
          </div>
          <div class="col-md-4">
            <div class="form-group">
              <label>Tgl Oto</label>
              <input type="text" class="form-control" id="input_ptdetail_tgloto" disabled>
            </div>
          </div>
        </div>
        <div class="form-group">
          <label>Keterangan</label>
          <textarea class="form-control" id="input_ptdetail_keterangan" rows="2" disabled></textarea>
        </div>

        <div class="pt-section-title">Kode Barang yang diminta</div>
        <div class="row">
          <div class="col-12" style="overflow:auto;">
            <table class="pt-grid">
              <thead>
                <tr><th>Kode Barang</th><th>Nama Barang</th><th class="text-right">Qty</th><th>Sat</th><th>Masuk BP</th></tr>
              </thead>
              <tbody id="tabel_data_ptdetailitem"><tr><td colspan="5" class="text-center text-muted">Memuat...</td></tr></tbody>
            </table>
          </div>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-lg btn-batal-add" data-dismiss="modal">Tutup</button>
      </div>
    </div>
  </div>
</div>

@endsection

@section('js')
<script src="{!! URL::asset('js/report-table.js') !!}?v={{ @filemtime(base_path('public/js/report-table.js')) ?: '1' }}"></script>
<script src="{!! URL::asset('js/master-list.js') !!}?v={{ @filemtime(base_path('public/js/master-list.js')) ?: '1' }}"></script>

<script type="text/javascript">

let dataOut = []
let dataApp = []

function formatAngkaPT (n) {
  return Number(n).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 })
}

// Kolom tabel Outstanding PTB -- [field, label, tampil, tipe, total, desimal], disimpan per user
// lewat MasterList.kolom() (mode 1).
const OUT_KOLOM = [
  ['Nobukti', 'No. Bukti', 1, 'varchar', 0, 0],
  ['NoSPK', 'No. SPK', 1, 'varchar', 0, 0],
  ['Keterangan', 'Keterangan', 1, 'varchar', 0, 0],
  ['Status', 'Status', 1, 'varchar', 0, 0],
  ['Tanggal', 'Tanggal', 1, 'date', 0, 0],
  ['UserMinta', 'User Minta', 1, 'varchar', 0, 0]
]

// Status Outstanding PTB -- Belum (belum ada progres) / Sebagian (sudah ada baris yang diotorisasi
// sebagian/penuh tapi permintaan ini sendiri belum lunas semua -- lihat listOutstanding()).
function ptBadgeStatus (status) {
  let kelas = status === 'Sebagian' ? 'pt-badge-sebagian' : 'pt-badge-belum'
  return '<span class="pt-badge ' + kelas + '">' + (status ?? '') + '</span>'
}

// Kolom tabel Pemakaian Tambahan (riwayat otorisasi, Sudah ATAU Sebagian -- lihat
// ProduksiPemakaianTambahanController::listApproved()) -- mode 2.
const APP_KOLOM = [
  ['Nobukti', 'No. Bukti', 1, 'varchar', 0, 0],
  ['NoSPK', 'No. SPK', 1, 'varchar', 0, 0],
  ['Keterangan', 'Keterangan', 1, 'varchar', 0, 0],
  ['Status', 'Status', 1, 'varchar', 0, 0],
  ['Tanggal', 'Tanggal', 1, 'date', 0, 0],
  ['UserMinta', 'User Minta', 1, 'varchar', 0, 0],
  ['OtoUser', 'Oto User', 1, 'varchar', 0, 0],
  ['TglOto', 'Tgl Oto', 1, 'date', 0, 0]
]

// Status Pemakaian Tambahan -- Sudah (lunas) / Sebagian (masih outstanding sisanya, lihat Outstanding PTB).
function ptAppBadgeStatus (status) {
  let kelas = status === 'Sudah' ? 'pt-badge-sudah' : 'pt-badge-sebagian'
  return '<span class="pt-badge ' + kelas + '">' + (status ?? '') + '</span>'
}

function ptOpsi (lenSel) {
  return MasterList.opsi({ pageLength: Number($(lenSel).val()) || 10 })
}

// Tab "Outstanding PTB" -- ProduksiPemakaianTambahanController::listOutstanding().
function loadOut () {
  $.ajax({
    url: "{!! url('produksipemakaiantambahanlistoutstanding') !!}",
    type: "get",
    data: { tahun: $('#periode_tahun').val(), bulan: $('#periode_bulan').val() },
    success: function (res) {
      dataOut = Array.isArray(res) ? res : []
      renderTabelOut()
    },
    error: function () { alertify.error('Gagal memuat Outstanding PTB') }
  })
}

function renderTabelOut () {
  if ($.fn.DataTable.isDataTable('#tabel_out')) { $('#tabel_out').DataTable().destroy() }

  let cols = MasterList.kolomTampil('#tabel_out')
  document.getElementById('tabel_out_header').innerHTML = MasterList.headHtml(cols)
  let khusus = { Status: (item) => '<td>' + ptBadgeStatus(item.Status) + '</td>' }

  let rowTable = ''
  dataOut.forEach((item) => {
    let aksi = '<div class="action-buttons-wrap">'
    aksi += `<button title="Detail" class="btn-action-sm btn-action-warning" type="button" onclick='ptBukaDetail(${JSON.stringify(item)})'><i class="bi bi-info"></i></button>`
    aksi += `<button title="Tambah" class="btn-action-sm btn-action-primary" type="button" onclick="ptBukaAddForm('${item.Nobukti}')"><i class="bi bi-plus"></i></button>`
    aksi += '</div>'
    rowTable += MasterList.baris(item, cols, aksi, khusus)
  })

  document.getElementById('tabel_data_out').innerHTML = rowTable || ('<tr><td colspan="' + (cols.length + 1) + '" class="text-center text-muted">Tidak ada Outstanding PTB</td></tr>')
  let dt = $('#tabel_out').DataTable(ptOpsi('#outLen'))
  MasterList.selesai('#tabel_out')
  if ($('#outSearch').val()) { dt.search($('#outSearch').val()).draw() }
}

// Tab "Pemakaian Tambahan" -- ProduksiPemakaianTambahanController::listApproved().
function loadApp () {
  $.ajax({
    url: "{!! url('produksipemakaiantambahanlistapproved') !!}",
    type: "get",
    data: { tahun: $('#periode_tahun').val(), bulan: $('#periode_bulan').val() },
    success: function (res) {
      dataApp = Array.isArray(res) ? res : []
      renderTabelApp()
    },
    error: function () { alertify.error('Gagal memuat Pemakaian Tambahan') }
  })
}

function renderTabelApp () {
  if ($.fn.DataTable.isDataTable('#tabel_app')) { $('#tabel_app').DataTable().destroy() }

  let cols = MasterList.kolomTampil('#tabel_app')
  document.getElementById('tabel_app_header').innerHTML = MasterList.headHtml(cols)
  let khusus = { Status: (item) => '<td>' + ptAppBadgeStatus(item.Status) + '</td>' }

  let rowTable = ''
  dataApp.forEach((item) => {
    let aksi = `<button title="Detail" class="btn-action-sm btn-action-warning" type="button" onclick='ptBukaDetail(${JSON.stringify(item)})'><i class="bi bi-info"></i></button>`
    rowTable += MasterList.baris(item, cols, aksi, khusus)
  })

  document.getElementById('tabel_data_app').innerHTML = rowTable || ('<tr><td colspan="' + (cols.length + 1) + '" class="text-center text-muted">Belum ada Pemakaian Tambahan</td></tr>')
  let dt = $('#tabel_app').DataTable(ptOpsi('#appLen'))
  MasterList.selesai('#tabel_app')
  if ($('#appSearch').val()) { dt.search($('#appSearch').val()).draw() }
}

function ptPasangToolbar (idSearch, idLen, sel, onReady) {
  $(document).on('keyup', '#' + idSearch, function () {
    if ($.fn.DataTable.isDataTable(sel)) { $(sel).DataTable().search(this.value).draw() }
  })
  $(document).on('change', '#' + idLen, function () {
    if ($.fn.DataTable.isDataTable(sel)) { $(sel).DataTable().page.len(Number(this.value)).draw() }
  })
}
ptPasangToolbar('outSearch', 'outLen', '#tabel_out')
ptPasangToolbar('appSearch', 'appLen', '#tabel_app')

// Tab berganti: bar kolom tersembunyi (ReportTable) ikut milik tabel di tab yang tampil.
$(document).on('shown.bs.tab', '#ptTab [data-toggle="tab"]', function () {
  let sel = $(this).attr('href') === '#tab-app' ? '#tabel_app' : '#tabel_out'
  MasterList.pakaiKolom(sel)
  if (window.mktAturTinggiTabel) { window.mktAturTinggiTabel() }
})

// Detail -- sama untuk kedua tab, hanya butuh Nobukti baris yang diklik.
function ptBukaDetail (item) {
  document.getElementById('tabel_data_ptdetailitem').innerHTML = '<tr><td colspan="5" class="text-center text-muted">Memuat...</td></tr>'
  $.ajax({
    url: "{!! url('produksipemakaiantambahandetail') !!}",
    type: "get",
    dataType: "json",
    data: { nobukti: item.Nobukti },
    success: function (res) {
      let h = res.header || {}
      document.getElementById('input_ptdetail_nobukti').value = h.Nobukti ?? ''
      document.getElementById('input_ptdetail_spk').value = h.NoSPK ?? ''
      document.getElementById('input_ptdetail_tanggal').value = h.Tanggal ? String(h.Tanggal).substring(0, 10) : ''
      document.getElementById('input_ptdetail_user').value = h.UserMinta ?? ''
      document.getElementById('input_ptdetail_otouser').value = h.OtoUser ?? ''
      document.getElementById('input_ptdetail_tgloto').value = h.TglOto ? String(h.TglOto).substring(0, 10) : ''
      document.getElementById('input_ptdetail_keterangan').value = h.Keterangan ?? ''

      let rows = Array.isArray(res.items) ? res.items : []
      if (!rows.length) {
        document.getElementById('tabel_data_ptdetailitem').innerHTML = '<tr><td colspan="5" class="text-center text-muted">Tidak ada baris</td></tr>'
        return
      }
      let rowTable = ''
      rows.forEach((it) => {
        rowTable += `
          <tr>
            <td>${it.KodeBrg ?? ''}</td>
            <td>${it.NAMABRG ?? ''}</td>
            <td class="text-right">${formatAngkaPT(Number(it.Qnt ?? 0))}</td>
            <td>${it.Sat ?? ''}</td>
            <td>${ptMasukBPLabel(it)}</td>
          </tr>`
      })
      document.getElementById('tabel_data_ptdetailitem').innerHTML = rowTable
    },
    error: function () {
      document.getElementById('tabel_data_ptdetailitem').innerHTML = '<tr><td colspan="5" class="text-center text-muted">Gagal memuat detail</td></tr>'
    }
  })

  $('#formDetailPT').modal('show')
}

// Kolom "Masuk BP" di Detail -- checkmark hijau kalau baris itu sudah lunas (QtyOto >= Qnt), angka
// "sudah/diminta" kalau baru sebagian, "-" kalau belum tersentuh sama sekali.
function ptMasukBPLabel (it) {
  let qty = Number(it.Qnt ?? 0)
  let oto = Number(it.QtyOto ?? 0)
  if (oto <= 0) { return '-' }
  if (oto >= qty - 0.01) { return '<i class="bi bi-check-circle-fill" style="color:#2f8a5b;"></i>' }
  return '<span style="color:#b7791f;">' + formatAngkaPT(oto) + ' / ' + formatAngkaPT(qty) + '</span>'
}

// ===================== Form Otorisasi / buttonAdd (#page2) =====================
// Menggantikan dialog konfirmasi Otorisasi lama -- Qty per baris sekarang BISA DIEDIT (dibatasi ke
// sisa Qnt-QtyOto baris itu) supaya otorisasi bisa PARTIAL, pola sama dengan form Tambah BP di
// produksipemakaianbahan.blade.php (bpAmbilSPK()/bp-qnt-input).

let ptNobuktiAktif = null

function ptBukaAddForm (nobukti) {
  ptNobuktiAktif = nobukti
  document.getElementById('input_ptform_spk').value = ''
  document.getElementById('input_ptform_tanggal').value = ''
  document.getElementById('input_ptform_user').value = ''
  document.getElementById('input_ptform_keterangan').value = ''
  document.getElementById('tabel_data_ptform').innerHTML = '<tr><td colspan="6" class="text-center text-muted">Memuat...</td></tr>'
  ptIsiGudang()

  $.ajax({
    url: "{!! url('produksipemakaiantambahandetail') !!}",
    type: "get",
    dataType: "json",
    data: { nobukti: nobukti },
    success: function (res) {
      let h = res.header || {}
      document.getElementById('input_ptform_spk').value = h.NoSPK ?? ''
      document.getElementById('input_ptform_tanggal').value = h.Tanggal ? String(h.Tanggal).substring(0, 10) : ''
      document.getElementById('input_ptform_user').value = h.UserMinta ?? ''
      document.getElementById('input_ptform_keterangan').value = h.Keterangan ?? ''

      // Baris yang sudah lunas (sisa <= 0) tidak perlu ditampilkan lagi di sini -- tidak ada lagi yang
      // bisa diotorisasi dari baris itu.
      let rows = (Array.isArray(res.items) ? res.items : []).filter((it) => Number(it.Qnt ?? 0) - Number(it.QtyOto ?? 0) > 0.01)
      if (!rows.length) {
        document.getElementById('tabel_data_ptform').innerHTML = '<tr><td colspan="6" class="text-center text-muted">Semua baris sudah lunas diotorisasi</td></tr>'
        return
      }
      let rowTable = ''
      rows.forEach((it) => {
        let sisa = Math.max(Number(it.Qnt ?? 0) - Number(it.QtyOto ?? 0), 0)
        rowTable += `
          <tr>
            <td>${it.KodeBrg ?? ''}</td>
            <td>${it.NAMABRG ?? ''}</td>
            <td class="text-right">${formatAngkaPT(Number(it.Qnt ?? 0))}</td>
            <td class="text-right">${formatAngkaPT(Number(it.QtyOto ?? 0))}</td>
            <td class="text-right"><input type="text" inputmode="decimal" class="form-control pt-qnt-input" data-urut="${it.Urut}" data-sisa="${sisa}" value="${formatAngkaPT(sisa)}"></td>
            <td>${it.Sat ?? ''}</td>
          </tr>`
      })
      document.getElementById('tabel_data_ptform').innerHTML = rowTable
    },
    error: function () {
      document.getElementById('tabel_data_ptform').innerHTML = '<tr><td colspan="6" class="text-center text-muted">Gagal memuat detail</td></tr>'
    }
  })

  $('#page1').hide()
  $('#page2').show()
}

function ptTutupForm () {
  $('#page2').hide()
  $('#page1').show()
  if (window.mktAturTinggiTabel) { window.mktAturTinggiTabel() }
}

// Dropdown Gudang (DBGUDANG aktif) -- dimuat ulang tiap form dibuka, pola sama dengan
// produksipemakaianbahan.blade.php::bpIsiGudang().
function ptIsiGudang () {
  $.ajax({
    url: "{!! url('produksipemakaiantambahanlistgudang') !!}",
    type: "get",
    dataType: "json",
    success: function (res) {
      let opsi = '<option value="">- Pilih Gudang -</option>'
      ;(Array.isArray(res) ? res : []).forEach((g) => {
        opsi += `<option value="${g.KODEGDG}">${g.KODEGDG} - ${g.NAMA}</option>`
      })
      document.getElementById('input_ptform_gudang').innerHTML = opsi
    },
    error: function () {
      alertify.error('Gagal memuat daftar Gudang (coba muat ulang halaman)')
    }
  })
}

// Switcher di atas grid -- "Isi 0 Semua" (batalkan niat otorisasi baris itu saat ini, tetap outstanding)
// atau "Isi Sisa Semua" (otorisasi penuh semua baris yang masih tampil), pola sama dengan bpIsiSemuaQty().
function ptIsiSemuaQty (mode) {
  $('#tabel_data_ptform .pt-qnt-input').each(function () {
    let n = mode === 0 ? 0 : Math.max(this.dataset.sisa !== undefined ? Number(this.dataset.sisa) : 0, 0)
    this.value = formatAngkaPT(n)
    this.classList.remove('is-invalid-qnt')
  })
}

function angkaPT (teks) {
  let t = String(teks ?? '').replace(/,/g, '').trim()
  return t === '' ? NaN : Number(t)
}

// Qty Otorisasi: saat mengetik hanya angka dan titik (maks. 2 desimal) yang diterima; saat keluar
// kolom dirapikan ke format 2 desimal dan dibatasi (clamp) ke sisa baris itu (data-sisa).
$(document).on('input', '#tabel_data_ptform .pt-qnt-input', function () {
  let v = this.value.replace(/[^0-9.]/g, '')
  let titik = v.indexOf('.')
  if (titik !== -1) {
    v = v.slice(0, titik + 1) + v.slice(titik + 1).replace(/\./g, '').slice(0, 2)
  }
  this.value = v
  this.classList.remove('is-invalid-qnt')
})

$(document).on('blur', '#tabel_data_ptform .pt-qnt-input', function () {
  let n = angkaPT(this.value)
  if (isNaN(n)) { this.classList.add('is-invalid-qnt'); return }
  let sisa = this.dataset.sisa !== undefined ? Number(this.dataset.sisa) : null
  if (sisa !== null && !isNaN(sisa) && n > sisa) {
    n = Math.max(sisa, 0)
    alertify.warning('Qty tidak boleh melebihi sisa (' + formatAngkaPT(sisa) + ')')
  }
  this.value = formatAngkaPT(n)
  this.classList.toggle('is-invalid-qnt', n < 0)
})

// Enter di kolom Qty pindah ke Qty baris berikutnya (seperti grid BP).
$(document).on('keydown', '#tabel_data_ptform .pt-qnt-input', function (e) {
  if (e.key !== 'Enter') { return }
  e.preventDefault()
  let semua = $('#tabel_data_ptform .pt-qnt-input')
  let i = semua.index(this)
  if (i < semua.length - 1) { semua.eq(i + 1).focus().select() } else { this.blur() }
})

// Simpan -- kirim qty[Urut] = jumlah yang diisi (0/kosong tidak dikirim, artinya baris itu dilewati
// ronde ini) ke otorisasi() (PARTIAL, lihat ProduksiPemakaianTambahanController::otorisasi()).
function ptSimpanOtorisasi () {
  let inputs = $('#tabel_data_ptform .pt-qnt-input')
  if (!inputs.length) {
    alertify.warning('Tidak ada baris untuk diotorisasi')
    return
  }

  let qty = {}
  let salah = null
  let adaYangDiisi = false
  inputs.each(function () {
    let n = angkaPT(this.value)
    if (isNaN(n) || n < 0) {
      this.classList.add('is-invalid-qnt')
      if (!salah) { salah = this }
    } else {
      this.classList.remove('is-invalid-qnt')
      if (n > 0) {
        qty[$(this).data('urut')] = n
        adaYangDiisi = true
      }
    }
  })
  if (salah) {
    alertify.warning('Qty harus berupa angka 0 atau lebih')
    salah.focus()
    return
  }
  if (!adaYangDiisi) {
    alertify.warning('Isi Qty setidaknya satu baris (lebih dari 0)')
    return
  }

  let kodegdg = $('#input_ptform_gudang').val()
  if (!kodegdg) {
    alertify.warning('Pilih Gudang terlebih dahulu')
    return
  }

  alertify.confirm('Otorisasi Permintaan', 'Otorisasi permintaan ' + ptNobuktiAktif + ' sesuai Qty yang diisi? Satu dokumen BP baru akan dibuat.', function () {
    $.ajax({
      url: "{!! url('produksipemakaiantambahanotorisasi') !!}",
      type: "post",
      dataType: "json",
      data: {
        _token: $('#_token').val(),
        nobukti: ptNobuktiAktif,
        qty: qty,
        kodegdg: kodegdg,
        tahun: $('#periode_tahun').val(),
        bulan: $('#periode_bulan').val()
      },
      success: function (res) {
        alertify.success((res.jumlahBaris ?? 0) + ' Kode Barang berhasil masuk ke BP ' + res.nobuktibp)
        ptTutupForm()
        loadOut()
        loadApp()
      },
      error: function (xhr) {
        alertify.error(xhr.responseJSON?.message || 'Gagal otorisasi')
      }
    })
  }, function () {})
}

window.onload = function () {
  MasterList.kolom({ href: 'produksipemakaiantambahan', mode: 1, table: '#tabel_out', bar: '#rtBarOut', kolom: OUT_KOLOM, onChange: renderTabelOut })
  MasterList.kolom({ href: 'produksipemakaiantambahan', mode: 2, table: '#tabel_app', bar: '#rtBarApp', kolom: APP_KOLOM, onChange: renderTabelApp })
  MasterList.pakaiKolom('#tabel_out')
  loadOut()
  loadApp()
}

</script>
@endsection

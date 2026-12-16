@extends('newmasterTest')
@section('buttons')

@endsection
@section('page-title', 'Permintaan Tambahan')

{{-- Permintaan Tambahan -- REQUEST murni ke DBPermintaanTambahan/Det (BUKAN lagi pemicu langsung ke
     SPK, diubah 15 Des 2026: "permintaan tambahan is the request, the acception into SPK comes
     inside Pemakaian Tambahan"). Landing page (#tabel_prm) daftar semua permintaan periode aktif
     (listAll()) dengan status Pending/Disetujui/Ditolak -- CRUD penuh selama masih Pending (Detail
     selalu ada; Edit/Hapus cuma untuk Pending, ditolak server-side kalau sudah diproses). Alur
     Tambah/Edit: user cari & pilih SPK sendiri lewat tombol kaca pembesar (listSPK(), modal picker,
     TIDAK otomatis terbuka) -> isi Keterangan (wajib) -> tambah baris Kode Barang (form menampilkan
     dulu Kode Barang yang SUDAH ada di SPK itu, loadItemSPK(), read-only, cuma referensi). Simpan
     HANYA menulis baris request (simpan()/update()) -- TIDAK ada sp_SPK di sini. Otorisasi yang
     benar-benar memasukkan baris ke DBSPKDET ada di menu Pemakaian Tambahan (tab "Outstanding PTB"). --}}
@section('css')
<link rel="stylesheet"
    href="{!! URL::asset('css/report-table.css') !!}?v={{ @filemtime(base_path('public/css/report-table.css')) ?: '1' }}">
<link rel="stylesheet"
    href="{!! URL::asset('css/master-list.css') !!}?v={{ @filemtime(base_path('public/css/master-list.css')) ?: '1' }}">
<link rel="stylesheet"
    href="{!! URL::asset('css/picker-kas.css') !!}?v={{ @filemtime(base_path('public/css/picker-kas.css')) ?: '1' }}">
<link rel="stylesheet"
    href="{!! URL::asset('css/produksi-oval.css') !!}?v={{ @filemtime(base_path('public/css/produksi-oval.css')) ?: '1' }}">
<style>

  .prm-grid {
    width: 100%;
    border-collapse: collapse;
    font-size: 13px;
  }
  .prm-grid th,
  .prm-grid td {
    padding: 6px 10px;
    border-bottom: 1px solid #f3f4f6;
  }
  .prm-grid th {
    text-align: left;
    background: #f9fafb;
    color: #6b7280;
    font-weight: 600;
    text-transform: uppercase;
    font-size: 11px;
    letter-spacing: .04em;
    border-bottom: 1px solid #e5e7eb;
  }
  .prm-grid .text-right { text-align: right; }

  .prm-section-title {
    font-weight: 700;
    font-size: 13px;
    color: #374151;
    margin: 18px 0 6px;
  }

  .prm-badge {
    display: inline-block;
    padding: 2px 10px;
    border-radius: 999px;
    font-size: 11px;
    font-weight: 600;
  }
  .prm-badge-pending { background: #fff7e6; color: #b7791f; }
  .prm-badge-disetujui { background: #e6f7ee; color: #2f8a5b; }
  .prm-badge-ditolak { background: #fdeceb; color: #c0392b; }

  /* Header kolom interaktif (report-table.js, lewat MasterList.kolom()) -- po-table-header.css
     cuma menggaya id tabel yang didaftarkan di sana (#tabel, #tabel2, dst, dipakai halaman lain),
     #tabel_prm tidak termasuk jadi th-grip/th-gear tampil polos tanpa ini. Aturan di bawah disalin
     1:1 dari po-table-header.css, cuma diganti scope ke #tabel_prm -- variabel --rt-indigo/
     --rt-indigo-soft sudah didefinisikan global oleh po-table-header.css (dimuat newmasterTest). */
  #tabel_prm thead th.rt-th {
    padding: 0;
    vertical-align: middle;
    background-position: right 26px center;
  }
  #tabel_prm thead th.rt-th .th-inner {
    display: flex;
    align-items: center;
    gap: 6px;
    padding: 10px 14px;
    cursor: grab;
  }
  #tabel_prm thead th.rt-th .th-inner.dragging { opacity: .4; }
  #tabel_prm thead th.rt-th.drag-over .th-inner { box-shadow: inset 3px 0 0 var(--rt-indigo); }
  #tabel_prm thead th.rt-th .th-label { flex: 1 1 auto; min-width: 0; white-space: nowrap; }
  #tabel_prm thead th.rt-th.num .th-label { text-align: right; }
  #tabel_prm thead th.rt-th .th-grip {
    display: grid;
    grid-template-columns: repeat(2, 3px);
    gap: 3px;
    flex-shrink: 0;
    opacity: .55;
    transition: opacity .12s;
  }
  #tabel_prm thead th.rt-th .th-grip i { width: 3px; height: 3px; border-radius: 50%; background: #C7C9D6; }
  #tabel_prm thead th.rt-th:hover .th-grip { opacity: 1; }
  #tabel_prm thead th.rt-th .th-gear {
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
  #tabel_prm thead th.rt-th:hover .th-gear { opacity: 1; }
  #tabel_prm thead th.rt-th .th-gear:hover,
  #tabel_prm thead th.rt-th .th-gear.active {
    opacity: 1;
    background: var(--rt-indigo-soft);
    color: var(--rt-indigo);
  }
  #tabel_prm thead th { position: sticky; top: 0; z-index: 20; }
</style>

@include('marketing.partials.tampilan-purchasing-css')
@endsection

@section('content')

<div id="page1">

  <div id="contentContainer" class="">
    <input type="hidden" name="_token" id="_token" value="{!! csrf_token() !!}" />
    <input type="hidden" id="periode_tahun" value="{!! $periode->tahun !!}" />
    <input type="hidden" id="periode_bulan" value="{!! $periode->bulan !!}" />

    <div class="card">
      <div class="card-body" style="padding:0;">
        <div class="row">
          <div class="col-md-12">
            <div class="container-fluid col-sm-12" style="padding:0; margin:0; width:100%;">
              <div class="po-toolbar">
                <input type="search" id="prmSearch" class="po-search-inp" placeholder="Cari data">
                <div class="po-len-wrap">
                  <label for="prmLen">Tampilkan</label>
                  <select id="prmLen" class="po-len-inp">
                    <option value="10">10</option>
                    <option value="25">25</option>
                    <option value="50">50</option>
                    <option value="100">100</option>
                    <option value="-1">Semua</option>
                  </select>
                </div>
                <button type="button" id="AddVisibility" class="btn btn-dpp-utama ml-auto" onclick="prmBukaFormTambah()">Tambah</button>
              </div>

              <div id="masterListCfg" class="d-none"
                   data-load-header="{{ url('globalfunctions_doLoadHeader') }}"
                   data-simpan-header="{{ url('globalfunctions_doSimpanHeader') }}"></div>
              <div id="rtBar"></div>

              <table id="tabel_prm" class="data-table">
                <thead id="tabel_prm_header" style="white-space:nowrap;">
                  <tr>
                    <th style="padding: 4px 12px;" scope="col">Actions</th>
                  </tr>
                </thead>
                <tbody id="tabel_data_prm" class="text-left"></tbody>
              </table>

              <div class="po-rt-hint">
                <i class="bi bi-info-circle"></i>
                Seret judul kolom untuk mengubah urutannya. Klik <i class="bi bi-gear"></i> pada judul kolom untuk menyembunyikan kolom.
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>

  </div>
</div>

{{-- ============================================================
     PAGE 2 -- Tambah Kode Barang ke SPK (dipilih lewat picker, BP tidak terlibat). Di bawahnya
     ditampilkan dulu Kode Barang yang SUDAH ada di SPK ini (read-only, loadItemSPK()), baru bagian
     "tambah baris baru" (picker #formPilihBarangPrm) + Simpan (langsung masuk DBSPKDET).
     ============================================================ --}}
<div id="page2" class="container-fluid" style="display: none">
<div id="formPrmGrid">
  <div id= "formBsGrid" class="row">
    <div class="col-md-3">
      <div class="form-group mb-2">
        <label>No. SPK</label>
        <div class="input-group">
          <input type="text" class="form-control" id="input_prm_spk" disabled>
          <div class="input-group-append">
            <button type="button" class="btn btn-chip-biru btn-select" onclick="prmBukaPickerSPK()"><i class="bi bi-search"></i></button>
          </div>
        </div>
      </div>
      <div class="form-group mb-0">
        <label>Tanggal SPK</label>
        <input type="text" class="form-control" id="input_prm_spk_tanggal" disabled>
      </div>
    </div>
    <div class="col-md-5">
      <div class="form-group mb-0">
        <label>Keterangan</label>
        <textarea class="form-control" style=" height: 120px;"id="input_prm_keterangan" rows="2"></textarea>
      </div>
    </div>
    <div class="col-md-4 text-right">
      <button type="button" class="btn btn-danger btn-lg" style="
              height: 30px;
              padding: 4px 12px;
              border-radius: 20px;
              font-size: 0.75rem;
              font-weight: 600;
              text-transform: uppercase;
              transition: background-color 0.3s, box-shadow 0.3s;
              box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);"
          onclick="prmTutupForm()">
        Close
      </button>
    </div>
  </div>

  <div class="modal-body" id="prmFormBody" style="padding-left:0; padding-right:0;">

    <div id="prmBlokRest">
      <div class="prm-section-title">Barang dalam SPK</div>
      <div class="row">
        <div class="col-12" style="overflow:auto;">
          <table class="prm-grid">
            <thead>
              <tr><th>Kode Barang</th><th>Nama Barang</th><th class="text-right">Qty</th><th>Sat</th></tr>
            </thead>
            <tbody id="tabel_data_prmitemada"><tr><td colspan="4" class="text-center text-muted">Memuat...</td></tr></tbody>
          </table>
        </div>
      </div>

      <div class="prm-section-title">Tambah Bahan Baku</div>
      <div class="row mt-2">
        <div class="col-md-4">
          <div class="form-group">
            <label>Kode Barang</label>
            <div class="input-group">
              <input type="text" class="form-control" id="input_prm_pilih_kodebrg" disabled>
              <div class="input-group-append">
                <button type="button" class="btn btn-chip-biru btn-select" onclick="prmBukaPickerBarang()"><i class="bi bi-search"></i></button>
              </div>
            </div>
          </div>
        </div>
        <div class="col-md-4">
          <div class="form-group">
            <label>Nama Barang</label>
            <input type="text" class="form-control" id="input_prm_pilih_namabrg" disabled>
          </div>
        </div>
        <div class="col-md-2">
          <div class="form-group">
            <label>Qty</label>
            <input type="text" inputmode="decimal" class="form-control text-right" id="input_prm_pilih_qty">
          </div>
        </div>
        <div class="col-md-2 d-flex align-items-end">
          <div class="form-group w-100">
            <button type="button" class="btn btn-chip-biru w-100" onclick="prmTambahBaris()">Simpan</button>
          </div>
        </div>
      </div>

      <div class="row mt-2">
        <div class="col-12" style="overflow:auto;">
          <table class="prm-grid">
            <thead>
              <tr>
                <th>Kode Barang</th><th>Nama Barang</th>
                <th class="text-right">Qty</th><th>Sat</th><th></th>
              </tr>
            </thead>
            <tbody id="tabel_data_prmform"><tr><td colspan="5" class="text-center text-muted">Belum ada barang</td></tr></tbody>
          </table>
        </div>
      </div>

      <div class="text-right mt-3" id="prmFormAksi">
        <button type="button" class="btn btn-sm btn-danger" onclick="prmTutupForm()">Batal</button>
        <button type="button" class="btn btn-sm btn-chip-biru" onclick="prmSimpan()">Simpan</button>
      </div>
    </div>
  </div>
</div>
</div>

{{-- Picker Kode Barang -- pola sama dengan #formPilihBarangDetail di produksibom.blade.php
     (picker-kas, DataTables serverSide lewat produksipermintaantambahanlistbarang()). --}}
<div class="modal fade" id="formPilihBarangPrm" tabindex="-1" role="dialog" aria-labelledby="formPilihBarangPrmLabel" aria-hidden="true">
  <div class="modal-dialog modal-lg modal-dialog-centered" role="document">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title" id="formPilihBarangPrmLabel">Kode Barang</h5>
        <button type="button" class="close" data-dismiss="modal" aria-label="Close">
          <span aria-hidden="true">&times;</span>
        </button>
      </div>
      <div class="modal-body">
        <div class="container-fluid mt-4">
          <div class="row">
            <div class="col-12" style="overflow:auto;">
              <table id="tabel_pilihbarangprm" class="data-table">
                <thead><tr><th style="padding: 4px 12px;" scope="col">Kode</th><th style="padding: 4px 12px;" scope="col">Nama</th></tr></thead>
                <tbody id="tabel_data_pilihbarangprm" class="text-left"><tr><td>-</td><td>-</td></tr></tbody>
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

{{-- Picker SPK (step 1 form Tambah) -- HANYA SPK yang sudah diotorisasi, periode aktif
     (produksipermintaantambahanlistspk()). Pola sama dengan picker Kode Barang di atas. --}}
<div class="modal fade" id="formPilihSPKPrm" tabindex="-1" role="dialog" aria-labelledby="formPilihSPKPrmLabel" aria-hidden="true">
  <div class="modal-dialog modal-lg modal-dialog-centered" role="document">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title" id="formPilihSPKPrmLabel">SPK (sudah diotorisasi)</h5>
        <button type="button" class="close" data-dismiss="modal" aria-label="Close">
          <span aria-hidden="true">&times;</span>
        </button>
      </div>
      <div class="modal-body">
        <div class="container-fluid mt-4">
          <div class="row">
            <div class="col-12" style="overflow:auto;">
              <table id="tabel_pilihspkprm" class="data-table">
                <thead><tr><th style="padding: 4px 12px;" scope="col">No. Bukti</th><th style="padding: 4px 12px;" scope="col">Tanggal</th></tr></thead>
                <tbody id="tabel_data_pilihspkprm" class="text-left"><tr><td>-</td><td>-</td></tr></tbody>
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

{{-- Detail satu permintaan (baris #tabel_prm) -- header + baris request-nya sendiri, dari
     ProduksiPermintaanTambahanController::detail() (bukan lagi "barang di SPK saat ini" -- itu cuma
     referensi di form Tambah/Edit). Kolom "Masuk SPK" per baris = IsProses, cuma berarti sesuatu
     setelah diotorisasi di menu Pemakaian Tambahan. --}}
<div class="modal fade" id="formDetailPrm" tabindex="-1" role="dialog" aria-labelledby="formDetailPrmLabel" aria-hidden="true">
  <div class="modal-dialog modal-lg modal-dialog-centered" role="document">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title" id="formDetailPrmLabel">Detail Permintaan Tambahan</h5>
        <button type="button" class="close" data-dismiss="modal" aria-label="Close">
          <span aria-hidden="true">&times;</span>
        </button>
      </div>
      <div class="modal-body">
        <div class="row">
          <div class="col-md-3">
            <div class="form-group">
              <label>No. Bukti</label>
              <input type="text" class="form-control" id="input_prmdetail_nobukti" disabled>
            </div>
          </div>
          <div class="col-md-3">
            <div class="form-group">
              <label>No. SPK</label>
              <input type="text" class="form-control" id="input_prmdetail_spk" disabled>
            </div>
          </div>
          <div class="col-md-3">
            <div class="form-group">
              <label>Tanggal</label>
              <input type="text" class="form-control" id="input_prmdetail_tanggal" disabled>
            </div>
          </div>
          <div class="col-md-3">
            <div class="form-group">
              <label>User Minta</label>
              <input type="text" class="form-control" id="input_prmdetail_user" disabled>
            </div>
          </div>
        </div>
        <div class="row">
          <div class="col-md-4">
            <div class="form-group">
              <label>Status</label><br>
              <span id="input_prmdetail_status"></span>
            </div>
          </div>
          <div class="col-md-4">
            <div class="form-group">
              <label>Oto/Tolak User</label>
              <input type="text" class="form-control" id="input_prmdetail_otouser" disabled>
            </div>
          </div>
          <div class="col-md-4">
            <div class="form-group">
              <label>Tgl Oto/Tolak</label>
              <input type="text" class="form-control" id="input_prmdetail_tgloto" disabled>
            </div>
          </div>
        </div>
        <div class="form-group">
          <label>Keterangan</label>
          <textarea class="form-control" id="input_prmdetail_keterangan" rows="2" disabled></textarea>
        </div>
        <div class="form-group" id="prmDetailKetTolakWrap" style="display:none;">
          <label>Alasan Ditolak</label>
          <textarea class="form-control" id="input_prmdetail_kettolak" rows="2" disabled></textarea>
        </div>

        <div class="prm-section-title">Kode Barang yang diminta</div>
        <div class="row">
          <div class="col-12" style="overflow:auto;">
            <table class="prm-grid">
              <thead>
                <tr><th>Kode Barang</th><th>Nama Barang</th><th class="text-right">Qty</th><th>Sat</th><th>Masuk SPK</th></tr>
              </thead>
              <tbody id="tabel_data_prmdetailitem"><tr><td colspan="5" class="text-center text-muted">Memuat...</td></tr></tbody>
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
<script src="{!! URL::asset('js/picker-kas.js') !!}?v={{ @filemtime(base_path('public/js/picker-kas.js')) ?: '1' }}"></script>

<script>
document.addEventListener('DOMContentLoaded', function () {
  jQuery('#formPilihBarangPrm, #formPilihSPKPrm').addClass('picker-kas')
  jQuery('#formPilihBarangPrm .modal-footer .btn, #formPilihSPKPrm .modal-footer .btn').filter(function () {
    return jQuery.trim(jQuery(this).text()) === 'Batal'
  }).addClass('picker-kas-batal')
})
</script>

<script type="text/javascript">

let dataPRM = []

// Kolom tabel daftar (riwayat Tambah yang sudah berhasil) -- bisa digeser & disembunyikan lewat
// MasterList.kolom() (report-table.js), layout kolom disimpan per user di DBSIMPANHEADER lewat
// globalfunctions_doLoadHeader/doSimpanHeader. [field, label, tampil, tipe, total, desimal]
const PRM_KOLOM = [
  ['Nobukti', 'No. Bukti', 1, 'varchar', 0, 0],
  ['NoSPK', 'No. SPK', 1, 'varchar', 0, 0],
  ['Keterangan', 'Keterangan', 1, 'varchar', 0, 0],
  ['Status', 'Status', 1, 'varchar', 0, 0],
  ['Tanggal', 'Tanggal', 1, 'date', 0, 0],
  ['UserMinta', 'User', 1, 'varchar', 0, 0]
]

function prmBadgeStatus (status) {
  let kelas = status === 'Disetujui' ? 'prm-badge-disetujui' : (status === 'Ditolak' ? 'prm-badge-ditolak' : 'prm-badge-pending')
  return '<span class="prm-badge ' + kelas + '">' + (status ?? '') + '</span>'
}

function formatAngkaPRM (n) {
  return Number(n).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 })
}

function angkaPRM (teks) {
  let t = String(teks ?? '').replace(/,/g, '').trim()
  return t === '' ? NaN : Number(t)
}

function prmOpsi () {
  return MasterList.opsi({ pageLength: Number($('#prmLen').val()) || 10 })
}

// Daftar permintaan (landing page), periode aktif -- ProduksiPermintaanTambahanController::listAll().
function loadPRM () {
  $.ajax({
    url: "{!! url('produksipermintaantambahanlistall') !!}",
    type: "get",
    data: { tahun: $('#periode_tahun').val(), bulan: $('#periode_bulan').val() },
    success: function (res) {
      dataPRM = Array.isArray(res) ? res : []
      renderTabelPRM()
    },
    error: function () {
      alertify.error('Gagal memuat daftar permintaan')
    }
  })
}

function renderTabelPRM () {
  if ($.fn.DataTable.isDataTable('#tabel_prm')) {
    $('#tabel_prm').DataTable().destroy()
  }

  let cols = MasterList.kolomTampil('#tabel_prm')
  document.getElementById('tabel_prm_header').innerHTML = MasterList.headHtml(cols)
  let khusus = { Status: (item) => '<td>' + prmBadgeStatus(item.Status) + '</td>' }

  let rowTable = ''
  dataPRM.forEach((item) => {
    let pending = item.Status === 'Pending'
    let aksi = '<div class="action-buttons-wrap">'
    aksi += `<button title="Detail" class="btn-action-sm btn-action-warning" type="button" onclick='prmBukaDetail(${JSON.stringify(item)})'><i class="bi bi-info"></i></button>`
    if (pending) {
      aksi += `<button title="Edit" class="btn-action-sm btn-action-success" type="button" onclick="prmBukaFormEdit('${item.Nobukti}')"><i class="bi bi-pen"></i></button>`
      aksi += `<button title="Hapus" class="btn-action-sm btn-action-danger" type="button" onclick="prmHapus('${item.Nobukti}')"><i class="bi bi-trash"></i></button>`
    }
    aksi += '</div>'
    rowTable += MasterList.baris(item, cols, aksi, khusus)
  })

  document.getElementById('tabel_data_prm').innerHTML = rowTable || ('<tr><td colspan="' + (cols.length + 1) + '" class="text-center text-muted">Belum ada permintaan</td></tr>')
  let dt = $('#tabel_prm').DataTable(prmOpsi())
  MasterList.selesai('#tabel_prm')
  if ($('#prmSearch').val()) { dt.search($('#prmSearch').val()).draw() }
}

// Detail satu permintaan (tombol "i") -- header + baris request-nya sendiri
// (ProduksiPermintaanTambahanController::detail()).
function prmBukaDetail (item) {
  document.getElementById('tabel_data_prmdetailitem').innerHTML = '<tr><td colspan="5" class="text-center text-muted">Memuat...</td></tr>'
  $.ajax({
    url: "{!! url('produksipermintaantambahandetail') !!}",
    type: "get",
    dataType: "json",
    data: { nobukti: item.Nobukti },
    success: function (res) {
      let h = res.header || {}
      document.getElementById('input_prmdetail_nobukti').value = h.Nobukti ?? ''
      document.getElementById('input_prmdetail_spk').value = h.NoSPK ?? ''
      document.getElementById('input_prmdetail_tanggal').value = h.Tanggal ? String(h.Tanggal).substring(0, 10) : ''
      document.getElementById('input_prmdetail_user').value = h.UserMinta ?? ''
      document.getElementById('input_prmdetail_keterangan').value = h.Keterangan ?? ''

      let status = Number(h.IsReject) ? 'Ditolak' : (Number(h.IsApprove) ? 'Disetujui' : 'Pending')
      document.getElementById('input_prmdetail_status').innerHTML = prmBadgeStatus(status)
      document.getElementById('input_prmdetail_otouser').value = h.OtoUser ?? ''
      document.getElementById('input_prmdetail_tgloto').value = h.TglOto ? String(h.TglOto).substring(0, 10) : ''
      if (Number(h.IsReject) && h.KetTolak) {
        $('#prmDetailKetTolakWrap').show()
        document.getElementById('input_prmdetail_kettolak').value = h.KetTolak ?? ''
      } else {
        $('#prmDetailKetTolakWrap').hide()
      }

      let rows = Array.isArray(res.items) ? res.items : []
      if (!rows.length) {
        document.getElementById('tabel_data_prmdetailitem').innerHTML = '<tr><td colspan="5" class="text-center text-muted">Tidak ada baris</td></tr>'
        return
      }
      let rowTable = ''
      rows.forEach((it) => {
        rowTable += `
          <tr>
            <td>${it.KodeBrg ?? ''}</td>
            <td>${it.NAMABRG ?? ''}</td>
            <td class="text-right">${formatAngkaPRM(Number(it.Qnt ?? 0))}</td>
            <td>${it.Sat ?? ''}</td>
            <td>${Number(it.IsProses) ? '<i class="bi bi-check-circle-fill" style="color:#2f8a5b;"></i>' : '-'}</td>
          </tr>`
      })
      document.getElementById('tabel_data_prmdetailitem').innerHTML = rowTable
    },
    error: function () {
      document.getElementById('tabel_data_prmdetailitem').innerHTML = '<tr><td colspan="5" class="text-center text-muted">Gagal memuat detail</td></tr>'
    }
  })

  $('#formDetailPrm').modal('show')
}

// Hapus permintaan (hanya yang masih Pending, ditolak server-side kalau sudah diproses).
function prmHapus (nobukti) {
  alertify.confirm('Hapus Permintaan', 'Hapus permintaan ' + nobukti + '?', function () {
    $.ajax({
      url: "{!! url('produksipermintaantambahanhapus') !!}",
      type: "post",
      dataType: "json",
      data: { _token: $('#_token').val(), nobukti: nobukti },
      success: function () {
        alertify.success('Permintaan berhasil dihapus')
        loadPRM()
      },
      error: function (xhr) {
        alertify.error(xhr.responseJSON?.message || 'Gagal menghapus')
      }
    })
  }, function () {})
}

$(document).on('keyup', '#prmSearch', function () {
  if ($.fn.DataTable.isDataTable('#tabel_prm')) { $('#tabel_prm').DataTable().search(this.value).draw() }
})
$(document).on('change', '#prmLen', function () {
  if ($.fn.DataTable.isDataTable('#tabel_prm')) { $('#tabel_prm').DataTable().page.len(Number(this.value)).draw() }
})

// ===================== Form Tambah =====================
// Alur: user cari & pilih SPK sendiri (sudah diotorisasi) -> isi Keterangan -> tambah baris Kode
// Barang -> Simpan (langsung masuk DBSPKDET milik SPK itu, BP tidak terlibat).

let prmItems = []
let prmSPKAktif = null
let prmModeAktif = 'tambah'
let prmNobuktiEditAktif = null

function prmTutupForm () {
  $('#page2').hide()
  $('#page1').show()
  if (window.mktAturTinggiTabel) { window.mktAturTinggiTabel() }
}

// Dibuka dari tombol "+ Tambah" di toolbar (#page1) -- form mulai kosong, picker SPK TIDAK
// otomatis terbuka, user yang mengklik tombol kaca pembesar sendiri.
function prmBukaFormTambah () {
  prmModeAktif = 'tambah'
  prmNobuktiEditAktif = null
  prmSPKAktif = null
  prmItems = []
  document.getElementById('input_prm_spk').value = ''
  document.getElementById('input_prm_spk_tanggal').value = ''
  document.getElementById('input_prm_keterangan').value = ''
  document.getElementById('tabel_data_prmitemada').innerHTML = '<tr><td colspan="4" class="text-center text-muted">Pilih SPK terlebih dahulu</td></tr>'
  prmKosongkanPilihBarang()
  prmRenderGrid()

  $('#page1').hide()
  $('#page2').show()
}

// Dibuka dari tombol Edit (hanya untuk permintaan yang masih Pending) -- muat detail() lalu isi
// form persis seperti Tambah, cuma SPK/Keterangan/baris sudah terisi dari data lama.
function prmBukaFormEdit (nobukti) {
  prmModeAktif = 'edit'
  prmNobuktiEditAktif = nobukti
  prmSPKAktif = null
  prmItems = []
  document.getElementById('input_prm_spk').value = ''
  document.getElementById('input_prm_spk_tanggal').value = ''
  document.getElementById('input_prm_keterangan').value = ''
  document.getElementById('tabel_data_prmitemada').innerHTML = '<tr><td colspan="4" class="text-center text-muted">Pilih SPK terlebih dahulu</td></tr>'
  prmKosongkanPilihBarang()
  prmRenderGrid()

  $('#page1').hide()
  $('#page2').show()

  $.ajax({
    url: "{!! url('produksipermintaantambahandetail') !!}",
    type: "get",
    dataType: "json",
    data: { nobukti: nobukti },
    success: function (res) {
      let h = res.header || {}
      prmPilihSPK(h.NoSPK, h.Tanggal)
      document.getElementById('input_prm_keterangan').value = h.Keterangan ?? ''
      let rows = Array.isArray(res.items) ? res.items : []
      prmItems = rows.map((it) => ({ kodebrg: it.KodeBrg, namabrg: it.NAMABRG, qty: Number(it.Qnt ?? 0), sat: it.Sat }))
      prmRenderGrid()
    },
    error: function () {
      alertify.error('Gagal memuat data permintaan')
      prmTutupForm()
    }
  })
}

// SPK dipilih lewat picker -> langsung tampilkan sisa form (Keterangan + barang yang sudah ada +
// tambah baris), BP tidak terlibat sama sekali.
function prmPilihSPK (nobukti, tanggal) {
  prmSPKAktif = { Nobukti: nobukti, Tanggal: tanggal }
  document.getElementById('input_prm_spk').value = nobukti
  document.getElementById('input_prm_spk_tanggal').value = tanggal ? String(tanggal).substring(0, 10) : ''
  prmMuatItemAda(nobukti)
}

// Kode Barang yang SUDAH ada di SPK ini -- read-only, cuma informasi supaya user lihat dulu sebelum
// menambah baris baru (ProduksiPermintaanTambahanController::loadItemSPK()).
function prmMuatItemAda (nospk) {
  document.getElementById('tabel_data_prmitemada').innerHTML = '<tr><td colspan="4" class="text-center text-muted">Memuat...</td></tr>'
  $.ajax({
    url: "{!! url('produksipermintaantambahanloaditemspk') !!}",
    type: "get",
    dataType: "json",
    data: { nobukti: nospk },
    success: function (res) {
      let rows = Array.isArray(res) ? res : []
      if (!rows.length) {
        document.getElementById('tabel_data_prmitemada').innerHTML = '<tr><td colspan="4" class="text-center text-muted">Belum ada barang di SPK ini</td></tr>'
        return
      }
      let rowTable = ''
      rows.forEach((item) => {
        rowTable += `
          <tr>
            <td>${item.KODEBRG ?? ''}</td>
            <td>${item.NAMABRG ?? ''}</td>
            <td class="text-right">${formatAngkaPRM(Number(item.QNT ?? 0))}</td>
            <td>${item.Sat ?? ''}</td>
          </tr>`
      })
      document.getElementById('tabel_data_prmitemada').innerHTML = rowTable
    },
    error: function () {
      document.getElementById('tabel_data_prmitemada').innerHTML = '<tr><td colspan="4" class="text-center text-muted">Gagal memuat barang SPK ini</td></tr>'
    }
  })
}

let tabelPilihSPKPrmDT = null

// Picker SPK -- hanya SPK yang sudah diotorisasi, periode aktif (produksipermintaantambahanlistspk()).
// Dibuka MANUAL lewat tombol kaca pembesar di sebelah input No. SPK, bukan otomatis.
function prmBukaPickerSPK () {
  if (!tabelPilihSPKPrmDT) {
    document.getElementById('tabel_data_pilihspkprm').innerHTML = ''
    tabelPilihSPKPrmDT = $('#tabel_pilihspkprm').DataTable({
      serverSide: true,
      processing: true,
      searching: true,
      ordering: false,
      searchDelay: 400,
      ajax: {
        url: "{!! url('produksipermintaantambahanlistspk') !!}",
        type: 'GET',
        data: function (d) {
          d.tahun = $('#periode_tahun').val()
          d.bulan = $('#periode_bulan').val()
        }
      },
      columns: [
        { data: 'NOBUKTI' },
        { data: 'TANGGAL', render: function (d) { return d ? String(d).substring(0, 10) : '' } },
      ],
      lengthMenu: [[10, 25, 50, 100], [10, 25, 50, 100]],
      pageLength: 10,
      language: {
        lengthMenu: 'Tampilkan _MENU_',
        emptyTable: 'Tidak ada SPK yang diotorisasi di periode ini',
        zeroRecords: 'Tidak ada data yang cocok dengan pencarian',
        processing: 'Memuat...'
      },
      createdRow: function (row, data) {
        $(row).addClass('pick-row').on('click', function () {
          prmPilihSPK(data.NOBUKTI, data.TANGGAL)
          $('#formPilihSPKPrm').modal('hide')
        })
      }
    })
  }

  tabelPilihSPKPrmDT.search('').draw()
  $('#formPilihSPKPrm').modal('show')
}

function prmKosongkanPilihBarang () {
  document.getElementById('input_prm_pilih_kodebrg').value = ''
  document.getElementById('input_prm_pilih_namabrg').value = ''
  document.getElementById('input_prm_pilih_qty').value = ''
  prmPilihSat = ''
}

let prmPilihSat = ''
let tabelPilihBarangPrmDT = null

function prmBukaPickerBarang () {
  if (!tabelPilihBarangPrmDT) {
    document.getElementById('tabel_data_pilihbarangprm').innerHTML = ''
    tabelPilihBarangPrmDT = $('#tabel_pilihbarangprm').DataTable({
      serverSide: true,
      processing: true,
      searching: true,
      ordering: false,
      searchDelay: 400,
      ajax: {
        url: "{!! url('produksipermintaantambahanlistbarang') !!}",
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
          document.getElementById('input_prm_pilih_kodebrg').value = data.KODEBRG
          document.getElementById('input_prm_pilih_namabrg').value = data.NAMABRG
          prmPilihSat = data.SAT1 || ''
          $('#formPilihBarangPrm').modal('hide')
        })
      }
    })
  }

  tabelPilihBarangPrmDT.search('').draw()
  $('#formPilihBarangPrm').modal('show')
}

// Masukkan baris yang sedang dipilih (kodebrg/namabrg/qty) ke grid lokal -- belum dikirim ke server,
// baru terkirim semua sekaligus saat Simpan (prmSimpan()), langsung masuk BP (bukan antrian).
function prmTambahBaris () {
  let kodebrg = $('#input_prm_pilih_kodebrg').val()
  let namabrg = $('#input_prm_pilih_namabrg').val()
  let qty = angkaPRM($('#input_prm_pilih_qty').val())

  if (!kodebrg) {
    alertify.warning('Pilih Kode Barang terlebih dahulu')
    return
  }
  if (isNaN(qty) || qty <= 0) {
    alertify.warning('Qty harus berupa angka lebih dari 0')
    return
  }
  if (prmItems.some((it) => it.kodebrg === kodebrg)) {
    alertify.warning('Kode Barang ini sudah ada di daftar baris baru')
    return
  }

  prmItems.push({ kodebrg, namabrg, qty, sat: prmPilihSat })
  prmKosongkanPilihBarang()
  prmRenderGrid()
}

// Qty: saat mengetik hanya angka dan titik (maks. 2 desimal) yang diterima; saat keluar kolom
// nilainya dirapikan ke format 2 desimal (ribuan koma) lewat formatAngkaPRM().
$(document).on('input', '#input_prm_pilih_qty', function () {
  let v = this.value.replace(/[^0-9.]/g, '')
  let titik = v.indexOf('.')
  if (titik !== -1) {
    v = v.slice(0, titik + 1) + v.slice(titik + 1).replace(/\./g, '').slice(0, 2)
  }
  this.value = v
})

$(document).on('blur', '#input_prm_pilih_qty', function () {
  let n = angkaPRM(this.value)
  if (isNaN(n)) { return }
  this.value = formatAngkaPRM(n)
})

function prmHapusBaris (kodebrg) {
  prmItems = prmItems.filter((it) => it.kodebrg !== kodebrg)
  prmRenderGrid()
}

function prmRenderGrid () {
  if (!prmItems.length) {
    document.getElementById('tabel_data_prmform').innerHTML = '<tr><td colspan="5" class="text-center text-muted">Belum ada barang</td></tr>'
    return
  }

  let rowTable = ''
  prmItems.forEach((it) => {
    rowTable += `
      <tr>
        <td>${it.kodebrg}</td>
        <td>${it.namabrg ?? ''}</td>
        <td class="text-right">${formatAngkaPRM(it.qty)}</td>
        <td>${it.sat ?? ''}</td>
        <td><button type="button" class="btn-action-sm btn-action-danger" onclick="prmHapusBaris('${it.kodebrg}')"><i class="bi bi-trash"></i></button></td>
      </tr>`
  })
  document.getElementById('tabel_data_prmform').innerHTML = rowTable
}

function prmSimpan () {
  if (!prmSPKAktif) {
    alertify.warning('Pilih SPK terlebih dahulu')
    return
  }
  let keterangan = $('#input_prm_keterangan').val().trim()
  if (!keterangan) {
    alertify.warning('Keterangan wajib diisi')
    return
  }
  if (!prmItems.length) {
    alertify.warning('Tambah setidaknya satu Kode Barang')
    return
  }

  let url = prmModeAktif === 'edit' ? "{!! url('produksipermintaantambahanupdate') !!}" : "{!! url('produksipermintaantambahansimpan') !!}"
  let data = {
    _token: $('#_token').val(),
    nospk: prmSPKAktif.Nobukti,
    keterangan: keterangan,
    items: prmItems.map((it) => ({ kodebrg: it.kodebrg, qnt: it.qty })),
  }
  if (prmModeAktif === 'edit') { data.nobukti = prmNobuktiEditAktif }

  $.ajax({
    url: url,
    type: "post",
    dataType: "json",
    data: data,
    success: function (res) {
      alertify.success(prmModeAktif === 'edit' ? 'Permintaan berhasil diubah' : 'Permintaan berhasil disimpan')
      prmTutupForm()
      loadPRM()
    },
    error: function (xhr) {
      alertify.error(xhr.responseJSON?.message || 'Gagal menyimpan')
    }
  })
}

window.onload = function () {
  MasterList.kolom({ href: 'produksipermintaantambahan', table: '#tabel_prm', kolom: PRM_KOLOM, onChange: renderTabelPRM })
  loadPRM()
}

</script>
@endsection

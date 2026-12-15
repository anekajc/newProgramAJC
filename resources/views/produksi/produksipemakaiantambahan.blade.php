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

{{-- Detail satu permintaan -- header + baris, dipakai dari kedua tab
     (ProduksiPemakaianTambahanController::detail(), struktur sama dengan
     ProduksiPermintaanTambahanController::detail()). Kolom "Masuk SPK" per baris = IsProses. --}}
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
                <tr><th>Kode Barang</th><th>Nama Barang</th><th class="text-right">Qty</th><th>Sat</th><th>Masuk SPK</th></tr>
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
  ['Tanggal', 'Tanggal', 1, 'date', 0, 0],
  ['UserMinta', 'User Minta', 1, 'varchar', 0, 0]
]

// Kolom tabel Pemakaian Tambahan (riwayat disetujui) -- mode 2.
const APP_KOLOM = [
  ['Nobukti', 'No. Bukti', 1, 'varchar', 0, 0],
  ['NoSPK', 'No. SPK', 1, 'varchar', 0, 0],
  ['Keterangan', 'Keterangan', 1, 'varchar', 0, 0],
  ['Tanggal', 'Tanggal', 1, 'date', 0, 0],
  ['UserMinta', 'User Minta', 1, 'varchar', 0, 0],
  ['OtoUser', 'Oto User', 1, 'varchar', 0, 0],
  ['TglOto', 'Tgl Oto', 1, 'date', 0, 0]
]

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

  let rowTable = ''
  dataOut.forEach((item) => {
    let aksi = '<div class="action-buttons-wrap">'
    aksi += `<button title="Detail" class="btn-action-sm btn-action-warning" type="button" onclick='ptBukaDetail(${JSON.stringify(item)})'><i class="bi bi-info"></i></button>`
    aksi += `<button title="Otorisasi" class="btn-action-sm btn-action-primary" type="button" onclick="ptOtorisasi('${item.Nobukti}')"><i class="bi bi-check-lg"></i></button>`
    aksi += '</div>'
    rowTable += MasterList.baris(item, cols, aksi)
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

  let rowTable = ''
  dataApp.forEach((item) => {
    let aksi = `<button title="Detail" class="btn-action-sm btn-action-warning" type="button" onclick='ptBukaDetail(${JSON.stringify(item)})'><i class="bi bi-info"></i></button>`
    rowTable += MasterList.baris(item, cols, aksi)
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
            <td>${Number(it.IsProses) ? '<i class="bi bi-check-circle-fill" style="color:#2f8a5b;"></i>' : '-'}</td>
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

// Otorisasi -- tiap baris permintaan dicoba masuk ke DBSPKDET (sp_SPK Choice 'I'); kalau ada
// setidaknya satu baris berhasil, permintaan pindah dari Outstanding PTB ke Pemakaian Tambahan.
function ptOtorisasi (nobukti) {
  alertify.confirm('Otorisasi Permintaan', 'Otorisasi permintaan ' + nobukti + ' -- semua Kode Barang yang diminta akan dimasukkan ke SPK target?', function () {
    $.ajax({
      url: "{!! url('produksipemakaiantambahanotorisasi') !!}",
      type: "post",
      dataType: "json",
      data: { _token: $('#_token').val(), nobukti: nobukti },
      success: function (res) {
        let gagal = (res.hasil || []).filter((h) => !h.sukses)
        if (res.berhasil > 0) {
          alertify.success(res.berhasil + ' Kode Barang berhasil masuk ke SPK' + (gagal.length ? (' (' + gagal.length + ' gagal)') : ''))
        } else {
          alertify.error('Semua baris gagal masuk ke SPK, permintaan tetap Pending')
        }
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

@extends('newmasterTest')
@section('buttons')

@section('page-title', 'Informasi Barang')
@section('title', 'SML - Informasi Barang')

@endsection

{{-- Gudang > Informasi Barang (Gudang/InformasiBarangController, DBMENUWEB 0607).
     Versi transaksi (read-only) dari report/reportstockinformasibarang.blade.php -- data sama:
     stock 1 gudang pilihan atau Semua (di modal tombol Filter, default GSML3; Semua = 1 baris per
     barang per gudang, kolom Gudang), out PO, out SO, stock marketing. Hanya barang Stock > 0.
     Total ditampilkan sebagai KPI card di atas tabel (bukan baris total), 2026-12-23.
     Toolbar mengikuti po-toolbar (gudang/koreksistock.blade.php), kolom bisa digeser/disembunyikan
     lewat ReportTable (public/js/report-table.js), klik judul kolom = sort, Export XLSX/Cetak lewat
     ReportExport (public/js/report-export.js). Dibuat 2026-12-22. --}}

@section('css')
<link rel="stylesheet" href="{!! URL::asset('css/po-table-header.css') !!}?v={{ @filemtime(base_path('public/css/po-table-header.css')) ?: '1' }}">
<style>
#page1 .card {
  display: block !important;
  align-items: stretch !important;
  padding: 0 !important;
  text-align: left !important;
  cursor: default !important;
}
#page1 .card:hover {
  transform: none !important;
  box-shadow: none !important;
}
/* KPI card di atas tabel -- pola .po-kpi-* dari marketing/so.blade.php, 5 kartu sebaris. */
.po-kpi-strip {
  display: grid;
  grid-template-columns: repeat(5, 1fr);
  gap: 16px;
  margin-bottom: 16px;
}
@media (max-width: 1200px) {
  .po-kpi-strip { grid-template-columns: repeat(3, 1fr); }
}
@media (max-width: 900px) {
  .po-kpi-strip { grid-template-columns: 1fr; }
}
.po-kpi-card {
  background: #fff;
  border: 1px solid #e2e8f0;
  border-radius: 14px;
  padding: 18px 22px;
  box-shadow: 0 1px 4px rgba(0,0,0,.06);
  display: flex;
  align-items: flex-start;
  gap: 14px;
}
.po-kpi-ic {
  width: 48px;
  height: 48px;
  border-radius: 12px;
  display: flex;
  align-items: center;
  justify-content: center;
  font-size: 20px;
  flex-shrink: 0;
}
.po-kpi-label { font-size: 13px; color: #64748b; margin-bottom: 4px; }
.po-kpi-val { font-size: 22px; font-weight: 700; color: #1e293b; }
#tabel thead th.rt-th .th-label {
  cursor: pointer;
}
#tabel thead th .ib-sort-ind {
  margin-left: 4px;
  font-size: 11px;
  color: #2F6FED;
}
#tabel tbody tr.ib-kurang td {
  color: #dc2626;
}
.ib-export-wrap {
  position: relative;
  display: inline-block;
}
.ib-export-drop {
  display: none;
  position: absolute;
  right: 0;
  top: calc(100% + 4px);
  z-index: 50;
  min-width: 170px;
  background: #fff;
  border: 1px solid #E3E8F2;
  border-radius: 8px;
  box-shadow: 0 6px 18px rgba(15, 23, 42, .12);
  padding: 4px 0;
}
.ib-export-drop.open {
  display: block;
}
.ib-export-opt {
  padding: 8px 14px;
  font-size: 13px;
  cursor: pointer;
  white-space: nowrap;
}
.ib-export-opt:hover {
  background: #F1F5FF;
}
</style>
@endsection

@section('content')
<div id="page1" class="container-fluid mainpage po-list-page">
  <div id="contentContainer" class="container-fluid">
    {{-- KPI: total dari baris yang tampil (ikut kotak Cari), diisi ibRenderKpi(). --}}
    <div class="po-kpi-strip" id="ibKpiStrip"></div>

    <div class="card">
      <div class="card-body" style="padding:0;">
        <div class="container-fluid col-sm-12" style="padding:0; margin:0; width:100%;">
          <div class="po-toolbar">
            <input type="search" id="ibSearch" class="po-search-inp" placeholder="Cari data">
            <div class="po-len-wrap">
              <label for="ibLen">Tampilkan</label>
              <select id="ibLen" class="po-len-inp">
                <option value="10">10</option>
                <option value="25" selected>25</option>
                <option value="50">50</option>
                <option value="100">100</option>
                <option value="-1">Semua</option>
              </select>
            </div>
            <button class="po-btn-filter" type="button" onclick="ibBukaFilter()">
              <i class="bi bi-funnel"></i> Filter
            </button>
            <div class="po-toolbar-act">
              @if ($akses->ISEXPORT || $akses->ISCETAK)
              <div class="ib-export-wrap" id="ibExportWrap">
                <button class="btn btn-chip-biru" type="button" onclick="ibToggleExport()"><i class="bi bi-arrow-down"></i> Export <i class="bi bi-caret-down-fill"></i></button>
                <div class="ib-export-drop" id="ibExportDrop">
                  @if ($akses->ISEXPORT)
                  <div class="ib-export-opt" onclick="ibExport('Excel')"><i class="bi bi-journals text-success"></i> Ekspor ke XLSX</div>
                  @endif
                  @if ($akses->ISCETAK)
                  <div class="ib-export-opt" onclick="ibExport('Print')"><i class="bi bi-printer-fill text-warning"></i> Cetak</div>
                  @endif
                </div>
              </div>
              @endif
            </div>
          </div>

          {{-- Modal Filter -- pola .rt-filter sama seperti gudang/koreksistock.blade.php.
               #ibGudang = gudang yang sedang dipakai; pilihan di modal baru berlaku saat Terapkan. --}}
          <input type="hidden" id="ibGudang" value="GSML3">
          <div class="modal fade rt-filter" id="modalFilterIB">
            <div class="modal-dialog modal-md">
              <div class="modal-content">
                <div class="modal-header">
                  <h5 class="modal-title"><i class="bi bi-funnel"></i>Filter Data</h5>
                  <button type="button" class="close" data-dismiss="modal" aria-label="Close" onclick="$('#modalFilterIB').modal('hide')"><span aria-hidden="true">&times;</span></button>
                </div>
                <div class="modal-body">
                  <div class="rt-section">
                    <div class="rt-group-label">Gudang</div>
                    <div>
                      <label class="rt-field-label" for="ibFilterGudang">Gudang</label>
                      <select class="rt-native" id="ibFilterGudang">
                        <option value="SEMUA">Semua</option>
                        @foreach ($listGudang as $g)
                          <option value="{{ trim($g->KODEGDG) }}" {{ trim($g->KODEGDG) === 'GSML3' ? 'selected' : '' }}>{{ trim($g->KODEGDG) }} - {{ trim($g->NAMA) }}</option>
                        @endforeach
                      </select>
                    </div>
                  </div>
                </div>
                <div class="modal-footer">
                  <button type="button" class="rt-reset-link" onclick="$('#ibFilterGudang').val('GSML3')">Reset semua</button>
                  <div class="rt-footer-buttons">
                    <button type="button" class="rt-btn rt-btn-ghost" data-dismiss="modal" onclick="$('#modalFilterIB').modal('hide')">Batal</button>
                    <button type="button" class="rt-btn rt-btn-primary" onclick="ibTerapkanFilter()">Terapkan</button>
                  </div>
                </div>
              </div>
            </div>
          </div>

          <div id="rtBarTabel"></div>
          <table id="tabel" class="data-table">
            <thead style="white-space:nowrap;"></thead>
            <tbody id="tabel_data" class="text-left"></tbody>
          </table>
          <div class="po-rt-hint">
            <i class="bi bi-info-circle"></i>
            Klik judul kolom untuk mengurutkan data. Seret judul kolom untuk mengubah urutannya. Klik <i class="bi bi-gear"></i>
            pada judul kolom untuk menyembunyikan kolom atau mengatur jumlah desimal.
            Baris merah = Stock Marketing di bawah Qty Minim.
          </div>
        </div>
      </div>
    </div>
  </div>
</div>
@endsection

@section('js')
{{-- Lapisan "Memuat data..." standar (public/js/tabel-memuat.js), sama seperti menu lain:
     otomatis tampil selama $.ajax async loadAll() berjalan di #page1. --}}
@include('partials.tabel-memuat')
<script src="{!! URL::asset('js/report-table.js') !!}?v={{ @filemtime(base_path('public/js/report-table.js')) ?: '1' }}"></script>
<script src="{{ asset('js/exceljs.min.js') }}?v={{ @filemtime(public_path('js/exceljs.min.js')) ?: '1' }}"></script>
<script src="{{ asset('js/report-export.js') }}?v={{ @filemtime(public_path('js/report-export.js')) ?: '1' }}"></script>
<script>
// [field, label, tampil, tipe, total, desimal] -- format gcart_header milik ReportTable.
function setDefaultHeader () {
  window.gcart_header = [
    ['KODEBRG',    'Kode Barang',     1, 'varchar', 0, 0],
    ['PartNumber', 'PartNumber',      1, 'varchar', 0, 0],
    ['KODEGDG',    'Gudang',          1, 'varchar', 0, 0],
    ['NamaBrgx',   'Nama Barang',     1, 'varchar', 0, 0],
    ['NAMAMERK',   'Merk',            1, 'varchar', 0, 0],
    ['sat1',       'Satuan',          1, 'varchar', 0, 0],
    ['SALDOQNT',   'Stock',           1, 'float',   1, 2],
    ['Qnt1outPO',  'Out PO',          1, 'float',   1, 2],
    ['Qnt1OutSO',  'Out SO',          1, 'float',   1, 2],
    ['qntmin',     'Qty Minim',       1, 'float',   0, 2],
    ['Qnt1Fiktif', 'Stock Marketing', 1, 'float',   1, 2],
    ['lokasi',     'Lokasi',          1, 'varchar', 0, 0]
  ];
}

// Dipanggil tombol "Reset kolom" milik ReportTable: kembali ke susunan default.
// (Halaman ini tidak menyimpan susunan kolom ke DBSIMPANHEADER.)
window.g_modeReport = 0;
window.doSetHeader = function () {
  setDefaultHeader();
  ibRender();
};

let ibRows = [];                    // hasil query gudang terpilih
let ibTampil = [];                  // hasil cari + sort (dipakai juga export)
let ibSort = { field: '', arah: 1 }; // field kosong = urutan asli query (KODEBRG, NamaBrg)
let ibPanjang = 25;

function ibNum (v) {
  let n = Number(v);
  return isNaN(n) ? 0 : n;
}

function ibEsc (v) {
  return String(v === undefined || v === null ? '' : v)
    .replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
}

function ibFmt (n, dp) {
  return ibNum(n).toLocaleString('id-ID', { minimumFractionDigits: dp, maximumFractionDigits: dp });
}

function ibKolomTampil () {
  return window.gcart_header.filter(function (c) { return c[2] === 1; });
}

function ibBandingkan (a, b, col) {
  if (col[3] === 'float' || col[3] === 'int') {
    return ibNum(a[col[0]]) - ibNum(b[col[0]]);
  }
  return String(a[col[0]] == null ? '' : a[col[0]]).localeCompare(
    String(b[col[0]] == null ? '' : b[col[0]]), 'id', { numeric: true, sensitivity: 'base' });
}

function ibRender () {
  let cols = ibKolomTampil();
  let term = ($('#ibSearch').val() || '').trim().toLowerCase();

  let rows = !term
    ? ibRows.slice()
    : ibRows.filter(function (r) {
        return cols.map(function (c) { return String(r[c[0]] == null ? '' : r[c[0]]); }).join(' ').toLowerCase().indexOf(term) !== -1;
      });

  let colSort = ibSort.field ? window.gcart_header.find(function (c) { return c[0] === ibSort.field; }) : null;
  if (colSort) {
    rows.sort(function (a, b) { return ibBandingkan(a, b, colSort) * ibSort.arah; });
  }
  ibTampil = rows;

  if ($.fn.DataTable.isDataTable('#tabel')) { $('#tabel').DataTable().destroy(); }

  // Header (drag / gigi / sembunyikan kolom) dari ReportTable + tanda arah sort.
  let thead = document.querySelector('#tabel thead');
  thead.innerHTML = ReportTable.headHtml(cols);
  if (ibSort.field) {
    let g = window.gcart_header.findIndex(function (c) { return c[0] === ibSort.field; });
    $('#tabel thead th[data-gidx="' + g + '"] .th-label')
      .append('<span class="ib-sort-ind">' + (ibSort.arah === 1 ? '&#9650;' : '&#9660;') + '</span>');
  }

  let html = '';
  rows.forEach(function (r) {
    html += '<tr' + (r.KetW === 'Y' ? ' class="ib-kurang"' : '') + '>';
    cols.forEach(function (c) {
      if (c[3] === 'float' || c[3] === 'int') {
        html += '<td class="text-right">' + ibFmt(r[c[0]], Number(c[5]) || 0) + '</td>';
      } else {
        html += '<td>' + ibEsc(r[c[0]]) + '</td>';
      }
    });
    html += '</tr>';
  });
  document.getElementById('tabel_data').innerHTML = html;

  ibRenderKpi(rows);

  $('#tabel').DataTable({
    dom: "<'po-table-wrap't><'row'<'col-sm-12 col-md-5'i><'col-sm-12 col-md-7'p>>",
    lengthChange: false,
    searching: false,
    ordering: false,
    paging: true,
    pageLength: ibPanjang,
    drawCallback: function () { setTimeout(ibAturTinggiTabel, 0); },
    language: {
      emptyTable: 'Tidak ada data',
      info: 'Menampilkan _START_ - _END_ dari _TOTAL_ barang',
      infoEmpty: 'Tidak ada data',
      paginate: { previous: '&lsaquo;', next: '&rsaquo;' }
    }
  });
}

// Halaman tidak boleh discroll -- yang discroll hanya isi tabel. Kotak scroll tabel
// (.po-table-wrap) dibuat setinggi sisa ruang #content, diukur dari DOM (bukan angka mati)
// karena tinggi KPI/toolbar/bar kolom bisa berubah. Pola sama dengan soAturTinggiTabel()
// (marketing/so.blade.php) dan aturTinggi() di public/js/master-list.js.
function ibAturTinggiTabel () {
  let area = document.getElementById('content');
  let page = document.getElementById('page1');
  let wrap = document.querySelector('#page1 .po-table-wrap');
  if (!area || !page || !wrap || page.offsetParent === null) { return; }

  wrap.style.maxHeight = 'none';

  let padBawah = parseFloat(getComputedStyle(area).paddingBottom) || 0;
  let batasBawah = area.getBoundingClientRect().bottom - padBawah;
  let kotak = wrap.getBoundingClientRect();
  let bawah = page.getBoundingClientRect().bottom - kotak.bottom;

  let sisa = batasBawah - kotak.top - bawah - 4;
  wrap.style.maxHeight = Math.max(200, Math.floor(sisa)) + 'px';
}

let ibTimerResize = null;
window.addEventListener('resize', function () {
  if (ibTimerResize) { clearTimeout(ibTimerResize); }
  ibTimerResize = setTimeout(ibAturTinggiTabel, 150);
});

// KPI card di atas tabel (pengganti baris total): dihitung dari baris yang tampil (ikut Cari).
// rows = null -> sedang memuat (nilai ditampilkan '...').
function ibRenderKpi (rows) {
  let jumlah = function (field) {
    return rows ? ibFmt(rows.reduce(function (s, r) { return s + ibNum(r[field]); }, 0), 2) : '...';
  };
  let cards = [
    ['Total Item',            rows ? ibFmt(rows.length, 0) : '...', '#dc2626', '#fee2e2', 'bi bi-box-seam'],
    ['Total Stock',           jumlah('SALDOQNT'),                   '#4f46e5', '#ede9fe', 'bi bi-boxes'],
    // KPI = jumlah kolom dari baris yang tampil; baris yang tampil = Stock > 0 di
    // gudang terpilih (Semua: Out SO hanya di 1 baris per barang, jadi tidak dobel).
    ['Total Out PO',          jumlah('Qnt1outPO'),                  '#0891b2', '#cffafe', 'bi bi-truck'],
    ['Total Out SO',          jumlah('Qnt1OutSO'),                  '#d97706', '#fef3c7', 'bi bi-cart-check'],
    ['Total Stock Marketing', jumlah('Qnt1Fiktif'),                 '#16a34a', '#dcfce7', 'bi bi-graph-up']
  ];
  document.getElementById('ibKpiStrip').innerHTML = cards.map(function (c) {
    return '<div class="po-kpi-card">' +
             '<div class="po-kpi-ic" style="background:' + c[3] + ';color:' + c[2] + '"><i class="' + c[4] + '"></i></div>' +
             '<div><div class="po-kpi-label">' + c[0] + '</div><div class="po-kpi-val">' + c[1] + '</div></div>' +
           '</div>';
  }).join('');
}

// Tombol Filter: modal menampilkan gudang yang sedang dipakai.
function ibBukaFilter () {
  $('#ibFilterGudang').val($('#ibGudang').val());
  $('#modalFilterIB').modal('show');
}

// Terapkan: simpan gudang pilihan lalu muat ulang data (stock gudang itu).
function ibTerapkanFilter () {
  $('#ibGudang').val($('#ibFilterGudang').val() || 'GSML3');
  // Muat setelah modal tertutup penuh: tabel-memuat.js tidak menampilkan lapisan
  // "Memuat data..." selama masih ada .modal.show.
  $('#modalFilterIB').one('hidden.bs.modal', function () { loadAll(); }).modal('hide');
}

// Nomor permintaan terakhir: jawaban dari permintaan lama (mis. user sudah ganti gudang
// sebelum data gudang sebelumnya selesai dimuat) diabaikan supaya data tidak tertukar.
let ibNoMuat = 0;

// _coba: 1 = percobaan pertama. Gagal (500/timeout/koneksi putus) -> otomatis dicoba sekali
// lagi; baru kalau tetap gagal pesan error (berisi penyebab dari server) ditampilkan.
function loadAll (_coba) {
  let coba = _coba || 1;
  if (coba === 1) { ibNoMuat++; }
  let noIni = ibNoMuat;
  let gudang = $('#ibGudang').val();
  ibRenderKpi(null);

  $.ajax({
    url: "{!! url('informasibarangloadall') !!}",
    type: 'get',
    timeout: 300000,
    data: { gudang: gudang },
    success: function (res) {
      if (noIni !== ibNoMuat) { return; }
      ibRows = Array.isArray(res) ? res : [];
      ibRender();
    },
    error: function (xhr, status) {
      if (noIni !== ibNoMuat) { return; }
      if (coba < 2) {
        setTimeout(function () { if (noIni === ibNoMuat) { loadAll(2); } }, 1500);
        return;
      }
      ibRows = [];
      ibRender();
      let pesan = (xhr.responseJSON && xhr.responseJSON.message)
        || (status === 'timeout' ? 'Gagal memuat data Informasi Barang: waktu habis'
          : 'Gagal memuat data Informasi Barang (HTTP ' + (xhr.status || '-') + ')');
      alertify.error(pesan + '. Klik Filter > Terapkan untuk mencoba lagi.');
    }
  });
}

function ibToggleExport () {
  document.getElementById('ibExportDrop').classList.toggle('open');
}
document.addEventListener('click', function (e) {
  let wrap = document.getElementById('ibExportWrap');
  if (wrap && !wrap.contains(e.target)) { document.getElementById('ibExportDrop').classList.remove('open'); }
});

// Export/Cetak: baris yang sedang tampil (hasil cari, urut sesuai sort), kolom yang tampil.
function ibExport (fmt) {
  document.getElementById('ibExportDrop').classList.remove('open');
  if (!ibTampil.length) {
    alertify.warning('Tidak ada data untuk diexport');
    return;
  }
  let cols = ibKolomTampil();
  let header = cols.map(function (c) { return c[1]; });
  let body = ibTampil.map(function (r) {
    return cols.map(function (c) { return (c[3] === 'float' || c[3] === 'int') ? ibNum(r[c[0]]) : (r[c[0]] == null ? '' : r[c[0]]); });
  });
  let gdg = $('#ibGudang').val() || '';
  ReportExport.fromRows([header].concat(body), fmt, { baseName: 'InformasiBarang_' + gdg, title: gdg === 'SEMUA' ? 'INFORMASI BARANG - SEMUA GUDANG' : 'INFORMASI BARANG - GUDANG ' + gdg });
}

$(document).ready(function () {
  setDefaultHeader();

  ReportTable.init({ table: '#tabel', bar: '#rtBarTabel', onChange: ibRender });

  // Klik judul kolom = sort. Klik pada pegangan geser / roda gigi / menu kolom milik
  // ReportTable diabaikan supaya fitur geser & sembunyikan kolom tetap jalan.
  $(document).on('click', '#tabel thead th.rt-th', function (e) {
    if ($(e.target).closest('.th-gear, .th-grip, .rt-colmenu, .rt-drop-menu, button').length) { return; }
    let col = window.gcart_header[Number($(this).attr('data-gidx'))];
    if (!col) { return; }
    if (ibSort.field === col[0]) {
      ibSort.arah = -ibSort.arah;
    } else {
      ibSort = { field: col[0], arah: 1 };
    }
    ibRender();
  });

  let timer = null;
  $('#ibSearch').on('input', function () {
    if (timer) { clearTimeout(timer); }
    timer = setTimeout(ibRender, 300);
  });

  $('#ibLen').on('change', function () {
    let n = Number($(this).val());
    ibPanjang = (n === -1 || n > 0) ? n : 25;
    if ($.fn.DataTable.isDataTable('#tabel')) {
      $('#tabel').DataTable().page.len(ibPanjang).draw();
    }
  });

  loadAll();
});
</script>
@endsection

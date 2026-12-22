@extends('newmasterTest')
@section('buttons')

@section('page-title', 'Informasi Barang')
@section('title', 'SML - Informasi Barang')

@endsection

{{-- Gudang > Informasi Barang (Gudang/InformasiBarangController, DBMENUWEB 0607).
     Versi transaksi (read-only) dari report/reportstockinformasibarang.blade.php -- data sama:
     stock 1 gudang pilihan (dropdown, default GSML3), outstanding PO, out SO, stock marketing.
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
#ibGudang {
  min-width: 220px;
}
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
#tabel tfoot td {
  font-weight: 800;
  border-top: 2px solid #4F46E5;
  background: #EEF2FF;
  white-space: nowrap;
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
    <div class="card">
      <div class="card-body" style="padding:0;">
        <div class="container-fluid col-sm-12" style="padding:0; margin:0; width:100%;">
          <div class="po-toolbar">
            <div class="po-filter-wrap">
              <label for="ibGudang">Gudang</label>
              <select class="po-filter-inp" id="ibGudang" onchange="loadAll()">
                @foreach ($listGudang as $g)
                  <option value="{{ trim($g->KODEGDG) }}" {{ trim($g->KODEGDG) === 'GSML3' ? 'selected' : '' }}>{{ trim($g->KODEGDG) }} - {{ trim($g->NAMA) }}</option>
                @endforeach
              </select>
            </div>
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
            <div class="po-toolbar-act">
              <button class="btn btn-chip-biru" type="button" id="ibBtnMuat" onclick="loadAll()"><i class="bi bi-arrow-clockwise"></i> Muat Ulang</button>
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

          <div id="rtBarTabel"></div>
          <table id="tabel" class="data-table">
            <thead style="white-space:nowrap;"></thead>
            <tbody id="tabel_data" class="text-left"></tbody>
            <tfoot id="tabel_foot"></tfoot>
          </table>
          <div class="po-rt-hint">
            <i class="bi bi-info-circle"></i>
            Klik judul kolom untuk mengurutkan data. Seret judul kolom untuk mengubah urutannya. Klik <i class="bi bi-gear"></i>
            pada judul kolom untuk menyembunyikan kolom atau mengatur jumlah desimal.
            Baris merah = Stock Marketing di bawah Qnt Minim.
          </div>
        </div>
      </div>
    </div>
  </div>
</div>
@endsection

@section('js')
<script src="{!! URL::asset('js/report-table.js') !!}?v={{ @filemtime(base_path('public/js/report-table.js')) ?: '1' }}"></script>
<script src="{{ asset('js/exceljs.min.js') }}?v={{ @filemtime(public_path('js/exceljs.min.js')) ?: '1' }}"></script>
<script src="{{ asset('js/report-export.js') }}?v={{ @filemtime(public_path('js/report-export.js')) ?: '1' }}"></script>
<script>
// [field, label, tampil, tipe, total, desimal] -- format gcart_header milik ReportTable.
function setDefaultHeader () {
  window.gcart_header = [
    ['KODEBRG',    'Kode Barang',     1, 'varchar', 0, 0],
    ['PartNumber', 'PartNumber',      1, 'varchar', 0, 0],
    ['SKU',        'SKU',             1, 'varchar', 0, 0],
    ['NamaBrgx',   'Nama Barang',     1, 'varchar', 0, 0],
    ['NAMAMERK',   'Merk',            1, 'varchar', 0, 0],
    ['sat1',       'Sat1',            1, 'varchar', 0, 0],
    ['SALDOQNT',   'Stock',           1, 'float',   1, 2],
    ['Qnt1outPO',  'Outstanding PO',  1, 'float',   1, 2],
    ['Qnt1OutSO',  'Out SO',          1, 'float',   1, 2],
    ['qntmin',     'Qnt Minim',       1, 'float',   0, 2],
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

  // Baris total: kolom angka yang diberi tanda total (c[4]) di semua baris hasil cari.
  let foot = '';
  if (rows.length) {
    foot = '<tr>';
    cols.forEach(function (c, i) {
      if (i === 0) {
        foot += '<td>Total Item : ' + rows.length + '</td>';
      } else if ((c[3] === 'float' || c[3] === 'int') && Number(c[4]) === 1) {
        let tot = rows.reduce(function (s, r) { return s + ibNum(r[c[0]]); }, 0);
        foot += '<td class="text-right">' + ibFmt(tot, Number(c[5]) || 0) + '</td>';
      } else {
        foot += '<td></td>';
      }
    });
    foot += '</tr>';
  }
  document.getElementById('tabel_foot').innerHTML = foot;

  $('#tabel').DataTable({
    dom: "<'po-table-wrap't><'row'<'col-sm-12 col-md-5'i><'col-sm-12 col-md-7'p>>",
    lengthChange: false,
    searching: false,
    ordering: false,
    paging: true,
    pageLength: ibPanjang,
    language: {
      emptyTable: 'Tidak ada data',
      info: 'Menampilkan _START_ - _END_ dari _TOTAL_ barang',
      infoEmpty: 'Tidak ada data',
      paginate: { previous: '&lsaquo;', next: '&rsaquo;' }
    }
  });
}

function loadAll () {
  $('#ibBtnMuat').prop('disabled', true);
  $('#ibGudang').prop('disabled', true);
  if ($.fn.DataTable.isDataTable('#tabel')) { $('#tabel').DataTable().destroy(); }
  document.getElementById('tabel_foot').innerHTML = '';
  document.getElementById('tabel_data').innerHTML =
    '<tr><td colspan="' + ibKolomTampil().length + '" class="text-center"><i class="fas fa-spinner fa-spin"></i> Memuat data...</td></tr>';

  $.ajax({
    url: "{!! url('informasibarangloadall') !!}",
    type: 'get',
    data: { gudang: $('#ibGudang').val() },
    success: function (res) {
      ibRows = Array.isArray(res) ? res : [];
      ibRender();
    },
    error: function (xhr) {
      ibRows = [];
      ibRender();
      alertify.error((xhr.responseJSON && xhr.responseJSON.message) || 'Gagal memuat data Informasi Barang');
    },
    complete: function () {
      $('#ibBtnMuat').prop('disabled', false);
      $('#ibGudang').prop('disabled', false);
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
  ReportExport.fromRows([header].concat(body), fmt, { baseName: 'InformasiBarang_' + gdg, title: 'INFORMASI BARANG - GUDANG ' + gdg });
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

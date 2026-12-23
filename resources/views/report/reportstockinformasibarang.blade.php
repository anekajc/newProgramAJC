@extends('report.masterreportGudang')
{{-- Report > Gudang > Stock > Informasi Barang (LaporanStockInformasiBarangController).
     Tampilan mengikuti reportstocksaldostock.blade.php (toolbar cari + Tampilkan + Export,
     geser/sembunyikan kolom lewat ReportTable, baris Grand Total), TANPA periode. Disalin dari
     newSML 2026-12-22; bedanya di sini ada dropdown Gudang (1 gudang atau Semua, default GSML3) -- kolom
     Stock hanya dari gudang itu, kolom SKU diganti kolom Gudang, hanya barang Stock > 0 (2026-12-23). Tambahan khusus halaman ini: sort dengan klik judul kolom
     (lihat ibSort). Halaman transaksinya: gudang/informasibarang.blade.php. --}}

@section('title', 'Informasi Barang')
@section('breadcrumb_title', 'Informasi Barang')

@section('header2')
<style>
  #tabel thead th {
    font-size: 13px !important;
    font-weight: 700 !important;
    padding: 12px 14px !important;
    white-space: nowrap;
  }
  #tabel tbody td {
    font-size: 13.5px !important;
    padding: 11px 14px !important;
    line-height: 1.5 !important;
  }
  #tabel tbody tr td {
    border-bottom: 1px solid #EEF1F8 !important;
  }

  /* Samakan baris Grand Total dengan .tb-report .grand-total di report-table.css. */
  #tabel #gtrow td {
    border: none !important;
    border-top: 2px solid #4F46E5 !important;
    background: linear-gradient(135deg, #EEF2FF, #F5F3FF) !important;
    font-weight: 800 !important;
    font-size: 14.5px !important;
    padding: 13px 14px !important;
  }
  #tabel #gtrow td.gt {
    text-align: left !important;
  }
  #tabel #gtrow td:not(.gt) {
    color: #4F46E5 !important;
  }

  /* Sort klik judul kolom: judul bisa diklik + tanda arah urutan. */
  #tabel thead th.rt-th .th-label {
    cursor: pointer;
  }
  #tabel thead th .ib-sort-ind {
    margin-left: 4px;
    font-size: 11px;
    color: #2F6FED;
  }
</style>

<div class="tb-report main" style="font-family: 'Segoe UI', sans-serif;">
  <div class="content" style="padding: 20px 24px 0;">

    <div hidden>
      <button type="button" id="buttonMode0" onclick="doReportMode(0)"></button>
      <button type="button" id="buttonMode1" onclick="doReportMode(1)"></button>
    </div>

    <!-- TOOLBAR -->
    <div class="toolbar">

      <!-- Gudang: 1 gudang (stock dari gudang ini saja) atau Semua (1 baris per barang per gudang) -->
      <div class="filter-wrap">
        <label for="inputGudang">Gudang</label>
        <select class="filter-inp" id="inputGudang" onchange="ibGantiGudang()">
          <option value="SEMUA">Semua</option>
          @foreach ($listGudang as $g)
            <option value="{{ trim($g->KODEGDG) }}" {{ trim($g->KODEGDG) === 'GSML3' ? 'selected' : '' }}>{{ trim($g->KODEGDG) }} - {{ trim($g->NAMA) }}</option>
          @endforeach
        </select>
      </div>

      {{-- Search --}}
      <div>
        <input class="search-inp" type="text" id="searchBox2" placeholder="Cari data..." oninput="applyFilters()" style="width:180px">
      </div>

      <!-- tampilkan + export -->
      <div class="action-group">
        <button class="btn-load" id="btnTampilkan" onclick="makeTable('REPORT')" title="Tampilkan laporan"><i class="fas fa-check"></i> Tampilkan</button>
        <div class="export-wrap" id="exportWrap">
          <button class="export-btn" onclick="toggleExport()"><i class="bi bi-arrow-down"></i> Export <i class="bi bi-caret-down-fill"></i></button>
          <div class="export-drop" id="exportDrop">
            <div class="export-opt" onclick="doExport('Excel')"><i class="bi bi-journals text-success"></i> Ekspor ke <span class="ext">XLSX</span></div>
            <div class="export-opt" onclick="doExport('Print')"><i class="bi bi-printer-fill text-warning"></i> Cetak Laporan</div>
          </div>
        </div>
      </div>
    </div>

    <!-- Bar kolom tersembunyi + Reset kolom (diisi report-table.js / ReportTable). -->
    <div id="rtBar"></div>

    <div class="table-outer">
      <div class="table-wrap" id="showTableReport">
        <table class="tb" id="tabel">
          <thead id="tabel_header">
            <tr>
              <th>KODE BARANG</th>
              <th>PART NUMBER</th>
              <th>GUDANG</th>
              <th>NAMA BARANG</th>
              <th>MERK</th>
              <th>SAT1</th>
              <th>STOCK</th>
              <th>OUTSTANDING PO</th>
              <th>OUT SO</th>
              <th>QNT MINIM</th>
              <th>STOCK MARKETING</th>
              <th>LOKASI</th>
            </tr>
          </thead>
          <tbody id="tabel_data">
            <tr class="empty-row">
              <td colspan="100%">Klik <b>Tampilkan</b> untuk memuat laporan.</td>
            </tr>
          </tbody>
        </table>
      </div>

      <!-- Footer Tabel (Belum ada data dimuat) -->
      <div class="table-footer">
        <span id="footerLabel">Belum ada data dimuat</span>
      </div>

    </div>

    <div class="rt-hint">
      <i class="bi bi-info-circle"></i>
      Klik judul kolom untuk mengurutkan data. Seret judul kolom untuk mengubah urutan kolom. Klik <i class="bi bi-gear"></i> pada judul kolom untuk
      sembunyikan kolom atau atur total.
    </div>

  </div>
</div>

@endsection


@section('jsreport')
<script type="text/javascript">
  g_modeReport = 0;

  const reportTitle = "INFORMASI BARANG";
  const reportGroupBy = "KODEBRG";

  if (typeof loadingHtml !== 'function') {
    window.loadingHtml = function (msg) {
      return '<span style="display:inline-flex;align-items:center;gap:6px;color:#5A6A85;">' +
             '<i class="fas fa-spinner fa-spin"></i> ' + (msg || 'Memuat...') + '</span>';
    };
  }

  // Urutan sort aktif: field = nama kolom (gcart_header[i][0]), arah 1 = naik, -1 = turun.
  // field kosong = urutan asli dari query (KODEBRG, NamaBrg).
  let ibSort = { field: '', arah: 1 };
  // Baris yang sedang tampil (hasil cari + sort) - dipakai juga oleh export.
  let ibTampil = [];

  $(document).ready(function() {
    $("#gButtonCustomizeTable").hide();

    // Header interaktif (drag / gigi / sembunyikan kolom) -- lihat
    // docs/new-slider-table-guide.md.
    ReportTable.init({
      table: '#tabel',
      bar: '#rtBar',
      onChange: renderCachedReport
    });
  });

  // Klik judul kolom = sort. Klik pada pegangan geser / roda gigi / menu kolom milik
  // ReportTable diabaikan supaya fitur geser & sembunyikan kolom tetap jalan.
  $(document).on('click', '#tabel_header th.rt-th', function (e) {
    if ($(e.target).closest('.th-gear, .th-grip, .rt-colmenu, .rt-drop-menu, button').length) { return; }
    const g = Number($(this).attr('data-gidx'));
    const col = gcart_header[g];
    if (!col) { return; }

    if (ibSort.field === col[0]) {
      ibSort.arah = -ibSort.arah;
    } else {
      ibSort = { field: col[0], arah: 1 };
    }
    applyFilters();
  });

  // Render ulang tabel dari data yang sudah dimuat (gcart_res), dipakai sebagai
  // onChange oleh ReportTable saat kolom di-drag/disembunyikan/direset.
  function renderCachedReport() {
    if (!gcart_res || !gcart_res.length) { return; }
    applyFilters();
  }

  function setDefaultHeader() {
    // [field, label, tampil, tipe, total, desimal]
    gcart_header = [
      ['KODEBRG',    'Kode Barang',     1, 'varchar', 0, 0],
      ['PartNumber', 'PartNumber',      1, 'varchar', 0, 0],
      ['KODEGDG',    'Gudang',          1, 'varchar', 0, 0],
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

    gsum_issubtotal = 0; gsum_isgrandtotal = 1;
  }

  function setRowHeader(_rowHeader) {
    // Header interaktif -- lihat docs/new-slider-table-guide.md.
    // cols HARUS berasal dari gcart_header.filter(...), bukan .map()/copy, supaya
    // ReportTable.headHtml() bisa memetakan tiap kolom balik ke index globalnya.
    const cols = gcart_header.filter(c => c[2] === 1);
    return _rowHeader + ReportTable.headHtml(cols);
  }

  // Data dimuat dengan AJAX sendiri (bukan doMakeTable) supaya error dari server bisa
  // ditampilkan - doMakeTable di layout tidak punya penanganan error.
  // _coba: 1 = percobaan pertama. Gagal (500/timeout/koneksi putus) -> otomatis dicoba sekali
  // lagi; baru kalau tetap gagal pesan error (berisi penyebab dari server) ditampilkan.
  function makeTable(_mode, _callback, _coba) {
    if (_mode !== 'REPORT') { return; }
    const coba = _coba || 1;

    $('#btnTampilkan').prop('disabled', true);
    document.getElementById('footerLabel').innerHTML = loadingHtml(coba > 1 ? 'Memuat ulang data...' : 'Memuat data...');

    $.ajax({
      url: "{!! url('laporanstockinformasibarang_doReport') !!}",
      type: 'get',
      timeout: 300000,
      data: { inputGudang: $('#inputGudang').val() },
      success: function (res) {
        gcart_res = Array.isArray(res) ? res : [];
        document.getElementById('showTableReport').style.display = 'block';
        applyFilters();
        alertify.success('Report ditampilkan');
        if (typeof _callback === 'function') { _callback(res); }
      },
      error: function (xhr, status) {
        if (coba < 2) {
          setTimeout(function () { makeTable(_mode, _callback, 2); }, 1500);
          return;
        }
        document.getElementById('footerLabel').textContent = 'Gagal memuat data';
        const pesan = (xhr.responseJSON && xhr.responseJSON.message)
          || (status === 'timeout' ? 'Gagal memuat data Informasi Barang: waktu habis'
            : 'Gagal memuat data Informasi Barang (HTTP ' + (xhr.status || '-') + ')');
        alertify.error(pesan + '. Klik Tampilkan untuk mencoba lagi.');
        $('#btnTampilkan').prop('disabled', false);
      }
    }).done(function () { $('#btnTampilkan').prop('disabled', false); });
  }

  // Ganti gudang: data lama (gudang sebelumnya) dikosongkan supaya tidak tertukar;
  // user klik Tampilkan lagi untuk memuat stock gudang yang baru.
  function ibGantiGudang() {
    if (!gcart_res || !gcart_res.length) { return; }
    gcart_res = [];
    ibTampil = [];
    document.getElementById('tabel_data').innerHTML =
      '<tr class="empty-row"><td colspan="100%">Gudang diganti. Klik <b>Tampilkan</b> untuk memuat laporan.</td></tr>';
    document.getElementById('footerLabel').textContent = 'Belum ada data dimuat';
  }

  function getKolomFilter() {
    return ['KODEBRG', 'NamaBrgx'];
  }

  function ibBandingkan(a, b, col) {
    if (col[3] === 'float' || col[3] === 'int') {
      return currencyNormalizer(a[col[0]]) - currencyNormalizer(b[col[0]]);
    }
    return String(a[col[0]] == null ? '' : a[col[0]]).localeCompare(
      String(b[col[0]] == null ? '' : b[col[0]]), 'id', { numeric: true, sensitivity: 'base' });
  }

  // Cari (sisi client atas gcart_res) + sort, lalu tampilkan. Grand Total & "Total Item"
  // dihitung dari baris yang tampil.
  function applyFilters() {
    if (typeof gcart_res === 'undefined' || !gcart_res.length) {
      ibTampil = [];
      if (Array.isArray(gcart_res)) {
        doShowReport([], reportTitle, reportGroupBy, null);
        document.getElementById('footerLabel').textContent = 'Tidak ada data ditemukan';
      }
      return;
    }
    const term = ($('#searchBox2').val() || '').trim().toLowerCase();
    const cols = gcart_header.filter(c => c[2] === 1);
    let rows = !term
      ? gcart_res.slice()
      : gcart_res.filter(r => cols.map(c => String(r[c[0]] || '')).join(' ').toLowerCase().indexOf(term) !== -1);

    const colSort = ibSort.field ? gcart_header.find(c => c[0] === ibSort.field) : null;
    if (colSort) {
      rows.sort((a, b) => ibBandingkan(a, b, colSort) * ibSort.arah);
    }
    ibTampil = rows;

    doShowReport(rows, reportTitle, reportGroupBy, null);
    if (rows.length) { doRenameGrandTotal("Total Item : " + rows.length, galign_left); }
    tandaiSort();
    document.getElementById('footerLabel').textContent =
      rows.length > 0 ? "Menampilkan " + rows.length + " baris" : "Tidak ada data ditemukan";
  }

  function tandaiSort() {
    if (!ibSort.field) { return; }
    const g = gcart_header.findIndex(c => c[0] === ibSort.field);
    $('#tabel_header th[data-gidx="' + g + '"] .th-label')
      .append('<span class="ib-sort-ind">' + (ibSort.arah === 1 ? '&#9650;' : '&#9660;') + '</span>');
  }

  function toggleExport() { document.getElementById('exportDrop').classList.toggle('open'); }
  document.addEventListener('click', function (e) {
    const wrap = document.getElementById('exportWrap');
    if (wrap && !wrap.contains(e.target)) { document.getElementById('exportDrop').classList.remove('open'); }
  });

  // Export/Cetak: baris yang sedang tampil (hasil cari, urut sesuai sort), kolom yang tampil.
  function doExport(fmt) {
    document.getElementById('exportDrop').classList.remove('open');
    if (!gcart_res || !gcart_res.length) {
      alertify.warning('Klik Tampilkan dulu untuk memuat data');
      return;
    }
    const cols = gcart_header.filter(c => c[2] === 1);
    const header = cols.map(c => c[1]);
    const body = ibTampil.map(r => cols.map(c => c[3] === 'float' || c[3] === 'int' ? currencyNormalizer(r[c[0]]) : (r[c[0]] || '')));
    const gdg = $('#inputGudang').val() || '';
    ReportExport.fromRows([header].concat(body), fmt, { baseName: 'InformasiBarang_' + gdg, title: gdg === 'SEMUA' ? 'INFORMASI BARANG - SEMUA GUDANG' : 'INFORMASI BARANG - GUDANG ' + gdg });
  }
</script>

@endsection

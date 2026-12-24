@extends('newmasterTest')
@section('buttons')

@endsection
@section('page-title', 'Hitung Ulang HPP')

{{-- kp-* rules copied from utilitas/hitungulangstock.blade.php (asalnya berkas/newsetupperiodekerja)
     supaya halaman ini seragam. Progress bar memakai kelas Bootstrap 4.5 yang sudah dimuat newmasterTest. --}}
@section('css')
<link rel="stylesheet"
    href="{!! URL::asset('css/report-table.css') !!}?v={{ @filemtime(base_path('public/css/report-table.css')) ?: '1' }}">
<link rel="stylesheet"
    href="{!! URL::asset('css/po-table-header.css') !!}?v={{ @filemtime(base_path('public/css/po-table-header.css')) ?: '1' }}">
<style>

  .kp-wrap {
    display: flex;
    flex-direction: column;
    align-items: center;
    gap: 22px;
    padding: 30px 0;
  }

  .kp-card {
    width: 100%;
    max-width: 560px;
    background: #fff;
    border-radius: 10px;
    box-shadow: 0 4px 18px rgba(0,0,0,0.08);
    overflow: hidden;
    border: 1px solid rgba(0,0,0,0.06);
  }

  .kp-card.kp-card-wide {
    max-width: 720px;
  }

  .kp-header {
    display: flex;
    align-items: center;
    gap: 14px;
    background: linear-gradient(135deg, #1e3a8a, #2563eb);
    color: #fff;
    padding: 18px 20px;
  }

  .kp-header-icon {
    width: 42px;
    height: 42px;
    flex-shrink: 0;
    border-radius: 50%;
    background: rgba(255,255,255,0.15);
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 20px;
  }

  .kp-header-title {
    font-size: 17px;
    font-weight: 700;
  }

  .kp-header-subtitle {
    font-size: 12.5px;
    color: rgba(255,255,255,0.85);
    margin-top: 2px;
  }

  .kp-body {
    padding: 24px 22px 22px;
  }

  .kp-periode-row {
    display: flex;
    gap: 16px;
    margin-bottom: 18px;
  }

  .kp-periode-field {
    flex: 1;
  }

  .kp-periode-field label {
    display: block;
    font-weight: 600;
    font-size: 13.5px;
    color: #333;
    margin-bottom: 6px;
  }

  .kp-periode-select,
  .kp-tahun-input {
    width: 100%;
    height: 2.5rem;
    padding: 8px 10px;
    border-radius: 6px;
    border: 1px solid #ced4da;
    font-weight: 600;
    color: #0d6efd;
    background: #eef4ff;
    text-align: center;
  }

  .kp-periode-select:focus,
  .kp-tahun-input:focus {
    outline: none;
    border-color: #0d6efd;
    box-shadow: 0 0 0 2px rgba(13,110,253,0.15);
  }

  .kp-footer {
    display: flex;
    justify-content: flex-end;
    gap: 10px;
  }

  .kp-ok-btn {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    background: #2563eb;
    color: #fff;
    border: none;
    padding: 9px 22px;
    border-radius: 8px;
    font-weight: 600;
    font-size: 14px;
    cursor: pointer;
    box-shadow: 0 3px 8px rgba(37,99,235,0.25);
    transition: background 0.12s ease;
  }

  .kp-ok-btn:hover {
    background: #1d4ed8;
  }

  .kp-ok-btn:disabled {
    opacity: 0.6;
    cursor: not-allowed;
  }

  .kp-sec-btn {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    background: #fff;
    color: #2563eb;
    border: 1px solid #2563eb;
    padding: 8px 20px;
    border-radius: 8px;
    font-weight: 600;
    font-size: 14px;
    cursor: pointer;
    transition: background 0.12s ease;
  }

  .kp-sec-btn:hover {
    background: #eef4ff;
  }

  .kp-sec-btn:disabled {
    opacity: 0.6;
    cursor: not-allowed;
  }

  /* Pilihan barang (Per Barang) */
  .hu-barang-row {
    display: flex;
    align-items: center;
    gap: 8px;
    margin-bottom: 18px;
  }

  .hu-barang-row .hu-sd {
    font-weight: 600;
    color: #555;
  }

  .hu-barang-group {
    display: flex;
    flex: 1;
    min-width: 0;
  }

  .hu-barang-group input {
    min-width: 0;
    border-top-right-radius: 0;
    border-bottom-right-radius: 0;
  }

  .hu-barang-group button {
    border-top-left-radius: 0;
    border-bottom-left-radius: 0;
  }

  /* Status progress: 3 baris (langkah / kode / nama) */
  #hu_status {
    white-space: pre-line;
    min-height: 3.6em;
  }

  /* Grid stock minus */
  .hu-minus-scroll {
    max-height: 360px;
    overflow: auto;
    border: 1px solid #dee2e6;
    border-radius: 6px;
  }

  .hu-minus-scroll table {
    margin-bottom: 0;
  }

  .hu-minus-scroll thead th {
    position: sticky;
    top: 0;
    z-index: 1;
    background: #2563eb;
    color: #fff;
    text-align: center;
  }

  #hu_browse_tbl tbody tr {
    cursor: pointer;
  }

  #hu_browse_tbl tbody tr:hover {
    background: #eef4ff;
  }

</style>
@endsection

@section('content')

<div id="contentContainer" class="container-fluid">

  <input type="hidden" name="_token" id="_token" value="{!! csrf_token() !!}" />
  <input type="hidden" id="periode_tahun" value="{!! $periode->tahun !!}" />
  <input type="hidden" id="periode_bulan" value="{!! $periode->bulan !!}" />

  <div class="kp-wrap">

    {{-- ===================== Kartu proses ===================== --}}
    <div class="kp-card">

      <div class="kp-header">
        <div class="kp-header-icon">
          <i class="bi bi-calculator"></i>
        </div>
        <div>
          <div class="kp-header-title">Hitung Ulang HPP</div>
          <div class="kp-header-subtitle">Proses ini akan menghitung harga pokok persediaan</div>
        </div>
      </div>

      <div class="kp-body">

        <div class="kp-periode-row">
          <div class="kp-periode-field">
            <label for="hu_bulan">Bulan</label>
            <select id="hu_bulan" class="form-select kp-periode-select">
              <option value="1">1</option>
              <option value="2">2</option>
              <option value="3">3</option>
              <option value="4">4</option>
              <option value="5">5</option>
              <option value="6">6</option>
              <option value="7">7</option>
              <option value="8">8</option>
              <option value="9">9</option>
              <option value="10">10</option>
              <option value="11">11</option>
              <option value="12">12</option>
            </select>
          </div>

          <div class="kp-periode-field">
            <label for="hu_tahun">Tahun</label>
            <input type="number" class="form-control kp-tahun-input" id="hu_tahun" placeholder="Tahun">
          </div>
        </div>

        <div class="kp-periode-row" style="margin-bottom: 12px;">
          <div class="kp-periode-field">
            <label for="hu_mode">Barang</label>
            <select id="hu_mode" class="form-select kp-periode-select">
              <option value="semua">Semua Barang</option>
              <option value="per">Per Barang</option>
            </select>
          </div>
        </div>

        {{-- Muncul hanya saat "Per Barang" (Delphi ComboBox1Change). --}}
        <div id="hu_barang_wrap" style="display:none;">
          <label class="d-block mb-1" style="font-weight:600; font-size:13.5px; color:#333;">Kode Barang</label>
          <div class="hu-barang-row">
            <div class="hu-barang-group">
              <input type="text" class="form-control" id="hu_awal" maxlength="25" autocomplete="off" placeholder="Kode awal">
              <button type="button" class="btn btn-primary" id="hu_btn_awal" title="Cari barang"
                onclick="huBukaBrowse('awal', '')"><i class="bi bi-search"></i></button>
            </div>
            <span class="hu-sd">s.d</span>
            <div class="hu-barang-group">
              <input type="text" class="form-control" id="hu_akhir" maxlength="25" autocomplete="off" placeholder="Kode akhir">
              <button type="button" class="btn btn-primary" id="hu_btn_akhir" title="Cari barang"
                onclick="huBukaBrowse('akhir', '')"><i class="bi bi-search"></i></button>
            </div>
          </div>
        </div>

        <div id="hu_progress_wrap" class="mb-4" style="display:none;">
          <div class="progress" style="height: 20px;">
            <div id="hu_progress" class="progress-bar progress-bar-striped progress-bar-animated"
              role="progressbar" style="width: 100%;" aria-valuenow="100" aria-valuemin="0" aria-valuemax="100"></div>
          </div>
          <small id="hu_status" class="d-block mt-2 text-muted"></small>
          <small id="hu_timer" class="d-block text-muted">Waktu: 00:00</small>
        </div>

        <div class="kp-footer">
          <button type="button" id="btn_hu_cekminus" class="kp-sec-btn" onclick="huCekStockMinus()">
            <i class="bi bi-search"></i> Cek Stock Minus
          </button>
          <button type="button" id="btn_hu_proses" class="kp-ok-btn" onclick="huProses()">
            <i class="bi bi-gear-fill"></i> Proses
          </button>
        </div>

      </div>

    </div>

    {{-- ===================== Daftar Stock Minus ===================== --}}
    <div class="kp-card kp-card-wide">
      <div class="kp-header">
        <div class="kp-header-icon">
          <i class="bi bi-exclamation-triangle"></i>
        </div>
        <div style="flex:1;">
          <div class="kp-header-title">Daftar Stock Minus</div>
          <div class="kp-header-subtitle" id="hu_minus_info">Hasil proses terakhir</div>
        </div>
        <button type="button" class="btn btn-light btn-sm" id="btn_hu_excel" onclick="huExportMinus()">
          <i class="bi bi-file-earmark-excel"></i> Excel
        </button>
      </div>
      <div class="kp-body">
        <div class="hu-minus-scroll">
          <table id="hu_tbl_minus" class="table table-sm table-bordered table-striped">
            <thead>
              <tr>
                <th style="width:70px;">No</th>
                <th style="width:140px;">Kode Gdg</th>
                <th>Kode Barang</th>
              </tr>
            </thead>
            <tbody id="hu_minus_body">
              <tr><td colspan="3" class="text-center text-muted">Memuat...</td></tr>
            </tbody>
          </table>
        </div>
      </div>
    </div>

  </div>

  {{-- ===================== Modal browse barang ===================== --}}
  {{-- Modal inline (bukan ajc-browsemaster.js): modul bersama itu memakai DataTables, AJAX sinkron, dan
       listener Enter global yang bentrok dengan Enter-validasi di kolom awal/akhir halaman ini. --}}
  <div class="modal fade" id="hu_browse_modal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered" role="document">
      <div class="modal-content">
        <div class="modal-header">
          <h5 class="modal-title">Browse Barang</h5>
          <button type="button" class="close" data-dismiss="modal" aria-label="Close">
            <span aria-hidden="true">&times;</span>
          </button>
        </div>
        <div class="modal-body">
          <div class="d-flex align-items-center mb-2">
            <label for="hu_browse_filter" class="mr-2 mb-0" style="font-weight:600;">Cari:</label>
            <input type="text" id="hu_browse_filter" class="form-control form-control-sm" autocomplete="off"
              placeholder="Kode atau nama barang" style="max-width: 320px;">
          </div>
          <div style="max-height: 420px; overflow:auto;">
            <table id="hu_browse_tbl" class="table table-sm table-bordered table-striped mb-0">
              <thead class="bg-primary text-white text-center">
                <tr><th style="width:200px;">Kode</th><th>Nama</th></tr>
              </thead>
              <tbody id="hu_browse_body"></tbody>
            </table>
          </div>
          <small id="hu_browse_info" class="text-muted d-block mt-2"></small>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-secondary" data-dismiss="modal">Batal</button>
        </div>
      </div>
    </div>
  </div>

</div>

@endsection

@section('js')
<script src="{{ asset('js/exceljs.min.js') }}?v={{ filemtime(public_path('js/exceljs.min.js')) }}"></script>
<script src="{{ asset('js/report-export.js') }}?v={{ filemtime(public_path('js/report-export.js')) }}"></script>
<script type="text/javascript">

const HU_URL = {
  mulai:         "{!! url('hitungulanghppmulai') !!}",
  daftar:        "{!! url('hitungulanghppdaftar') !!}",
  jalankan:      "{!! url('hitungulanghppjalankan') !!}",
  selesai:       "{!! url('hitungulanghppselesai') !!}",
  stockMinus:    "{!! url('hitungulanghppstockminus') !!}",
  cekMinusMulai: "{!! url('hitungulanghppcekminusmulai') !!}",
  cekMinus:      "{!! url('hitungulanghppcekminus') !!}",
  browseBarang:  "{!! url('functionbrowse_doBrowseBarang') !!}",
  loadBarang:    "{!! url('functionbrowse_doLoadBarang') !!}"
};

const HU_BROWSE_MAX_ROWS = 300;
const HU_BATCH_SIZE = 50;
const HU_RETRY_MAX = 3;        // maks percobaan ulang otomatis saat koneksi server ke SQL Server putus
const HU_RETRY_WAIT = 5000;    // ms jeda sebelum mengulang
const HU_PESAN_TIDAK_AMAN = ' — koneksi terputus pada langkah yang tidak aman diulang; jalankan ulang proses untuk periode ini.';

let huTimer = null;
let huMulai = 0;
let huToken = '';
let huParam = null;        // {bulan, tahun, mode, awal, akhir} dibekukan saat proses dimulai
let huRows = [];           // baris grid stock minus (untuk Excel)

// ---------------------------------------------------------------- init

$(document).ready(function () {
  $('#hu_tahun').val($('#periode_tahun').val());
  $('#hu_bulan').val($('#periode_bulan').val());

  $('#hu_mode').on('change', huGantiMode);
  huGantiMode();

  $('#hu_awal').on('keydown', function (e) { if (e.key === 'Enter') { e.preventDefault(); huEnterBarang('awal'); } });
  $('#hu_akhir').on('keydown', function (e) { if (e.key === 'Enter') { e.preventDefault(); huEnterBarang('akhir'); } });

  let debounce = null;
  $('#hu_browse_filter').on('input', function () {
    clearTimeout(debounce);
    debounce = setTimeout(huCariBarang, 300);
  }).on('keydown', function (e) {
    if (e.key === 'Enter') { e.preventDefault(); clearTimeout(debounce); huCariBarang(); }
  });
  $('#hu_browse_modal').on('shown.bs.modal', function () { $('#hu_browse_filter').trigger('focus'); });

  huMuatMinus('proses');
});

function huGantiMode () {
  $('#hu_barang_wrap').toggle($('#hu_mode').val() === 'per');
}

// ---------------------------------------------------------------- util

function huDurasi () {
  let detik = Math.floor((Date.now() - huMulai) / 1000);
  let mm = String(Math.floor(detik / 60)).padStart(2, '0');
  let ss = String(detik % 60).padStart(2, '0');
  return mm + ':' + ss;
}

function huCegahTutup (e) {
  e.preventDefault();
  e.returnValue = '';
}

function huSetProses (jalan) {
  $('#btn_hu_proses, #btn_hu_cekminus, #hu_bulan, #hu_tahun, #hu_mode, #hu_awal, #hu_akhir, #hu_btn_awal, #hu_btn_akhir')
    .prop('disabled', jalan);
  if (jalan) {
    window.addEventListener('beforeunload', huCegahTutup);
  } else {
    window.removeEventListener('beforeunload', huCegahTutup);
  }
}

function huMulaiTampilan () {
  huMulai = Date.now();
  $('#hu_progress')
    .removeClass('bg-success bg-danger')
    .addClass('progress-bar-striped progress-bar-animated');
  huProgress(100);
  $('#hu_status').removeClass('text-success text-danger').addClass('text-muted').text('');
  $('#hu_timer').text('Waktu: 00:00');
  $('#hu_progress_wrap').show();

  clearInterval(huTimer);
  huTimer = setInterval(function () { $('#hu_timer').text('Waktu: ' + huDurasi()); }, 1000);
}

function huProgress (persen) {
  persen = Math.max(0, Math.min(100, persen));
  $('#hu_progress').css('width', persen + '%').attr('aria-valuenow', Math.round(persen));
}

// label = nama langkah; item (opsional) = {KodeBrg, NamaBrg}
function huStatus (label, item) {
  let teks = label;
  if (item) {
    teks += '\nKode Barang : ' + (item.KodeBrg || '') + '\nNama Barang : ' + (item.NamaBrg || '');
  }
  $('#hu_status').text(teks);
}

function huAkhir (berhasil, pesan) {
  clearInterval(huTimer);
  huTimer = null;

  $('#hu_progress')
    .removeClass('progress-bar-animated progress-bar-striped')
    .addClass(berhasil ? 'bg-success' : 'bg-danger');
  if (berhasil) huProgress(100);
  $('#hu_status')
    .removeClass('text-muted text-success text-danger')
    .addClass(berhasil ? 'text-success' : 'text-danger')
    .text(pesan);

  huSetProses(false);
}

// Bungkus $.ajax POST jadi promise. Ditolak bila success !== true atau HTTP error.
function kirim (url, data) {
  return new Promise(function (resolve, reject) {
    $.ajax({
      url: url,
      type: 'post',
      timeout: 0,
      data: Object.assign({ _token: $('#_token').val() }, data || {}),
      success: function (res) {
        if (!res || res.success !== true) {
          let e = new Error((res && res.message) || 'Terjadi kesalahan, silakan refresh browser');
          e.res = res;
          reject(e);
        } else {
          resolve(res);
        }
      },
      error: function (xhr) {
        reject(new Error(xhr.responseJSON?.message || 'Terjadi kesalahan, silakan refresh browser'));
      }
    });
  });
}

function huPayload (extra) {
  return Object.assign({
    bulan: huParam.bulan,
    tahun: huParam.tahun,
    mode: huParam.mode,
    awal: huParam.awal,
    akhir: huParam.akhir,
    token: huToken
  }, extra || {});
}

// ---------------------------------------------------------------- langkah (STRICTLY sequential)

// Dipanggil dari catch pada daftar()/jalankan() untuk galat yang dibalas server. Koneksi server ke
// SQL Server putus (res.putus) dan server menyatakan aman diulang (res.bolehUlang) -> tunggu lalu
// kembali (pemanggil mengirim ulang). Selain itu melempar ulang galatnya (perilaku seperti biasa).
// Server hanya menandai bolehUlang bila hasil kirim ulang dijamin identik dengan jalan tanpa putus.
async function huCobaUlang (e, percobaan) {
  let r = e && e.res;
  if (!r || r.putus !== true) throw e;
  if (r.bolehUlang !== true) {
    e.message += HU_PESAN_TIDAK_AMAN;
    throw e;
  }
  if (percobaan >= HU_RETRY_MAX) throw e;

  huStatus('Koneksi terputus, mencoba lagi (' + (percobaan + 1) + '/' + HU_RETRY_MAX + ')…');
  await new Promise(function (resolve) { setTimeout(resolve, HU_RETRY_WAIT); });
}

async function daftar (langkah) {
  let percobaan = 0;
  let teksAsal = $('#hu_status').text();
  while (true) {
    try {
      let res = await kirim(HU_URL.daftar, huPayload({ langkah: langkah }));
      if (percobaan > 0) $('#hu_status').text(teksAsal);   // buang pesan "mencoba lagi"
      return res.items || [];
    } catch (e) {
      await huCobaUlang(e, percobaan);
      percobaan++;
    }
  }
}

// Tanpa items: satu panggilan (langkah tunggal). Dengan items: kirim sisa item bertahap;
// server berhenti setelah ~8 detik dan membalas jumlah yang diproses.
async function jalankan (langkah, items, label) {
  if (!items) {
    huProgress(100);
    let percobaan = 0;
    let teksAsal = $('#hu_status').text();
    while (true) {
      try {
        await kirim(HU_URL.jalankan, huPayload({ langkah: langkah }));
        if (percobaan > 0) $('#hu_status').text(teksAsal);   // buang pesan "mencoba lagi"
        return;
      } catch (e) {
        await huCobaUlang(e, percobaan);
        percobaan++;
      }
    }
  }

  let total = items.length;
  let i = 0;
  huProgress(0);
  if (total > 0) huStatus(label, items[0]);

  let percobaan = 0;   // percobaan ulang beruntun; kembali 0 setelah satu respons sukses
  while (i < total) {
    let potong = items.slice(i, i + HU_BATCH_SIZE);
    let kirimItems = (langkah === 'opname') ? potong : potong.map(function (x) { return x.KodeBrg; });

    let res;
    try {
      res = await kirim(HU_URL.jalankan, huPayload({ langkah: langkah, items: kirimItems }));
    } catch (e) {
      // Putus koneksi di tengah potongan: item yang sudah selesai (diproses) dilewati, kirim ulang
      // mulai dari item pertama yang belum selesai (sama seperti kelanjutan setelah potongan parsial).
      let sudah = Number(e && e.res && e.res.diproses) || 0;
      await huCobaUlang(e, percobaan);
      percobaan++;
      if (sudah > 0) {
        i = Math.min(i + sudah, total);
        huProgress(i / total * 100);
      }
      continue;
    }
    percobaan = 0;

    let n = Number(res.diproses) || 0;
    if (n <= 0) throw new Error('Tidak ada progres');
    i = Math.min(i + n, total);

    huProgress(i / total * 100);
    huStatus(label, items[i - 1]);
  }
}

async function pass (ke) {
  huStatus('Proses Hitung HPP');
  huProgress(100);
  let items = await daftar('bahan' + ke);
  await jalankan('bahan', items, 'Proses Hitung HPP');
}

async function stok () {
  huStatus('Inisialisasi Stock');
  huProgress(100);
  await jalankan('stok');   // satu panggilan SP seluruh bulan (Delphi baru); tanpa daftar item
}

async function akhir () {
  huStatus('Inisialisasi Proses Akhir Bulan 0 . . .');
  await jalankan('akhirresetstock');

  huStatus('Pindah Saldo Stock');
  let itemsStock = await daftar('akhirstock');
  await jalankan('akhirstock', itemsStock, 'Pindah Saldo Stock');

  huStatus('Inisialisasi Pindah Saldo . . .');
  await jalankan('akhirresetwip');

  huStatus('Pindah Saldo Stock');
  let itemsWip = await daftar('akhirwip');
  await jalankan('akhirwip', itemsWip, 'Pindah Saldo Stock');
}

// ---------------------------------------------------------------- Proses

// Ambil & validasi isian form. Mengembalikan null (dengan peringatan) bila tidak valid.
function huBacaForm (perluBarang) {
  let bulan = Number($('#hu_bulan').val());
  let tahun = Number($('#hu_tahun').val());
  let mode = $('#hu_mode').val();
  let awal = '';
  let akhir = '';

  if (!bulan || bulan < 1 || bulan > 12) { alertify.warning('Bulan tidak valid'); return null; }
  if (!tahun || tahun < 2000 || tahun > 2100) { alertify.warning('Tahun tidak valid'); return null; }

  if (perluBarang && mode === 'per') {
    awal = $('#hu_awal').val().trim();
    akhir = $('#hu_akhir').val().trim();
    if (!awal || !akhir) { alertify.warning('Kode barang awal/akhir harus diisi'); return null; }
  }

  return { bulan: bulan, tahun: tahun, mode: perluBarang ? mode : 'semua', awal: awal, akhir: akhir };
}

function huProses () {
  let p = huBacaForm(true);
  if (!p) return;

  var dlg = alertify.confirm('Hitung Ulang HPP', `Proses hitung harga pokok periode ${p.bulan} / ${p.tahun}?`, function () {
    huJalankanProses(p);
  }, function () {}).set('labels', { ok: 'Proses', cancel: 'Batal' });
  // 'is-success' bikin tombol OK hijau (aksi proses), gaya bersama di public/css/report-table.css.
  dlg.elements.root.classList.add('ajs-app-buttons', 'is-success');
}

async function huJalankanProses (p) {
  huParam = p;
  huToken = '';
  huSetProses(true);
  huMulaiTampilan();
  huStatus('Memulai proses . . .');

  try {
    // 2. mulai: lock, cek periode, cek konsistensi, log, hapus temp
    let r = await kirim(HU_URL.mulai, huPayload());
    huToken = r.token;

    // 3. Inisialisasi I (koreksi opname)
    huStatus('Inisialisasi I');
    let opname = await daftar('opname');
    await jalankan('opname', opname, 'Inisialisasi I');

    // 4.
    huStatus('Inisialisasi I');
    await jalankan('inisialisasi');

    // 5-8. urutan pass bahan (mirror Delphi 2257-2273)
    await pass(1);
    huStatus('Proses Hitung HPP');
    await jalankan('kemasan');

    await pass(2);
    await jalankan('kemasan');

    await pass(2);
    await pass(1);

    // 9.
    huStatus('Inisialisasi 2');
    await pass(100);

    // 10-11.
    await stok();
    huStatus('Inisialisasi Stock');
    await jalankan('rpqnt0');

    // 12.
    await akhir();

    // 13. hanya Semua Barang
    if (p.mode === 'semua') {
      huStatus('Inisialisasi temp . . .');
      huProgress(100);
      let fix = await daftar('fixbrg');
      await jalankan('fix', fix, 'Inisialisasi temp . . .');
    }

    // 14.
    await stok();
    huStatus('Inisialisasi Stock');
    await jalankan('rpqnt0');
    huStatus('Proses Akhir bulan.');
    await akhir();

    // 15.
    await huLepasToken();
    huAkhir(true, 'Proses hitung harga pokok selesai. (' + huDurasi() + ')');
    alertify.success('Proses hitung harga pokok selesai');
    huMuatMinus('proses');
  } catch (e) {
    await huGagal(e);
  }
}

// Lepas run-lock di server; galat diabaikan (best-effort).
async function huLepasToken () {
  if (!huToken) return;
  let t = huToken;
  huToken = '';
  let res = null;
  try {
    res = await kirim(HU_URL.selesai, { token: t });
  } catch (e) { /* abaikan */ }

  // Jaring pengaman trigger: beri tahu bila ada trigger yang dinyalakan kembali / belum bisa dipulihkan.
  if (res && Array.isArray(res.triggerDipulihkan) && res.triggerDipulihkan.length) {
    alertify.warning('Trigger dinyalakan kembali: ' + res.triggerDipulihkan.join(', '), 0);
  }
  if (res && res.triggerGagal) {
    alertify.warning('Trigger belum dapat dipulihkan, akan dipulihkan saat proses berikutnya', 0);
  }
}

async function huGagal (e) {
  let pesan = (e && e.message) ? e.message : 'Terjadi kesalahan';

  // Konsistensi gagal: server sudah melepas lock sendiri (tidak ada token).
  if (e && e.res && e.res.konsistensi) {
    huAkhir(false, 'Gagal: data tidak konsisten');
    alertify.alert('Hitung Ulang HPP', pesan.replace(/\n/g, '<br>'));
    return;
  }

  await huLepasToken();
  huAkhir(false, 'Gagal: ' + pesan);
  alertify.error(pesan);
}

// ---------------------------------------------------------------- Cek Stock Minus

function huCekStockMinus () {
  let p = huBacaForm(false);
  if (!p) return;

  var dlg = alertify.confirm('Cek Stock Minus', `Cek Stock Minus periode ${p.bulan} / ${p.tahun}?`, function () {
    huJalankanCekMinus(p);
  }, function () {}).set('labels', { ok: 'Proses', cancel: 'Batal' });
  dlg.elements.root.classList.add('ajs-app-buttons', 'is-success');
}

async function huJalankanCekMinus (p) {
  huParam = p;
  huToken = '';
  huSetProses(true);
  huMulaiTampilan();
  huStatus('Cek Stock Minus');

  try {
    let m = await kirim(HU_URL.cekMinusMulai, { bulan: p.bulan, tahun: p.tahun });
    huToken = m.token;
    let hari = Number(m.hari) || 0;
    let gudang = m.gudang || [];

    for (let d = 1; d <= hari; d++) {
      huStatus('Cek Stock Minus tanggal ' + d);
      await kirim(HU_URL.cekMinus, { bulan: p.bulan, tahun: p.tahun, token: huToken, hari: d, gudang: gudang });
      huProgress(d / hari * 100);
    }

    await huLepasToken();
    huAkhir(true, 'Cek Stock Minus selesai. (' + huDurasi() + ')');
    alertify.success('Cek Stock Minus selesai');
    huMuatMinus('cek');
  } catch (e) {
    await huGagal(e);
  }
}

// ---------------------------------------------------------------- Grid Stock Minus

function huMuatMinus (sumber) {
  $('#hu_minus_info').text(sumber === 'cek' ? 'Hasil Cek Stock Minus' : 'Hasil proses terakhir');

  $.ajax({
    url: HU_URL.stockMinus,
    type: 'get',
    data: { sumber: sumber, bulan: Number($('#hu_bulan').val()) || 1, tahun: Number($('#hu_tahun').val()) || 2000 },
    success: function (res) {
      if (!res || res.success !== true) {
        huRenderMinus([], (res && res.message) || 'Gagal memuat data');
        return;
      }
      huRenderMinus(res.rows || []);
    },
    error: function (xhr) {
      huRenderMinus([], xhr.responseJSON?.message || 'Gagal memuat data');
    }
  });
}

function huRenderMinus (rows, pesan) {
  huRows = rows;
  let $body = $('#hu_minus_body').empty();

  if (!rows.length) {
    $('<tr>').append($('<td colspan="3" class="text-center text-muted">').text(pesan || 'Tidak ada stock minus')).appendTo($body);
    return;
  }

  rows.forEach(function (r, i) {
    $('<tr>')
      .append($('<td class="text-center">').text(i + 1))
      .append($('<td>').text(r.KodeGdg || ''))
      .append($('<td>').text(r.KodeBrg || ''))
      .appendTo($body);
  });
}

// Excel lewat ReportExport (public/js/report-export.js, butuh public/js/exceljs.min.js).
function huExportMinus () {
  if (!huRows.length) {
    alertify.warning('Tidak ada data untuk di-export');
    return;
  }
  let data = [['No', 'Kode Gdg', 'Kode Barang']];
  huRows.forEach(function (r, i) { data.push([i + 1, r.KodeGdg || '', r.KodeBrg || '']); });
  ReportExport.fromRows(data, 'Excel', { customName: 'Stock Minus', sheetName: 'Stock Minus' });
}

// ---------------------------------------------------------------- Browse / lookup barang

let huBrowseTarget = 'awal';
let huBrowseSeq = 0;

function huBukaBrowse (target, filter) {
  huBrowseTarget = target;
  $('#hu_browse_filter').val(filter || '');
  $('#hu_browse_body').empty();
  $('#hu_browse_info').text('');
  $('#hu_browse_modal').modal('show');
  huCariBarang();
}

function huCariBarang () {
  let seq = ++huBrowseSeq;
  $('#hu_browse_info').text('Memuat...');

  $.ajax({
    url: HU_URL.browseBarang,
    type: 'get',
    data: { filter: $('#hu_browse_filter').val().trim() },
    success: function (res) {
      if (seq !== huBrowseSeq) return;     // respons basi (ada pencarian yang lebih baru)
      let table = (res && res.table) ? res.table : [];
      let $body = $('#hu_browse_body').empty();

      table.slice(0, HU_BROWSE_MAX_ROWS).forEach(function (r) {
        let kode = String(r.KODEBRG || '').trim();
        $('<tr>')
          .append($('<td>').text(kode))
          .append($('<td>').text(r.NAMABRG || ''))
          .on('click', function () { huPilihBarang(kode); })
          .appendTo($body);
      });

      if (!table.length) {
        $('#hu_browse_info').text('Tidak ada barang yang cocok');
      } else if (table.length > HU_BROWSE_MAX_ROWS) {
        $('#hu_browse_info').text(`Menampilkan ${HU_BROWSE_MAX_ROWS} dari ${table.length} barang, persempit pencarian.`);
      } else {
        $('#hu_browse_info').text(table.length + ' barang');
      }
    },
    error: function (xhr) {
      if (seq !== huBrowseSeq) return;
      $('#hu_browse_info').text(xhr.responseJSON?.message || 'Terjadi kesalahan, silakan refresh browser');
    }
  });
}

function huPilihBarang (kode) {
  $('#hu_' + huBrowseTarget).val(kode);
  $('#hu_browse_modal').modal('hide');
}

// Enter di kolom awal/akhir (Delphi AwalKeyDown 2520-2540): kosong -> browse;
// ada isi -> validasi kode; ketemu = pakai (KODEBRG baku), tidak ketemu -> browse dengan teks itu sebagai filter.
function huEnterBarang (target) {
  let $in = $('#hu_' + target);
  let kode = $in.val().trim();

  if (!kode) {
    huBukaBrowse(target, '');
    return;
  }

  $.ajax({
    url: HU_URL.loadBarang,
    type: 'get',
    data: { kode: kode },
    success: function (rows) {
      if (Array.isArray(rows) && rows.length > 0) {
        $in.val(String(rows[0].KODEBRG || kode).trim());
        if (target === 'awal') $('#hu_akhir').trigger('focus');
      } else {
        huBukaBrowse(target, kode);
      }
    },
    error: function () {
      huBukaBrowse(target, kode);
    }
  });
}

</script>
@endsection

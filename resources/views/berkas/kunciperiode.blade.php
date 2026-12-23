@extends('newmasterTest')
@section('buttons')

@endsection
@section('page-title', 'Kunci Periode')
@section('content')



  {{-- <div class="sp-breadcrumb">
    <span>Beranda</span>
    <span class="sp-sep">›</span>
    <span>Utilitas</span>
    <span class="sp-sep">›</span>
    <span class="sp-crumb-active">Kunci Periode</span>
  </div> --}}

  {{-- Judul sekarang di bar atas (page-title) layout newmasterTest.
  <div class="sp-page-head">
    <div>
      <h1>Kunci Periode</h1>
    </div>
  </div> --}}

<div id="contentContainer" class="container-fluid">

  <input type="hidden" name="_token" id="_token" value="{!! csrf_token() !!}" />

  <div class="kp-wrap">
    <div class="kp-card">

      <div class="kp-header">
        <div class="kp-header-icon">
          <i class="bi bi-lock-fill"></i>
        </div>
        <div>
          <div class="kp-header-title">Kunci Periode</div>
          <div class="kp-header-subtitle">Ketik Tahun, centang bulan yang dikunci, lalu klik Simpan</div>
        </div>
      </div>

      <div class="kp-body" id="formBsGrid">

        <div class="bs-form bs-form-1 kp-tahun-row">
          <label for="input_tahun">Tahun</label>
          <div class="input-group kp-tahun-group">
            <div class="input-group-prepend">
              <button type="button" class="btn btn-chip-biru" title="Tahun sebelumnya" onclick="geserTahun(-1)"><i class="bi bi-chevron-left"></i></button>
            </div>
            <input type="text" id="input_tahun" class="form-control text-center" value="{{ date('Y') }}" maxlength="4" inputmode="numeric" onchange="kpGantiTahun()">
            <div class="input-group-append">
              <button type="button" class="btn btn-chip-biru" title="Tahun berikutnya" onclick="geserTahun(1)"><i class="bi bi-chevron-right"></i></button>
            </div>
          </div>
        </div>

        <div class="kp-month-list kp-month-list-cols">
          <div class="kp-month-col">
            <label class="kp-month-item">
              <input type="checkbox" id="bulan_1" value="1" onchange="kpTandaiUbah()">
              <span>Januari</span>
            </label>
            <label class="kp-month-item">
              <input type="checkbox" id="bulan_2" value="2" onchange="kpTandaiUbah()">
              <span>Februari</span>
            </label>
            <label class="kp-month-item">
              <input type="checkbox" id="bulan_3" value="3" onchange="kpTandaiUbah()">
              <span>Maret</span>
            </label>
            <label class="kp-month-item">
              <input type="checkbox" id="bulan_4" value="4" onchange="kpTandaiUbah()">
              <span>April</span>
            </label>
            <label class="kp-month-item">
              <input type="checkbox" id="bulan_5" value="5" onchange="kpTandaiUbah()">
              <span>Mei</span>
            </label>
            <label class="kp-month-item">
              <input type="checkbox" id="bulan_6" value="6" onchange="kpTandaiUbah()">
              <span>Juni</span>
            </label>
          </div>

          <div class="kp-month-col">
            <label class="kp-month-item">
              <input type="checkbox" id="bulan_7" value="7" onchange="kpTandaiUbah()">
              <span>Juli</span>
            </label>
            <label class="kp-month-item">
              <input type="checkbox" id="bulan_8" value="8" onchange="kpTandaiUbah()">
              <span>Agustus</span>
            </label>
            <label class="kp-month-item">
              <input type="checkbox" id="bulan_9" value="9" onchange="kpTandaiUbah()">
              <span>September</span>
            </label>
            <label class="kp-month-item">
              <input type="checkbox" id="bulan_10" value="10" onchange="kpTandaiUbah()">
              <span>Oktober</span>
            </label>
            <label class="kp-month-item">
              <input type="checkbox" id="bulan_11" value="11" onchange="kpTandaiUbah()">
              <span>November</span>
            </label>
            <label class="kp-month-item">
              <input type="checkbox" id="bulan_12" value="12" onchange="kpTandaiUbah()">
              <span>Desember</span>
            </label>
          </div>
        </div>

        <div class="kp-pilih-semua">
          <button type="button" class="kp-link-btn" onclick="kpCentangSemua(true)">Centang semua</button>
          <span class="kp-sep">·</span>
          <button type="button" class="kp-link-btn" onclick="kpCentangSemua(false)">Kosongkan</button>
        </div>

        <div class="kp-footer">
          <span class="kp-status" id="kpStatus"></span>
          <button type="button" class="kp-batal-btn" id="kpBtnBatal" onclick="kpBatal()" disabled>
            <i class="bi bi-arrow-counterclockwise"></i> Batal
          </button>
          <button type="button" class="kp-ok-btn" id="kpBtnSimpan" onclick="kpSimpan()" disabled>
            <i class="bi bi-check-lg"></i> Simpan
          </button>
        </div>

      </div>

    </div>
  </div>

</div>

@endsection

@section('css')
{{-- Isian memakai #formBsGrid .bs-form seperti form menu master/purchasing (bs-form-1 ada di master-list.css). --}}
<link rel="stylesheet" href="{!! URL::asset('css/master-list.css') !!}?v={{ @filemtime(base_path('public/css/master-list.css')) ?: '1' }}">
<style>
  .kp-wrap {
    display: flex;
    justify-content: center;
    padding: 30px 0;
  }

  .kp-card {
    width: 100%;
    max-width: 520px;
    background: #fff;
    border-radius: 10px;
    box-shadow: 0 4px 18px rgba(0,0,0,0.08);
    overflow: hidden;
    border: 1px solid rgba(0,0,0,0.06);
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
    padding: 20px 22px 22px;
  }

  /* Baris Tahun memakai #formBsGrid .bs-form (master-list.css); tombol geser tahun
     menempel di kiri-kanan input seperti tombol browse di form master. */
  .kp-tahun-row {
    margin-bottom: 16px;
  }

  .kp-tahun-group {
    max-width: 200px;
  }

  .kp-month-list.is-memuat {
    opacity: .55;
    pointer-events: none;
  }

  .kp-month-list {
    background: #fbfbfb;
    border: 1px solid #e9e9e9;
    border-radius: 8px;
    padding: 6px 4px;
    margin-bottom: 20px;
  }

  .kp-month-list-cols {
    display: flex;
    gap: 4px;
  }

  .kp-month-col {
    flex: 1;
    min-width: 0;
  }

  .kp-month-col:first-child {
    border-right: 1px solid #e9e9e9;
  }

  .kp-month-item {
    display: flex;
    align-items: center;
    gap: 10px;
    padding: 7px 12px;
    cursor: pointer;
    font-size: 14px;
    color: #333;
    border-radius: 6px;
    transition: background 0.12s ease;
  }

  .kp-month-item:hover {
    background: #eef4ff;
  }

  .kp-month-item input[type="checkbox"] {
    width: 16px;
    height: 16px;
    accent-color: #2563eb;
    cursor: pointer;
  }

  .kp-footer {
    display: flex;
    justify-content: flex-end;
    align-items: center;
    gap: 8px;
  }

  /* Penanda perubahan belum disimpan. */
  .kp-status {
    margin-right: auto;
    font-size: 12.5px;
    font-weight: 600;
    color: #b45309;
  }

  .kp-pilih-semua {
    margin: -12px 0 16px;
    font-size: 12.5px;
  }
  .kp-link-btn {
    background: none;
    border: none;
    padding: 0;
    color: #2563eb;
    font-weight: 600;
    cursor: pointer;
  }
  .kp-link-btn:hover { text-decoration: underline; }
  .kp-sep { color: #94a3b8; margin: 0 6px; }

  .kp-batal-btn {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    background: #fff;
    color: #475569;
    border: 1px solid #e2e8f0;
    padding: 7px 16px;
    border-radius: 8px;
    font-weight: 600;
    font-size: 13px;
    cursor: pointer;
  }
  .kp-batal-btn:hover { background: #f8fafc; }

  .kp-ok-btn:disabled,
  .kp-batal-btn:disabled {
    opacity: .5;
    cursor: not-allowed;
  }

  /* Tombol soft seperti tombol utama memorialkoreksi (.btn-dpp-utama). */
  .kp-ok-btn {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    background: #e8edff;
    color: #2563eb;
    border: 1px solid #cfdcff;
    padding: 7px 18px;
    border-radius: 8px;
    font-weight: 600;
    font-size: 13px;
    cursor: pointer;
    transition: background 0.12s ease;
  }

  .kp-ok-btn:hover {
    background: #dce6ff;
    color: #1d4ed8;
  }
</style>
@endsection

@section('js')
<script type="text/javascript">

// Berkas > Kunci Periode. Sejak 2026-12-23 centangan TIDAK langsung tersimpan: user mengubah
// centangan lalu klik Simpan (kunciperiodesimpan = hapus + isi ulang DBLOCKPERIODE tahun itu).
// Ganti tahun saat ada perubahan belum disimpan -> konfirmasi Simpan / Buang.

// Tahun yang daftar bulannya sedang tampil, dan bulan terkunci yang TERSIMPAN di DB untuk tahun itu.
let tahunTampil = ''
let bulanTersimpan = []

function tahunValid (tahun) {
  return /^\d{4}$/.test(tahun) && Number(tahun) >= 1900 && Number(tahun) <= 2999
}

function kpBulanDicentang () {
  let hasil = []
  for (let i = 1; i <= 12; i++) {
    if (document.getElementById(`bulan_${i}`).checked) { hasil.push(i) }
  }
  return hasil
}

function kpAdaPerubahan () {
  if (!tahunTampil) { return false }
  return kpBulanDicentang().join(',') !== bulanTersimpan.slice().sort((a, b) => a - b).join(',')
}

// Perbarui tombol & penanda "belum disimpan" setiap centangan berubah.
function kpTandaiUbah () {
  let ubah = kpAdaPerubahan()
  $('#kpBtnSimpan, #kpBtnBatal').prop('disabled', !ubah)
  $('#kpStatus').text(ubah ? 'Perubahan tahun ' + tahunTampil + ' belum disimpan' : '')
}

function kpCentangSemua (centang) {
  if (!tahunTampil) { return }
  for (let i = 1; i <= 12; i++) { document.getElementById(`bulan_${i}`).checked = centang }
  kpTandaiUbah()
}

function kpTampilkanCentang (daftarBulan) {
  for (let i = 1; i <= 12; i++) {
    document.getElementById(`bulan_${i}`).checked = daftarBulan.indexOf(i) !== -1
  }
  kpTandaiUbah()
}

// Batal: kembalikan centangan ke yang tersimpan.
function kpBatal () {
  kpTampilkanCentang(bulanTersimpan)
}

// Muat bulan terkunci tahun di kotak Tahun dari DBLOCKPERIODE.
function loadKunciPeriode () {
  let tahun = String($("#input_tahun").val()).trim();

  if (!tahunValid(tahun)) {
    alertify.warning("Tahun harus diisi 4 angka, mis. " + new Date().getFullYear());
    if (tahunTampil) { $("#input_tahun").val(tahunTampil) }
    return;
  }
  $("#input_tahun").val(tahun)

  let daftar = document.querySelector('.kp-month-list')
  daftar.classList.add('is-memuat')

  $.ajax({
    url: "{!! url('kunciperiodeload') !!}",
    type: "get",
    data: { tahun },
    success: function (res) {
      if (!Array.isArray(res)) {
        alertify.error('Sesi login habis atau server tidak merespons dengan benar. Silakan muat ulang halaman.')
        return
      }
      tahunTampil = tahun
      bulanTersimpan = res.map(Number).filter((b) => b >= 1 && b <= 12)
      kpTampilkanCentang(bulanTersimpan)
    },
    error: function (err) {
      console.log(err);
      alertify.warning('Gagal memuat kunci periode, silakan refresh browser');
      if (tahunTampil) { $("#input_tahun").val(tahunTampil) }
    },
    complete: function () {
      daftar.classList.remove('is-memuat')
    }
  });
}

// Simpan centangan tahun yang tampil. _lanjut (opsional) dipanggil setelah berhasil tersimpan.
function kpSimpan (_lanjut) {
  if (!tahunTampil) { return }
  let tahun = tahunTampil
  let bulan = kpBulanDicentang()

  $('#kpBtnSimpan, #kpBtnBatal').prop('disabled', true)

  $.ajax({
    url: "{!! url('kunciperiodesimpan') !!}",
    type: "post",
    data: { _token: $("#_token").val(), tahun, bulan },
    success: function (res) {
      if (!res || typeof res !== 'object') {
        alertify.error('Sesi login habis atau server tidak merespons dengan benar. Silakan muat ulang halaman.')
        kpTandaiUbah()
        return
      }
      if (!Number(res.status)) {
        alertify.warning(res.pesan || 'Kunci periode gagal disimpan')
        kpTandaiUbah()
        return
      }
      bulanTersimpan = (res.bulan || bulan).map(Number)
      kpTandaiUbah()
      alertify.success('Kunci periode tahun ' + tahun + ' telah disimpan')
      if (typeof _lanjut === 'function') { _lanjut() }
    },
    error: function (err) {
      console.log(err)
      alertify.warning('Terjadi kesalahan, kunci periode belum tersimpan')
      kpTandaiUbah()
    }
  });
}

// Ganti tahun (ketik / tombol panah). Ada perubahan belum disimpan -> tanya dulu.
function kpGantiTahun () {
  let tahunBaru = String($("#input_tahun").val()).trim()
  if (tahunBaru === tahunTampil) { return }

  if (!kpAdaPerubahan()) {
    loadKunciPeriode()
    return
  }

  let tahunLama = tahunTampil
  $("#input_tahun").val(tahunLama) // tetap di tahun lama sampai user memilih

  alertify.confirm(
    'Perubahan belum disimpan',
    'Centangan tahun <b>' + tahunLama + '</b> belum disimpan. Simpan dulu sebelum pindah ke tahun <b>' + tahunBaru + '</b>?',
    function () {
      kpSimpan(function () {
        $("#input_tahun").val(tahunBaru)
        loadKunciPeriode()
      })
    },
    function () {
      $("#input_tahun").val(tahunBaru)
      loadKunciPeriode()
    }
  ).set({ labels: { ok: 'Simpan', cancel: 'Buang' }, closable: false })
}

function geserTahun (arah) {
  let tahun = String($("#input_tahun").val()).trim()
  if (!tahunValid(tahun)) { tahun = tahunTampil || String(new Date().getFullYear()) }
  $("#input_tahun").val(Number(tahun) + arah)
  kpGantiTahun()
}

// Enter di kotak Tahun = muat tahun itu.
$(document).on('keydown', '#input_tahun', function (e) {
  if (e.key === 'Enter') { e.preventDefault(); kpGantiTahun() }
})

// Peringatan browser bila halaman ditutup/pindah menu saat ada perubahan belum disimpan.
window.addEventListener('beforeunload', function (e) {
  if (kpAdaPerubahan()) { e.preventDefault(); e.returnValue = '' }
})

$(document).ready(function () {
  loadKunciPeriode();
})

</script>
@endsection

@extends('newmasterTest')
@section('page-title', 'Amortisasi')

@section('css')
{{-- Gaya toolbar (po-toolbar, po-filter-wrap, po-search-inp) - sama seperti Bon Sementara. --}}
<link rel="stylesheet" href="{!! URL::asset('css/po-table-header.css') !!}?v={{ @filemtime(base_path('public/css/po-table-header.css')) ?: '1' }}">
<link rel="stylesheet" href="{!! URL::asset('css/scrollbar-autohide.css') !!}?v={{ @filemtime(base_path('public/css/scrollbar-autohide.css')) ?: '1' }}">
{{-- Modal pemilih COA (#modalPerkiraan) disamakan dengan modal pemilih menu Kas -- lihat public/css/picker-kas.css. --}}
<link rel="stylesheet" href="{!! URL::asset('css/picker-kas.css') !!}?v={{ @filemtime(base_path('public/css/picker-kas.css')) ?: '1' }}">

<style>
#content { padding-top: 12px; }

/* Rule .card global layout newmasterTest (menu beranda) dinetralkan - sama seperti bonsementara. */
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
  border-color: var(--border, #e5e7eb) !important;
}

.custom-tabs {
  display: inline-flex;
  align-items: center;
  gap: 2px;
  background-color: #f1f3f5;
  border-radius: 20px;
  padding: 3px;
}
.custom-tabs .nav-link {
  display: inline-block !important;
  padding: 5px 16px !important;
  font-size: 0.75rem !important;
  border: none;
  border-radius: 17px;
  color: #495057;
  background: transparent;
  font-weight: 600;
  transition: background-color 0.2s ease, color 0.2s ease, box-shadow 0.2s ease;
}
.custom-tabs .nav-link:hover { background: transparent; color: #007bff; }
.custom-tabs .nav-link.active {
  background: #007bff;
  color: #fff;
  box-shadow: 0 2px 6px rgba(0, 123, 255, .35);
}
.tab-card {
  display: block !important;
  padding: 0 !important;
  border: none !important;
  margin-bottom: 6px !important;
}
.tab-card .card-body { padding: 5px 10px !important; }

.po-table-wrap table.dataTable thead th,
.po-table-wrap table.dataTable tbody td { white-space: nowrap; }

#tabel, #tabel2, #tabel3 { min-width: 100%; }

/* ---------- Kolom Aksi - tombol kecil warna pastel ---------- */
#tabel td:first-child, #tabel2 td:first-child, #tabel3 td:first-child { vertical-align: middle; }
.po-aksi-wrap { display: flex; gap: 4px; justify-content: center; align-items: center; }
#tabel td:first-child .btn,
#tabel2 td:first-child .btn,
#tabel3 td:first-child .btn {
  width: 30px;
  height: 30px;
  padding: 0;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  border-radius: 7px;
  font-size: 13px;
  border: 1px solid transparent;
  box-shadow: none;
  transition: all .12s ease;
}
#tabel td:first-child .btn:hover,
#tabel2 td:first-child .btn:hover,
#tabel3 td:first-child .btn:hover { filter: brightness(0.97); transform: translateY(-1px); }
#tabel td:first-child .btn-success, #tabel2 td:first-child .btn-success, #tabel3 td:first-child .btn-success { color: #16a34a; border-color: #cdebd7; background: #e7f7ed; }
#tabel td:first-child .btn-danger,  #tabel2 td:first-child .btn-danger,  #tabel3 td:first-child .btn-danger  { color: #dc2626; border-color: #f7cfcf; background: #fdeaea; }
/* Tombol Nonaktifkan (amber) / Aktifkan (biru) di tab Master. */
#tabel3 td:first-child .btn-am-jeda  { color: #b45309; border-color: #fde3b3; background: #fff4e0; }
#tabel3 td:first-child .btn-am-aktif { color: #2563eb; border-color: #cfdcff; background: #e8edff; }
/* Tombol lihat rincian (baris master yang sudah diproses) di tab Jadwal. */
#tabel2 td:first-child .btn-am-lihat { color: #2563eb; border-color: #cfdcff; background: #e8edff; }

/* Baris tabel pemilih COA bisa diklik (sama seperti girodibuka). */
.pick-row { cursor: pointer; }
.pick-row:hover { background-color: #f5f3ff !important; }

/* ---------- Badge status jadwal ---------- */
.am-badge {
  display: inline-block;
  padding: 2px 10px;
  border-radius: 10px;
  font-size: 11.5px;
  font-weight: 600;
}
.am-badge-0 { background: #fff4e0; color: #b45309; }
.am-badge-1 { background: #e7f7ed; color: #16a34a; }
.am-badge-2 { background: #f1f3f5; color: #6b7280; }

.btn-dpp-utama {
  height: 36px;
  border-radius: 8px;
  font-size: 0.78rem;
  font-weight: 600;
  padding: 0 16px;
  background-color: #e8edff;
  border: 1px solid #cfdcff;
  color: #2563eb;
  box-shadow: none;
}
.btn-dpp-utama:hover,
.btn-dpp-utama:focus { background-color: #dce6ff; border-color: #b9c9ff; color: #1d4ed8; }

.modal-footer .btn-primary {
  background-color: #e8edff;
  border-color: #cfdcff;
  color: #2563eb;
  border-radius: 8px !important;
  text-transform: none !important;
  box-shadow: none;
}
.modal-footer .btn-primary:hover { background-color: #dce6ff; border-color: #b9c9ff; color: #1d4ed8; }
.modal-footer .btn-secondary {
  background-color: #f1f3f5;
  border-color: #dee2e6;
  color: #495057;
  border-radius: 8px !important;
  text-transform: none !important;
  box-shadow: none;
}
.modal-footer .btn-danger {
  background-color: #fdeaea;
  border-color: #f7cfcf;
  color: #dc2626;
  border-radius: 8px !important;
  text-transform: none !important;
  box-shadow: none;
}

/* ---------- Form Tambah / Koreksi ---------- */
/* Dipakai bersama oleh #form (Daftar), #formMaster dan #modalEksekusiMaster. */
:is(#form, #formMaster, #modalEksekusiMaster, #modalEksekusiBulan) .modal-content { border: none; border-radius: var(--rt-radius, 12px); }
:is(#form, #formMaster, #modalEksekusiMaster, #modalEksekusiBulan) .modal-header { padding: 16px 24px; border-bottom: 1px solid var(--rt-border-soft, #eef0f4); }
:is(#form, #formMaster, #modalEksekusiMaster, #modalEksekusiBulan) .modal-body   { padding: 20px 24px; }
:is(#form, #formMaster, #modalEksekusiMaster, #modalEksekusiBulan) .modal-footer { padding: 14px 24px 18px; border-top: 1px solid var(--rt-border-soft, #eef0f4); }

:is(#form, #formMaster, #modalEksekusiMaster, #modalEksekusiBulan) .am-form {
  display: grid;
  grid-template-columns: 96px minmax(0, 1fr) 56px minmax(0, 1fr);
  gap: 14px 12px;
  align-items: center;
}
/* Input yang membentang dari kolom input pertama sampai tepi kanan. */
:is(#form, #formMaster, #modalEksekusiMaster, #modalEksekusiBulan) .am-form .am-full { grid-column: 2 / -1; }
:is(#form, #formMaster, #modalEksekusiMaster, #modalEksekusiBulan) .am-form label {
  margin-bottom: 0;
  font-size: 11.5px;
  letter-spacing: .04em;
  color: var(--rt-ink-soft, #6B7180);
  white-space: nowrap;
}
:is(#form, #formMaster, #modalEksekusiMaster, #modalEksekusiBulan) .form-control {
  height: 38px;
  border-radius: 8px;
  border: 1px solid var(--rt-border, #E7E8F0);
  font-size: 13.5px;
  box-shadow: none;
}
:is(#form, #formMaster, #modalEksekusiMaster, #modalEksekusiBulan) .form-control:disabled {
  background-color: #f1f3f5;
  border-color: #e3e6ea;
  color: #8A8F9C;
}

/* Baris COA: [kode (disabled)] [cari] [kosongkan] [nama (disabled)]. */
.am-coa { display: flex; align-items: center; gap: 6px; }
.am-coa .am-coa-kode { flex: 0 0 110px; width: 110px; }
.am-coa .am-coa-nama { flex: 1 1 auto; min-width: 0; }
.am-coa .btn {
  flex: 0 0 auto;
  width: 38px;
  height: 38px;
  padding: 0;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  border-radius: 8px;
  box-shadow: none;
}
/* newmaster.css (tempat .btn-chip-biru didefinisikan) tidak dimuat layout newmasterTest. */
.am-coa .btn-chip-biru { background-color: #e8edff; border: 1px solid #cfdcff; color: #2563eb; }
.am-coa .btn-chip-biru:hover,
.am-coa .btn-chip-biru:focus { background-color: #dce6ff; border-color: #b9c9ff; color: #1d4ed8; }
.am-coa .am-coa-hapus {
  width: 28px;
  background: transparent;
  border: 1px solid transparent;
  color: #9aa0ad;
  font-size: 11px;
}
.am-coa .am-coa-hapus:hover { color: #dc2626; background: #fdeaea; }

/* ---------- Tabel rincian COA: #ms_detail (form master) dan #ek_detail (modal eksekusi / rincian) ---------- */
.am-lines-judul {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 8px;
  margin: 18px 0 6px;
  font-size: 11.5px;
  font-weight: 700;
  letter-spacing: .04em;
  color: var(--rt-ink-soft, #6B7180);
  text-transform: uppercase;
}
.am-lines-scroll { overflow-x: auto; border: 1px solid #eef0f4; border-radius: 8px; }
.am-lines { width: 100%; margin: 0; font-size: 12.5px; border-collapse: collapse; }
.am-lines th, .am-lines td { padding: 6px 8px; border-bottom: 1px solid #f1f3f5; vertical-align: middle; white-space: nowrap; }
.am-lines thead th { background: #f8f9fb; font-size: 11.5px; color: var(--rt-ink-soft, #6B7180); }
.am-lines tfoot th, .am-lines tfoot td { background: #f8f9fb; font-weight: 700; border-bottom: none; }
#ms_detail { min-width: 1040px; }
#ek_detail { min-width: 600px; }
#ek_detail td { white-space: normal; }
#eb_detail { min-width: 700px; }
#eb_detail td { white-space: normal; }
#modalEksekusiBulan .am-lines-scroll { max-height: 50vh; overflow: auto; }
#eb_detail thead th { position: sticky; top: 0; }
:is(#formMaster, #modalEksekusiMaster) .am-lines .form-control {
  width: 100%;
  height: 34px;
  padding: 4px 8px;
  font-size: 13px;
}
#ms_detail .ln-nilaidebet, #ms_detail .ln-nilaikredit, #ek_detail .form-control { min-width: 130px; }
#ms_detail .ln-ket { min-width: 160px; }
#ms_detail .am-coa { min-width: 290px; }
#formMaster .am-lines .am-coa .am-coa-kode { flex: 0 0 90px; width: 90px; }
.am-lines .am-coa .btn { width: 32px; height: 34px; }
.am-lines .am-coa .am-coa-hapus { width: 24px; }
.am-lines .am-baris-hapus {
  width: 30px;
  height: 30px;
  padding: 0;
  border: 1px solid transparent;
  border-radius: 7px;
  background: transparent;
  color: #9aa0ad;
  font-size: 13px;
  box-shadow: none;
}
.am-lines .am-baris-hapus:hover { color: #dc2626; background: #fdeaea; }

.am-catatan { margin-top: -8px; font-size: 11.5px; color: #8A8F9C; }

#amPreviewWrap { margin-top: 18px; }
#amPreviewWrap .am-preview-judul {
  font-size: 11.5px;
  font-weight: 700;
  letter-spacing: .04em;
  color: var(--rt-ink-soft, #6B7180);
  text-transform: uppercase;
  margin-bottom: 6px;
}
#amPreviewScroll {
  max-height: 220px;
  overflow: auto;
  border: 1px solid #eef0f4;
  border-radius: 8px;
}
#amPreview { width: 100%; font-size: 12.5px; margin: 0; }
#amPreview th, #amPreview td { padding: 4px 10px; border-bottom: 1px solid #f1f3f5; }
#amPreview thead th { position: sticky; top: 0; background: #f8f9fb; }

@media (max-width: 575.98px) {
  :is(#form, #formMaster, #modalEksekusiMaster, #modalEksekusiBulan) .am-form { grid-template-columns: 1fr; gap: 4px 0; }
  :is(#form, #formMaster, #modalEksekusiMaster, #modalEksekusiBulan) .am-form label { margin-top: 8px; }
  :is(#form, #formMaster, #modalEksekusiMaster, #modalEksekusiBulan) .am-form .am-full { grid-column: 1 / -1; }
  .am-catatan { grid-column: 1 / -1; margin-top: 0; }
}
</style>
@endsection


@section('content')

<div id="page1" class="container-fluid mainpage">
<div class="container-fluid">

  <input type="hidden" id="akses_istambah" value="{{ (int) $akses->ISTAMBAH }}" />
  <input type="hidden" id="akses_iskoreksi" value="{{ (int) $akses->ISKOREKSI }}" />
  <input type="hidden" id="akses_ishapus" value="{{ (int) $akses->ISHAPUS }}" />
  <input type="hidden" id="akses_isotorisasi1" value="{{ (int) $akses->IsOtorisasi1 }}" />
  <input type="hidden" id="akses_isbatal" value="{{ (int) $akses->IsBatal }}" />

  <input type="hidden" name="_token" id="_token" value="{!! csrf_token() !!}" />

  <div class="card mb-3 tab-card">
    <div class="card-body">
      <div class="nav nav-tabs border-0 custom-tabs" id="nav-tab" role="tablist">
        <a class="nav-item nav-link active" id="nav-daftar-tab" data-toggle="tab" href="#tabDaftar" role="tab" aria-controls="tabDaftar" aria-selected="true">
          Daftar Amortisasi
        </a>
        <a class="nav-item nav-link" id="nav-jadwal-tab" data-toggle="tab" href="#tabJadwal" role="tab" aria-controls="tabJadwal" aria-selected="false">
          Jadwal Amortisasi
        </a>
        <a class="nav-item nav-link" id="nav-master-tab" data-toggle="tab" href="#tabMaster" role="tab" aria-controls="tabMaster" aria-selected="false">
          Master Amortisasi
        </a>
      </div>
    </div>
  </div>

  <div class="card">
    <div class="card-body" style="padding:0;">
      <div class="tab-content">

        {{-- ===== Tab 1: header DBAMORTISASI, difilter DBAMORTISASI.Tanggal ===== --}}
        <div class="tab-pane fade show active" id="tabDaftar" role="tabpanel" aria-labelledby="nav-daftar-tab">
          <div class="po-toolbar">
            <div class="po-filter-wrap">
              <label>Periode</label>
              <input type="date" class="po-filter-inp" id="amTglAwal" value="{{ $tglAwal }}">
              <span class="po-filter-sep">s/d</span>
              <input type="date" class="po-filter-inp" id="amTglAkhir" value="{{ $tglAkhir }}">
            </div>
            <input type="search" id="amSearch" class="po-search-inp" placeholder="Cari data">
            <div class="po-toolbar-act">
              @if ((int) $akses->ISTAMBAH === 1)
                <button type="button" class="btn btn-dpp-utama" onclick="buttonAdd()">Tambah</button>
              @endif
            </div>
          </div>

          <table id="tabel" class="data-table">
            <thead class="text-center">
              <tr>
                <th style="padding: 4px 12px;">Actions</th>
                <th style="padding: 4px 12px;">Kode</th>
                <th style="padding: 4px 12px;">Keterangan</th>
                <th style="padding: 4px 12px;">COA Debet</th>
                <th style="padding: 4px 12px;">COA Kredit</th>
                <th style="padding: 4px 12px;">Tanggal</th>
                <th style="padding: 4px 12px;">Nilai</th>
                <th style="padding: 4px 12px;">Tipe</th>
                <th style="padding: 4px 12px;">Metode</th>
                <th style="padding: 4px 12px;">Persen</th>
                <th style="padding: 4px 12px;">Lama</th>
                <th style="padding: 4px 12px;">Progres</th>
              </tr>
            </thead>
            <tbody id="tabel_data" class="text-left"></tbody>
          </table>
        </div>

        {{-- ===== Tab 2: jadwal DBAMORTISASIDET (semua status), difilter DBAMORTISASIDET.Tanggal ===== --}}
        <div class="tab-pane fade" id="tabJadwal" role="tabpanel" aria-labelledby="nav-jadwal-tab">
          <div class="po-toolbar">
            <div class="po-filter-wrap">
              <label>Periode</label>
              <input type="date" class="po-filter-inp" id="jdTglAwal" value="{{ $tglAwal }}">
              <span class="po-filter-sep">s/d</span>
              <input type="date" class="po-filter-inp" id="jdTglAkhir" value="{{ $tglAkhir }}">
            </div>
            <input type="search" id="jdSearch" class="po-search-inp" placeholder="Cari data">
            <div class="po-toolbar-act">
              @if ((int) $akses->IsOtorisasi1 === 1)
                <button type="button" class="btn btn-dpp-utama" id="buttonEksekusiBulan" onclick="buttonEksekusiBulan()">Eksekusi Bulan Ini</button>
              @endif
            </div>
          </div>

          <table id="tabel2" class="data-table">
            <thead class="text-center">
              <tr>
                <th style="padding: 4px 12px;">Actions</th>
                <th style="padding: 4px 12px;">Kode</th>
                <th style="padding: 4px 12px;">Keterangan</th>
                <th style="padding: 4px 12px;">Tanggal</th>
                <th style="padding: 4px 12px;">COA Debet</th>
                <th style="padding: 4px 12px;">Nilai Debet</th>
                <th style="padding: 4px 12px;">COA Kredit</th>
                <th style="padding: 4px 12px;">Nilai Kredit</th>
                <th style="padding: 4px 12px;">Sisa</th>
                <th style="padding: 4px 12px;">Status</th>
              </tr>
            </thead>
            <tbody id="tabel2_data" class="text-left"></tbody>
          </table>
        </div>

        {{-- ===== Tab 3: Master Amortisasi (DBMASTERAMORTISASI), tanpa filter periode ===== --}}
        <div class="tab-pane fade" id="tabMaster" role="tabpanel" aria-labelledby="nav-master-tab">
          <div class="po-toolbar">
            <input type="search" id="msSearch" class="po-search-inp" placeholder="Cari data">
            <div class="po-toolbar-act">
              @if ((int) $akses->ISTAMBAH === 1)
                <button type="button" class="btn btn-dpp-utama" onclick="buttonAddMaster()">Tambah</button>
              @endif
            </div>
          </div>

          <table id="tabel3" class="data-table">
            <thead class="text-center">
              <tr>
                <th style="padding: 4px 12px;">Actions</th>
                <th style="padding: 4px 12px;">Kode</th>
                <th style="padding: 4px 12px;">Keterangan</th>
                <th style="padding: 4px 12px;">Tanggal Awal</th>
                <th style="padding: 4px 12px;">Jumlah COA</th>
                <th style="padding: 4px 12px;">Total Debet</th>
                <th style="padding: 4px 12px;">Total Kredit</th>
                <th style="padding: 4px 12px;">Status</th>
                <th style="padding: 4px 12px;">Progres</th>
              </tr>
            </thead>
            <tbody id="tabel3_data" class="text-left"></tbody>
          </table>
        </div>

      </div>
    </div>
  </div>

</div>
</div>


<!-- ===== Modal Tambah / Koreksi ===== -->
<div class="modal fade" id="form" tabindex="-1" role="dialog" aria-hidden="true">
  <div class="modal-dialog modal-md modal-dialog-centered" role="document">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title" id="formJudul">Tambah Amortisasi</h5>
        <button type="button" class="close" data-dismiss="modal" aria-label="Close">
          <span aria-hidden="true">&times;</span>
        </button>
      </div>

      <div class="modal-body">
        <div class="am-form">
          <label for="input_kode" class="am-baris-kode">Kode</label>
          <input type="text" class="form-control am-full am-baris-kode" id="input_kode" disabled>

          <label for="input_keterangan">Keterangan</label>
          <input type="text" class="form-control am-full" id="input_keterangan" maxlength="50">

          <label>COA Debet</label>
          <div class="am-full am-coa">
            <input type="text" class="form-control am-coa-kode" id="input_coadebet" disabled>
            <button type="button" class="btn btn-chip-biru" title="Pilih COA Debet" onclick="amBukaPerkiraan('form', 'debet')"><i class="bi bi-search"></i></button>
            <button type="button" class="btn am-coa-hapus" title="Kosongkan COA Debet" onclick="amKosongkanCoa('form', 'debet')"><i class="bi bi-x-lg"></i></button>
            <input type="text" class="form-control am-coa-nama" id="input_namadebet" disabled>
          </div>

          <label>COA Kredit</label>
          <div class="am-full am-coa">
            <input type="text" class="form-control am-coa-kode" id="input_coakredit" disabled>
            <button type="button" class="btn btn-chip-biru" title="Pilih COA Kredit" onclick="amBukaPerkiraan('form', 'kredit')"><i class="bi bi-search"></i></button>
            <button type="button" class="btn am-coa-hapus" title="Kosongkan COA Kredit" onclick="amKosongkanCoa('form', 'kredit')"><i class="bi bi-x-lg"></i></button>
            <input type="text" class="form-control am-coa-nama" id="input_namakredit" disabled>
          </div>

          <label for="input_metode">Metode</label>
          <select class="form-control" id="input_metode">
            <option value="0">Garis Lurus</option>
            <option value="1">Saldo Menurun</option>
          </select>

          <label for="input_persen">Persen</label>
          <input type="text" inputmode="decimal" class="form-control text-right" id="input_persen" placeholder="% / tahun" autocomplete="off" disabled>

          <label for="input_nilai">Nilai</label>
          <input type="text" inputmode="decimal" class="form-control text-right" id="input_nilai">

          <label for="input_tipe">Tipe</label>
          <select class="form-control" id="input_tipe">
            <option value="0">Bulan</option>
            <option value="1">Tahun</option>
          </select>

          <label for="input_tanggal">Tanggal</label>
          <input type="date" class="form-control" id="input_tanggal">

          <label for="input_lama">Lama</label>
          <input type="number" min="1" max="600" step="1" class="form-control text-right" id="input_lama">
        </div>

        {{-- Preview jadwal yang akan dibuat - aturannya sama dengan buatJadwal() di controller. --}}
        <div id="amPreviewWrap">
          <div class="am-preview-judul">Jadwal yang akan dibuat <span id="amPreviewInfo"></span></div>
          <div id="amPreviewScroll">
            <table id="amPreview">
              <thead><tr><th>#</th><th>Tanggal</th><th class="text-right">Nilai</th><th class="text-right">Sisa</th></tr></thead>
              <tbody id="amPreviewData"></tbody>
            </table>
          </div>
        </div>
      </div>

      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" data-dismiss="modal">Batal</button>
        <button type="button" class="btn btn-primary" id="buttonSimpan" onclick="submitForm()">Simpan</button>
      </div>
    </div>
  </div>
</div>


<!-- ===== Modal Batal jadwal ===== -->
<div class="modal fade" id="modalBatal" tabindex="-1" role="dialog" aria-hidden="true">
  <div class="modal-dialog modal-md modal-dialog-centered" role="document">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title">Batal Jadwal Amortisasi</h5>
        <button type="button" class="close" data-dismiss="modal" aria-label="Close">
          <span aria-hidden="true">&times;</span>
        </button>
      </div>
      <div class="modal-body">
        <p id="batalTeks" style="margin-bottom: 8px;"></p>
        <p class="text-muted" style="font-size: 12.5px; margin-bottom: 0;">
          Jadwal yang sudah tereksekusi tidak ikut dibatalkan.
        </p>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" data-dismiss="modal">Tutup</button>
        <button type="button" class="btn btn-danger" onclick="submitBatal('satu')">Batal baris ini saja</button>
        <button type="button" class="btn btn-danger" onclick="submitBatal('sisa')">Batal baris ini s/d terakhir</button>
      </div>
    </div>
  </div>
</div>


<!-- ===== Modal Tambah / Koreksi Master (header + rincian COA) ===== -->
<div class="modal fade" id="formMaster" tabindex="-1" role="dialog" aria-hidden="true">
  <div class="modal-dialog modal-xl modal-dialog-centered" role="document">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title" id="formMasterJudul">Tambah Master Amortisasi</h5>
        <button type="button" class="close" data-dismiss="modal" aria-label="Close">
          <span aria-hidden="true">&times;</span>
        </button>
      </div>

      <div class="modal-body">
        <div class="am-form">
          <label for="ms_kode" class="ms-baris-kode">Kode</label>
          <input type="text" class="form-control am-full ms-baris-kode" id="ms_kode" disabled>

          <label for="ms_keterangan">Keterangan</label>
          <input type="text" class="form-control am-full" id="ms_keterangan" maxlength="50">

          <label for="ms_tanggalawal">Tanggal Awal</label>
          <input type="date" class="form-control am-full" id="ms_tanggalawal">
          <div class="am-full am-catatan" id="ms_catatan" style="display:none;">Terkunci: sudah ada bulan yang diproses</div>
        </div>

        <div class="am-lines-judul">
          <span>Rincian COA</span>
          <button type="button" class="btn btn-dpp-utama" style="height:30px; padding:0 12px;" onclick="amTambahBarisMaster(null)">+ Tambah baris</button>
        </div>
        <div class="am-lines-scroll">
          <table id="ms_detail" class="am-lines">
            <thead>
              <tr>
                <th style="width:36px;">#</th>
                <th>COA Debet</th>
                <th class="text-right">Nominal Debet</th>
                <th>COA Kredit</th>
                <th class="text-right">Nominal Kredit</th>
                <th>Keterangan</th>
                <th style="width:40px;"></th>
              </tr>
            </thead>
            <tbody id="ms_detail_body"></tbody>
            <tfoot>
              <tr>
                <td></td>
                <td class="text-right">Total Debet</td>
                <td class="text-right" id="ms_totaldebet">0.00</td>
                <td class="text-right">Total Kredit</td>
                <td class="text-right" id="ms_totalkredit">0.00</td>
                <td colspan="2"></td>
              </tr>
            </tfoot>
          </table>
        </div>
      </div>

      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" data-dismiss="modal">Batal</button>
        <button type="button" class="btn btn-primary" id="buttonSimpanMaster" onclick="submitFormMaster()">Simpan</button>
      </div>
    </div>
  </div>
</div>


<!-- ===== Modal Eksekusi bulan master (nominal boleh diedit) / Rincian (hanya lihat) ===== -->
<div class="modal fade" id="modalEksekusiMaster" tabindex="-1" role="dialog" aria-hidden="true">
  <div class="modal-dialog modal-lg modal-dialog-centered" role="document">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title" id="ekJudul">Eksekusi Master Amortisasi</h5>
        <button type="button" class="close" data-dismiss="modal" aria-label="Close">
          <span aria-hidden="true">&times;</span>
        </button>
      </div>

      <div class="modal-body">
        <div class="am-form">
          <label for="ek_kode">Kode</label>
          <input type="text" class="form-control am-full" id="ek_kode" disabled>

          <label for="ek_keterangan">Keterangan</label>
          <input type="text" class="form-control am-full" id="ek_keterangan" disabled>

          <label for="ek_tanggal">Tanggal</label>
          <input type="text" class="form-control am-full" id="ek_tanggal" disabled>

          <label class="ek-baris-status">Status</label>
          <div class="am-full ek-baris-status" id="ek_status"></div>
        </div>

        <div class="am-lines-judul"><span>Rincian COA</span></div>
        <div class="am-lines-scroll">
          <table id="ek_detail" class="am-lines">
            <thead>
              <tr>
                <th style="width:36px;">#</th>
                <th>COA Debet</th>
                <th class="text-right">Nominal Debet</th>
                <th>COA Kredit</th>
                <th class="text-right">Nominal Kredit</th>
                <th>Keterangan</th>
              </tr>
            </thead>
            <tbody id="ek_detail_body"></tbody>
            <tfoot>
              <tr>
                <td></td>
                <td class="text-right">Total Debet</td>
                <td class="text-right" id="ek_totaldebet">0.00</td>
                <td class="text-right">Total Kredit</td>
                <td class="text-right" id="ek_totalkredit">0.00</td>
                <td></td>
              </tr>
            </tfoot>
          </table>
        </div>
      </div>

      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" data-dismiss="modal">Tutup</button>
        <button type="button" class="btn btn-primary" id="buttonEksekusiMaster" onclick="submitEksekusiMaster()">Eksekusi</button>
      </div>
    </div>
  </div>
</div>


<!-- ===== Modal Eksekusi Bulan Ini: preview semua jadwal Belum pada bulan berjalan ===== -->
<div class="modal fade" id="modalEksekusiBulan" tabindex="-1" role="dialog" aria-hidden="true">
  <div class="modal-dialog modal-lg modal-dialog-centered" role="document">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title" id="ebJudul">Eksekusi Semua</h5>
        <button type="button" class="close" data-dismiss="modal" aria-label="Close">
          <span aria-hidden="true">&times;</span>
        </button>
      </div>

      <div class="modal-body">
        <p id="ebInfo" style="margin-bottom: 10px;"></p>
        <div class="am-lines-scroll">
          <table id="eb_detail" class="am-lines">
            <thead>
              <tr>
                <th>Kode</th>
                <th>Keterangan</th>
                <th>Tanggal</th>
                <th>COA Debet</th>
                <th class="text-right">Nilai Debet</th>
                <th>COA Kredit</th>
                <th class="text-right">Nilai Kredit</th>
              </tr>
            </thead>
            <tbody id="eb_detail_body"></tbody>
            <tfoot>
              <tr>
                <td colspan="4" class="text-right">Total</td>
                <td class="text-right" id="eb_totaldebet">0.00</td>
                <td></td>
                <td class="text-right" id="eb_totalkredit">0.00</td>
              </tr>
            </tfoot>
          </table>
        </div>
      </div>

      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" data-dismiss="modal">Tutup</button>
        <button type="button" class="btn btn-primary" id="buttonEksekusiSemua" onclick="submitEksekusiBulan()">Eksekusi Semua</button>
      </div>
    </div>
  </div>
</div>


<!-- ===== Modal pemilih COA (DBPERKIRAAN Tipe 1), dipakai bersama #form dan #formMaster ===== -->
<div class="modal fade picker-kas" id="modalPerkiraan" tabindex="-1" role="dialog" aria-hidden="true">
  <div class="modal-dialog modal-xl modal-dialog-centered" role="document">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title">Perkiraan</h5>
        <button type="button" class="close" data-dismiss="modal" aria-label="Close">
          <span aria-hidden="true">&times;</span>
        </button>
      </div>
      <div class="modal-body">
        <div class="container-fluid mt-4">
          <div class="row">
            <div class="col-12" style="overflow:auto;">
              <table id="tabel_perkiraan" class="data-table" style="overflow:auto;">
                <thead>
                  <tr>
                    <th style="padding: 4px 12px;" scope="col">Perkiraan</th>
                    <th style="padding: 4px 12px;" scope="col">Nama</th>
                    <th style="padding: 4px 12px;" scope="col">Simbol</th>
                  </tr>
                </thead>
                <tbody id="tabel_perkiraan_data" class="text-left"></tbody>
              </table>
            </div>
          </div>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn picker-kas-batal" data-dismiss="modal">Batal</button>
      </div>
    </div>
  </div>
</div>

@endsection

@section('js')
<script src="{!! URL::asset('js/picker-kas.js') !!}?v={{ @filemtime(base_path('public/js/picker-kas.js')) ?: '1' }}"></script>
<script type="text/javascript">

const AM_TIPE   = { 0: 'Bulan', 1: 'Tahun' }
const AM_METODE = { 0: 'Garis Lurus', 1: 'Saldo Menurun' }
const AM_STATUS = { 0: 'Belum', 1: 'Tereksekusi', 2: 'Batal' }

const hak = {
  tambah  : $('#akses_istambah').val() === '1',
  koreksi : $('#akses_iskoreksi').val() === '1',
  hapus   : $('#akses_ishapus').val() === '1',
  eksekusi: $('#akses_isotorisasi1').val() === '1',
  batal   : $('#akses_isbatal').val() === '1',
}

let modeForm = 'add'    // 'add' | 'edit'
let batalTarget = null  // { kode, tanggal }

let amJadwal = []             // baris Jadwal terakhir dimuat; tombol master memakai indeksnya
let eksekusiMasterTarget = null // { kode, tanggal }
let modeFormMaster = 'add'    // 'add' | 'edit'
const AM_MAX_BARIS_MASTER = 100 // sama dengan AmortisasiController::MAX_BARIS_MASTER

// Picker COA: id input kode + nama per sisi untuk #form. #formMaster memakai baris rincian
// (input .ln-coadebet / .ln-namadebet dst. di dalam <tr>), bukan id tetap.
const AM_COA_ID = {
  form: { debet: ['input_coadebet', 'input_namadebet'], kredit: ['input_coakredit', 'input_namakredit'] },
}
let amPerkiraanCache = null   // daftar perkiraan (diambil sekali per load halaman)
let amPerkiraanTarget = null  // { modal, sisi, row } - form yang sedang memilih COA; row = <tr> rincian master (null untuk #form)

$(document).ready(function () {
  amPasangSeparatorInput('input_nilai')

  // Nominal pada baris rincian dibuat dinamis, jadi memakai delegasi event.
  $('#ms_detail_body').on('input', '.ln-nilaidebet, .ln-nilaikredit', function () {
    amSeparatorEl(this)
    amHitungTotal('ms')
  })
  $('#ek_detail_body').on('input', '.ek-nilaidebet, .ek-nilaikredit', function () {
    amSeparatorEl(this)
    amHitungTotal('ek')
  })

  // Picker ditutup (pilih baris, x, Batal, backdrop, Esc): form asal ditampilkan lagi.
  // Form hanya dibuka ulang (show), tidak diisi ulang, jadi isiannya tetap.
  $('#modalPerkiraan').on('hidden.bs.modal', function () {
    if (!amPerkiraanTarget) { return }
    let modal = amPerkiraanTarget.modal
    amPerkiraanTarget = null
    $('#' + modal).modal('show')
  })
  $('#modalPerkiraan').on('shown.bs.modal', function () {
    if ($.fn.DataTable.isDataTable('#tabel_perkiraan')) { $('#tabel_perkiraan').DataTable().columns.adjust() }
  })

  amPasangPersenInput('input_persen')

  $('#input_metode').on('change', amAturPersen)
  $('#input_keterangan, #input_metode, #input_persen, #input_nilai, #input_tipe, #input_tanggal, #input_lama').on('input change', renderPreview)

  amIkatPeriode('amTglAwal', 'amTglAkhir', loadAll)
  amIkatPeriode('jdTglAwal', 'jdTglAkhir', loadDetail)
  amIkatSearch('amSearch', '#tabel')
  amIkatSearch('jdSearch', '#tabel2')
  amIkatSearch('msSearch', '#tabel3')

  // Tabel di tab tersembunyi terukur 0 saat init - dihitung ulang saat tabnya dibuka.
  $('a[data-toggle="tab"]').on('shown.bs.tab', function () {
    ['#tabel', '#tabel2', '#tabel3'].forEach((id) => {
      if ($.fn.DataTable.isDataTable(id)) { $(id).DataTable().columns.adjust() }
    })
  })

  muatSemua()
})

/* ==========================================================================
   Helper
   ========================================================================== */
function amEsc (teks) {
  return String(teks === null || teks === undefined ? '' : teks)
    .replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;')
    .replace(/"/g, '&quot;').replace(/'/g, '&#39;')
}

// COA untuk tampilan: "kode nama" (sudah di-escape); kosong bila tidak ada kode.
function amCoaTeks (kode, nama) {
  let k = String(kode === null || kode === undefined ? '' : kode).trim()
  if (k === '') { return '' }
  let n = String(nama === null || nama === undefined ? '' : nama).trim()
  return amEsc(k) + (n === '' ? '' : ' ' + amEsc(n))
}

function amFormatAngka (nilai, des = 2) {
  let angka = Number(nilai)
  if (isNaN(angka)) { angka = 0 }
  let teks = angka.toFixed(des)
  let minus = teks.charAt(0) === '-'
  if (minus) { teks = teks.substring(1) }
  let bagian = teks.split('.')
  let bulat = bagian[0].replace(/\B(?=(\d{3})+(?!\d))/g, ',')
  return (minus ? '-' : '') + bulat + (bagian[1] ? '.' + bagian[1] : '')
}

// 'YYYY-MM-DD' -> 'DD-MM-YYYY' untuk tampilan.
function amFormatTanggal (ymd) {
  if (!ymd) { return '' }
  let p = String(ymd).substring(0, 10).split('-')
  return p.length === 3 ? `${p[2]}-${p[1]}-${p[0]}` : ymd
}

function amHariIni () {
  let d = new Date()
  return `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`
}

function amAngkaMentah (val) {
  return Number(String(val || '0').split(',').join('')) || 0
}

// Separator ribuan saat mengetik - sama seperti bsPasangSeparatorInput di bonsementara.
function amPasangSeparatorInput (id) {
  let el = document.getElementById(id)
  if (!el) { return }
  el.addEventListener('input', function () { amSeparatorEl(el) })
}

// Format ulang isi satu input nominal dengan separator ribuan (dipakai juga oleh baris rincian).
function amSeparatorEl (el) {
  let raw = el.value.replace(/,/g, '')
  if (raw === '') { return }
  let parts = raw.split('.')
  let bulat = parts[0].replace(/\D/g, '').replace(/\B(?=(\d{3})+(?!\d))/g, ',')
  let desimal = parts.length > 1 ? '.' + parts[1].replace(/\D/g, '').slice(0, 2) : ''
  el.value = bulat + desimal
}

// Total Debet / Kredit pada footer tabel rincian. $awalan 'ms' (form master) atau 'ek' (modal
// eksekusi). Dijumlah dalam sen supaya tidak ada selisih pecahan floating point.
function amHitungTotal (awalan) {
  let sel = awalan === 'ms' ? { debet: '.ln-nilaidebet', kredit: '.ln-nilaikredit' } : { debet: '.ek-nilaidebet', kredit: '.ek-nilaikredit' }
  let senDebet = 0
  let senKredit = 0
  $('#' + awalan + '_detail_body tr').each(function () {
    senDebet += Math.round(amAngkaMentah($(this).find(sel.debet).val()) * 100)
    senKredit += Math.round(amAngkaMentah($(this).find(sel.kredit).val()) * 100)
  })
  $('#' + awalan + '_totaldebet').text(amFormatAngka(senDebet / 100))
  $('#' + awalan + '_totalkredit').text(amFormatAngka(senKredit / 100))
}

// Persen: angka dengan titik desimal, maksimal 2 desimal (tanpa separator ribuan).
function amPasangPersenInput (id) {
  let el = document.getElementById(id)
  if (!el) { return }
  el.addEventListener('input', function () {
    let parts = el.value.replace(/[^0-9.]/g, '').split('.')
    el.value = parts.length > 1 ? parts[0] + '.' + parts.slice(1).join('').slice(0, 2) : parts[0]
  })
}

// Persen hanya aktif untuk Saldo Menurun; untuk Garis Lurus dikosongkan dan dinonaktifkan.
function amAturPersen () {
  let menurun = $('#input_metode').val() === '1'
  $('#input_persen').prop('disabled', !menurun)
  if (!menurun) { $('#input_persen').val('') }
}

// Persen valid: 0 < persen <= 100.
function amPersenValid (persen) {
  return persen > 0 && persen <= 100
}

function amIkatPeriode (idAwal, idAkhir, muat) {
  let awal = document.getElementById(idAwal)
  let akhir = document.getElementById(idAkhir)
  let onUbah = function () {
    if (!awal.value || !akhir.value) { return }
    if (awal.value > akhir.value) {
      alertify.warning('Tanggal awal tidak boleh melebihi tanggal akhir')
      return
    }
    muat()
  }
  awal.addEventListener('change', onUbah)
  akhir.addEventListener('change', onUbah)
}

function amIkatSearch (idInput, idTabel) {
  let input = document.getElementById(idInput)
  input.addEventListener('input', function () {
    if ($.fn.DataTable.isDataTable(idTabel)) { $(idTabel).DataTable().search(input.value).draw() }
  })
}

function amOpsiDataTable () {
  return {
    lengthChange: false,
    pageLength: 25,
    order: [],
    columnDefs: [{ targets: [0], orderable: false }],
    dom: "<'po-table-wrap't><'row'<'col-sm-12 col-md-5'i><'col-sm-12 col-md-7'p>>",
    language: {
      emptyTable: 'Tidak ada data',
      zeroRecords: 'Tidak ada data yang cocok dengan pencarian'
    }
  }
}

// Pesan error dari server (HTTP 4xx berisi { message }). Kalau datanya sudah berubah
// di tempat lain (pesan "dimuat ulang"), kedua tabel dimuat ulang.
function amError (err) {
  console.log(err)
  let pesan = err && err.responseJSON && err.responseJSON.message
  if (err && err.status === 419) { pesan = 'Sesi habis, silahkan refresh browser' }
  alertify.warning(pesan || 'Terjadi kesalahan silahkan refresh browser')
  if (pesan && pesan.indexOf('dimuat ulang') !== -1) { muatSemua() }
}

/* ==========================================================================
   Jadwal (preview) - HARUS sama dengan AmortisasiController::buatJadwal().
   - Tanggal ke-i = tanggal awal + i bulan/tahun dari tanggal awal; kalau harinya
     tidak ada di bulan tujuan, dipakai hari terakhir bulan itu (31 Jan -> 28 Feb).
   - Nilai dalam sen. Garis Lurus (metode 0): tiap baris floor(total / lama), sisa
     masuk baris terakhir.
   - Saldo Menurun (metode 1): tiap baris kecuali terakhir = sisa x persen / 1200
     (Bulan) atau / 100 (Tahun), dibulatkan half-up dan dibatasi paling besar sisa;
     baris terakhir = seluruh sisa. Hitungan bilangan bulat (persen dalam basis point,
     BigInt) supaya identik dengan nilaiSaldoMenurun() di controller.
   ========================================================================== */
function amTambahTanggal (ymd, tipe, i) {
  let [y, m, d] = ymd.split('-').map(Number)
  if (Number(tipe) === 1) {
    y += i
  } else {
    let m0 = (m - 1) + i
    y += Math.floor(m0 / 12)
    m = (m0 % 12) + 1
  }
  let akhirBulan = new Date(y, m, 0).getDate()
  d = Math.min(d, akhirBulan)
  return `${y}-${String(m).padStart(2, '0')}-${String(d).padStart(2, '0')}`
}

function amBuatJadwal (nilai, tipe, tanggal, lama, metode, persen) {
  let totalSen = Math.round(nilai * 100)
  let perBaris = Math.floor(totalSen / lama)
  let sisaSen = totalSen
  let hasil = []
  for (let i = 0; i < lama; i++) {
    let sen
    if (Number(metode) === 1) {
      if (i === lama - 1) {
        sen = sisaSen
      } else {
        // BigInt supaya tepat (angka JS hanya eksak sampai 2^53); pembulatan half-up.
        const p = BigInt(Math.round(persen * 100))
        const den = BigInt(Number(tipe) === 1 ? 10000 : 120000)
        const num = BigInt(sisaSen) * p
        let q = num / den
        if ((num % den) * 2n >= den) { q += 1n }
        sen = Math.min(Number(q), sisaSen)
      }
    } else {
      sen = (i === lama - 1) ? totalSen - perBaris * (lama - 1) : perBaris
    }
    sisaSen -= sen
    hasil.push({ tanggal: amTambahTanggal(tanggal, tipe, i), nilai: sen / 100, sisa: sisaSen / 100 })
  }
  return hasil
}

function renderPreview () {
  let nilai = amAngkaMentah($('#input_nilai').val())
  let tipe = $('#input_tipe').val()
  let tanggal = $('#input_tanggal').val()
  let lama = parseInt($('#input_lama').val(), 10)
  let metode = $('#input_metode').val()
  let persen = Math.round(amAngkaMentah($('#input_persen').val()) * 100) / 100

  if (!tanggal || !(nilai > 0) || !(lama >= 1) || lama > 600) {
    $('#amPreviewData').html('<tr><td colspan="4" class="text-muted text-center">Isi Nilai, Tanggal dan Lama</td></tr>')
    $('#amPreviewInfo').text('')
    return
  }
  if (metode === '1' && !amPersenValid(persen)) {
    $('#amPreviewData').html('<tr><td colspan="4" class="text-muted text-center">Isi Persen (lebih dari 0, maksimal 100)</td></tr>')
    $('#amPreviewInfo').text('')
    return
  }

  let html = ''
  amBuatJadwal(nilai, tipe, tanggal, lama, metode, persen).forEach((b, i) => {
    html += `<tr><td>${i + 1}</td><td>${amFormatTanggal(b.tanggal)}</td><td class="text-right">${amFormatAngka(b.nilai)}</td><td class="text-right">${amFormatAngka(b.sisa)}</td></tr>`
  })
  $('#amPreviewData').html(html)
  let namaMetode = AM_METODE[metode] + (metode === '1' ? ` ${amFormatAngka(persen)}%` : '')
  $('#amPreviewInfo').text(`(${lama} baris, per ${AM_TIPE[tipe].toLowerCase()}, ${namaMetode})`)
}

/* ==========================================================================
   Muat data
   ========================================================================== */
function muatSemua () {
  loadAll()
  loadDetail()
  loadMaster()
}

function loadMaster () {
  $.ajax({
    url: "{!! url('amortisasiloadmaster') !!}",
    type: 'get',
    success: renderMaster,
    error: amError
  })
}

function loadAll () {
  $.ajax({
    url: "{!! url('amortisasiloadall') !!}",
    type: 'get',
    data: { tglawal: $('#amTglAwal').val(), tglakhir: $('#amTglAkhir').val() },
    success: renderDaftar,
    error: amError
  })
}

function loadDetail () {
  $.ajax({
    url: "{!! url('amortisasiloaddetail') !!}",
    type: 'get',
    data: { tglawal: $('#jdTglAwal').val(), tglakhir: $('#jdTglAkhir').val() },
    success: renderJadwal,
    error: amError
  })
}

// Tab Daftar Amortisasi. Koreksi & Hapus hanya muncul selama semua jadwalnya masih Belum.
function renderDaftar (rows) {
  if ($.fn.DataTable.isDataTable('#tabel')) { $('#tabel').DataTable().destroy() }

  let html = ''
  ;(rows || []).forEach((r) => {
    let kode = amEsc(r.Kode)
    let masihBelum = (Number(r.JmlEksekusi) + Number(r.JmlBatal)) === 0
    let aksi = ''
    if (masihBelum && hak.koreksi) {
      aksi += `<button class="btn btn-success btn-sm" type="button" title="Koreksi" onclick="buttonKoreksi('${kode}')"><i class="bi bi-pen"></i></button>`
    }
    if (masihBelum && hak.hapus) {
      aksi += `<button class="btn btn-danger btn-sm" type="button" title="Hapus" onclick="buttonHapus('${kode}')"><i class="bi bi-trash"></i></button>`
    }

    let progres = `${Number(r.JmlEksekusi)} / ${Number(r.JmlJadwal)} tereksekusi`
    if (Number(r.JmlBatal) > 0) { progres += `, ${Number(r.JmlBatal)} batal` }

    html += `<tr>
      <td class="text-center"><div class="po-aksi-wrap">${aksi}</div></td>
      <td>${kode}</td>
      <td>${amEsc(r.Keterangan)}</td>
      <td>${amCoaTeks(r.coadebet, r.NamaDebet)}</td>
      <td>${amCoaTeks(r.coakredit, r.NamaKredit)}</td>
      <td data-order="${amEsc(r.Tanggal)}">${amFormatTanggal(r.Tanggal)}</td>
      <td class="text-right" data-order="${Number(r.Nilai)}">${amFormatAngka(r.Nilai)}</td>
      <td>${AM_TIPE[Number(r.Tipe)] || ''}</td>
      <td>${Number(r.Metode) === 1 ? AM_METODE[1] : AM_METODE[0]}</td>
      <td class="text-right">${Number(r.Metode) === 1 ? amFormatAngka(r.Persen) + '%' : ''}</td>
      <td class="text-right">${Number(r.Lama)}</td>
      <td>${progres}</td>
    </tr>`
  })
  document.getElementById('tabel_data').innerHTML = html

  $('#tabel').DataTable(amOpsiDataTable())
  let cari = $('#amSearch').val()
  if (cari) { $('#tabel').DataTable().search(cari).draw() }
}

// Tab Jadwal Amortisasi. Tombol centang / silang hanya pada baris Belum.
// Baris Jenis 'A' (Daftar) memakai buttonEksekusi / buttonBatal; baris Jenis 'M' (master)
// memakai buttonEksekusiMaster / buttonBatalMaster dengan indeks ke amJadwal.
function renderJadwal (rows) {
  if ($.fn.DataTable.isDataTable('#tabel2')) { $('#tabel2').DataTable().destroy() }

  amJadwal = rows || []
  let html = ''
  amJadwal.forEach((r, idx) => {
    let master = r.Jenis === 'M'
    let kode = amEsc(r.Kode)
    let tgl = amEsc(r.Tanggal)
    let status = Number(r.Status)
    let aksi = ''
    if (status === 0 && hak.eksekusi) {
      let klik = master ? `buttonEksekusiMaster(${idx})` : `buttonEksekusi('${kode}','${tgl}','${amFormatAngka(r.Nilai)}')`
      aksi += `<button class="btn btn-success btn-sm" type="button" title="Eksekusi" onclick="${klik}"><i class="bi bi-check-lg"></i></button>`
    }
    if (status === 0 && hak.batal) {
      let klik = master ? `buttonBatalMaster(${idx})` : `buttonBatal('${kode}','${tgl}')`
      aksi += `<button class="btn btn-danger btn-sm" type="button" title="Batal" onclick="${klik}"><i class="bi bi-x-lg"></i></button>`
    }
    // Baris master yang sudah diproses: tombol lihat rincian (snapshot), tanpa hak khusus.
    if (master && status !== 0) {
      aksi += `<button class="btn btn-am-lihat btn-sm" type="button" title="Lihat rincian" onclick="buttonLihatMaster(${idx})"><i class="bi bi-eye"></i></button>`
    }

    // Master dengan tepat 1 COA menampilkan COA-nya; selain itu "N COA".
    let coaDebet = amCoaTeks(r.coadebet, r.NamaDebet)
    let coaKredit = amCoaTeks(r.coakredit, r.NamaKredit)
    if (master && Number(r.JmlCoa) !== 1) {
      coaDebet = coaKredit = `${Number(r.JmlCoa)} COA`
    }

    html += `<tr>
      <td class="text-center"><div class="po-aksi-wrap">${aksi}</div></td>
      <td>${kode}</td>
      <td>${amEsc(r.Keterangan)}</td>
      <td data-order="${tgl}">${amFormatTanggal(r.Tanggal)}</td>
      <td>${coaDebet}</td>
      <td class="text-right" data-order="${Number(r.NilaiDebet)}">${amFormatAngka(r.NilaiDebet)}</td>
      <td>${coaKredit}</td>
      <td class="text-right" data-order="${Number(r.NilaiKredit)}">${amFormatAngka(r.NilaiKredit)}</td>
      <td class="text-right" data-order="${master ? '' : Number(r.Sisa)}">${master ? '' : amFormatAngka(r.Sisa)}</td>
      <td><span class="am-badge am-badge-${status}">${AM_STATUS[status] || status}</span></td>
    </tr>`
  })
  document.getElementById('tabel2_data').innerHTML = html

  $('#tabel2').DataTable(amOpsiDataTable())
  let cari = $('#jdSearch').val()
  if (cari) { $('#tabel2').DataTable().search(cari).draw() }
}

// Tab Master Amortisasi. Koreksi selalu ada; Hapus hanya selama belum ada bulan yang
// tereksekusi / batal; tombol jeda / aktif mengikuti status master.
function renderMaster (rows) {
  if ($.fn.DataTable.isDataTable('#tabel3')) { $('#tabel3').DataTable().destroy() }

  let html = ''
  ;(rows || []).forEach((r) => {
    let kode = amEsc(r.Kode)
    let jmlEksekusi = Number(r.JmlEksekusi)
    let jmlBatal = Number(r.JmlBatal)
    let aktif = Number(r.Aktif) === 1
    let aksi = ''
    if (hak.koreksi) {
      aksi += `<button class="btn btn-success btn-sm" type="button" title="Koreksi" onclick="buttonKoreksiMaster('${kode}')"><i class="bi bi-pen"></i></button>`
    }
    if (hak.hapus && jmlEksekusi + jmlBatal === 0) {
      aksi += `<button class="btn btn-danger btn-sm" type="button" title="Hapus" onclick="buttonHapusMaster('${kode}')"><i class="bi bi-trash"></i></button>`
    }
    if (hak.koreksi) {
      aksi += aktif
        ? `<button class="btn btn-am-jeda btn-sm" type="button" title="Nonaktifkan" onclick="buttonAktifMaster('${kode}','nonaktif')"><i class="bi bi-pause-circle"></i></button>`
        : `<button class="btn btn-am-aktif btn-sm" type="button" title="Aktifkan" onclick="buttonAktifMaster('${kode}','aktif')"><i class="bi bi-play-circle"></i></button>`
    }

    let status = aktif
      ? '<span class="am-badge am-badge-1">Aktif</span>'
      : `<span class="am-badge am-badge-2">Nonaktif sejak ${amFormatTanggal(r.TglNonaktif)}</span>`
    let progres = `${jmlEksekusi} tereksekusi`
    if (jmlBatal > 0) { progres += `, ${jmlBatal} batal` }

    html += `<tr>
      <td class="text-center"><div class="po-aksi-wrap">${aksi}</div></td>
      <td>${kode}</td>
      <td>${amEsc(r.Keterangan)}</td>
      <td data-order="${amEsc(r.TanggalAwal)}">${amFormatTanggal(r.TanggalAwal)}</td>
      <td class="text-right" data-order="${Number(r.JmlCoa)}">${Number(r.JmlCoa)}</td>
      <td class="text-right" data-order="${Number(r.TotalDebet)}">${amFormatAngka(r.TotalDebet)}</td>
      <td class="text-right" data-order="${Number(r.TotalKredit)}">${amFormatAngka(r.TotalKredit)}</td>
      <td>${status}</td>
      <td>${progres}</td>
    </tr>`
  })
  document.getElementById('tabel3_data').innerHTML = html

  $('#tabel3').DataTable(amOpsiDataTable())
  let cari = $('#msSearch').val()
  if (cari) { $('#tabel3').DataTable().search(cari).draw() }
}

/* ==========================================================================
   Tambah / Koreksi / Hapus header
   ========================================================================== */
function bukaForm (mode, data) {
  modeForm = mode
  $('#formJudul').text(mode === 'edit' ? 'Koreksi Amortisasi' : 'Tambah Amortisasi')
  $('.am-baris-kode').toggle(mode === 'edit')

  $('#input_kode').val(data ? data.Kode : '')
  $('#input_keterangan').val(data ? data.Keterangan : '')
  $('#input_coadebet').val(data && data.coadebet ? String(data.coadebet).trim() : '')
  $('#input_namadebet').val(data && data.coadebet ? (data.NamaDebet || '') : '')
  $('#input_coakredit').val(data && data.coakredit ? String(data.coakredit).trim() : '')
  $('#input_namakredit').val(data && data.coakredit ? (data.NamaKredit || '') : '')
  $('#input_nilai').val(data ? amFormatAngka(data.Nilai) : '')
  $('#input_tipe').val(data ? String(Number(data.Tipe)) : '0')
  $('#input_tanggal').val(data ? data.Tanggal : amHariIni())
  $('#input_lama').val(data ? Number(data.Lama) : '')
  $('#input_metode').val(data ? String(Number(data.Metode) === 1 ? 1 : 0) : '0')
  $('#input_persen').val(data && Number(data.Metode) === 1 && data.Persen !== null ? String(Number(Number(data.Persen).toFixed(2))) : '')
  amAturPersen()

  renderPreview()
  $('#form').modal('show')
}

function buttonAdd () {
  bukaForm('add', null)
}

function buttonKoreksi (kode) {
  $.ajax({
    url: "{!! url('amortisasispdetail') !!}",
    type: 'post',
    data: { _token: $('#_token').val(), kode },
    success: function (res) {
      let sudahDiproses = (res.detail || []).some((d) => Number(d.Status) !== 0)
      if (sudahDiproses) {
        alertify.warning('Sudah ada jadwal yang tereksekusi / batal, tidak bisa dikoreksi')
        muatSemua()
        return
      }
      bukaForm('edit', res.header)
    },
    error: amError
  })
}

function submitForm () {
  let data = {
    _token: $('#_token').val(),
    kode: $('#input_kode').val(),
    keterangan: $('#input_keterangan').val().trim(),
    coadebet: $('#input_coadebet').val().trim(),
    coakredit: $('#input_coakredit').val().trim(),
    nilai: amAngkaMentah($('#input_nilai').val()),
    tipe: $('#input_tipe').val(),
    tanggal: $('#input_tanggal').val(),
    lama: $('#input_lama').val(),
    metode: $('#input_metode').val(),
    persen: $('#input_metode').val() === '1' ? amAngkaMentah($('#input_persen').val()) : '',
  }
  let lama = parseInt(data.lama, 10)

  if (!data.keterangan) { alertify.warning('Keterangan harus diisi'); return }
  if (!(data.nilai > 0)) { alertify.warning('Nilai harus lebih dari 0'); return }
  if (!data.tanggal) { alertify.warning('Tanggal harus diisi'); return }
  if (!(lama >= 1) || lama > 600 || String(lama) !== String(data.lama).trim()) {
    alertify.warning('Lama harus bilangan bulat 1 - 600'); return
  }
  if (data.metode === '1' && data.nilai > 999999999999.99) {
    alertify.warning('Nilai maksimal 999,999,999,999.99 untuk Saldo Menurun'); return
  }
  if (data.metode === '1' && !amPersenValid(data.persen)) {
    alertify.warning('Persen harus lebih dari 0 dan maksimal 100'); return
  }
  if (data.metode === '0' && Math.round(data.nilai * 100) < lama) {
    alertify.warning('Nilai terlalu kecil untuk dibagi ' + lama + ' baris'); return
  }

  $('#buttonSimpan').prop('disabled', true)
  $.ajax({
    url: modeForm === 'edit' ? "{!! url('amortisasispedit') !!}" : "{!! url('amortisasispadd') !!}",
    type: 'post',
    data,
    success: function (res) {
      if (res && res.ok == 1) {
        alertify.success(modeForm === 'edit'
          ? `Amortisasi ${res.kode} telah dikoreksi`
          : `Amortisasi ${res.kode} telah ditambah`)
        $('#form').modal('hide')
        muatSemua()
      }
    },
    error: amError,
    complete: function () { $('#buttonSimpan').prop('disabled', false) }
  })
}

function buttonHapus (kode) {
  alertify.confirm('Hapus Amortisasi', `Hapus amortisasi ${kode} beserta seluruh jadwalnya?`,
    function () {
      $.ajax({
        url: "{!! url('amortisasispdelete') !!}",
        type: 'post',
        data: { _token: $('#_token').val(), kode },
        success: function (res) {
          if (res && res.ok == 1) {
            alertify.success(`Amortisasi ${kode} telah dihapus`)
            muatSemua()
          }
        },
        error: amError
      })
    },
    function () {}
  ).set('labels', { ok: 'Hapus', cancel: 'Batal' })
}

/* ==========================================================================
   Eksekusi / Batal jadwal
   ========================================================================== */
function buttonEksekusi (kode, tanggal, nilaiTeks) {
  var dlgEksekusi = alertify.confirm('Eksekusi Jadwal',
    `Eksekusi jadwal ${kode} tanggal ${amFormatTanggal(tanggal)} senilai ${nilaiTeks}?`,
    function () {
      $.ajax({
        url: "{!! url('amortisasispeksekusi') !!}",
        type: 'post',
        data: { _token: $('#_token').val(), kode, tanggal },
        success: function (res) {
          if (res && res.ok == 1) {
            alertify.success('Jadwal telah tereksekusi')
            muatSemua()
          }
        },
        error: amError
      })
    },
    function () {}
  ).set('labels', { ok: 'Eksekusi', cancel: 'Batal' })
  dlgEksekusi.elements.root.classList.add('ajs-app-buttons')
}

function buttonBatal (kode, tanggal) {
  batalTarget = { kode, tanggal }
  $('#batalTeks').text(`Batalkan jadwal ${kode} tanggal ${amFormatTanggal(tanggal)}?`)
  $('#modalBatal').modal('show')
}

function submitBatal (mode) {
  if (!batalTarget) { return }
  $.ajax({
    url: "{!! url('amortisasispbatal') !!}",
    type: 'post',
    data: { _token: $('#_token').val(), kode: batalTarget.kode, tanggal: batalTarget.tanggal, mode },
    success: function (res) {
      if (res && res.ok == 1) {
        alertify.success(`${res.jumlah} jadwal telah dibatalkan`)
        $('#modalBatal').modal('hide')
        batalTarget = null
        muatSemua()
      }
    },
    error: function (err) {
      $('#modalBatal').modal('hide')
      amError(err)
    }
  })
}

/* ==========================================================================
   Picker COA (DBPERKIRAAN Tipe 1) - satu modal #modalPerkiraan untuk #form dan #formMaster.
   Form asal disembunyikan dulu (tanpa modal bertumpuk); begitu picker tertutup dengan cara
   apa pun, handler 'hidden.bs.modal' di document.ready membuka form asal lagi. Form hanya
   di-show ulang, tidak di-reset (bukaForm / bukaFormMaster hanya dipanggil dari tombol
   Tambah / Koreksi).
   ========================================================================== */
// $el (opsional) = elemen di dalam baris rincian master (mis. tombol cari); dipakai untuk
// mencari <tr>-nya. Tanpa $el, COA ditulis ke id tetap AM_COA_ID (form #form).
function amBukaPerkiraan (idModalForm, sisi, $el) {
  if (amPerkiraanTarget) { return }
  let row = $el ? $($el).closest('tr')[0] : null

  let tampilkan = function () {
    if (!amPerkiraanCache.length) {
      alertify.warning('Perkiraan tidak ditemukan')
      return
    }
    amPerkiraanTarget = { modal: idModalForm, sisi, row }
    if ($.fn.DataTable.isDataTable('#tabel_perkiraan')) {
      $('#tabel_perkiraan').DataTable().search('').draw()
    }
    $('#tabel_perkiraan_filter input').val('')
    $('#' + idModalForm).one('hidden.bs.modal', function () { $('#modalPerkiraan').modal('show') })
    $('#' + idModalForm).modal('hide')
  }

  if (amPerkiraanCache) { tampilkan(); return }

  $.ajax({
    url: "{!! url('amortisasilistperkiraan') !!}",
    type: 'get',
    success: function (rows) {
      amPerkiraanCache = rows || []
      let html = ''
      amPerkiraanCache.forEach((r, i) => {
        html += `<tr class="pick-row" onclick="amPilihPerkiraan(${i})">
          <td>${amEsc(r.Perkiraan)}</td>
          <td>${amEsc(r.Keterangan)}</td>
          <td>${amEsc(r.Simbol)}</td>
        </tr>`
      })
      document.getElementById('tabel_perkiraan_data').innerHTML = html
      if (amPerkiraanCache.length) { pickerKasInit('tabel_perkiraan', { order: [[0, 'asc']] }) }
      tampilkan()
    },
    error: amError
  })
}

function amPilihPerkiraan (i) {
  let r = amPerkiraanCache && amPerkiraanCache[i]
  if (!r || !amPerkiraanTarget) { return }
  amIsiCoa(amPerkiraanTarget.modal, amPerkiraanTarget.sisi, amPerkiraanTarget.row,
    String(r.Perkiraan).trim(), r.Keterangan || '')
  $('#modalPerkiraan').modal('hide')
}

function amKosongkanCoa (idModalForm, sisi, $el) {
  amIsiCoa(idModalForm, sisi, $el ? $($el).closest('tr')[0] : null, '', '')
}

// Tulis kode + nama COA ke baris rincian master ($row) atau, tanpa $row, ke id tetap #form.
function amIsiCoa (idModalForm, sisi, $row, kode, nama) {
  if ($row) {
    $($row).find('.ln-coa' + sisi).val(kode)
    $($row).find('.ln-nama' + sisi).val(nama)
    return
  }
  let id = AM_COA_ID[idModalForm][sisi]
  $('#' + id[0]).val(kode)
  $('#' + id[1]).val(nama)
}

/* ==========================================================================
   Master Amortisasi: Tambah / Koreksi / Hapus / Nonaktif - Aktif
   ========================================================================== */
// Hanya dipanggil dari tombol Tambah / Koreksi (bukan saat form dibuka ulang dari picker COA),
// supaya baris rincian yang sudah diketik tidak hilang.
function bukaFormMaster (mode, data, jmlDiproses, detail) {
  modeFormMaster = mode
  $('#formMasterJudul').text(mode === 'edit' ? 'Koreksi Master Amortisasi' : 'Tambah Master Amortisasi')
  $('.ms-baris-kode').toggle(mode === 'edit')

  let terkunci = mode === 'edit' && Number(jmlDiproses) > 0
  $('#ms_kode').val(data ? data.Kode : '')
  $('#ms_keterangan').val(data ? data.Keterangan : '')
  $('#ms_tanggalawal').val(data ? data.TanggalAwal : amHariIni()).prop('disabled', terkunci)
  $('#ms_catatan').toggle(terkunci)

  $('#ms_detail_body').empty()
  if (detail && detail.length) {
    detail.forEach((d) => amTambahBarisMaster(d))
  } else {
    amTambahBarisMaster(null)
  }

  $('#formMaster').modal('show')
}

// Satu baris rincian master. $d null = baris kosong.
function amBarisMasterHtml (d) {
  let coaD = d && d.coadebet ? String(d.coadebet).trim() : ''
  let coaK = d && d.coakredit ? String(d.coakredit).trim() : ''
  return `<tr>
    <td class="ln-no text-center"></td>
    <td>
      <div class="am-coa">
        <input type="text" class="form-control am-coa-kode ln-coadebet" value="${amEsc(coaD)}" disabled>
        <button type="button" class="btn btn-chip-biru" title="Pilih COA Debet" onclick="amBukaPerkiraan('formMaster', 'debet', this)"><i class="bi bi-search"></i></button>
        <button type="button" class="btn am-coa-hapus" title="Kosongkan COA Debet" onclick="amKosongkanCoa('formMaster', 'debet', this)"><i class="bi bi-x-lg"></i></button>
        <input type="text" class="form-control am-coa-nama ln-namadebet" value="${amEsc(coaD ? (d.NamaDebet || '') : '')}" disabled>
      </div>
    </td>
    <td><input type="text" inputmode="decimal" class="form-control text-right ln-nilaidebet" value="${d ? amEsc(amFormatAngka(d.NilaiDebet)) : ''}" autocomplete="off"></td>
    <td>
      <div class="am-coa">
        <input type="text" class="form-control am-coa-kode ln-coakredit" value="${amEsc(coaK)}" disabled>
        <button type="button" class="btn btn-chip-biru" title="Pilih COA Kredit" onclick="amBukaPerkiraan('formMaster', 'kredit', this)"><i class="bi bi-search"></i></button>
        <button type="button" class="btn am-coa-hapus" title="Kosongkan COA Kredit" onclick="amKosongkanCoa('formMaster', 'kredit', this)"><i class="bi bi-x-lg"></i></button>
        <input type="text" class="form-control am-coa-nama ln-namakredit" value="${amEsc(coaK ? (d.NamaKredit || '') : '')}" disabled>
      </div>
    </td>
    <td><input type="text" inputmode="decimal" class="form-control text-right ln-nilaikredit" value="${d ? amEsc(amFormatAngka(d.NilaiKredit)) : ''}" autocomplete="off"></td>
    <td><input type="text" class="form-control ln-ket" maxlength="50" value="${d ? amEsc(d.Keterangan) : ''}"></td>
    <td class="text-center"><button type="button" class="btn am-baris-hapus" title="Hapus baris" onclick="amHapusBarisMaster(this)"><i class="bi bi-trash"></i></button></td>
  </tr>`
}

function amTambahBarisMaster (d) {
  if ($('#ms_detail_body tr').length >= AM_MAX_BARIS_MASTER) {
    alertify.warning('Rincian COA maksimal ' + AM_MAX_BARIS_MASTER + ' baris')
    return
  }
  $('#ms_detail_body').append(amBarisMasterHtml(d))
  amNomorBarisMaster()
  amHitungTotal('ms')
}

function amHapusBarisMaster (el) {
  if ($('#ms_detail_body tr').length <= 1) {
    alertify.warning('Rincian COA minimal 1 baris')
    return
  }
  $(el).closest('tr').remove()
  amNomorBarisMaster()
  amHitungTotal('ms')
}

function amNomorBarisMaster () {
  $('#ms_detail_body tr').each(function (i) { $(this).find('.ln-no').text(i + 1) })
}

function buttonAddMaster () {
  bukaFormMaster('add', null, 0)
}

function buttonKoreksiMaster (kode) {
  $.ajax({
    url: "{!! url('amortisasispdetailmaster') !!}",
    type: 'post',
    data: { _token: $('#_token').val(), kode },
    success: function (res) {
      bukaFormMaster('edit', res.header, res.JmlDiproses, res.detail)
    },
    error: amError
  })
}

function submitFormMaster () {
  let data = {
    _token: $('#_token').val(),
    kode: $('#ms_kode').val(),
    keterangan: $('#ms_keterangan').val().trim(),
    tanggalawal: $('#ms_tanggalawal').val(),
    detail: []
  }

  if (!data.keterangan) { alertify.warning('Keterangan harus diisi'); return }
  if (!data.tanggalawal) { alertify.warning('Tanggal Awal harus diisi'); return }

  // Nominal dikirim sebagai angka polos (separator ribuan dibuang).
  let pesan = ''
  $('#ms_detail_body tr').each(function (i) {
    let $tr = $(this)
    let baris = {
      coadebet: $tr.find('.ln-coadebet').val().trim(),
      nilaidebet: amAngkaMentah($tr.find('.ln-nilaidebet').val()),
      coakredit: $tr.find('.ln-coakredit').val().trim(),
      nilaikredit: amAngkaMentah($tr.find('.ln-nilaikredit').val()),
      keterangan: $tr.find('.ln-ket').val().trim()
    }
    if (!baris.coadebet) { pesan = `Baris ${i + 1}: COA Debet wajib diisi`; return false }
    if (!baris.coakredit) { pesan = `Baris ${i + 1}: COA Kredit wajib diisi`; return false }
    if (baris.nilaidebet < 0 || baris.nilaikredit < 0) { pesan = `Baris ${i + 1}: Nominal tidak boleh negatif`; return false }
    data.detail.push(baris)
  })
  if (pesan) { alertify.warning(pesan); return }
  if (!data.detail.length) { alertify.warning('Rincian COA minimal 1 baris'); return }

  $('#buttonSimpanMaster').prop('disabled', true)
  $.ajax({
    url: modeFormMaster === 'edit' ? "{!! url('amortisasispeditmaster') !!}" : "{!! url('amortisasispaddmaster') !!}",
    type: 'post',
    data,
    success: function (res) {
      if (res && res.ok == 1) {
        alertify.success(modeFormMaster === 'edit'
          ? `Master amortisasi ${res.kode} telah dikoreksi`
          : `Master amortisasi ${res.kode} telah ditambah`)
        $('#formMaster').modal('hide')
        muatSemua()
      }
    },
    error: amError,
    complete: function () { $('#buttonSimpanMaster').prop('disabled', false) }
  })
}

function buttonHapusMaster (kode) {
  alertify.confirm('Hapus Master Amortisasi', `Hapus master amortisasi ${kode}?`,
    function () {
      $.ajax({
        url: "{!! url('amortisasispdeletemaster') !!}",
        type: 'post',
        data: { _token: $('#_token').val(), kode },
        success: function (res) {
          if (res && res.ok == 1) {
            alertify.success(`Master amortisasi ${kode} telah dihapus`)
            muatSemua()
          }
        },
        error: amError
      })
    },
    function () {}
  ).set('labels', { ok: 'Hapus', cancel: 'Batal' })
}

// mode 'nonaktif' = hentikan jadwal mulai hari ini; 'aktif' = lanjutkan mulai hari ini.
function buttonAktifMaster (kode, mode) {
  let nonaktif = mode === 'nonaktif'
  alertify.confirm(nonaktif ? 'Nonaktifkan Master Amortisasi' : 'Aktifkan Master Amortisasi',
    nonaktif
      ? `Nonaktifkan master ${kode}? Bulan yang terlewat selama nonaktif tidak akan muncul lagi di jadwal.`
      : `Aktifkan kembali master ${kode}? Jadwal dilanjutkan mulai hari ini.`,
    function () {
      $.ajax({
        url: "{!! url('amortisasispaktifmaster') !!}",
        type: 'post',
        data: { _token: $('#_token').val(), kode, mode },
        success: function (res) {
          if (res && res.ok == 1) {
            alertify.success(nonaktif ? `Master ${kode} telah dinonaktifkan` : `Master ${kode} telah diaktifkan`)
            muatSemua()
          }
        },
        error: amError
      })
    },
    function () {}
  ).set('labels', { ok: nonaktif ? 'Nonaktifkan' : 'Aktifkan', cancel: 'Batal' })
}

/* ==========================================================================
   Eksekusi / Batal bulan master (baris Jadwal Jenis 'M')
   ========================================================================== */
// Error modal rincian / eksekusi: pesan server ditampilkan sebagai error, lalu Jadwal dimuat ulang.
function amErrorRincian (err) {
  console.log(err)
  let pesan = err && err.responseJSON && err.responseJSON.message
  if (err && err.status === 419) { pesan = 'Sesi habis, silahkan refresh browser' }
  alertify.error(pesan || 'Terjadi kesalahan silahkan refresh browser')
  muatSemua()
}

// Tombol centang: ambil rincian bulan itu (nominal default master), lalu buka modal eksekusi.
function buttonEksekusiMaster (idx) {
  amBukaRincianMaster(idx, 'eksekusi')
}

// Tombol mata: modal yang sama, hanya baca (snapshot bulan yang sudah tereksekusi / batal).
function buttonLihatMaster (idx) {
  amBukaRincianMaster(idx, 'lihat')
}

function amBukaRincianMaster (idx, mode) {
  let r = amJadwal[idx]
  if (!r) { return }

  $.ajax({
    url: "{!! url('amortisasispdetailbulanmaster') !!}",
    type: 'post',
    data: { _token: $('#_token').val(), kode: r.Kode, tanggal: r.Tanggal },
    success: function (res) {
      let detail = (res && res.detail) || []
      if (mode === 'eksekusi') {
        if (Number(res.Status) !== 0) {
          alertify.error('Jadwal sudah tidak berstatus Belum. Data dimuat ulang.')
          muatSemua()
          return
        }
        if (!detail.length) {
          alertify.error('Master belum memiliki rincian COA.')
          return
        }
      }
      amRenderRincianBulan(res, detail, mode)
    },
    error: amErrorRincian
  })
}

// Isi modal #modalEksekusiMaster. Mode selalu di-reset di sini setiap kali dibuka.
// 'eksekusi': nominal berupa input (isi awal = default master), tombol Eksekusi tampil.
// 'lihat': nominal teks, tombol Eksekusi disembunyikan, badge Status tampil.
function amRenderRincianBulan (res, detail, mode) {
  let lihat = mode === 'lihat'
  eksekusiMasterTarget = lihat ? null : { kode: res.Kode, tanggal: res.Tanggal }

  $('#ekJudul').text(lihat ? 'Rincian Amortisasi' : 'Eksekusi Master Amortisasi')
  $('#ek_kode').val(res.Kode)
  $('#ek_keterangan').val(res.Keterangan || '')
  $('#ek_tanggal').val(amFormatTanggal(res.Tanggal))
  $('.ek-baris-status').toggle(lihat)
  $('#ek_status').html(lihat
    ? `<span class="am-badge am-badge-${Number(res.Status)}">${AM_STATUS[Number(res.Status)] || ''}</span>`
    : '')
  $('#buttonEksekusiMaster').toggle(!lihat).prop('disabled', false)

  let html = ''
  detail.forEach((d, i) => {
    let nilaiDebet = lihat
      ? amFormatAngka(d.NilaiDebet)
      : `<input type="text" inputmode="decimal" class="form-control text-right ek-nilaidebet" value="${amEsc(amFormatAngka(d.NilaiDebet))}" autocomplete="off">`
    let nilaiKredit = lihat
      ? amFormatAngka(d.NilaiKredit)
      : `<input type="text" inputmode="decimal" class="form-control text-right ek-nilaikredit" value="${amEsc(amFormatAngka(d.NilaiKredit))}" autocomplete="off">`
    html += `<tr data-urut="${Number(d.Urut)}">
      <td class="text-center">${i + 1}</td>
      <td>${amCoaTeks(d.coadebet, d.NamaDebet)}</td>
      <td class="text-right">${nilaiDebet}</td>
      <td>${amCoaTeks(d.coakredit, d.NamaKredit)}</td>
      <td class="text-right">${nilaiKredit}</td>
      <td>${amEsc(d.Keterangan)}</td>
    </tr>`
  })
  document.getElementById('ek_detail_body').innerHTML = html

  if (lihat) {
    // Tanpa input: total dari data snapshot (dalam sen).
    let senDebet = 0
    let senKredit = 0
    detail.forEach((d) => {
      senDebet += Math.round(Number(d.NilaiDebet) * 100)
      senKredit += Math.round(Number(d.NilaiKredit) * 100)
    })
    $('#ek_totaldebet').text(amFormatAngka(senDebet / 100))
    $('#ek_totalkredit').text(amFormatAngka(senKredit / 100))
  } else {
    amHitungTotal('ek')
  }

  $('#modalEksekusiMaster').modal('show')
}

// Kirim nominal tiap baris (kode + tanggal bulan itu). COA dan himpunan baris tidak bisa diubah.
function submitEksekusiMaster () {
  if (!eksekusiMasterTarget) { return }

  let detail = []
  let pesan = ''
  $('#ek_detail_body tr').each(function (i) {
    let nilaiDebet = amAngkaMentah($(this).find('.ek-nilaidebet').val())
    let nilaiKredit = amAngkaMentah($(this).find('.ek-nilaikredit').val())
    if (nilaiDebet < 0 || nilaiKredit < 0) { pesan = `Baris ${i + 1}: Nominal tidak boleh negatif`; return false }
    detail.push({ urut: Number($(this).data('urut')), nilaidebet: nilaiDebet, nilaikredit: nilaiKredit })
  })
  if (pesan) { alertify.warning(pesan); return }
  if (!detail.length) { alertify.warning('Master belum memiliki rincian COA.'); return }

  $('#buttonEksekusiMaster').prop('disabled', true)
  $.ajax({
    url: "{!! url('amortisasispeksekusimaster') !!}",
    type: 'post',
    data: {
      _token: $('#_token').val(),
      kode: eksekusiMasterTarget.kode,
      tanggal: eksekusiMasterTarget.tanggal,
      detail
    },
    success: function (res) {
      if (res && res.ok == 1) {
        alertify.success('Jadwal telah tereksekusi')
        $('#modalEksekusiMaster').modal('hide')
        eksekusiMasterTarget = null
        muatSemua()
      }
    },
    error: function (err) {
      let pesanServer = err && err.responseJSON && err.responseJSON.message
      if (pesanServer && pesanServer.indexOf('dimuat ulang') !== -1) { $('#modalEksekusiMaster').modal('hide') }
      amErrorRincian(err)
    },
    complete: function () { $('#buttonEksekusiMaster').prop('disabled', false) }
  })
}

/* ==========================================================================
   Eksekusi Bulan Ini: semua jadwal Belum pada bulan kalender berjalan (menurut server,
   bukan filter Jadwal). Preview dulu, baru konfirmasi. Nominal master = default.
   ========================================================================== */
let amBulanItems = []   // [{ jenis, kode, tanggal }] dari preview terakhir

function buttonEksekusiBulan () {
  $('#buttonEksekusiBulan').prop('disabled', true)
  $.ajax({
    url: "{!! url('amortisasipreviewbulan') !!}",
    type: 'post',
    data: { _token: $('#_token').val() },
    success: function (res) {
      let rows = (res && res.rows) || []
      if (!rows.length) {
        alertify.warning('Tidak ada jadwal Belum pada bulan ini')
        return
      }
      amRenderEksekusiBulan(res, rows)
    },
    error: amError,
    complete: function () { $('#buttonEksekusiBulan').prop('disabled', false) }
  })
}

function amRenderEksekusiBulan (res, rows) {
  amBulanItems = rows.map((r) => ({ jenis: r.Jenis, kode: r.Kode, tanggal: r.Tanggal }))

  let html = ''
  let senDebet = 0
  let senKredit = 0
  rows.forEach((r) => {
    let coaDebet = amCoaTeks(r.coadebet, r.NamaDebet)
    let coaKredit = amCoaTeks(r.coakredit, r.NamaKredit)
    if (r.Jenis === 'M' && Number(r.JmlCoa) !== 1) {
      coaDebet = coaKredit = `${Number(r.JmlCoa)} COA`
    }
    senDebet += Math.round(Number(r.NilaiDebet) * 100)
    senKredit += Math.round(Number(r.NilaiKredit) * 100)
    html += `<tr>
      <td>${amEsc(r.Kode)}</td>
      <td>${amEsc(r.Keterangan)}</td>
      <td>${amFormatTanggal(r.Tanggal)}</td>
      <td>${coaDebet}</td>
      <td class="text-right">${amFormatAngka(r.NilaiDebet)}</td>
      <td>${coaKredit}</td>
      <td class="text-right">${amFormatAngka(r.NilaiKredit)}</td>
    </tr>`
  })
  document.getElementById('eb_detail_body').innerHTML = html
  $('#eb_totaldebet').text(amFormatAngka(senDebet / 100))
  $('#eb_totalkredit').text(amFormatAngka(senKredit / 100))

  $('#ebJudul').text('Eksekusi Semua — ' + (res.Bulan || ''))
  $('#ebInfo').text(`${rows.length} jadwal akan dieksekusi`)
  $('#buttonEksekusiSemua').prop('disabled', false)
  $('#modalEksekusiBulan').modal('show')
}

function submitEksekusiBulan () {
  if (!amBulanItems.length) { return }

  $('#buttonEksekusiSemua').prop('disabled', true)
  $.ajax({
    url: "{!! url('amortisasispeksekusibulan') !!}",
    type: 'post',
    data: { _token: $('#_token').val(), items: amBulanItems },
    success: function (res) {
      if (res && res.ok == 1) {
        alertify.success(res.message || `${res.dieksekusi} jadwal dieksekusi, ${res.dilewati} dilewati`)
        $('#modalEksekusiBulan').modal('hide')
        amBulanItems = []
        muatSemua()
      }
    },
    error: function (err) {
      amError(err)
      $('#modalEksekusiBulan').modal('hide')
      muatSemua()
    },
    complete: function () { $('#buttonEksekusiSemua').prop('disabled', false) }
  })
}

// Batal hanya bulan ini; rincian disimpan dengan nominal default master.
function buttonBatalMaster (idx) {
  let r = amJadwal[idx]
  if (!r) { return }
  let kode = r.Kode
  let tanggal = r.Tanggal
  let teks = `Batalkan amortisasi master ${amEsc(kode)} bulan ${amFormatTanggal(tanggal)} ` +
    `(${Number(r.JmlCoa)} COA, total debet ${amFormatAngka(r.NilaiDebet)} / kredit ${amFormatAngka(r.NilaiKredit)})?`
  alertify.confirm('Batal Jadwal', teks,
    function () {
      $.ajax({
        url: "{!! url('amortisasispbatalmaster') !!}",
        type: 'post',
        data: { _token: $('#_token').val(), kode, tanggal },
        success: function (res) {
          if (res && res.ok == 1) {
            alertify.success('Jadwal telah dibatalkan')
            muatSemua()
          }
        },
        error: amError
      })
    },
    function () {}
  ).set('labels', { ok: 'Batalkan', cancel: 'Tutup' })
}

</script>
@endsection

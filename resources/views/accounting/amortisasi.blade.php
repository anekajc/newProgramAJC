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
#pageUtama .card {
  display: block !important;
  align-items: stretch !important;
  padding: 0 !important;
  text-align: left !important;
  cursor: default !important;
}
#pageUtama .card:hover {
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
/* Tombol batal rincian (baris master yang sudah diproses) di tab Jadwal. */
#tabel2 td:first-child .btn-am-batal { color: #a16207; border-color: #fde68a; background: #fef9c3; }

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
/* Dipakai bersama oleh #form (Daftar), #modalEksekusiMaster dan #modalEksekusiBulan. */
:is(#form, #modalEksekusiMaster, #modalEksekusiBulan) .modal-content { border: none; border-radius: var(--rt-radius, 12px); }
:is(#form, #modalEksekusiMaster, #modalEksekusiBulan) .modal-header { padding: 16px 24px; border-bottom: 1px solid var(--rt-border-soft, #eef0f4); }
:is(#form, #modalEksekusiMaster, #modalEksekusiBulan) .modal-body   { padding: 20px 24px; }
:is(#form, #modalEksekusiMaster, #modalEksekusiBulan) .modal-footer { padding: 14px 24px 18px; border-top: 1px solid var(--rt-border-soft, #eef0f4); }

:is(#form, #modalEksekusiMaster, #modalEksekusiBulan) .am-form {
  display: grid;
  grid-template-columns: 96px minmax(0, 1fr) 56px minmax(0, 1fr);
  gap: 14px 12px;
  align-items: center;
}
/* Input yang membentang dari kolom input pertama sampai tepi kanan. */
:is(#form, #modalEksekusiMaster, #modalEksekusiBulan) .am-form .am-full { grid-column: 2 / -1; }
:is(#form, #modalEksekusiMaster, #modalEksekusiBulan) .am-form label {
  margin-bottom: 0;
  font-size: 11.5px;
  letter-spacing: .04em;
  color: var(--rt-ink-soft, #6B7180);
  white-space: nowrap;
}
:is(#form, #modalEksekusiMaster, #modalEksekusiBulan) .form-control {
  height: 38px;
  border-radius: 8px;
  border: 1px solid var(--rt-border, #E7E8F0);
  font-size: 13.5px;
  box-shadow: none;
}
:is(#form, #modalEksekusiMaster, #modalEksekusiBulan) .form-control:disabled {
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

/* ---------- Tabel rincian: #ek_detail (modal eksekusi / rincian) dan #eb_detail (modal Eksekusi Bulan Ini) ---------- */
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
#ek_detail { min-width: 980px; }
#ek_detail td { white-space: normal; }
#eb_detail { min-width: 640px; }
#eb_detail td { white-space: normal; }
#modalEksekusiBulan .am-lines-scroll { max-height: 50vh; overflow: auto; }
#eb_detail thead th { position: sticky; top: 0; }
#modalEksekusiMaster .am-lines .form-control {
  width: 100%;
  height: 34px;
  padding: 4px 8px;
  font-size: 13px;
}
#ek_detail .form-control { min-width: 130px; }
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
  :is(#form, #modalEksekusiMaster, #modalEksekusiBulan) .am-form { grid-template-columns: 1fr; gap: 4px 0; }
  :is(#form, #modalEksekusiMaster, #modalEksekusiBulan) .am-form label { margin-top: 8px; }
  :is(#form, #modalEksekusiMaster, #modalEksekusiBulan) .am-form .am-full { grid-column: 1 / -1; }
}
/* ---------- Halaman Master (#pageMaster): form layar penuh gaya Memorial/Koreksi ---------- */
/* Gaya input / tombol memorialkoreksi.blade.php (#formBsGrid, .btn-chip-biru, .btn-batal-add,
   .btn-browsing, .btn-dpp-tutup, #addTable) disalin dan dibatasi ke #pageMaster (halaman ini tidak
   memakai pembungkus #formBsGrid, jadi aturan #formBsGrid di newmaster.css tidak berlaku di sini). */
#pageMaster { padding-top: 6px; }
#pageMaster .ms-judul { font-weight: 600; margin: 4px 0 12px; }
/* Label sengaja TIDAK diberi gaya di sini: seperti memorialkoreksi, label header dan form item
   memakai gaya label bawaan layout (canvas/style.css: 13px, tebal, huruf besar). */
#pageMaster .form-control {
  height: 38px;
  border-radius: 8px;
  border: 1px solid var(--rt-border, #E7E8F0);
  font-size: 13.5px;
  box-shadow: none;
}
#pageMaster .form-control:disabled {
  background-color: #f1f3f5;
  border-color: #e3e6ea;
  color: #8A8F9C;
}
#pageMaster .ms-catatan { font-size: 11.5px; color: #8A8F9C; margin-top: 4px; }

#pageMaster .btn-dpp-tutup {
  height: 30px;
  border-radius: 20px !important;
  font-size: 0.75rem !important;
  font-weight: 600;
  padding: 4px 12px !important;
  text-transform: uppercase;
  background-color: #fef2f2;
  border: 1px solid #fecaca;
  color: #b91c1c;
  box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
}
#pageMaster .btn-dpp-tutup:hover,
#pageMaster .btn-dpp-tutup:focus { background-color: #bb2d3b; border-color: #b02a37; color: #fff; }

#pageMaster .btn-chip-biru {
  background-color: #e8edff;
  border: 1px solid #cfdcff;
  color: #2563eb;
  border-radius: 8px;
  box-shadow: none;
}
#pageMaster .btn-chip-biru:hover,
#pageMaster .btn-chip-biru:focus { background-color: #dce6ff; border-color: #b9c9ff; color: #1d4ed8; }

#pageMaster .btn-batal-add {
  background-color: #f1f3f5;
  border: 1px solid #dee2e6;
  color: #495057;
  border-radius: 8px;
  box-shadow: none;
}
#pageMaster .btn-batal-add:hover,
#pageMaster .btn-batal-add:focus { background-color: #e9ecef; border-color: #ced4da; color: #343a40; }

#pageMaster .input-group .form-control { border-radius: 8px !important; flex: 1 1 auto; min-width: 0; }
#pageMaster .btn-browsing {
  height: 38px;
  width: 40px;
  margin-left: 6px;
  padding: 0;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  border-radius: 8px !important;
  background-color: #e8edff;
  border: 1px solid #cfdcff;
  color: #2563eb;
  font-size: 15px;
  box-shadow: none;
}
#pageMaster .btn-browsing:hover,
#pageMaster .btn-browsing:focus { background-color: #dce6ff; border-color: #b9c9ff; color: #1d4ed8; }

#msGrid { width: 100%; font-size: 13px; }
#msGrid thead th {
  background: #f8f9fb !important;
  color: #6b7280 !important;
  font-size: 12px;
  text-transform: uppercase;
  letter-spacing: .04em;
  font-weight: 600;
  border-bottom: 1px solid #e7e9ee;
  border-top: none;
}
#msGrid th, #msGrid td { white-space: nowrap; vertical-align: middle; }
#msGrid tbody td { padding: 6px 12px; border-top: none; border-bottom: 1px solid #f1f3f5; }
#msGrid tbody tr:nth-of-type(odd) { background-color: #fbfbfc; }
#msGrid tbody tr:hover { background-color: #f5f3ff; }
#msGrid tfoot td { padding: 6px 12px; font-weight: 700; background: #f8f9fb; border-top: 1px solid #e7e9ee; }
#msGrid td .btn {
  width: 30px; height: 30px; padding: 0;
  display: inline-flex; align-items: center; justify-content: center;
  border-radius: 7px; font-size: 13px;
  border: 1px solid transparent; box-shadow: none; transition: all .12s ease;
}
#msGrid td .btn:hover { filter: brightness(0.97); transform: translateY(-1px); }
#msGrid td .btn-success { color: #16a34a; border-color: #cdebd7; background: #e7f7ed; }
#msGrid td .btn-danger  { color: #dc2626; border-color: #f7cfcf; background: #fdeaea; }
#ms_item_kurs { max-width: 115px; }
</style>
@endsection


@section('content')

<div id="pageUtama" class="container-fluid mainpage">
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
                <th style="padding: 4px 12px;">COA Kredit</th>
                <th style="padding: 4px 12px;">Nilai</th>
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
                <th style="padding: 4px 12px;">Total (Rp)</th>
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


<!-- ===== Halaman Tambah / Koreksi Master (layar penuh, gaya Memorial/Koreksi) ===== -->
<div id="pageMaster" class="mainpage container-fluid" style="display: none">

  <div class="row">
    <div class="col-8 text-left">
      <h4 id="msJudul" class="ms-judul">Tambah Master Amortisasi</h4>
    </div>
    <div class="col-4 text-right">
      <button type="button" class="btn btn-dpp-tutup" onclick="buttonKembaliMaster()">Close</button>
    </div>
  </div>

  <div class="container-fluid">

    <div class="row g-2 align-items-center">
      <div class="col-md-4 d-flex align-items-center">
        <label class="mb-0 me-3 text-nowrap" style="flex:0 0 100px">Kode</label>
        <input type="text" class="form-control" id="ms_kode" placeholder="Otomatis" disabled style="flex:0 0 230px">
      </div>
    </div>

    <div class="row g-2 align-items-center mt-2">
      <div class="col-md-3 d-flex align-items-center">
        <label class="mb-0 me-3 text-nowrap" style="flex:0 0 100px">Tanggal Awal</label>
        <input type="date" class="form-control text-center" id="ms_tanggalawal" style="flex:0 0 150px">
      </div>

      <div class="col-md-7 d-flex align-items-center">
        <label class="mb-0 me-3 text-nowrap" style="flex:0 0 100px">Keterangan</label>
        <input type="text" class="form-control" id="ms_keterangan" maxlength="50" style="flex:0 0 390px">
        <small id="ms_status_header" class="text-muted ms-2 text-nowrap" aria-live="polite"></small>
      </div>
    </div>

    <div class="row g-2 align-items-center">
      <div class="col-md-12 ms-catatan" id="ms_catatan" style="display:none;">Tanggal Awal terkunci: sudah ada bulan yang diproses</div>
    </div>

    <hr/>
  </div>

  <div class="container-fluid mt-4" style="overflow-x: auto; padding:0; margin:0;">
    <table id="msGrid" class="data-table">
      <thead class="text-center">
        <tr>
          <th style="padding: 4px 12px;" scope="col">Devisi</th>
          <th style="padding: 4px 12px;" scope="col">COA Debet</th>
          <th style="padding: 4px 12px;" scope="col">COA Kredit</th>
          <th style="padding: 4px 12px;" scope="col">Keterangan</th>
          <th style="padding: 4px 12px;" scope="col">Valas</th>
          <th style="padding: 4px 12px;" scope="col">Jumlah</th>
          <th style="padding: 4px 12px;" scope="col">Jumlah Rp</th>
          <th style="padding: 4px 12px;" scope="col">Actions</th>
        </tr>
      </thead>
      <tbody id="msGridData">
        <tr><td colspan="8" class="text-center">Belum ada data</td></tr>
      </tbody>
      <tfoot>
        <tr>
          <td colspan="6" class="text-right">Total (Rp)</td>
          <td class="text-right" id="msGridTotal">0.00</td>
          <td></td>
        </tr>
      </tfoot>
    </table>
  </div>

  <div class="col-md-12 mt-2 text-right">
    <button id="buttonAddItemMs" type="button" class="btn btn-chip-biru" onclick="buttonTambahItemMs()">Tambah</button>
  </div>

  <div id="msFormItem" class="container-fluid" style="display: none">
    <div class="col-12">
      <hr/>
      <div class="row">
        <div class="col-md-12">
          <h4 id="ms_item_judul">Add Item</h4>
        </div>
      </div>

      <div class="row">

        {{-- ==================== KOLOM KIRI: Devisi, Valas + Kurs, Jumlah ==================== --}}
        <div class="col-md-5">

          <div class="row">
            <div class="col-md-3"><div class="form-group"><label>Devisi</label></div></div>
            <div class="col-md-5">
              <select id="ms_item_devisi" class="form-control form-select-lg mb-3" onchange="amGantiDevisiMs()">
                <option value="" selected>Pilih Devisi</option>
                @foreach ($devisi as $dv)
                  <option value="{{ rtrim($dv->Devisi) }}">{{ $dv->NamaDevisi ?: $dv->Devisi }}</option>
                @endforeach
              </select>
            </div>
          </div>

          <div class="row" style="margin-top: -10px">
            <div class="col-md-3"><div class="form-group"><label>Valas</label></div></div>
            <div class="col-md-4">
              <div class="input-group form-group">
                <select class="form-control" id="ms_item_valas" onchange="amGantiValasMs()"></select>
              </div>
            </div>
            <div class="col-md-1"><div class="form-group"><label>Kurs</label></div></div>
            <div class="col-md-3">
              <div class="input-group form-group">
                <input id="ms_item_kurs" type="text" value="1.0000" class="text-right form-control" disabled>
              </div>
            </div>
          </div>

          <div class="row" style="margin-top: -10px">
            <div class="col-md-3"><div class="form-group"><label>Jumlah</label></div></div>
            <div class="col-md-4">
              <div class="input-group form-group">
                <input id="ms_item_jumlah" type="text" inputmode="decimal" value="" class="text-right form-control" autocomplete="off">
              </div>
            </div>
          </div>

          <div class="row" style="margin-top: -10px">
            <div class="col-md-3"><div class="form-group"><label>Jumlah Rp</label></div></div>
            <div class="col-md-4">
              <div class="input-group form-group">
                <input id="ms_item_jumlahrp" type="text" value="0.00" class="text-right form-control" disabled>
              </div>
            </div>
          </div>

        </div>

        {{-- ==================== KOLOM KANAN: Keterangan, Ket. Det, Debet, Kredit ==================== --}}
        <div class="col-md-7">

          <div class="row">
            <div class="col-md-2"><div class="form-group"><label>Keterangan</label></div></div>
            <div class="col-md-8">
              <div class="input-group form-group">
                <input id="ms_item_keterangan" type="text" value="" maxlength="200" class="form-control">
              </div>
            </div>
          </div>

          <div class="row" style="margin-top: -10px">
            <div class="col-md-2"><div class="form-group"><label>Ket. Det</label></div></div>
            <div class="col-md-8">
              <div class="input-group form-group">
                <input id="ms_item_ketdetail" type="text" value="" maxlength="200" class="form-control">
              </div>
            </div>
          </div>

          <div class="row" style="margin-top: -10px">
            <div class="col-md-2"><div class="form-group"><label>Debet</label></div></div>
            <div class="col-md-4">
              <div class="input-group form-group">
                <input id="ms_item_coadebet" type="text" class="form-control" disabled>
                <button id="buttonItemListDebet" type="button" onclick="amBukaPerkiraan('pageMaster', 'debet')" class="btn btn-browsing"><i class="bi bi-search"></i></button>
              </div>
            </div>
            <div class="col-md-5">
              <div class="input-group form-group">
                <input id="ms_item_namadebet" type="text" class="form-control" disabled>
              </div>
            </div>
          </div>

          <div class="row" style="margin-top: -10px">
            <div class="col-md-2"><div class="form-group"><label>Kredit</label></div></div>
            <div class="col-md-4">
              <div class="input-group form-group">
                <input id="ms_item_coakredit" type="text" class="form-control" disabled>
                <button id="buttonItemListKredit" type="button" onclick="amBukaPerkiraan('pageMaster', 'kredit')" class="btn btn-browsing"><i class="bi bi-search"></i></button>
              </div>
            </div>
            <div class="col-md-5">
              <div class="input-group form-group">
                <input id="ms_item_namakredit" type="text" class="form-control" disabled>
              </div>
            </div>
          </div>

        </div>

      </div>
    </div>

    <div class="row mt-2" style="margin-top: 0">
      <div class="col-md-12 text-right mt-4">
        <button type="button" class="btn btn-batal-add" onclick="buttonBatalItemMs()">Batal</button>
        <button id="buttonSimpanItemMs" type="button" onclick="submitItemMs()" class="btn btn-chip-biru">Simpan</button>
      </div>
    </div>
  </div>

  <div class="container-fluid">
    <hr/>
    <div class="row">
      <div class="col-md-12 text-right mb-4">
        <!--<button type="button" class="btn btn-batal-add" onclick="buttonKembaliMaster()">Kembali</button>-->
      </div>
    </div>
  </div>

</div>


<!-- ===== Modal Eksekusi bulan master (nominal boleh diedit) / Rincian (hanya lihat) ===== -->
<div class="modal fade" id="modalEksekusiMaster" tabindex="-1" role="dialog" aria-hidden="true">
  <div class="modal-dialog modal-xl modal-dialog-centered" role="document">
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
                <th>Devisi</th>
                <th>COA Debet</th>
                <th>COA Kredit</th>
                <th>Keterangan</th>
                <th>Valas</th>
                <th class="text-right">Kurs</th>
                <th class="text-right">Jumlah</th>
                <th class="text-right">Jumlah Rp</th>
              </tr>
            </thead>
            <tbody id="ek_detail_body"></tbody>
            <tfoot>
              <tr>
                <td colspan="8" class="text-right">Total (Rp)</td>
                <td class="text-right" id="ek_total">0.00</td>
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
                <th>COA Kredit</th>
                <th class="text-right">Nilai</th>
              </tr>
            </thead>
            <tbody id="eb_detail_body"></tbody>
            <tfoot>
              <tr>
                <td colspan="5" class="text-right">Total</td>
                <td class="text-right" id="eb_total">0.00</td>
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


<!-- ===== Modal pemilih COA (DBPERKIRAAN Tipe 1), dipakai bersama #form dan #pageMaster ===== -->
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
let ekDetail = []             // baris yang ditampilkan modal eksekusi (dari spDetailBulanMaster)
let modeFormMaster = 'add'    // 'add' | 'edit'
let msItems = []              // rincian master di halaman #pageMaster, cerminan DB (dimuat ulang dari server)
let msEditUrut = null         // Urut (dari server) item yang sedang diedit; null = item baru
let msSimpan = false          // permintaan simpan / hapus item sedang berjalan
let msHeaderSnap = ''         // isi header saat terakhir dimuat / disimpan (untuk konfirmasi Kembali)
let msHeaderDikirim = null    // isi header yang ikut terkirim bersama simpan / hapus item (untuk muat ulang)
let msHdrTimer = null         // timer debounce simpan otomatis header
let msHdrBusy = false         // permintaan simpan header sedang berjalan
let msHdrPending = false      // ada perubahan / permintaan baru selagi simpan header berjalan (atau item sedang disimpan)
let msHdrSeq = 0              // nomor permintaan simpan header; respons dengan nomor lama diabaikan
let msHdrSelesai = []         // callback (Kembali) yang menunggu header sinkron: function (berhasil)
let msHdrFade = null          // timer menghapus teks status
let msHdrPesan = ''           // pesan error terakhir yang sudah ditampilkan (tidak diulang di setiap ketikan)
const AM_DEBOUNCE_HEADER = 500
let msItemSnap = ''           // isi form item saat dibuka (untuk konfirmasi Kembali)
let msItemKurs = '1.0000'     // kurs (teks, 4 desimal) pada form item; dari valas atau dari item tersimpan
let amValasCache = null       // daftar valas (diambil sekali)
let amDevisiTerakhir = ''     // devisi terakhir yang dipakai di form item
const AM_MAX_BARIS_MASTER = 100 // sama dengan AmortisasiController::MAX_BARIS_MASTER

// Picker COA: id input kode + nama per sisi untuk #form (Daftar) dan form item #pageMaster (Master).
const AM_COA_ID = {
  form:       { debet: ['input_coadebet', 'input_namadebet'], kredit: ['input_coakredit', 'input_namakredit'] },
  pageMaster: { debet: ['ms_item_coadebet', 'ms_item_namadebet'], kredit: ['ms_item_coakredit', 'ms_item_namakredit'] },
}
let amPerkiraanCache = null     // perkiraan Tipe 1 semua user, untuk #form (diambil sekali per load halaman)
let amPerkiraanUserCache = null // perkiraan Tipe 1 + akses user, untuk item master (diambil sekali)
let amPerkiraanAktif = null     // daftar yang sedang tampil di #tabel_perkiraan (indeks baris = indeks daftar ini)
let amPerkiraanSumber = null    // 'semua' | 'user' - sumber isi #tabel_perkiraan saat ini
let amPerkiraanKecuali = ''     // kode yang disembunyikan dari daftar (sisi lawan pada item master)
let amPerkiraanTarget = null    // { modal, sisi } - form yang sedang memilih COA

$(document).ready(function () {
  amPasangSeparatorInput('input_nilai')

  // Halaman Master: Jumlah item (separator ribuan + preview Jumlah Rp).
  let elJumlahMs = document.getElementById('ms_item_jumlah')
  elJumlahMs.addEventListener('input', function () { amSeparatorEl(elJumlahMs); amPreviewRpMs() })
  elJumlahMs.addEventListener('blur', function () {
    let n = amNormDesimal(amTeksAngka(elJumlahMs.value), 2)
    if (elJumlahMs.value !== '' && n !== '') { elJumlahMs.value = amFormatSen(amKeSkala(n, 2)) }
    amPreviewRpMs()
  })

  // Modal eksekusi: Jumlah per baris dibuat dinamis, jadi memakai delegasi event.
  $('#ek_detail_body').on('input', '.ek-jumlah', function () {
    amSeparatorEl(this)
    amHitungTotalEk()
  })

  // Picker ditutup (pilih baris, x, Batal, backdrop, Esc): form modal asal (#form) ditampilkan lagi.
  // Form hanya dibuka ulang (show), tidak diisi ulang, jadi isiannya tetap. Target #pageMaster
  // tidak punya form modal yang disembunyikan, jadi tidak ada yang dibuka ulang.
  $('#modalPerkiraan').on('hidden.bs.modal', function () {
    if (!amPerkiraanTarget) { return }
    let modal = amPerkiraanTarget.modal
    amPerkiraanTarget = null
    if (modal !== 'pageMaster') { $('#' + modal).modal('show') }
  })
  $('#modalPerkiraan').on('shown.bs.modal', function () {
    if ($.fn.DataTable.isDataTable('#tabel_perkiraan')) { $('#tabel_perkiraan').DataTable().columns.adjust() }
  })

  amPasangPersenInput('input_persen')

  // Header master: simpan otomatis 500 ms setelah perubahan terakhir.
  $('#ms_tanggalawal, #ms_keterangan').on('input change', amJadwalHeaderMs)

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

// Tab Jadwal Amortisasi. Tombol centang / silang hanya pada baris Belum; tombol panah putar
// (batalkan proses) hanya pada baris Tereksekusi / Batal.
// Baris Jenis 'A' (Daftar) memakai buttonEksekusi / buttonBatal / buttonBatalProses; baris Jenis 'M'
// (master) memakai buttonEksekusiMaster / buttonBatalMaster / buttonBatalProsesMaster dengan indeks ke amJadwal.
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
    // Baris yang sudah diproses (Tereksekusi / Batal): tombol batalkan proses -> kembali ke Belum.
    // Hak sama dengan Eksekusi.
    if (status !== 0 && hak.eksekusi) {
      let klik = master ? `buttonBatalProsesMaster(${idx})` : `buttonBatalProses('${kode}','${tgl}')`
      aksi += `<button class="btn btn-am-batal btn-sm" type="button" title="Batalkan proses (kembali ke Belum)" onclick="${klik}"><i class="bi bi-arrow-counterclockwise"></i></button>`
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
      <td>${coaKredit}</td>
      <td class="text-right" data-order="${Number(r.Nilai)}">${amFormatAngka(r.Nilai)}</td>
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
      <td class="text-right" data-order="${Number(r.Total)}">${amFormatAngka(r.Total)}</td>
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
   Picker COA - satu modal #modalPerkiraan untuk #form (Daftar) dan #pageMaster (item master).
   - #form: sumber 'semua' (amortisasilistperkiraan, Tipe 1 semua user). Form asal disembunyikan
     dulu (tanpa modal bertumpuk); begitu picker tertutup dengan cara apa pun, handler
     'hidden.bs.modal' di document.ready membuka form asal lagi. Form hanya di-show ulang, tidak
     di-reset (bukaForm hanya dipanggil dari tombol Tambah / Koreksi).
   - #pageMaster: sumber 'user' (amortisasilistperkiraanuser, Tipe 1 + akses user). Tidak ada modal
     form yang disembunyikan; picker langsung dibuka di atas halaman. Kode COA yang sudah dipilih
     di sisi lawan tidak ditampilkan (Debet dan Kredit tidak boleh sama).
   ========================================================================== */
function amBukaPerkiraan (idModalForm, sisi) {
  if (amPerkiraanTarget) { return }
  let sumber = idModalForm === 'pageMaster' ? 'user' : 'semua'

  let tampilkan = function (daftar) {
    let kecuali = ''
    if (sumber === 'user') {
      kecuali = ($('#' + AM_COA_ID.pageMaster[sisi === 'debet' ? 'kredit' : 'debet'][0]).val() || '').trim()
    }
    if (!amIsiTabelPerkiraan(sumber, daftar, kecuali)) {
      alertify.warning('Perkiraan tidak ditemukan')
      return
    }
    amPerkiraanTarget = { modal: idModalForm, sisi }
    $('#tabel_perkiraan_filter input').val('')
    if (sumber === 'user') {
      $('#modalPerkiraan').modal('show')
    } else {
      $('#' + idModalForm).one('hidden.bs.modal', function () { $('#modalPerkiraan').modal('show') })
      $('#' + idModalForm).modal('hide')
    }
  }

  let cache = sumber === 'user' ? amPerkiraanUserCache : amPerkiraanCache
  if (cache) { tampilkan(cache); return }

  $.ajax({
    url: sumber === 'user' ? "{!! url('amortisasilistperkiraanuser') !!}" : "{!! url('amortisasilistperkiraan') !!}",
    type: 'get',
    success: function (rows) {
      rows = rows || []
      if (sumber === 'user') { amPerkiraanUserCache = rows } else { amPerkiraanCache = rows }
      tampilkan(rows)
    },
    error: amError
  })
}

// Isi ulang #tabel_perkiraan dari $daftar (tanpa baris dengan kode $kecuali) bila sumber atau
// pengecualiannya berubah sejak terakhir diisi. Hasil: jumlah baris yang ditampilkan.
function amIsiTabelPerkiraan (sumber, daftar, kecuali) {
  amPerkiraanAktif = daftar
  let kecualiKunci = String(kecuali || '').trim().toLowerCase()

  if (sumber === amPerkiraanSumber && kecualiKunci === amPerkiraanKecuali && $.fn.DataTable.isDataTable('#tabel_perkiraan')) {
    // Buka ulang: hapus pencarian dan urutan hasil klik header sebelumnya, kembali ke urutan server
    $('#tabel_perkiraan').DataTable().search('').order([]).draw()
    return $('#tabel_perkiraan').DataTable().rows().count()
  }

  let html = ''
  let jumlah = 0
  daftar.forEach((r, i) => {
    if (kecualiKunci && String(r.Perkiraan).trim().toLowerCase() === kecualiKunci) { return }
    jumlah++
    html += `<tr class="pick-row" onclick="amPilihPerkiraan(${i})">
      <td>${amEsc(r.Perkiraan)}</td>
      <td>${amEsc(r.Keterangan)}</td>
      <td>${amEsc(r.Simbol)}</td>
    </tr>`
  })
  document.getElementById('tabel_perkiraan_data').innerHTML = html
  if (!jumlah) {
    if ($.fn.DataTable.isDataTable('#tabel_perkiraan')) { $('#tabel_perkiraan').DataTable().destroy() }
    document.getElementById('tabel_perkiraan_data').innerHTML = ''
    amPerkiraanSumber = null
    return 0
  }
  // order: [] = tanpa urutan awal (header tidak ditandai); urutan baris = urutan dari server (order by Perkiraan)
  pickerKasInit('tabel_perkiraan', { order: [] })
  amPerkiraanSumber = sumber
  amPerkiraanKecuali = kecualiKunci
  return jumlah
}

function amPilihPerkiraan (i) {
  let r = amPerkiraanAktif && amPerkiraanAktif[i]
  if (!r || !amPerkiraanTarget) { return }
  amIsiCoa(amPerkiraanTarget.modal, amPerkiraanTarget.sisi, String(r.Perkiraan).trim(), r.Keterangan || '')
  $('#modalPerkiraan').modal('hide')
}

function amKosongkanCoa (idModalForm, sisi) {
  amIsiCoa(idModalForm, sisi, '', '')
}

// Tulis kode + nama COA ke input kode / nama (AM_COA_ID) milik form yang sedang memilih.
function amIsiCoa (idModalForm, sisi, kode, nama) {
  let id = AM_COA_ID[idModalForm][sisi]
  $('#' + id[0]).val(kode)
  $('#' + id[1]).val(nama)
}

/* ==========================================================================
   Angka eksak untuk halaman Master / modal eksekusi (BigInt, sama dengan hitungJumlahRp() di
   controller): Jumlah Rp = round-half-up(Jumlah x Kurs, 2 desimal). Hanya untuk tampilan;
   server selalu menghitung ulang.
   ========================================================================== */
// Teks input nominal tanpa separator ribuan.
function amTeksAngka (val) {
  return String(val === null || val === undefined ? '' : val).replace(/,/g, '').trim()
}

// Teks desimal -> 'x.yy..' dengan tepat $skala desimal ('' bila bukan angka tak negatif).
function amNormDesimal (teks, skala) {
  let m = /^(\d*)(?:\.(\d*))?$/.exec(String(teks === null || teks === undefined ? '' : teks).trim())
  if (!m) { return '' }
  let bulat = (m[1] || '0').replace(/^0+(?=\d)/, '')
  return bulat + '.' + (m[2] || '').padEnd(skala, '0').slice(0, skala)
}

// Teks desimal -> BigInt pada skala 10^$skala (kelebihan desimal dipotong).
function amKeSkala (teks, skala) {
  let n = amNormDesimal(teks, skala)
  if (n === '') {
    let angka = Number(teks)
    n = amNormDesimal((isFinite(angka) && angka >= 0 ? angka : 0).toFixed(skala), skala)
  }
  return BigInt(n.replace('.', ''))
}

// BigInt sen -> '1,234.50'.
function amFormatSen (sen) {
  let minus = sen < 0n
  let s = (minus ? -sen : sen).toString().padStart(3, '0')
  return (minus ? '-' : '') + s.slice(0, -2).replace(/\B(?=(\d{3})+(?!\d))/g, ',') + '.' + s.slice(-2)
}

// Jumlah (teks, 2 desimal) x Kurs (teks, 4 desimal) -> BigInt sen, dibulatkan half-up.
function amRpSen (jumlah, kurs) {
  let p = amKeSkala(jumlah, 2) * amKeSkala(kurs, 4)
  let sen = p / 10000n
  if (p % 10000n >= 5000n) { sen += 1n }
  return sen
}

/* ==========================================================================
   Master Amortisasi: halaman Tambah / Koreksi (#pageMaster), Hapus, Nonaktif - Aktif
   Item rincian hanya ada di array msItems sampai Simpan halaman ditekan.
   ========================================================================== */
// Valas dimuat sekali dari amortisasilistvalas, lalu mengisi dropdown #ms_item_valas.
function amMuatValas (sesudah) {
  if (amValasCache) { if (sesudah) { sesudah() } return }
  $.ajax({
    url: "{!! url('amortisasilistvalas') !!}",
    type: 'get',
    success: function (rows) {
      amValasCache = rows || []
      let html = ''
      amValasCache.forEach((r) => {
        let kode = String(r.KODEVLS).trim()
        html += `<option value="${amEsc(kode)}">${amEsc(kode)} - ${amEsc(r.NAMAVLS)}</option>`
      })
      document.getElementById('ms_item_valas').innerHTML = html
      if (sesudah) { sesudah() }
    },
    error: amError
  })
}

// Kurs default valas dari DBVALAS.KURS, 4 desimal.
function amKursValas (kode) {
  let r = (amValasCache || []).find((v) => String(v.KODEVLS).trim() === kode)
  let kurs = r ? Number(r.KURS) : 1
  return amNormDesimal((isFinite(kurs) && kurs > 0 ? kurs : 1).toFixed(4), 4)
}

function amTampilKursMs (kurs) {
  msItemKurs = kurs
  $('#ms_item_kurs').val(amFormatAngka(kurs, 4))
  amPreviewRpMs()
}

function amGantiValasMs () {
  amTampilKursMs(amKursValas($('#ms_item_valas').val()))
}

function amGantiDevisiMs () {
  amDevisiTerakhir = $('#ms_item_devisi').val() || ''
}

// Default devisi item baru (seperti mkSetDevisiDefault di Memorial): satu-satunya opsi bila hanya
// ada satu, selain itu devisi terakhir yang dipakai di halaman ini.
function amSetDevisiDefaultMs () {
  let opsi = $('#ms_item_devisi option').filter(function () { return this.value !== '' }).map(function () { return this.value }).get()
  let sel = document.getElementById('ms_item_devisi')
  if (opsi.length === 1) {
    sel.value = opsi[0]
    amDevisiTerakhir = sel.value
    return
  }
  sel.value = opsi.indexOf(amDevisiTerakhir) !== -1 ? amDevisiTerakhir : ''
}

// Pilih opsi pada <select>; kalau tidak ada (mis. valas / devisi tersimpan sudah dihapus) opsinya ditambahkan.
function amPilihOpsi (idSelect, nilai, teks) {
  let ada = $('#' + idSelect + ' option').filter(function () { return this.value === nilai }).length
  if (!ada) { $('#' + idSelect).append(`<option value="${amEsc(nilai)}">${amEsc(teks || nilai)}</option>`) }
  $('#' + idSelect).val(nilai)
}

// Preview Jumlah Rp di form item (hanya tampilan).
function amPreviewRpMs () {
  let jumlah = amNormDesimal(amTeksAngka($('#ms_item_jumlah').val()), 2) || '0.00'
  $('#ms_item_jumlahrp').val(amFormatSen(amRpSen(jumlah, msItemKurs)))
}

// Hanya dipanggil dari tombol Tambah / Koreksi (bukan saat picker COA ditutup), jadi item yang
// sedang diketik tidak hilang. $detail = baris dari spDetailMaster (membawa Urut dari server).
// Seperti Memorial/Koreksi, tidak ada tombol Simpan halaman: tiap item langsung disimpan ke DB
// (beserta header) lewat submitItemMs(), dan master baru dibuat saat item pertama disimpan.
function bukaHalamanMaster (mode, data, jmlDiproses, detail) {
  modeFormMaster = mode
  $('#msJudul').text(mode === 'edit' ? '' : '')
  amResetHeaderMs()
  amKunciMs(false)
  amTerapkanMaster(data, jmlDiproses, detail)

  msEditUrut = null
  msItemSnap = ''
  $('#msFormItem').hide()
  amMuatValas()

  $('#pageUtama').hide()
  $('#pageMaster').show()
  window.scrollTo(0, 0)
}

// Isi header + grid dari data server (atau kosong untuk master baru) dan catat isi header
// sebagai "terakhir dimuat / disimpan". Form item tidak disentuh. $jagaHeader = true: input
// Keterangan / Tanggal Awal TIDAK ditimpa (user mengetik selagi item disimpan); yang dicatat
// sebagai "tersimpan" adalah header dari server, jadi simpan otomatis menyusul untuk ketikan itu.
function amTerapkanMaster (data, jmlDiproses, detail, jagaHeader) {
  let terkunci = !!data && Number(jmlDiproses) > 0
  $('#ms_kode').val(data ? data.Kode : '')
  if (data && jagaHeader) {
    msHeaderSnap = JSON.stringify([String(data.Keterangan || '').trim(), data.TanggalAwal])
    $('#ms_tanggalawal').prop('disabled', terkunci)
  } else {
    $('#ms_keterangan').val(data ? data.Keterangan : '')
    $('#ms_tanggalawal').val(data ? data.TanggalAwal : amHariIni()).prop('disabled', terkunci)
    msHeaderSnap = amIsiHeaderMs()
  }
  $('#ms_catatan').toggle(terkunci)

  msItems = (detail || []).map((d) => ({
    urut: Number(d.Urut),
    devisi: String(d.Devisi).trim(),
    namadevisi: d.NamaDevisi || String(d.Devisi).trim(),
    valas: String(d.Valas).trim(),
    kurs: amNormDesimal(String(d.Kurs), 4),
    jumlah: amNormDesimal(String(d.Jumlah), 2),
    keterangan: d.Keterangan || '',
    ketdetail: d.KetDetail || '',
    coadebet: d.coadebet ? String(d.coadebet).trim() : '',
    namadebet: d.NamaDebet || '',
    coakredit: d.coakredit ? String(d.coakredit).trim() : '',
    namakredit: d.NamaKredit || ''
  }))
  amRenderGridMs()
}

// Isi header saat ini sebagai teks (untuk membandingkan dengan yang terakhir dimuat / disimpan).
function amIsiHeaderMs () {
  return JSON.stringify([$('#ms_keterangan').val().trim(), $('#ms_tanggalawal').val()])
}

// Master sudah ada di DB (item pertama tersimpan): judul jadi Koreksi dan Kode tampil.
function amSetKodeMs (kode) {
  $('#ms_kode').val(kode)
  modeFormMaster = 'edit'
  $('#msJudul').text('Master Amortisasi')
}

// Muat ulang header + item dari server (spDetailMaster) sebagai sumber kebenaran; kunci
// penyimpanan dibuka setelah selesai. $sesudah dipanggil bila berhasil.
function amMuatUlangMaster (kode, sesudah) {
  $.ajax({
    url: "{!! url('amortisasispdetailmaster') !!}",
    type: 'post',
    data: { _token: $('#_token').val(), kode },
    success: function (res) {
      // Header diketik ulang selagi item disimpan (beda dari yang terkirim): jangan ditimpa.
      let jaga = msHeaderDikirim !== null && amIsiHeaderMs() !== msHeaderDikirim
      amTerapkanMaster(res.header, res.JmlDiproses, res.detail, jaga)
      if (sesudah) { sesudah() }
    },
    error: function (err) {
      amError(err)
      if (err && err.status === 404) { amKembaliKeUtama() }
    },
    complete: function () {
      msHeaderDikirim = null
      amKunciMs(false)
    }
  })
}

/* ---------- Simpan otomatis header master (Tanggal Awal, Keterangan) ---------- */
// Teks status di samping Keterangan. jenis: 'info' (abu), 'ok' (hijau), 'err' (merah);
// $pudar = hapus teks setelah 2 detik.
function amStatusHeaderMs (teks, jenis, pudar) {
  clearTimeout(msHdrFade)
  $('#ms_status_header').removeClass('text-muted text-success text-danger')
    .addClass(jenis === 'err' ? 'text-danger' : (jenis === 'ok' ? 'text-success' : 'text-muted'))
    .text(teks)
  if (pudar) { msHdrFade = setTimeout(function () { $('#ms_status_header').text('') }, 2000) }
}

// Batalkan semua yang tertunda (dipanggil saat halaman master dibuka / ditinggalkan): timer, antrean,
// dan respons simpan yang masih berjalan (nomor permintaan dimajukan, jadi respons lamanya diabaikan).
function amResetHeaderMs () {
  clearTimeout(msHdrTimer)
  msHdrTimer = null
  msHdrBusy = false
  msHdrPending = false
  msHdrSelesai = []
  msHdrPesan = ''
  msHeaderDikirim = null
  msHdrSeq++
  amStatusHeaderMs('', 'info')
}

// Dipanggil tiap input / change Tanggal Awal & Keterangan: mulai ulang hitung mundur 500 ms.
function amJadwalHeaderMs () {
  clearTimeout(msHdrTimer)
  msHdrTimer = setTimeout(function () {
    msHdrTimer = null
    amAutoSimpanHeaderMs()
  }, AM_DEBOUNCE_HEADER)
}

// Panggil (dan kosongkan) callback yang menunggu header sinkron.
function amSelesaiHeaderMs (berhasil) {
  let antrean = msHdrSelesai
  msHdrSelesai = []
  antrean.forEach(function (f) { f(berhasil) })
}

// Simpan header master yang sudah ada bila beda dari yang terakhir tersimpan. Satu permintaan pada
// satu waktu: selagi ada yang berjalan (atau item sedang disimpan, yang membawa header sendiri)
// hanya ditandai pending dan dijalankan ulang sesudahnya. $sesudah(berhasil) dipanggil begitu header
// sinkron dengan server (true) atau gagal / tidak valid (false).
function amAutoSimpanHeaderMs (sesudah) {
  if (sesudah) { msHdrSelesai.push(sesudah) }
  if (msHdrBusy || msSimpan) { msHdrPending = true; return }
  msHdrPending = false

  let kode = $('#ms_kode').val()
  if (!kode) {
    // Master baru: dibuat saat item pertama disimpan (bersama header).
    if (amIsiHeaderMs() !== msHeaderSnap) { amStatusHeaderMs('Header tersimpan saat item pertama disimpan', 'info', true) }
    amSelesaiHeaderMs(true)
    return
  }
  let isi = amIsiHeaderMs()
  if (isi === msHeaderSnap) { amSelesaiHeaderMs(true); return }

  let [keterangan, tanggalawal] = JSON.parse(isi)
  if (!keterangan) { amStatusHeaderMs('Keterangan harus diisi', 'err'); amSelesaiHeaderMs(false); return }
  if (!tanggalawal) { amStatusHeaderMs('Tanggal Awal harus diisi', 'err'); amSelesaiHeaderMs(false); return }

  msHdrBusy = true
  let seq = ++msHdrSeq
  amStatusHeaderMs('Menyimpan…', 'info')
  $.ajax({
    url: "{!! url('amortisasispsimpanheadermaster') !!}",
    type: 'post',
    data: { _token: $('#_token').val(), kode, keterangan, tanggalawal },
    success: function (res) {
      if (seq !== msHdrSeq) { return }
      msHdrBusy = false
      if (res && res.ok == 1) {
        msHeaderSnap = isi   // yang TERKIRIM, bukan isi input sekarang (mungkin sudah diketik lagi)
        msHdrPesan = ''
        amStatusHeaderMs('Tersimpan', 'ok', true)
        if (msHdrPending) { amAutoSimpanHeaderMs() } else { amSelesaiHeaderMs(true) }
      } else {
        amStatusHeaderMs('Gagal menyimpan header', 'err')
        amSelesaiHeaderMs(false)
      }
    },
    error: function (err) {
      if (seq !== msHdrSeq) { return }
      msHdrBusy = false
      let pesan = err && err.responseJSON && err.responseJSON.message
      if (err && err.status === 404) {
        // Master sudah dihapus di tempat lain: tidak ada lagi yang bisa disimpan.
        alertify.warning(pesan || 'Data master amortisasi tidak ditemukan. Data dimuat ulang.')
        amKembaliKeUtama()
        return
      }
      if (err && err.status === 419) { pesan = 'Sesi habis, silahkan refresh browser' }
      pesan = pesan || 'Terjadi kesalahan silahkan refresh browser'
      amStatusHeaderMs(pesan, 'err')   // nilai yang diketik user tetap tampil, tidak dikembalikan
      if (pesan !== msHdrPesan) { msHdrPesan = pesan; amError(err) }
      // Ada ketikan baru selagi menunggu: coba lagi dengan nilai terbaru; selain itu berhenti.
      if (msHdrPending && amIsiHeaderMs() !== isi) { amAutoSimpanHeaderMs() } else { msHdrPending = false; amSelesaiHeaderMs(false) }
    }
  })
}

// Selama permintaan simpan / hapus berjalan, tombol Simpan item, Tambah, Edit dan Hapus dinonaktifkan.
function amKunciMs (kunci) {
  msSimpan = kunci
  $('#buttonSimpanItemMs, #buttonAddItemMs, #msGridData .btn').prop('disabled', kunci)
  // Simpan otomatis header yang tertahan selagi item disimpan. Ditunda satu tick: kalau kunci
  // dipasang lagi (muat ulang setelah galat) amAutoSimpanHeaderMs akan menahannya lagi.
  if (!kunci && msHdrPending && !msHdrBusy) { setTimeout(function () { amAutoSimpanHeaderMs() }, 0) }
}

// Galat dari simpan / hapus item. Pesan "dimuat ulang" berarti data di server sudah berubah:
// grid dimuat ulang dari server supaya Urut yang dipakai tidak basi.
function amErrorItemMs (err) {
  amKunciMs(false)
  amError(err)
  let pesan = err && err.responseJSON && err.responseJSON.message
  let kode = $('#ms_kode').val()
  if (pesan && pesan.indexOf('dimuat ulang') !== -1 && kode) {
    msEditUrut = null
    $('#msFormItem').hide()
    amKunciMs(true)
    amMuatUlangMaster(kode)
  }
}

function amRenderGridMs () {
  let html = ''
  let total = 0n
  let nonaktif = msSimpan ? ' disabled' : ''
  msItems.forEach((it, i) => {
    let rp = amRpSen(it.jumlah, it.kurs)
    total += rp
    html += `<tr>
      <td>${amEsc(it.namadevisi || it.devisi)}</td>
      <td>${amCoaTeks(it.coadebet, it.namadebet)}</td>
      <td>${amCoaTeks(it.coakredit, it.namakredit)}</td>
      <td>${amEsc(it.keterangan)}</td>
      <td>${amEsc(it.valas)}</td>
      <td class="text-right">${amFormatSen(amKeSkala(it.jumlah, 2))}</td>
      <td class="text-right">${amFormatSen(rp)}</td>
      <td class="text-center">
        <button class="btn btn-success btn-sm" type="button" title="Edit" onclick="buttonEditItemMs(${i})"${nonaktif}><i class="bi bi-pen"></i></button>
        <button class="btn btn-danger btn-sm" type="button" title="Hapus" onclick="buttonHapusItemMs(${i})"${nonaktif}><i class="bi bi-trash"></i></button>
      </td>
    </tr>`
  })
  if (!msItems.length) { html = '<tr><td colspan="8" class="text-center">Belum ada data</td></tr>' }
  document.getElementById('msGridData').innerHTML = html
  $('#msGridTotal').text(amFormatSen(total))
}

function buttonAddMaster () {
  bukaHalamanMaster('add', null, 0, [])
}

function buttonKoreksiMaster (kode) {
  $.ajax({
    url: "{!! url('amortisasispdetailmaster') !!}",
    type: 'post',
    data: { _token: $('#_token').val(), kode },
    success: function (res) {
      bukaHalamanMaster('edit', res.header, res.JmlDiproses, res.detail)
    },
    error: amError
  })
}

// Kembali ke halaman utama (tab Master), lalu muat ulang semua tabel.
function amKembaliKeUtama () {
  amResetHeaderMs()
  $('#msFormItem').hide()
  $('#pageMaster').hide()
  $('#pageUtama').show()
  $('#nav-master-tab').tab('show')
  muatSemua()
  amAdjustTabel()
}

function amAdjustTabel () {
  ['#tabel', '#tabel2', '#tabel3'].forEach((id) => {
    if ($.fn.DataTable.isDataTable(id)) { $(id).DataTable().columns.adjust() }
  })
}

// Isi form item saat ini sebagai teks (dasar pembanding "ada isian yang belum disimpan").
function amSnapItemMs () {
  return JSON.stringify([
    $('#ms_item_devisi').val(), $('#ms_item_valas').val(), $('#ms_item_jumlah').val(),
    $('#ms_item_keterangan').val(), $('#ms_item_ketdetail').val(),
    $('#ms_item_coadebet').val(), $('#ms_item_coakredit').val()
  ])
}

// Kembali / Close. Master yang sudah ada: header yang tertunda (timer debounce / beda dari yang
// tersimpan / sedang disimpan) disimpan dulu, lalu kembali; gagal = tetap di halaman. Form item
// terbuka dengan isian belum tersimpan tetap minta konfirmasi. Master baru: header baru tersimpan
// bersama item pertama, jadi perubahan header / item yang belum disimpan minta konfirmasi.
function buttonKembaliMaster () {
  let itemBerubah = $('#msFormItem').is(':visible') && amSnapItemMs() !== msItemSnap

  if ($('#ms_kode').val()) {
    let lanjut = function () {
      if (!itemBerubah) { amKembaliKeUtama(); return }
      alertify.confirm('Perubahan Belum Disimpan', 'Isian item belum disimpan. Kembali tanpa menyimpan?',
        function () { amKembaliKeUtama() },
        function () {}
      ).set('labels', { ok: 'Kembali', cancel: 'Tetap di sini' })
    }
    if (msHdrTimer === null && !msHdrBusy && !msHdrPending && amIsiHeaderMs() === msHeaderSnap) { lanjut(); return }
    clearTimeout(msHdrTimer)
    msHdrTimer = null
    amAutoSimpanHeaderMs(function (berhasil) { if (berhasil) { lanjut() } })
    return
  }

  let headerBerubah = amIsiHeaderMs() !== msHeaderSnap
  if (!headerBerubah && !itemBerubah) { amKembaliKeUtama(); return }
  alertify.confirm('Perubahan Belum Disimpan', 'Perubahan belum disimpan. Master baru dan header-nya baru tersimpan saat item pertama disimpan. Kembali tanpa menyimpan?',
    function () { amKembaliKeUtama() },
    function () {}
  ).set('labels', { ok: 'Kembali', cancel: 'Tetap di sini' })
}

/* ---------- Item rincian (form #msFormItem) ---------- */
function buttonTambahItemMs () {
  if (msSimpan) { return }
  if (msItems.length >= AM_MAX_BARIS_MASTER) {
    alertify.warning('Rincian COA maksimal ' + AM_MAX_BARIS_MASTER + ' baris')
    return
  }
  amBukaFormItemMs(-1)
}

function buttonEditItemMs (i) {
  if (msSimpan) { return }
  amBukaFormItemMs(i)
}

// $idx = -1: item baru; >= 0: edit msItems[idx] (kurs tersimpan dipertahankan sampai valas diganti).
// msEditUrut = Urut dari server item yang diedit (null = item baru).
function amBukaFormItemMs (idx) {
  amMuatValas(function () {
    let it = idx >= 0 ? msItems[idx] : null
    msEditUrut = it ? it.urut : null
    $('#ms_item_judul').text(it ? 'Edit Item' : 'Add Item')

    if (it) {
      amPilihOpsi('ms_item_devisi', it.devisi, it.namadevisi)
      amPilihOpsi('ms_item_valas', it.valas, it.valas)
      amTampilKursMs(it.kurs)
    } else {
      amSetDevisiDefaultMs()
      let adaIdr = $('#ms_item_valas option').filter(function () { return this.value === 'IDR' }).length
      $('#ms_item_valas').val(adaIdr ? 'IDR' : ($('#ms_item_valas option:first').val() || ''))
      amTampilKursMs(amKursValas($('#ms_item_valas').val()))
    }
    $('#ms_item_jumlah').val(it ? amFormatSen(amKeSkala(it.jumlah, 2)) : '')
    $('#ms_item_keterangan').val(it ? it.keterangan : '')
    $('#ms_item_ketdetail').val(it ? it.ketdetail : '')
    $('#ms_item_coadebet').val(it ? it.coadebet : '')
    $('#ms_item_namadebet').val(it ? it.namadebet : '')
    $('#ms_item_coakredit').val(it ? it.coakredit : '')
    $('#ms_item_namakredit').val(it ? it.namakredit : '')
    amPreviewRpMs()
    msItemSnap = amSnapItemMs()

    $('#msFormItem').show()
    document.getElementById('msFormItem').scrollIntoView({ behavior: 'smooth', block: 'start' })
  })
}

function buttonBatalItemMs () {
  msEditUrut = null
  $('#msFormItem').hide()
}

// Header yang ikut dikirim bersama setiap simpan / hapus item; null (+ peringatan) bila tidak lengkap.
function amHeaderUntukKirimMs () {
  let keterangan = $('#ms_keterangan').val().trim()
  let tanggalawal = $('#ms_tanggalawal').val()
  if (!keterangan) { alertify.warning('Keterangan harus diisi'); return null }
  if (!tanggalawal) { alertify.warning('Tanggal Awal harus diisi'); return null }
  return { keterangan, tanggalawal }
}

// Simpan item ke DB bersama header (item pertama membuat master + Kode baru). Validasi di client
// hanya kemudahan; server memvalidasi ulang semuanya. Berhasil: grid dimuat ulang dari server.
function submitItemMs () {
  if (msSimpan) { return }
  let devisi = ($('#ms_item_devisi').val() || '').trim()
  let valas = ($('#ms_item_valas').val() || '').trim()
  let jumlah = amNormDesimal(amTeksAngka($('#ms_item_jumlah').val()), 2)
  let coaDebet = $('#ms_item_coadebet').val().trim()
  let coaKredit = $('#ms_item_coakredit').val().trim()

  if (!devisi) { alertify.warning('Devisi wajib diisi'); return }
  if (!valas) { alertify.warning('Valas wajib diisi'); return }
  if (jumlah === '' || !(amKeSkala(jumlah, 2) > 0n)) { alertify.warning('Jumlah harus lebih dari 0'); return }
  if (!coaDebet) { alertify.warning('COA Debet wajib diisi'); return }
  if (!coaKredit) { alertify.warning('COA Kredit wajib diisi'); return }
  if (coaDebet.toLowerCase() === coaKredit.toLowerCase()) { alertify.warning('COA Debet dan Kredit tidak boleh sama'); return }
  if (msEditUrut === null && msItems.length >= AM_MAX_BARIS_MASTER) {
    alertify.warning('Rincian COA maksimal ' + AM_MAX_BARIS_MASTER + ' baris')
    return
  }
  // Simpan header otomatis yang sedang berjalan harus selesai dulu (urutan tulis di server).
  if (msHdrBusy) { alertify.warning('Header sedang disimpan, coba lagi sebentar'); return }
  let header = amHeaderUntukKirimMs()
  if (!header) { return }

  msHeaderDikirim = amIsiHeaderMs()
  amKunciMs(true)
  $.ajax({
    url: "{!! url('amortisasispsimpanitemmaster') !!}",
    type: 'post',
    data: {
      _token: $('#_token').val(),
      kode: $('#ms_kode').val(),
      keterangan: header.keterangan,
      tanggalawal: header.tanggalawal,
      urut: msEditUrut === null ? '' : msEditUrut,
      item: {
        devisi,
        valas,
        kurs: msItemKurs,
        jumlah,
        keterangan: $('#ms_item_keterangan').val().trim(),
        ketdetail: $('#ms_item_ketdetail').val().trim(),
        coadebet: coaDebet,
        coakredit: coaKredit
      }
    },
    success: function (res) {
      if (res && res.ok == 1) {
        alertify.success('Item tersimpan')
        amSetKodeMs(res.kode)
        amMuatUlangMaster(res.kode, function () {
          msEditUrut = null
          $('#msFormItem').hide()
        })
      } else {
        amKunciMs(false)
      }
    },
    error: amErrorItemMs
  })
}

// Hapus item di DB (beserta simpan header). Item terakhir = hapus seluruh master.
function buttonHapusItemMs (i) {
  if (msSimpan) { return }
  let it = msItems[i]
  let kode = $('#ms_kode').val()
  if (!it || !kode) { return }
  if (msHdrBusy) { alertify.warning('Header sedang disimpan, coba lagi sebentar'); return }
  let terakhir = msItems.length === 1
  let teks = terakhir ? `Ini item terakhir. Master ${amEsc(kode)} akan dihapus. Lanjutkan?` : 'Hapus item ini dari rincian?'

  alertify.confirm('Hapus Item', teks,
    function () {
      if (msSimpan) { return }
      if (msHdrBusy) { alertify.warning('Header sedang disimpan, coba lagi sebentar'); return }
      let header = amHeaderUntukKirimMs()
      if (!header) { return }

      msHeaderDikirim = amIsiHeaderMs()
      amKunciMs(true)
      $.ajax({
        url: "{!! url('amortisasisphapusitemmaster') !!}",
        type: 'post',
        data: { _token: $('#_token').val(), kode, urut: it.urut, keterangan: header.keterangan, tanggalawal: header.tanggalawal },
        success: function (res) {
          if (res && res.ok == 1 && Number(res.masterDihapus) === 1) {
            alertify.success(`Master ${kode} telah dihapus`)
            amKunciMs(false)
            amKembaliKeUtama()
          } else if (res && res.ok == 1) {
            alertify.success('Item terhapus')
            amMuatUlangMaster(kode, function () {
              if (msEditUrut === it.urut) { msEditUrut = null; $('#msFormItem').hide() }
            })
          } else {
            amKunciMs(false)
          }
        },
        error: amErrorItemMs
      })
    },
    function () {}
  ).set('labels', { ok: 'Hapus', cancel: 'Batal' })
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
// 'eksekusi': Jumlah berupa input (isi awal = default master), Jumlah Rp live = Jumlah x Kurs
// tersimpan, tombol Eksekusi tampil.
// 'lihat': Jumlah teks, Jumlah Rp dari snapshot, tombol Eksekusi disembunyikan, badge Status tampil.
function amRenderRincianBulan (res, detail, mode) {
  let lihat = mode === 'lihat'
  eksekusiMasterTarget = lihat ? null : { kode: res.Kode, tanggal: res.Tanggal }
  ekDetail = detail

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
  let total = 0n
  detail.forEach((d, i) => {
    let kurs = amNormDesimal(String(d.Kurs), 4)
    let jumlahTeks = amFormatSen(amKeSkala(String(d.Jumlah), 2))
    let rp = lihat ? amKeSkala(String(d.JumlahRp), 2) : amRpSen(String(d.Jumlah), kurs)
    total += rp
    let jumlahCell = lihat
      ? jumlahTeks
      : `<input type="text" inputmode="decimal" class="form-control text-right ek-jumlah" value="${amEsc(jumlahTeks)}" autocomplete="off">`
    html += `<tr data-urut="${Number(d.Urut)}" data-kurs="${amEsc(kurs)}">
      <td class="text-center">${i + 1}</td>
      <td>${amEsc(d.NamaDevisi || d.Devisi)}</td>
      <td>${amCoaTeks(d.coadebet, d.NamaDebet)}</td>
      <td>${amCoaTeks(d.coakredit, d.NamaKredit)}</td>
      <td>${amEsc(d.Keterangan)}</td>
      <td>${amEsc(d.Valas)}</td>
      <td class="text-right">${amFormatAngka(kurs, 4)}</td>
      <td class="text-right">${jumlahCell}</td>
      <td class="text-right ek-rp">${amFormatSen(rp)}</td>
    </tr>`
  })
  document.getElementById('ek_detail_body').innerHTML = html
  $('#ek_total').text(amFormatSen(total))

  $('#modalEksekusiMaster').modal('show')
}

// Hitung ulang Jumlah Rp tiap baris (Jumlah x Kurs tersimpan) dan total pada modal eksekusi.
function amHitungTotalEk () {
  let total = 0n
  $('#ek_detail_body tr').each(function () {
    let jumlah = amNormDesimal(amTeksAngka($(this).find('.ek-jumlah').val()), 2) || '0.00'
    let rp = amRpSen(jumlah, $(this).attr('data-kurs'))
    $(this).find('.ek-rp').text(amFormatSen(rp))
    total += rp
  })
  $('#ek_total').text(amFormatSen(total))
}

// Kirim Jumlah tiap baris (kode + tanggal bulan itu). COA, valas, kurs dan himpunan baris tidak
// bisa diubah; server menghitung ulang Jumlah Rp dari Kurs tersimpan.
function submitEksekusiMaster () {
  if (!eksekusiMasterTarget) { return }

  let detail = []
  let pesan = ''
  $('#ek_detail_body tr').each(function (i) {
    let jumlah = amNormDesimal(amTeksAngka($(this).find('.ek-jumlah').val()), 2)
    if (jumlah === '' || !(amKeSkala(jumlah, 2) > 0n)) { pesan = `Baris ${i + 1}: Jumlah harus lebih dari 0`; return false }
    // Sertakan apa yang ditampilkan modal untuk baris ini, supaya server menolak bila baris itu
    // sudah berubah (urut sama tetapi COA / valas / kurs berbeda).
    let urut = Number($(this).attr('data-urut'))
    let d = ekDetail.find((x) => Number(x.Urut) === urut)
    if (!d) { pesan = `Baris ${i + 1}: rincian tidak ditemukan`; return false }
    detail.push({
      urut,
      jumlah,
      coadebet: String(d.coadebet).trim(),
      coakredit: String(d.coakredit).trim(),
      valas: String(d.Valas).trim(),
      kurs: amNormDesimal(String(d.Kurs), 4)
    })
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
  let total = 0n
  rows.forEach((r) => {
    let coaDebet = amCoaTeks(r.coadebet, r.NamaDebet)
    let coaKredit = amCoaTeks(r.coakredit, r.NamaKredit)
    if (r.Jenis === 'M' && Number(r.JmlCoa) !== 1) {
      coaDebet = coaKredit = `${Number(r.JmlCoa)} COA`
    }
    total += amKeSkala(String(r.Nilai), 2)
    html += `<tr>
      <td>${amEsc(r.Kode)}</td>
      <td>${amEsc(r.Keterangan)}</td>
      <td>${amFormatTanggal(r.Tanggal)}</td>
      <td>${coaDebet}</td>
      <td>${coaKredit}</td>
      <td class="text-right">${amFormatAngka(r.Nilai)}</td>
    </tr>`
  })
  document.getElementById('eb_detail_body').innerHTML = html
  $('#eb_total').text(amFormatSen(total))

  $('#ebJudul').text('Eksekusi Semua \u2014 ' + (res.Bulan || ''))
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
    `(${Number(r.JmlCoa)} COA, total Rp ${amFormatAngka(r.Nilai)})?`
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

/* ==========================================================================
   Batalkan proses: baris Tereksekusi / Batal kembali ke Belum (Daftar dan master)
   ========================================================================== */
function amKirimBatalProses (url, data) {
  $.ajax({
    url,
    type: 'post',
    data: Object.assign({ _token: $('#_token').val() }, data),
    success: function (res) {
      if (res && res.ok == 1) {
        alertify.success('Jadwal telah dikembalikan ke Belum')
        muatSemua()
      }
    },
    error: amError
  })
}

function buttonBatalProses (kode, tanggal) {
  let r = amJadwal.find((x) => x.Jenis === 'A' && x.Kode === kode && x.Tanggal === tanggal)
  let statusTeks = r ? AM_STATUS[Number(r.Status)] : 'Tereksekusi / Batal'
  let dlgBatal = alertify.confirm('Batalkan Proses',
    `Kembalikan jadwal ${amEsc(kode)} tanggal ${amFormatTanggal(tanggal)} (${statusTeks}) ke Belum?`,
    function () { amKirimBatalProses("{!! url('amortisasispbatalproses') !!}", { kode, tanggal }) },
    function () {}
  ).set('labels', { ok: 'Batal', cancel: 'Tutup' })
  dlgBatal.elements.root.classList.add('ajs-app-buttons', 'is-danger')
}

function buttonBatalProsesMaster (idx) {
  let r = amJadwal[idx]
  if (!r) { return }
  let kode = r.Kode
  let tanggal = r.Tanggal
  let teks = `Kembalikan jadwal ${amEsc(kode)} tanggal ${amFormatTanggal(tanggal)} (${AM_STATUS[Number(r.Status)]}) ke Belum?`
  alertify.confirm('Batalkan Proses', teks,
    function () { amKirimBatalProses("{!! url('amortisasispbatalprosesmaster') !!}", { kode, tanggal }) },
    function () {}
  ).set('labels', { ok: 'Kembalikan', cancel: 'Tutup' })
}

</script>
@endsection

@extends('newmasterTest')
@section('buttons')

@endsection
@section('page-title', 'Surat Perintah Kerja')

{{-- Browser SPK (Surat Perintah Kerja) -- 1 tabel server-side, gaya SO/notareturpenjualan
     (po-list-page + toolbarMaster + data-table), BEDA dari produksibom yang 4 panel -- SPK
     tidak perlu pilih "induk" dulu kaya Barang->BOM, jadi satu tabel datar saja cukup.
     Baru tahap browse (Read) + Detail (buttonDetail(), modal item dbSPKDet) --
     Tambah/Koreksi/Cetak/Otorisasi/Batal Otorisasi masih placeholder ('belum tersedia'),
     menunggu spesifikasi dari senior (terutama isi buttonAdd()).
     DBSPK TIDAK punya kolom KodeMesin -- mesin ditentukan PER BARIS dbSPKDet lewat
     KodePrs -> DBMesin.KodePrs, lihat ProduksiSPKController::loadAll()/listDetail(). --}}
@section('css')
<link rel="stylesheet"
    href="{!! URL::asset('css/report-table.css') !!}?v={{ @filemtime(base_path('public/css/report-table.css')) ?: '1' }}">
<link rel="stylesheet"
    href="{!! URL::asset('css/po-table-header.css') !!}?v={{ @filemtime(base_path('public/css/po-table-header.css')) ?: '1' }}">
<link rel="stylesheet"
    href="{!! URL::asset('css/picker-kas.css') !!}?v={{ @filemtime(base_path('public/css/picker-kas.css')) ?: '1' }}">
<link rel="stylesheet"
    href="{!! URL::asset('css/produksi-oval.css') !!}?v={{ @filemtime(base_path('public/css/produksi-oval.css')) ?: '1' }}">
@endsection

@section('content')

<div id="contentContainer" class="container-fluid po-list-page">

  <input type="hidden" name="_token" id="_token" value="{!! csrf_token() !!}" />
  <input type="hidden" id="periode_bulan" value="{!! $periode->bulan !!}" />
  <input type="hidden" id="akses_isotorisasi1" value="{!! $akses->IsOtorisasi1 !!}" />
  <input type="hidden" id="periode_tahun" value="{!! $periode->tahun !!}" />

  <div class="card">
    <div class="card-body" style="padding:0;">

      {{-- Tombol Filter hijau di toolbar (modal #modalFilterMaster, MasterList.filter): status otorisasi.
           Nilainya dibaca loadAll() lewat #filterOtorisasi dan dikirim ke produksispkloadall.
           $slotFilter = filter Periode (rentang Tanggal SPK), pola & nama id SAMA PERSIS dengan
           so.blade.php (input_tanggalawal/input_tanggalakhir, class po-filter-wrap/po-filter-inp/
           po-filter-sep dari po-table-header.css yang sudah dimuat halaman ini) -- default
           awal/akhir bulan periode aktif. onchange-nya (onChangePeriodeSPK()) langsung reload
           #tabel lewat loadAll(), lihat di bawah. --}}
      @include('master.partials.toolbarMaster', [
        'slotFilter' => '
          <div class="po-filter-wrap">
            <label>Periode</label>
            <input type="date" onchange="onChangePeriodeSPK()" class="po-filter-inp" id="input_tanggalawal" value="' . \Carbon\Carbon::now()->month((int) $periode->bulan)->startOfMonth()->format('Y-m-d') . '">
            <span class="po-filter-sep">s/d</span>
            <input type="date" onchange="onChangePeriodeSPK()" class="po-filter-inp" id="input_tanggalakhir" value="' . \Carbon\Carbon::now()->month((int) $periode->bulan)->endOfMonth()->format('Y-m-d') . '">
          </div>
        ',
        'filterJudul' => 'Filter SPK',
        'filterIsi' => '
          <label for="filterOtorisasi">Status Otorisasi</label>
          <select id="filterOtorisasi" class="form-control">
            <option value="">Semua</option>
            <option value="0">Belum Otorisasi</option>
            <option value="1">Sudah Otorisasi</option>
          </select>
        ',
      ])

      {{-- Header interaktif (geser & sembunyikan kolom, disimpan per user) -- pola sama dengan
           halaman Master (masterbarang): <thead> diisi MasterList.headHtml() dari loadAll(),
           kolomnya didefinisikan di SPK_KOLOM. --}}
      <table id="tabel" class="data-table">
        <thead id="tabel_header" class="text-center">
          <tr>
            <th style="padding: 4px 12px;" scope="col">Actions</th>
          </tr>
        </thead>
        <tbody id="tabel_data" class="text-left"></tbody>
      </table>

    </div>
  </div>

</div>

<!-- Modal Tambah SPK -- header (DBSPK) dibuat implisit lewat Simpan Barang Jadi pertama
     (sp_SPKJD Choice='I'), BUKAN tombol "simpan header" terpisah -- lihat
     ProduksiSPKController::spSPKJD()/spSPK(). Kode Mesin/Mesin dihapus dulu dari form ini (dan
     dari tabel Daftar SPK, SPK_KOLOM) -- @KodeMsn dikirim kosong ke sp_SPKJD sampai field ini
     diaktifkan lagi. Kolom "No. Beli"/"No SPK Asal" belum punya input di form ini (NoBeli/
     UrutBeli dikirim kosong/0). Barang Jadi dibatasi MAKSIMAL 1 baris per SPK -- TIDAK ADA lagi
     grid + tombol Tambah terpisah, form Barang Jadi SELALU terbuka langsung di bawah
     WIP/BJ/No. Bukti/Tanggal dan dobel fungsi sebagai tampilan satu-satunya baris itu (kosong
     = belum ada, terisi = sudah ada -- lihat spkRefreshBJ()/spkBJIsiForm()/
     spkBJKosongkanForm()). -->

<div class="modal fade" id="formAddSPK" tabindex="-1" role="dialog" aria-labelledby="formAddSPKLabel" aria-hidden="true">
  <div class="modal-dialog modal-xl modal-dialog-centered" role="document">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title" id="formAddSPKLabel">Tambah SPK</h5>
        <button type="button" class="close" data-dismiss="modal" aria-label="Close">
          <span aria-hidden="true">&times;</span>
        </button>
      </div>
      <div class="modal-body">

        <div class="container-fluid">
          {{-- Satu baris: WIP/BJ dan No. Urut lebar tetap (isinya pendek), Tanggal membagi sisa
               lebar. Kode Mesin/Mesin dihapus dulu dari form ini (lihat catatan di atas). --}}
          <div class="row">
            <div class="col-md-auto" style="width:105px;">
              <label>WIP/BJ</label>
              <select class="form-control" id="input_spk_tipe" onchange="spkGenerateNoBukti()">
                <option value="WIP">WIP</option>
                <option value="BJ">BJ</option>
              </select>
            </div>
            <div class="col-md" style="flex:1.4 1 0;">
              <label>No. Bukti</label>
              <input type="text" class="form-control" id="input_spk_nobukti" disabled>
            </div>
            {{-- No. Urut tidak ditampilkan, tapi tetap dibawa ke sp_SPKJD (spkBJSimpan()). --}}
            <input type="hidden" id="input_spk_nourut">
            <div class="col-md">
              <label>Tanggal</label>
              <input type="date" class="form-control" id="input_spk_tanggal">
            </div>
          </div>
        </div>

        <hr>

        {{-- Kode Barang (Barang Jadi) dipilih DULU lewat picker (spkPilihBarangJadi()). Kode BOM
             milik barang itu lalu dihitung otomatis (spkPilihBarangJadiSet()): barang dengan
             cuma 1 BOM langsung terisi (tombol Cari Kode BOM dimatikan, tidak ada yang perlu
             dipilih) DAN langsung di-spkBJSimpan() OTOMATIS begitu itu; barang dengan 2 BOM atau
             lebih baru tombolnya aktif, user memilih sendiri lewat picker (spkPilihBOM()/
             spkPilihBOMSet()) -- begitu dipilih, itu JUGA langsung spkBJSimpan() otomatis (lihat
             komentar di spkPilihBOMSet()). Ini "sementara": kalau user akhirnya klik Batal
             (bukan Simpan) sebelum menutup modal, DBSPK/DBSPKJD/Bahan Baku yang sudah
             ke-auto-simpan ini DIHAPUS lagi (spkBatalTambah()) -- jadi dari sisi user terasa
             seperti belum benar-benar tersimpan sampai Simpan di bawah (sesudah Bahan Baku)
             benar-benar diklik. Satuan ikut dari barang. KodeBOM dikirim ke sp_SPKJD
             (DBSPKJD.kodeBOM) dan dipakai SP untuk mengisi Bahan Baku otomatis dari DBBOMDET --
             lihat ProduksiSPKController::spSPKJD(). Form ini SELALU terbuka (tidak ada tombol
             Tambah terpisah) dan dobel fungsi sebagai tampilan baris Barang Jadi yang sudah ada
             -- spkRefreshBJ() (dipanggil begitu modal 'shown') mengisinya otomatis kalau SPK ini
             sudah punya satu (spkBJIsiForm(), kedua tombol cari ikut dimatikan: sp_SPKJD
             Choice='U' tidak mengubah KodeBOM dan tidak menghitung ulang Bahan Baku, cuma
             Quantity yang bisa diedit), atau mengosongkannya kalau belum (spkBJKosongkanForm()).
             Tombol Hapus cuma muncul kalau baris ini sudah benar-benar tersimpan (ada Urut).
             Tombol Simpan utama-nya SENDIRI ada di bawah, sesudah Bahan Baku (satu tombol untuk
             seluruh modal, bukan lagi per Barang Jadi) dan dimatikan sampai Kode Barang dipilih
             (spkToggleSimpanUtama()). --}}
        <div id="spkBJForm" class="container-fluid mt-2">
          <input type="hidden" id="input_spkbj_urut" value="" />
          <div class="row">
            <div class="col-md-3">
              <label>Kode Barang</label>
              <div class="input-group">
                <input type="text" class="form-control" id="input_spkbj_kodebrg" readonly placeholder="Pilih Barang Jadi">
                <div style="height:32px;" class="input-group-append spk-aksi"><button type="button" class="btn btn-chip-biru btn-select" id="btn_spkbj_barang" onclick="spkPilihBarangJadi()" title="Cari Kode Barang"><i class="bi bi-search"></i></button></div>
              </div>
            </div>
            <div class="col-md-3">
              <label>Kode BOM</label>
              <div class="input-group">
                <input type="text" class="form-control" id="input_spkbj_kodebom" readonly placeholder="Pilih Kode Barang dulu">
                <div style="height:32px;" class="input-group-append spk-aksi"><button type="button" class="btn btn-chip-biru btn-select" id="btn_spkbj_bom" onclick="spkPilihBOM()" title="Cari Kode BOM"><i class="bi bi-search"></i></button></div>
              </div>
            </div>
            <div class="col-md-2">
              <label>QTY</label>
              <input type="text" inputmode="decimal" class="form-control text-right" id="input_spkbj_qnt" value="0.00" oninput="formatAngkaKetik(this); spkBJQntPreviewDebounced()" onblur="formatAngkaInput(this); spkBJQntPreviewDebounced()">
            </div>
            <div class="col-md-2">
              <label>Satuan</label>
              <input type="text" class="form-control" id="input_spkbj_satuan" disabled>
            </div>
          </div>
          <div class="text-right mt-2 spk-aksi">
            <button type="button" id="btn_spkbj_hapus" class="btn btn-sm btn-danger" style="display:none;" onclick="spkBJHapusAktif()">Hapus</button>
          </div>
        </div>

        <hr>

        <div class="container-fluid">
          <div class="row align-items-center">
            <div class="col-6"><strong>Bahan Baku</strong></div>
            <div class="col-6 text-right spk-aksi">
              <button type="button" class="btn btn-sm btn-chip-biru" onclick="spkDetTambah()">Tambah</button>
            </div>
          </div>
        </div>
        <div class="container-fluid mt-2">
          <table class="pb-sub-table" style="width:100%;">
            <thead>
              <tr><th>Kode Barang</th><th>Nama Barang</th><th>Kode Proses</th><th class="text-right">QTY</th><th>Sat</th><th class="spk-aksi">Actions</th></tr>
            </thead>
            <tbody id="tabel_data_spkdet"><tr><td colspan="6" class="text-center text-muted">Belum ada Bahan Baku</td></tr></tbody>
          </table>
        </div>

        <div id="spkDetForm" class="container-fluid mt-3" style="display:none; border:1px solid #e5e7eb; border-radius:8px; padding:12px;">
          <input type="hidden" id="input_spkdet_urut" value="" />
          <div class="row">
            <div class="col-md-4">
              <label>Kode Barang</label>
              <div class="input-group">
                <input type="text" class="form-control" id="input_spkdet_kodebrg" readonly>
                <div class="input-group-append"><button type="button" class="btn btn-chip-biru btn-select" onclick="spkPilihBahanBaku()" title="Cari Kode Barang"><i class="bi bi-search"></i></button></div>
              </div>
            </div>
            <div class="col-md-3">
              <label>Kode Proses</label>
              {{-- Dipilih lewat picker (spkPilihProses()) seperti Kode Proses di BOM -- hanya
                   proses yang terikat ke Kode BOM Barang Jadi di SPK ini
                   (produksispklistproses). --}}
              <div class="input-group">
                <input type="text" class="form-control" id="input_spkdet_kodeprs" readonly>
                <div class="input-group-append"><button type="button" class="btn btn-chip-biru btn-select" onclick="spkPilihProses()" title="Cari Kode Proses"><i class="bi bi-search"></i></button></div>
              </div>
            </div>
            <div class="col-md-2">
              <label>QTY</label>
              <input type="text" inputmode="decimal" class="form-control text-right" id="input_spkdet_qnt" value="0.00" oninput="formatAngkaKetik(this)" onblur="formatAngkaInput(this)">
            </div>
            <div class="col-md-2">
              <label>Satuan</label>
              <input type="text" class="form-control" id="input_spkdet_satuan" disabled>
            </div>
          </div>
          <div class="text-right mt-2">
            <button type="button" class="btn btn-sm btn-danger" onclick="spkDetTutup()">Batal</button>
            <button type="button" class="btn btn-sm btn-chip-biru" onclick="spkDetSimpan()">Simpan</button>
          </div>
        </div>

        {{-- Simpan di sini cuma memanggil spkBJSimpan() (Barang Jadi + QTY terbaru) -- Bahan
             Baku masih punya Simpan sendiri per baris di atas, sudah tersimpan duluan begitu
             diklik. Dimatikan sampai Kode Barang dipilih (spkToggleSimpanUtama(), lihat
             spkBJIsiForm()/spkBJKosongkanForm()/spkPilihBarangJadiSet()). Batal (di sisi kiri)
             menghapus SELURUH draft (SPK+Barang Jadi+Bahan Baku) yang sudah ke-auto-simpan kalau
             ini masih sesi Tambah baru (spkTambahBaru) -- lihat spkBatalTambah(). --}}
        <hr>
        <div class="container-fluid text-right spk-aksi">
          <button type="button" class="btn btn-sm btn-danger" onclick="spkBatalTambah()">Batal</button>
          <button type="button" id="btn_spk_simpan_utama" class="btn btn-sm btn-chip-biru" disabled onclick="spkBJSimpan()">Simpan</button>
        </div>

      </div>
    </div>
  </div>
</div>

<!-- Picker Kode Proses (Bahan Baku) -- isi dari produksispklistproses, pola sama dengan picker
     Kode Proses di modalProduksiBOM.blade.php. -->
<div class="modal fade" id="formPilihProsesSPK" tabindex="-1" role="dialog" aria-hidden="true">
  <div class="modal-dialog modal-lg modal-dialog-centered" role="document">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title">Kode Proses</h5>
        <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
      </div>
      <div class="modal-body">
        <div class="container-fluid mt-4">
          <div class="row">
            <div class="col-12" style="overflow:auto; margin-top:-30px;">
              <table id="tabel_pilihproses" class="data-table">
                <thead><tr><th style="padding: 4px 12px;" scope="col">Kode</th><th style="padding: 4px 12px;" scope="col">Nama</th></tr></thead>
                <tbody id="tabel_data_pilihproses" class="text-left"><tr><td>-</td><td>-</td></tr></tbody>
              </table>
            </div>
          </div>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-lg btn-batal-add" style="
            height: 30px;
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 0.75rem;
            font-weight: 600;
            text-transform: uppercase;
            transition: background-color 0.3s, box-shadow 0.3s;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);" data-dismiss="modal">Batal</button>
      </div>
    </div>
  </div>
</div>

<!-- Picker Kode Barang (Barang Jadi) -- DataTable serverSide:true lewat produksispklistbarangjadi
     (barang Jadi/WIP aktif yang punya BOM berproses), pola sama dengan picker Bahan Baku. -->
<div class="modal fade" id="formPilihBarangJadi" tabindex="-1" role="dialog" aria-labelledby="formPilihBarangJadiLabel" aria-hidden="true">
  <div class="modal-dialog modal-lg modal-dialog-centered" role="document">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title" id="formPilihBarangJadiLabel">Kode Barang</h5>
        <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
      </div>
      <div class="modal-body">
        {{-- Kotak cari BAWAAN DataTables (dom default -- bukan dom:'ltip'), kecil & di pojok
             kanan atas kaya picker lain (picker-kas.css men-skin .dataTables_filter) --
             searchDelay menunda ajax sampai jeda 400ms, jadi tidak nembak request tiap ketikan
             walau sekarang pakai kotak bawaan. --}}
        <div class="container-fluid mt-4">
          <div class="row">
            <div class="col-12" style="overflow:auto;">
              <table id="tabel_barangjadi" class="data-table">
                <thead><tr><th style="padding: 4px 12px;" scope="col">Kode</th><th style="padding: 4px 12px;" scope="col">Nama</th><th style="padding: 4px 12px;" scope="col">Sat</th></tr></thead>
                <tbody id="tabel_data_barangjadi" class="text-left"><tr><td>-</td><td>-</td><td>-</td></tr></tbody>
              </table>
            </div>
          </div>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-lg btn-danger" data-dismiss="modal">Batal</button>
      </div>
    </div>
  </div>
</div>

<!-- Picker Kode BOM -- BOM berproses milik Kode Barang yang sudah dipilih (produksispklistbombybarang). -->
<div class="modal fade" id="formPilihBOM" tabindex="-1" role="dialog" aria-labelledby="formPilihBOMLabel" aria-hidden="true">
  <div class="modal-dialog modal-lg modal-dialog-centered" role="document">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title" id="formPilihBOMLabel">Kode BOM</h5>
        <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
      </div>
      <div class="modal-body">
        <div class="container-fluid mt-2">
          <div class="row">
            <div class="col-12" style="overflow:auto;">
              <table id="tabel_pilihbom" class="data-table">
                <thead><tr><th style="padding: 4px 12px;" scope="col">Kode BOM</th><th style="padding: 4px 12px;" scope="col">Default</th></tr></thead>
                <tbody id="tabel_data_pilihbom" class="text-left"><tr><td>-</td><td>-</td></tr></tbody>
              </table>
            </div>
          </div>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-lg btn-danger" data-dismiss="modal">Batal</button>
      </div>
    </div>
  </div>
</div>

<!-- Picker Kode Barang buat Bahan Baku -- DataTable serverSide:true pakai endpoint yang sama
     persis dengan picker Kode Barang BOM (produksibomlistkodebarang), 18rb+ baris. -->
<div class="modal fade" id="formPilihBahanBaku" tabindex="-1" role="dialog" aria-labelledby="formPilihBahanBakuLabel" aria-hidden="true">
  <div class="modal-dialog modal-lg modal-dialog-centered" role="document">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title" id="formPilihBahanBakuLabel">Kode Barang</h5>
        <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
      </div>
      <div class="modal-body">
        {{-- Kotak cari BAWAAN DataTables, kecil & pojok kanan atas kaya picker lain -- kosong =
             Bahan Baku/Pembantu (KODEGRP WIP/BB/BP), diisi = cari seluruh DBBARANG, lihat
             ProduksiBomController::listKodeBarang(). searchDelay 400ms supaya tidak nembak
             request tiap ketikan. --}}
        <div class="container-fluid mt-4">
          <div class="row">
            <div class="col-12" style="overflow:auto;">
              <table id="tabel_bahanbaku" class="data-table">
                <thead><tr><th style="padding: 4px 12px;" scope="col">Kode</th><th style="padding: 4px 12px;" scope="col">Nama</th></tr></thead>
                <tbody id="tabel_data_bahanbaku" class="text-left"><tr><td>-</td><td>-</td></tr></tbody>
              </table>
            </div>
          </div>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-lg btn-danger" data-dismiss="modal">Batal</button>
      </div>
    </div>
  </div>
</div>

{{-- .pb-sub-table dipakai di sini (bukan data-table) -- CSS-nya cuma didefinisikan di
     produksibom.blade.php (modul lain), jadi diulang ringkas di sini biar modal Detail
     tetap bergaya PO (thead abu-abu, garis tipis) walau dibuka tanpa produksibom. --}}
<style>
  .pb-sub-table {
    width: 100%;
    margin: 0;
    border-collapse: collapse;
    font-size: 13px;
  }
  .pb-sub-table th,
  .pb-sub-table td {
    padding: 6px 10px;
    border-bottom: 1px solid #f3f4f6;
  }
  .pb-sub-table th {
    text-align: left;
    background: #f9fafb;
    color: #6b7280;
    font-weight: 600;
    text-transform: uppercase;
    font-size: 11px;
    letter-spacing: .04em;
    border-bottom: 1px solid #e5e7eb;
  }
  .pb-sub-table tbody tr:last-child td { border-bottom: none; }

  /* Mode Detail (modal #formAddSPK dibuka hanya-baca lewat buttonDetail()) -- semua yang
     bertanda .spk-aksi (tombol cari/Hapus/Simpan, tombol Tambah Bahan Baku, kolom Actions)
     disembunyikan. #spkBJForm TETAP tampil (dobel fungsi sebagai tampilan Barang Jadi, tidak
     ada grid terpisah lagi -- lihat catatan di atasnya) tapi nilainya hanya-baca; #spkDetForm
     (Bahan Baku, masih dibuka lewat tombol Tambah/Edit) tetap disembunyikan sepenuhnya seperti
     sebelumnya. */
  #formAddSPK.spk-lihat .spk-aksi,
  #formAddSPK.spk-lihat #spkDetForm {
    display: none !important;
  }
</style>

@endsection

@section('js')
<script src="{!! URL::asset('js/report-table.js') !!}?v={{ @filemtime(base_path('public/js/report-table.js')) ?: '1' }}"></script>
<script src="{!! URL::asset('js/master-list.js') !!}?v={{ @filemtime(base_path('public/js/master-list.js')) ?: '1' }}"></script>
<script src="{!! URL::asset('js/picker-kas.js') !!}?v={{ @filemtime(base_path('public/js/picker-kas.js')) ?: '1' }}"></script>

<script type="text/javascript">

// Kolom tabel daftar SPK -- bisa digeser & disembunyikan (MasterList.kolom(), disimpan per user
// di DBSIMPANHEADER dengan href 'produksispk'). [field, label, tampil, tipe, total, desimal]
const SPK_KOLOM = [
  ['NOBUKTI',  'No. Bukti',  1, 'varchar', 0, 0],
  ['TANGGAL',  'Tanggal',    1, 'date',    0, 0],
  ['IsOtorisasi1', 'Oto',     1, 'varchar', 0, 0],
  ['OtoUser1', 'User Oto',   1, 'varchar', 0, 0],
  ['TglOto1',  'Tgl Oto',    1, 'date',    0, 0],
]

// Kolom DataTables disusun ulang dari kolom yang tampil tiap kali kolom digeser/disembunyikan
// (ReportTable memanggil loadAll lewat onChange). Server (produksispkloadall) tidak memproses
// urutan kolom, jadi ordering dimatikan -- sama seperti masterbarang.
function loadAll () {
  if ($.fn.DataTable.isDataTable('#tabel')) {
    $('#tabel').DataTable().destroy();
  }
  document.getElementById('tabel_data').innerHTML = ''

  let cols = MasterList.kolomTampil()
  document.getElementById('tabel_header').innerHTML = MasterList.headHtml(cols)

  $('#tabel').DataTable(MasterList.opsi({
    processing: true,
    serverSide: true,
    ordering: false,
    autoWidth: false,
    responsive: false,
    ajax: {
      url: "{!! url('produksispkloadall') !!}",
      type: "GET",
      data: function (d) {
        d.otorisasi = $('#filterOtorisasi').val()
        d.tglawal = $('#input_tanggalawal').val()
        d.tglakhir = $('#input_tanggalakhir').val()
      },
    },
    columns: MasterList.kolomServer(cols, function (data, type, row) {
      // Pola sama dengan menu lain: SPK yang sudah diotorisasi hanya bisa dilihat (Detail) atau
      // dibatalkan otorisasinya (tombol kunci merah); yang belum, boleh Edit/Hapus dan Otorisasi
      // (tombol kunci cyan).
      let sudahOto = Number(row.IsOtorisasi1) === 1
      let aksi = `<button title="Detail" class="btn-action-sm btn-action-warning" type="button" onclick="buttonDetail('${row.NOBUKTI}')"><i class="bi bi-info"></i></button>`
      if (sudahOto) {
        aksi += `<button title="Batal Otorisasi" class="btn-action-sm btn-action-danger" type="button" onclick="buttonBatalOtorisasi('${row.NOBUKTI}')"><i class="bi bi-key"></i></button>`
      } else {
        aksi += `
          <button title="Edit" class="btn-action-sm btn-action-success" type="button" onclick="buttonEdit('${row.NOBUKTI}')"><i class="bi bi-pen"></i></button>
          <button title="Hapus" class="btn-action-sm btn-action-danger" type="button" onclick="buttonDelete('${row.NOBUKTI}')"><i class="bi bi-trash"></i></button>
          <button title="Otorisasi" class="btn-action-sm btn-action-info" type="button" onclick="buttonOtorisasi('${row.NOBUKTI}')"><i class="bi bi-key"></i></button>`
      }
      return `<div class="action-buttons-wrap">${aksi}</div>`;
    }, {
      IsOtorisasi1: {
        render: function (data) {
          return Number(data) === 1
            ? '<i class="bi bi-check2 text-success" title="Sudah Otorisasi" style="-webkit-text-stroke-width: 2px;"></i>'
            : '<i class="bi bi-x-lg text-danger" title="Belum Otorisasi" style="-webkit-text-stroke-width: 1px;"></i>'
        },
        className: 'text-center',
        searchable: false,
      },
      OtoUser1: { defaultContent: '' },
    }),
  }));

  MasterList.selesai('#tabel')
}

// Periode (rentang Tanggal SPK) berubah -> reload #tabel (DataTables serverSide:true cukup
// .draw(), tidak perlu loadAll() ulang -- beda dari so.blade.php yang tabelnya bukan
// serverSide). Didebounce 350ms sama seperti onChangePeriodeSO() (kalender SO memicu onchange
// tiap langkah geser bulan/ketik per digit).
let spkTimerPeriode = null

function onChangePeriodeSPK () {
  clearTimeout(spkTimerPeriode)
  spkTimerPeriode = setTimeout(function () {
    let awal = $('#input_tanggalawal').val()
    let akhir = $('#input_tanggalakhir').val()
    if (!awal || !akhir) { return }
    if (awal > akhir) {
      alertify.warning('Tanggal awal tidak boleh melebihi tanggal akhir')
      return
    }
    $('#tabel').DataTable().draw()
  }, 350)
}

// Otorisasi langsung dari baris tabel (tanpa membuka form, tanpa dialog konfirmasi) -- pola
// sama dengan buttonOtorisasiRow() di memorialkoreksi. ProduksiSPKController::spOtorisasi().
function buttonOtorisasi (nobukti) {
  if (!Number($('#akses_isotorisasi1').val())) {
    alertify.warning('No access')
    return
  }

  $.ajax({
    url: "{!! url('produksispkspotorisasi') !!}",
    type: "post",
    data: { _token: $('#_token').val(), nobukti },
    success: function (res) {
      if (res > 0) {
        alertify.success('Berhasil otorisasi')
        loadAll()
      } else {
        alertify.warning('Gagal otorisasi (SPK sudah diotorisasi atau tidak ditemukan)')
      }
    },
    error: function () {
      alertify.warning('Terjadi kesalahan silahkan refresh browser')
    }
  })
}

// Batal otorisasi -- keterangan wajib diisi, dikirim sebagai 'pket' dan dicatat LoggingData di
// ProduksiSPKController::spBatalOtorisasi() (pola sama dengan menu lain).
function buttonBatalOtorisasi (nobukti) {
  if (!Number($('#akses_isotorisasi1').val())) {
    alertify.warning('No access')
    return
  }

  alertify.prompt('Masukkan keterangan batal otorisasi nomor   ' + nobukti, '',
    function (evt, value) {
      let pket = (value || '').trim()
      if (pket == '') {
        alertify.warning('Keterangan harus diisi.')
        return false
      }

      $.ajax({
        url: "{!! url('produksispkspbatalotorisasi') !!}",
        type: "post",
        data: { _token: $('#_token').val(), nobukti, pket },
        success: function (res) {
          if (res > 0) {
            alertify.success('Berhasil batal otorisasi')
            loadAll()
          } else {
            alertify.warning('Gagal batal otorisasi (SPK belum diotorisasi atau sudah ditutup)')
          }
        },
        error: function () {
          alertify.warning('Terjadi kesalahan silahkan refresh browser')
        }
      })
    },
    function () {
      alertify.error('Action cancelled')
    })
}

// Separator ribuan buat Quantity/Qnt -- disalin dari produksibom.blade.php (yang disalin dari
// public/js/kas.js), bukan punya file util bersama jadi diulang per halaman.
function formatAngka (angkaString) {
  let tempAngka = angkaString.split('.')
  let temp1 = ''
  for (let i = 0; i < tempAngka[0].length; i++) {
    if (i != 0 && i % 3 == 0) { temp1 = ',' + temp1 }
    temp1 = tempAngka[0][tempAngka[0].length - i - 1] + temp1
  }
  temp1 += '.' + tempAngka[1]
  return temp1
}
function unformatAngka (angka) {
  if (!angka) return 0
  return parseFloat(String(angka).replace(/,/g, '')) || 0
}
function formatAngkaInput (el) {
  el.value = formatAngka(unformatAngka(el.value).toFixed(2))
}
function formatAngkaKetik (el) {
  let posDariKanan = el.value.length - el.selectionStart
  let minus = el.value.trim().startsWith('-') ? '-' : ''
  let raw = el.value.replace(/[^0-9.]/g, '')
  let titikIndex = raw.indexOf('.')
  let bulat = titikIndex === -1 ? raw : raw.slice(0, titikIndex)
  let desimal = titikIndex === -1 ? '' : raw.slice(titikIndex + 1).replace(/\./g, '').slice(0, 2)
  bulat = bulat.replace(/^0+(?=\d)/, '')
  if (bulat === '') { bulat = '0' }
  let bulatFormatted = ''
  for (let i = 0; i < bulat.length; i++) {
    if (i != 0 && (bulat.length - i) % 3 == 0) { bulatFormatted += ',' }
    bulatFormatted += bulat[i]
  }
  el.value = minus + bulatFormatted + (titikIndex !== -1 ? '.' + desimal : '')
  let posBaru = Math.max(0, el.value.length - posDariKanan)
  el.setSelectionRange(posBaru, posBaru)
}

// ===================== Tambah SPK =====================

let spkNoBuktiAktif = null
// true selama sesi Tambah SPK baru (buttonAdd()) -- false untuk Koreksi/Detail (spkBukaModal(),
// SPK yang dibuka itu sudah benar-benar ada sebelum modal ini dibuka, bukan draft). Dipakai
// spkBatalTambah() buat menentukan apakah Batal perlu ikut menghapus DBSPK/DBSPKJD yang sudah
// ke-auto-simpan atau cuma menutup modal saja.
let spkTambahBaru = false

// Mode modal Tambah SPK -- dipakai ulang buat Koreksi (buttonEdit()). Di mode edit WIP/BJ dan
// Tanggal dikunci: sp_SPKJD cuma insert header sekali (Choice='I'), tidak ada Choice untuk
// mengubah header, jadi perubahan keduanya tidak akan tersimpan.
// lihat (opsional) -- mode Detail: modal yang SAMA dibuka hanya-baca (judul "Detail SPK", semua
// tombol Tambah/Edit/Hapus dan kolom Actions disembunyikan lewat class .spk-lihat + .spk-aksi).
function spkSetModeEdit (isEdit, lihat) {
  lihat = !!lihat
  document.getElementById('formAddSPKLabel').textContent = lihat ? 'Detail SPK' : (isEdit ? 'Koreksi SPK' : 'Tambah SPK')
  document.getElementById('input_spk_tipe').disabled = isEdit || lihat
  document.getElementById('input_spk_tanggal').disabled = isEdit || lihat
  // QTY Barang Jadi satu-satunya field yang masih boleh diedit saat Koreksi (lihat
  // spkBJIsiForm()) -- tapi di mode Detail (hanya-baca) ikut dikunci.
  document.getElementById('input_spkbj_qnt').disabled = lihat
  document.getElementById('formAddSPK').classList.toggle('spk-lihat', lihat)
}

function buttonAdd () {
  spkTambahBaru = true
  spkSetModeEdit(false)
  document.getElementById('input_spk_tipe').value = 'WIP'
  document.getElementById('input_spk_tanggal').valueAsDate = new Date()
  spkBJKosongkanForm()
  document.getElementById('tabel_data_spkdet').innerHTML = '<tr><td colspan="6" class="text-center text-muted">Belum ada Bahan Baku</td></tr>'
  $('#spkDetForm').hide()

  spkGenerateNoBukti()
  $('#formAddSPK').modal('show')
}

// No. Bukti dihitung server tiap WIP/BJ diganti -- ProduksiSPKController::nextNoBukti().
// Belum tersimpan apa-apa sampai Barang Jadi pertama di-Simpan (lihat spkBJSimpan()), jadi
// aman dihitung ulang berkali-kali selama modal masih di tahap ini.
function spkGenerateNoBukti () {
  $.ajax({
    url: "{!! url('produksispknextnobukti') !!}",
    type: "get",
    data: {
      tipe: $('#input_spk_tipe').val(),
      bulan: $('#periode_bulan').val(),
      tahun: $('#periode_tahun').val(),
    },
    success: function (res) {
      spkNoBuktiAktif = res.nobukti
      document.getElementById('input_spk_nobukti').value = res.nobukti
      document.getElementById('input_spk_nourut').value = res.nourut
    },
    error: function () {
      alertify.error('Gagal menghitung No. Bukti')
    }
  });
}

// Koreksi SPK -- membuka modal Tambah SPK untuk No. Bukti yang sudah ada: header diisi dari
// DBSPK (produksispkheader), grid Barang Jadi/Bahan Baku dimuat ulang oleh handler
// shown.bs.modal di bawah (pakai spkNoBuktiAktif). Tiap Simpan/Hapus di dalam modal langsung
// tersimpan ke DB seperti di mode Tambah. Edit Barang Jadi (sp_SPKJD Choice='U') TIDAK
// menghitung ulang Bahan Baku hasil ledak-BOM.
function buttonEdit (nobukti) {
  spkBukaModal(nobukti, false)
}

// Detail SPK -- modal yang sama dengan Koreksi tapi hanya-baca (tanpa Tambah/Edit/Hapus).
function buttonDetail (nobukti) {
  spkBukaModal(nobukti, true)
}

function spkBukaModal (nobukti, lihat) {
  $.ajax({
    url: "{!! url('produksispkheader') !!}",
    type: "get",
    data: { nobukti },
    success: function (res) {
      spkTambahBaru = false
      spkSetModeEdit(true, lihat)
      spkNoBuktiAktif = res.NOBUKTI
      document.getElementById('input_spk_nobukti').value = res.NOBUKTI
      document.getElementById('input_spk_nourut').value = res.NoUrut || ''
      document.getElementById('input_spk_tipe').value = String(res.NOBUKTI).endsWith('/BJ') ? 'BJ' : 'WIP'
      document.getElementById('input_spk_tanggal').value = res.TANGGAL ? String(res.TANGGAL).substring(0, 10) : ''
      spkBJKosongkanForm()
      document.getElementById('tabel_data_spkdet').innerHTML = '<tr><td colspan="6" class="text-center text-muted">Memuat...</td></tr>'
      $('#spkDetForm').hide()

      $('#formAddSPK').modal('show')
    },
    error: function (xhr) {
      alertify.error(xhr.responseJSON?.message || 'Gagal memuat SPK')
    }
  });
}

// Hapus seluruh SPK -- ProduksiSPKController::hapusSPK() (ditolak server kalau SPK sudah
// ditutup/diotorisasi/dipakai jadwal produksi).
function buttonDelete (nobukti) {
  alertify.confirm('Hapus SPK', 'Apakah yakin ingin menghapus SPK "' + nobukti + '" beserta seluruh Barang Jadi dan Bahan Baku-nya?',
    function () {
      $.ajax({
        url: "{!! url('produksispkhapus') !!}",
        type: "post",
        data: { _token: $('#_token').val(), nobukti },
        success: function () {
          alertify.success('SPK berhasil dihapus')
          loadAll()
        },
        error: function (xhr) {
          alertify.error(xhr.responseJSON?.message || 'Gagal menghapus SPK')
        }
      });
    },
    function () {}
  );
}

function submitPrint (nobukti) {
  alertify.message('Cetak SPK belum tersedia')
}

// ---------- Barang Jadi (dbSPKBJDet, Sp_SPKBJ) ----------

// Form ini SELALU terbuka (tidak ada lagi tombol Tambah/baris Edit terpisah) dan dobel fungsi
// sebagai tampilan satu-satunya Barang Jadi SPK ini -- spkRefreshBJ() dipanggil begitu modal
// 'shown' (lihat handler di bawah) dan sesudah tiap Simpan/Hapus, lalu isi/kosongkan form-nya
// sendiri tergantung ada tidaknya baris itu.
function spkRefreshBJ () {
  $.ajax({
    url: "{!! url('produksispklistbj') !!}",
    type: "get",
    data: { nobukti: spkNoBuktiAktif },
    success: function (res) {
      if (res.length) {
        spkBJIsiForm(res[0])
      } else {
        spkBJKosongkanForm()
      }
    },
    error: function () {
      alertify.error('Gagal memuat Barang Jadi')
    }
  });
}

// Barang/BOM dikunci begitu baris ini sudah tersimpan -- sp_SPKJD Choice='U' tidak mengubah
// KodeBOM dan tidak menghitung ulang Bahan Baku, jadi yang bisa diubah di sini cuma Quantity.
function spkBJIsiForm (item) {
  document.getElementById('input_spkbj_urut').value = item.Urut
  document.getElementById('input_spkbj_kodebrg').value = item.KodeBrg ?? ''
  document.getElementById('input_spkbj_kodebom').value = item.KodeBOM ?? ''
  document.getElementById('input_spkbj_satuan').value = item.Satuan ?? ''
  document.getElementById('input_spkbj_qnt').value = formatAngka(Number(item.Qnt ?? 0).toFixed(2))
  document.getElementById('btn_spkbj_barang').disabled = true
  document.getElementById('btn_spkbj_bom').disabled = true
  document.getElementById('btn_spkbj_hapus').style.display = ''
  spkToggleSimpanUtama()
}

function spkBJKosongkanForm () {
  document.getElementById('input_spkbj_urut').value = ''
  document.getElementById('input_spkbj_kodebrg').value = ''
  document.getElementById('input_spkbj_kodebom').value = ''
  document.getElementById('input_spkbj_satuan').value = ''
  document.getElementById('input_spkbj_qnt').value = '0.00'
  document.getElementById('btn_spkbj_barang').disabled = false
  document.getElementById('btn_spkbj_bom').disabled = false
  document.getElementById('btn_spkbj_hapus').style.display = 'none'
  spkToggleSimpanUtama()
}

// Tombol Simpan utama (di bawah, sesudah Bahan Baku) cuma boleh diklik kalau Kode Barang
// sudah dipilih -- dipanggil tiap kali input_spkbj_kodebrg berpotensi berubah
// (spkBJIsiForm()/spkBJKosongkanForm()/spkPilihBarangJadiSet()).
function spkToggleSimpanUtama () {
  document.getElementById('btn_spk_simpan_utama').disabled = !document.getElementById('input_spkbj_kodebrg').value
}

// Batal -- kalau ini sesi Tambah baru (spkTambahBaru) DAN Barang Jadi-nya sudah benar-benar
// ke-auto-simpan (ada Urut, lihat spkPilihBarangJadiSet()/spkPilihBOMSet()), SPK ini masih
// dianggap draft: hapus seluruhnya (DBSPK/DBSPKJD/Bahan Baku) lewat endpoint yang sama dengan
// tombol Hapus di Daftar SPK (produksispkhapus), lalu tutup modal. Selain itu (Koreksi/Detail,
// atau Tambah yang belum sempat ke-auto-simpan sama sekali) cukup tutup modal saja -- tidak ada
// yang perlu dibuang.
function spkBatalTambah () {
  let urut = document.getElementById('input_spkbj_urut').value

  if (!spkTambahBaru || !urut) {
    $('#formAddSPK').modal('hide')
    return
  }

  alertify.confirm('Batal Tambah SPK',
    'Barang Jadi dan Bahan Baku yang sudah tersimpan untuk SPK ini akan dihapus. Apakah yakin ingin membatalkan?',
    function () {
      $.ajax({
        url: "{!! url('produksispkhapus') !!}",
        type: "post",
        data: { _token: $('#_token').val(), nobukti: spkNoBuktiAktif },
        success: function () {
          $('#formAddSPK').modal('hide')
        },
        error: function (xhr) {
          alertify.error(xhr.responseJSON?.message || 'Gagal membatalkan SPK')
        }
      });
    },
    function () {}
  );
}

function spkBJSimpan () {
  let kodebrg = $('#input_spkbj_kodebrg').val()
  if (!kodebrg) {
    alertify.warning('Pilih Barang Jadi terlebih dahulu')
    return
  }

  let urut = $('#input_spkbj_urut').val()
  let choice = urut ? 'U' : 'I'

  // Tanpa Kode BOM, sp_SPKJD tidak punya komponen yang bisa diledakkan ke Bahan Baku.
  if (choice === 'I' && !$('#input_spkbj_kodebom').val()) {
    alertify.warning('Pilih Kode BOM terlebih dahulu')
    return
  }

  $.ajax({
    url: "{!! url('produksispkspspkjd') !!}",
    type: "post",
    data: {
      _token: $('#_token').val(),
      choice: choice,
      nobukti: spkNoBuktiAktif,
      nourut: $('#input_spk_nourut').val(),
      tanggal: $('#input_spk_tanggal').val(),
      kodebrg: kodebrg,
      qnt: unformatAngka($('#input_spkbj_qnt').val()),
      kodemsn: '', // Kode Mesin dihapus dulu dari form ini, lihat catatan di atas formAddSPK.
      kodebom: $('#input_spkbj_kodebom').val(),
      urut: urut,
    },
    success: function () {
      alertify.success(choice === 'U' ? 'Barang Jadi berhasil diubah' : 'Barang Jadi berhasil ditambahkan')
      spkRefreshBJ()
      spkRefreshDet()
    },
    error: function () {
      alertify.error('Gagal menyimpan Barang Jadi')
    }
  });
}

// Dipanggil dari tombol Hapus di dalam form itu sendiri (bukan lagi dari baris grid) --
// ambil Urut/nama yang sedang ditampilkan di form, lalu lempar ke spkBJHapus() seperti biasa.
function spkBJHapusAktif () {
  let urut = $('#input_spkbj_urut').val()
  if (!urut) { return }
  spkBJHapus(urut, $('#input_spkbj_kodebrg').val())
}

function spkBJHapus (urut, namabrg) {
  alertify.confirm('Hapus Barang Jadi', 'Apakah yakin ingin menghapus "' + namabrg + '" dari SPK ini?',
    function () {
      $.ajax({
        url: "{!! url('produksispkspspkjd') !!}",
        type: "post",
        data: {
          _token: $('#_token').val(),
          choice: 'D',
          nobukti: spkNoBuktiAktif,
          urut: urut,
        },
        success: function () {
          alertify.success('Barang Jadi berhasil dihapus')
          spkRefreshBJ()
          spkRefreshDet()
        },
        error: function () {
          alertify.error('Gagal menghapus Barang Jadi')
        }
      });
    },
    function () {}
  );
}

// Picker Kode Barang (Barang Jadi) -- DataTable serverSide:true lewat produksispklistbarangjadi.
// Dipilih PERTAMA; setelah itu baru Kode BOM milik barang ini (spkPilihBOM()). Mengganti barang
// mengosongkan Kode BOM yang sudah terpilih (BOM-nya milik barang sebelumnya).
let tabelBarangJadiDT = null

function spkPilihBarangJadi () {
  if (!tabelBarangJadiDT) {
    document.getElementById('tabel_data_barangjadi').innerHTML = ''
    tabelBarangJadiDT = $('#tabel_barangjadi').DataTable({
      serverSide: true,
      processing: true,
      searching: true,
      ordering: false,
      // Kotak Search bawaan DataTables (dom default, bukan 'ltip') -- kecil & di pojok kanan
      // atas seperti picker lain (lihat picker-kas.css). searchDelay menunda ajax sampai jeda
      // 400ms supaya tidak nembak request tiap ketikan walau sekarang pakai kotak bawaan.
      searchDelay: 400,
      ajax: {
        url: "{!! url('produksispklistbarangjadi') !!}",
        type: 'GET',
      },
      columns: [
        { data: 'KodeBrg' },
        { data: 'NamaBrg' },
        { data: 'Sat1' },
      ],
      lengthMenu: [[10, 25, 50, 100], [10, 25, 50, 100]],
      pageLength: 10,
      language: {
        lengthMenu: 'Tampilkan _MENU_',
        emptyTable: 'Tidak ada barang yang punya BOM',
        zeroRecords: 'Tidak ada data yang cocok dengan pencarian',
        processing: 'Memuat...'
      },
      createdRow: function (row, data) {
        $(row).addClass('pick-row').on('click', function () {
          spkPilihBarangJadiSet(data.KodeBrg, data.Sat1)
        })
      }
    })
  }

  tabelBarangJadiDT.search('').draw()
  $('#formPilihBarangJadi').modal('show')
}

// Kode BOM dihitung ulang tiap Barang Jadi (baru) diganti -- kalau barang itu cuma punya 1
// Kode BOM, langsung diisi otomatis sekalian (tombol "Cari Kode BOM" dimatikan, tidak ada yang
// perlu dipilih) DAN langsung spkBJSimpan() OTOMATIS (lihat catatan di atas spkBJForm); baru
// kalau barang itu punya 2 Kode BOM atau lebih, tombolnya tetap aktif dan user memilih sendiri
// lewat spkPilihBOM()/spkPilihBOMSet() (yang auto-simpan juga).
function spkPilihBarangJadiSet (kodebrg, satuan) {
  document.getElementById('input_spkbj_kodebrg').value = kodebrg
  document.getElementById('input_spkbj_satuan').value = satuan || ''
  document.getElementById('input_spkbj_kodebom').value = ''
  spkToggleSimpanUtama()
  $('#formPilihBarangJadi').modal('hide')

  $.ajax({
    url: "{!! url('produksispklistbombybarang') !!}",
    type: "get",
    data: { kodebrg },
    success: function (res) {
      if (res.length === 1) {
        document.getElementById('input_spkbj_kodebom').value = res[0].KodeBOM
        document.getElementById('btn_spkbj_bom').disabled = true
        spkBJSimpan()
      } else {
        document.getElementById('btn_spkbj_bom').disabled = false
      }
    },
    error: function () {
      alertify.error('Gagal memuat Kode BOM')
    }
  });
}

// Picker Kode BOM -- cuma dipakai kalau Kode Barang yang dipilih punya 2 Kode BOM berproses
// atau lebih (barang dengan 1 BOM saja langsung diisi otomatis oleh spkPilihBarangJadiSet(),
// tombol ini dimatikan). Daftarnya dari produksispklistbombybarang.
function spkPilihBOM () {
  let kodebrg = document.getElementById('input_spkbj_kodebrg').value
  if (!kodebrg) {
    alertify.warning('Pilih Kode Barang terlebih dahulu')
    return
  }

  $.ajax({
    url: "{!! url('produksispklistbombybarang') !!}",
    type: "get",
    data: { kodebrg },
    success: function (res) {
      let rowTable = ''
      res.forEach((item) => {
        rowTable += `
          <tr class="pick-row" onclick="spkPilihBOMSet('${item.KodeBOM}')">
            <td>${item.KodeBOM}</td>
            <td class="text-center">${Number(item.IsDefault) ? '<i class="bi bi-check2 text-success"></i>' : ''}</td>
          </tr>
        `
      });
      if (!res.length) {
        rowTable = '<tr><td colspan="2" class="text-center text-muted">Belum ada BOM</td></tr>'
      }
      document.getElementById('tabel_data_pilihbom').innerHTML = rowTable
      pickerKasInit('tabel_pilihbom')
      $('#formPilihBOM').modal('show')
    },
    error: function () {
      alertify.error('Gagal memuat Kode BOM')
    }
  });
}

function spkPilihBOMSet (kodebom) {
  document.getElementById('input_spkbj_kodebom').value = kodebom
  $('#formPilihBOM').modal('hide')
  // Begitu Kode BOM dipilih, langsung spkBJSimpan() OTOMATIS -- lihat catatan di atas
  // spkBJForm (ini yang membuat baris DBSPKJD + ledak Bahan Baku-nya benar-benar ada, supaya
  // picker Kode Proses di Bahan Baku, yang bergantung ke DBSPKJD.kodeBOM, langsung bisa dipakai
  // tanpa harus klik Simpan terpisah lagi).
  spkBJSimpan()
}

// ---------- Bahan Baku (dbSPKDet, sp_SPK) ----------

function spkRefreshDet () {
  $.ajax({
    url: "{!! url('produksispklistdetail') !!}",
    type: "get",
    data: { nobukti: spkNoBuktiAktif },
    success: function (res) {
      let rowTable = ''
      res.forEach((item) => {
        // data-num/data-den cuma ditaruh kalau Numerator ada (baris ini dari ledakan BOM) --
        // dipakai spkBJQntPreview() buat preview lokal, lihat catatan di atasnya.
        let attrBom = (item.Numerator !== null && item.Numerator !== undefined)
          ? ` data-num="${item.Numerator}" data-den="${item.Denominator ?? 0}"`
          : ''
        rowTable += `
          <tr${attrBom}>
            <td>${item.KODEBRG ?? ''}</td>
            <td>${item.NamaBrg ?? ''}</td>
            <td>${item.KodePrs ? item.KodePrs + (item.NamaPrs ? ' - ' + item.NamaPrs : '') : '-'}</td>
            <td class="spk-det-qty text-right">${formatAngka(Number(item.QNT ?? 0).toFixed(2))}</td>
            <td>${item.SATUAN ?? ''}</td>
            <td class="text-center spk-aksi">
              <button class="btn-action-sm btn-action-success" type="button" onclick="spkDetEdit(${item.URUT}, '${item.KODEBRG}', ${item.QNT ?? 0}, '${item.SATUAN ?? ''}', '${item.KodePrs ?? ''}')"><i class="bi bi-pen"></i></button>
              <button class="btn-action-sm btn-action-danger" type="button" onclick="spkDetHapus(${item.URUT}, ${item.URUTSPK ?? 0}, '${String(item.NamaBrg ?? item.KODEBRG ?? '').replace(/'/g, "\\'").replace(/"/g, '&quot;')}')"><i class="bi bi-trash"></i></button>
            </td>
          </tr>
        `
      });
      if (!res.length) {
        rowTable = '<tr><td colspan="6" class="text-center text-muted">Belum ada Bahan Baku</td></tr>'
      }
      document.getElementById('tabel_data_spkdet').innerHTML = rowTable
    },
    error: function () {
      alertify.error('Gagal memuat Bahan Baku')
    }
  });
}

let spkTimerBJQnt = null

function spkBJQntPreviewDebounced () {
  clearTimeout(spkTimerBJQnt)
  spkTimerBJQnt = setTimeout(spkBJQntPreview, 250)
}

// Preview lokal (BELUM tersimpan ke server) -- begitu Qty Barang Jadi diketik, baris Bahan
// Baku yang berasal dari ledakan BOM (punya data-num/data-den, lihat spkRefreshDet()) langsung
// dihitung ulang di browser pakai rumus yang sama dengan follow-up UPDATE server
// (ProduksiSPKController::spSPKJD() Choice='U'): Qty = Numerator / (Denominator, 0 dianggap 1)
// * Qty Barang Jadi. Baris Bahan Baku manual (bukan dari BOM) tidak ikut berubah. Nilai asli
// dari server dimuat ulang lagi oleh spkRefreshDet() sesudah Simpan, jadi preview yang salah
// ketik tidak pernah ikut tersimpan.
function spkBJQntPreview () {
  let qntj = unformatAngka($('#input_spkbj_qnt').val()) || 0
  document.querySelectorAll('#tabel_data_spkdet tr[data-num]').forEach(function (tr) {
    let num = parseFloat(tr.getAttribute('data-num')) || 0
    let den = parseFloat(tr.getAttribute('data-den')) || 1
    let td = tr.querySelector('.spk-det-qty')
    if (td) { td.textContent = formatAngka((num / den * qntj).toFixed(2)) }
  });
}

// Dropdown Kode Proses form Bahan Baku -- hanya proses yang terikat ke Kode BOM Barang Jadi di
// SPK ini (ProduksiSPKController::listProsesSPK()). terpilih (opsional) -- KodePrs yang langsung
// dipilih setelah daftar termuat (dipakai spkDetEdit(); kalau proses baris itu sudah tidak ada di
// daftar, tetap ditambahkan supaya tidak hilang saat disimpan ulang).
function spkIsiProses (terpilih) {
  document.getElementById('input_spkdet_kodeprs').value = terpilih || ''
}

// Picker Kode Proses -- daftar proses dari BOM Barang Jadi di SPK ini.
function spkPilihProses () {
  $.ajax({
    url: "{!! url('produksispklistproses') !!}",
    type: "get",
    data: { nobukti: spkNoBuktiAktif },
    success: function (res) {
      let rowTable = ''
      res.forEach((item) => {
        rowTable += `
          <tr class="pick-row" onclick="spkPilihProsesSet('${item.KodePrs}')">
            <td>${item.KodePrs}</td>
            <td>${item.Keterangan ?? ''}</td>
          </tr>
        `
      });
      if (!res.length) {
        alertify.warning('Tambah Barang Jadi (dengan Kode BOM) terlebih dahulu, proses diambil dari BOM-nya')
        rowTable = '<tr><td colspan="2" class="text-center text-muted">Tidak ada data</td></tr>'
      }
      document.getElementById('tabel_data_pilihproses').innerHTML = rowTable
      if (typeof pickerKasInit === 'function') { pickerKasInit('tabel_pilihproses') }
      $('#formPilihProsesSPK').modal('show')
    },
    error: function () {
      alertify.error('Gagal memuat Kode Proses')
    }
  });
}

function spkPilihProsesSet (kodeprs) {
  document.getElementById('input_spkdet_kodeprs').value = kodeprs
  $('#formPilihProsesSPK').modal('hide')
}

function spkDetTambah () {
  document.getElementById('input_spkdet_urut').value = ''
  document.getElementById('input_spkdet_kodebrg').value = ''
  document.getElementById('input_spkdet_satuan').value = ''
  document.getElementById('input_spkdet_qnt').value = '0.00'
  spkIsiProses()
  $('#spkDetForm').show()
}

function spkDetEdit (urut, kodebrg, qnt, satuan, kodeprs) {
  document.getElementById('input_spkdet_urut').value = urut
  document.getElementById('input_spkdet_kodebrg').value = kodebrg
  document.getElementById('input_spkdet_satuan').value = satuan || ''
  document.getElementById('input_spkdet_qnt').value = formatAngka(Number(qnt ?? 0).toFixed(2))
  spkIsiProses(kodeprs || '')
  $('#spkDetForm').show()
}

function spkDetTutup () {
  $('#spkDetForm').hide()
}

function spkDetSimpan () {
  let kodebrg = $('#input_spkdet_kodebrg').val()
  if (!kodebrg) {
    alertify.warning('Pilih Kode Barang terlebih dahulu')
    return
  }

  let kodeprs = $('#input_spkdet_kodeprs').val()
  if (!kodeprs) {
    alertify.warning('Pilih Kode Proses terlebih dahulu')
    return
  }

  let urut = $('#input_spkdet_urut').val()
  let choice = urut ? 'U' : 'I'

  $.ajax({
    url: "{!! url('produksispkspspk') !!}",
    type: "post",
    data: {
      _token: $('#_token').val(),
      choice: choice,
      nobukti: spkNoBuktiAktif,
      kodebrg: kodebrg,
      kodeprs: kodeprs,
      qnt: unformatAngka($('#input_spkdet_qnt').val()),
      isi: 0,
      satuan: $('#input_spkdet_satuan').val(),
      urut: urut,
    },
    success: function () {
      alertify.success(choice === 'U' ? 'Bahan Baku berhasil diubah' : 'Bahan Baku berhasil ditambahkan')
      $('#spkDetForm').hide()
      spkRefreshDet()
    },
    error: function () {
      alertify.error('Gagal menyimpan Bahan Baku')
    }
  });
}

// urutspk -- sp_SPK Choice='D' menghapus berdasarkan NoBukti+URUTSPK+URUT. Baris hasil ledak-BOM
// (dibuat sp_SPKJD) membawa URUTSPK = Urut baris Barang Jadi asalnya; baris manual URUTSPK = 0.
function spkDetHapus (urut, urutspk, namabrg) {
  alertify.confirm('Hapus Bahan Baku', 'Apakah yakin ingin menghapus "' + namabrg + '" dari SPK ini?',
    function () {
      $.ajax({
        url: "{!! url('produksispkspspk') !!}",
        type: "post",
        data: {
          _token: $('#_token').val(),
          choice: 'D',
          nobukti: spkNoBuktiAktif,
          urut: urut,
          urutspk: urutspk,
        },
        success: function () {
          alertify.success('Bahan Baku berhasil dihapus')
          spkRefreshDet()
        },
        error: function () {
          alertify.error('Gagal menghapus Bahan Baku')
        }
      });
    },
    function () {}
  );
}

// Picker Kode Barang Bahan Baku -- DataTable serverSide:true, endpoint sama persis dengan
// picker Kode Barang BOM (ProduksiBomController::listKodeBarang()), lihat
// modalProduksiBOM.blade.php's buttonKodeBarangDetail() -- pola disalin dari sana.
let tabelBahanBakuDT = null

function spkPilihBahanBaku () {
  if (!tabelBahanBakuDT) {
    document.getElementById('tabel_data_bahanbaku').innerHTML = ''
    tabelBahanBakuDT = $('#tabel_bahanbaku').DataTable({
      serverSide: true,
      processing: true,
      searching: true,
      ordering: false,
      // Kotak Search bawaan DataTables, kecil & pojok kanan atas seperti picker lain -- lihat
      // catatan spkPilihBarangJadi() di atas.
      searchDelay: 400,
      ajax: {
        url: "{!! url('produksibomlistkodebarang') !!}",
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
          document.getElementById('input_spkdet_kodebrg').value = data.KODEBRG
          document.getElementById('input_spkdet_satuan').value = data.SAT1 || ''
          $('#formPilihBahanBaku').modal('hide')
        })
      }
    })
  }

  tabelBahanBakuDT.search('').draw()
  $('#formPilihBahanBaku').modal('show')
}

// Sinkronkan grid Barang Jadi + Bahan Baku begitu modal Tambah SPK selesai dibuka (No. Bukti
// sudah pasti ada walau belum tersimpan di DB -- grid-nya sendiri cuma akan nemu kosong
// sampai baris pertama disimpan, itu wajar).
$('#formAddSPK').on('shown.bs.modal', function () {
  spkRefreshBJ()
  spkRefreshDet()
});

// Daftar SPK dimuat ulang tiap modal Tambah/Koreksi ditutup -- isinya bisa berubah (SPK baru,
// atau SPK terhapus kalau Barang Jadi terakhirnya dihapus dari dalam modal).
$('#formAddSPK').on('hidden.bs.modal', function () {
  loadAll()
});

// Modal pemilih (Kode BOM/Barang Jadi/Bahan Baku) disamakan persis dengan modal pemilih
// menu Kas/SO/PO -- pola sama dengan DOMContentLoaded di produksibom.blade.php.
document.addEventListener('DOMContentLoaded', function () {
  jQuery('#formPilihBarangJadi, #formPilihBOM, #formPilihBahanBaku, #formPilihProsesSPK').addClass('picker-kas')
  jQuery('#formPilihBarangJadi .modal-footer .btn, #formPilihBOM .modal-footer .btn, #formPilihBahanBaku .modal-footer .btn, #formPilihProsesSPK .modal-footer .btn').filter(function () {
    return jQuery.trim(jQuery(this).text()) === 'Batal'
  }).addClass('picker-kas-batal')
})

window.onload = function () {
  MasterList.kolom({ href: 'produksispk', kolom: SPK_KOLOM, onChange: loadAll })
  loadAll();
};

</script>
@endsection


<!-- start modal subgroup -->
<div class="modal fade"  id="formAddBOM" tabindex="-1" role="dialog" aria-labelledby="formAddBOMTitle" aria-hidden="true">
  <div class="modal-dialog modal-xl modal-dialog-centered"  role="document" >
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title" id="formAddBOMTitle">Tambah BOM</h5>
        
        <button type="button" class="close" data-dismiss="modal" aria-label="Close">
          <span aria-hidden="true">&times;</span>
        </button>
      </div>
      <div class="modal-body">
        <!-- <h1>Tes Modal</h1> -->
        <div class="container-fluid" style='height:32px;'>         
          <div class="row align-items-center">
            <input type="hidden" id="input_subgroup_kodegroup" value="" />
            {{-- NoUrut (2 digit, suffix Kode BOM) -- dihitung + headernya langsung di-INSERT
                 sekali di buttonAdd() (produksibom.blade.php, lewat produksibomnextkodebom)
                 lalu disimpan di sini. --}}
            <input type="hidden" id="input_BOM_noUrut" value="" />
            <div class="col-2">
              <div class="form-group mb-0">
                <label class="mb-0">Kode BOM</label>
              </div>
            </div>
            <div class="col-2">
              <div class="form-group mb-0">
                <input type="text" class="form-control" id="input_BOM_kodeBOM" placeholder="Kode BOM" disabled>
              </div>
            </div>

            <div class="col-2 pl-4">
              <div class="form-group mb-0">
                <div class="form-check d-flex align-items-center p-0 m-0">
                  <label class="form-check-label mb-0 ml-2" for="input_BOM_default">Default  </label>
                  <input type="checkbox" class="form-check-input position-static m-0" style="margin-left: 10px !important;" id="input_BOM_default" name="input_BOM_default" value="1" onchange="pbSetDefault(this.checked)">
                </div>
              </div>
            </div>
          </div>
        </div>

        <div class="container-fluid mt-4">
          {{-- Daftar Proses -- SEMUA proses master (DBPRoses) ditampilkan lewat
               produksibomlistprosesflagged (bukan cuma yang sudah ditambahkan ke BOM ini),
               kolom Status menandai mana yang sudah punya isi (DBBOMProses). Klik baris mana
               saja (sudah/belum) untuk lanjut ke Detail BOM -- tidak ada lagi langkah "Tambah
               Proses" terpisah, lihat pbModalPilihProses()/listProsesFlagged(). --}}
          <div class="row">
            <table id="tabel_proses_modal" class="pb-sub-table">
              <thead class="text-center">
                <tr>
                  <th scope="col">Kode Proses</th>
                  <th scope="col">Nama Proses</th>
                  <th scope="col">Status</th>
                  <th scope="col">Actions</th>
                </tr>
              </thead>
              <tbody id="tabel_data_proses_modal" class="text-left">
                <tr><td colspan="4" class="text-center text-muted">Memuat&hellip;</td></tr>
              </tbody>
            </table>
          </div>
        </div>
    <hr>
    <div class="container-fluid" style='height:32px;'>
      <div class="row align-items-center">
          <div class="col-6">
            <div class="form-group mb-0">
              <label class="mb-0">Detail BOM: <span id="pbModalKodePrsLabel" class="text-muted">pilih Kode Proses di atas</span></label>
            </div>
          </div>

        <div class="col-2 ml-auto text-right">
          <button type="button" class="btn btn-sm btn-chip-biru" id="btnTambahDetailBom" onclick="pbDetTambahBaris()">Tambah Detail</button>
        </div>
      </div>
    </div>

        {{-- Detail BOM -- Tambah dan Edit sekarang INLINE langsung di baris tabel (tidak ada
             lagi sub-form terpisah): pbDetTambahBaris() menambah satu baris kosong yang
             langsung bisa diisi di tabel ini, pbDetEditBaris(urut) mengubah baris yang sudah
             ada jadi bisa diedit di tempat. Kode Barang tetap dicari lewat modal picker
             (#formKodeBarangDetail) -- hasil pilihannya ditulis balik ke input baris yang
             sedang aktif (pbDetInlineKodeBarangInput), bukan ke satu input tetap seperti
             sebelumnya. --}}
        <div class="container-fluid mt-4">
          <div class="row">
            <table id="tabel_detailbom" class="pb-sub-table">
              <thead class="text-center">
                <tr>
                  <th scope="col">Kode Barang</th>
                  <th scope="col">Nama Barang</th>
                  <th scope="col">Satuan</th>
                  <th scope="col">Numerator</th>
                  <th scope="col">Denominator</th>
                  <th scope="col">Loss Ratio</th>
                  <th scope="col">Actions</th>
                </tr>
              </thead>
              <tbody id="tabel_data_detailbom" class="text-left">
                <tr><td colspan="7" class="text-center text-muted">Pilih Kode Proses di atas</td></tr>
              </tbody>
            </table>
          </div>
        </div>
    </div>
  </div>

</div>
</div>
</div>
<!-- End modal subgroup-->

<!-- Picker "Kode Barang" (DBBARANG, 18rb+ baris) -- dipakai Tambah Detail BOM
     (buttonKodeBarangDetail()). Beda dengan picker Kode Proses di atas (muat semua sekaligus,
     paging client-side lewat pickerKasInit): tabelnya DataTable serverSide:true lewat
     produksibomlistkodebarang (ROW_NUMBER()/COUNT() OVER(), pola sama dengan #tabel di
     produksibom.blade.php) -- lihat buttonKodeBarangDetail()/tabelKodeBarangDetDT di
     @section('js' ) bawah. Kotak cari di sini TETAP cari-ketik-Enter (bukan live-search tiap
     ketikan) supaya tidak nembak query server-side tiap huruf. -->
<div class="modal fade" id="formKodeBarangDetail" tabindex="-1" role="dialog" aria-labelledby="formKodeBarangDetailLabel" aria-hidden="true">
  <div class="modal-dialog modal-lg modal-dialog-centered" role="document">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title" id="formKodeBarangDetailLabel">Kode Barang</h5>
        <button type="button" class="close" data-dismiss="modal" aria-label="Close">
          <span aria-hidden="true">&times;</span>
        </button>
      </div>
      <div class="modal-body">
        <div class="container-fluid mt-2">
          <div class="row">
            <div class="col-12">
              <input type="text" class="form-control" id="input_cari_kodebarangdet" placeholder="Ketik Kode/Nama Barang lalu Enter&hellip; (kosongkan untuk Barang Jadi/WIP)">
            </div>
          </div>
        </div>
        <div class="container-fluid mt-4">
          <div class="row">
            <div class="col-12" style="overflow:auto; margin-top:-30px;">
              <table id="tabel_kodebarangdet" class="data-table">
                <thead><tr><th style="padding: 4px 12px;" scope="col">Kode</th><th style="padding: 4px 12px;" scope="col">Nama</th></tr></thead>
                <tbody id="tabel_data_kodebarangdet" class="text-left"><tr><td>-</td><td>-</td></tr></tbody>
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
<!-- End picker Kode Barang -->

<script>
function buttonHapusProses (kodebom, urut, kodeprs) {
  alertify.confirm('Hapus Proses', 'Apakah yakin ingin menghapus proses "' + kodeprs + '" dari BOM ini?',
    function () {
      $.ajax({
        url: "{!! url('produksibomspbomproses') !!}",
        type: "post",
        data: {
          _token: $('#_token').val(),
          choice: 'D',
          kodebom: kodebom,
          kodebrghd: '',
          nourut: '',
          isdefault: 0,
          tglawal: '1970-01-01',
          tglakhir: '1970-01-01',
          urut: urut,
          kodeprs: kodeprs,
        },
        success: function () {
          alertify.success('Proses berhasil dihapus')
          pbRefreshTabelProses()
          pbRefreshTabelDetailBom()
          pbRefreshDetailJikaAktif()
        },
        error: function (xhr) {
          alertify.error(xhr.responseJSON?.message || 'Gagal menghapus proses')
        }
      });
    },function () {
          alertify.error('Gagal menghapus proses');
        }
  );
}

// Checkbox "Default" -- header DBBOM selalu sudah ada begitu modal ini terbuka (lihat
// buttonAdd()/produksibomnextkodebom di produksibom.blade.php), jadi disimpan langsung lewat
// UPDATE (ProduksiBomController::setDefault()), tidak lagi lewat insert header sp_BOMProses.
function pbSetDefault (checked) {
  let kodebom = $('#input_BOM_kodeBOM').val()
  if (!kodebom) { return }

  $.ajax({
    url: "{!! url('produksibomsetdefault') !!}",
    type: "post",
    data: {
      _token: $('#_token').val(),
      kodebom: kodebom,
      isdefault: checked ? 1 : 0,
    },
    error: function () {
      alertify.error('Gagal menyimpan Default')
    }
  });
}

// KodePrs aktif untuk Detail BOM -- diambil dari baris yang disorot (klik) di grid "Daftar
// Proses" modal ini. Direset tiap kali grid-nya dimuat ulang dari awal (pbRefreshTabelProses
// TANPA autoPilihKodePrs) supaya tidak kebawa dari KodeBOM sebelumnya kalau user pindah BOM
// lain tanpa memilih proses baru dulu.
let pbModalKodePrsAktif = null
let pbModalKodePrsSudah = false // Status proses yang lagi aktif -- dipakai pbDetSimpanBaris() biar tidak refetch Daftar Proses tiap simpan kalau flag-nya memang tidak berubah
let pbDetRows = []        // cache hasil load Detail BOM untuk proses yang sedang aktif
let pbDetEditState = null // null | 'new' | <urut> -- baris mana (kalau ada) yang lagi inline-edit

function pbModalPilihProses (kodeprs, nama, tr, sudah) {
  pbModalKodePrsAktif = kodeprs
  pbModalKodePrsSudah = !!sudah
  pbDetEditState = null
  $('#tabel_data_proses_modal tr').removeClass('pb-row-selected')
  if (tr) { $(tr).addClass('pb-row-selected') }
  document.getElementById('pbModalKodePrsLabel').textContent = kodeprs + ' - ' + (nama || '')
  pbRefreshTabelDetailBom(kodeprs)
}

// Isi ulang grid "Daftar Proses" modal (#tabel_data_proses_modal -- id sengaja beda dari
// panel "Daftar Proses" di halaman utama (#tabel_data_proses di produksibom.blade.php):
// partial modal ini dirender (lewat include produksibom.blade.php) SEBELUM section
// content-nya sendiri, jadi dua elemen ber-id sama akan membuat document.getElementById()
// di KEDUA file selalu kena elemen modal yang duluan muncul di DOM, bukan panel aslinya --
// lihat juga catatan hasil debug "Daftar Proses tidak muncul".
// SEMUA proses master (DBPRoses) ditampilkan lewat produksibomlistprosesflagged (bukan cuma
// yang sudah ditambahkan ke BOM ini seperti produksibomlistproses yang dipakai panel halaman
// utama) -- kolom Status menandai mana yang sudah punya baris DBBOMProses untuk KodeBOM ini.
// Klik baris mana saja (sudah/belum) langsung lanjut ke Detail BOM, tidak ada lagi langkah
// "Tambah Proses" terpisah -- baris yang belum pernah dipakai baru benar-benar dibuat di
// DBBOMProses saat Detail BOM pertamanya disimpan (lihat ProduksiBomController::spBOM()).
// autoPilihKodePrs (opsional) -- dipakai buttonTambahDetail() di produksibom.blade.php DAN
// pbDetSimpanBaris() di bawah (supaya re-fetch flag Status tidak kehilangan baris yang
// sedang dipilih): begitu grid selesai dimuat, baris KodePrs ini langsung disorot ulang tanpa
// user klik lagi. autoTambah (opsional) -- kalau true, sub-baris inline Tambah Detail BOM
// langsung dibuka juga sesudahnya (dipakai tombol "+" di panel Daftar Proses halaman utama).
function pbRefreshTabelProses (autoPilihKodePrs, autoTambah) {
  let kodebom = $('#input_BOM_kodeBOM').val()
  if (!kodebom) { return }

  if (!autoPilihKodePrs) {
    pbModalKodePrsAktif = null
    pbDetEditState = null
    document.getElementById('pbModalKodePrsLabel').textContent = 'pilih Kode Proses di atas'
    document.getElementById('tabel_data_detailbom').innerHTML = '<tr><td colspan="7" class="text-center text-muted">Pilih Kode Proses di atas</td></tr>'
  }

  $.ajax({
    url: "{!! url('produksibomlistprosesflagged') !!}",
    type: "get",
    data: { kodebom },
    success: function (res) {
      let rowTable = ''
      res.forEach((item) => {
        let sudah = Number(item.Sudah)
        let namaEsc = String(item.Keterangan ?? '').replace(/'/g, "\\'").replace(/"/g, '&quot;')
        rowTable += `
          <tr class="pb-modal-pilih-proses" data-kodeprs="${item.KodePrs}" onclick="pbModalPilihProses('${item.KodePrs}', '${namaEsc}', this, ${sudah})">
            <td>${item.KodePrs}</td>
            <td>${item.Keterangan ?? ''}</td>
            <td class="text-center"><span class="sp-badge ${sudah ? 'is-active' : 'is-inactive'}">${sudah ? 'Sudah' : 'Belum'}</span></td>
            <td class="text-center">
              ${sudah ? `<button class="btn-action-sm btn-action-danger" type="button" onclick="event.stopPropagation(); buttonHapusProses('${kodebom}', ${item.Urut}, '${item.KodePrs}')"><i class="bi bi-trash"></i></button>` : ''}
            </td>
          </tr>
        `
      });
      if (!res.length) {
        rowTable = '<tr><td colspan="4" class="text-center text-muted">Tidak ada data Kode Proses</td></tr>'
      }
      document.getElementById('tabel_data_proses_modal').innerHTML = rowTable

      if (autoPilihKodePrs) {
        let tr = document.querySelector('#tabel_data_proses_modal tr[data-kodeprs="' + autoPilihKodePrs + '"]')
        if (tr) {
          let item = res.find(function (r) { return r.KodePrs === autoPilihKodePrs })
          pbModalPilihProses(autoPilihKodePrs, item ? item.Keterangan : autoPilihKodePrs, tr, item ? Number(item.Sudah) : false)
          if (autoTambah) { pbDetTambahBaris() }
        }
      }
    },
    error: function () {
      alertify.error('Gagal memuat Daftar Proses')
    }
  });
}

// Detail BOM -- Tambah dan Edit sekarang INLINE langsung di baris tabel #tabel_detailbom
// (tidak ada lagi sub-form terpisah). Hanya SATU baris yang bisa inline-edit sekaligus
// (pbDetEditState), sama seperti sub-form lama cuma bisa menangani satu baris pada satu
// waktu -- makanya input inline-nya pakai id tetap (input_det_inline_*), tidak perlu id unik
// per baris.
function pbDetTambahBaris () {
  if (!pbModalKodePrsAktif) {
    alertify.warning('Klik salah satu baris di Daftar Proses terlebih dahulu')
    return
  }
  pbDetEditState = 'new'
  pbDetRenderRows()
}

// urut: KUNCI baris DBBOMDET yang diedit (KodeBOM+Urut+KodePrs). KodePrs-nya diambil dari
// item cache (pbDetRows), BUKAN dari pbModalKodePrsAktif -- supaya tetap benar kalau grid ini
// sedang menampilkan overview lintas proses (listDetailByBom, dipanggil buttonEditBom()
// sebelum satu proses dipilih).
function pbDetEditBaris (urut) {
  let item = pbDetRows.find(function (r) { return r.Urut == urut })
  if (item && item.KodePrs) { pbModalKodePrsAktif = item.KodePrs }
  pbDetEditState = urut
  pbDetRenderRows()
}

function pbDetBatalInline () {
  pbDetEditState = null
  pbDetRenderRows()
}

// Simpan Tambah/Edit Detail BOM inline -- sp_BOM Choice='I' (urut 'new') atau Choice='U'
// (urut terisi). Lihat ProduksiBomController::spBOM(): untuk Choice='I', kalau KodePrs ini
// belum pernah dipakai BOM ini (baris Daftar Proses masih Status "Belum"), baris
// DBBOMProses-nya dibuat dulu di server sebelum exec sp_bom -- form ini tidak perlu tahu
// bedanya, tinggal kirim kodeprs yang sedang aktif.
function pbDetSimpanBaris (urut) {
  if (!pbModalKodePrsAktif) {
    alertify.warning('Klik salah satu baris di Daftar Proses terlebih dahulu')
    return
  }

  let kodebrg = $('#input_det_inline_kodebrg').val()
  if (!kodebrg) {
    alertify.warning('Pilih Kode Barang terlebih dahulu')
    return
  }

  let choice = (urut === 'new') ? 'I' : 'U'
  let kodeprsAktif = pbModalKodePrsAktif

  $.ajax({
    url: "{!! url('produksibomspbom') !!}",
    type: "post",
    data: {
      _token: $('#_token').val(),
      choice: choice,
      kodebom: $('#input_BOM_kodeBOM').val(),
      kodeprs: kodeprsAktif,
      urut: choice === 'U' ? urut : '',
      kodebrg: kodebrg,
      numerator: unformatAngka($('#input_det_inline_numerator').val()),
      denominator: unformatAngka($('#input_det_inline_denominator').val()),
      lossratio: unformatAngka($('#input_det_inline_lossratio').val()),
    },
    success: function () {
      alertify.success(choice === 'U' ? 'Detail BOM berhasil diubah' : 'Detail BOM berhasil ditambahkan')
      // Daftar Proses cuma perlu dimuat ulang (1 request ekstra) kalau proses ini BARU
      // pertama kali dipakai (Choice='I' pada baris yang masih "Belum") -- itu satu-satunya
      // saat flag Status-nya benar-benar berubah. Kalau sudah "Sudah" dari awal (kasus paling
      // sering, tiap nambah/edit baris Detail berikutnya), langsung refresh Detail BOM saja
      // supaya tidak nembak request listProsesFlagged yang percuma tiap kali Simpan.
      if (choice === 'I' && !pbModalKodePrsSudah) {
        pbModalKodePrsSudah = true
        pbRefreshTabelProses(kodeprsAktif)
      } else {
        pbRefreshTabelDetailBom(kodeprsAktif)
      }
      pbRefreshDetailJikaAktif()
    },
    error: function () {
      alertify.error('Gagal menyimpan Detail BOM')
    }
  });
}

// Hapus Detail BOM -- sp_BOM Choice='D', dikunci KodeBOM+Urut+KodePrs (lihat body SP dari
// senior -- field lain diabaikan untuk Choice='D', tidak perlu dikirim benar).
function buttonHapusDetailBom (kodebom, kodeprs, urut, namabrg) {
  alertify.confirm('Hapus Detail BOM', 'Apakah yakin ingin menghapus "' + namabrg + '" dari BOM ini?',
    function () {
      $.ajax({
        url: "{!! url('produksibomspbom') !!}",
        type: "post",
        data: {
          _token: $('#_token').val(),
          choice: 'D',
          kodebom: kodebom,
          kodeprs: kodeprs,
          urut: urut,
        },
        success: function () {
          alertify.success('Detail BOM berhasil dihapus')
          pbRefreshTabelDetailBom(kodeprs)
          pbRefreshDetailJikaAktif()
        },
        error: function () {
          alertify.error('Gagal menghapus Detail BOM')
        }
      });
    },
    function () {
          alertify.error('Gagal menghapus Detail BOM')
        }
  );
}

// Picker Kode Barang (DBBARANG, 18rb+ baris) -- diinisialisasi SEKALI sebagai DataTable
// serverSide:true (pola sama dengan #tabel di produksibom.blade.php/loadAll(), tapi tanpa
// pager custom MasterList -- modal kecil ini cukup pagination bawaan DataTables), bukan muat
// semua baris lalu paging di client seperti pickerKasInit (tidak kuat untuk 18rb baris).
// Kotak cari sendiri (#input_cari_kodebarangdet, cari-ketik-Enter) dipakai menggantikan kotak
// cari bawaan DataTables (dom 'ltip' -- 'f' dilepas) supaya tidak nembak request tiap
// ketikan. initialFilter (opsional) -- dipakai tombol cari di baris inline Detail BOM, supaya
// kode barang yang sudah diketik user (readonly, diisi lewat picker ini) jadi kata kunci awal.
let tabelKodeBarangDetDT = null

function buttonKodeBarangDetail (initialFilter) {
  document.getElementById('input_cari_kodebarangdet').value = initialFilter || ''

  if (!tabelKodeBarangDetDT) {
    document.getElementById('tabel_data_kodebarangdet').innerHTML = ''
    tabelKodeBarangDetDT = $('#tabel_kodebarangdet').DataTable({
      serverSide: true,
      processing: true,
      searching: true,
      ordering: false,
      dom: 'ltip',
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
      // createdRow pakai data asli lewat closure (bukan interpolasi string ke onclick="...")
      // supaya kode/nama barang yang mengandung tanda kutip tidak bisa merusak atribut HTML --
      // lihat catatan serupa di buttonHapusDetailBom().
      createdRow: function (row, data) {
        $(row).addClass('pick-row').on('click', function () {
          buttonPilihKodeBarangDetail(data.KODEBRG, data.NAMABRG)
        })
      }
    })
  }

  tabelKodeBarangDetDT.search(initialFilter || '').draw()
  $('#formKodeBarangDetail').modal('show')
}

$(document).on('keyup', '#input_cari_kodebarangdet', function (e) {
  if (e.key === 'Enter' && tabelKodeBarangDetDT) {
    tabelKodeBarangDetDT.search($(this).val()).draw()
  }
});

// Hasil pilih Kode Barang ditulis balik ke input inline Kode Barang yang lagi aktif
// (input_det_inline_kodebrg/namabrg, baris Tambah/Edit Detail BOM -- cuma ada satu di DOM
// pada satu waktu, lihat pbDetBarisInlineHtml()), bukan ke satu input tetap seperti dulu.
function buttonPilihKodeBarangDetail (kodebrg, namabrg) {
  document.getElementById('input_det_inline_kodebrg').value = kodebrg
  document.getElementById('input_det_inline_namabrg').value = namabrg
  $('#formKodeBarangDetail').modal('hide')
}

// Render ulang #tabel_data_detailbom dari cache pbDetRows + pbDetEditState -- dipanggil
// setiap kali salah satunya berubah (load baru, buka/tutup inline edit) supaya tidak perlu
// fetch ulang server tiap kali cuma ganti mode tampilan baris.
function pbDetRenderRows () {
  let rowTable = ''

  pbDetRows.forEach((item) => {
    if (pbDetEditState !== null && pbDetEditState !== 'new' && pbDetEditState == item.Urut) {
      rowTable += pbDetBarisInlineHtml(item)
      return
    }

    let namaEsc = String(item.NAMABRG ?? item.KodeBrg ?? '').replace(/'/g, "\\'").replace(/"/g, '&quot;')
    rowTable += `
      <tr>
        <td>${item.KodeBrg}</td>
        <td>${item.NAMABRG ?? ''}</td>
        <td>${item.SAT1 ?? ''}</td>
        <td>${formatAngka(Number(item.Numerator ?? 0).toFixed(2))}</td>
        <td>${formatAngka(Number(item.Denominator ?? 0).toFixed(2))}</td>
        <td>${formatAngka(Number(item.LossRatio ?? 0).toFixed(2))}</td>
        <td class="text-center">
          <button class="btn-action-sm btn-action-success" type="button" onclick="pbDetEditBaris(${item.Urut})"><i class="bi bi-pen"></i></button>
          <button class="btn-action-sm btn-action-danger" type="button" onclick="buttonHapusDetailBom('${$('#input_BOM_kodeBOM').val()}', '${item.KodePrs}', ${item.Urut}, '${namaEsc}')"><i class="bi bi-trash"></i></button>
        </td>
      </tr>
    `
  })

  if (pbDetEditState === 'new') {
    rowTable += pbDetBarisInlineHtml(null)
  }

  if (!rowTable) {
    rowTable = '<tr><td colspan="7" class="text-center text-muted">Belum ada detail</td></tr>'
  }

  document.getElementById('tabel_data_detailbom').innerHTML = rowTable
}

// item=null -> baris baru (Tambah, Choice='I'); item terisi -> baris sedang diedit di tempat
// (Choice='U'), nilai lama jadi isi awal input. Kode Barang tetap readonly + tombol cari
// (dipilih lewat #formKodeBarangDetail, lihat buttonPilihKodeBarangDetail() di atas) supaya
// nama/satuan ikut terisi otomatis dan tidak bisa salah ketik kode yang tidak ada.
function pbDetBarisInlineHtml (item) {
  let kodebrg = item ? item.KodeBrg : ''
  let namabrg = item ? (item.NAMABRG ?? '') : ''
  let sat = item ? (item.SAT1 ?? '') : ''
  let numerator = formatAngka(Number(item ? (item.Numerator ?? 0) : 0).toFixed(2))
  let denominator = formatAngka(Number(item ? (item.Denominator ?? 0) : 0).toFixed(2))
  let lossratio = formatAngka(Number(item ? (item.LossRatio ?? 0) : 0).toFixed(2))
  let urutArg = item ? item.Urut : "'new'"

  return `
    <tr>
      <td>
        <div class="input-group input-group-sm">
          <input type="text" class="form-control" id="input_det_inline_kodebrg" value="${kodebrg}" readonly>
          <div class="input-group-append">
            <button type="button" class="btn btn-chip-biru btn-select" onclick="buttonKodeBarangDetail($('#input_det_inline_kodebrg').val())" title="Cari Kode Barang"><i class="bi bi-search"></i></button>
          </div>
        </div>
      </td>
      <td><input type="text" class="form-control form-control-sm" id="input_det_inline_namabrg" value="${namabrg}" disabled></td>
      <td><input type="text" class="form-control form-control-sm" id="input_det_inline_sat" value="${sat}" disabled></td>
      <td><input type="text" inputmode="decimal" class="form-control form-control-sm" id="input_det_inline_numerator" value="${numerator}" oninput="formatAngkaKetik(this)" onblur="formatAngkaInput(this)"></td>
      <td><input type="text" inputmode="decimal" class="form-control form-control-sm" id="input_det_inline_denominator" value="${denominator}" oninput="formatAngkaKetik(this)" onblur="formatAngkaInput(this)"></td>
      <td><input type="text" inputmode="decimal" class="form-control form-control-sm" id="input_det_inline_lossratio" value="${lossratio}" oninput="formatAngkaKetik(this)" onblur="formatAngkaInput(this)"></td>
      <td class="text-center">
        <button class="btn-action-sm btn-action-primary" type="button" onclick="pbDetSimpanBaris(${urutArg})" title="Simpan"><i class="bi bi-check2"></i></button>
        <button class="btn-action-sm btn-action-danger" type="button" onclick="pbDetBatalInline()" title="Batal"><i class="bi bi-x"></i></button>
      </td>
    </tr>
  `
}

// Isi ulang #tabel_data_detailbom -- dipanggil pbModalPilihProses() (satu proses) atau
// buttonEditBom() (produksibom.blade.php) tanpa kodeprs (overview awal lintas proses, lewat
// produksibomlistdetailbybom). Hasilnya disimpan ke pbDetRows supaya pbDetEditBaris() bisa
// ambil nilai lama baris yang diklik tanpa fetch ulang. DBBOMDET tidak punya kolom harga.
function pbRefreshTabelDetailBom (kodeprs) {
  let kodebom = $('#input_BOM_kodeBOM').val()
  if (!kodebom) { return }

  pbDetEditState = null

  $.ajax({
    url: kodeprs ? "{!! url('produksibomlistdetail') !!}" : "{!! url('produksibomlistdetailbybom') !!}",
    type: "get",
    data: kodeprs ? { kodebom, kodeprs } : { kodebom },
    success: function (res) {
      pbDetRows = res
      pbDetRenderRows()
    },
    error: function () {
      alertify.error('Gagal memuat Detail BOM')
    }
  });
}

</script>
<div id="page2" style="display: none" class="mainpage container-fluid">

    <div class="row" style="margin-top: 0px" id="contentContainer">
        <div class="col-8 text-left">
            {{-- <ka2>Form Kas</ka2> --}}
        </div>
        <div class="col-4 text-right">
            <button type="button" class="btn btn-danger btn-action-danger btn-pill-primary"
                onclick="buttonCloseForm()">CLOSE</button>
        </div>
    </div>

    <div id= "formAdd" class="">
        {{-- id="formBsGrid", not "form" — #form is already the entity-picker modal's id
             in _pickers.blade.php; duplicating it here made $("#form").modal(...) resolve
             to this plain div instead (it comes first in the DOM), so every "+"/search
             picker button silently stopped opening its modal. See newmaster.css's matching
             #formBsGrid rules for the .bs-form grid CSS this div was added for. --}}
        <div id="formBsGrid" class="">
            <div class="">
                <!-- <h1>Tes Modal</h1> -->

                <div class="container-fluid">
                    <input type="hidden" name="noUrut" id="input_add_nourut" value="" />
                    <div class="row">
                        <div class="col-12 col-lg-3">
                            <div class="row">
                                <div class="col-md-5">
                                    <div class="form-group">
                                        <label>Transaksi</label>
                                    </div>
                                </div>

                                <div class="col-md-6">
                                    <select id="input_add_transaksi" class="form-control form-select-lg mb-3"
                                        aria-label=".form-select-lg example" onChange="onChangeTransaksi()">
                                        <option value='BKK' selected>BKK</option>
                                        <option value='BKM'>BKM</option>
                                    </select>
                                </div>
                            </div>
                            <div class="row kas-row-tight">

                                <div class="col-md-5">
                                    <div class="form-group">
                                        <label>COA</label>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-group input-group">
                                        <input type="hidden" class="form-control" id="input_add_simbol" placeholder=""
                                            disabled>
                                        <input type="text" class="form-control" id="input_add_kodeperkiraan"
                                            placeholder="" disabled>
                                        <button class="btn btn-chip-biru text-right" id="buttonAddListPerkiraan"
                                            onclick="buttonAddListPerkiraan()"><i class="bi bi-search"></i></button>
                                    </div>
                                </div>

                                <div class="col-md-5">

                                </div>

                                <div class="col-md-6" style="margin-top:-10px">
                                    <div class="form-group">
                                        <textarea style="width: 100%; resize: none;" rows=1 class="form-control" id="input_add_keteranganperkiraan" disabled></textarea>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="col-12 col-lg-6">
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="row">
                                        <div class="col-md-12">
                                            <div class="row">
                                                <div class="col-md-4">
                                                    <div class="form-group">
                                                        <label>No Bukti</label>
                                                    </div>
                                                </div>
                                                <div class="col-md-8">
                                                    <div class="form-group">
                                                        <input type="text" class="form-control"
                                                            id="input_add_nobukti" placeholder="No Bukti" disabled>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <div class="col-md-6">
                                    <div class="row">
                                        <div class="col-md-12">
                                            <div class="row">
                                                <div class="col-md-4">
                                                    <div class="form-group">
                                                        <label>Tgl</label>
                                                    </div>
                                                </div>
                                                <div class="col-md-8">
                                                    <div class="form-group">
                                                        <input type="date" class="form-control text-center"
                                                            id="input_add_tanggal" value="{!! date('Y-m-d') !!}">
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div class="row kas-row-tight">
                                <div class="col-md-12">
                                    <div class="row">
                                        <div class="col-md-2">
                                            <div class="form-group">
                                                <label class="partBKK showhidePart">Kepada</label>
                                                <label class="partBKM showhidePart">Terima</label>
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="form-group">
                                                <input type="text" class="form-control" id="input_add_kepadaterima"
                                                    placeholder="">
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div class="row kas-row-tight">
                                <div class="col-md-12">
                                    <div class="row">
                                        <div class="col-md-2">
                                            <div class="form-group">
                                                <label class="partBKK showhidePart">Bon</label>
                                            </div>
                                        </div>
                                        <div class="col-md-4">
                                            <div class="form-group input-group">
                                                <input type="text" class="form-control partBKK showhidePart"
                                                    id="input_add_bon" placeholder="" disabled>

                                                <button class="btn btn-chip-biru text-right partBKK showhidePart"
                                                    id="buttonAddListBon" onclick="buttonAddListBon()"><i
                                                        class="bi bi-search"></i></button>
                                            </div>
                                        </div>
                                        <div class="col-md-2">
                                            <div class="form-group">
                                                <label class="partBKK showhidePart">Nilai Bon</label>
                                            </div>
                                        </div>
                                        <div class="col-md-4">
                                            <div class="form-group">
                                                <!-- <input type="number" class="form-control text-right partBKK showhidePart" id="input_add_nilaibon" value="0.00" disabled> -->
                                                <!-- // update ribuan -->
                                                <input type="text" id="input_add_nilaibon"
                                                    class="form-control text-right input-partial-number partBKK showhidePart"
                                                    value='0.00' disabled>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="col-12 col-lg-2">
                            <div class="row">
                                <div class="col-md-12">
                                    <div class="row">
                                        <div class="form-group">
                                            <label></label>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-12">
                                    <div class="row">
                                        <div class="form-group">
                                            <label></label>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-12">
                                    <div class="row">
                                        <div class="form-check form-group text-left">
                                            <input class="form-check-input partBKK showhidePart" type="checkbox"
                                                value="" id="checkBoxKembaliUang"
                                                onchange="onclickKembaliUang()">
                                            <label class="form-check-label partBKK showhidePart"
                                                for="flexCheckDefault">
                                                Kembali Uang
                                            </label>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="container-fluid">
                    <hr />
                </div>
                <div class="container-fluid mt-4" style="overflow-x: auto; padding:0; margin:0;">

                    <div class="dph-table-outer">
                        <div class="dph-table-wrap">
                            <table id="addTable" class="dph-tb">
                                <thead>
                                    <tr>
                                        <th scope="col">Devisi</th>
                                        <th scope="col">COA</th>
                                        <th scope="col">Keterangan COA</th>
                                        <th scope="col">COA</th>
                                        <th scope="col">Keterangan COA</th>
                                        <th scope="col" class="num">Jumlah</th>
                                        <th scope="col">Keterangan</th>
                                        <th scope="col">Costing</th>
                                        <th scope="col">Sub Cost</th>
                                        <th scope="col">Actions</th>
                                    </tr>
                                </thead>

                                <tbody id="addTableData" class="">
                                    <tr>
                                        <td colspan="9" class="text-center">Belum ada data</td>
                                    </tr>
                                </tbody>

                            </table>
                        </div>
                    </div>
                </div>

                <div class="col-md-12 text-right">

                </div>

                <div class="col-md-12">
                    <div class="row">
                        <div class="col-md-12 mt-2 text-right" style="padding: 1rem 0 ;">
                            <button id="buttonAddAddItem" type="button" class="btn btn-chip-biru"
                                onclick="buttonAddAddItem()">Tambah</button>
                        </div>
                    </div>
                </div>

                <div id="formAddAdd" class="container-fluid showhideitem">
                    {{-- Panel Tambah/Edit item: grid 2 kolom, tiap sel (.aa-half) = label | kode | nama.
                         Grid-nya .aa-* di public/css/newmaster.css (dipakai juga bank/_form.blade.php).
                         Semua ID tetap - kas.js membacanya langsung.
                         Sel bersyarat (#rowCustsupp, #rowNoTitipan, #rowCosting, #rowSubCosting) sengaja
                         ditaruh paling akhir: kas.js menyembunyikannya lewat .hide(), dan sel yang tersembunyi
                         keluar dari alur grid, jadi sel yang tampil otomatis bergeser mengisi tempat kosong.
                         Tiap sel bersyarat harus tetap SATU elemen pembungkus label + input. --}}
                    <div class="aa-grid">
                        {{-- Baris 1 kiri: Devisi & Valas. Dropdown, bukan modal picker lagi. Opsi diisi
                             kasMuatDevisiValas() di public/js/kas.js saat halaman dibuka; opsi di sini hanya
                             cadangan sampai daftarnya termuat. Nama devisi tetap disimpan di #AddAddNamaDevisi
                             (hidden). Opsi Valas "IDR - Rupiah - 1.00"; data-kurs mengisi Kurs saat dipilih
                             (onChangeValas() di public/js/kas.js). --}}
                        <div class="aa-half">
                            <label for="AddAddKodeDevisi">Devisi</label>
                            <div>
                                <select id="AddAddKodeDevisi" class="form-control form-select-lg"
                                    onchange="onChangeDevisi()">
                                    <option value="01" data-nama="Accounting">01 - Accounting</option>
                                </select>
                                <input id="AddAddNamaDevisi" type="hidden" value="Accounting">
                            </div>
                            <div class="aa-pair">
                                <label for="AddAddValas">Valas</label>
                                <select id="AddAddValas" class="form-control form-select-lg"
                                    onchange="onChangeValas()">
                                    <option value="IDR" data-kurs="1">IDR</option>
                                </select>
                            </div>
                        </div>

                        {{-- Baris 1 kanan: Kurs & Jumlah --}}
                        <div class="aa-half">
                            <label for="AddAddKurs">Kurs</label>
                            <input id="AddAddKurs" type="number" value="1.00"
                                class="text-right form-control" disabled>
                            <div class="aa-pair">
                                <label for="AddAddJumlah">Jumlah</label>
                                <div class="input-group">
                                    <input id="AddAddJumlah" type="text" value="0.00"
                                        class="text-right form-control aa-jumlah"
                                        oninput='formatAngkaKetik(this)'
                                        onblur='formatAngkaInput(this)'>
                                    {{-- Buka ulang Pelunasan Hutang (BKK + Lawan lokal/exim, mode tambah).
                                         Tampil/sembunyi lewat aturTombolBukaTunai() di public/js/kas.js. --}}
                                    <button id="buttonBukaTunai" type="button"
                                        onclick="buttonBukaTunai()" class="btn btn-chip-biru"
                                        title="Pelunasan Hutang" style="display:none"><i
                                            class="bi bi-list-check"></i></button>
                                </div>
                            </div>
                        </div>

                        {{-- Lawan bisa diketik lalu Enter: kode persis cocok -> langsung dipilih, selain itu
                             daftar Lawan dibuka dan disaring dengan teks tsb - lihat onKeyPressLawan()
                             di public/js/kas.js. --}}
                        <div class="aa-half">
                            <label for="AddAddLawan">Lawan</label>
                            <div class="input-group">
                                <input id="AddAddLawan" type="text"
                                    class="form-control" onkeypress="onKeyPressLawan(event)"
                                    oninput="onInputLawan()">
                                <input id="AddAddKodeLawan" type="hidden"
                                    class="form-control" disabled>
                                <button id="buttonAddListLawan" type="button"
                                    onclick="buttonAddListLawan()"
                                    class="btn btn-chip-biru" aria-label="Cari Lawan"><i
                                        class="bi bi-search"></i></button>
                            </div>
                            <input id="AddAddKeteranganLawan" type="text"
                                class="form-control" aria-label="Keterangan Lawan" disabled>
                        </div>

                        <div class="aa-half">
                            <label for="AddAddKodeDepartemen">Departemen</label>
                            <div class="input-group">
                                <input id="AddAddKodeDepartemen" type="text" class="form-control"
                                    disabled>
                                <button id="buttonAddListDepartemen" type="button"
                                    onclick="buttonAddListDepartemen()" class="btn btn-chip-biru"
                                    aria-label="Cari Departemen"><i class="bi bi-search"></i></button>
                            </div>
                            <input id="AddAddNamaDepartemen" type="text" class="form-control"
                                aria-label="Nama Departemen" disabled>
                        </div>

                        <div class="aa-half">
                            <label for="AddAddKeterangan">Keterangan</label>
                            <input id="AddAddKeterangan" type="text" value=""
                                class="form-control aa-span">
                        </div>

                        <div class="aa-half">
                            <label for="AddAddKeteranganDetail">Ket. Det</label>
                            <input id="AddAddKeteranganDetail" type="text" value=""
                                class="form-control aa-span">
                        </div>

                        {{-- ===== Sel bersyarat - urutan: Custsupp, No Titipan, Costing, SubCosting ===== --}}
                        <div class="aa-half" id="rowCustsupp">
                            <label for="AddAddKodeCustsupp">Custsupp</label>
                            <div class="input-group">
                                <input id="AddAddKodeCustsupp" type="text"
                                    class="form-control" disabled>
                                <button id="buttonAddListCustsupp" type="button"
                                    onclick="buttonAddListCustsupp()" class="btn btn-chip-biru"
                                    aria-label="Cari Custsupp"><i class="bi bi-search"></i></button>
                            </div>
                            <input id="AddAddNamaCustsupp" type="text"
                                class="form-control" aria-label="Nama Custsupp" disabled>
                        </div>

                        {{-- No Titipan: hanya BKK + Lawan 113400. Bisa diketik lalu Enter, atau browse lewat
                             tombol cari - lihat buttonAddListTitipan() di public/js/kas.js.
                             Tampil/sembunyi lewat resetTitipan(). --}}
                        <div class="aa-half" id="rowNoTitipan" style="display:none">
                            <label for="AddAddNoTitipan">No Titipan</label>
                            <div class="input-group aa-span">
                                <input id="AddAddNoTitipan" type="text" class="form-control"
                                    onkeypress="onKeyPressNoTitipan(event)">
                                <input id="AddAddUrutTitipan" type="hidden" disabled>
                                <button id="buttonAddListTitipan" type="button"
                                    onclick="buttonAddListTitipan()" class="btn btn-chip-biru"
                                    aria-label="Cari No Titipan"><i class="bi bi-search"></i></button>
                            </div>
                        </div>

                        <div class="aa-half" id="rowCosting">
                            <label for="AddAddKodeCosting">Costing</label>
                            <div class="input-group">
                                <input id="AddAddKodeCosting" type="text" class="form-control"
                                    disabled>
                                <button id="buttonAddListCosting" type="button"
                                    onclick="buttonAddListCosting()"
                                    class="btn btn-primary" aria-label="Pilih Costing">+</button>
                            </div>
                            <input id="AddAddNamaCosting" type="text" class="form-control"
                                aria-label="Nama Costing" disabled>
                        </div>

                        <div class="aa-half" id="rowSubCosting">
                            <label for="AddAddKodeSubCosting">SubCosting</label>
                            <div class="input-group">
                                <input id="AddAddKodeSubCosting" type="text" class="form-control"
                                    disabled>
                                <button id="buttonAddListSubCosting" type="button"
                                    onclick="buttonAddListSubCosting()"
                                    class="btn btn-primary" aria-label="Pilih SubCosting">+</button>
                            </div>
                            <input id="AddAddNamaSubCosting" type="text" class="form-control"
                                aria-label="Nama SubCosting" disabled>
                        </div>

                        {{-- id="contentContainer" wajib dipertahankan: gaya .btn-pill-* di tableMaster2.css
                             hanya berlaku di dalam #contentContainer. --}}
                        <div class="aa-actions" id="contentContainer">
                            <button type="button" class="btn btn-danger btn-action-danger btn-pill-primary"
                                onclick="buttonAddBatal()">Batal</button>

                            <button id="buttonSubmitAddAdd" type="button" onclick="submitAddAdd()"
                                class="btn btn-primary btn-action-primary btn-pill-primary">Simpan</button>

                            <button id="buttonSubmitAddEdit" type="button" onclick="submitAddEdit()"
                                class="btn btn-primary btn-action-primary btn-pill-primary">Simpan</button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

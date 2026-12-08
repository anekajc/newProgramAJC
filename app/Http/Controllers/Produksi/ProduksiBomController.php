<?php

namespace App\Http\Controllers\Produksi;
use App\Http\Controllers\Controller;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

// Browser BOM (Bill of Materials) untuk item Barang Jadi/WIP -- 4 panel mengikuti tampilan
// lama (System Inventory Control > BOM): daftar barang (kiri), lalu di kanan daftar BOM per
// item, daftar proses per BOM, dan detail komponen BOM. Baru tahap browse (Read) --
// Tambah/Koreksi/Cetak belum diisi, lihat buttonAdd()/buttonEdit()/submitPrint() di blade.
class ProduksiBomController extends Controller
{
  public function index(Request $req) {
    $akses = app('App\Http\Controllers\GlobalController')->getAkses1('', $req->path());
    if (!$akses || !$akses->HASACCESS) {
        return redirect('/home');
    }

    $periode = app('App\Http\Controllers\GlobalController')->getPeriode();

    return view('produksi.produksibom', [
      "periode" => $periode,
      "akses" => $akses,
    ]);
  }

  // Panel kiri ("Daftar Barang Jadi dan WIP") -- server-side DataTables, kolom Kode Barang/
  // Nama Barang. Query persis dari senior: vwBarang, IsBarang 2/4 (Jadi/WIP) atau 3 tanpa
  // Jasa (IsJasa=0) -- bukan DBBARANG.KODEGRP langsung.
  public function loadAllBarang(Request $req) {
    $query = DB::connection('SML')->table('vwBarang')
      ->where(function ($q) {
        $q->where('IsBarang', 2)
          ->orWhere('IsBarang', 4)
          ->orWhere(function ($q2) {
            $q2->where('IsBarang', 3)->where('IsJasa', 0);
          });
      });

    $search = $req->input('search.value');
    if (!empty($search)) {
      $query->where(function ($q) use ($search) {
        $q->where('KodeBrg', 'like', "%{$search}%")
          ->orWhere('NamaBrg', 'like', "%{$search}%");
      });
    }

    $start = (int) $req->input('start', 0);
    $length = (int) $req->input('length', 10);

    // DBSMLNEW's compatibility level doesn't support OFFSET/FETCH, page via ROW_NUMBER()
    // instead (sama pola dengan MasterBarangController::loadAll()).
    $dataQuery = (clone $query)->select(
      'KodeBrg', 'NamaBrg', 'Sat1',
      DB::raw('ROW_NUMBER() OVER (ORDER BY KodeBrg) as RowNum'),
      DB::raw('COUNT(*) OVER () as TotalCount')
    );

    $paged = DB::connection('SML')->query()->fromSub($dataQuery, 'sub');
    if ($length >= 0) {
      $paged->whereBetween('RowNum', [$start + 1, $start + $length]);
    }

    $data = $paged->get();
    $total = $data->isNotEmpty() ? (int) $data->first()->TotalCount : (clone $query)->count();

    return response()->json([
      "draw" => intval($req->input('draw')),
      "recordsTotal" => $total,
      "recordsFiltered" => $total,
      "data" => $data,
    ]);
  }

  // Kode BOM berikutnya untuk satu Kode Barang (dipanggil buttonAdd() di modalProduksiBOM) --
  // pola <KodeBrg>-NN, NN dari NoUrut (varchar 2 digit) terbesar yang sudah dipakai + 1.
  // Belum ada baris untuk barang itu -> NoUrut mulai dari 01.
  // Dipanggil buttonAdd() (produksibom.blade.php) -- sekarang langsung INSERT header DBBOM
  // (bukan cuma menghitung nama Kode BOM berikutnya untuk ditampilkan), supaya Kode BOM-nya
  // sudah benar-benar ada begitu modal Tambah dibuka (user tinggal pilih Kode Proses, tidak
  // perlu lagi langkah "Tambah Proses" terpisah -- lihat listProsesFlagged()/spBOM()). DBBOM
  // cuma 6 kolom (lihat INFORMATION_SCHEMA), jadi di-insert langsung di sini, tidak lewat
  // sp_BOMProses (SP itu baru insert header sebagai EFEK SAMPING kalau ikut insert satu baris
  // proses sekaligus -- di alur baru ini belum tentu ada proses yang langsung dipilih).
  public function nextKodeBom(Request $req) {
    $kodebrg = $req->kodebrg;

    // NoUrut terbesar dihitung dari kolom KodeBrg DAN dari awalan KodeBOM (<KodeBrg>-NN):
    // ada baris DBBOM lama yang KodeBrg-nya NULL (mis. 10102011780001-02), kalau cuma
    // mengandalkan KodeBrg baris itu tidak terhitung -- Kode BOM "baru" yang dihasilkan malah
    // bentrok dengan BOM yang sudah ada.
    $row = DB::connection('SML')->selectOne(
      "SELECT MAX(CAST(NoUrut AS INT)) as MaxUrut FROM DBBOM
       WHERE KodeBrg = ? OR LEFT(KodeBOM, LEN(?) + 1) = ? + '-'",
      [$kodebrg, $kodebrg, $kodebrg]
    );
    $urut = str_pad(((int) ($row->MaxUrut ?? 0)) + 1, 2, '0', STR_PAD_LEFT);
    $kodebom = $kodebrg . '-' . $urut;

    DB::connection('SML')->insert(
      'INSERT INTO DBBOM (KodeBOM, KodeBrg, NoUrut, IsDefault, TglAwal, TglAkhir) VALUES (:kodebom, :kodebrg, :urut, 0, :tglawal, :tglakhir)',
      ['kodebom' => $kodebom, 'kodebrg' => $kodebrg, 'urut' => $urut, 'tglawal' => '1970-01-01', 'tglakhir' => '1970-01-01']
    );

    return response()->json([
      'kodebom' => $kodebom,
      'urut' => $urut,
    ]);
  }

  // Checkbox "Default" di modal Tambah/Edit BOM -- dulu cuma tersimpan sebagai efek samping
  // insert header lewat sp_BOMProses Choice='I' (submitAddProses(), sudah dihapus bareng
  // langkah "Tambah Proses"). Sekarang header DBBOM selalu sudah ada duluan (dibuat langsung
  // di nextKodeBom()), jadi checkbox ini butuh jalur simpan sendiri -- UPDATE langsung,
  // tidak ada logika "cuma satu Default per barang" (sp_BOMProses dulu juga tidak menegakkan
  // itu, cuma menyimpan apa adanya).
  public function setDefault(Request $req) {
    DB::connection('SML')->update(
      'UPDATE DBBOM SET IsDefault = :isdefault WHERE KodeBOM = :kodebom',
      ['isdefault' => $req->isdefault ? 1 : 0, 'kodebom' => $req->kodebom]
    );

    return response()->json(['success' => true]);
  }

  // Tombol Hapus (trash) di baris "Daftar BOM" -- hapus Kode BOM ini beserta SEMUA isinya
  // (cascade manual, DBBOM tidak punya FK/ON DELETE CASCADE ke dua tabel ini): semua baris
  // DBBOMDET milik KodeBOM ini dulu (lintas proses), baru DBBOMProses-nya, baru header DBBOM
  // sendiri -- satu transaksi supaya tidak berhenti setengah jalan. Dikonfirmasi dulu di
  // sisi Blade (alertify.confirm) sebelum sampai ke sini, karena tidak bisa dibatalkan.
  public function hapusBom(Request $req) {
    DB::connection('SML')->transaction(function () use ($req) {
      DB::connection('SML')->delete('DELETE FROM DBBOMDET WHERE KodeBOM = :kodebom', ['kodebom' => $req->kodebom]);
      DB::connection('SML')->delete('DELETE FROM DBBOMProses WHERE KodeBOM = :kodebom', ['kodebom' => $req->kodebom]);
      DB::connection('SML')->delete('DELETE FROM DBBOM WHERE KodeBOM = :kodebom', ['kodebom' => $req->kodebom]);
    });

    return response()->json(['success' => true]);
  }

  // buttonHapusProses() di modalProduksiBOM.blade.php -- sp_BOMProses (body lengkap dicek
  // lewat OBJECT_DEFINITION, bukan ditebak). Sekarang cuma dipanggil untuk Choice='D' (Hapus
  // Proses) -- Choice='I' (Tambah Proses manual) sudah tidak dipakai lagi sejak baris
  // DBBOMProses dibuat otomatis di spBOM() begitu Detail BOM pertamanya disimpan.
  // Choice='D': SP hapus DBBOMProses WHERE KodeBOM+Urut, lalu kalau KodeBOM itu jadi tidak
  // punya proses sama sekali lagi, SP ikut hapus header DBBOM-nya juga (auto-hapus BOM
  // kosong) -- SP SENDIRI TIDAK CEK DBBOMDET sama sekali, jadi proses yang masih punya
  // Detail BOM akan ikut ter-delete begitu saja kalau dibiarkan. Makanya dicegah di sini:
  // kalau DBBOMDET masih ada baris untuk KodeBOM+KodePrs ini, tolak sebelum sampai exec SP.
  public function spBOMProses(Request $req) {
    if ($req->choice === 'D') {
      $row = DB::connection('SML')->selectOne(
        'SELECT COUNT(*) as Total FROM DBBOMDET WHERE KodeBOM = :kodebom AND KodePrs = :kodeprs',
        ['kodebom' => $req->kodebom, 'kodeprs' => $req->kodeprs]
      );
      if (($row->Total ?? 0) > 0) {
        return response()->json([
          'success' => false,
          'message' => 'Proses ini masih punya Detail BOM, hapus semua detailnya dulu sebelum menghapus proses.',
        ], 422);
      }
    }

    DB::connection('SML')->statement('exec sp_BOMProses ?,?,?,?,?,?,?,?,?', [
      $req->choice,
      $req->kodebom,
      $req->kodebrghd,
      $req->nourut,
      $req->isdefault,
      $req->tglawal,
      $req->tglakhir,
      $req->urut,
      $req->kodeprs,
    ]);

    return response()->json(['success' => true]);
  }

  // Dipanggil blade (pbPilihBarang(), buttonAdd(), window.onload -- lihat pbBomDraftKosong di
  // produksibom.blade.php) untuk membuang SATU Kode BOM tertentu yang baru saja dibuat
  // nextKodeBom() tapi ditinggal begitu saja sebelum sempat dipilihkan Kode Proses apa pun
  // (jadi belum punya baris DBBOMProses sama sekali). Dikunci KodeBOM persis + syarat belum
  // ada DBBOMProses (sama seperti pola hapusBom() di atas, tapi di sini tidak perlu cascade ke
  // DBBOMDET/DBBOMProses karena keduanya memang belum pernah terisi untuk Kode BOM ini) supaya
  // tidak pernah salah menghapus Kode BOM yang sudah punya isi.
  public function cleanupEmptyBom(Request $req) {
    $kodebom = trim((string) $req->kodebom);
    if ($kodebom === '') {
      return response()->json(['success' => true]);
    }

    DB::connection('SML')->delete(
      'DELETE FROM DBBOM WHERE KodeBOM = :kodebom AND NOT EXISTS (SELECT 1 FROM DBBOMProses WHERE KodeBOM = :kodebom2)',
      ['kodebom' => $kodebom, 'kodebom2' => $kodebom]
    );

    return response()->json(['success' => true]);
  }

  // Panel "Daftar BOM untuk Kode Barang" -- semua BOM milik satu item.
  public function listBom(Request $req) {
    return DB::connection('SML')->select(
      'SELECT A.* FROM DBBOM A WHERE A.KodeBrg = :kodebrg ORDER BY A.KodeBOM',
      ['kodebrg' => $req->kodebrg]
    );
  }

  // Dipanggil sekali tiap pilih baris Barang (pbPilihBarang()/pbMuatBundle()) -- gantinya
  // listBom()+listProsesFlagged()+listDetail() dipanggil TERPISAH tiap klik baris BOM/Proses
  // (3 round-trip berantai tiap turun 1 level, itu sebabnya klik di panel kanan kerasa
  // lambat meski query masing-masing cepat -- data satu Barang (BOM, DBBOMProses,
  // DBBOMDET) totalnya kecil, jadi lebih murah ditarik SEKALIGUS di sini lalu klik BOM/Proses
  // di client cukup filter array di memori (pbHitungProsesFlagged()/pbHitungDetail() di
  // blade), tidak nge-request lagi sama sekali. Ditarik ulang (refetch) sesudah mutasi apa pun
  // (Tambah/Hapus BOM, Default, Tambah/Edit/Hapus Detail) supaya cache tetap sinkron.
  public function bomBundle(Request $req) {
    $kodebrg = $req->kodebrg;

    $boms = DB::connection('SML')->select(
      'SELECT A.* FROM DBBOM A WHERE A.KodeBrg = :kodebrg ORDER BY A.KodeBOM',
      ['kodebrg' => $kodebrg]
    );
    $kodeboms = array_map(fn ($b) => $b->KodeBOM, $boms);

    $prosesMaster = DB::connection('SML')->select('SELECT KodePrs, Keterangan FROM DBPRoses ORDER BY KodePrs');

    $prosesUsed = [];
    $detail = [];
    if (!empty($kodeboms)) {
      $placeholders = implode(',', array_fill(0, count($kodeboms), '?'));
      $prosesUsed = DB::connection('SML')->select(
        "SELECT KodeBOM, KodePrs, Urut FROM DBBOMProses WHERE KodeBOM IN ($placeholders)",
        $kodeboms
      );
      $detail = DB::connection('SML')->select(
        "SELECT A.*, B.NAMABRG, B.SAT1
         FROM DBBOMDET A
         LEFT OUTER JOIN DBBARANG B ON B.KODEBRG = A.KodeBrg
         WHERE A.KodeBOM IN ($placeholders)
         ORDER BY A.KodeBOM, A.KodePrs, A.Urut",
        $kodeboms
      );
    }

    return response()->json([
      'boms' => $boms,
      'prosesMaster' => $prosesMaster,
      'prosesUsed' => $prosesUsed,
      'detail' => $detail,
    ]);
  }

  // Panel "Daftar Proses" -- proses milik satu BOM.
  public function listProses(Request $req) {
    return DB::connection('SML')->select(
      'SELECT A.*, P.Keterangan
        FROM DBBOMProses A
        LEFT OUTER JOIN DBPRoses P ON P.KodePrs = A.KodePrs
        WHERE A.KodeBOM = :kodebom
        ORDER BY A.Urut',
      ['kodebom' => $req->kodebom]
    );
  }

  // Grid "Daftar Proses" di modal Tambah/Edit BOM (modalProduksiBOM.blade.php) -- SEMUA
  // proses master (DBPRoses) ditampilkan sekaligus (bukan cuma yang sudah ditambahkan ke BOM
  // ini seperti listProses()), masing-masing dikasih flag Sudah (1 = proses ini sudah punya
  // baris DBBOMProses untuk KodeBOM ini). Menggantikan alur lama "Tambah Proses" terpisah --
  // user tinggal klik baris mana saja (sudah ada maupun belum) untuk lanjut ke Detail BOM;
  // kalau baru pertama kali dipilih (belum ada DBBOMProses-nya), baris itu baru benar-benar
  // dibuat saat Detail BOM pertamanya disimpan (lihat spBOM()).
  public function listProsesFlagged(Request $req) {
    return DB::connection('SML')->select(
      'SELECT p.KodePrs, p.Keterangan, bp.Urut,
              CASE WHEN bp.KodePrs IS NOT NULL THEN 1 ELSE 0 END AS Sudah
       FROM DBPRoses p
       LEFT OUTER JOIN DBBOMProses bp ON bp.KodeBOM = :kodebom AND bp.KodePrs = p.KodePrs
       ORDER BY p.KodePrs',
      ['kodebom' => $req->kodebom]
    );
  }

  // Picker "Kode Barang" (modalProduksiBOM.blade.php, Tambah Detail BOM) -- DBBARANG punya
  // 18rb+ baris, jadi dipaging betulan server-side (pola sama dengan loadAllBarang() di atas
  // dan MasterBarangController::loadAll() -- ROW_NUMBER()/COUNT() OVER() karena compat level
  // DBSMLNEW tidak dukung OFFSET/FETCH), bukan TOP 100 + DataTables client-side seperti versi
  // lama. Tabel #tabel_kodebarangdet diinisialisasi sebagai DataTable serverSide:true di
  // modalProduksiBOM.blade.php, kirim start/length/search.value standar DataTables. Belum ada
  // pencarian -> dibatasi KODEGRP WIP/BJ (barang jadi/WIP, komponen BOM biasanya dari sini);
  // sudah mengetik -> cari KODEBRG/NAMABRG di SELURUH DBBARANG (sengaja tidak dibatasi
  // KODEGRP, sama seperti perilaku lama).
  public function listKodeBarang(Request $req) {
    $query = DB::connection('SML')->table('DBBARANG');

    $search = $req->input('search.value');
    if (!empty($search)) {
      $query->where(function ($q) use ($search) {
        $q->where('KODEBRG', 'like', "%{$search}%")
          ->orWhere('NAMABRG', 'like', "%{$search}%");
      });
    } else {
      $query->whereIn('KODEGRP', ['WIP', 'BB', 'BP']);
    }

    $start = (int) $req->input('start', 0);
    $length = (int) $req->input('length', 10);

    $dataQuery = (clone $query)->select(
      'KODEBRG', 'NAMABRG', 'KODEGRP', 'SAT1',
      DB::raw('ROW_NUMBER() OVER (ORDER BY KODEBRG) as RowNum'),
      DB::raw('COUNT(*) OVER () as TotalCount')
    );

    $paged = DB::connection('SML')->query()->fromSub($dataQuery, 'sub');
    if ($length >= 0) {
      $paged->whereBetween('RowNum', [$start + 1, $start + $length]);
    }

    $data = $paged->get();
    $total = $data->isNotEmpty() ? (int) $data->first()->TotalCount : (clone $query)->count();

    return response()->json([
      "draw" => intval($req->input('draw')),
      "recordsTotal" => $total,
      "recordsFiltered" => $total,
      "data" => $data,
    ]);
  }

  // submitAddDetailBom()/buttonHapusDetailBom() di modalProduksiBOM.blade.php -- satu baris
  // DBBOMDET per KodeBOM+KodePrs. Choice='I': @Urut/@Qnt yang dikirim cuma pengisi parameter
  // wajib, sp_BOM sendiri menghitung ulang keduanya (@Urut = MAX(Urut)+1 per
  // KodeBOM+KodePrs, @Qnt = @Numerator/@Denominator). Choice='U'/'D': @Urut WAJIB benar,
  // dipakai SP buat kunci baris (KodeBOM+Urut+KodePrs) -- lihat body SP dari senior. Field
  // yang belum ada input-nya di form Tambah/Edit Detail BOM diisi default sesuai instruksi
  // senior: @PlaceCD kosong (''), @NoSat 0 (kolomnya int, tidak boleh NULL), @Satuan kosong
  // (''), @Isi = 1 -- diabaikan SP untuk Choice='U'/'D' (update cuma set KodeBrg/Qnt/
  // Numerator/Denominator/LossRatio/PlaceCD, delete cuma pakai KodeBOM+Urut+KodePrs).
  public function spBOM(Request $req) {
    // Alur baru: KodePrs bisa dipilih di grid "Daftar Proses" sebelum pernah benar-benar
    // ditambahkan ke BOM ini (lihat listProsesFlagged() -- baris Sudah=0 tetap bisa diklik).
    // Begitu Detail BOM pertamanya disimpan (Choice='I'), baris DBBOMProses-nya dibuat dulu di
    // sini kalau belum ada -- Urut dihitung MAX(Urut)+1 per KodeBOM, pola sama dengan yang
    // dulu dihitung ulang di dalam sp_BOMProses untuk Choice='I'.
    if ($req->choice === 'I') {
      $sudahAda = DB::connection('SML')->selectOne(
        'SELECT 1 as X FROM DBBOMProses WHERE KodeBOM = :kodebom AND KodePrs = :kodeprs',
        ['kodebom' => $req->kodebom, 'kodeprs' => $req->kodeprs]
      );
      if (!$sudahAda) {
        $maxUrut = DB::connection('SML')->selectOne(
          'SELECT ISNULL(MAX(Urut), 0) as M FROM DBBOMProses WHERE KodeBOM = :kodebom',
          ['kodebom' => $req->kodebom]
        );
        DB::connection('SML')->insert(
          'INSERT INTO DBBOMProses (KodeBOM, Urut, KodePrs) VALUES (:kodebom, :urut, :kodeprs)',
          ['kodebom' => $req->kodebom, 'urut' => ($maxUrut->M ?? 0) + 1, 'kodeprs' => $req->kodeprs]
        );
      }
    }

    DB::connection('SML')->statement('exec sp_bom ?,?,?,?,?,?,?,?,?,?,?,?,?', [
      $req->choice,
      $req->kodebom,
      $req->kodeprs,
      $req->urut ?: 0,
      $req->kodebrg ?: '',
      0,
      $req->numerator ?: 0,
      $req->denominator ?: 0,
      $req->lossratio ?: 0,
      '',
      0,
      '',
      1,
    ]);

    // Choice='D': sp_bom cuma hapus baris DBBOMDET-nya, tidak pernah menyentuh
    // DBBOMProses -- jadi kalau itu detail terakhir untuk KodeBOM+KodePrs ini, baris
    // DBBOMProses-nya tetap ada dan status "Sudah" di listProsesFlagged() tidak pernah
    // balik ke "Belum". Dikunci KodeBOM+KodePrs persis (bukan sweep), sama pola dengan
    // cleanupEmptyBom() di atas.
    if ($req->choice === 'D') {
      DB::connection('SML')->delete(
        'DELETE FROM DBBOMProses
         WHERE KodeBOM = :kodebom AND KodePrs = :kodeprs
           AND NOT EXISTS (SELECT 1 FROM DBBOMDET WHERE KodeBOM = :kodebom2 AND KodePrs = :kodeprs2)',
        ['kodebom' => $req->kodebom, 'kodeprs' => $req->kodeprs, 'kodebom2' => $req->kodebom, 'kodeprs2' => $req->kodeprs]
      );

      // Kalau Kode Proses barusan itu yang terakhir (KodeBOM ini sekarang tidak punya
      // DBBOMProses sama sekali), KodeBOM-nya sendiri sudah tidak berguna -- hapus juga.
      // Dikunci KodeBOM persis (satu baris, bukan sweep), pola sama dengan cleanupEmptyBom().
      DB::connection('SML')->delete(
        'DELETE FROM DBBOM WHERE KodeBOM = :kodebom AND NOT EXISTS (SELECT 1 FROM DBBOMProses WHERE KodeBOM = :kodebom2)',
        ['kodebom' => $req->kodebom, 'kodebom2' => $req->kodebom]
      );
    }

    return response()->json(['success' => true]);
  }

  // Panel "Detail BOM" -- komponen/bahan milik satu BOM, UNTUK satu proses yang dipilih
  // di panel Daftar Proses (bukan seluruh BOM sekaligus).
  public function listDetail(Request $req) {
    return DB::connection('SML')->select(
      'SELECT A.*, B.NAMABRG, B.SAT1
       FROM DBBOMDET A
       LEFT OUTER JOIN DBBARANG B ON B.KODEBRG = A.KodeBrg
       WHERE A.KodeBOM = :kodebom AND A.KodePrs = :kodeprs
       ORDER BY A.Urut',
      ['kodebom' => $req->kodebom, 'kodeprs' => $req->kodeprs]
    );
  }

  // Grid "Detail BOM" di modal Edit BOM (modalProduksiBOM.blade.php, buttonEditBom()) --
  // beda dari listDetail() di atas: seluruh detail satu KodeBOM lintas KodePrs sekaligus,
  // bukan difilter per proses yang dipilih.
  public function listDetailByBom(Request $req) {
    return DB::connection('SML')->select(
      'SELECT A.*, B.NAMABRG, B.SAT1
       FROM DBBOMDET A
       LEFT OUTER JOIN DBBARANG B ON B.KODEBRG = A.KodeBrg
       WHERE A.KodeBOM = :kodebom
       ORDER BY A.KodePrs, A.Urut',
      ['kodebom' => $req->kodebom]
    );
  }
}

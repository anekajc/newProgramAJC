<?php

namespace App\Http\Controllers\Purchasing;
use App\Http\Controllers\Controller;

use Illuminate\Http\Request;
use App\Models\NewMenu;
use App\Models\NewAksesMenu;
use App\Models\NewPeriode;
use App\Models\NewUsers;
use Illuminate\Support\Facades\DB;
use App\Traits\PenjagaTransaksi;
use App\Models\VWOutRBeli;
use App\Models\DBFLMENU;


use App\Models\VWRBeliOut;


class ReturPembelianGudangController extends Controller
{
  use PenjagaTransaksi;


  // Rentang tanggal default = satu bulan penuh periode kerja user (sama seperti Purchase
  // Order/Uang Muka Beli). Dipakai untuk kedua tab, lihat catatan di loadAll().
  private function periodeRange ($periode) {
    $stamp = mktime(0, 0, 0, (int) $periode->bulan, 1, (int) $periode->tahun);
    return [ date('Y-m-01', $stamp), date('Y-m-t', $stamp) ];
  }

  public function index (Request $req) {

    $kodemenu = '030502';
    // path() - sebelumnya $req->path (tanpa kurung) selalu null, sehingga getAkses tidak
    // pernah cocok dan semua user dilempar ke /home.
    $akses = app('App\Http\Controllers\GlobalController')->getAkses($kodemenu, $req->path());
    // $akses = DBFLMENU::where('USERID', \Auth::user()->username)-> where('L1', $kodemenu)->first();
    if(!$akses || !$akses->HASACCESS) {
       return redirect('/home');
    }

    $periode = app('App\Http\Controllers\GlobalController')->getPeriode();
    $menul0 = app('App\Http\Controllers\NewMenuController')->getMenuL0(3);

    list($rpgTglAwal, $rpgTglAkhir) = $this->periodeRange($periode);

    // Baris kedua tabel digambar JS lewat loadAll() (lihat returpembeliangudang.blade.php),
    // jadi index() tidak lagi perlu menjalankan query outstanding/retur beli di sini.
    return view('purchasing.returpembeliangudang' , [
      "periode" => $periode,
      "menul0" => $menul0,
      "rpgTglAwal" => $rpgTglAwal,
      "rpgTglAkhir" => $rpgTglAkhir,
      "akses" => $akses
    ]);
  }


  public function getNoBukti (Request $req) {

    $periode = app('App\Http\Controllers\GlobalController')->getPeriode();
    // $inisial = DB::connection("SML")->select('select PBL from DBNOMOR');
    $inisial = DB::connection("SML")->select('select rpb from DBNOMOR');
    $username = \Auth::user()->username;
    // return [$periode->bulan,$inisial[0]->PBL,$username];
    $values = [
        $inisial[0]->rpb,
        $periode->bulan,
        $periode->tahun,
        $username
    ];
    $noBukti = DB::connection('SML')->select('exec SP_IsiNobukti ?,?,?,?',$values);
    return $noBukti;
  }

  public function getDetailOutstanding (Request $req) {

    // $detailOutstanding = VWOutRBeli::all()->where('NOBUKTI', $req->input('NOBUKTI'))->sortBy('URUT');
$periode = app('App\Http\Controllers\GlobalController')->getPeriode();
    $detailOutstanding = DB::connection("SML")->select("
    select A.NOBUKTI,C.TANGGAL,A.KODESUPP,D.NAMACUSTSUPP, :bulan Bulan,:tahun tahun ,  A.Kodegdg
  ,A.SATUAN,case when A.NOSAT=1 then Isnull(A.Qnt1,0)-ISnull(B.Qnt1,0)
                 when A.NOSAT=2 then Isnull(A.Qnt2,0)-ISnull(B.Qnt2,0)
                 when A.NOSAT=3 then Isnull(A.Qnt2,0)-ISnull(B.Qnt2,0)
        End QntOUt,D.PPN FlagTipe,B.Qnt1,B.Qnt2,A.NOBUKTI,A.URUT ,A.Kodebrg,E.namaBrg
        ,A.noPBL,A.UrutPBL ,Case when F.ppn=0 then 'None'
        when F.ppn=1 then 'Exclude'
        when F.ppn=2 then 'Include'
        End xtipe,A.NOSAT,A.Kodegdg,A.Urut
        ,F.ppn PpnLPB
  from DBPRRBELIDET A
  left outer join (select NOPRB,UrutPRB,SUM(Qnt1) Qnt1,SUM(Qnt2) Qnt2
           from DBRBELIDET Group By NOPRB,UrutPRB
           ) b on A.NOBUKTI=B.NOPRB and A.URUT=B.UrutPRB
  Left Outer join DBPRRBELI C on a.NOBUKTI=C.NOBUKTI
  left outer join DBCUSTSUPP D on A.KODESUPP=D.KODECUSTSUPP
  Left Outer join Dbbarang E on A.kodebrg=E.Kodebrg
  Left Outer Join DbBelidet F on A.nopbl=F.nobukti and A.urutPBL=F.urut
  where 	(Isnull(A.Qnt,0) * A.isi)-ISnull(B.Qnt1,0) >0
  and
         Cast(Case when Case when C.IsOtorisasi1=1 then 1 else 0 end+
                         Case when C.IsOtorisasi2=1 then 1 else 0 end+
                         Case when C.IsOtorisasi3=1 then 1 else 0 end+
                         Case when C.IsOtorisasi4=1 then 1 else 0 end+
                         Case when C.IsOtorisasi5=1 then 1 else 0 end=C.MaxOL then 0
                    else 1
               end As Bit) =0

AND a.KODESUPP=:nobukti
AND (:kodegdg1 = '' or isnull(A.Kodegdg,'') = :kodegdg2)
order by A.NOBUKTI, A.URUT

    " , [ "tahun" =>$periode->tahun , "bulan" => $periode->bulan, "nobukti" => $req->input('NOBUKTI'),
          // Tab Outstanding dikelompokkan per Supplier + Gudang - tombol Detail/+ mengirim
          // KODEGDG supaya modal hanya berisi barang supplier & gudang baris itu.
          "kodegdg1" => (string) $req->input('KODEGDG', ''), "kodegdg2" => (string) $req->input('KODEGDG', '')]);



    $tempOutstanding = [];
    foreach ($detailOutstanding as $do) {
      // code...
      array_push($tempOutstanding,$do);
    }
    return $tempOutstanding;

  }

  public function getDetailPenerimaan (Request $req) {

    // Tetap memakai VWRBeliOut (di DBSMLBARU view ini berisi dan memuat kolom NOURUT/
    // Kodegdg/UrutOutBRg/NOSAT/ISI/QntOS yang dibutuhkan form Koreksi). Hanya filternya
    // dipindah ke SQL - sebelumnya seluruh isi view ditarik lalu disaring di PHP.
    $detailPenerimaan = VWRBeliOut::where('NOBUKTI', $req->input('NOBUKTI'))->orderBy('URUT')->get();

    // No PRB & No LPB per baris (VWRBeliOut tidak memuatnya) - untuk kolom modal Detail.
    $sumber = [];
    foreach (DB::connection('SML')->select('select URUT, NOPRB, NOPBL from DBRBELIDET where NOBUKTI = cast(? as varchar(50))', [(string) $req->input('NOBUKTI')]) as $s) {
      $sumber[(int) $s->URUT] = $s;
    }

    $tempPenerimaan = [];
    foreach ($detailPenerimaan as $p) {
      $s = $sumber[(int) $p->URUT] ?? null;
      $p->setAttribute('NOPRB', $s ? $s->NOPRB : null);
      $p->setAttribute('NOPBL', $s ? $s->NOPBL : null);
      array_push($tempPenerimaan, $p);
    }
    return $tempPenerimaan;
  }

  public function getKoreksiAddList (Request $req) {
    $tempPenerimaan = VWRBeliOut::where('NOBUKTI' , $req->input('norpb'))->pluck('KODEBRG')->toArray();

    $tempAddList = VWOutRBeli::select()->where('NOBUKTI', $req->input('noout'))->whereNotIn('KODEBRG', $tempPenerimaan)->get();

    return $tempAddList;
  }

  public function spAdd (Request $req) {
    $periode = app('App\Http\Controllers\GlobalController')->getPeriode();
    $date = $req->input('inputDate');
    $username = \Auth::user()->username;
    $data = $req->input('tempData');
    $nourut = $req->input('nourut');
    $noout = $req->input('noout');
    $norpb = $req->input('norpb');

    if (!$data || !count($data)) {
      return 3;
    }

    $check = DB::connection('SML')->select('select * from dbRBeli where NOBUKTI = :nobukti',["nobukti" => $norpb]);
    if ($check) {
      return 2;
    }

    // Satu retur boleh berisi item dari beberapa No PRB, asalkan supplier, gudang, dan
    // tipe PPN LPB-nya sama. Dicek dari database (bukan dari data browser).
    $kunci = null;
    foreach ($data as $d) {
      $baris = DB::connection('SML')->selectOne("
        select A.KODESUPP, isnull(A.Kodegdg,'') Kodegdg, isnull(F.PPN,-1) PpnLPB
        from DBPRRBELIDET A
        left outer join DBBELIDET F on A.NOPBL = F.NOBUKTI and A.URUTPBL = F.URUT
        where A.NOBUKTI = cast(? as varchar(50)) and A.URUT = ?", [(string) $d['NOBUKTI'], (int) $d['Urut']]);
      if (!$baris) {
        return $this->tolak('Item ' . $d['Kodebrg'] . ' (' . $d['NOBUKTI'] . ') tidak ditemukan, mungkin sudah dihapus. Tutup form lalu buka lagi.');
      }
      if ($kunci === null) {
        $kunci = $baris;
        continue;
      }
      if (trim((string) $baris->KODESUPP) !== trim((string) $kunci->KODESUPP) || trim((string) $baris->Kodegdg) !== trim((string) $kunci->Kodegdg)) {
        return $this->tolak('Item yang dicentang harus dari supplier dan gudang yang sama.');
      }
      if ((int) $baris->PpnLPB !== (int) $kunci->PpnLPB) {
        return $this->tolak('Item yang dicentang harus dari LPB dengan tipe PPN yang sama (None/Exclude/Include).');
      }
    }

    // Urutan No PRB sesuai urutan item yang dicentang; PRB pertama dipakai sp_InsertOutRbeli
    // untuk membuat header retur.
    $daftarPRB = [];
    foreach ($data as $d) {
      if (!in_array($d['NOBUKTI'], $daftarPRB, true)) {
        $daftarPRB[] = $d['NOBUKTI'];
      }
    }
    $noout = $daftarPRB[0];

    $result = 1;

    try {
      DB::connection('SML')->transaction(function () use ($data, $date, $username, $noout, $periode, $norpb, $nourut, $daftarPRB) {
        DB::connection('SML')->statement('delete	TempOutstanding where IDUser = :idUser',['idUser' => $username ]);

        foreach ($data as $d) {

          $check2 = DB::connection('SML')->select('exec Sp_CekStockAkhir ?,?,?,?',[$d['NOSAT'], $date, $d['Kodegdg'],  $d['Kodebrg']]);

          // Bandingkan sebagai desimal - sebelumnya (int) sehingga 1,5 vs saldo 1 lolos.
          $checkSaldo = 0;
          if ($check2) {
            if ((float)$d['inputQntTerima'] > (float)$check2[0]->SALDOQNT ) {
              $checkSaldo = 1;
            }
          } else {
            $checkSaldo = 1;
          }

          if ($checkSaldo) {
            throw new \RuntimeException('STOK_TIDAK_CUKUP');
          }

          // Qty retur tidak boleh melebihi sisa perintah retur saat disimpan (cek di browser memakai
          // sisa saat form dibuka). Rumus sama dengan sp_TempOutPRRBelitrade.
          // Pakai No PRB milik baris itu sendiri - satu retur bisa berisi beberapa PRB.
          $sisa = $this->sisaPRB($d['NOBUKTI'], $d['Urut']);
          if ((float) $d['inputQntTerima'] > $sisa + 0.0001) {
            throw new \RuntimeException('SISA_PRB|' . $d['Kodebrg'] . '|' . $sisa);
          }

          $values = [
            $username,
            $d['NOBUKTI'],
            $periode->tahun,
            $periode->bulan,
            0,
            'PRB',
            $d['KODESUPP'],
            $d['noPBL'],
            $d['UrutPBL'],
            $d['inputQntTerima'],
            $d['Urut']
          ];

          DB::connection("SML")->statement('exec sp_TempOutPRRBelitrade ?,?,?,?,?,?,?,?,?,?,?',$values);
        }

        // sp_InsertOutRbeli membuat header + detail dari SATU PRB (@NoPO). Versi yang sudah punya
        // parameter @urutprb hanya memasukkan satu baris PRB itu (urut item pertama yang
        // dicentang); versi lama memasukkan semua baris PRB tersebut. SP tidak diubah dari sini.
        $punyaUrutPRB = DB::connection('SML')->selectOne(
          "select count(*) n from sys.parameters where object_id = object_id('sp_InsertOutRbeli') and name = '@urutprb'");
        if ($punyaUrutPRB && (int) $punyaUrutPRB->n > 0) {
          $tempValues = [$norpb, $nourut,$date,$data[0]['Kodegdg'], $noout,"","",0,0, $username, (int) $data[0]['Urut']];
          DB::connection('SML')->statement('exec sp_InsertOutRbeli ?,?,?,?,?,?,?,?,?,?,?', $tempValues);
        } else {
          $tempValues = [$norpb, $nourut,$date,$data[0]['Kodegdg'], $noout,"","",0,0, $username];
          DB::connection('SML')->statement('exec sp_InsertOutRbeli ?,?,?,?,?,?,?,?,?,?', $tempValues);
        }

        // Item lain yang dicentang (PRB yang sama maupun PRB lain) yang belum dimasukkan SP
        // dimasukkan di sini dengan kolom & sumber yang sama persis dengan isi SP tersebut.
        // Nomor URUT SP selalu mulai dari 1, jadi di sini URUT dilanjutkan dari URUT terakhir.
        foreach ($daftarPRB as $noPRB) {
          $maxUrut = DB::connection('SML')->selectOne('select isnull(max(URUT),0) n from dbRBeliDet where NOBUKTI = ?', [$norpb]);
          DB::connection('SML')->insert("
            insert into dbRBeliDet (NOBUKTI, URUT, KODEBRG,NamaBrg, KodeGdg, PPN, DISC, QNT, Qnt2,
              NOSAT, SATUAN, ISI, HARGA, DISCP, DISCTOT, BYANGKUT, NOPBL, URUTPBL,
              KURS,DiscP2,DiscP3,DiscP4,DiscP5,IsJasa,NOBATCH,
              NilaiPPN,Qnt1,NOPRB,UrutPRB)
            select ?, ? + ROW_NUMBER() Over(Order by T.Urut),
              T.KodeBrg, T.NAMABRG, ?, Bl.PPN, BL.Disc,
              T.QntTerima,
              case when T.NOSAT in (2,3) then T.QntTerima Else T.QntTerima/T.ISI End,
              T.NoSat, T.Satuan, T.Isi, isnull(be.HARGA,0), isnull(be.DiscP,0),
              isnull(be.DISCTOT,0), 0.00, bl.NOBUKTI, bd.URUT,
              bl.KURS, isnull(be.DiscP2,0), isnull(be.DiscP3,0),
              isnull(be.DiscP4,0), isnull(be.DiscP5,0), T.IsJasa,
              Case when T.NOBATCH='' then '-' else T.Nobatch End,
              (select top 1 nilaippn from dbnilaippn where cast(? as datetime) between tglawal and tglakhir),
              case when T.NOSAT=1 then T.QntTerima else T.QntTerima * T.ISI End, bd.NOBUKTI, bd.URUT
            from DBPRRBELI B
            left outer join DBPRRBELIDET bd on B.NOBUKTI=bd.NOBUKTI
            left outer join TempOutstanding T on T.NoBukti=bd.NOBUKTI and T.IDUser=? and bd.URUT=T.URUT and T.KodeWarna=bd.NOPBL
            left outer join DBBELI BL on bd.NOPBL=bl.NOBUKTI
            left outer join DBBELIDET Be on bd.NOPBL=be.NOBUKTI and bd.URUTPBL=be.URUT
            where B.NOBUKTI = ? and T.QntTerima<>0
              and not exists (select 1 from dbRBeliDet X
                              where X.NOBUKTI = ? and X.NOPRB = bd.NOBUKTI and X.UrutPRB = bd.URUT)",
            [$norpb, (int) $maxUrut->n, $data[0]['Kodegdg'], $date, $username, $noPRB, $norpb]);
        }

        // sp_InsertOutRbeli tetap membuat header walaupun tidak ada barang yang masuk ke
        // dbRBeliDet - hasilnya dokumen retur kosong (tombol Detail tidak menampilkan apa pun).
        $jmlDetail = DB::connection('SML')->select('select count(*) n from dbRBeliDet where NOBUKTI = ?', [$norpb]);
        if (!$jmlDetail || (int) $jmlDetail[0]->n === 0) {
          throw new \RuntimeException('DETAIL_KOSONG');
        }

        // sp_InsertOutRbeli mengisi header dbRBeli dari "top 1" LPB milik PRB tanpa melihat
        // supplier - kalau satu PRB berisi item dari beberapa supplier/LPB, header retur bisa
        // jatuh ke supplier lain (lalu terbawa ke Invoice Retur Beli). Header disamakan dengan
        // supplier & LPB item yang dicentang.
        $kodesupp = $data[0]['KODESUPP'];
        $nopbl = $data[0]['noPBL'];
        $lpb = DB::connection('SML')->select('select top 1 NOBUKTI from DBBELI where NOBUKTI = ? and KODESUPP = ?', [$nopbl, $kodesupp]);
        if ($lpb) {
          DB::connection('SML')->update("update R set R.KODESUPP = B.KODESUPP, R.TglJatuhTempo = R.TANGGAL + B.HARI,
                R.KODEVLS = B.KODEVLS, R.KURS = B.KURS, R.PPN = B.PPN, R.TIPEBAYAR = B.TIPEBAYAR, R.HARI = B.HARI,
                R.TipeDisc = B.TipeDisc, R.DISC = B.Disc, R.DISCRP = B.DISCRP, R.Flagtipe = B.Flagtipe
              from dbRBeli R, DBBELI B
              where R.NOBUKTI = ? and B.NOBUKTI = ?", [$norpb, $nopbl]);
        } else {
          DB::connection('SML')->update('update dbRBeli set KODESUPP = ? where NOBUKTI = ?', [$kodesupp, $norpb]);
        }
      });
    } catch (\RuntimeException $e) {
      if ($e->getMessage() === 'STOK_TIDAK_CUKUP') {
        return 3;
      }
      if ($e->getMessage() === 'DETAIL_KOSONG') {
        return $this->tolak('Tidak ada barang yang tersimpan untuk retur ini, penyimpanan dibatalkan. Tutup form lalu buka lagi.');
      }
      if (strpos($e->getMessage(), 'SISA_PRB|') === 0) {
        [, $kodebrg, $sisa] = explode('|', $e->getMessage());
        return $this->tolak('Qty retur ' . $kodebrg . ' melebihi sisa perintah retur saat ini (' . (float) $sisa . '), mungkin sudah diretur user lain. Tutup form lalu buka lagi.');
      }
      throw $e;
    }

    return $result;
  }

  public function loadAll (Request $req) {

    $periode = app('App\Http\Controllers\GlobalController')->getPeriode();

    // Kedua tab difilter rentang tanggal - default satu bulan penuh periode kerja, sama
    // seperti Purchase Order/Uang Muka Beli. Tab "Outstanding Retur Beli" (urut 1) pakai
    // tglawal1/tglakhir1 (C.TANGGAL = tanggal dokumen PRRBELI), tab "Retur Beli" (urut 2)
    // pakai tglawal/tglakhir seperti sebelumnya.
    list($tglawal1, $tglakhir1) = $this->periodeRange($periode);
    if (preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $req->input('tglawal1')))  { $tglawal1  = $req->input('tglawal1'); }
    if (preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $req->input('tglakhir1'))) { $tglakhir1 = $req->input('tglakhir1'); }
    if ($tglawal1 > $tglakhir1) { $tglakhir1 = $tglawal1; }

    list($tglawal, $tglakhir) = $this->periodeRange($periode);
    if (preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $req->input('tglawal')))  { $tglawal  = $req->input('tglawal'); }
    if (preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $req->input('tglakhir'))) { $tglakhir = $req->input('tglakhir'); }
    if ($tglawal > $tglakhir) { $tglakhir = $tglawal; }

    // Syarat outstanding disamakan dengan getDetailOutstanding() - (Qnt x Isi) - sudah
    // diretur. Sebelumnya loadAll memakai Qnt1 sedangkan tampilan awal memakai Qnt x Isi.
    $tempoutstanding = DB::connection("SML")->select("
    declare @tglawal1 date, @tglakhir1 date
    select @tglawal1=:tglawal1, @tglakhir1=:tglakhir1

    select A.NOBUKTI,C.TANGGAL,A.KODESUPP,D.NAMACUSTSUPP, :bulan Bulan,:tahun tahun
  ,A.SATUAN,case when A.NOSAT=1 then Isnull(A.Qnt1,0)-ISnull(B.Qnt1,0)
                 when A.NOSAT=2 then Isnull(A.Qnt2,0)-ISnull(B.Qnt2,0)
                 when A.NOSAT=3 then Isnull(A.Qnt2,0)-ISnull(B.Qnt2,0)
        End QntOUt,D.PPN FlagTipe,B.Qnt1,B.Qnt2,A.NOBUKTI,A.URUT ,A.Kodebrg,E.namaBrg
        ,A.noPBL,A.UrutPBL ,Case when F.ppn=0 then 'None'
        when F.ppn=1 then 'Exclude'
        when F.ppn=2 then 'Include'
        End xtipe
        ,isnull(A.Kodegdg,'') KODEGDG
  from DBPRRBELIDET A
  left outer join (select NOPRB,UrutPRB,SUM(Qnt1) Qnt1,SUM(Qnt2) Qnt2
  				 from DBRBELIDET Group By NOPRB,UrutPRB
  				 ) b on A.NOBUKTI=B.NOPRB and A.URUT=B.UrutPRB
  Left Outer join DBPRRBELI C on a.NOBUKTI=C.NOBUKTI
  left outer join DBCUSTSUPP D on A.KODESUPP=D.KODECUSTSUPP
  Left Outer join Dbbarang E on A.kodebrg=E.Kodebrg
  Left Outer Join DbBelidet F on A.nopbl=F.nobukti and A.urutPBL=F.urut
  where 	(Isnull(A.Qnt,0) * A.isi)-ISnull(B.Qnt1,0) >0
  and C.TANGGAL between @tglawal1 and @tglakhir1
  and
         Cast(Case when Case when C.IsOtorisasi1=1 then 1 else 0 end+
                         Case when C.IsOtorisasi2=1 then 1 else 0 end+
                         Case when C.IsOtorisasi3=1 then 1 else 0 end+
                         Case when C.IsOtorisasi4=1 then 1 else 0 end+
                         Case when C.IsOtorisasi5=1 then 1 else 0 end=C.MaxOL then 0
                    else 1
               end As Bit) =0



    " , [ "tahun" =>$periode->tahun , "bulan" => $periode->bulan, "tglawal1" => $tglawal1, "tglakhir1" => $tglakhir1]);


    // Satu baris tab Outstanding = satu kombinasi Supplier + Gudang (satu retur hanya boleh
    // dari supplier & gudang yang sama, lihat spAdd).
    $collection1 = collect($tempoutstanding)->groupBy(function ($r) {
      return $r->KODESUPP . '|' . $r->KODEGDG;
    });
    $outstandingArray = [];
    foreach ($collection1 as $p) {
      // code...
      array_push($outstandingArray, $p);
    }


        $tempPenerimaan = DB::connection("SML")->select("


    declare @tglawal date, @tglakhir date

    select @tglawal=:tglawal, @tglakhir=:tglakhir

    Select 	A.NoBukti, A.NOURUT, A.Tanggal, A.TGLJATUHTEMPO, A.KODESUPP,
            C.NamaCustSupp, C.Alamat1, C.Alamat2, C.Kota,
            C.Alamat1+Char(13)+C.Alamat2+Char(13)+C.kota Alamat,
            A.NOBELI, A.KodeGdg, A.KODEEXP, A.HANDLING, A.KETERANGAN, A.FAKTURSUPP,
            A.KODEVLS, A.KURS, A.PPN, A.TIPEBAYAR, A.HARI, A.TipeDisc, A.DISC, A.DISCRP,
            A.NILAIPOT, A.NILAIDPP, A.NILAIPPN, A.NILAINET, A.ISCETAK, A.NilaiCetak,
            A.IsOtorisasi1, A.OtoUser1, A.TglOto1, A.IsOtorisasi2, A.OtoUser2, A.TglOto2,
    	A.IsOtorisasi3, A.OtoUser3, A.TglOto3, A.IsOtorisasi4, A.OtoUser4, A.TglOto4,
    	A.IsOtorisasi5, A.OtoUser5, A.TglOto5, A.MAXOL,
            Cast(Case when Case when A.IsOtorisasi1=1 then 1 else 0 end+
                           Case when A.IsOtorisasi2=1 then 1 else 0 end+
                           Case when A.IsOtorisasi3=1 then 1 else 0 end+
                           Case when A.IsOtorisasi4=1 then 1 else 0 end+
                           Case when A.IsOtorisasi5=1 then 1 else 0 end=A.MaxOL then 0
                      else 1
                 end As Bit) NeedOtorisasi
            ,Isnull(A.isbatal,0) IsBatal,A.Userbatal,A.Tglbatal
    From dbRBeli A
    Left Outer Join dbCustSupp C on C.KodeCustSupp=A.KodeSupp
    Left Outer Join dbGudang F on F.KodeGdg=A.KodeGdg
    where A.Tanggal between @tglawal and @tglakhir
    order by A.NoBukti



        " , [ "tglawal" => $tglawal , "tglakhir" => $tglakhir]);


        $penerimaanArray = [];
        foreach ($tempPenerimaan as $p) {
          array_push($penerimaanArray, $p);
        }

    // Konfigurasi kolom urut 1 (Outstanding Retur Beli) & urut 2 (Retur Beli) sekaligus -
    // sama pola dengan NewPOController@loadAll, lihat cabang 'returpembeliangudang' di
    // HeaderTableController@getHeaderTable.
    $reqHeader = new Request(['href' => 'returpembeliangudang']);
    $header = app('App\Http\Controllers\HeaderTableController')->getHeaderTable($reqHeader);

    return [
      "outstandingArray"   => $outstandingArray,
      "penerimaanArray"    => $penerimaanArray,
      "aliasordered"       => $header['aliasordered'],
      "headertableheader"  => $header['headertableheader'],
      "isnumeric"          => $header['isnumeric'],
      "headertablevalue"   => $header['headertablevalue'],
      "isshown"            => $header['isshown'],
      "desimal"            => $header['desimal'],
      "aliasordered2"      => $header['aliasordered2'],
      "headertableheader2" => $header['headertableheader2'],
      "isnumeric2"         => $header['isnumeric2'],
      "headertablevalue2"  => $header['headertablevalue2'],
      "isshown2"           => $header['isshown2'],
      "desimal2"           => $header['desimal2'],
    ];
  }



    public function spKoreksi (Request $req) {
    $retur = $this->headerDokumen('DBRBELI', $req->input('norpb'));
    if (!$retur) {
      return $this->tolak('Retur ' . $req->input('norpb') . ' tidak ditemukan, mungkin sudah dihapus.');
    }
    if ((int) $retur->isotorisasi1 === 1) {
      return $this->tolak('Retur ' . $req->input('norpb') . ' sudah diotorisasi di menu Invoice Retur Beli, tidak bisa diubah.');
    }
    $values = [
      $req->input('choice'),
      $req->input('norpb'),
      $req->input('nourut'),
      $req->input('inputDate'),
      $req->input('kodesupp'),
      $req->input('kodegdg'),
      $req->input('noout'),
      $req->input('keterangan'),
      $req->input('faktursupp'),
      $req->input('urut'),
      $req->input('kodebrg'),
      $req->input('urutout'),
      $req->input('qntTerima'),
      $req->input('nosat'),
      $req->input('satuan'),
      $req->input('isi'),
      $req->input('qntTerima1'),
      $req->input('qntTerima2'),
      $req->input('flagtipe'),
      $req->input('nobatch'),
      $req->input('nolpb'),

    ];

    $ok = DB::connection('SML')->statement('exec sp_RBeliGudangweb ?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?' ,$values);
    return $ok ? 1 : 0;

    }


public function spCetak (Request $req)
  {
      $noBukti = $req->input('NOBUKTI');

      $cetak = DB::connection("SML")->select(
          "EXEC SP_CETAKRBELIGDG ?",
          [$noBukti]
      );

      $tempCetak1 = [];
      foreach ($cetak as $p) {
          array_push($tempCetak1, $p);
      }

      return $tempCetak1;
  }

  // Sisa qty perintah retur (PRB) per item: rumus sama dengan kolom QntOUt di
  // getDetailOutstanding (yang dibandingkan browser) - satuan PRB menentukan kolom Qnt1/Qnt2.
  private function sisaPRB($noPRB, $urut) {
    $r = DB::connection('SML')->selectOne("
      select case when A.NOSAT = 1 then isnull(A.Qnt1, 0) - isnull(B.Qnt1, 0)
                  else isnull(A.Qnt2, 0) - isnull(B.Qnt2, 0) end as Sisa
      from DBPRRBELIDET A
      left outer join (select NOPRB, UrutPRB, sum(Qnt1) Qnt1, sum(Qnt2) Qnt2 from DBRBELIDET
                       where NOPRB = cast(? as varchar(50)) group by NOPRB, UrutPRB) B
        on A.NOBUKTI = B.NOPRB and A.URUT = B.UrutPRB
      where A.NOBUKTI = cast(? as varchar(50)) and A.URUT = ?",
      [(string) $noPRB, (string) $noPRB, (int) $urut]);
    return $r ? (float) $r->Sisa : 0.0;
  }
}

<?php

namespace App\Http\Controllers\Master;
use App\Http\Controllers\Controller;

use Illuminate\Http\Request;
use App\Models\NewMenu;
use App\Models\NewAksesMenu;
use App\Models\NewPeriode;
use App\Models\NewUsers;
use Illuminate\Support\Facades\DB;
// use App\Models\VWPerkiraan;

// use App\Http\Controllers\NewMenuController;

class MasterProsesController extends Controller
{

  public function index(Request $req) {



    // $users = DB::connection("SML")->select('select * from new_users');
    $periode = NewPeriode::where('user_id' , \Auth::User()->username)->first();
    $listData = DB::connection('SML')->select(
      'SELECT A.KodePrs, A.Keterangan, A.KodeGdg, G.NAMA AS NamaGdg
       FROM DBPRoses A
       LEFT OUTER JOIN DBGUDANG G ON G.KODEGDG = A.KodeGdg'
    );


    $menul0 = app('App\Http\Controllers\NewMenuController')->getMenuL0(2);

    return view('master.masterproses' , [
      "menul0" => $menul0,
      "periode" => $periode,
      // "users"=> $users,
      "listData" => $listData
    ]);

  }

  public function loadAll () {
    $listData = DB::connection('SML')->select(
      'SELECT A.KodePrs, A.Keterangan, A.KodeGdg, G.NAMA AS NamaGdg
       FROM DBPRoses A
       LEFT OUTER JOIN DBGUDANG G ON G.KODEGDG = A.KodeGdg'
    );
    return $listData;
  }

  // Dropdown Gudang di form Add/Edit -- dipakai juga oleh Hasil Produksi untuk mengisi Gudang
  // item secara otomatis dari Proses yang dipilih (DBPRoses.KodeGdg).
  public function listGudang () {
    return DB::connection('SML')->select('SELECT KODEGDG, NAMA FROM DBGUDANG ORDER BY KODEGDG');
  }

  public function spAdd (Request $req) {
    $check = DB::connection('SML')->select('SELECT * FROM DBPRoses where KodePrs = :kode' , ['kode' => $req->kode]);

    if ($check) {
      return 'Kode Proses sudah ada di database';
    }
    $listData = DB::connection('SML')->update(
      'insert into DBPRoses (KodePrs, Keterangan, KodeGdg) values (:kode, :nama, :kodegdg)' ,
      ['kode' => $req->kode , 'nama' => $req->nama , 'kodegdg' => $req->kodegdg]
    );
    return 1;

  }

  public function spDelete (Request $req) {
    // Dulu mengecek DBPPL.KDDep (kode departemen, salinan dari master departemen). Devisi
    // dipakai di transaksi accounting dan master aktiva.
    // $check = DB::connection('SML')->select('SELECT top 1 1 as ada FROM dbTransaksi where KodePrs = :kode' , ['kode' => $req->kode]);

    // if ($check) {
    //   return 'Devisi digunakan di Transaksi Accounting';
    // }

    // $check = DB::connection('SML')->select('SELECT top 1 1 as ada FROM DBAKTIVA where KodePrs = :kode' , ['kode' => $req->kode]);

    // if ($check) {
    //   return 'Devisi digunakan di Master Aktiva';
    // }

    //$check = DB::connection('SML')->select('SELECT * FROM DBDEPARTEMEN where KodeDepartemen = :kode' , ['kode' => $req->kode]);
    //if ($check) {
      //return 'ga bisa hapus';
    //}
    $delete = DB::connection('SML')->update('delete from DBPRoses where KodePrs = :kode' , ['kode' => $req->kode ]);
    return $delete;
  }

  public function spEdit (Request $req) {
    $edit = DB::connection('SML')->update(
      'update DBPRoses set Keterangan = :nama, KodeGdg = :kodegdg where KodePrs = :kode' ,
      ['kode' => $req->kode , 'nama' => $req->nama , 'kodegdg' => $req->kodegdg]
    );

    return $edit;
  }

  public function spDetail (Request $req) {
    $detail = DB::connection('SML')->select('SELECT KodePrs, Keterangan, KodeGdg FROM DBPRoses where KodePrs = :kode' , ['kode' => $req->kode]);
    return $detail;
  }



}

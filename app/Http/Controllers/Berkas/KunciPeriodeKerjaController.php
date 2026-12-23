<?php

namespace App\Http\Controllers\Berkas;
use App\Http\Controllers\Controller;

use Illuminate\Http\Request;
use App\Models\NewMenu;
use App\Models\NewAksesMenu;
use App\Models\NewPeriode;
use App\Models\NewUsers;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

// use App\Http\Controllers\NewMenuController;

class KunciPeriodeKerjaController extends Controller
{

  // Berkas > Kunci Periode (DBMENUWEB 0002, href 'kunciperiodekerja'). Sejak 2026-12-23 centangan
  // bulan tidak langsung tersimpan: user centang dulu lalu klik Simpan (kunciPeriodeSimpan).
  public function index(Request $req) {
    $akses = app('App\Http\Controllers\GlobalController')->getAkses1('0002' , $req->path());
    if (!$akses || !$akses->HASACCESS) {
      return redirect('/home');
    }

    // Daftar user & menu samping tidak dipakai halaman ini (layout newmasterTest mengambil menu
    // lewat AJAX /getmenu) - query-nya dimatikan supaya halaman lebih ringan.
    // $users = DB::connection("SML")->select('select * from DBFLPASS');
    // $menul0 = app('App\Http\Controllers\NewMenuController')->getMenuL0(1);

    $periode = NewPeriode::where('user_id' , \Auth::User()->username)->first();

    return view('berkas.kunciperiode' , [
      "menul0" => [],
      "periode" => $periode,
    ]);

  }

  public function loadAll () {
    $users = DB::connection("SML")->select('select * from DBFLPASS');
    return $users;

  }

public function kunciPeriodeLoad(Request $req)
{
    $tahun = $req->tahun;

    if (!preg_match('/^\d{4}$/', (string) $tahun)) {
      return response()->json([]);
    }

    $bulanLocked = DB::connection('SML')
        ->table('DBLOCKPERIODE')
        ->where('TAHUN', $tahun)
        ->pluck('BULAN');

    return response()->json($bulanLocked);
}

// Simpan centangan satu tahun sekaligus: bulan yang dicentang = dikunci (ada di DBLOCKPERIODE),
// yang tidak dicentang = dibuka (dihapus). Hapus + isi ulang dalam satu transaksi supaya
// DBLOCKPERIODE tahun itu tidak pernah setengah tersimpan.
public function kunciPeriodeSimpan(Request $req)
{
    $akses = DB::connection('SML')->select(
      "select f.HASACCESS from DBFLMENUWEB f join DBMENUWEB m on m.KODEMENU = f.L1
       where f.USERID = ? and m.href = 'kunciperiodekerja'",
      [\Auth::user()->username]
    );
    if (!$akses || !(int) $akses[0]->HASACCESS) {
      return response()->json(['status' => 0, 'pesan' => 'Anda tidak punya akses ke menu Kunci Periode']);
    }

    $tahun = trim((string) $req->tahun);
    if (!preg_match('/^\d{4}$/', $tahun) || (int) $tahun < 1900 || (int) $tahun > 2999) {
      return response()->json(['status' => 0, 'pesan' => 'Tahun harus 4 angka']);
    }

    $bulan = [];
    foreach ((array) $req->input('bulan', []) as $b) {
      if (!ctype_digit((string) $b) || (int) $b < 1 || (int) $b > 12) {
        return response()->json(['status' => 0, 'pesan' => 'Bulan tidak dikenal: ' . $b]);
      }
      $bulan[(int) $b] = (int) $b;
    }
    ksort($bulan);

    try {
      DB::connection('SML')->transaction(function () use ($tahun, $bulan) {
        DB::connection('SML')->delete('delete from DBLOCKPERIODE where TAHUN = ?', [(int) $tahun]);
        foreach ($bulan as $b) {
          DB::connection('SML')->insert('insert into DBLOCKPERIODE (BULAN, TAHUN) values (?, ?)', [$b, (int) $tahun]);
        }
      });
    } catch (\Throwable $e) {
      \Log::error('KunciPeriode simpan ' . $tahun . ': ' . $e->getMessage());
      return response()->json(['status' => 0, 'pesan' => 'Gagal menyimpan kunci periode, silakan coba lagi']);
    }

    return response()->json(['status' => 1, 'bulan' => array_values($bulan)]);
}

// Lama: simpan per centang (dipakai sebelum 2026-12-23). Tidak dipanggil halaman lagi.
public function kunciPeriodeToggle(Request $req)
{
    $bulan   = $req->bulan;
    $tahun   = $req->tahun;
    $checked = $req->checked; // '1' = lock (insert), '0' = unlock (delete)

    if (!preg_match('/^\d{4}$/', (string) $tahun)) {
      return response()->json('Tahun harus 4 angka');
    }
    if (!ctype_digit((string) $bulan) || (int) $bulan < 1 || (int) $bulan > 12) {
      return response()->json('Bulan tidak dikenal');
    }
    if ((string) $checked !== '0' && (string) $checked !== '1') {
      return response()->json('Status kunci tidak dikenal');
    }

    if ($checked == 1) {
        $exists = DB::connection('SML')
            ->table('DBLOCKPERIODE')
            ->where('BULAN', $bulan)
            ->where('TAHUN', $tahun)
            ->exists();

        if (!$exists) {
            DB::connection('SML')->table('DBLOCKPERIODE')->insert([
                'BULAN' => $bulan,
                'TAHUN' => $tahun,
            ]);
        }
    } else {
        DB::connection('SML')
            ->table('DBLOCKPERIODE')
            ->where('BULAN', $bulan)
            ->where('TAHUN', $tahun)
            ->delete();
    }

    return response()->json(1);
}

}

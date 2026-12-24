<?php

namespace App\Http\Controllers\Utilitas;

use App\Http\Controllers\Controller;
use App\Services\HitungUlangHppService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * Hitung Ulang HPP (port dari Delphi FrRata2 / menu 8013).
 *
 * Controller tipis: cek akses, validasi input, run-lock lintas request, lalu panggil
 * HitungUlangHppService. Browser yang menggerakkan langkah demi langkah (mulai -> daftar/jalankan
 * berulang -> selesai), server tidak menyimpan state selain run-lock.
 */
class HitungUlangHppController extends Controller
{
  private const LOCK_KEY   = 'hitungulanghpp:run';
  private const MUTEX_KEY  = 'hitungulanghpp:mutex';
  private const SNAP_KEY   = 'hitungulanghpp:trgsnap';   // catatan trigger aktif saat Proses mulai (jaring pengaman)
  private const LOCK_TTL   = 3 * 3600;   // detik
  private const BATCH_SECS = 25;         // batas waktu satu request jalankan (detik)

  // ---------------------------------------------------------------- halaman

  public function index(Request $req) {
    $akses = app('App\Http\Controllers\GlobalController')->getAkses1('', $req->path());
    if (!$akses || !$akses->HASACCESS) {
        return redirect('/home');
    }

    $periode = app('App\Http\Controllers\GlobalController')->getPeriode();

    return view('utilitas.hitungulanghpp', [
      "periode" => $periode,
      "akses" => $akses,
    ]);
  }

  // ---------------------------------------------------------------- endpoint

  public function mulai(Request $req) {
    if ($err = $this->cekAkses()) return $err;
    set_time_limit(0);
    ignore_user_abort(true);

    [$in, $err] = $this->ambilInput($req);
    if ($err) return ['success' => false, 'message' => $err];

    $lock = $this->ambilLock($in['username']);
    if (!$lock['ok']) return ['success' => false, 'message' => $lock['message']];
    $token = $lock['token'];

    try {
      $svc = $this->svc($in);

      // Sisa proses sebelumnya yang tidak sampai selesai (tab ditutup, crash, TTL): nyalakan trigger yang tertinggal.
      if ($this->pulihkanSisa($svc)['gagal']) {
        $this->lepasLock($token);
        return ['success' => false, 'message' => 'Gagal memulihkan trigger dari proses sebelumnya, silakan ulangi'];
      }

      if ($svc->periodeTerkunci()) {
        $this->lepasLock($token);
        return ['success' => false, 'message' => 'Periode Sudah terkunci, tidak dapat hitung ulang'];
      }

      $msg = $svc->cekKonsistensi();
      if ($msg !== null) {
        $this->lepasLock($token);
        return ['success' => false, 'message' => $msg, 'konsistensi' => true];
      }

      // Catat trigger yang aktif sebelum ada penulisan (early exit di atas tidak meninggalkan catatan).
      Cache::store('file')->forever(self::SNAP_KEY, [
        'token' => $token,
        'username' => $in['username'],
        'waktu' => now()->format('Y-m-d H:i:s'),
        'aktif' => $svc->snapshotTriggerAktif(),
      ]);

      $svc->logMulai();
      $svc->hapusTemp();
    } catch (\Throwable $e) {
      $this->lepasLock($token);
      return ['success' => false, 'message' => $e->getMessage()];
    }

    return ['success' => true, 'token' => $token];
  }

  public function daftar(Request $req) {
    if ($err = $this->cekAkses()) return $err;
    set_time_limit(0);
    ignore_user_abort(true);

    [$in, $err] = $this->ambilInput($req);
    if ($err) return ['success' => false, 'message' => $err];
    if ($err = $this->cekToken($req)) return ['success' => false, 'message' => $err];

    try {
      $svc = $this->svc($in);

      switch ((string) $req->langkah) {
        case 'opname':     $items = $svc->daftarOpname(); break;
        case 'bahan1':     $items = $svc->daftarBahan(1); break;
        case 'bahan2':     $items = $svc->daftarBahan(2); break;
        case 'bahan100':   $items = $svc->daftarBahan(100); break;
        case 'akhirstock': $items = $svc->daftarAkhirStock(); break;
        case 'akhirwip':   $items = $svc->daftarAkhirWip(); break;
        case 'fixbrg':     $items = $svc->daftarFixBrg(); break;
        default:
          return ['success' => false, 'message' => 'Langkah tidak valid'];
      }
    } catch (\Throwable $e) {
      if (HitungUlangHppService::koneksiPutus($e)) {
        // Semua daftar hanya SELECT (boleh diulang), kecuali fixbrg yang meng-EXEC SP_TEMPFIXBRG (menulis).
        $readOnly = ((string) $req->langkah) !== 'fixbrg';
        return ['success' => false, 'putus' => true, 'bolehUlang' => $readOnly, 'message' => $e->getMessage()];
      }
      return ['success' => false, 'message' => $e->getMessage()];
    }

    return ['success' => true, 'items' => $items];
  }

  public function jalankan(Request $req) {
    if ($err = $this->cekAkses()) return $err;
    set_time_limit(0);
    ignore_user_abort(true);

    [$in, $err] = $this->ambilInput($req);
    if ($err) return ['success' => false, 'message' => $err];
    if ($err = $this->cekToken($req)) return ['success' => false, 'message' => $err];

    $langkah = (string) $req->langkah;
    $svc = $this->svc($in);
    $n = 0;                  // item selesai penuh di request ini (dipakai catch bila koneksi putus)
    $siapkanKartu = false;   // true selama siapkanKartu() berjalan (hanya SELECT, belum ada tulisan)

    try {
      // Langkah tunggal (tanpa item).
      $tunggal = [
        'inisialisasi'   => fn () => $svc->inisialisasi(),
        'kemasan'        => fn () => $svc->kemasan(),
        'rpqnt0'         => fn () => $svc->rpqnt0(),
        'stok'           => fn () => $svc->stokBulan(),   // SP seluruh bulan (Delphi baru)
        'akhirresetstock' => fn () => $svc->akhirResetStock(),
        'akhirresetwip'  => fn () => $svc->akhirResetWip(),
      ];
      if (isset($tunggal[$langkah])) {
        $tunggal[$langkah]();
        return ['success' => true];
      }

      // Langkah berbatch: opname/bahan/fix per item (dengan batas waktu); akhirstock/akhirwip
      // diproses sekaligus satu panggilan set-based untuk seluruh item request ini.
      $batch = [
        'opname'     => fn ($it) => $svc->opnameSatu((string) ($it['NoBukti'] ?? ''), (string) ($it['KodeBrg'] ?? ''), (int) ($it['Urut'] ?? 0)),
        'bahan'      => null,   // ditangani di loop (butuh kode berikutnya untuk prefetch)
        'akhirstock' => fn ($kodes) => $svc->akhirStockBanyak($kodes),
        'akhirwip'   => fn ($kodes) => $svc->akhirWipBanyak($kodes),
        'fix'        => fn ($it) => $svc->fixKode((string) $it),
      ];
      if (!array_key_exists($langkah, $batch)) {
        return ['success' => false, 'message' => 'Langkah tidak valid'];
      }

      $items = $req->input('items');
      if (!is_array($items) || count($items) === 0) {
        return ['success' => false, 'message' => 'Daftar item kosong'];
      }
      $items = array_values($items);

      if ($langkah !== 'opname') {
        foreach ($items as $it) {
          if (is_array($it)) {
            throw new \InvalidArgumentException('Item tidak valid');
          }
        }
      }

      if (in_array($langkah, ['akhirstock', 'akhirwip'], true)) {
        $kodes = array_map('strval', $items);
        $batch[$langkah]($kodes);
        return ['success' => true, 'diproses' => count($kodes), 'terakhir' => ['kode' => (string) end($kodes)]];
      }

      $mulai = microtime(true);
      $terakhir = '';
      if ($langkah === 'bahan') {
        $siapkanKartu = true;
        $svc->siapkanKartu(array_map('strval', $items));
        $siapkanKartu = false;
      }
      foreach ($items as $idx => $it) {
        if ($langkah === 'bahan') {
          $svc->bahanSatu((string) $it, isset($items[$idx + 1]) ? (string) $items[$idx + 1] : null);
        } else {
          $batch[$langkah]($it);
        }
        $n++;
        $terakhir = is_array($it) ? (string) ($it['KodeBrg'] ?? '') : (string) $it;
        if ((microtime(true) - $mulai) >= self::BATCH_SECS) break;
        // fix: tiap kode menjalankan SP stok seluruh bulan; satu kode per request (nginx produksi batas 60 detik)
        if ($langkah === 'fix') break;
      }
    } catch (\Throwable $e) {
      // Lock sengaja tidak dilepas di sini; browser memanggil selesai.
      if (HitungUlangHppService::koneksiPutus($e)) {
        // Boleh diulang otomatis HANYA bila hasilnya dijamin identik dengan jalan tanpa putus:
        //  - akhirstock/akhirwip/akhirresetstock/akhirresetwip: timpa idempoten, seluruh panggilan diulang;
        //  - stok (SP) TIDAK aman diulang: update RPQNT0 di SP tanpa filter periode, nilainya berbalik tiap panggilan;
        //  - bahan: barang yang gagal diulang dari awal bila belum ada tulisannya yang terkirim
        //    ($svc->ulangAman); barang sebelumnya ($n) sudah selesai dan tidak dikirim ulang;
        //  - bahan, gagal di siapkanKartu() (hanya SELECT, belum ada tulisan): aman, diulang dari awal;
        //  - langkah lain (inisialisasi, kemasan, rpqnt0, stok, opname, fix, ...): tidak aman.
        $bolehUlang = false;
        $diproses = 0;
        if (in_array($langkah, ['akhirstock', 'akhirwip', 'akhirresetstock', 'akhirresetwip'], true)) {
          $bolehUlang = true;
        } elseif ($langkah === 'bahan') {
          if ($siapkanKartu) {
            $bolehUlang = true;
          } else {
            $bolehUlang = $svc->ulangAman;
            $diproses = $n;
          }
        }
        return ['success' => false, 'putus' => true, 'bolehUlang' => $bolehUlang, 'diproses' => $diproses, 'message' => $e->getMessage()];
      }
      return ['success' => false, 'message' => $e->getMessage()];
    }

    return ['success' => true, 'diproses' => $n, 'terakhir' => ['kode' => $terakhir]];
  }

  public function selesai(Request $req) {
    if ($err = $this->cekAkses()) return $err;

    $token = (string) $req->token;
    $info = ['success' => true, 'triggerDipulihkan' => [], 'triggerGagal' => false];

    try {
      // Pulihkan hanya bila token sama dengan pemilik catatan (tab basi tidak boleh menyalakan
      // trigger di tengah batch proses yang lebih baru).
      $rec = Cache::store('file')->get(self::SNAP_KEY);
      if ($token !== '' && is_array($rec) && hash_equals((string) ($rec['token'] ?? ''), $token)) {
        $svc = new HitungUlangHppService((int) $req->bulan ?: 1, (int) $req->tahun ?: 2000, 'semua', '', '', (string) Auth::user()->username);
        $r = $this->pulihkanSisa($svc);
        $info['triggerDipulihkan'] = $r['dipulihkan'];
        $info['triggerGagal'] = $r['gagal'];
      }
    } finally {
      $this->lepasLock($token);
    }

    return $info;
  }

  public function stockMinus(Request $req) {
    if ($err = $this->cekAkses()) return $err;

    $sumber = (string) $req->query('sumber', 'proses');
    if (!in_array($sumber, ['proses', 'cek'], true)) {
      return ['success' => false, 'message' => 'Sumber tidak valid'];
    }

    // Bulan/tahun tidak dipakai daftarStockMinus; isi default bila tidak dikirim.
    $bulan = (int) $req->query('bulan', 1);
    $tahun = (int) $req->query('tahun', 2000);
    $svc = new HitungUlangHppService($bulan, $tahun, 'semua', '', '', Auth::user()->username);

    try {
      return ['success' => true, 'rows' => $svc->daftarStockMinus($sumber)];
    } catch (\Throwable $e) {
      return ['success' => false, 'message' => $e->getMessage()];
    }
  }

  public function cekMinusMulai(Request $req) {
    if ($err = $this->cekAkses()) return $err;
    set_time_limit(0);
    ignore_user_abort(true);

    $bulan = (int) $req->bulan;
    $tahun = (int) $req->tahun;
    if ($bulan < 1 || $bulan > 12) return ['success' => false, 'message' => 'Bulan tidak valid'];
    if ($tahun < 2000 || $tahun > 2100) return ['success' => false, 'message' => 'Tahun tidak valid'];

    $username = Auth::user()->username;
    $lock = $this->ambilLock($username);
    if (!$lock['ok']) return ['success' => false, 'message' => $lock['message']];
    $token = $lock['token'];

    try {
      $svc = new HitungUlangHppService($bulan, $tahun, 'semua', '', '', $username);

      // Sisa proses sebelumnya yang tidak sampai selesai: nyalakan trigger yang tertinggal (tanpa catatan baru).
      if ($this->pulihkanSisa($svc)['gagal']) {
        $this->lepasLock($token);
        return ['success' => false, 'message' => 'Gagal memulihkan trigger dari proses sebelumnya, silakan ulangi'];
      }

      $r = $svc->cekMinusMulai();
    } catch (\Throwable $e) {
      $this->lepasLock($token);
      return ['success' => false, 'message' => $e->getMessage()];
    }

    return ['success' => true, 'token' => $token, 'hari' => $r['hari'], 'gudang' => $r['gudang']];
  }

  public function cekMinus(Request $req) {
    if ($err = $this->cekAkses()) return $err;
    set_time_limit(0);
    ignore_user_abort(true);

    $bulan = (int) $req->bulan;
    $tahun = (int) $req->tahun;
    if ($bulan < 1 || $bulan > 12) return ['success' => false, 'message' => 'Bulan tidak valid'];
    if ($tahun < 2000 || $tahun > 2100) return ['success' => false, 'message' => 'Tahun tidak valid'];
    if ($err = $this->cekToken($req)) return ['success' => false, 'message' => $err];

    $hari = (int) $req->hari;
    if ($hari < 1 || $hari > 31) return ['success' => false, 'message' => 'Hari tidak valid'];

    $gudang = $req->input('gudang', []);   // jQuery tidak mengirim array kosong
    if (!is_array($gudang)) return ['success' => false, 'message' => 'Daftar gudang tidak valid'];
    $gudang = array_map('strval', array_values($gudang));

    try {
      $svc = new HitungUlangHppService($bulan, $tahun, 'semua', '', '', Auth::user()->username);
      $svc->cekMinusHari($hari, $gudang);
    } catch (\Throwable $e) {
      return ['success' => false, 'message' => $e->getMessage()];
    }

    return ['success' => true];
  }

  // ---------------------------------------------------------------- helper

  /** Path POST beda dengan href halaman, jadi cek akses pakai href halamannya. */
  private function cekAkses() {
    $akses = app('App\Http\Controllers\GlobalController')->getAkses1('', 'hitungulanghpp');
    if (!$akses || !$akses->HASACCESS) {
        return ['success' => false, 'message' => 'Tidak punya akses'];
    }
    return null;
  }

  /** @return array [input|null, pesanError|null] */
  private function ambilInput(Request $req): array {
    $bulan = (int) $req->bulan;
    $tahun = (int) $req->tahun;
    if ($bulan < 1 || $bulan > 12) return [null, 'Bulan tidak valid'];
    if ($tahun < 2000 || $tahun > 2100) return [null, 'Tahun tidak valid'];

    $mode = (string) $req->input('mode', 'semua');
    if (!in_array($mode, ['semua', 'per'], true)) return [null, 'Mode tidak valid'];

    $awal = '';
    $akhir = '';
    if ($mode === 'per') {
      $awal = trim((string) $req->awal);
      $akhir = trim((string) $req->akhir);
      if ($awal === '' || $akhir === '' || mb_strlen($awal) > 25 || mb_strlen($akhir) > 25) {
        return [null, 'Kode barang awal/akhir harus diisi'];
      }
    }

    return [[
      'bulan' => $bulan,
      'tahun' => $tahun,
      'mode' => $mode,
      'awal' => $awal,
      'akhir' => $akhir,
      'username' => (string) Auth::user()->username,
    ], null];
  }

  private function svc(array $in): HitungUlangHppService {
    return new HitungUlangHppService($in['bulan'], $in['tahun'], $in['mode'], $in['awal'], $in['akhir'], $in['username']);
  }

  // ---------------------------------------------------------------- jaring pengaman trigger

  /**
   * Nyalakan lagi trigger yang tercatat aktif saat Proses mulai tetapi sekarang mati.
   * Hanya boleh dipanggil oleh pemegang run-lock (di luar mutex; tidak ada panggilan DB di dalam mutex).
   * Catatan dihapus bila berhasil, dipertahankan bila gagal.
   *
   * @return array ['dipulihkan' => string[], 'gagal' => bool]
   */
  private function pulihkanSisa(HitungUlangHppService $svc): array {
    $rec = Cache::store('file')->get(self::SNAP_KEY);
    if (!is_array($rec)) {
      return ['dipulihkan' => [], 'gagal' => false];
    }

    try {
      $done = $svc->pulihkanTrigger($rec['aktif'] ?? []);
      Cache::store('file')->forget(self::SNAP_KEY);
      if ($done) {
        Log::warning('HitungUlangHpp: trigger dipulihkan', ['trigger' => $done, 'snapshot' => $rec['waktu'] ?? null, 'user' => $rec['username'] ?? null]);
      }
      return ['dipulihkan' => $done, 'gagal' => false];
    } catch (\Throwable $e) {
      Log::error('HitungUlangHpp: gagal memulihkan trigger', ['error' => $e->getMessage()]);
      return ['dipulihkan' => [], 'gagal' => true];
    }
  }

  // ---------------------------------------------------------------- run-lock
  // CACHE_STORE=array (tidak lintas request), jadi pakai store 'file'. Semua baca-ubah-tulis
  // pada key run dilakukan di dalam mutex supaya dua request tidak saling menimpa.

  private function mutex(callable $fn) {
    return Cache::store('file')->lock(self::MUTEX_KEY, 15)->block(10, $fn);
  }

  /** @return array ['ok'=>bool, 'token'=>string] atau ['ok'=>false,'message'=>string] */
  private function ambilLock(string $username): array {
    return $this->mutex(function () use ($username) {
      $cache = Cache::store('file');
      $rec = $cache->get(self::LOCK_KEY);

      if (is_array($rec) && ($rec['username'] ?? null) !== $username) {
        return ['ok' => false, 'message' => 'Sedang diproses oleh ' . $rec['username'] . ' sejak ' . ($rec['mulai'] ?? '-')];
      }

      // Kosong, atau milik user yang sama (tab lama / basi): ambil alih.
      $token = Str::random(40);
      $cache->put(self::LOCK_KEY, [
        'token' => $token,
        'username' => $username,
        'mulai' => now()->format('H:i'),
        'sejak' => time(),
      ], self::LOCK_TTL);

      return ['ok' => true, 'token' => $token];
    });
  }

  /** @return string|null pesan error, null bila token sah (TTL sekaligus diperpanjang) */
  private function cekToken(Request $req): ?string {
    $token = (string) $req->token;

    return $this->mutex(function () use ($token) {
      $cache = Cache::store('file');
      $rec = $cache->get(self::LOCK_KEY);

      if (!is_array($rec) || $token === '' || !hash_equals((string) ($rec['token'] ?? ''), $token)) {
        return 'Sesi proses tidak valid atau sudah berakhir, silakan ulangi';
      }

      $cache->put(self::LOCK_KEY, $rec, self::LOCK_TTL);
      return null;
    });
  }

  private function lepasLock(string $token): void {
    if ($token === '') return;

    $this->mutex(function () use ($token) {
      $cache = Cache::store('file');
      $rec = $cache->get(self::LOCK_KEY);

      if (is_array($rec) && hash_equals((string) ($rec['token'] ?? ''), $token)) {
        $cache->forget(self::LOCK_KEY);
      }
    });
  }
}

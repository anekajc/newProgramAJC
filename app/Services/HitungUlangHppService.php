<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;

/**
 * Port dari Delphi TFrRata2 ("Proses Hitung Harga Pokok", menu 8013, pDariModulUbah = False)
 * D:\rawProgramAjc_delphi\Setting\Rata2\FrmRata2.pas
 *
 * Satu method publik = satu langkah kecil, supaya browser bisa menjalankan prosesnya
 * bertahap (server tidak menyimpan state antar request).
 *
 * Aturan port:
 *  - SQL dipindahkan apa adanya dari Delphi (kolom, tanda, join, NOLOCK, filter, keanehan);
 *    yang berubah hanya nilai string-concat -> binding `?`.
 *  - Setiap `alter table ... disable trigger` Delphi diganti execGuarded(): trigger
 *    dikembalikan ke keadaan SEBELUM statement (bukan dipaksa enable/disable).
 *  - Pola Delphi `try repeat ... except ExecSQL ... EXCEPT END` jadi "coba lagi satu kali,
 *    kalau masih gagal lempar exception" (tidak ditelan seperti Delphi).
 *  - Tabel scratch dbTempRata2 diganti array PHP per item (semantik sama, lihat bahanSatu()).
 */
class HitungUlangHppService
{
    /**
     * Format angka @N1 pada UPDATE DBUBAHKEMASANDET (tipe UKO) meniru FloatToStr Delphi.
     *
     * true  = desktop berlokal Indonesia (pemisah desimal koma): "1234,5678".
     *         Cabang `@N1 like '%.%'` di SQL tidak pernah aktif, lalu Replace(',','.') dan
     *         CAST numeric(18,3) MEMBULATKAN ke 3 desimal (setelah LEFT(@N1,12)).
     * false = lokal titik: "1234.5678" -> cabang LEFT(..., CHARINDEX('.')+3) MEMOTONG
     *         (truncate) ke 3 desimal.
     * Mana yang benar ditentukan oleh diff verifikasi terhadap hasil Delphi (baris UKO).
     */
    private const UKO_LOCALE_KOMA = true;

    /** Tipe kartu stok yang dianggap barang masuk (ProsesBahan baris 382-383). */
    private const TIPE_MASUK = ['AWL', 'PBL', 'ADI', 'RPJ', 'RSPB', 'TRI', 'HP', 'UKI', 'RPK', 'PBI'];

    /** Tipe yang HPP-nya ditulis balik ke detail dokumen (ProsesBahan baris 686-687). */
    private const TIPE_TULIS_HPP = ['RPB', 'PNJ', 'TRO', 'UKO', 'ADO', 'PMK', 'PBO'];

    /** Delphi mIsBarangProses selalu 3 (Barang Jadi). */
    private const IS_BARANG_PROSES = 3;

    private int $bulan;
    private int $tahun;
    private bool $range;      // R: ComboBox1.ItemIndex = 1 (Per Barang)
    private string $awal;
    private string $akhir;
    private string $username;

    /** memo isi sys.triggers per tabel (lower(table) => [['name'=>, 'disabled'=>bool], ...]) */
    private array $trgCache = [];

    /** true setelah SEMUA tabel di TRG_TABLES dimuat sekaligus (satu query) ke $trgCache */
    private bool $trgLoaded = false;

    /**
     * Semua tabel yang dipakai execGuarded()/tunda() di class ini (nama persis seperti pemakaian;
     * key $trgCache = huruf kecil). Dimuat sekaligus oleh muatTrigger().
     */
    private const TRG_TABLES = [
        'dbUbahKemasanDet', 'dbRBelidet', 'dbSPBDet', 'DBRSPBDet', 'DBSPBRJualDet', 'dbKoreksiDet',
        'dbTransferDet', 'DBserahsampleDet', 'DBRserahsampleDet', 'DBBPPBTDET', 'DBPenyerahanBhndet',
        'DBBebanSampleDet', 'DBRPenyerahanBhndet',
    ];

    /** Batas satu batch tulis (parameter PDO maks 2100; sisakan ruang untuk query baca di ujung). */
    private const BUF_MAX_PARAM = 1800;
    private const BUF_MAX_STMT = 250;

    /** konteks baris yang sedang diproses, untuk pesan error */
    private string $ctx = '';

    /**
     * true bila SUDAH ada batch tulis milik barang bahan yang sedang diproses yang dikirim ke server
     * (diset tepat SEBELUM eksekusi di flush(): setelah terkirim, server bisa saja sudah menjalankannya
     * walau balasan hilang). Dipakai untuk menentukan aman-tidaknya mengulang barang itu.
     */
    private bool $itemTulisDikirim = false;

    /**
     * Diisi bahanSatu() saat gagal: true bila kegagalannya putus koneksi DAN belum ada tulisan barang
     * itu yang terkirim, jadi barang tersebut aman diulang dari awal dengan hasil identik.
     */
    public bool $ulangAman = false;

    /**
     * Buffer tulis jalan bahan (bahanSatuInti + inHppToTrs). Isi per entri:
     * table, triggers, sql, bindings, pre, preBindings, ctx, retry. Di-flush jadi SATU batch
     * (lihat flush()).
     * @var array<int, array<string, mixed>>
     */
    private array $buf = [];

    /** jumlah parameter yang sedang tertampung di $buf */
    private int $bufParams = 0;

    /** hasil baca vwKartuStock untuk barang berikutnya (kode => baris), diisi di akhir bahanSatu() */
    private array $prefetch = [];

    public function __construct(int $bulan, int $tahun, string $mode, string $awal, string $akhir, string $username)
    {
        $this->bulan = $bulan;
        $this->tahun = $tahun;
        $this->range = ($mode === 'per');
        // Mode 'semua': Delphi mengirim Awal/Akhir sebagai '' (bukan NULL).
        $this->awal = $this->range ? $awal : '';
        $this->akhir = $this->range ? $akhir : '';
        $this->username = $username;
    }

    // =====================================================================
    //  Helper dasar
    // =====================================================================

    private function db()
    {
        return DB::connection('SML');
    }

    /** Float -> string yang aman di-CAST(? AS float) (presisi penuh, bentuk eksponen boleh). */
    private function fl(float $x): string
    {
        return sprintf('%.17G', $x);
    }

    /**
     * true bila $e (atau salah satu exception di rantai getPrevious()) adalah putus/gagalnya koneksi
     * ke SQL Server (bukan galat SQL/logika). Hanya mendeteksi; aman-tidaknya mengulang ditentukan pemanggil.
     */
    public static function koneksiPutus(\Throwable $e): bool
    {
        $pola = [
            'SQLSTATE[08S01]', 'SQLSTATE[08S02]', 'SQLSTATE[08001]', 'SQLSTATE[08003]',
            'SQLSTATE[08004]', 'SQLSTATE[08007]', 'TCP Provider', 'Communication link failure',
            'forcibly closed', 'connection is broken', 'Connection reset', 'server has gone away',
            'Login timeout expired',
            // KILL/putus dari sisi server (dilihat saat uji): HY000 "Connection may have been terminated
            // by the server", 08S02 "SMux Provider: Physical connection is not usable"
            'Connection may have been terminated', 'Physical connection is not usable', 'SMux Provider',
        ];
        for ($x = $e; $x !== null; $x = $x->getPrevious()) {
            $msg = $x->getMessage();
            foreach ($pola as $p) {
                if (stripos($msg, $p) !== false) {
                    return true;
                }
            }
            if ($x instanceof \PDOException) {
                $info = $x->errorInfo;
                if ((is_array($info) && isset($info[0]) && strncmp((string) $info[0], '08', 2) === 0)
                    || strncmp((string) $x->getCode(), '08', 2) === 0) {
                    return true;
                }
            }
        }
        return false;
    }

    /** SELECT -> list array dengan key huruf kecil. */
    private function rows(string $sql, array $bindings = []): array
    {
        $out = [];
        foreach ($this->db()->select($sql, $bindings) as $r) {
            $out[] = array_change_key_case((array) $r, CASE_LOWER);
        }
        return $out;
    }

    /** Baris pertama atau null (padanan DataBersyarat -> false). */
    private function first(string $sql, array $bindings = []): ?array
    {
        $r = $this->rows($sql, $bindings);
        return $r[0] ?? null;
    }

    /** Padanan FieldByName(..).AsFloat pada baris pertama (kosong -> 0). */
    private static function fv(?array $row, string $key): float
    {
        return $row === null ? 0.0 : (float) ($row[strtolower($key)] ?? 0);
    }

    /** Padanan FieldByName(..).AsString (kosong -> ''). */
    private static function sv(?array $row, string $key): string
    {
        return $row === null ? '' : (string) ($row[strtolower($key)] ?? '');
    }

    /** String angka ala Delphi AsString (buang nol di belakang koma). */
    private static function angka($v): string
    {
        $s = (string) ($v ?? '');
        if (strpos($s, '.') !== false) {
            $s = rtrim(rtrim($s, '0'), '.');
        }
        return $s;
    }

    /** vwKartuStock.Tanggal (string/DateTime) -> DateTimeImmutable. */
    private function dt($v): \DateTimeImmutable
    {
        if ($v instanceof \DateTimeInterface) {
            return \DateTimeImmutable::createFromInterface($v);
        }
        return new \DateTimeImmutable((string) $v);
    }

    /**
     * Jalankan batch tulis lewat PDO langsung supaya SEMUA result set dibaca sampai habis
     * (error yang muncul setelah result set pertama, mis. RAISERROR di blok CATCH,
     * baru terlempar saat nextRowset()).
     */
    private function runBatch(string $sql, array $bindings): void
    {
        $conn = $this->db();
        $st = $conn->getPdo()->prepare($sql);
        $conn->bindValues($st, $conn->prepareBindings($bindings));
        $st->execute();
        try {
            do {
                // buang result set (mis. `select 1` dari trigger)
            } while ($st->nextRowset());
        } finally {
            $st->closeCursor();
        }
    }

    /** Eksekusi batch; $retry = pola Delphi try/repeat/except (coba sekali lagi, lalu lempar). */
    private function exec(string $sql, array $bindings = [], bool $retry = false): void
    {
        try {
            $this->runBatch($sql, $bindings);
        } catch (\Throwable $e) {
            if (!$retry) {
                throw $e;
            }
            $this->runBatch($sql, $bindings);
        }
    }

    // =====================================================================
    //  Trigger guard (pengganti `alter table ... disable trigger ...` Delphi)
    // =====================================================================

    /**
     * Muat isi sys.triggers untuk semua tabel di TRG_TABLES dalam SATU round trip
     * (padanan OBJECT_ID(?) per tabel seperti sebelumnya; tabel tanpa trigger/tidak ada -> []).
     */
    private function muatTrigger(): void
    {
        if ($this->trgLoaded) {
            return;
        }
        $parts = [];
        $b = [];
        $hasil = [];
        foreach (self::TRG_TABLES as $nm) {
            $parts[] = 'SELECT CAST(? AS nvarchar(128)) k, OBJECT_ID(?) id';
            $b[] = strtolower($nm);
            $b[] = $nm;
            $hasil[strtolower($nm)] = [];
        }
        $sql = 'SELECT x.k, t.name, t.is_disabled FROM (' . implode(' UNION ALL ', $parts) . ') x '
            . 'INNER JOIN sys.triggers t ON t.parent_id = x.id';
        foreach ($this->rows($sql, $b) as $r) {
            $hasil[strtolower((string) $r['k'])][] = ['name' => (string) $r['name'], 'disabled' => ((int) $r['is_disabled']) === 1];
        }
        foreach ($hasil as $k => $list) {
            if (!isset($this->trgCache[$k])) {
                $this->trgCache[$k] = $list;
            }
        }
        $this->trgLoaded = true;
    }

    /** @return array<int, array{name:string, disabled:bool}> */
    private function triggersOf(string $table): array
    {
        $k = strtolower($table);
        if (!isset($this->trgCache[$k]) && !$this->trgLoaded) {
            // pemakaian pertama: muat trigger SEMUA tabel TRG_TABLES dalam satu query
            $this->muatTrigger();
        }
        if (!isset($this->trgCache[$k])) {
            $list = [];
            foreach ($this->rows('SELECT t.name, t.is_disabled FROM sys.triggers t WHERE t.parent_id = OBJECT_ID(?)', [$table]) as $r) {
                $list[] = ['name' => (string) $r['name'], 'disabled' => ((int) $r['is_disabled']) === 1];
            }
            $this->trgCache[$k] = $list;
        }
        return $this->trgCache[$k];
    }

    /**
     * Jaring pengaman: catat trigger TRG_TABLES yang sedang AKTIF (query baru, tanpa memo).
     *
     * @return array<int, array{t:string, n:string}>
     */
    public function snapshotTriggerAktif(): array
    {
        $out = [];
        foreach ($this->rows($this->sqlTriggerStatus(0), self::TRG_TABLES) as $r) {
            $out[] = ['t' => (string) $r['tbl'], 'n' => (string) $r['trg']];
        }
        return $out;
    }

    /**
     * Jaring pengaman: nyalakan lagi trigger yang tercatat AKTIF di $aktif tetapi sekarang mati
     * (koneksi putus di tengah batch). Tidak pernah mematikan apa pun.
     *
     * @param array<int, array{t:string, n:string}> $aktif hasil snapshotTriggerAktif()
     * @return array<int, string> daftar "tabel.trigger" yang dinyalakan kembali
     */
    public function pulihkanTrigger(array $aktif): array
    {
        if (!$aktif) {
            return [];
        }
        $boleh = [];
        foreach ($aktif as $a) {
            $boleh[strtolower((string) ($a['t'] ?? '')) . '|' . strtolower((string) ($a['n'] ?? ''))] = true;
        }

        $stmt = [];
        $hasil = [];
        foreach ($this->rows($this->sqlTriggerStatus(1), self::TRG_TABLES) as $r) {
            $tbl = (string) $r['tbl'];
            $trg = (string) $r['trg'];
            if (!isset($boleh[strtolower($tbl) . '|' . strtolower($trg)])) {
                continue;
            }
            // nama dari sys.triggers (bukan dari $aktif), di-quote
            $stmt[] = 'ALTER TABLE [dbo].' . $this->kurung($tbl) . ' ENABLE TRIGGER ' . $this->kurung($trg) . ';';
            $hasil[] = $tbl . '.' . $trg;
        }
        if (!$stmt) {
            return [];
        }

        $this->exec('SET NOCOUNT ON; ' . implode(' ', $stmt), [], true);
        return $hasil;
    }

    /** SELECT trigger TRG_TABLES berdasarkan is_disabled (satu ? per tabel, binding = TRG_TABLES). */
    private function sqlTriggerStatus(int $disabled): string
    {
        $in = implode(',', array_fill(0, count(self::TRG_TABLES), 'OBJECT_ID(?)'));
        return 'SELECT OBJECT_NAME(t.parent_id) AS tbl, t.name AS trg FROM sys.triggers t '
            . 'WHERE t.is_disabled = ' . $disabled . ' AND t.parent_id IN (' . $in . ')';
    }

    /** Quote identifier SQL Server: [nama] dengan ] digandakan. */
    private function kurung(string $s): string
    {
        return '[' . str_replace(']', ']]', $s) . ']';
    }

    /**
     * Jalankan $sql dengan trigger tertentu dimatikan, lalu kembalikan ke keadaan semula
     * (hanya trigger yang MEMANG sedang aktif yang dimatikan & diaktifkan lagi).
     *
     * @param array $triggers daftar nama trigger, atau ['ALL'] = semua trigger tabel
     *                        (nama hanya boleh berasal dari literal di class ini)
     * @param string $pre     baris DECLARE/SET yang harus berada SEBELUM ALTER (binding-nya di $preBindings)
     */
    private function execGuarded(string $table, array $triggers, string $sql, array $bindings, bool $retry = true, string $pre = '', array $preBindings = []): void
    {
        $semua = $this->triggersOf($table);
        $minta = ($triggers === ['ALL']) ? null : array_map('strtolower', $triggers);
        $aktif = [];
        foreach ($semua as $t) {
            if ($t['disabled']) {
                continue;
            }
            if ($minta === null || in_array(strtolower($t['name']), $minta, true)) {
                $aktif[] = $t['name'];
            }
        }

        $tbl = '[' . str_replace(']', ']]', $table) . ']';
        $alter = function (string $aksi) use ($tbl, $aktif): string {
            $s = '';
            foreach ($aktif as $nm) {
                $s .= 'ALTER TABLE ' . $tbl . ' ' . $aksi . ' TRIGGER [' . str_replace(']', ']]', $nm) . "];\n";
            }
            return $s;
        };

        $batch = "SET NOCOUNT ON;\n";
        if ($pre !== '') {
            $batch .= $pre . ";\n";
        }
        if (count($aktif) === 0) {
            // tidak ada trigger aktif yang perlu dimatikan
            $batch .= $sql . ';';
        } else {
            $batch .= "DECLARE @e nvarchar(4000);\n"
                . $alter('DISABLE')
                . "BEGIN TRY\n" . $sql . ";\nEND TRY\n"
                . "BEGIN CATCH\nSET @e = ERROR_MESSAGE();\n"
                . $alter('ENABLE')
                . "RAISERROR('%s', 16, 1, @e);\nRETURN;\nEND CATCH;\n"
                . $alter('ENABLE');
        }

        $this->exec($batch, array_merge($preBindings, $bindings), $retry);
    }

    // =====================================================================
    //  Write buffer jalan bahan: banyak UPDATE HPP -> satu batch (satu round trip)
    // =====================================================================

    /** Kunci pembanding spesifikasi trigger sebuah entri (urutan & huruf besar/kecil tidak berpengaruh). */
    private function specKey(array $triggers): string
    {
        $t = array_map('strtolower', $triggers);
        sort($t);
        return implode('|', $t);
    }

    /**
     * Padanan execGuarded() yang hanya MENAMPUNG statement; dikirim oleh flush().
     * Syarat flush lebih dulu: tabel yang sama sudah ada di buffer dengan spesifikasi trigger
     * BERBEDA, atau penambahan ini melewati batas parameter/statement.
     *
     * @param string $pre baris SET (tanpa DECLARE; @N1 dideklarasikan di header batch)
     */
    private function tunda(string $table, array $triggers, string $sql, array $bindings, bool $retry, string $ctx, string $pre = '', array $preBindings = []): void
    {
        $tk = strtolower($table);
        $spec = $this->specKey($triggers);
        foreach ($this->buf as $e) {
            if (strtolower($e['table']) === $tk && $this->specKey($e['triggers']) !== $spec) {
                $this->flush();
                break;
            }
        }

        $np = count($bindings) + count($preBindings);
        if (count($this->buf) > 0
            && ($this->bufParams + $np > self::BUF_MAX_PARAM || count($this->buf) + 1 > self::BUF_MAX_STMT)) {
            $this->flush();
        }

        $this->buf[] = [
            'table' => $table,
            'triggers' => $triggers,
            'sql' => $sql,
            'bindings' => $bindings,
            'pre' => $pre,
            'preBindings' => $preBindings,
            'ctx' => $ctx,
            'retry' => $retry,
        ];
        $this->bufParams += $np;
    }

    /** Pengaman untuk method publik non-bahan yang menulis: buffer harus kosong (kalau tidak, kirim). */
    private function flushPending(): void
    {
        if (count($this->buf) > 0) {
            $this->flush();
        }
        $this->prefetch = [];
    }

    /**
     * Kirim semua isi buffer sebagai SATU batch:
     *   - trigger yang diminta entri (union) dan sedang AKTIF dimatikan (ALTER ... DISABLE),
     *   - tiap entri dalam BEGIN TRY (SET @i=n sebagai penunjuk baris),
     *   - CATCH: aktifkan lagi trigger yang tadi dimatikan, RAISERROR('#i|pesan'),
     *   - aktifkan lagi trigger (jalur sukses),
     *   - opsional query baca di ujung ($readSql) -> baris result set TERAKHIR yang punya kolom
     *     dikembalikan (key huruf kecil, objek->array seperti rows()).
     * Retry: kalau ada entri retry=true, seluruh batch yang identik dikirim ulang satu kali.
     * Buffer dikosongkan sebelum eksekusi (berhasil atau gagal entri sudah "habis").
     *
     * @return array<int, array<string, mixed>>|null baris query baca ($readSql), null kalau tanpa $readSql
     */
    private function flush(?string $readSql = null, array $readBindings = []): ?array
    {
        if (count($this->buf) === 0) {
            return $readSql !== null ? $this->rows($readSql, $readBindings) : null;
        }

        $entries = $this->buf;
        $this->buf = [];
        $this->bufParams = 0;

        // Trigger yang perlu dimatikan: union per (tabel, trigger), hanya yang sedang aktif.
        $alter = [];
        foreach ($entries as $e) {
            if (count($e['triggers']) === 0) {
                continue;
            }
            $minta = ($e['triggers'] === ['ALL']) ? null : array_map('strtolower', $e['triggers']);
            foreach ($this->triggersOf($e['table']) as $t) {
                if ($t['disabled']) {
                    continue;
                }
                if ($minta === null || in_array(strtolower($t['name']), $minta, true)) {
                    $key = strtolower($e['table']) . '|' . strtolower($t['name']);
                    if (!isset($alter[$key])) {
                        $alter[$key] = [$e['table'], $t['name']];
                    }
                }
            }
        }
        $mk = function (string $aksi) use ($alter): string {
            $s = '';
            foreach ($alter as [$tb, $nm]) {
                $s .= 'ALTER TABLE [' . str_replace(']', ']]', $tb) . '] ' . $aksi
                    . ' TRIGGER [' . str_replace(']', ']]', $nm) . "];\n";
            }
            return $s;
        };
        $disable = $mk('DISABLE');
        $enable = $mk('ENABLE');

        // DISABLE sengaja di DALAM TRY (@i=0): kalau satu ALTER gagal, tidak ada UPDATE yang jalan
        // dengan trigger masih aktif, dan yang sudah sempat dimatikan diaktifkan lagi oleh CATCH.
        $sql = "SET NOCOUNT ON;\nDECLARE @e nvarchar(4000), @i int, @N1 varchar(50);\nSET @i=0;\nBEGIN TRY\n" . $disable;
        $b = [];
        $retry = false;
        foreach ($entries as $i => $e) {
            $sql .= 'SET @i=' . ($i + 1) . ";\n";
            if ($e['pre'] !== '') {
                $sql .= $e['pre'] . ";\n";
            }
            $sql .= $e['sql'] . ";\n";
            foreach ($e['preBindings'] as $v) {
                $b[] = $v;
            }
            foreach ($e['bindings'] as $v) {
                $b[] = $v;
            }
            $retry = $retry || $e['retry'];
        }
        $sql .= "END TRY\nBEGIN CATCH\nSET @e = ERROR_MESSAGE();\n" . $enable
            . "RAISERROR('#%d|%s', 16, 1, @i, @e);\nRETURN;\nEND CATCH;\n" . $enable;
        if ($readSql !== null) {
            // Dibungkus sp_executesql supaya teks query baca KONSTAN (plan view di-cache), bukan
            // ikut dikompilasi ulang bersama teks batch yang selalu berbeda.
            $sql .= $this->bungkusExecSql($readSql, $readBindings);
            foreach ($readBindings as $v) {
                $b[] = $v;
            }
        }

        // Batch tulis (berisi entri) mulai dikirim: kalau balasan hilang, server mungkin sudah
        // menjalankannya -> barang ini tidak boleh diulang otomatis (lihat $ulangAman).
        $this->itemTulisDikirim = true;

        try {
            try {
                $rs = $this->runBatchRead($sql, $b, $readSql !== null);
            } catch (\Throwable $ex) {
                if (!$retry) {
                    throw $ex;
                }
                $rs = $this->runBatchRead($sql, $b, $readSql !== null);
            }
        } catch (\Throwable $ex) {
            throw $this->galatFlush($ex, $entries);
        }
        return $readSql !== null ? ($rs ?? []) : null;
    }

    /**
     * Bungkus query baca jadi `EXEC sp_executesql N'<inner>', N'<decl>', ?, ?, ...;`.
     * Teks <inner> HANYA bergantung pada $sql (placeholder `?` -> @p1, @p2, ...; kutip tunggal
     * digandakan), tidak pernah pada isi batch, sehingga identik antar-panggilan -> plan ter-cache.
     * ASUMSI: $sql tidak pernah memuat `?` literal di dalam string literal (sudah diperiksa pada
     * semua pemanggil baca()/bacaRows()/flush() dan kartuSql()).
     * Tipe parameter meniru binding PDO: int -> int (bigint kalau di luar 32-bit), float -> float,
     * selain itu (string, null) -> nvarchar(4000). Nilai dibind lewat `?` luar oleh pemanggil.
     */
    private function bungkusExecSql(string $sql, array $bindings): string
    {
        $n = 0;
        $inner = preg_replace_callback('/\?/', function () use (&$n) {
            return '@p' . (++$n);
        }, $sql);
        if ($n !== count($bindings)) {
            throw new \LogicException('Jumlah placeholder (' . $n . ') != jumlah binding (' . count($bindings) . ') pada query baca.');
        }
        $decl = [];
        $outer = [];
        foreach (array_values($bindings) as $i => $v) {
            if (is_int($v)) {
                $tipe = ($v > 2147483647 || $v < -2147483648) ? 'bigint' : 'int';
            } elseif (is_float($v)) {
                $tipe = 'float';
            } else {
                $tipe = 'nvarchar(4000)';
            }
            $decl[] = '@p' . ($i + 1) . ' ' . $tipe;
            $outer[] = '?';
        }
        $out = "EXEC sp_executesql N'" . str_replace("'", "''", $inner) . "'";
        if ($n > 0) {
            $out .= ", N'" . implode(', ', $decl) . "', " . implode(', ', $outer);
        }
        return $out . ";\n";
    }

    /**
     * Seperti runBatch(), tetapi kalau $baca: kumpulkan baris result set TERAKHIR yang punya kolom
     * (fetch mode & normalisasi key sama dengan rows(): PDO::FETCH_OBJ -> (array) -> key lowercase).
     */
    private function runBatchRead(string $sql, array $bindings, bool $baca): ?array
    {
        $conn = $this->db();
        $st = $conn->getPdo()->prepare($sql);
        $conn->bindValues($st, $conn->prepareBindings($bindings));
        $st->execute();
        $last = null;
        try {
            do {
                if ($baca && $st->columnCount() > 0) {
                    $out = [];
                    foreach ($st->fetchAll(\PDO::FETCH_OBJ) as $r) {
                        $out[] = array_change_key_case((array) $r, CASE_LOWER);
                    }
                    $last = $out;
                }
                // result set lain (mis. `select 1` dari trigger) dibuang
            } while ($st->nextRowset());
        } finally {
            $st->closeCursor();
        }
        return $last;
    }

    /**
     * Ubah error batch '#i|pesan' jadi exception tanpa embel-embel PDO; $this->ctx diisi konteks
     * entri ke-i supaya bahanSatu() membungkusnya sebagai 'Hitung HPP barang K [ctx]: pesan'
     * (sama dengan format saat tiap UPDATE dikirim sendiri-sendiri).
     */
    private function galatFlush(\Throwable $e, array $entries): \Throwable
    {
        if (preg_match('/#(\d+)\|(.*)$/s', $e->getMessage(), $m)) {
            $i = (int) $m[1];
            if ($i >= 1 && isset($entries[$i - 1])) {
                $this->ctx = (string) $entries[$i - 1]['ctx'];
            }
            return new \RuntimeException(trim($m[2]), 0, $e);
        }
        return $e;
    }

    /** true kalau buffer berisi tulisan ke salah satu tabel $deps (huruf kecil) atau $deps === 'ALL'. */
    private function bergantung($deps): bool
    {
        if (count($this->buf) === 0) {
            return false;
        }
        if ($deps === 'ALL') {
            return true;
        }
        foreach ($this->buf as $e) {
            if (in_array(strtolower($e['table']), $deps, true)) {
                return true;
            }
        }
        return false;
    }

    /**
     * Baca yang sadar-buffer: kalau ada tulisan tertunda yang bisa memengaruhi query ini, flush
     * dulu DENGAN query ini ditempel di ujung batch (satu round trip); kalau tidak, baca biasa.
     *
     * @param array|string $deps tabel (huruf kecil) yang dibaca query, atau 'ALL' (view/fungsi)
     */
    private function bacaRows($deps, string $sql, array $b): array
    {
        if ($this->bergantung($deps)) {
            return $this->flush($sql, $b) ?? [];
        }
        return $this->rows($sql, $b);
    }

    /** Baris pertama atau null, padanan first() tetapi sadar-buffer. */
    private function baca($deps, string $sql, array $b): ?array
    {
        return $this->bacaRows($deps, $sql, $b)[0] ?? null;
    }

    // =====================================================================
    //  Pembuka proses (BitBtn1Click 2132-2193)
    // =====================================================================

    /** MyCek_Lock_PeriodeProses (MyProcedure 2948): true = periode terkunci. */
    public function periodeTerkunci(): bool
    {
        return count($this->rows('select * from dblockperiode where bulan=? and tahun=?', [$this->bulan, $this->tahun])) > 0;
    }

    /**
     * Cek konsistensi saldo akhir bulan lalu vs saldo awal bulan ini (2146-2164), TANPA filter range.
     * @return string|null null kalau konsisten; selain itu teks ShowMessage Delphi dari baris pertama.
     */
    public function cekKonsistensi(): ?string
    {
        $sql = 'SET NOCOUNT ON; ' . implode("\n", [
            'declare @bulan int,@tahun Int  ',
            '   select @bulan=? ,@tahun=?   ',
            '   DECLARE @pBULAN int,@pTahun int  ',
            '  set @pBULAN=case when @bulan=1 then 12 else @bulan-1 end   ',
            '  set @pTahun=case when @bulan=1 then @tahun-1 else @tahun end  ',
            '   select A.KOdebrg,B.SALDOQNT,b.SALDORP,A.QNTAWAL,A.HRGAWAL  ',
            '   from DBSTOCKBRG A       ',
            '   left outer join DBSTOCKBRG B ON A.KODEBRG=B.KODEBRG AND A.KODEGDG=B.KODEGDG and B.BULAN=@pBULAN and b.TAHUN=@pTahun  ',
            '   where a.BULAN=@bulan and a.TAHUN=@tahun  ',
            '   and (A.QNTAWAL<>B.SALDOQNT or (abs(A.HRGAWAL - b.SALDORP))>1   )    ',
        ]);
        $r = $this->first($sql, [$this->bulan, $this->tahun]);
        if ($r === null) {
            return null;
        }
        return 'barang ' . self::sv($r, 'KOdebrg')
            . ' Saldo Akhir bulan lalu ' . self::angka($r['saldoqnt'] ?? '')
            . '    ' . self::angka($r['saldorp'] ?? '') . ' '
            . "\n" . '  Saldo Awal bulan ini ' . self::angka($r['qntawal'] ?? '')
            . '    ' . self::angka($r['hrgawal'] ?? '') . ' ';
    }

    /** LoggingData (MyProcedure 2915): insert dbLogFile, error ditelan seperti Delphi. */
    public function logMulai(): void
    {
        $this->flushPending();
        try {
            $this->db()->statement(
                'Insert into dbLogFile (Tahun, Bulan, Tanggal,Pemakai,Aktivitas,Sumber,NoBukti,Keterangan) '
                . 'Values(year(GETDATE()),MONTH(GETDATE()), Getdate(),?,?,?,?,?)',
                [$this->username, '', '', '', ' Proses Hitung HPP ' . $this->bulan . '-' . $this->tahun]
            );
        } catch (\Throwable $e) {
            // Delphi: try ExecSQL except end
        }
    }

    /** 2175-2183 */
    public function hapusTemp(): void
    {
        $this->flushPending();
        $this->db()->statement('delete TempStockMinus where IDUser=?', [$this->username]);
        $this->db()->statement('delete DBTEMPBRGX ');
    }

    // =====================================================================
    //  InisialisasiProses (119-190) + reset HRG (2200-2213) + reset ubah kemasan (2237-2252)
    // =====================================================================

    /**
     * Daftar dokumen opname yang harus dikoreksi dulu (119-135).
     * @return array<int, array{NoBukti:string, KodeBrg:string, Urut:int}>
     */
    public function daftarOpname(): array
    {
        $sql = implode("\n", [
            'select A.NoBukti, A.Tanggal, B.KodeBrg,B.Urut ',
            'from dbKoreksi A, dbKoreksiDet B ',
            'where A.NoBukti=B.NoBukti ',
            'and year(A.Tanggal)=? and month(A.Tanggal)=?',
            'and A.Nobukti LIke \'%OPN%\' ',
        ]);
        $b = [$this->tahun, $this->bulan];
        if ($this->range) {
            $sql .= "\n" . ' and (kodebrg between ? and ? )';
            $b[] = $this->awal;
            $b[] = $this->akhir;
        }
        $sql .= "\n" . implode("\n", [
            'group by A.NoBukti, A.Tanggal, B.KodeBrg,B.Urut ',
            'order by A.Tanggal, A.NoBukti, B.KodeBrg ',
        ]);

        $out = [];
        foreach ($this->rows($sql, $b) as $r) {
            $out[] = ['NoBukti' => (string) $r['nobukti'], 'KodeBrg' => (string) $r['kodebrg'], 'Urut' => (int) $r['urut']];
        }
        return $out;
    }

    /** exec sp_KoreksiOpname (151-153) */
    public function opnameSatu(string $noBukti, string $kodeBrg, int $urut): void
    {
        $this->flushPending();
        try {
            $this->exec('SET NOCOUNT ON; exec sp_KoreksiOpname ?,?,?', [$noBukti, $kodeBrg, $urut]);
        } catch (\Throwable $e) {
            throw new \RuntimeException("Opname {$noBukti}/{$urut} {$kodeBrg}: " . $e->getMessage(), 0, $e);
        }
    }

    /**
     * 12x sp_InisialisasiRata2StockBrg (162-190), lalu reset HRG (2200-2213),
     * lalu reset HPP dbUbahKemasanDet (2237-2252, cabang pDariModulUbah=False).
     */
    public function inisialisasi(): void
    {
        $this->flushPending();
        $xTipe = '';
        for ($i = 1; $i <= 12; $i++) {
            // Quirk Delphi: case hanya sampai 7, iterasi 8..12 mempertahankan 'UKO'.
            switch ($i) {
                case 1: $xTipe = 'RPB'; break;
                case 2: $xTipe = 'PNJ'; break;
                case 3: $xTipe = 'RPJ'; break;
                case 4: $xTipe = 'ADO'; break;
                case 5: $xTipe = 'TRO'; break;
                case 6: $xTipe = 'PMK'; break;
                case 7: $xTipe = 'UKO'; break;
            }
            try {
                $this->exec(
                    'SET NOCOUNT ON; exec sp_InisialisasiRata2StockBrg ?,?,?,?,?,?',
                    [$this->bulan, $this->tahun, $xTipe, $this->awal, $this->akhir, $this->range ? 1 : 0]
                );
            } catch (\Throwable $e) {
                throw new \RuntimeException("Inisialisasi {$xTipe}: " . $e->getMessage(), 0, $e);
            }
        }

        $this->resetHrg();
        $this->resetKemasanDet(false);
    }

    /** Reset kolom HRG* dbStockBrg (2204-2211; sama dengan 2356-2364). Tanpa retry. */
    private function resetHrg(): void
    {
        [$sql, $b] = $this->resetHrgSql();
        $this->exec('SET NOCOUNT ON; ' . $sql, $b, false);
    }

    /** @return array{0:string, 1:array} SQL UPDATE reset HRG* (tanpa awalan SET NOCOUNT) + binding-nya */
    private function resetHrgSql(): array
    {
        $sql = implode("\n", [
            'Update dbStockBrg set HRGPBL=0,HRGRPB=0,HRGPNJ=0,HRGRPJ=0,HRGADI=0,HRGADO=0,HRGPRJ=0,',
            '                      HRGUKI=0,HRGUKO=0,HRGTRI=0,HRGTRO=0,HRGPMK=0,HRGRPK=0,HRGHPrd=0, ',
            '                      HRGRSPB=0,HRGRGTC=0 ',
            'where  Bulan=? and Tahun=?',
        ]);
        $b = [$this->bulan, $this->tahun];
        if ($this->range) {
            $sql .= "\n" . ' and (KodeBrg between ? and ?)';
            $b[] = $this->awal;
            $b[] = $this->akhir;
        }
        return [$sql, $b];
    }

    /**
     * Reset HPP dbUbahKemasanDet = 0 (2241-2251, cabang False; sama dengan 2372-2394).
     * Delphi: `disable trigger all` ... `enable trigger all` -> di sini dijaga execGuarded (ALL).
     * $retry: false di inisialisasi (ExecSQL biasa), true di langkah fix (try/repeat).
     */
    private function resetKemasanDet(bool $retry): void
    {
        $sql = implode("\n", [
            'update dbUbahKemasanDet set HPP=0 ',
            'from dbUbahKemasanDet A, dbUbahKemasan B ',
            'where A.NoBukti=B.NoBukti ',
            'and year(B.Tanggal)=? and month(B.Tanggal)=?',
        ]);
        $b = [$this->tahun, $this->bulan];
        if ($this->range) {
            $sql .= "\n" . 'and A.KodeBrg between ? and ?';
            $b[] = $this->awal;
            $b[] = $this->akhir;
        }
        $this->execGuarded('dbUbahKemasanDet', ['ALL'], $sql, $b, $retry);
    }

    // =====================================================================
    //  ProsesBahan (209-733)
    // =====================================================================

    /**
     * Daftar barang yang diproses pada pass ke-$ke (1, 2, atau 100).
     * @return array<int, array{KodeBrg:string, NamaBrg:string}>
     */
    public function daftarBahan(int $ke): array
    {
        if ($ke === 1) {
            // 222-237
            $sql = implode("\n", [
            'Select distinct a.KodeBrg, b.NamaBrg ',
            'from vwKartuStock a WITH (NOLOCK)',
            'left outer join dbBarang b WITH (NOLOCK) on b.KodeBrg=a.KodeBrg ',
            'where a.Tahun=? and a.Bulan=?',
        ]);
            $b = [$this->tahun, $this->bulan];
            if ($this->range) {
                $sql .= "\n" . 'and a.KodeBrg between ? and ?';
                $b[] = $this->awal;
                $b[] = $this->akhir;
            }
            $sql .= "\n" . 'and b.IsBarang=?' . "\n" . 'order by a.KodeBrg ';
            $b[] = self::IS_BARANG_PROSES;
            // urutan binding: tahun, bulan, [awal, akhir], isBarang  (sesuai urutan `?` di teks)
        } elseif ($ke === 2) {
            // 241-256 (hanya barang yang punya mutasi UKI)
            $sql = implode("\n", [
            'Select distinct a.KodeBrg, b.NamaBrg ',
            'from vwKartuStock a WITH (NOLOCK)',
            'left outer join dbBarang b WITH (NOLOCK) on b.KodeBrg=a.KodeBrg ',
            'where a.Tahun=? and a.Bulan=?',
        ]);
            $b = [$this->tahun, $this->bulan];
            if ($this->range) {
                $sql .= "\n" . 'and a.KodeBrg between ? and ?';
                $b[] = $this->awal;
                $b[] = $this->akhir;
            }
            $sql .= "\n" . implode("\n", [
            'and a.Tipe=\'UKI\' ',
            'and b.IsBarang=?',
        ]) . "\n" . 'order by a.KodeBrg ';
            $b[] = self::IS_BARANG_PROSES;
        } elseif ($ke === 100) {
            // 259-277 (urutan binding di Delphi: BULAN dulu, baru TAHUN)
            $sql = implode("\n", [
            ' select A.KODEBRG,B.NAMABRG from vwKartuStock A WITH (NOLOCK) ',
            ' LEFT OUTER JOIN DBBARANG B WITH (NOLOCK) ON A.KODEBRG=B.KODEBRG ',
            ' where a.BULAN=? and a.TAHUN=?  ',
        ]);
            $b = [$this->bulan, $this->tahun];
            if ($this->range) {
                $sql .= "\n" . 'and a.KodeBrg between ? and ?';
                $b[] = $this->awal;
                $b[] = $this->akhir;
            }
            $sql .= "\n" . implode("\n", [
            ' GROUP BY A.KODEBRG,B.NAMABRG ',
            ' having SUM(QntSaldo)=0 and SUM(HrgSaldo)>10 ',
        ]);
        } else {
            throw new \InvalidArgumentException('Pass bahan tidak dikenal: ' . $ke);
        }

        $out = [];
        foreach ($this->rows($sql, $b) as $r) {
            $out[] = ['KodeBrg' => (string) $r['kodebrg'], 'NamaBrg' => (string) ($r['namabrg'] ?? '')];
        }
        return $out;
    }

    /** Hitung HPP satu barang (297-727). */
    public function bahanSatu(string $kodeBrg, ?string $next = null): void
    {
        $this->ctx = '';
        $this->ulangAman = false;
        try {
            $this->bahanSatuInti($kodeBrg, $next);
        } catch (\Throwable $e) {
            // Aman diulang otomatis hanya bila koneksi putus DAN tidak ada batch tulis barang ini yang terkirim.
            $this->ulangAman = self::koneksiPutus($e) && !$this->itemTulisDikirim;
            // entri tertunda yang belum terkirim ikut dibuang (sama seperti loop yang berhenti di error)
            $this->buf = [];
            $this->bufParams = 0;
            $this->prefetch = [];
            throw new \RuntimeException(
                'Hitung HPP barang ' . $kodeBrg . ($this->ctx !== '' ? ' [' . $this->ctx . ']' : '') . ': ' . $e->getMessage(),
                0,
                $e
            );
        }
    }

    /** SQL kartu stok satu barang (311-315); dipakai di awal barang dan sebagai prefetch barang berikutnya. */
    private function kartuSql(): string
    {
        return implode("\n", [
            'select MyTipe Tipe, Prioritas, KodeBrg, KodeGdg, QntSaldo, HrgSaldo, Tanggal, NoBukti, Urut,Tipe TipeAs ',
            'from vwKartuStock WITH (NOLOCK)',
            'Where Bulan=? and Tahun=? and KodeBrg=?',
            'and KodeGdg<>\'GTC\' ',
            'Order by Tanggal, Prioritas, NoBukti1, Urut, case when MyTipe=\'TRO\' or Tipe=\'PBO\' then 0 else 1 end  ',
        ]);
    }

    /**
     * Baca kartu stok (vwKartuStock) SEMUA barang satu request sekaligus, sebelum loop bahanSatu().
     *
     * Kenapa hasilnya identik dengan membaca per barang di awal barang itu:
     * selama fase bahan tidak ada field kartu yang dipakai walk yang ditulis oleh fase ini --
     * Tipe/MyTipe, Prioritas, KodeBrg, KodeGdg, QntSaldo, Tanggal, NoBukti, Urut, dan HrgSaldo
     * (HrgSaldo hanya dipakai baris AWL/PBL/HP, bersumber dbStockBrg.HrgAwal, dbBeliDet.NDPPRp,
     * DBHASILPRDMSN.HPP) tidak pernah diubah oleh tulisan barang lain. Jadi baris view untuk
     * barang B sama persis sebelum maupun sesudah barang A diproses. Urutan dalam satu barang
     * dijaga: ORDER BY hanya ditambah KodeBrg di depan, sisanya sama dengan kartuSql().
     *
     * Hasil disimpan di $this->prefetch[kode] (kode persis seperti yang diberikan pemanggil);
     * kode tanpa baris mendapat []. Pencocokan baris -> kode tanpa beda huruf besar/kecil dan
     * tanpa spasi di belakang (semantik `=` SQL Server). bahanSatuInti() memakai lalu menghapus
     * kuncinya; flushPending()/jalur error mengosongkan seluruh prefetch.
     *
     * @param array<int, string> $kodes kode barang request ini, urutan proses
     */
    public function siapkanKartu(array $kodes): void
    {
        if (count($this->buf) > 0) {
            $this->flush();   // JANGAN flushPending(): itu mengosongkan prefetch
        }
        $kodes = array_values(array_unique(array_map('strval', $kodes)));   // duplikat persis: satu entri saja
        foreach ($kodes as $k) {
            $this->prefetch[$k] = [];
        }

        foreach (array_chunk($kodes, 500) as $chunk) {
            $ph = implode(',', array_fill(0, count($chunk), '?'));
            $sql = implode("\n", [
                'select MyTipe Tipe, Prioritas, KodeBrg, KodeGdg, QntSaldo, HrgSaldo, Tanggal, NoBukti, Urut,Tipe TipeAs ',
                'from vwKartuStock WITH (NOLOCK)',
                'Where Bulan=? and Tahun=? and KodeBrg in (' . $ph . ')',
                'and KodeGdg<>\'GTC\' ',
                'Order by KodeBrg, Tanggal, Prioritas, NoBukti1, Urut, case when MyTipe=\'TRO\' or Tipe=\'PBO\' then 0 else 1 end  ',
            ]);

            // normalisasi kode -> daftar kode asli (kode yang sama persis / beda huruf besar-kecil)
            $peta = [];
            foreach ($chunk as $k) {
                $peta[strtolower(rtrim($k))][] = $k;
            }

            foreach ($this->rows($sql, array_merge([$this->bulan, $this->tahun], $chunk)) as $r) {
                $n = strtolower(rtrim((string) ($r['kodebrg'] ?? '')));
                if (!isset($peta[$n])) {
                    continue;
                }
                foreach ($peta[$n] as $k) {
                    $this->prefetch[$k][] = $r;
                }
            }
        }
    }

    private function bahanSatuInti(string $xKodeBrg, ?string $next = null): void
    {
        $xKodeGdg = '';
        $xSaldo = 0.0;
        $xSaldoRp = 0.0;
        $xHrgRata = 0.0;
        $xRpMasuk = 0.0;
        $minusSudah = false;   // TempStockMinus untuk barang ini sudah ditunda (baris negatif pertama)
        $this->itemTulisDikirim = false;   // belum ada tulisan barang ini yang terkirim (lihat flush())

        // Pengganti tabel dbTempRata2 (Delphi menghapusnya di awal tiap barang, 308).
        // Isinya hanya (KodeGdg, QntSaldo, HrgSaldo); kolom HrgRata TIDAK pernah ditulis,
        // jadi saat gudang dimuat ulang xHrgRata selalu 0 (373).
        $simpan = [];

        // 311-315 (atau hasil prefetch yang dibaca di akhir barang sebelumnya, SETELAH tulisannya)
        // (a) hasil siapkanKartu() satu request, (b) hasil pipelining barang sebelumnya, (c) baca sendiri.
        if (isset($this->prefetch[$xKodeBrg])) {
            $kartu = $this->prefetch[$xKodeBrg];
            unset($this->prefetch[$xKodeBrg]);   // hanya kunci ini; kunci barang lain tetap
        } else {
            $kartu = $this->rows($this->kartuSql(), [$this->bulan, $this->tahun, $xKodeBrg]);
        }

        foreach ($kartu as $r) {
            $noBukti = (string) ($r['nobukti'] ?? '');
            $urut = (int) ($r['urut'] ?? 0);
            $gdg = (string) ($r['kodegdg'] ?? '');
            $xTipe = (string) ($r['tipe'] ?? '');
            $qntSaldo = (float) ($r['qntsaldo'] ?? 0);
            $hrgSaldo = (float) ($r['hrgsaldo'] ?? 0);
            $this->ctx = $xTipe . ' ' . $noBukti . '/' . $urut;

            // 323-379: pindah gudang
            if ($xKodeGdg !== $gdg) {
                if ($xKodeGdg !== '') {
                    // 327-352: simpan saldo gudang lama (update/insert dbTempRata2)
                    $simpan[strtolower(rtrim($xKodeGdg))] = [$xSaldo, $xSaldoRp];
                }
                if ($xKodeGdg === '') {
                    $xKodeGdg = $gdg;   // 354-356: gudang pertama, nilai berjalan dipertahankan
                } else {
                    $xKodeGdg = $gdg;
                    $key = strtolower(rtrim($gdg));
                    if (!isset($simpan[$key])) {
                        $xHrgRata = 0.0;
                        $xSaldo = 0.0;
                        $xSaldoRp = 0.0;
                    } else {
                        $xHrgRata = 0.0;   // HrgRata di dbTempRata2 tidak pernah ditulis
                        [$xSaldo, $xSaldoRp] = $simpan[$key];
                    }
                }
            }

            if (in_array($xTipe, self::TIPE_MASUK, true)) {
                $xQntMasuk = $qntSaldo;

                if ($xTipe === 'UKI') {
                    // 387-399
                    $q = $this->baca(['dbubahkemasandet'], 'select isnull(HPP,0) + isnull(hargain,0) HPP from dbubahkemasanDet A  where A.NoBukti=? and A.Urut=?', [$noBukti, $urut]);
                    if ($q !== null) {
                        $xHrgRata = self::fv($q, 'HPP');
                        $xRpMasuk = self::fv($q, 'HPP') * $xQntMasuk;
                    } else {
                        $xHrgRata = 0.0;
                        $xRpMasuk = 0.0;
                    }
                } elseif ($xTipe === 'RSPB') {
                    // 403-436 (query hidup = blok `with DM.QueryBrow` 415-428; blok { } di atasnya mati)
                    $tglFull = $this->dt($r['tanggal'])->format('Ymd H:i:s');
                    $q = $this->baca(['dbrspbdet', 'dbrspb', 'dbspbdet'], 'select isnull(D.HPP,0) HPP from dbRSPBDet A WITH (NOLOCK)  left outer join dbRSPB A0 WITH (NOLOCK) on A0.NoBukti=A.NoBukti  left outer join dbSPBDet D WITH (NOLOCK) on D.NoBukti=A.NoSPB and D.Urut=A.UrutSPB  where A.NoBukti=? and A.Urut=? and A0.Tanggal<=CAST(? AS datetime)', [$noBukti, $urut, $tglFull]);
                    $xHrgRata = ($q !== null) ? self::fv($q, 'HPP') : 0.0;
                    $xRpMasuk = $xQntMasuk * $xHrgRata;
                    $this->inHppToTrs($noBukti, $urut, $xTipe, $xHrgRata);
                } elseif ($xTipe === 'RPJ') {
                    // 438-466
                    $tglYmd = $this->dt($r['tanggal'])->format('Ymd');
                    $q = $this->baca(['dbspbrjualdet', 'dbspbrjual', 'dbinvoicepldet', 'dbspbdet'], 'select isnull(D.HPP,0) HPP,Noinv from dbSPBRJualDet A WITH (NOLOCK)  left outer join dbSPBRJual A0 WITH (NOLOCK) on A0.NoBukti=A.NoBukti  left outer join dbInvoicePLDet C WITH (NOLOCK) on C.NoBukti=A.NoInv and C.Urut=A.UrutInv  left outer join dbSPBDet D WITH (NOLOCK) on D.NoBukti=C.NoSPB and D.Urut=C.UrutSPB  where A.NoBukti=? and A.Urut=? and A0.Tanggal<=CAST(? AS datetime)', [$noBukti, $urut, $tglYmd]);
                    if ($q !== null) {
                        $xHrgRata = self::fv($q, 'HPP');
                    }
                    // tanpa else: kalau tidak ketemu xHrgRata dibiarkan (452 tetap membaca QueryBrow yang kosong -> '')
                    if (self::sv($q, 'Noinv') === '-') {
                        $q3 = $this->baca('ALL', 'select nobukti,KOdebrg,case when nosat = 1 then Harga1                              when nosat = 2 then Harga2                              when nosat = 3 then Harga3 End Harga  from VwHargaRjual WITH (NOLOCK) where Nobukti=? and urut=?', [$noBukti, $urut]);
                        $xHrgRata = ($q3 !== null) ? self::fv($q3, 'Harga') : 0.0;
                    }
                    $xRpMasuk = $xQntMasuk * $xHrgRata;
                    $this->inHppToTrs($noBukti, $urut, $xTipe, $xHrgRata);
                } elseif ($xTipe === 'RPK') {
                    // 468-514
                    $tglYmd = $this->dt($r['tanggal'])->format('Ymd');
                    $qb = $this->baca(['dbrpenyerahanbhndet'], 'select * from dbRPenyerahanBhnDet WITH (NOLOCK) where NoBukti=? and Urut=?', [$noBukti, $urut]);
                    if (self::sv($qb, 'NoPenyerahanBhn') !== '') {
                        $q = $this->baca(['dbrpenyerahanbhndet', 'dbrpenyerahanbhn', 'dbpenyerahanbhndet'], 'select isnull(B.HPP,0) HPP from DBRPenyerahanBhndet A WITH (NOLOCK)  left outer join DBRPenyerahanBhn A0 WITH (NOLOCK) on A0.NoBukti=A.NoBukti  left outer join DBPenyerahanBhndet B WITH (NOLOCK) on B.NOBUKTI=A.NoPenyerahanBhn and B.Urut=A.UrutPenyerahanBhn where A.NoBukti=? and A.Urut=? and A0.Tanggal<=CAST(? AS datetime)', [$noBukti, $urut, $tglYmd]);
                        $xHrgRata = ($q !== null) ? self::fv($q, 'HPP') : 0.0;
                    } else {
                        $sortKey = $this->sortKey($r);
                        if ($xSaldo == 0) {
                            $q = $this->baca('ALL', 'select top 1 Tanggal, Prioritas, NoBukti, Urut, HPP from vwKartuStock WITH (NOLOCK)  where convert(varchar(10),Tanggal,102)+left(Prioritas+\'00000\',5)+NoBukti+right(\'00000\'+cast(Urut as varchar(5)),5)<?  and KodeBrg=? and KodeGdg=? order by Tanggal desc, Prioritas desc, NoBukti1 desc, Urut desc ', [$sortKey, $xKodeBrg, $xKodeGdg]);
                            if ($q !== null) {
                                $xRpMasuk = self::fv($q, 'HPP') * $xQntMasuk;
                                $xHrgRata = self::fv($q, 'HPP');
                            } else {
                                $q = $this->baca('ALL', 'select top 1 Tanggal, Prioritas, NoBukti, Urut, HPP from vwKartuStock WITH (NOLOCK)  where convert(varchar(10),Tanggal,102)+left(Prioritas+\'00000\',5)+NoBukti+right(\'00000\'+cast(Urut as varchar(5)),5)<?  and KodeBrg=? order by Tanggal desc, Prioritas desc, NoBukti1 desc, Urut desc ', [$sortKey, $xKodeBrg]);
                                if ($q !== null) {
                                    $xRpMasuk = self::fv($q, 'HPP') * $xQntMasuk;
                                    $xHrgRata = self::fv($q, 'HPP');
                                }
                            }
                        } else {
                            $xRpMasuk = $xQntMasuk * $xHrgRata;
                        }
                    }
                    $xRpMasuk = $xQntMasuk * $xHrgRata;
                    $this->inHppToTrs($noBukti, $urut, $xTipe, $xHrgRata);
                } elseif ($xTipe === 'ADI') {
                    // 517-615
                    $ok = false;
                    $q = $this->baca(['dbkoreksidet'], 'select isnull(Harga,0) HPP from dbKoreksiDet WITH (NOLOCK) where NoBukti=? and Urut=? and Harga<>0', [$noBukti, $urut]);
                    if ($q !== null) {
                        $xRpMasuk = self::fv($q, 'HPP') * $xQntMasuk;
                        $xHrgRata = self::fv($q, 'HPP');
                        $ok = true;
                    }

                    if (!$ok) {
                        $periode = sprintf('%04d%02d', $this->tahun, $this->bulan);
                        $q = $this->baca(['dbhpproduksistd', 'dbsettingstdcost'], 'select isnull(A.HPP,0) HPP  from dbHPProduksiStd A, dbSettingStdCost B  where A.KodeSetting=B.KodeSetting and A.KodeBrg=?  and B.BerlakuMulai<=? and B.BerlakuSampai>=? ', [$xKodeBrg, $periode, $periode]);
                        if ($q !== null) {
                            $xRpMasuk = self::fv($q, 'HPP') * $xQntMasuk;
                            $xHrgRata = self::fv($q, 'HPP');
                            $ok = true;
                        }
                    }

                    if (!$ok) {
                        $sortKey = $this->sortKey($r);
                        if ($xSaldo == 0) {
                            $q = $this->baca('ALL', 'select top 1 Tanggal, Prioritas, NoBukti, Urut, HPP from vwKartuStock WITH (NOLOCK)  where convert(varchar(10),Tanggal,102)+left(Prioritas+\'00000\',5)+NoBukti+right(\'00000\'+cast(Urut as varchar(5)),5)<?  and KodeBrg=? and Hpp>1 and KodeGdg=? order by Tanggal desc, Prioritas desc, NoBukti1 desc, Urut desc ', [$sortKey, $xKodeBrg, $xKodeGdg]);
                            if ($q !== null) {
                                $xRpMasuk = self::fv($q, 'HPP') * $xQntMasuk;
                                $xHrgRata = self::fv($q, 'HPP');
                            } else {
                                $q = $this->baca('ALL', 'select top 1 Tanggal, Prioritas, NoBukti, Urut, HPP from vwKartuStock WITH (NOLOCK)  where convert(varchar(10),Tanggal,102)+left(Prioritas+\'00000\',5)+NoBukti+right(\'00000\'+cast(Urut as varchar(5)),5)<?  and KodeBrg=? order by Tanggal desc, Prioritas desc, NoBukti1 desc, Urut desc ', [$sortKey, $xKodeBrg]);
                                if ($q !== null) {
                                    $xRpMasuk = self::fv($q, 'HPP') * $xQntMasuk;
                                    $xHrgRata = self::fv($q, 'HPP');
                                } else {
                                    $q3 = $this->baca('ALL', 'SELECT DBO.HRGOP(?,?) HPP ', [$noBukti, (string) $urut]);
                                    $xRpMasuk = self::fv($q3, 'HPP') * $xQntMasuk;
                                    $xHrgRata = self::fv($q3, 'HPP');
                                }
                            }
                        } else {
                            $q3 = $this->baca('ALL', 'SELECT DBO.HRGOP(?,?) HPP ', [$noBukti, (string) $urut]);
                            $xRpMasuk = self::fv($q3, 'HPP') * $xQntMasuk;
                            $xHrgRata = self::fv($q3, 'HPP');
                        }
                    }

                    // 591-614 (Delphi: disable ... disable -> di sini dikembalikan ke keadaan semula)
                    $this->tunda(
                        'DBKoreksiDet',
                        ['TRI_UPD_DBKOREKSIDET'],
                        implode("\n", [
            'Update DBKoreksiDet set HPP=CAST(? AS float) ',
            'where NoBukti=? and Urut=?',
        ]),
                        [$this->fl($xHrgRata), $noBukti, $urut],
                        true,
                        $this->ctx
                    );
                } elseif ($xTipe === 'TRI' || $xTipe === 'PBI') {
                    // 620-642
                    $q = $this->baca('ALL', 'select HrgSaldo from vwKartuStock WITH (NOLOCK) where NoBukti=? and KodeBrg=? and Urut=?', [$noBukti, $xKodeBrg, $urut]);
                    $xRpMasuk = self::fv($q, 'HrgSaldo');

                    // Hasil query ini hanya dipakai untuk TRI (`$q3 !== null && $xTipe === 'TRI'`); untuk PBI dilewati.
                    if ($xTipe === 'TRI') {
                        $q3 = $this->baca(['dbtransferdet', 'dbgudang'], 'select nobukti from dbtransferdet where nobukti=? and urut=? and Kodebrg=? and (GDGasal in  (select kodegdg from dbgudang where isproduksi=1 ) or GDGtujuan in (select kodegdg from dbgudang where isproduksi=1) ) ', [$noBukti, $urut, $xKodeBrg]);
                        if ($q3 !== null) {
                            $this->inHppToTrs($noBukti, $urut, $xTipe, $xHrgRata);
                        }
                    }
                } else {
                    $xRpMasuk = $hrgSaldo;   // 644
                }

                // 654-659
                $xSaldo = $xSaldo + $xQntMasuk;
                $xSaldoRp = $xSaldoRp + $xRpMasuk;
                if ($xSaldo != 0) {
                    $xHrgRata = $xSaldoRp / $xSaldo;
                } else {
                    $xHrgRata = 0.0;
                }
            } else {
                // 676-684: barang keluar
                if ($xSaldo != 0) {
                    $xHrgRata = $xSaldoRp / $xSaldo;
                } else {
                    $xHrgRata = 0.0;
                }
                $xSaldo = $xSaldo + $qntSaldo;
                $xSaldoRp = $xSaldoRp + ($qntSaldo * $xHrgRata);
            }

            // 686-704
            if (in_array($xTipe, self::TIPE_TULIS_HPP, true)) {
                $this->inHppToTrs($noBukti, $urut, $xTipe, $xHrgRata);
            }

            // 705-724: stok minus (Delphi: RoundTo(xSaldo,-4) < 0)
            // Dulu: SELECT per baris negatif + INSERT kalau belum ada. Sekarang: satu entri tertunda pada
            // baris negatif PERTAMA barang ini dengan IF NOT EXISTS di SQL (hasil sama: selama barang
            // ini diproses hanya proses ini yang menyisipkan baris IDUser ini; KodeGdg = gudang baris
            // negatif pertama itu, sama seperti dulu).
            if (!$minusSudah && round($xSaldo, 4) < 0) {
                $minusSudah = true;
                // Pengganti iUrutStockMinus (counter memori Delphi): urut berikutnya milik user ini.
                $this->tunda(
                    'TempStockMinus',
                    [],
                    'IF NOT EXISTS (select 1 from TempStockMinus where IDUser=? and KodeBrg=?) '
                    . 'insert into TempStockMinus (IDUser, Urut, JenisBahan, KodeGdg, KodeBrg, KodeBng, KodeJenis, KodeWarna) '
                    . "values (?, (select isnull(max(Urut),0)+1 from TempStockMinus where IDUser=?), '', ?, ?, '', '', '')",
                    [$this->username, $xKodeBrg, $this->username, $this->username, $xKodeGdg, $xKodeBrg],
                    false,
                    $this->ctx
                );
            }
        }

        // Akhir barang: kirim semua tulisan tertunda.
        //  - barang berikutnya sudah ada di prefetch request (siapkanKartu): flush biasa;
        //  - belum ada prefetch request: kartu stok barang berikutnya dibaca di batch yang sama
        //    (SETELAH tulisan, persis urutan lama) dan disimpan sebagai prefetch (fallback pipelining).
        if ($next !== null && isset($this->prefetch[$next])) {
            $this->flush();
        } elseif ($next !== null) {
            $rows = $this->flush($this->kartuSql(), [$this->bulan, $this->tahun, $next]);
            $this->prefetch[$next] = $rows ?? [];
        } else {
            $this->flush();
        }
        $this->ctx = '';
    }

    /**
     * Kunci urut `yyyy.MM.dd` + left(Prioritas+'00000',5) + NoBukti + right('00000'+Urut,5)
     * persis seperti Delphi (487, 548).
     *
     * vwKartuStock.Prioritas = varchar(3) (dicek via sys.columns), Urut = int, NoBukti = varchar(50),
     * NoBukti1 = varchar(50), Tanggal = datetime. Karena Prioritas varchar, `Prioritas+'00000'`
     * di SQL (dan di Delphi AsString) sama-sama penyambungan string; tidak ada penjumlahan numerik.
     */
    private function sortKey(array $r): string
    {
        $tgl = $this->dt($r['tanggal'])->format('Y.m.d');
        $prio = (string) ($r['prioritas'] ?? '');
        $nobukti = (string) ($r['nobukti'] ?? '');
        $urut = (string) ($r['urut'] ?? '');
        return $tgl . substr($prio . '00000', 0, 5) . $nobukti . substr('00000' . $urut, -5);
    }

    // =====================================================================
    //  InHPPtoTRS overload 2 (1159-1691): tulis HPP ke detail dokumen
    // =====================================================================

    private function inHppToTrs(string $noBukti, int $urut, string $tipe, float $harga): void
    {
        $h = $this->fl($harga);
        $ctx = $tipe . ' ' . $noBukti . '/' . $urut;   // penunjuk baris untuk pesan error batch

        if ($tipe === 'RPB') {
            // 1164-1188 (Delphi: disable ... disable -> dikembalikan ke keadaan semula)
            $this->tunda('dbRBelidet', ['Trg_UPD_DBRBELIdet'], implode("\n", [
            'Update dbRBelidet set HPP=CAST(? AS float) ',
            'where NoBukti=? and Urut=?',
        ]), [$h, $noBukti, $urut], true, $ctx);
        }
        if ($tipe === 'PNJ') {
            // 1189-1244: HPP=0 lalu HPP=harga, trigger ALL dimatikan sekali untuk keduanya
            $this->tunda(
                'dbSPBDet',
                ['ALL'],
                implode("\n", [
            'Update dbSPBDet   set HPP=0 ',
            'where NoBukti=? and Urut=?',
        ]) . ";\n" . implode("\n", [
            'Update dbSPBDet  set HPP=CAST(? AS float) ',
            'where NoBukti=? and Urut=?',
        ]),
                [$noBukti, $urut, $h, $noBukti, $urut],
                true,
                $ctx
            );
        }
        if ($tipe === 'RSPB') {
            // 1245-1270
            $this->tunda('DBRSPBDet', ['ALL'], implode("\n", [
            'Update DBRSPBDet set HPP=CAST(? AS float) ',
            'where NoBukti=? and Urut=?',
        ]), [$h, $noBukti, $urut], true, $ctx);
        }
        if ($tipe === 'RPJ') {
            // 1271-1296
            $this->tunda('DBSPBRJualDet', ['Trg_UPD_DBSPBRJUALdet'], implode("\n", [
            'Update DBSPBRJualDet set HPP= CAST(? AS float) ',
            'where NoBukti=? and Urut=?',
        ]), [$h, $noBukti, $urut], true, $ctx);
        }
        if ($tipe === 'ADO') {
            // 1297-1322
            $this->tunda('dbKoreksiDet', ['TRI_UPD_DBKOREKSIDET'], implode("\n", [
            'Update dbKoreksiDet set HPP=CAST(? AS float) ',
            'where NoBukti=? and Urut=?',
        ]), [$h, $noBukti, $urut], true, $ctx);
        }
        if ($tipe === 'ADI') {
            // 1323-1348
            $this->tunda('dbKoreksiDet', ['TRI_UPD_DBKOREKSIDET'], implode("\n", [
            'Update dbKoreksiDet set HPP=CAST(? AS float)  ',
            'where NoBukti=? and Urut=?',
        ]), [$h, $noBukti, $urut], true, $ctx);
        }
        if ($tipe === 'TRO' || $tipe === 'TRI') {
            // 1349-1517.
            // Statement pertama Delphi (1354-1361, HPP=0) hanya di-Prepare dan tidak pernah dieksekusi -> dilewati.
            $this->tunda(
                'dbTransferDet',
                ['TRI_UPD_DBTRANSFERDET'],
                implode("\n", [
            'Update dbTransferDet set HPP=case when (GDGAsal in (select kodegdg from dbgudang where isproduksi=1) OR GDGTUJUAN in (select kodegdg from dbgudang where isproduksi=1)) and isnull(harga,0)<>0 ',
            ' then case when ISNULL(pTERIMA,0)=0 then CAST(? AS float) else harga End else CAST(? AS float) End ',
            ' from dbtransferdet A left outer join dbtransfer B on a.nobukti=b.nobukti',
            'where a.NoBukti=? and a.Urut=?',
        ]),
                [$h, $h, $noBukti, $urut],
                true,
                $ctx
            );
            // 1469-1491 dan 1493-1516 ada DI DALAM blok TRO/TRI
            $this->tunda('DBserahsampleDet', ['ALL'], implode("\n", [
            'Update DBserahsampleDet set HPP=CAST(? AS float) ',
            'where NoBukti=? and Urut=?',
        ]), [$h, $noBukti, $urut], true, $ctx);
            $this->tunda('DBRserahsampleDet', ['ALL'], implode("\n", [
            'Update DBRserahsampleDet set HPP=CAST(? AS float) ',
            'where NoBukti=? and Urut=?',
        ]), [$h, $noBukti, $urut], true, $ctx);
        }
        if ($tipe === 'PBO' || $tipe === 'PBI') {
            // 1519-1531: ExecSQL biasa, tanpa retry
            $this->tunda('DBBPPBTDET', ['TRI_UPD_DBBPPBTDET'], implode("\n", [
            'Update DBBPPBTDET set HPP=CAST(? AS float) ',
            'where NoBukti=? and Urut=?',
        ]), [$h, $noBukti, $urut], false, $ctx);
        }
        if ($tipe === 'PMK') {
            // 1532-1580
            $this->tunda('DBPenyerahanBhndet', ['TRG_UPD_DBPenyerahanBhnDET'], implode("\n", [
            'Update DBPenyerahanBhndet set HPP=CAST(? AS float) ',
            'where NoBukti=? and Urut=?',
        ]), [$h, $noBukti, $urut], true, $ctx);
            $this->tunda('DBBebanSampleDet', ['TRG_UPD_DBBebanSampleDet'], implode("\n", [
            'Update DBBebanSampleDet set HPP=CAST(? AS float) ',
            'where NoBukti=? and Urut=?',
        ]), [$h, $noBukti, $urut], true, $ctx);
        }
        if ($tipe === 'RPK') {
            // 1582-1606
            $this->tunda('DBRPenyerahanBhndet', ['TRG_UPD_DBRPenyerahanBhnDET'], implode("\n", [
            'Update DBRPenyerahanBhndet set HPP=CAST(? AS float) ',
            'where NoBukti=? and Urut=?',
        ]), [$h, $noBukti, $urut], true, $ctx);
        }
        if ($tipe === 'UKO') {
            // 1607-1689, cabang pDariModulUbah = False (1648-1687)
            $n1 = sprintf('%.15G', $harga);   // padanan FloatToStr (15 digit signifikan)
            if (strpos($n1, 'E') !== false) {
                // FloatToStr Delphi menghasilkan bentuk eksponen (mis. 1E-05) -> CAST(@N1 as numeric) di SQL
                // gagal dan error-nya ditelan Delphi, HPP dibiarkan. Di sini update dilewati.
                return;
            }
            if (self::UKO_LOCALE_KOMA) {
                $n1 = str_replace('.', ',', $n1);
            }
            $this->tunda(
                'DBUBAHKEMASANDET',
                ['TRI_UPD_DBUBAHKEMASANDET'],
                implode("\n", [
            'Update DBUBAHKEMASANDET set HPP=CAST(Replace( case when  @N1 like  \'%.%\' then  ',
            ' left( cast (@N1 as varchar(50)),CHARINDEX(\'.\',cast (@N1 as varchar(50)) ) + 3) else @N1 end  ',
            ' ,\',\',\'.\')     as numeric(18,3))     ',
            ' from dbubahKEMASANDET A ',
            ' LEFT OUTER JOIN DBUBAHKEMASAN B ON A.NOBUKTI=B.NOBUKTI ',
            ' where A.NoBukti=? and A.Urut=?',
        ]),
                [$noBukti, $urut],
                true,
                $ctx,
                // `declare @N1 varchar(50)` pindah ke header batch flush()
                implode("\n", [
            'set @N1=? ',
            'set @N1=LEFT(@N1,12)  ',
        ]),
                [$n1]
            );
        }
    }

    // =====================================================================
    //  ProsesKemasan (1693-1820, cabang else)
    // =====================================================================

    /**
     * Hitung HPP ubah kemasan. Kedua UPDATE persis Delphi, termasuk statement 1799-1803 yang
     * target-nya (DbUbahKemasandet) tidak ada di FROM — SENGAJA dibiarkan (jangan "diperbaiki").
     * Trigger TRI_UPD_DBUBAHKEMASANDET dijaga execGuarded (di Delphi tertinggal mati oleh bug UKO).
     */
    public function kemasan(): void
    {
        $this->flushPending();
        try {
            $this->execGuarded(
                'DBUBAHKEMASANDET',
                ['TRI_UPD_DBUBAHKEMASANDET'],
                implode("\n", [
            'update DBUBAHKEMASANDET set HPP=isnull(X.NilaiHPP,0)/case when isnull(X.QntDB,0) =0 then 1 else X.QntDB  end ',
            'from DBUBAHKEMASANDET A ',
            'left outer join DBUBAHKEMASAN B on B.NOBUKTI=A.NOBUKTI ',
            'left outer join ',
            '(select A.NoBukti, SUM(B.QntCR * case when isnull(B.isi,0)=0 then 1 else B.isi end) QntCR, ',
            'SUM(B.QntDB * case when isnull(B.isi,0)=0 then 1 else B.isi end) QntDB,',
            'SUM((B.QntCR*case when isnull(B.isi,0)=0 then 1 else B.isi end )*isnull(B.HPP,0)) NilaiHPP ',
            'from DBUBAHKEMASAN A, DBUBAHKEMASANDET B ',
            'where A.NOBUKTI=B.NOBUKTI ',
            'group by A.NOBUKTI ',
            ') X on X.NOBUKTI=A.NOBUKTI and X.NOBUKTI=B.NOBUKTI ',
            'where YEAR(B.Tanggal)=? and month(B.Tanggal)=?',
            'and A.QntDB<>0 ',
        ]),
                [$this->tahun, $this->bulan]
            );
            $this->execGuarded(
                'DBUBAHKEMASANDET',
                ['TRI_UPD_DBUBAHKEMASANDET'],
                implode("\n", [
            'Update DbUbahKemasandet set Hpp=harga ',
            'from dbubahkemasan a',
            'left outer join DBUBAHKEMASAN B on B.NOBUKTI=A.NOBUKTI ',
            ' where isnull(QntDB,0)<>0 and isnull(harga,0)<>0 ',
            ' and YEAR(B.Tanggal)=? and month(B.Tanggal)=?',
        ]),
                [$this->tahun, $this->bulan]
            );
        } catch (\Throwable $e) {
            throw new \RuntimeException('Ubah kemasan: ' . $e->getMessage(), 0, $e);
        }
    }

    // =====================================================================
    //  InHPPtoTRS overload 1 (896-1157): isi dbStockBrg per barang
    // =====================================================================

    /**
     * Daftar KodebrgX untuk langkah stok (915-929), urut KodeBrg.
     * @return array<int, array{KodeBrg:string, NamaBrg:string}>
     */
    public function daftarStok(): array
    {
        $sql = implode("\n", [
            'Select distinct left(a.KodeBrg,2) KodeBrg ,a.kodebrg KodebrgX ',
            'from vwKartuStock a',
            'left outer join dbBarang b on b.KodeBrg=a.KodeBrg ',
            'where a.Tahun=? and a.Bulan=?',
        ]);
        $b = [$this->tahun, $this->bulan];
        if ($this->range) {
            $sql .= "\n" . 'and a.KodeBrg between ? and ?';
            $b[] = $this->awal;
            $b[] = $this->akhir;
        }
        $sql .= "\n" . 'order by a.KodeBrg ';

        $out = [];
        foreach ($this->rows($sql, $b) as $r) {
            $out[] = ['KodeBrg' => (string) $r['kodebrgx'], 'NamaBrg' => ''];
        }
        return $out;
    }

    /** Padanan lama per kode; sekarang tipis di atas stokBanyak(). */
    public function stokSatu(string $kodeBrg): void
    {
        $this->stokBanyak([$kodeBrg]);
    }

    /**
     * 947-1152 untuk banyak KodebrgX sekaligus (variabel Delphi xLeftKodeBrg berisi KODE LENGKAP).
     * Satu UPDATE `KodeBrg in (...)` dan satu UPDATE HrgRata per potongan (maks 500 kode) menggantikan
     * 3 statement per kode. Hasil sama: baris kode berbeda saling bebas (SaldoQnt/SaldoRp kolom
     * computed di baris yang sama; dbStockBrg tanpa trigger; vwKartuStock hanya membaca
     * QntAwal/HrgAwal dari dbStockBrg yang tidak ditulis statement-statement ini).
     *
     * @param array<int, string> $kodes
     */
    public function stokBanyak(array $kodes): void
    {
        $this->flushPending();
        $kodes = array_values($kodes);
        $t = $this->tahun;
        $bl = $this->bulan;
        foreach (array_chunk($kodes, 500) as $chunk) {
            $ph = implode(',', array_fill(0, count($chunk), '?'));
            $label = ($chunk[0] === $chunk[count($chunk) - 1]) ? (string) $chunk[0] : $chunk[0] . '..' . $chunk[count($chunk) - 1];
            try {
            // 949-1046: UPDATE (try/repeat -> retry sekali)
            $this->exec(
                implode("\n", [
            'update dbStockBrg set QntPBL=isnull(b.QntPBL,0), Qnt2PBL=isnull(b.Qnt2PBL,0), HrgPBL=isnull(b.HrgPBL,0), ',
            '  QntRPB=isnull(b.QntRPB,0), Qnt2RPB=isnull(b.Qnt2RPB,0), HrgRPB=isnull(b.HrgRPB,0), ',
            '  QntPNJ=isnull(b.QntPNJ,0), Qnt2PNJ=isnull(b.Qnt2PNJ,0), HrgPNJ=isnull(b.HrgPNJ,0), ',
            '  QntPRJ=isnull(b.QntPRJ,0), HrgPRJ=isnull(b.HrgPRJ,0), ',
            '  QntRPJ=isnull(b.QntRPJ,0), Qnt2RPJ=isnull(b.Qnt2RPJ,0), HrgRPJ=isnull(b.HrgRPJ,0), ',
            '  QntADI=isnull(b.QntADI,0), Qnt2ADI=isnull(b.Qnt2ADI,0), HrgADI=isnull(b.HrgADI,0), ',
            '  QntADO=isnull(b.QntADO,0), Qnt2ADO=isnull(b.Qnt2ADO,0), HrgADO=isnull(b.HrgADO,0), ',
            '  QntUKI=isnull(b.QntUKI,0), Qnt2UKI=isnull(b.Qnt2UKI,0), HrgUKI=isnull(b.HrgUKI,0), ',
            '  QntUKO=isnull(b.QntUKO,0), Qnt2UKO=isnull(b.Qnt2UKO,0), HrgUKO=isnull(b.HrgUKO,0), ',
            '  QntTRI=isnull(b.QntTRI,0), Qnt2TRI=isnull(b.Qnt2TRI,0), HrgTRI=isnull(b.HrgTRI,0), ',
            '  QntTRO=isnull(b.QntTRO,0), Qnt2TRO=isnull(b.Qnt2TRO,0), HrgTRO=isnull(b.HrgTRO,0), ',
            '  QntPMK=isnull(b.QntPMK,0), Qnt2PMK=isnull(b.Qnt2PMK,0), HrgPMK=isnull(b.HrgPMK,0), ',
            '  QntRPK=isnull(b.QntRPK,0), Qnt2RPK=isnull(b.Qnt2RPK,0), HrgRPK=isnull(b.HrgRPK,0), ',
            '  QntHPRD=isnull(b.QntHPRD,0), Qnt2HPRD=isnull(b.Qnt2HPRD,0), HrgHPRD=isnull(b.HrgHPRD,0), ',
            '  QntRSPB=isnull(b.QntRSPB,0), Qnt2RSPB=isnull(b.Qnt2RSPB,0), HrgRSPB=isnull(b.HrgRSPB,0), ',
            '  QntRGTC=isnull(b.QntRGTC,0), Qnt2RGTC=isnull(b.Qnt2RGTC,0), HrgRGTC=isnull(b.HrgRGTC,0) ',
            'from dbStockBrg a ',
            'left outer join ',
            '  ( ',
            '  select  Tahun, Bulan, KodeBrg, KodeGdg, ',
            '  sum(case when Tipe=\'PBL\' then QntSaldo else 0 end) QntPBL, ',
            '  sum(case when Tipe=\'PBL\' then Qnt2Saldo else 0 end) Qnt2PBL, ',
            '  sum(case when Tipe=\'PBL\' then HrgSaldo else 0 end) HrgPBL, ',
            '  sum(case when Tipe=\'RPB\' then -1*QntSaldo else 0 end) QntRPB, ',
            '  sum(case when Tipe=\'RPB\' then -1*Qnt2Saldo else 0 end) Qnt2RPB, ',
            '  sum(case when Tipe=\'RPB\' then -1*HrgSaldo else 0 end) HrgRPB, ',
            '  sum(case when Tipe=\'PNJ\' then -1*QntSaldo else 0 end) QntPNJ, ',
            '  sum(case when Tipe=\'PNJ\' then -1*Qnt2Saldo else 0 end) Qnt2PNJ, ',
            '  sum(case when Tipe=\'PNJ\' then -1*HrgSaldo else 0 end) HrgPNJ, ',
            '  sum(case when Tipe=\'PRJ\' then -1*QntSaldo else 0 end) QntPRJ, ',
            '  sum(case when Tipe=\'PRJ\' then -1*HrgSaldo else 0 end) HrgPRJ, ',
            '  sum(case when Tipe=\'RPJ\' then QntSaldo else 0 end) QntRPJ, ',
            '  sum(case when Tipe=\'RPJ\' then Qnt2Saldo else 0 end) Qnt2RPJ, ',
            '  sum(case when Tipe=\'RPJ\' then HrgSaldo else 0 end) HrgRPJ, ',
            '  sum(case when Tipe=\'ADI\' then QntSaldo else 0 end) QntADI, ',
            '  sum(case when Tipe=\'ADI\' then Qnt2Saldo else 0 end) Qnt2ADI, ',
            '  sum(case when Tipe=\'ADI\' then HrgSaldo else 0 end) HrgADI, ',
            '  sum(case when Tipe=\'ADO\' then -1*QntSaldo else 0 end) QntADO, ',
            '  sum(case when Tipe=\'ADO\' then -1*Qnt2Saldo else 0 end) Qnt2ADO, ',
            '  sum(case when Tipe=\'ADO\' then -1*HrgSaldo else 0 end) HrgADO, ',
            '  sum(case when Tipe=\'UKI\' then QntSaldo else 0 end) QntUKI, ',
            '  sum(case when Tipe=\'UKI\' then Qnt2Saldo else 0 end) Qnt2UKI, ',
            '  sum(case when Tipe=\'UKI\' then HrgSaldo else 0 end) HrgUKI, ',
            '  sum(case when Tipe=\'UKO\' then -1*QntSaldo else 0 end) QntUKO, ',
            '  sum(case when Tipe=\'UKO\' then -1*Qnt2Saldo else 0 end) Qnt2UKO, ',
            '  sum(case when Tipe=\'UKO\' then -1*HrgSaldo else 0 end) HrgUKO, ',
            '  sum(case when Tipe=\'TRI\' then QntSaldo else 0 end) QntTRI, ',
            '  sum(case when Tipe=\'TRI\' then Qnt2Saldo else 0 end) Qnt2TRI, ',
            '  sum(case when Tipe=\'TRI\' then HrgSaldo else 0 end) HrgTRI, ',
            '  sum(case when Tipe=\'TRO\' then -1*QntSaldo else 0 end) QntTRO, ',
            '  sum(case when Tipe=\'TRO\' then -1*Qnt2Saldo else 0 end) Qnt2TRO, ',
            '  sum(case when Tipe=\'TRO\' then -1*HrgSaldo else 0 end) HrgTRO, ',
            '  sum(case when Tipe=\'PMK\' then -1*QntSaldo else 0 end) QntPMK, ',
            '  sum(case when Tipe=\'PMK\' then -1*Qnt2Saldo else 0 end) Qnt2PMK, ',
            '  sum(case when Tipe=\'PMK\' then -1*HrgSaldo else 0 end) HrgPMK, ',
            '  sum(case when Tipe=\'RPK\' then QntSaldo else 0 end) QntRPK, ',
            '  sum(case when Tipe=\'RPK\' then Qnt2Saldo else 0 end) Qnt2RPK, ',
            '  sum(case when Tipe=\'RPK\' then HrgSaldo else 0 end) HrgRPK, ',
            '  sum(case when Tipe=\'HP\' then QntSaldo else 0 end) QntHPRD, ',
            '  sum(case when Tipe=\'HP\' then Qnt2Saldo else 0 end) Qnt2HPRD, ',
            '  sum(case when Tipe=\'HP\' then HrgSaldo else 0 end) HrgHPRD, ',
            '  sum(case when Tipe=\'RSPB\' then 1*QntSaldo else 0 end) QntRSPB, ',
            '  sum(case when Tipe=\'RSPB\' then 1*Qnt2Saldo else 0 end) Qnt2RSPB, ',
            '  sum(case when Tipe=\'RSPB\' then 1*HrgSaldo else 0 end) HrgRSPB, ',
            '  sum(case when Tipe=\'RGTC\' then -1*QntSaldo else 0 end) QntRGTC, ',
            '  sum(case when Tipe=\'RGTC\' then -1*Qnt2Saldo else 0 end) Qnt2RGTC, ',
            '  sum(case when Tipe=\'RGTC\' then -1*HrgSaldo else 0 end) HrgRGTC ',
            '  from 	vwKartuStock where Tahun=? and Bulan=?',
            '  and KodeBrg in (' . $ph . ')',
            '  group by Tahun, Bulan, KodeBrg, KodeGdg ',
            '  ) b on b.KodeBrg=a.KodeBrg and b.KodeGdg=a.KodeGdg and b.Tahun=a.Tahun and b.Bulan=a.Bulan ',
            'where a.Tahun=? and a.Bulan=?',
            '  and a.KodeBrg in (' . $ph . ')',
        ]),
                array_merge([$t, $bl], $chunk, [$t, $bl], $chunk),
                true
            );

            // 1050-1127: INSERT, ExecSQL biasa (tanpa retry).
            // QUIRK Delphi dipertahankan: filter terakhir `left(a.KodeBrg,2)=<kode LENGKAP>` (baris 1125,
            // varian `a.KodeBrg =` di 1126 dikomentari). Kode lengkap tidak mungkin sama dengan 2 karakter
            // pertamanya, jadi INSERT ini praktis tidak pernah menyisipkan baris (efektif mati).
            //
            // Kenapa melewatkan kode panjang itu EXACT: group by KodeBrg sama dengan kode itu, jadi
            // a.KodeBrg = kode. Perbandingan `=` SQL Server mengabaikan spasi di belakang, dan
            // left(x,2) paling banyak 2 karakter; maka left(a.KodeBrg,2)=kode hanya bisa benar kalau
            // kode (tanpa spasi belakang) <= 2 karakter. Untuk kode begitu INSERT ASLI dijalankan
            // persis seperti dulu (per kode, tanpa retry); untuk kode lebih panjang INSERT pasti
            // menyisipkan 0 baris sehingga dilewati.
            foreach ($chunk as $kodeBrg) {
                if (mb_strlen(rtrim($kodeBrg, ' '), 'UTF-8') > 2) {
                    continue;
                }
                $label = (string) $kodeBrg;
            $this->exec(
                implode("\n", [
            'insert into dbStockBrg (TAHUN, BULAN, KODEBRG, KODEGDG, QNTAWAL, Qnt2AWAL, HRGAWAL, ',
            '  QNTPBL, Qnt2PBL, HRGPBL, QNTRPB, Qnt2RPB, HRGRPB, QNTPNJ, Qnt2PNJ, HRGPNJ, QNTPRJ, HRGPRJ, QNTRPJ, Qnt2RPJ, HRGRPJ, ',
            '  QNTADI, Qnt2ADI, HRGADI, QNTADO, Qnt2ADO, HRGADO, QNTUKI, Qnt2UKI, HRGUKI, QNTUKO, Qnt2UKO, HRGUKO, ',
            '  QNTTRI, Qnt2TRI, HRGTRI, QNTTRO, Qnt2TRO, HRGTRO, ',
            '  QNTPMK, Qnt2PMK, HRGPMK, QNTRPK, Qnt2RPK, HRGRPK, QNTHPRD, Qnt2HPRD, HRGHPRD,QNTRSPB,QNT2RSPB,HRGRSPB,QNTRGTC,QNT2RGTC,HRGRGTC)',
            'select a.TAHUN, a.BULAN, a.KODEBRG, a.KODEGDG, 0 QNTAWAL, 0 Qnt2AWAL, 0 HRGAWAL, ',
            '  a.QNTPBL, a.Qnt2PBL, a.HRGPBL, a.QNTRPB, a.Qnt2RPB, a.HRGRPB, a.QNTPNJ, a.Qnt2PNJ, a.HRGPNJ, a.QntPRJ, a.HrgPRJ, a.QNTRPJ, a.Qnt2RPJ, a.HRGRPJ, ',
            '  a.QNTADI, a.Qnt2ADI, a.HRGADI, a.QNTADO, a.Qnt2ADO, a.HRGADO, a.QNTUKI, a.Qnt2UKI, a.HRGUKI, a.QNTUKO, a.Qnt2UKO, a.HRGUKO, ',
            '  a.QNTTRI, a.Qnt2TRI, a.HRGTRI, a.QNTTRO, a.Qnt2TRO, a.HRGTRO, ',
            '  a.QNTPMK, a.Qnt2PMK, a.HRGPMK, a.QNTRPK, a.Qnt2RPK, a.HRGRPK, a.QNTHPRD, a.Qnt2HPRD, a.HRGHPRD, ',
            '  a.QNTRSPB, a.Qnt2RSPB, a.HRGRSPB,a.QNTRGTC, a.Qnt2RGTC, a.HRGRGTC   ',
            'from ',
            '  ( ',
            '  select  Tahun, Bulan, KodeBrg, KodeGdg, ',
            '  sum(case when Tipe=\'PBL\' then QntSaldo else 0 end) QntPBL, ',
            '  sum(case when Tipe=\'PBL\' then Qnt2Saldo else 0 end) Qnt2PBL, ',
            '  sum(case when Tipe=\'PBL\' then HrgSaldo else 0 end) HrgPBL, ',
            '  sum(case when Tipe=\'RPB\' then -1*QntSaldo else 0 end) QntRPB, ',
            '  sum(case when Tipe=\'RPB\' then -1*Qnt2Saldo else 0 end) Qnt2RPB, ',
            '  sum(case when Tipe=\'RPB\' then -1*HrgSaldo else 0 end) HrgRPB, ',
            '  sum(case when Tipe=\'PNJ\' then -1*QntSaldo else 0 end) QntPNJ, ',
            '  sum(case when Tipe=\'PNJ\' then -1*Qnt2Saldo else 0 end) Qnt2PNJ, ',
            '  sum(case when Tipe=\'PNJ\' then -1*HrgSaldo else 0 end) HrgPNJ, ',
            '  sum(case when Tipe=\'PRJ\' then -1*QntSaldo else 0 end) QntPRJ, ',
            '  sum(case when Tipe=\'PRJ\' then -1*HrgSaldo else 0 end) HrgPRJ, ',
            '  sum(case when Tipe=\'RPJ\' then QntSaldo else 0 end) QntRPJ, ',
            '  sum(case when Tipe=\'RPJ\' then Qnt2Saldo else 0 end) Qnt2RPJ, ',
            '  sum(case when Tipe=\'RPJ\' then HrgSaldo else 0 end) HrgRPJ, ',
            '  sum(case when Tipe=\'ADI\' then QntSaldo else 0 end) QntADI, ',
            '  sum(case when Tipe=\'ADI\' then Qnt2Saldo else 0 end) Qnt2ADI, ',
            '  sum(case when Tipe=\'ADI\' then HrgSaldo else 0 end) HrgADI, ',
            '  sum(case when Tipe=\'ADO\' then -1*QntSaldo else 0 end) QntADO, ',
            '  sum(case when Tipe=\'ADO\' then -1*Qnt2Saldo else 0 end) Qnt2ADO, ',
            '  sum(case when Tipe=\'ADO\' then -1*HrgSaldo else 0 end) HrgADO, ',
            '  sum(case when Tipe=\'UKI\' then QntSaldo else 0 end) QntUKI, ',
            '  sum(case when Tipe=\'UKI\' then Qnt2Saldo else 0 end) Qnt2UKI, ',
            '  sum(case when Tipe=\'UKI\' then HrgSaldo else 0 end) HrgUKI, ',
            '  sum(case when Tipe=\'UKO\' then -1*QntSaldo else 0 end) QntUKO, ',
            '  sum(case when Tipe=\'UKO\' then -1*Qnt2Saldo else 0 end) Qnt2UKO, ',
            '  sum(case when Tipe=\'UKO\' then -1*HrgSaldo else 0 end) HrgUKO, ',
            '  sum(case when Tipe=\'TRI\' then QntSaldo else 0 end) QntTRI, ',
            '  sum(case when Tipe=\'TRI\' then Qnt2Saldo else 0 end) Qnt2TRI, ',
            '  sum(case when Tipe=\'TRI\' then HrgSaldo else 0 end) HrgTRI, ',
            '  sum(case when Tipe=\'TRO\' then -1*QntSaldo else 0 end) QntTRO, ',
            '  sum(case when Tipe=\'TRO\' then -1*Qnt2Saldo else 0 end) Qnt2TRO, ',
            '  sum(case when Tipe=\'TRO\' then -1*HrgSaldo else 0 end) HrgTRO, ',
            '  sum(case when Tipe=\'PMK\' then -1*QntSaldo else 0 end) QntPMK, ',
            '  sum(case when Tipe=\'PMK\' then -1*Qnt2Saldo else 0 end) Qnt2PMK, ',
            '  sum(case when Tipe=\'PMK\' then -1*HrgSaldo else 0 end) HrgPMK, ',
            '  sum(case when Tipe=\'RPK\' then QntSaldo else 0 end) QntRPK, ',
            '  sum(case when Tipe=\'RPK\' then Qnt2Saldo else 0 end) Qnt2RPK, ',
            '  sum(case when Tipe=\'RPK\' then HrgSaldo else 0 end) HrgRPK, ',
            '  sum(case when Tipe=\'HP\' then -1*QntSaldo else 0 end) QntHPRD, ',
            '  sum(case when Tipe=\'HP\' then -1*Qnt2Saldo else 0 end) Qnt2HPRD, ',
            '  sum(case when Tipe=\'HP\' then -1*HrgSaldo else 0 end) HrgHPRD, ',
            '  sum(case when Tipe=\'RSPB\' then 1*QntSaldo else 0 end) QntRSPB, ',
            '  sum(case when Tipe=\'RSPB\' then 1*Qnt2Saldo else 0 end) Qnt2RSPB, ',
            '  sum(case when Tipe=\'RSPB\' then 1*HrgSaldo else 0 end) HrgRSPB, ',
            '  sum(case when Tipe=\'RGTC\' then 1*QntSaldo else 0 end) QntRGTC, ',
            '  sum(case when Tipe=\'RGTC\' then 1*Qnt2Saldo else 0 end) Qnt2RGTC, ',
            '  sum(case when Tipe=\'RGTC\' then 1*HrgSaldo else 0 end) HrgRGTC ',
            '  from 	vwKartuStock where Tahun=? and Bulan=?',
            '    and KodeBrg =?',
            '  group by Tahun, Bulan, KodeBrg, KodeGdg ',
            '  ) a ',
            'left outer join dbStockBrg b on b.KodeBrg=a.KodeBrg and b.KodeGdg=a.KodeGdg and b.Tahun=a.Tahun and b.Bulan=a.Bulan ',
            'left outer join dbBarang c on c.KodeBrg=a.KodeBrg ',
            'left outer join dbGudang d on d.KodeGdg=a.KodeGdg ',
            'where a.Tahun=? and a.Bulan=?',
            '  and d.KodeGdg is not null and c.KodeBrg is not null and b.KodeBrg is null',
            '  and left(a.KodeBrg,2)=?',
        ]),
                [$t, $bl, $kodeBrg, $t, $bl, $kodeBrg],
                false
            );
            }
            $label = ($chunk[0] === $chunk[count($chunk) - 1]) ? (string) $chunk[0] : $chunk[0] . '..' . $chunk[count($chunk) - 1];

            // 1130-1151: HrgRata (try/repeat -> retry sekali)
            $this->exec(
                implode("\n", [
            'update dbStockBrg set HrgRata=case when SaldoQnt=0 then 0 else SaldoRp/SaldoQnt end ',
            'where Tahun=? and Bulan=?',
            '  and KodeBrg in (' . $ph . ')',
        ]),
                array_merge([$t, $bl], $chunk),
                true
            );
            } catch (\Throwable $e) {
                throw new \RuntimeException('Stok barang ' . $label . ': ' . $e->getMessage(), 0, $e);
            }
        }
    }

    // =====================================================================
    //  RPQNT0 (2285-2297)
    // =====================================================================

    public function rpqnt0(): void
    {
        $this->flushPending();
        $this->exec(implode("\n", [
            'UPDATE DBSTOCKBRG SET RPQNT0=CASE WHEN ISNULL(SALDOQNT,0)=0 AND ISNULL(SALDORP,0)<>0 THEN SALDORP ELSE 0 END',
            'WHERE BULAN=? AND TAHUN=?',
            ' and cast(tahun as varchar(4)) + case when len(cast(bulan as varchar(2)))=1 then \'0\' + cast(bulan as varchar(2)) else cast(bulan as varchar(2)) end >=\'202411\' ',
        ]), [$this->bulan, $this->tahun], false);
    }

    // =====================================================================
    //  ProsesAkhirBulan (1866-2103)
    // =====================================================================

    /** Bulan/tahun berikutnya (1868-1877). */
    private function bulanDepan(): array
    {
        if ($this->bulan === 12) {
            return [1, $this->tahun + 1];
        }
        return [$this->bulan + 1, $this->tahun];
    }

    /** 1880-1901: nolkan saldo awal dbStockBrg bulan depan (range bila Per Barang). */
    public function akhirResetStock(): void
    {
        $this->flushPending();
        $sql = implode("\n", [
            'Declare @Bulan int,@tahun int',
            'Select @Bulan=?,@tahun=?',
            'Update dbStockbrg set qntAwal=0, Qnt2Awal=0, hrgawal=0 ',
        ]);
        $b = [$this->bulan, $this->tahun];
        if ($this->range) {
            $sql .= "\n" . 'where Bulan=Case when @bulan=12 then 1 else @bulan+1 end and Tahun=Case when @bulan=12 then @tahun+1 else @tahun end and (kodebrg between ? and ?) ';
            $b[] = $this->awal;
            $b[] = $this->akhir;
        } else {
            $sql .= "\n" . 'where Bulan=Case when @bulan=12 then 1 else @bulan+1 end and Tahun=Case when @bulan=12 then @tahun+1 else @tahun end ';
        }
        $this->exec('SET NOCOUNT ON; ' . $sql, $b, false);
    }

    /** Query pindah-saldo stok (1920-1930) dengan tambahan opsional filter satu kode / daftar kode. */
    private function querySaldoStok($kode): array
    {
        $sql = 'SET NOCOUNT ON; ' . implode("\n", [
            'Declare @bulan int, @tahun int, @kodebrg1 varchar(25), @kodebrg2 varchar(25) ',
            'Select @bulan=?, @tahun=?, @kodebrg1=?,@kodebrg2=? ',
            'Select b.Kodebrg, c.Namabrg, b.kodegdg, b.SaldoQnt QntAwal, b.Saldo2Qnt Qnt2Awal, b.SaldoRp HrgAwal, B.HrgRata, \'BHN\' xCode',
            'from dbstockbrg b',
            'left outer join dbbarang c on c.kodebrg=b.kodebrg',
            'Where b.bulan=@bulan and b.Tahun=@tahun ',
        ]);
        if ($this->range) {
            $sql .= "\n" . 'and (b.kodebrg between @kodebrg1 and @kodebrg2 ) ';
        }
        $b = [$this->bulan, $this->tahun, $this->awal, $this->akhir];
        if (is_array($kode)) {
            // pembatas tambahan (bukan dari Delphi): daftar kode per langkah browser
            $sql .= "\nand b.Kodebrg in (" . implode(',', array_fill(0, count($kode), '?')) . ')';
            foreach ($kode as $k) {
                $b[] = $k;
            }
        } elseif ($kode !== null) {
            $sql .= "\nand b.Kodebrg=?";
            $b[] = $kode;
        }
        $sql .= "\n" . 'order by B.KodeBrg';
        return $this->rows($sql, $b);
    }

    /**
     * KodeBrg (+NamaBrg) yang akan dipindah saldonya (distinct dari query 1920-1936), urut KodeBrg.
     * @return array<int, array{KodeBrg:string, NamaBrg:string}>
     */
    public function daftarAkhirStock(): array
    {
        $out = [];
        $seen = [];
        foreach ($this->querySaldoStok(null) as $r) {
            $k = (string) $r['kodebrg'];
            if (isset($seen[$k])) {
                continue;
            }
            $seen[$k] = true;
            $out[] = ['KodeBrg' => $k, 'NamaBrg' => (string) ($r['namabrg'] ?? '')];
        }
        return $out;
    }

    /** Padanan lama per kode; sekarang tipis di atas akhirStockBanyak(). */
    public function akhirStockKode(string $kodeBrg): void
    {
        $this->akhirStockBanyak([$kodeBrg]);
    }

    /**
     * Pindah saldo akhir bulan ini -> saldo awal bulan depan untuk banyak kode (1946-1990).
     * Delphi: DataBersyarat(exists) lalu UPDATE atau INSERT; di sini satu query baca untuk semua
     * kode, lalu blok IF EXISTS ... UPDATE ELSE INSERT per baris (kode x gudang) dikirim
     * maks 200 baris per batch (urutan & binding per baris sama dengan dulu, tanpa retry).
     * Aman digabung: baca membaca saldo bulan INI, tulis mengisi bulan DEPAN.
     *
     * @param array<int, string> $kodes
     */
    public function akhirStockBanyak(array $kodes): void
    {
        $this->flushPending();
        [$xBulan, $xTahun] = $this->bulanDepan();
        $kodes = array_values($kodes);
        foreach (array_chunk($kodes, 500) as $chunk) {
            try {
                $rows = $this->querySaldoStok($chunk);
            } catch (\Throwable $e) {
                throw new \RuntimeException('Pindah saldo stok ' . $chunk[0] . '..' . $chunk[count($chunk) - 1] . ': ' . $e->getMessage(), 0, $e);
            }
            foreach (array_chunk($rows, 200) as $grup) {
                $head = 'SET NOCOUNT ON; ' . implode("\n", [
            'Declare @Kodebrg varchar(25),@Kodegdg varchar(15),@kodeLokasi Varchar(15),',
            '        @QntAwal numeric(18,2), @Qnt2Awal numeric(18,2), @HrgAwal numeric(18,2),@Bulan int,@Tahun int, @hrgRata numeric(18,2)',
        ]) . "\nDECLARE @e nvarchar(4000), @i int;\nSET @i=0;\nBEGIN TRY\n";
                $sql = $head;
                $b = [];
                foreach ($grup as $i => $r) {
                    $sql .= 'SET @i=' . ($i + 1) . ";\n"
                        . 'Select @kodebrg=?,@Kodegdg=?, @QntAwal=CAST(? AS float),@Qnt2Awal=CAST(? AS float), @hrgAwal=CAST(? AS float),@bulan=?,@Tahun=?, @HrgRata=CAST(? AS float)' . "\n"
                        . 'IF EXISTS (Select Kodebrg from dbstockbrg Where Kodebrg=@Kodebrg and Kodegdg=@Kodegdg and Bulan=@Bulan and Tahun=@Tahun)' . "\n"
                        . "BEGIN\n" . implode("\n", [
            'Update dbstockbrg set QntAwal=@Qntawal,Qnt2Awal=@Qnt2Awal, HrgAwal=@HrgAwal, HrgRata=@hrgRata',
            'Where Kodebrg=@Kodebrg and Kodegdg=@Kodegdg and Bulan=@Bulan and Tahun=@tahun',
        ]) . "\nEND\nELSE\nBEGIN\n"
                        . implode("\n", [
            'Insert into dbStockbrg(Kodebrg,Kodegdg,Bulan,Tahun,QntAwal,Qnt2Awal,HrgAwal, HrgRata)',
            'Values(@Kodebrg,@Kodegdg,@Bulan,@Tahun,@QntAwal,@Qnt2Awal,@HrgAwal,@HrgRata)',
        ]) . "\nEND;\n";
                    array_push(
                        $b,
                        (string) $r['kodebrg'],
                        (string) $r['kodegdg'],
                        $this->fl((float) ($r['qntawal'] ?? 0)),
                        $this->fl((float) ($r['qnt2awal'] ?? 0)),
                        $this->fl((float) ($r['hrgawal'] ?? 0)),
                        $xBulan,
                        $xTahun,
                        $this->fl((float) ($r['hrgrata'] ?? 0))
                    );
                }
                $sql .= "END TRY\nBEGIN CATCH\nSET @e = ERROR_MESSAGE();\nRAISERROR('#%d|%s', 16, 1, @i, @e);\nEND CATCH;\n";
                try {
                    $this->exec($sql, $b, false);
                } catch (\Throwable $e) {
                    throw new \RuntimeException('Pindah saldo stok ' . $this->kodeBaris($e, $grup, $chunk) . ': ' . $this->pesanBaris($e), 0, $e);
                }
            }
        }
    }

    /** Dari pesan '#i|...' ambil kode baris ke-i ($grup[i-1]['kodebrg']); kalau tak terbaca: rentang $chunk. */
    private function kodeBaris(\Throwable $e, array $grup, array $chunk): string
    {
        if (preg_match('/#(\d+)\|/', $e->getMessage(), $m) && isset($grup[(int) $m[1] - 1])) {
            return (string) $grup[(int) $m[1] - 1]['kodebrg'];
        }
        return $chunk[0] . '..' . $chunk[count($chunk) - 1];
    }

    /** Pesan error tanpa awalan PDO bila berformat '#i|pesan'. */
    private function pesanBaris(\Throwable $e): string
    {
        return preg_match('/#\d+\|(.*)$/s', $e->getMessage(), $m) ? trim($m[1]) : $e->getMessage();
    }

    /** 2007-2028: nolkan saldo awal dbStockWIP bulan depan. */
    public function akhirResetWip(): void
    {
        $this->flushPending();
        $sql = implode("\n", [
            'Declare @Bulan int,@tahun int',
            'Select @Bulan=?,@tahun=?',
            'Update dbStockWIP set qntAwal=0, Qnt2Awal=0, hrgawal=0 ',
        ]);
        $b = [$this->bulan, $this->tahun];
        if ($this->range) {
            $sql .= "\n" . 'where Bulan=Case when @bulan=12 then 1 else @bulan+1 end and Tahun=Case when @bulan=12 then @tahun+1 else @tahun end and (kodebrg between ? and ?) ';
            $b[] = $this->awal;
            $b[] = $this->akhir;
        } else {
            $sql .= "\n" . 'where Bulan=Case when @bulan=12 then 1 else @bulan+1 end and Tahun=Case when @bulan=12 then @tahun+1 else @tahun end ';
        }
        $this->exec('SET NOCOUNT ON; ' . $sql, $b, false);
    }

    /** Query pindah-saldo WIP (2031-2043) dengan tambahan opsional filter satu kode / daftar kode. */
    private function querySaldoWip($kode): array
    {
        $sql = 'SET NOCOUNT ON; ' . implode("\n", [
            'Declare @bulan int, @tahun int, @kodebrg1 varchar(25), @kodebrg2 varchar(25) ',
            'Select @bulan=?, @tahun=?, @kodebrg1=?,@kodebrg2=? ',
            'Select b.Kodebrg, c.Namabrg, b.kodePrs, b.NoSPK, b.QntAkhir QntAwal, b.Qnt2Akhir Qnt2Awal, b.HrgAkhir HrgAwal, 0.00 HrgRata, \'WIP\' xCode',
            'from dbstockWIP b',
            'left outer join dbbarang c on c.kodebrg=b.kodebrg',
            'left outer join (select max(KodePrs) KodePrs from dbProses) P on P.KodePrs=b.KodePrs ',
            'Where b.bulan=@bulan and b.Tahun=@tahun ',
        ]) . "\n" . 'and P.KodePrs is null ';
        if ($this->range) {
            $sql .= "\n" . 'and (b.kodebrg between @kodebrg1 and @kodebrg2 ) ';
        }
        $b = [$this->bulan, $this->tahun, $this->awal, $this->akhir];
        if (is_array($kode)) {
            $sql .= "\nand b.Kodebrg in (" . implode(',', array_fill(0, count($kode), '?')) . ')';
            foreach ($kode as $k) {
                $b[] = $k;
            }
        } elseif ($kode !== null) {
            $sql .= "\nand b.Kodebrg=?";
            $b[] = $kode;
        }
        $sql .= "\n" . 'order by B.KodeBrg';
        return $this->rows($sql, $b);
    }

    /**
     * KodeBrg (+NamaBrg) WIP yang akan dipindah saldonya.
     * @return array<int, array{KodeBrg:string, NamaBrg:string}>
     */
    public function daftarAkhirWip(): array
    {
        $out = [];
        $seen = [];
        foreach ($this->querySaldoWip(null) as $r) {
            $k = (string) $r['kodebrg'];
            if (isset($seen[$k])) {
                continue;
            }
            $seen[$k] = true;
            $out[] = ['KodeBrg' => $k, 'NamaBrg' => (string) ($r['namabrg'] ?? '')];
        }
        return $out;
    }

    /** Padanan lama per kode; sekarang tipis di atas akhirWipBanyak(). */
    public function akhirWipKode(string $kodeBrg): void
    {
        $this->akhirWipBanyak([$kodeBrg]);
    }

    /**
     * 2059-2101 untuk banyak kode: IF EXISTS UPDATE ELSE INSERT dbStockWIP bulan depan
     * (satu baca, lalu maks 200 baris per batch; tanpa retry seperti dulu).
     *
     * @param array<int, string> $kodes
     */
    public function akhirWipBanyak(array $kodes): void
    {
        $this->flushPending();
        [$xBulan, $xTahun] = $this->bulanDepan();
        $kodes = array_values($kodes);
        foreach (array_chunk($kodes, 500) as $chunk) {
            try {
                $rows = $this->querySaldoWip($chunk);
            } catch (\Throwable $e) {
                throw new \RuntimeException('Pindah saldo WIP ' . $chunk[0] . '..' . $chunk[count($chunk) - 1] . ': ' . $e->getMessage(), 0, $e);
            }
            foreach (array_chunk($rows, 200) as $grup) {
                $sql = 'SET NOCOUNT ON; ' . implode("\n", [
            'Declare @Kodebrg varchar(25),@KodePrs varchar(15),@NoSPK Varchar(30),',
            '        @QntAwal numeric(18,2), @Qnt2Awal numeric(18,2), @HrgAwal numeric(18,2),@Bulan int,@Tahun int, @hrgRata numeric(18,2)',
        ]) . "\nDECLARE @e nvarchar(4000), @i int;\nSET @i=0;\nBEGIN TRY\n";
                $b = [];
                foreach ($grup as $i => $r) {
                    $sql .= 'SET @i=' . ($i + 1) . ";\n"
                        . 'Select @kodebrg=?,@KodePrs=?, @QntAwal=CAST(? AS float),@Qnt2Awal=CAST(? AS float), @hrgAwal=CAST(? AS float),@bulan=?,@Tahun=?, @NoSPK=? ' . "\n"
                        . 'IF EXISTS (Select Kodebrg from dbstockWIP Where Kodebrg=@Kodebrg and KodePrs=@KodePrs and Bulan=@Bulan and Tahun=@Tahun and NoSPK=@NoSPK)' . "\n"
                        . "BEGIN\n" . implode("\n", [
            'Update dbstockWIP set QntAwal=@Qntawal,Qnt2Awal=@Qnt2Awal, HrgAwal=@HrgAwal',
            'Where Kodebrg=@Kodebrg and KodePrs=@KodePrs and NoSPK=@NoSPK and Bulan=@Bulan and Tahun=@tahun',
        ]) . "\nEND\nELSE\nBEGIN\n"
                        . implode("\n", [
            'Insert into dbStockWIP(Kodebrg,KodePrs, NoSPK, Bulan,Tahun,QntAwal,Qnt2Awal,HrgAwal)',
            'Values(@Kodebrg,@KodePrs, @NoSPK, @Bulan,@Tahun,@QntAwal,@Qnt2Awal,@HrgAwal)',
        ]) . "\nEND;\n";
                    array_push(
                        $b,
                        (string) $r['kodebrg'],
                        (string) $r['kodeprs'],
                        $this->fl((float) ($r['qntawal'] ?? 0)),
                        $this->fl((float) ($r['qnt2awal'] ?? 0)),
                        $this->fl((float) ($r['hrgawal'] ?? 0)),
                        $xBulan,
                        $xTahun,
                        (string) $r['nospk']
                    );
                }
                $sql .= "END TRY\nBEGIN CATCH\nSET @e = ERROR_MESSAGE();\nRAISERROR('#%d|%s', 16, 1, @i, @e);\nEND CATCH;\n";
                try {
                    $this->exec($sql, $b, false);
                } catch (\Throwable $e) {
                    throw new \RuntimeException('Pindah saldo WIP ' . $this->kodeBaris($e, $grup, $chunk) . ': ' . $this->pesanBaris($e), 0, $e);
                }
            }
        }
    }

    // =====================================================================
    //  Perbaikan per barang (2306-2422)
    // =====================================================================

    /**
     * 2312-2321: isi DBTEMPBRGX lewat SP_TEMPFIXBRG lalu ambil daftar barang.
     * @return array<int, array{KodeBrg:string, NamaBrg:string}>
     */
    public function daftarFixBrg(): array
    {
        $this->exec('SET NOCOUNT ON; ' . ' EXEC SP_TEMPFIXBRG ? ,?', [$this->bulan, $this->tahun], false);
        $out = [];
        foreach ($this->rows('SELECT KODEBRG FROM DBTEMPBRGX group by KODEBRG Order by KODEBRG') as $r) {
            $out[] = ['KodeBrg' => (string) $r['kodebrg'], 'NamaBrg' => ''];
        }
        return $out;
    }

    /** Proses ulang satu barang hasil SP_TEMPFIXBRG (2327-2418); range = kode itu sendiri. */
    public function fixKode(string $kode): void
    {
        $this->flushPending();
        $this->muatTrigger();   // satu kali per request; instance dalam memakai salinannya
        $in = new self($this->bulan, $this->tahun, 'per', $kode, $kode, $this->username);
        $in->trgCache = $this->trgCache;
        $in->trgLoaded = $this->trgLoaded;

        if ($in->periodeTerkunci()) {
            return;   // 2347
        }

        try {
            // 2333-2336 (quirk dipertahankan: hapus TempStockMinus milik user setiap kode) + reset HRG
            // (2352-2365) digabung jadi satu batch, urutan sama, keduanya tanpa retry.
            [$sqlHrg, $bHrg] = $in->resetHrgSql();
            $in->exec(
                "SET NOCOUNT ON;\nDECLARE @e nvarchar(4000);\nBEGIN TRY\n"
                . "delete TempStockMinus where IDUser=?;\n" . $sqlHrg . ";\n"
                . "END TRY\nBEGIN CATCH\nSET @e = ERROR_MESSAGE();\nRAISERROR('%s', 16, 1, @e);\nRETURN;\nEND CATCH;",
                array_merge([$this->username], $bHrg),
                false
            );
            $in->resetKemasanDet(true);       // 2368-2395 (dengan retry)

            // 2397-2417: urutan persis Delphi
            $in->passBahan(1);
            $in->kemasan();                   // kemasan selalu tanpa filter (seluruh bulan)
            $in->passBahan(2);
            $in->passBahan(2);
            $in->kemasan();
            $in->passBahan(1);
            $in->stokBanyak(array_column($in->daftarStok(), 'KodeBrg'));
        } catch (\Throwable $e) {
            throw new \RuntimeException('Perbaikan barang ' . $kode . ': ' . $e->getMessage(), 0, $e);
        }
    }

    /** ProsesBahan untuk satu pass penuh (semua barang pada daftarBahan($ke)). */
    private function passBahan(int $ke): void
    {
        $daftar = $this->daftarBahan($ke);
        $this->siapkanKartu(array_column($daftar, 'KodeBrg'));
        foreach ($daftar as $i => $b) {
            // kode berikutnya -> kartu stoknya dibaca di batch tulis terakhir barang ini (pipelining)
            $this->bahanSatu($b['KodeBrg'], isset($daftar[$i + 1]) ? $daftar[$i + 1]['KodeBrg'] : null);
        }
    }

    // =====================================================================
    //  Daftar Stock Minus + tombol Cek Stock Minus (2575-2639)
    // =====================================================================

    /**
     * @param string $sumber 'proses' = baris milik user (IDUser=?); 'cek' = IDUser is null
     *                       (SP_AkhirS menyisipkan tanpa IDUser)
     * @return array<int, array{KodeGdg:string, KodeBrg:string, Urut:int}>
     */
    public function daftarStockMinus(string $sumber): array
    {
        if ($sumber === 'cek') {
            $rows = $this->rows('select KodeGdg, KodeBrg, Urut from TempStockMinus where IDUser is null order by Urut, KodeBrg');
        } else {
            $rows = $this->rows('select KodeGdg, KodeBrg, Urut from TempStockMinus where IDUser=? order by Urut, KodeBrg', [$this->username]);
        }
        $out = [];
        foreach ($rows as $r) {
            $out[] = ['KodeGdg' => (string) $r['kodegdg'], 'KodeBrg' => (string) $r['kodebrg'], 'Urut' => (int) $r['urut']];
        }
        return $out;
    }

    /**
     * Button1Click awal: `Delete TempStockMinus` (SEMUA baris, seperti Delphi) lalu jumlah hari
     * bulan itu dan daftar gudang (kecuali GTC).
     * @return array{hari:int, gudang:array<int,string>}
     */
    public function cekMinusMulai(): array
    {
        $this->db()->statement('Delete TempStockMinus');
        $hari = (int) date('t', mktime(0, 0, 0, $this->bulan, 1, $this->tahun));
        $gudang = [];
        foreach ($this->rows('select KodeGDG from DBgudang where kodegdg <>\'GTC\' ') as $r) {
            $gudang[] = (string) $r['kodegdg'];
        }
        return ['hari' => $hari, 'gudang' => $gudang];
    }

    /** exec SP_AkhirS 1,<tanggal>,<gudang> untuk setiap gudang pada hari ke-$hari (2606-2631). */
    public function cekMinusHari(int $hari, array $gudang): void
    {
        $tgl = sprintf('%04d%02d%02d', $this->tahun, $this->bulan, $hari);
        foreach ($gudang as $g) {
            try {
                // parameter EXEC tidak boleh ekspresi -> tanggal di-CAST lewat variabel
                $this->exec(
                    'SET NOCOUNT ON; DECLARE @t datetime; SET @t = CAST(? AS datetime); exec SP_AkhirS 1,@t,?',
                    [$tgl, (string) $g],
                    false
                );
            } catch (\Throwable $e) {
                throw new \RuntimeException("Cek stock minus {$tgl} gudang {$g}: " . $e->getMessage(), 0, $e);
            }
        }
    }
}

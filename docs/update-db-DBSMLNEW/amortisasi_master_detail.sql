-- =============================================================
-- Amortisasi: rincian COA per master amortisasi (template) dan riwayat bulan
-- Jalankan SETELAH amortisasi_master.sql.
--
-- - Memindahkan COA + nominal dari header DBMASTERAMORTISASI ke tabel detail
--   DBMASTERAMORTISASIDET (satu master bisa banyak baris, Urut 1..n).
-- - Bulan yang sudah diproses sekarang disimpan di DBMASTERAMORTISASIEKS
--   + DBMASTERAMORTISASIEKSDET:
--     Status 1 = Tereksekusi, 2 = Batal.
-- - Tabel lama DBMASTERAMORTISASIDET (Kode, Tanggal, Status) akan di-drop
--   jika belum memiliki kolom Urut (struktur lama).
-- - Aman dijalankan ulang (idempotent).
-- =============================================================

IF OBJECT_ID('DBMASTERAMORTISASIDET','U') IS NOT NULL AND COL_LENGTH('DBMASTERAMORTISASIDET','Urut') IS NULL
BEGIN
    DROP TABLE DBMASTERAMORTISASIDET;
END
GO

-- Rincian COA per master (template), Urut 1..n
IF OBJECT_ID('DBMASTERAMORTISASIDET','U') IS NULL
BEGIN
    CREATE TABLE DBMASTERAMORTISASIDET (
        Kode        varchar(10)   NOT NULL,
        Urut        int           NOT NULL,
        coadebet    varchar(20)   NOT NULL,
        NilaiDebet  numeric(18,2) NOT NULL,
        coakredit   varchar(20)   NOT NULL,
        NilaiKredit numeric(18,2) NOT NULL,
        Keterangan  varchar(50)   NULL,
        CONSTRAINT PK_DBMASTERAMORTISASIDET PRIMARY KEY (Kode, Urut)
    );
END
GO

-- Pindahkan COA header lama ke baris Urut 1 (hanya jika kolom header masih ada)
IF COL_LENGTH('DBMASTERAMORTISASI','coadebet') IS NOT NULL
BEGIN
    EXEC('INSERT INTO DBMASTERAMORTISASIDET (Kode, Urut, coadebet, NilaiDebet, coakredit, NilaiKredit, Keterangan)
          SELECT Kode, 1, coadebet, ISNULL(NilaiDebet,0), coakredit, ISNULL(NilaiKredit,0), NULL
          FROM DBMASTERAMORTISASI
          WHERE ISNULL(coadebet,'''') <> '''' AND ISNULL(coakredit,'''') <> ''''
            AND NOT EXISTS (SELECT 1 FROM DBMASTERAMORTISASIDET d WHERE d.Kode = DBMASTERAMORTISASI.Kode)');
END
GO

-- Hapus kolom COA + nominal dari header
IF COL_LENGTH('DBMASTERAMORTISASI','coadebet') IS NOT NULL
    ALTER TABLE DBMASTERAMORTISASI DROP COLUMN coadebet;
IF COL_LENGTH('DBMASTERAMORTISASI','NilaiDebet') IS NOT NULL
    ALTER TABLE DBMASTERAMORTISASI DROP COLUMN NilaiDebet;
IF COL_LENGTH('DBMASTERAMORTISASI','coakredit') IS NOT NULL
    ALTER TABLE DBMASTERAMORTISASI DROP COLUMN coakredit;
IF COL_LENGTH('DBMASTERAMORTISASI','NilaiKredit') IS NOT NULL
    ALTER TABLE DBMASTERAMORTISASI DROP COLUMN NilaiKredit;
GO

-- Bulan master yang sudah diproses. Status 1 = Tereksekusi, 2 = Batal
IF OBJECT_ID('DBMASTERAMORTISASIEKS','U') IS NULL
BEGIN
    CREATE TABLE DBMASTERAMORTISASIEKS (
        Kode    varchar(10) NOT NULL,
        Tanggal datetime    NOT NULL,
        Status  int         NOT NULL,  -- 1 = Tereksekusi, 2 = Batal
        CONSTRAINT PK_DBMASTERAMORTISASIEKS PRIMARY KEY (Kode, Tanggal)
    );
END
GO

-- Salinan rincian COA + nominal yang dipakai pada bulan tersebut
IF OBJECT_ID('DBMASTERAMORTISASIEKSDET','U') IS NULL
BEGIN
    CREATE TABLE DBMASTERAMORTISASIEKSDET (
        Kode        varchar(10)   NOT NULL,
        Tanggal     datetime      NOT NULL,
        Urut        int           NOT NULL,
        coadebet    varchar(20)   NOT NULL,
        NilaiDebet  numeric(18,2) NOT NULL,
        coakredit   varchar(20)   NOT NULL,
        NilaiKredit numeric(18,2) NOT NULL,
        Keterangan  varchar(50)   NULL,
        CONSTRAINT PK_DBMASTERAMORTISASIEKSDET PRIMARY KEY (Kode, Tanggal, Urut)
    );
END
GO

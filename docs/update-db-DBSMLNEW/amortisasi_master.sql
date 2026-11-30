-- =============================================================
-- Amortisasi: master amortisasi bulanan dan riwayatnya
-- Untuk tab "Master Amortisasi" di halaman Amortisasi (AmortisasiController).
--
-- - DBMASTERAMORTISASI = master amortisasi bulanan: nilai default per bulan,
--   satu COA debet + satu COA kredit, masing-masing dengan nominalnya.
-- - DBMASTERAMORTISASINONAKTIF = riwayat nonaktif. TglAktif NULL = masih nonaktif.
--   Bulan dengan tanggal TglNonaktif <= tanggal < TglAktif tidak ditampilkan di Jadwal.
-- - DBMASTERAMORTISASIDET = hanya bulan yang sudah tereksekusi (Status 1) atau
--   batal (Status 2), beserta COA + nominal yang dipakai bulan itu.
--   Bulan yang belum diproses TIDAK disimpan (dihitung saat halaman dibuka).
-- - Aman dijalankan ulang (idempotent).
-- - Wajib dijalankan sebelum memakai tab Master Amortisasi.
-- =============================================================

IF OBJECT_ID('DBMASTERAMORTISASI','U') IS NULL
BEGIN
    CREATE TABLE DBMASTERAMORTISASI (
        Kode        varchar(10)   NOT NULL PRIMARY KEY,
        Keterangan  varchar(50)   NULL,
        TanggalAwal datetime      NOT NULL,
        coadebet    varchar(20)   NULL,
        NilaiDebet  numeric(18,2) NULL,
        coakredit   varchar(20)   NULL,
        NilaiKredit numeric(18,2) NULL
    );
END

IF OBJECT_ID('DBMASTERAMORTISASINONAKTIF','U') IS NULL
BEGIN
    CREATE TABLE DBMASTERAMORTISASINONAKTIF (
        Kode         varchar(10) NOT NULL,
        TglNonaktif  datetime    NOT NULL,
        TglAktif     datetime    NULL     -- TglAktif NULL = masih nonaktif
    );
END

IF OBJECT_ID('DBMASTERAMORTISASIDET','U') IS NULL
BEGIN
    CREATE TABLE DBMASTERAMORTISASIDET (
        Kode        varchar(10)   NOT NULL,
        Tanggal     datetime      NOT NULL,
        coadebet    varchar(20)   NULL,
        NilaiDebet  numeric(18,2) NULL,
        coakredit   varchar(20)   NULL,
        NilaiKredit numeric(18,2) NULL,
        Status      int           NOT NULL,  -- 1 = Tereksekusi, 2 = Batal
        PRIMARY KEY (Kode, Tanggal)
    );
END

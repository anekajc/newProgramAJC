-- =============================================================
-- Amortisasi: rincian COA per master dan rincian salinan eksekusi
-- diubah ke bentuk memorial.
-- Jalankan SETELAH amortisasi_master_detail.sql.
--
-- Setiap baris rincian berubah ke bentuk memorial:
--   Devisi, Valas, Kurs, Jumlah, JumlahRp, KetDetail.
--   Kolom Jumlah menggantikan NilaiDebet / NilaiKredit.
--   Baris lama dimigrasi ke IDR dengan kurs 1 (Jumlah = JumlahRp = NilaiDebet).
--   Kolom Keterangan dilebarkan menjadi varchar(200).
--
-- CATATAN: jika tabel dbdevisi kosong, Devisi akan tetap NULL dan langkah
-- ALTER COLUMN ... NOT NULL akan gagal. Pastikan dbdevisi memiliki minimal
-- satu baris (saat ini sudah ada '01').
--
-- Aman dijalankan ulang (idempotent).
-- =============================================================

-- ---------------------------------------------------------------
-- DBMASTERAMORTISASIDET
-- ---------------------------------------------------------------

-- 1. Tambah kolom baru (nullable dulu)
IF COL_LENGTH('DBMASTERAMORTISASIDET','Devisi') IS NULL
    ALTER TABLE DBMASTERAMORTISASIDET ADD Devisi varchar(15) NULL;
IF COL_LENGTH('DBMASTERAMORTISASIDET','Valas') IS NULL
    ALTER TABLE DBMASTERAMORTISASIDET ADD Valas varchar(15) NULL;
IF COL_LENGTH('DBMASTERAMORTISASIDET','Kurs') IS NULL
    ALTER TABLE DBMASTERAMORTISASIDET ADD Kurs numeric(18,4) NULL;
IF COL_LENGTH('DBMASTERAMORTISASIDET','Jumlah') IS NULL
    ALTER TABLE DBMASTERAMORTISASIDET ADD Jumlah numeric(18,2) NULL;
IF COL_LENGTH('DBMASTERAMORTISASIDET','JumlahRp') IS NULL
    ALTER TABLE DBMASTERAMORTISASIDET ADD JumlahRp numeric(18,2) NULL;
IF COL_LENGTH('DBMASTERAMORTISASIDET','KetDetail') IS NULL
    ALTER TABLE DBMASTERAMORTISASIDET ADD KetDetail varchar(200) NULL;
GO

-- 2. Migrasi data lama ke IDR, kurs 1 (dinamis: kolom NilaiDebet bisa sudah hilang)
IF COL_LENGTH('DBMASTERAMORTISASIDET','NilaiDebet') IS NOT NULL
BEGIN
    EXEC('UPDATE DBMASTERAMORTISASIDET
          SET Jumlah = NilaiDebet, JumlahRp = NilaiDebet, Valas = ''IDR'', Kurs = 1,
              Devisi = (SELECT MIN(Devisi) FROM dbdevisi)
          WHERE Jumlah IS NULL');
END
GO

-- 3. Jadikan NOT NULL (hanya jika masih nullable)
IF EXISTS (SELECT 1 FROM sys.columns WHERE object_id = OBJECT_ID('DBMASTERAMORTISASIDET') AND name = 'Devisi' AND is_nullable = 1)
    ALTER TABLE DBMASTERAMORTISASIDET ALTER COLUMN Devisi varchar(15) NOT NULL;
IF EXISTS (SELECT 1 FROM sys.columns WHERE object_id = OBJECT_ID('DBMASTERAMORTISASIDET') AND name = 'Valas' AND is_nullable = 1)
    ALTER TABLE DBMASTERAMORTISASIDET ALTER COLUMN Valas varchar(15) NOT NULL;
IF EXISTS (SELECT 1 FROM sys.columns WHERE object_id = OBJECT_ID('DBMASTERAMORTISASIDET') AND name = 'Kurs' AND is_nullable = 1)
    ALTER TABLE DBMASTERAMORTISASIDET ALTER COLUMN Kurs numeric(18,4) NOT NULL;
IF EXISTS (SELECT 1 FROM sys.columns WHERE object_id = OBJECT_ID('DBMASTERAMORTISASIDET') AND name = 'Jumlah' AND is_nullable = 1)
    ALTER TABLE DBMASTERAMORTISASIDET ALTER COLUMN Jumlah numeric(18,2) NOT NULL;
IF EXISTS (SELECT 1 FROM sys.columns WHERE object_id = OBJECT_ID('DBMASTERAMORTISASIDET') AND name = 'JumlahRp' AND is_nullable = 1)
    ALTER TABLE DBMASTERAMORTISASIDET ALTER COLUMN JumlahRp numeric(18,2) NOT NULL;
GO

-- 4. Lebarkan Keterangan menjadi varchar(200)
IF COL_LENGTH('DBMASTERAMORTISASIDET','Keterangan') < 200
    ALTER TABLE DBMASTERAMORTISASIDET ALTER COLUMN Keterangan varchar(200) NULL;
GO

-- 5. Hapus kolom lama
IF COL_LENGTH('DBMASTERAMORTISASIDET','NilaiDebet') IS NOT NULL
    ALTER TABLE DBMASTERAMORTISASIDET DROP COLUMN NilaiDebet;
IF COL_LENGTH('DBMASTERAMORTISASIDET','NilaiKredit') IS NOT NULL
    ALTER TABLE DBMASTERAMORTISASIDET DROP COLUMN NilaiKredit;
GO

-- ---------------------------------------------------------------
-- DBMASTERAMORTISASIEKSDET
-- ---------------------------------------------------------------

-- 1. Tambah kolom baru (nullable dulu)
IF COL_LENGTH('DBMASTERAMORTISASIEKSDET','Devisi') IS NULL
    ALTER TABLE DBMASTERAMORTISASIEKSDET ADD Devisi varchar(15) NULL;
IF COL_LENGTH('DBMASTERAMORTISASIEKSDET','Valas') IS NULL
    ALTER TABLE DBMASTERAMORTISASIEKSDET ADD Valas varchar(15) NULL;
IF COL_LENGTH('DBMASTERAMORTISASIEKSDET','Kurs') IS NULL
    ALTER TABLE DBMASTERAMORTISASIEKSDET ADD Kurs numeric(18,4) NULL;
IF COL_LENGTH('DBMASTERAMORTISASIEKSDET','Jumlah') IS NULL
    ALTER TABLE DBMASTERAMORTISASIEKSDET ADD Jumlah numeric(18,2) NULL;
IF COL_LENGTH('DBMASTERAMORTISASIEKSDET','JumlahRp') IS NULL
    ALTER TABLE DBMASTERAMORTISASIEKSDET ADD JumlahRp numeric(18,2) NULL;
IF COL_LENGTH('DBMASTERAMORTISASIEKSDET','KetDetail') IS NULL
    ALTER TABLE DBMASTERAMORTISASIEKSDET ADD KetDetail varchar(200) NULL;
GO

-- 2. Migrasi data lama ke IDR, kurs 1 (dinamis: kolom NilaiDebet bisa sudah hilang)
IF COL_LENGTH('DBMASTERAMORTISASIEKSDET','NilaiDebet') IS NOT NULL
BEGIN
    EXEC('UPDATE DBMASTERAMORTISASIEKSDET
          SET Jumlah = NilaiDebet, JumlahRp = NilaiDebet, Valas = ''IDR'', Kurs = 1,
              Devisi = (SELECT MIN(Devisi) FROM dbdevisi)
          WHERE Jumlah IS NULL');
END
GO

-- 3. Jadikan NOT NULL (hanya jika masih nullable)
IF EXISTS (SELECT 1 FROM sys.columns WHERE object_id = OBJECT_ID('DBMASTERAMORTISASIEKSDET') AND name = 'Devisi' AND is_nullable = 1)
    ALTER TABLE DBMASTERAMORTISASIEKSDET ALTER COLUMN Devisi varchar(15) NOT NULL;
IF EXISTS (SELECT 1 FROM sys.columns WHERE object_id = OBJECT_ID('DBMASTERAMORTISASIEKSDET') AND name = 'Valas' AND is_nullable = 1)
    ALTER TABLE DBMASTERAMORTISASIEKSDET ALTER COLUMN Valas varchar(15) NOT NULL;
IF EXISTS (SELECT 1 FROM sys.columns WHERE object_id = OBJECT_ID('DBMASTERAMORTISASIEKSDET') AND name = 'Kurs' AND is_nullable = 1)
    ALTER TABLE DBMASTERAMORTISASIEKSDET ALTER COLUMN Kurs numeric(18,4) NOT NULL;
IF EXISTS (SELECT 1 FROM sys.columns WHERE object_id = OBJECT_ID('DBMASTERAMORTISASIEKSDET') AND name = 'Jumlah' AND is_nullable = 1)
    ALTER TABLE DBMASTERAMORTISASIEKSDET ALTER COLUMN Jumlah numeric(18,2) NOT NULL;
IF EXISTS (SELECT 1 FROM sys.columns WHERE object_id = OBJECT_ID('DBMASTERAMORTISASIEKSDET') AND name = 'JumlahRp' AND is_nullable = 1)
    ALTER TABLE DBMASTERAMORTISASIEKSDET ALTER COLUMN JumlahRp numeric(18,2) NOT NULL;
GO

-- 4. Lebarkan Keterangan menjadi varchar(200)
IF COL_LENGTH('DBMASTERAMORTISASIEKSDET','Keterangan') < 200
    ALTER TABLE DBMASTERAMORTISASIEKSDET ALTER COLUMN Keterangan varchar(200) NULL;
GO

-- 5. Hapus kolom lama
IF COL_LENGTH('DBMASTERAMORTISASIEKSDET','NilaiDebet') IS NOT NULL
    ALTER TABLE DBMASTERAMORTISASIEKSDET DROP COLUMN NilaiDebet;
IF COL_LENGTH('DBMASTERAMORTISASIEKSDET','NilaiKredit') IS NOT NULL
    ALTER TABLE DBMASTERAMORTISASIEKSDET DROP COLUMN NilaiKredit;
GO

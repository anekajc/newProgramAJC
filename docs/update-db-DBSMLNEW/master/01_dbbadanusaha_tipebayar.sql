/* =====================================================================
   01 - Master Badan Usaha (PT, CV, UD, ...) + PPh21/PPh23, dan kolom
        Pembayaran (TipeBayar) di master customer.
   Diambil dari newSML (docs/update-db-DBSMLBARU/master/24, 27, 29),
   disesuaikan ke struktur menu DBSMLNEW.

   Untuk menu : Master > Supplier & Customer > Badan Usaha
                (/masterbadanusaha, MasterBadanUsahaController).
                Dropdown "Bentuk Usaha" di Master Customer, Supplier, dan
                Ekspedisi diambil dari tabel ini; PPh21/PPh23 terisi otomatis
                (dikunci) dari sini.
   Isi        : 1. Tabel DBBADANUSAHA (KodeUsaha, PPH21, PPH23) + CHECK:
                   minimal salah satu PPh > 0, KodeUsaha wajib berisi huruf/angka.
                2. Data awal: PT/CV = PPh23 2, PD/UD/TOKO/BAPAK/IBU/EXP = 2.5
                   (sama dengan logika lama changePph23()).
                3. Kolom DBCUSTSUPP.TipeBayar (0 = Tunai/CBD, 1 = Kredit),
                   backfill: customer dengan HARI > 0 -> Kredit.
                4. Menu DBMENUWEB 010309 "Badan Usaha" di group 0103
                   (Supplier & Customer), ACCESS 1003015.
                5. Hak akses DBFLMENUWEB: semua user dapat baris, akses penuh
                   hanya SA dan SYAIDI; user lain 0 (atur lewat Berkas > Pemakai).
   Tidak diubah: data lama DBCUSTSUPP (USAHA/NPPH22/NPPH23). Data yang USAHA-nya
                tidak ada di master (mis. 'KOP', kosong, '-') wajib dipilih ulang
                saat di-edit ('PT.' / 'CV.' otomatis dicocokkan ke 'PT' / 'CV').
   Sifat      : HANYA MENAMBAH. Aman dijalankan ulang.
   ===================================================================== */
USE DBSMLNEW;
GO
SET NOCOUNT ON;
SET XACT_ABORT ON;
GO
IF OBJECT_ID('dbo.DBBADANUSAHA') IS NULL
CREATE TABLE dbo.DBBADANUSAHA (
  KodeUsaha varchar(20) NOT NULL,
  PPH21 numeric(18,2) NOT NULL CONSTRAINT DF_DBBADANUSAHA_PPH21 DEFAULT 0,
  PPH23 numeric(18,2) NOT NULL CONSTRAINT DF_DBBADANUSAHA_PPH23 DEFAULT 0,
  CONSTRAINT PK_DBBADANUSAHA PRIMARY KEY (KodeUsaha),
  CONSTRAINT CK_DBBADANUSAHA_PPH CHECK (PPH21 > 0 OR PPH23 > 0),
  CONSTRAINT CK_DBBADANUSAHA_KODE CHECK (KodeUsaha LIKE '%[A-Za-z0-9]%')
);
GO
IF COL_LENGTH('dbo.DBCUSTSUPP', 'TipeBayar') IS NULL
BEGIN
  ALTER TABLE dbo.DBCUSTSUPP ADD TipeBayar tinyint NOT NULL
    CONSTRAINT DF_DBCUSTSUPP_TipeBayar DEFAULT 0;

  EXEC('UPDATE dbo.DBCUSTSUPP SET TipeBayar = 1 WHERE JENIS = 1 AND ISNULL(HARI, 0) > 0');
END
GO
BEGIN TRAN;

-- 2. Data awal
INSERT INTO dbo.DBBADANUSAHA (KodeUsaha, PPH21, PPH23)
SELECT v.KodeUsaha, v.PPH21, v.PPH23
FROM (VALUES
  ('PT', 0, 2), ('CV', 0, 2), ('PD', 0, 2.5), ('UD', 0, 2.5), ('TOKO', 0, 2.5),
  ('BAPAK', 0, 2.5), ('IBU', 0, 2.5), ('EXP', 0, 2.5)
) v (KodeUsaha, PPH21, PPH23)
WHERE NOT EXISTS (SELECT 1 FROM dbo.DBBADANUSAHA b WHERE b.KodeUsaha = v.KodeUsaha);

-- 4. Menu sidebar web
IF NOT EXISTS (SELECT 1 FROM dbo.DBMENUWEB WHERE KODEMENU = '010309')
INSERT INTO dbo.DBMENUWEB (KODEMENU, Keterangan, L0, ACCESS, OL, TipeTrans, HeaderMenu, href, icon, color)
VALUES ('010309', 'Badan Usaha', 2, 1003015, 0, '', 2, 'masterbadanusaha', NULL, NULL);

-- 5. Hak akses: SA & SYAIDI penuh, user lain 0
INSERT INTO dbo.DBFLMENUWEB (USERID, L1, HASACCESS, ISTAMBAH, ISKOREKSI, ISHAPUS, ISCETAK, ISEXPORT,
  IsOtorisasi1, IsOtorisasi2, IsOtorisasi3, IsOtorisasi4, IsOtorisasi5, TIPE, IsBatal, pembatalan)
SELECT u.USERID, '010309', x.a, x.a, x.a, x.a, x.a, x.a, 0, 0, 0, 0, 0, 'STK', 0, NULL
FROM (SELECT DISTINCT USERID FROM dbo.DBFLMENUWEB) u
CROSS APPLY (SELECT CAST(CASE WHEN u.USERID IN ('SA', 'SYAIDI') THEN 1 ELSE 0 END AS bit) a) x
WHERE NOT EXISTS (SELECT 1 FROM dbo.DBFLMENUWEB d WHERE d.USERID = u.USERID AND d.L1 = '010309');

COMMIT;
GO

-- Cek hasil
SELECT * FROM dbo.DBBADANUSAHA ORDER BY KodeUsaha;
SELECT KODEMENU, Keterangan, ACCESS, href FROM dbo.DBMENUWEB WHERE KODEMENU = '010309';
SELECT USERID, HASACCESS FROM dbo.DBFLMENUWEB WHERE L1 = '010309';
SELECT TipeBayar, COUNT(*) AS Jml FROM dbo.DBCUSTSUPP WHERE JENIS = 1 GROUP BY TipeBayar;
GO

/* ---- ROLLBACK ----
DELETE FROM dbo.DBFLMENUWEB WHERE L1 = '010309';
DELETE FROM dbo.DBMENUWEB   WHERE KODEMENU = '010309';
DROP TABLE dbo.DBBADANUSAHA;
ALTER TABLE dbo.DBCUSTSUPP DROP CONSTRAINT DF_DBCUSTSUPP_TipeBayar;
ALTER TABLE dbo.DBCUSTSUPP DROP COLUMN TipeBayar;
*/

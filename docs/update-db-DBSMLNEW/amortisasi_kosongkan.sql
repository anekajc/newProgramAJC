-- =============================================================
-- Amortisasi: KOSONGKAN SEMUA DATA
-- Untuk halaman Amortisasi (AmortisasiController).
--
-- PERINGATAN: script ini MENGHAPUS SELURUH data amortisasi (Daftar
-- dan Master beserta riwayat eksekusi / nonaktifnya) dan TIDAK BISA
-- DIBATALKAN setelah COMMIT. Backup database dulu bila ragu.
--
-- Tujuan: penomoran Kode kembali mulai dari AM00001 / MA00001.
-- - Memakai DELETE (bukan TRUNCATE) supaya tidak terhalang foreign key.
-- - Anak dihapus lebih dulu, baru induknya.
-- - Satu transaksi: gagal di tengah jalan = tidak ada yang terhapus.
-- - Struktur tabel tidak diubah.
-- =============================================================

SET XACT_ABORT ON;

BEGIN TRAN;

    -- Master Amortisasi
    DELETE FROM DBMASTERAMORTISASIEKSDET;
    DELETE FROM DBMASTERAMORTISASIEKS;
    DELETE FROM DBMASTERAMORTISASINONAKTIF;
    DELETE FROM DBMASTERAMORTISASIDET;
    DELETE FROM DBMASTERAMORTISASI;

    -- Daftar Amortisasi
    DELETE FROM DBAMORTISASIDET;
    DELETE FROM DBAMORTISASI;

COMMIT TRAN;

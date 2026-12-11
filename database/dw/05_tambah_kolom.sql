-- =====================================================================
-- 05_tambah_kolom.sql
-- Menambahkan kolom ukuran baru (poin 7) ke data warehouse yang SUDAH ADA.
--   fact_lowongan : jumlah_pelamar, jumlah_terisi
--   fact_upah     : lama_hari
--
-- Kapan dijalankan?
--   Sekali saja, setelah git pull versi yang berisi perubahan ini,
--   lalu lanjutkan dengan: php artisan dw:refresh
--
-- Aman dijalankan berulang: kolom yang sudah ada akan dilewati.
-- =====================================================================

USE dw_bursa_kerja;

-- fact_lowongan.jumlah_pelamar
SET @sql = IF(
    (SELECT COUNT(*) FROM information_schema.COLUMNS
      WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'fact_lowongan'
        AND COLUMN_NAME = 'jumlah_pelamar') = 0,
    'ALTER TABLE fact_lowongan ADD COLUMN jumlah_pelamar INT NOT NULL DEFAULT 0',
    'SELECT ''jumlah_pelamar sudah ada'' AS info');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- fact_lowongan.jumlah_terisi
SET @sql = IF(
    (SELECT COUNT(*) FROM information_schema.COLUMNS
      WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'fact_lowongan'
        AND COLUMN_NAME = 'jumlah_terisi') = 0,
    'ALTER TABLE fact_lowongan ADD COLUMN jumlah_terisi INT NOT NULL DEFAULT 0',
    'SELECT ''jumlah_terisi sudah ada'' AS info');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- fact_upah.lama_hari
SET @sql = IF(
    (SELECT COUNT(*) FROM information_schema.COLUMNS
      WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'fact_upah'
        AND COLUMN_NAME = 'lama_hari') = 0,
    'ALTER TABLE fact_upah ADD COLUMN lama_hari INT NULL',
    'SELECT ''lama_hari sudah ada'' AS info');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

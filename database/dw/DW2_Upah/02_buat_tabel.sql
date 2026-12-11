-- =====================================================================
-- DW 2 - UPAH | 02_buat_tabel.sql
-- dim_keahlian dan dim_waktu = dimensi bersama (struktur sama dengan DW 1 dan DW 3).
-- Upah = pekerjaan.upah, yaitu nominal PER ORANG (sudah dikonfirmasi tim).
-- Waktu = lamaran.tanggal_selesai (tanggal status lamaran berubah jadi 'selesai').
-- Prasyarat: kolom lamaran.tanggal_selesai sudah ada (jalankan php artisan migrate).
-- =====================================================================
CREATE DATABASE IF NOT EXISTS dw_bursa_kerja
    DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE dw_bursa_kerja;

CREATE TABLE IF NOT EXISTS dim_keahlian (
    keahlian_key   INT          NOT NULL AUTO_INCREMENT,
    id_keahlian    INT          NOT NULL,
    nama_keahlian  VARCHAR(100) NOT NULL,
    PRIMARY KEY (keahlian_key),
    UNIQUE KEY uq_dim_keahlian_sumber (id_keahlian)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS dim_waktu (
    waktu_key   INT         NOT NULL,
    tanggal     DATE        NOT NULL,
    tahun       SMALLINT    NOT NULL,
    kuartal     TINYINT     NOT NULL,
    bulan       TINYINT     NOT NULL,
    nama_bulan  VARCHAR(12) NOT NULL,
    hari        TINYINT     NOT NULL,
    nama_hari   VARCHAR(10) NOT NULL,
    PRIMARY KEY (waktu_key),
    UNIQUE KEY uq_dim_waktu_tanggal (tanggal)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS dim_pencari_kerja (
    pencari_key  INT          NOT NULL AUTO_INCREMENT,
    id_pencari   INT          NOT NULL,
    nama         VARCHAR(100) NOT NULL,
    alamat       VARCHAR(255) NULL,
    PRIMARY KEY (pencari_key),
    UNIQUE KEY uq_dim_pencari_sumber (id_pencari)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS dim_pemberi_kerja (
    pemberi_key  INT          NOT NULL AUTO_INCREMENT,
    id_pemberi   INT          NOT NULL,
    nama         VARCHAR(100) NOT NULL,
    alamat       VARCHAR(255) NULL,
    PRIMARY KEY (pemberi_key),
    UNIQUE KEY uq_dim_pemberi_sumber (id_pemberi)
) ENGINE=InnoDB;

-- Struktur fakta berubah (ada waktu_key dan kolom upah), jadi dibuat ulang.
-- Aman: fakta diisi ulang seluruhnya oleh 03_etl.sql.
DROP TABLE IF EXISTS fact_upah;
CREATE TABLE fact_upah (
    upah_key      INT NOT NULL AUTO_INCREMENT,
    id_lamaran    INT NOT NULL,                      -- ID sumber (unik sesuai grain)
    id_pekerjaan  INT NOT NULL,                      -- degenerate dimension
    waktu_key     INT NOT NULL,                      -- dari lamaran.tanggal_selesai
    keahlian_key  INT NOT NULL,
    pencari_key   INT NOT NULL,
    pemberi_key   INT NOT NULL,
    jumlah_lamaran_selesai INT NOT NULL DEFAULT 1,
    upah          DECIMAL(15,2) NOT NULL,            -- upah per orang (pekerjaan.upah)
    PRIMARY KEY (upah_key),
    UNIQUE KEY uq_fact_upah_sumber (id_lamaran),
    CONSTRAINT fk_upah_waktu    FOREIGN KEY (waktu_key)    REFERENCES dim_waktu (waktu_key),
    CONSTRAINT fk_upah_keahlian FOREIGN KEY (keahlian_key) REFERENCES dim_keahlian (keahlian_key),
    CONSTRAINT fk_upah_pencari  FOREIGN KEY (pencari_key)  REFERENCES dim_pencari_kerja (pencari_key),
    CONSTRAINT fk_upah_pemberi  FOREIGN KEY (pemberi_key)  REFERENCES dim_pemberi_kerja (pemberi_key)
) ENGINE=InnoDB;

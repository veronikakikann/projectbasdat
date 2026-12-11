-- =====================================================================
-- DW 1 - LOWONGAN | 02_buat_tabel.sql
-- Membuat dim_keahlian, dim_lokasi, dim_waktu, dan fact_lowongan.
-- dim_keahlian dan dim_waktu adalah DIMENSI BERSAMA (DW 2 dan DW 3 memakai
-- struktur yang sama persis; CREATE TABLE IF NOT EXISTS aman dijalankan ulang).
-- =====================================================================
CREATE DATABASE IF NOT EXISTS dw_bursa_kerja
    DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE dw_bursa_kerja;

-- Dimensi bersama ------------------------------------------------------
CREATE TABLE IF NOT EXISTS dim_keahlian (
    keahlian_key   INT          NOT NULL AUTO_INCREMENT,
    id_keahlian    INT          NOT NULL,              -- ID sumber
    nama_keahlian  VARCHAR(100) NOT NULL,
    PRIMARY KEY (keahlian_key),
    UNIQUE KEY uq_dim_keahlian_sumber (id_keahlian)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS dim_waktu (
    waktu_key   INT         NOT NULL,                  -- format yyyymmdd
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

-- Dimensi khusus DW 1 --------------------------------------------------
CREATE TABLE IF NOT EXISTS dim_lokasi (
    lokasi_key   INT          NOT NULL AUTO_INCREMENT,
    nama_lokasi  VARCHAR(255) NOT NULL,                -- nilai pekerjaan.lokasi
    PRIMARY KEY (lokasi_key),
    UNIQUE KEY uq_dim_lokasi_nama (nama_lokasi)
) ENGINE=InnoDB;

-- Fakta ---------------------------------------------------------------
CREATE TABLE IF NOT EXISTS fact_lowongan (
    lowongan_key     INT NOT NULL AUTO_INCREMENT,
    id_pekerjaan     INT NOT NULL,                     -- ID sumber (unik sesuai grain)
    keahlian_key     INT NOT NULL,
    lokasi_key       INT NOT NULL,
    waktu_key        INT NOT NULL,                     -- dari tanggal_posting
    jumlah_lowongan  INT NOT NULL DEFAULT 1,
    jumlah_pekerja   INT NOT NULL,
    PRIMARY KEY (lowongan_key),
    UNIQUE KEY uq_fact_lowongan_sumber (id_pekerjaan),
    CONSTRAINT fk_lowongan_keahlian FOREIGN KEY (keahlian_key) REFERENCES dim_keahlian (keahlian_key),
    CONSTRAINT fk_lowongan_lokasi   FOREIGN KEY (lokasi_key)   REFERENCES dim_lokasi (lokasi_key),
    CONSTRAINT fk_lowongan_waktu    FOREIGN KEY (waktu_key)    REFERENCES dim_waktu (waktu_key)
) ENGINE=InnoDB;

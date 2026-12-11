-- =====================================================================
-- DW 3 - RATING | 02_buat_tabel.sql
-- dim_keahlian dan dim_waktu = dimensi bersama (struktur sama dengan DW 1).
-- dim_user dipakai DUA KALI di fakta (role-playing): pemberi dan penerima rating.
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

CREATE TABLE IF NOT EXISTS dim_arah_rating (
    arah_key              INT          NOT NULL AUTO_INCREMENT,
    arah_rating           VARCHAR(30)  NOT NULL,       -- nilai rating.arah_rating
    role_pemberi_rating   VARCHAR(20)  NOT NULL,
    role_penerima_rating  VARCHAR(20)  NOT NULL,
    deskripsi             VARCHAR(100) NOT NULL,
    PRIMARY KEY (arah_key),
    UNIQUE KEY uq_dim_arah_sumber (arah_rating)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS dim_user (
    user_key   INT          NOT NULL AUTO_INCREMENT,
    role       VARCHAR(20)  NOT NULL,                  -- 'pemberi_kerja' / 'pencari_kerja'
    id_sumber  INT          NOT NULL,                  -- id_pemberi atau id_pencari
    nama       VARCHAR(100) NOT NULL,
    PRIMARY KEY (user_key),
    UNIQUE KEY uq_dim_user_sumber (role, id_sumber)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS fact_rating (
    rating_key          INT NOT NULL AUTO_INCREMENT,
    id_rating           INT NOT NULL,                  -- ID sumber (unik sesuai grain)
    id_lamaran          INT NOT NULL,                  -- degenerate dimension
    waktu_key           INT NOT NULL,                  -- dari tanggal_rating
    keahlian_key        INT NOT NULL,
    arah_key            INT NOT NULL,
    pemberi_user_key    INT NOT NULL,
    penerima_user_key   INT NOT NULL,
    skor                TINYINT NOT NULL,
    jumlah_rating       INT NOT NULL DEFAULT 1,
    PRIMARY KEY (rating_key),
    UNIQUE KEY uq_fact_rating_sumber (id_rating),
    CONSTRAINT fk_rating_waktu    FOREIGN KEY (waktu_key)         REFERENCES dim_waktu (waktu_key),
    CONSTRAINT fk_rating_keahlian FOREIGN KEY (keahlian_key)      REFERENCES dim_keahlian (keahlian_key),
    CONSTRAINT fk_rating_arah     FOREIGN KEY (arah_key)          REFERENCES dim_arah_rating (arah_key),
    CONSTRAINT fk_rating_pemberi  FOREIGN KEY (pemberi_user_key)  REFERENCES dim_user (user_key),
    CONSTRAINT fk_rating_penerima FOREIGN KEY (penerima_user_key) REFERENCES dim_user (user_key)
) ENGINE=InnoDB;

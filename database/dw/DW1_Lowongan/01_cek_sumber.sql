-- =====================================================================
-- DW 1 - LOWONGAN | 01_cek_sumber.sql
-- Tujuan: mengecek data sumber (db_bursa_kerja) sebelum dibuat DW.
-- Grain fakta nanti: 1 baris per lowongan (= 1 baris tabel pekerjaan).
-- =====================================================================
USE db_bursa_kerja;

-- 1. Ukuran data sumber.
--    Satu baris hasil = ringkasan seluruh tabel pekerjaan.
SELECT COUNT(*)                     AS jumlah_lowongan,
       COUNT(DISTINCT lokasi)       AS lokasi_unik,
       COUNT(DISTINCT id_keahlian)  AS keahlian_unik,
       SUM(jumlah_pekerja)          AS total_kebutuhan_pekerja,
       MIN(tanggal_posting)         AS posting_pertama,
       MAX(tanggal_posting)         AS posting_terakhir
FROM pekerjaan;

-- 2. Contoh data.
--    Satu baris hasil = SATU lowongan beserta keahlian, lokasi, jumlah pekerja
--    yang dibutuhkan, dan tanggal posting. Inilah calon satu baris fact_lowongan.
SELECT p.id_pekerjaan, p.id_keahlian, k.nama_keahlian, p.lokasi,
       p.jumlah_pekerja, p.tanggal_posting
FROM pekerjaan p
LEFT JOIN keahlian k ON k.id_keahlian = p.id_keahlian
ORDER BY p.id_pekerjaan
LIMIT 10;

-- 3. Cek kualitas data (semua angka idealnya 0).
--    Satu baris hasil = jumlah masalah per jenis pada seluruh lowongan.
SELECT SUM(p.lokasi IS NULL OR TRIM(p.lokasi) = '')            AS lokasi_kosong,
       SUM(p.tanggal_posting IS NULL)                          AS tanggal_posting_kosong,
       SUM(p.jumlah_pekerja IS NULL OR p.jumlah_pekerja < 1)   AS jumlah_pekerja_tidak_valid,
       SUM(p.id_keahlian IS NULL)                              AS keahlian_kosong,
       SUM(p.id_keahlian IS NOT NULL AND k.id_keahlian IS NULL) AS keahlian_tidak_ditemukan
FROM pekerjaan p
LEFT JOIN keahlian k ON k.id_keahlian = p.id_keahlian;

-- 4. Nilai lokasi yang ada (calon isi dim_lokasi).
--    Satu baris hasil = satu nilai lokasi dan jumlah lowongannya.
--    CATATAN: lokasi berisi alamat jalan, bukan kecamatan, jadi dim_lokasi
--    awalnya berisi satu baris per alamat. Pengelompokan ke kecamatan/kota
--    bisa ditambahkan nanti jika sumbernya tersedia.
SELECT lokasi, COUNT(*) AS jumlah_lowongan
FROM pekerjaan
GROUP BY lokasi
ORDER BY jumlah_lowongan DESC, lokasi;

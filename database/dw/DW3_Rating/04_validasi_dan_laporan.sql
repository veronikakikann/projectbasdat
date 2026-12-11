-- =====================================================================
-- DW 3 - RATING | 04_validasi_dan_laporan.sql
-- =====================================================================
USE dw_bursa_kerja;

-- A. VALIDASI ---------------------------------------------------------
-- A1. Jumlah baris fakta vs jumlah rating sumber (selisih harus 0).
SELECT (SELECT COUNT(*) FROM db_bursa_kerja.rating) AS baris_sumber,
       (SELECT COUNT(*) FROM fact_rating)           AS baris_fakta,
       (SELECT COUNT(*) FROM db_bursa_kerja.rating)
     - (SELECT COUNT(*) FROM fact_rating)           AS selisih;

-- A2. Total skor harus sama (memastikan nilai tidak berubah saat ETL).
SELECT (SELECT SUM(skor) FROM db_bursa_kerja.rating) AS total_skor_sumber,
       (SELECT SUM(skor) FROM fact_rating)           AS total_skor_fakta;

-- A3. id_rating ganda di fakta (hasil harus kosong).
SELECT id_rating, COUNT(*) AS jumlah
FROM fact_rating GROUP BY id_rating HAVING COUNT(*) > 1;

-- A4. Rating sumber yang gagal masuk fakta (hasil harus kosong).
SELECT r.id_rating, r.id_lamaran, r.arah_rating, r.pemberi_rating, r.penerima_rating
FROM db_bursa_kerja.rating r
LEFT JOIN fact_rating f ON f.id_rating = r.id_rating
WHERE f.id_rating IS NULL;

-- B. LAPORAN UTAMA ----------------------------------------------------
-- Pertanyaan: bagaimana rata-rata skor dan jumlah rating berdasarkan keahlian
-- dan arah rating?
-- Cara baca: tiap baris = satu kombinasi keahlian x arah rating. jumlah_rating
-- adalah banyaknya rating, rata_rata_skor dihitung di sini (AVG skor), bukan
-- disimpan di fakta. Rata-rata dari jumlah rating sedikit kurang meyakinkan,
-- jadi baca bersama jumlah_rating.
SELECT dk.nama_keahlian,
       da.deskripsi                AS arah_rating,
       SUM(f.jumlah_rating)        AS jumlah_rating,
       ROUND(AVG(f.skor), 2)       AS rata_rata_skor
FROM fact_rating f
JOIN dim_keahlian    dk ON dk.keahlian_key = f.keahlian_key
JOIN dim_arah_rating da ON da.arah_key     = f.arah_key
GROUP BY dk.nama_keahlian, da.deskripsi
ORDER BY dk.nama_keahlian, da.deskripsi;

-- Variasi (opsional) per PENERIMA rating: 10 penerima dengan rata-rata tertinggi
-- (minimal 3 rating agar tidak bias oleh 1-2 data).
SELECT u.role, u.nama,
       SUM(f.jumlah_rating)  AS jumlah_rating,
       ROUND(AVG(f.skor), 2) AS rata_rata_skor
FROM fact_rating f
JOIN dim_user u ON u.user_key = f.penerima_user_key
GROUP BY u.user_key, u.role, u.nama
HAVING SUM(f.jumlah_rating) >= 3
ORDER BY rata_rata_skor DESC, jumlah_rating DESC
LIMIT 10;

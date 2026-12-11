-- =====================================================================
-- DW 3 - RATING | 01_cek_sumber.sql
-- Grain fakta nanti: 1 baris per rating (= 1 baris tabel rating).
-- =====================================================================
USE db_bursa_kerja;

-- 1. Ukuran data dan sebaran arah rating.
--    Satu baris hasil = satu arah_rating.
SELECT arah_rating, COUNT(*) AS jumlah_rating, ROUND(AVG(skor), 2) AS rata_skor,
       MIN(skor) AS skor_min, MAX(skor) AS skor_maks
FROM rating
GROUP BY arah_rating;

-- 2. Contoh data lengkap dengan jalur ke keahlian dan peran pemberi/penerima.
--    Satu baris hasil = SATU rating: siapa memberi ke siapa, skor, pada lamaran/
--    pekerjaan/keahlian apa, dan kapan. Ini calon satu baris fact_rating.
SELECT r.id_rating, r.id_lamaran, k.nama_keahlian, r.arah_rating,
       r.pemberi_rating, r.penerima_rating, r.skor, r.tanggal_rating
FROM rating r
JOIN lamaran   l ON l.id_lamaran   = r.id_lamaran
JOIN pekerjaan p ON p.id_pekerjaan = l.id_pekerjaan
JOIN keahlian  k ON k.id_keahlian  = p.id_keahlian
ORDER BY r.id_rating
LIMIT 10;

-- 3. Cek kualitas (idealnya semua 0).
SELECT SUM(l.id_lamaran IS NULL)                         AS rating_tanpa_lamaran,
       SUM(l.id_lamaran IS NOT NULL AND p.id_pekerjaan IS NULL) AS lamaran_tanpa_pekerjaan,
       SUM(p.id_pekerjaan IS NOT NULL AND k.id_keahlian IS NULL) AS pekerjaan_tanpa_keahlian,
       SUM(r.skor IS NULL OR r.skor NOT BETWEEN 1 AND 5) AS skor_tidak_valid,
       SUM(r.tanggal_rating IS NULL)                     AS tanggal_kosong
FROM rating r
LEFT JOIN lamaran   l ON l.id_lamaran   = r.id_lamaran
LEFT JOIN pekerjaan p ON p.id_pekerjaan = l.id_pekerjaan
LEFT JOIN keahlian  k ON k.id_keahlian  = p.id_keahlian;

-- 4. Cek identitas user: ID pemberi dan pencari bisa SAMA (mis. id 5 ada di dua tabel),
--    jadi identitas di dim_user = role + ID sumber. Query ini memastikan setiap
--    pemberi_rating / penerima_rating ditemukan di tabel sesuai rolenya (idealnya 0).
--    pemberi_ke_pekerja : pemberi_rating = pemberi_kerja, penerima_rating = pencari_kerja
--    pekerja_ke_pemberi : pemberi_rating = pencari_kerja, penerima_rating = pemberi_kerja
SELECT SUM(CASE WHEN r.arah_rating = 'pemberi_ke_pekerja' THEN mp.id_pemberi IS NULL
                ELSE cp.id_pencari IS NULL END) AS pemberi_rating_tidak_ditemukan,
       SUM(CASE WHEN r.arah_rating = 'pemberi_ke_pekerja' THEN cn.id_pencari IS NULL
                ELSE mn.id_pemberi IS NULL END) AS penerima_rating_tidak_ditemukan
FROM rating r
LEFT JOIN pemberi_kerja mp ON mp.id_pemberi = r.pemberi_rating
LEFT JOIN pencari_kerja cp ON cp.id_pencari = r.pemberi_rating
LEFT JOIN pencari_kerja cn ON cn.id_pencari = r.penerima_rating
LEFT JOIN pemberi_kerja mn ON mn.id_pemberi = r.penerima_rating;

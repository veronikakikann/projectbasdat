-- =====================================================================
-- DW 1 - LOWONGAN | 04_validasi_dan_laporan.sql
-- =====================================================================
USE dw_bursa_kerja;

-- A. VALIDASI ---------------------------------------------------------
-- A1. Jumlah baris fakta harus sama dengan jumlah pekerjaan di sumber (selisih = 0).
SELECT (SELECT COUNT(*) FROM db_bursa_kerja.pekerjaan) AS baris_sumber,
       (SELECT COUNT(*) FROM fact_lowongan)            AS baris_fakta,
       (SELECT COUNT(*) FROM db_bursa_kerja.pekerjaan)
     - (SELECT COUNT(*) FROM fact_lowongan)            AS selisih;

-- A2. Tidak boleh ada id_pekerjaan ganda di fakta (hasil harus kosong).
SELECT id_pekerjaan, COUNT(*) AS jumlah
FROM fact_lowongan GROUP BY id_pekerjaan HAVING COUNT(*) > 1;

-- A3. Total jumlah_pekerja fakta harus sama dengan sumber.
SELECT (SELECT SUM(jumlah_pekerja) FROM db_bursa_kerja.pekerjaan) AS pekerja_sumber,
       (SELECT SUM(jumlah_pekerja) FROM fact_lowongan)            AS pekerja_fakta;

-- A4. Pekerjaan sumber yang gagal masuk fakta (hasil harus kosong;
--     jika ada, biasanya id_keahlian / tanggal_posting kosong atau tidak ditemukan).
SELECT p.id_pekerjaan, p.id_keahlian, p.lokasi, p.tanggal_posting
FROM db_bursa_kerja.pekerjaan p
LEFT JOIN fact_lowongan f ON f.id_pekerjaan = p.id_pekerjaan
WHERE f.id_pekerjaan IS NULL;

-- B. LAPORAN UTAMA ----------------------------------------------------
-- Pertanyaan: keahlian apa yang paling sering muncul di lowongan pada tiap lokasi?
-- Cara baca: tiap baris = satu lokasi. Kolom nama_keahlian adalah keahlian dengan
-- jumlah lowongan terbanyak di lokasi itu; total_pekerja_dibutuhkan adalah jumlah
-- orang yang dicari untuk keahlian tsb. Bila beberapa keahlian seri (peringkat 1
-- sama), semuanya ditampilkan. Lokasi yang hanya punya 1 lowongan otomatis
-- menampilkan keahlian lowongan itu.
SELECT r.nama_lokasi,
       r.nama_keahlian,
       r.jumlah_lowongan,
       r.total_pekerja_dibutuhkan
FROM (
    SELECT dl.nama_lokasi,
           dk.nama_keahlian,
           SUM(f.jumlah_lowongan) AS jumlah_lowongan,
           SUM(f.jumlah_pekerja)  AS total_pekerja_dibutuhkan,
           RANK() OVER (PARTITION BY dl.lokasi_key
                        ORDER BY SUM(f.jumlah_lowongan) DESC) AS peringkat
    FROM fact_lowongan f
    JOIN dim_lokasi   dl ON dl.lokasi_key   = f.lokasi_key
    JOIN dim_keahlian dk ON dk.keahlian_key = f.keahlian_key
    GROUP BY dl.lokasi_key, dl.nama_lokasi, dk.keahlian_key, dk.nama_keahlian
) r
WHERE r.peringkat = 1
ORDER BY r.jumlah_lowongan DESC, r.nama_lokasi, r.nama_keahlian;

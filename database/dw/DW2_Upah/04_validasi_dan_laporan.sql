-- =====================================================================
-- DW 2 - UPAH | 04_validasi_dan_laporan.sql
-- =====================================================================
USE dw_bursa_kerja;

-- A. VALIDASI ---------------------------------------------------------
-- A1. Baris fakta harus sama dengan lamaran selesai yang punya bukti bayar (selisih = 0).
SELECT s.baris_sumber, f.baris_fakta, s.baris_sumber - f.baris_fakta AS selisih
FROM (SELECT COUNT(*) AS baris_sumber
      FROM db_bursa_kerja.lamaran l
      WHERE l.status_lamaran = 'selesai'
        AND EXISTS (SELECT 1 FROM db_bursa_kerja.bukti_penyelesaian b
                    WHERE b.id_lamaran = l.id_lamaran
                      AND b.foto_bukti_bayar IS NOT NULL
                      AND TRIM(b.foto_bukti_bayar) <> '')) s,
     (SELECT COUNT(*) AS baris_fakta FROM fact_upah) f;

-- A2. Total upah fakta harus sama dengan jumlah pekerjaan.upah dari lamaran yang sama.
SELECT (SELECT SUM(p.upah)
        FROM db_bursa_kerja.lamaran l
        JOIN db_bursa_kerja.pekerjaan p ON p.id_pekerjaan = l.id_pekerjaan
        WHERE l.status_lamaran = 'selesai'
          AND EXISTS (SELECT 1 FROM db_bursa_kerja.bukti_penyelesaian b
                      WHERE b.id_lamaran = l.id_lamaran
                        AND b.foto_bukti_bayar IS NOT NULL
                        AND TRIM(b.foto_bukti_bayar) <> '')) AS upah_sumber,
       (SELECT SUM(upah) FROM fact_upah)                      AS upah_fakta;

-- A3. id_lamaran ganda di fakta (hasil harus kosong).
SELECT id_lamaran, COUNT(*) AS jumlah
FROM fact_upah GROUP BY id_lamaran HAVING COUNT(*) > 1;

-- A4. Lamaran sesuai grain yang gagal masuk fakta (hasil harus kosong;
--     biasanya karena tanggal_selesai masih kosong).
SELECT l.id_lamaran, l.id_pekerjaan, l.id_pencari, l.tanggal_selesai
FROM db_bursa_kerja.lamaran l
LEFT JOIN fact_upah f ON f.id_lamaran = l.id_lamaran
WHERE l.status_lamaran = 'selesai'
  AND EXISTS (SELECT 1 FROM db_bursa_kerja.bukti_penyelesaian b
              WHERE b.id_lamaran = l.id_lamaran
                AND b.foto_bukti_bayar IS NOT NULL AND TRIM(b.foto_bukti_bayar) <> '')
  AND f.id_lamaran IS NULL;

-- B. LAPORAN UTAMA ----------------------------------------------------
-- Pertanyaan: berapa total dan rata-rata upah (per orang) pekerjaan yang selesai,
-- per keahlian dan per bulan?
-- Cara baca: tiap baris = satu kombinasi keahlian x bulan penyelesaian.
-- jumlah_selesai = banyak lamaran (pekerja) yang selesai; total_upah = jumlah upah
-- per orang yang dibayarkan; rata_rata_upah = total_upah / jumlah_selesai.
SELECT dk.nama_keahlian,
       dw.tahun, dw.bulan, dw.nama_bulan,
       SUM(f.jumlah_lamaran_selesai) AS jumlah_selesai,
       SUM(f.upah)                   AS total_upah,
       ROUND(AVG(f.upah), 0)         AS rata_rata_upah
FROM fact_upah f
JOIN dim_keahlian dk ON dk.keahlian_key = f.keahlian_key
JOIN dim_waktu    dw ON dw.waktu_key    = f.waktu_key
GROUP BY dk.nama_keahlian, dw.tahun, dw.bulan, dw.nama_bulan
ORDER BY dk.nama_keahlian, dw.tahun, dw.bulan;

-- Ringkasan per keahlian (baris TOTAL = seluruh keahlian).
SELECT COALESCE(dk.nama_keahlian, 'TOTAL') AS keahlian,
       SUM(f.jumlah_lamaran_selesai) AS jumlah_selesai,
       SUM(f.upah)                   AS total_upah,
       ROUND(AVG(f.upah), 0)         AS rata_rata_upah
FROM fact_upah f
JOIN dim_keahlian dk ON dk.keahlian_key = f.keahlian_key
GROUP BY dk.nama_keahlian WITH ROLLUP;

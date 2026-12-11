-- =====================================================================
-- DW 2 - UPAH | 01_cek_sumber.sql
-- Grain fakta nanti: 1 baris per lamaran berstatus 'selesai' yang punya bukti bayar.
-- =====================================================================
USE db_bursa_kerja;

-- 1. Sebaran status lamaran dan berapa yang punya bukti bayar.
--    Satu baris hasil = satu status_lamaran.
SELECT l.status_lamaran,
       COUNT(*) AS jumlah_lamaran,
       SUM(EXISTS (SELECT 1 FROM bukti_penyelesaian b
                   WHERE b.id_lamaran = l.id_lamaran
                     AND b.foto_bukti_bayar IS NOT NULL
                     AND TRIM(b.foto_bukti_bayar) <> '')) AS punya_bukti_bayar
FROM lamaran l
GROUP BY l.status_lamaran;

-- 2. Contoh calon baris fakta.
--    Satu baris hasil = SATU lamaran selesai yang punya bukti bayar, lengkap dengan
--    keahlian pekerjaannya, pemberi, pencari, upah di pekerjaan, dan jumlah_pekerja.
SELECT l.id_lamaran, l.id_pekerjaan, l.id_pencari, p.id_pemberi,
       k.nama_keahlian, p.upah, p.jumlah_pekerja, b.foto_bukti_bayar
FROM lamaran l
JOIN pekerjaan p ON p.id_pekerjaan = l.id_pekerjaan
JOIN keahlian  k ON k.id_keahlian  = p.id_keahlian
JOIN (SELECT id_lamaran, MAX(foto_bukti_bayar) AS foto_bukti_bayar
      FROM bukti_penyelesaian
      WHERE foto_bukti_bayar IS NOT NULL AND TRIM(foto_bukti_bayar) <> ''
      GROUP BY id_lamaran) b ON b.id_lamaran = l.id_lamaran
WHERE l.status_lamaran = 'selesai'
ORDER BY l.id_lamaran
LIMIT 10;

-- 3. Jumlah record sumber sesuai grain (angka pembanding untuk validasi).
SELECT COUNT(*) AS lamaran_selesai_dengan_bukti_bayar
FROM lamaran l
WHERE l.status_lamaran = 'selesai'
  AND EXISTS (SELECT 1 FROM bukti_penyelesaian b
              WHERE b.id_lamaran = l.id_lamaran
                AND b.foto_bukti_bayar IS NOT NULL
                AND TRIM(b.foto_bukti_bayar) <> '');

-- 4. Sebaran upah per keahlian dan jumlah pekerja.
--    Satuan upah sudah dikonfirmasi tim: pekerjaan.upah = nominal PER ORANG.
--    Jadi upah di fakta = pekerjaan.upah apa adanya (tidak dibagi/dikali jumlah_pekerja).
SELECT k.nama_keahlian, p.jumlah_pekerja,
       COUNT(*) AS jumlah_pekerjaan, MIN(p.upah) AS upah_min, MAX(p.upah) AS upah_maks
FROM pekerjaan p
JOIN keahlian k ON k.id_keahlian = p.id_keahlian
GROUP BY k.nama_keahlian, p.jumlah_pekerja
ORDER BY k.nama_keahlian, p.jumlah_pekerja;

-- 5. Cek kualitas: lamaran selesai ber-bukti yang pekerjaan/keahlian/pemberi/pencarinya
--    tidak ditemukan (idealnya 0).
SELECT COUNT(*) AS lamaran_tidak_lengkap
FROM lamaran l
LEFT JOIN pekerjaan p     ON p.id_pekerjaan = l.id_pekerjaan
LEFT JOIN keahlian k      ON k.id_keahlian = p.id_keahlian
LEFT JOIN pemberi_kerja m ON m.id_pemberi = p.id_pemberi
LEFT JOIN pencari_kerja c ON c.id_pencari = l.id_pencari
WHERE l.status_lamaran = 'selesai'
  AND EXISTS (SELECT 1 FROM bukti_penyelesaian b
              WHERE b.id_lamaran = l.id_lamaran
                AND b.foto_bukti_bayar IS NOT NULL AND TRIM(b.foto_bukti_bayar) <> '')
  AND (p.id_pekerjaan IS NULL OR k.id_keahlian IS NULL
       OR m.id_pemberi IS NULL OR c.id_pencari IS NULL);

-- 6. Cek kolom tanggal_selesai (prasyarat DW 2). Lamaran 'selesai' yang tanggal_selesai-nya
--    kosong tidak akan masuk fakta (idealnya 0).
SELECT COUNT(*) AS selesai_tanpa_tanggal
FROM lamaran
WHERE status_lamaran = 'selesai' AND tanggal_selesai IS NULL;

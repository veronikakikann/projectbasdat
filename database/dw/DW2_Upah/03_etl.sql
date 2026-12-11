-- =====================================================================
-- DW 2 - UPAH | 03_etl.sql
-- Dimensi dulu, fakta kemudian. Aman dijalankan berulang.
-- Fakta = lamaran berstatus 'selesai' yang punya bukti bayar dan tanggal_selesai.
-- (Status 'selesai' hanya diberikan website setelah bukti kerja disetujui pemberi
--  dan bukti bayar disetujui pencari.)
-- =====================================================================
USE dw_bursa_kerja;

-- 1. Dimensi
INSERT INTO dim_keahlian (id_keahlian, nama_keahlian)
SELECT k.id_keahlian, k.nama_keahlian
FROM db_bursa_kerja.keahlian k
ON DUPLICATE KEY UPDATE nama_keahlian = VALUES(nama_keahlian);

INSERT INTO dim_pencari_kerja (id_pencari, nama, alamat)
SELECT c.id_pencari, c.nama, c.alamat
FROM db_bursa_kerja.pencari_kerja c
ON DUPLICATE KEY UPDATE nama = VALUES(nama), alamat = VALUES(alamat);

INSERT INTO dim_pemberi_kerja (id_pemberi, nama, alamat)
SELECT m.id_pemberi, m.nama, m.alamat
FROM db_bursa_kerja.pemberi_kerja m
ON DUPLICATE KEY UPDATE nama = VALUES(nama), alamat = VALUES(alamat);

INSERT INTO dim_waktu (waktu_key, tanggal, tahun, kuartal, bulan, nama_bulan, hari, nama_hari)
SELECT CAST(DATE_FORMAT(t.tgl, '%Y%m%d') AS UNSIGNED),
       t.tgl, YEAR(t.tgl), QUARTER(t.tgl), MONTH(t.tgl),
       ELT(MONTH(t.tgl), 'Januari','Februari','Maret','April','Mei','Juni',
                         'Juli','Agustus','September','Oktober','November','Desember'),
       DAY(t.tgl),
       ELT(DAYOFWEEK(t.tgl), 'Minggu','Senin','Selasa','Rabu','Kamis','Jumat','Sabtu')
FROM (SELECT DISTINCT DATE(tanggal_selesai) AS tgl
      FROM db_bursa_kerja.lamaran
      WHERE status_lamaran = 'selesai' AND tanggal_selesai IS NOT NULL) t
ON DUPLICATE KEY UPDATE tanggal = VALUES(tanggal);

-- 2. Fakta (bukti diringkas per lamaran agar 1 lamaran tetap 1 baris)
INSERT INTO fact_upah (id_lamaran, id_pekerjaan, waktu_key, keahlian_key, pencari_key,
                       pemberi_key, jumlah_lamaran_selesai, upah, lama_hari)
SELECT l.id_lamaran, l.id_pekerjaan, dw.waktu_key, dk.keahlian_key, dc.pencari_key,
       dm.pemberi_key, 1, p.upah,
       DATEDIFF(l.tanggal_selesai, p.tanggal_posting)
FROM db_bursa_kerja.lamaran l
JOIN db_bursa_kerja.pekerjaan p ON p.id_pekerjaan = l.id_pekerjaan
JOIN (SELECT DISTINCT id_lamaran
      FROM db_bursa_kerja.bukti_penyelesaian
      WHERE foto_bukti_bayar IS NOT NULL AND TRIM(foto_bukti_bayar) <> '') b
     ON b.id_lamaran = l.id_lamaran
JOIN dim_waktu         dw ON dw.tanggal     = DATE(l.tanggal_selesai)
JOIN dim_keahlian      dk ON dk.id_keahlian = p.id_keahlian
JOIN dim_pencari_kerja dc ON dc.id_pencari  = l.id_pencari
JOIN dim_pemberi_kerja dm ON dm.id_pemberi  = p.id_pemberi
WHERE l.status_lamaran = 'selesai'
ON DUPLICATE KEY UPDATE
    id_pekerjaan = VALUES(id_pekerjaan),
    waktu_key    = VALUES(waktu_key),
    keahlian_key = VALUES(keahlian_key),
    pencari_key  = VALUES(pencari_key),
    pemberi_key  = VALUES(pemberi_key),
    upah         = VALUES(upah),
    lama_hari    = VALUES(lama_hari);

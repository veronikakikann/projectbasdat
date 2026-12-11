-- =====================================================================
-- DW 1 - LOWONGAN | 03_etl.sql
-- Urutan: dimensi dulu, baru fakta. Aman dijalankan berulang
-- (dimensi memakai upsert pada ID sumber, fakta memakai upsert pada id_pekerjaan).
-- =====================================================================
USE dw_bursa_kerja;

-- 1. dim_keahlian
INSERT INTO dim_keahlian (id_keahlian, nama_keahlian)
SELECT k.id_keahlian, k.nama_keahlian
FROM db_bursa_kerja.keahlian k
ON DUPLICATE KEY UPDATE nama_keahlian = VALUES(nama_keahlian);

-- 2. dim_lokasi (lokasi kosong diganti 'Tidak diketahui')
INSERT IGNORE INTO dim_lokasi (nama_lokasi)
SELECT DISTINCT COALESCE(NULLIF(TRIM(p.lokasi), ''), 'Tidak diketahui')
FROM db_bursa_kerja.pekerjaan p;

-- 3. dim_waktu (dari tanggal_posting)
INSERT INTO dim_waktu (waktu_key, tanggal, tahun, kuartal, bulan, nama_bulan, hari, nama_hari)
SELECT CAST(DATE_FORMAT(t.tgl, '%Y%m%d') AS UNSIGNED),
       t.tgl, YEAR(t.tgl), QUARTER(t.tgl), MONTH(t.tgl),
       ELT(MONTH(t.tgl), 'Januari','Februari','Maret','April','Mei','Juni',
                         'Juli','Agustus','September','Oktober','November','Desember'),
       DAY(t.tgl),
       ELT(DAYOFWEEK(t.tgl), 'Minggu','Senin','Selasa','Rabu','Kamis','Jumat','Sabtu')
FROM (SELECT DISTINCT DATE(tanggal_posting) AS tgl
      FROM db_bursa_kerja.pekerjaan
      WHERE tanggal_posting IS NOT NULL) t
ON DUPLICATE KEY UPDATE tanggal = VALUES(tanggal);

-- 4. fact_lowongan (1 baris per pekerjaan)
INSERT INTO fact_lowongan (id_pekerjaan, keahlian_key, lokasi_key, waktu_key,
                           jumlah_lowongan, jumlah_pekerja, jumlah_pelamar, jumlah_terisi)
SELECT p.id_pekerjaan, dk.keahlian_key, dl.lokasi_key, dw.waktu_key,
       1, p.jumlah_pekerja,
       (SELECT COUNT(*) FROM db_bursa_kerja.lamaran l
         WHERE l.id_pekerjaan = p.id_pekerjaan),
       (SELECT COUNT(*) FROM db_bursa_kerja.lamaran l
         WHERE l.id_pekerjaan = p.id_pekerjaan AND l.status_lamaran = 'selesai')
FROM db_bursa_kerja.pekerjaan p
JOIN dim_keahlian dk ON dk.id_keahlian = p.id_keahlian
JOIN dim_lokasi dl
     ON dl.nama_lokasi COLLATE utf8mb4_unicode_ci
      = COALESCE(NULLIF(TRIM(p.lokasi), ''), 'Tidak diketahui') COLLATE utf8mb4_unicode_ci
JOIN dim_waktu dw ON dw.tanggal = DATE(p.tanggal_posting)
ON DUPLICATE KEY UPDATE
    keahlian_key    = VALUES(keahlian_key),
    lokasi_key      = VALUES(lokasi_key),
    waktu_key       = VALUES(waktu_key),
    jumlah_lowongan = VALUES(jumlah_lowongan),
    jumlah_pekerja  = VALUES(jumlah_pekerja),
    jumlah_pelamar  = VALUES(jumlah_pelamar),
    jumlah_terisi   = VALUES(jumlah_terisi);

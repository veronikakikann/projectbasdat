-- =====================================================================
-- DW 3 - RATING | 03_etl.sql
-- Dimensi dulu, fakta kemudian. Aman dijalankan berulang.
-- =====================================================================
USE dw_bursa_kerja;

-- 1. dim_keahlian
INSERT INTO dim_keahlian (id_keahlian, nama_keahlian)
SELECT k.id_keahlian, k.nama_keahlian
FROM db_bursa_kerja.keahlian k
ON DUPLICATE KEY UPDATE nama_keahlian = VALUES(nama_keahlian);

-- 2. dim_waktu (dari tanggal_rating)
INSERT INTO dim_waktu (waktu_key, tanggal, tahun, kuartal, bulan, nama_bulan, hari, nama_hari)
SELECT CAST(DATE_FORMAT(t.tgl, '%Y%m%d') AS UNSIGNED),
       t.tgl, YEAR(t.tgl), QUARTER(t.tgl), MONTH(t.tgl),
       ELT(MONTH(t.tgl), 'Januari','Februari','Maret','April','Mei','Juni',
                         'Juli','Agustus','September','Oktober','November','Desember'),
       DAY(t.tgl),
       ELT(DAYOFWEEK(t.tgl), 'Minggu','Senin','Selasa','Rabu','Kamis','Jumat','Sabtu')
FROM (SELECT DISTINCT DATE(tanggal_rating) AS tgl
      FROM db_bursa_kerja.rating
      WHERE tanggal_rating IS NOT NULL) t
ON DUPLICATE KEY UPDATE tanggal = VALUES(tanggal);

-- 3. dim_arah_rating (role ditentukan dari arah_rating)
INSERT INTO dim_arah_rating (arah_rating, role_pemberi_rating, role_penerima_rating, deskripsi)
VALUES ('pemberi_ke_pekerja', 'pemberi_kerja', 'pencari_kerja', 'Pemberi kerja menilai pekerja'),
       ('pekerja_ke_pemberi', 'pencari_kerja', 'pemberi_kerja', 'Pekerja menilai pemberi kerja')
ON DUPLICATE KEY UPDATE role_pemberi_rating  = VALUES(role_pemberi_rating),
                        role_penerima_rating = VALUES(role_penerima_rating),
                        deskripsi            = VALUES(deskripsi);

-- 4. dim_user: identitas = role + ID sumber (ID pemberi dan pencari bisa sama)
INSERT INTO dim_user (role, id_sumber, nama)
SELECT 'pemberi_kerja', m.id_pemberi, m.nama FROM db_bursa_kerja.pemberi_kerja m
ON DUPLICATE KEY UPDATE nama = VALUES(nama);

INSERT INTO dim_user (role, id_sumber, nama)
SELECT 'pencari_kerja', c.id_pencari, c.nama FROM db_bursa_kerja.pencari_kerja c
ON DUPLICATE KEY UPDATE nama = VALUES(nama);

-- 5. fact_rating (1 baris per rating)
INSERT INTO fact_rating (id_rating, id_lamaran, waktu_key, keahlian_key, arah_key,
                         pemberi_user_key, penerima_user_key, skor, jumlah_rating)
SELECT r.id_rating, r.id_lamaran, dw.waktu_key, dk.keahlian_key, da.arah_key,
       up.user_key, un.user_key, r.skor, 1
FROM db_bursa_kerja.rating r
JOIN db_bursa_kerja.lamaran   l ON l.id_lamaran   = r.id_lamaran
JOIN db_bursa_kerja.pekerjaan p ON p.id_pekerjaan = l.id_pekerjaan
JOIN dim_keahlian    dk ON dk.id_keahlian = p.id_keahlian
JOIN dim_waktu       dw ON dw.tanggal     = DATE(r.tanggal_rating)
JOIN dim_arah_rating da ON da.arah_rating COLLATE utf8mb4_unicode_ci
                         = CAST(r.arah_rating AS CHAR CHARACTER SET utf8mb4) COLLATE utf8mb4_unicode_ci
JOIN dim_user up ON up.role = da.role_pemberi_rating  AND up.id_sumber = r.pemberi_rating
JOIN dim_user un ON un.role = da.role_penerima_rating AND un.id_sumber = r.penerima_rating
ON DUPLICATE KEY UPDATE
    id_lamaran        = VALUES(id_lamaran),
    waktu_key         = VALUES(waktu_key),
    keahlian_key      = VALUES(keahlian_key),
    arah_key          = VALUES(arah_key),
    pemberi_user_key  = VALUES(pemberi_user_key),
    penerima_user_key = VALUES(penerima_user_key),
    skor              = VALUES(skor),
    jumlah_rating     = VALUES(jumlah_rating);

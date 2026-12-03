-- Bursa Kerja. Pilih database lokal di HeidiSQL, lalu jalankan seluruh file.
-- Bisa diterapkan setelah paket dummy awal maupun setelah update kecocokan pertama.
-- Batas lima keahlian terverifikasi berlaku pada profil dummy yang disesuaikan.
-- Status lamaran, bukti, dan isi rating tetap mengikuti ID lamaran awal.

DROP TEMPORARY TABLE IF EXISTS tmp_bursa_dummy_lamaran;
DROP TEMPORARY TABLE IF EXISTS tmp_bursa_dummy_pindah;
DROP TEMPORARY TABLE IF EXISTS tmp_bursa_dummy_tambahan;
CREATE TEMPORARY TABLE tmp_bursa_dummy_lamaran (
    id_lamaran BIGINT UNSIGNED PRIMARY KEY,
    id_pekerjaan BIGINT UNSIGNED NOT NULL,
    awal BIGINT UNSIGNED NOT NULL,
    tanggal_submit DATE NOT NULL,
    versi_1 BIGINT UNSIGNED NOT NULL,
    target_awal BIGINT UNSIGNED NOT NULL,
    target_v1 BIGINT UNSIGNED NOT NULL
);
INSERT INTO tmp_bursa_dummy_lamaran VALUES
    (8, 6, 8, '2026-09-02', 8, 8, 8),
    (9, 6, 2, '2026-09-02', 6, 6, 6),
    (10, 6, 5, '2026-09-02', 5, 5, 5),
    (11, 6, 4, '2026-09-04', 4, 9, 9),
    (12, 8, 5, '2026-09-06', 5, 5, 5),
    (13, 8, 8, '2026-09-07', 8, 2, 2),
    (14, 10, 8, '2026-09-07', 8, 7, 7),
    (15, 11, 10, '2026-09-15', 10, 2, 2),
    (16, 11, 9, '2026-09-16', 9, 9, 9),
    (17, 12, 6, '2026-09-15', 6, 6, 6),
    (18, 12, 3, '2026-09-16', 3, 1, 1),
    (19, 13, 1, '2026-09-18', 5, 5, 5),
    (20, 13, 7, '2026-09-16', 7, 7, 7),
    (21, 14, 2, '2026-09-19', 8, 8, 8),
    (22, 14, 10, '2026-09-17', 10, 6, 6),
    (23, 14, 1, '2026-09-18', 1, 1, 1),
    (24, 15, 9, '2026-09-21', 9, 9, 9),
    (25, 15, 10, '2026-09-19', 10, 2, 2),
    (26, 15, 7, '2026-09-20', 7, 7, 7),
    (27, 16, 5, '2026-09-21', 5, 5, 5),
    (28, 16, 6, '2026-09-20', 6, 10, 10),
    (29, 16, 4, '2026-09-20', 4, 7, 7),
    (30, 17, 3, '2026-09-26', 3, 3, 3),
    (31, 18, 3, '2026-09-27', 3, 3, 3),
    (32, 18, 9, '2026-09-27', 9, 9, 9),
    (33, 19, 9, '2026-09-29', 9, 9, 9),
    (34, 19, 3, '2026-09-29', 3, 3, 3),
    (35, 19, 1, '2026-09-30', 4, 8, 8),
    (36, 20, 5, '2026-10-01', 5, 5, 5),
    (37, 21, 6, '2026-10-03', 6, 3, 3),
    (38, 24, 2, '2026-10-05', 9, 3, 9),
    (39, 25, 9, '2026-10-09', 9, 9, 9),
    (40, 25, 4, '2026-10-09', 4, 3, 3),
    (41, 25, 8, '2026-10-09', 8, 8, 8),
    (42, 26, 8, '2026-10-09', 8, 1, 1),
    (43, 27, 9, '2026-10-12', 9, 9, 9),
    (44, 27, 3, '2026-10-10', 3, 2, 2),
    (45, 27, 5, '2026-10-10', 5, 5, 5),
    (46, 27, 7, '2026-10-12', 7, 7, 7),
    (47, 28, 6, '2026-10-13', 6, 6, 6),
    (48, 28, 10, '2026-10-13', 10, 8, 8),
    (49, 29, 10, '2026-10-19', 10, 1, 1),
    (50, 30, 6, '2026-10-23', 6, 3, 3),
    (51, 31, 9, '2026-10-24', 9, 9, 9),
    (52, 31, 8, '2026-10-22', 8, 8, 8),
    (53, 31, 2, '2026-10-22', 5, 1, 1),
    (54, 31, 10, '2026-10-24', 10, 6, 6),
    (55, 32, 5, '2026-10-22', 5, 3, 3),
    (56, 32, 10, '2026-10-22', 10, 10, 10),
    (57, 33, 9, '2026-10-25', 9, 9, 9),
    (58, 33, 6, '2026-10-26', 6, 6, 6),
    (59, 34, 2, '2026-10-27', 9, 1, 9),
    (60, 34, 7, '2026-10-26', 7, 7, 7),
    (61, 34, 10, '2026-10-27', 10, 9, 1),
    (62, 34, 8, '2026-10-25', 8, 5, 5),
    (63, 35, 7, '2026-10-25', 7, 7, 7),
    (64, 35, 1, '2026-10-25', 8, 2, 2),
    (65, 35, 6, '2026-10-26', 6, 9, 9),
    (66, 35, 5, '2026-10-27', 5, 5, 5),
    (67, 36, 2, '2026-10-26', 9, 1, 9),
    (68, 36, 5, '2026-10-26', 5, 5, 5),
    (69, 36, 4, '2026-10-28', 4, 9, 1),
    (70, 37, 5, '2026-10-28', 5, 5, 5),
    (71, 37, 3, '2026-10-28', 3, 1, 1),
    (72, 38, 9, '2026-10-29', 9, 8, 8),
    (73, 38, 6, '2026-10-29', 6, 6, 6),
    (74, 39, 3, '2026-10-29', 3, 5, 10),
    (75, 39, 8, '2026-10-30', 8, 8, 8),
    (76, 39, 2, '2026-10-29', 5, 10, 5),
    (77, 41, 9, '2026-11-02', 9, 10, 10),
    (78, 41, 5, '2026-11-01', 5, 5, 5),
    (79, 41, 7, '2026-11-02', 7, 7, 7),
    (80, 42, 1, '2026-10-31', 7, 7, 7),
    (81, 42, 5, '2026-11-02', 5, 5, 5),
    (82, 44, 7, '2026-11-01', 7, 8, 8),
    (83, 46, 9, '2026-11-02', 9, 9, 9),
    (84, 46, 7, '2026-11-03', 7, 6, 6),
    (85, 47, 9, '2026-11-03', 9, 9, 9),
    (86, 47, 4, '2026-11-03', 4, 2, 2),
    (87, 48, 7, '2026-11-03', 7, 7, 7),
    (88, 48, 5, '2026-11-04', 5, 5, 5),
    (89, 48, 4, '2026-11-03', 4, 1, 1),
    (90, 48, 6, '2026-11-04', 6, 9, 9),
    (91, 49, 6, '2026-11-04', 6, 3, 3),
    (92, 49, 7, '2026-11-03', 7, 10, 10),
    (93, 50, 5, '2026-11-06', 5, 4, 3),
    (94, 50, 1, '2026-11-06', 4, 3, 4),
    (95, 51, 9, '2026-11-05', 9, 9, 9),
    (96, 51, 1, '2026-11-04', 1, 1, 1),
    (97, 51, 5, '2026-11-05', 5, 8, 8),
    (98, 52, 7, '2026-11-06', 7, 7, 7),
    (99, 52, 2, '2026-11-07', 5, 5, 5),
    (100, 53, 8, '2026-11-05', 8, 8, 8),
    (101, 53, 2, '2026-11-07', 6, 6, 6),
    (102, 54, 3, '2026-11-08', 3, 3, 3),
    (103, 55, 8, '2026-11-08', 8, 3, 3),
    (104, 55, 7, '2026-11-08', 7, 10, 10),
    (105, 56, 10, '2026-11-06', 10, 4, 3),
    (106, 56, 1, '2026-11-06', 4, 3, 4),
    (107, 57, 2, '2026-11-07', 4, 4, 4),
    (108, 57, 7, '2026-11-09', 7, 3, 3),
    (109, 58, 4, '2026-11-11', 4, 4, 4),
    (110, 59, 1, '2026-11-12', 1, 1, 1),
    (111, 61, 1, '2026-11-11', 5, 5, 5),
    (112, 61, 2, '2026-11-12', 10, 10, 10),
    (113, 61, 8, '2026-11-13', 8, 8, 8),
    (114, 61, 7, '2026-11-11', 7, 7, 7),
    (115, 62, 1, '2026-11-13', 8, 8, 8),
    (116, 63, 3, '2026-11-13', 3, 1, 1),
    (117, 63, 7, '2026-11-14', 7, 8, 8),
    (118, 64, 1, '2026-11-16', 9, 9, 9),
    (119, 64, 3, '2026-11-16', 3, 3, 3),
    (120, 64, 8, '2026-11-18', 8, 8, 8),
    (121, 65, 6, '2026-11-16', 6, 2, 2);

CREATE TEMPORARY TABLE tmp_bursa_dummy_tambahan (
    id_pencari BIGINT UNSIGNED NOT NULL,
    id_keahlian BIGINT UNSIGNED NOT NULL,
    PRIMARY KEY (id_pencari, id_keahlian)
);
INSERT INTO tmp_bursa_dummy_tambahan VALUES (8, 8), (9, 8), (5, 8), (9, 3), (7, 3), (9, 1), (6, 1), (7, 7), (8, 7), (5, 2), (7, 2), (8, 4), (5, 9), (6, 10), (3, 6);

START TRANSACTION;
SET @bursa_v2 = EXISTS(SELECT 1 FROM keahlian_pencari_kerja WHERE deskripsi_keahlian LIKE 'Keahlian dummy v2: %');
SET @bursa_v1 = EXISTS(SELECT 1 FROM keahlian_pencari_kerja WHERE deskripsi_keahlian LIKE 'Keahlian data dummy: %');
CREATE TEMPORARY TABLE tmp_bursa_dummy_pindah AS
SELECT a.id_lamaran, a.id_pencari AS pencari_awal, tujuan.id_pencari AS pencari_baru,
       asal.nama AS nama_awal, tujuan.nama AS nama_baru
FROM tmp_bursa_dummy_lamaran d
JOIN lamaran a ON a.id_lamaran=d.id_lamaran AND a.id_pekerjaan=d.id_pekerjaan
    AND a.id_pencari=IF(@bursa_v1,d.versi_1,d.awal) AND DATE(a.tanggal_submit)=d.tanggal_submit
JOIN pencari_kerja asal ON asal.id_pencari=a.id_pencari
JOIN pencari_kerja tujuan ON tujuan.id_pencari=IF(@bursa_v1,d.target_v1,d.target_awal)
WHERE NOT @bursa_v2 AND a.id_pencari<>tujuan.id_pencari
  AND NOT EXISTS (SELECT 1 FROM pesan_lamaran m WHERE m.id_lamaran=a.id_lamaran)
  AND NOT EXISTS (SELECT 1 FROM bukti_penyelesaian b WHERE b.id_lamaran=a.id_lamaran
      AND ((b.foto_bukti_kerja IS NOT NULL AND b.foto_bukti_kerja<>CONCAT('bukti/pengerjaan/dummy_',a.id_lamaran,'.png'))
        OR (b.foto_bukti_bayar IS NOT NULL AND b.foto_bukti_bayar<>CONCAT('bukti/pembayaran/dummy_',a.id_lamaran,'.png'))));

SET @bursa_jumlah_pindah = (SELECT COUNT(*) FROM tmp_bursa_dummy_pindah);
SET @bursa_siap = (SELECT COUNT(*) FROM pencari_kerja WHERE id_pencari BETWEEN 3 AND 10
    AND nik=CONCAT('99991000000000',LPAD(id_pencari,2,'0'))) = 8
  AND @bursa_jumlah_pindah = (SELECT COUNT(*) FROM tmp_bursa_dummy_lamaran
    WHERE NOT @bursa_v2 AND IF(@bursa_v1,versi_1<>target_v1,awal<>target_awal))
  AND NOT EXISTS (SELECT 1 FROM tmp_bursa_dummy_pindah m JOIN lamaran a ON a.id_lamaran=m.id_lamaran
    JOIN lamaran ganda ON ganda.id_pekerjaan=a.id_pekerjaan AND ganda.id_pencari=m.pencari_baru);
DELETE FROM tmp_bursa_dummy_pindah WHERE NOT @bursa_siap;

UPDATE rating r
JOIN tmp_bursa_dummy_pindah m ON m.id_lamaran = r.id_lamaran
SET r.pemberi_rating = IF(r.arah_rating = 'pekerja_ke_pemberi', m.pencari_baru, r.pemberi_rating),
    r.penerima_rating = IF(r.arah_rating = 'pemberi_ke_pekerja', m.pencari_baru, r.penerima_rating);

-- Versi yang punya kunci aktivitas dapat mencocokkan notifikasi lamaran dan rating secara persis.
SET @bursa_punya_kunci = (SELECT COUNT(*) FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'notifikasi' AND COLUMN_NAME = 'kunci_aktivitas');
SET @bursa_sql = IF(@bursa_punya_kunci,
    'UPDATE notifikasi n JOIN tmp_bursa_dummy_pindah m
        ON n.kunci_aktivitas IN (CONCAT(''lamaran:diterima:'', m.id_lamaran), CONCAT(''lamaran:ditolak:'', m.id_lamaran), CONCAT(''lamaran:selesai:'', m.id_lamaran))
     SET n.id_user = m.pencari_baru WHERE n.tipe_user = ''pencari_kerja'' AND n.id_user = m.pencari_awal',
    'DO 0');
PREPARE bursa_stmt FROM @bursa_sql;
EXECUTE bursa_stmt;
DEALLOCATE PREPARE bursa_stmt;

SET @bursa_sql = IF(@bursa_punya_kunci,
    'UPDATE notifikasi n JOIN rating r ON n.kunci_aktivitas = CONCAT(''rating:'', r.id_rating)
     JOIN tmp_bursa_dummy_pindah m ON m.id_lamaran = r.id_lamaran
     SET n.id_user = m.pencari_baru WHERE n.tipe_user = ''pencari_kerja'' AND n.id_user = m.pencari_awal AND r.arah_rating = ''pemberi_ke_pekerja''',
    'DO 0');
PREPARE bursa_stmt FROM @bursa_sql;
EXECUTE bursa_stmt;
DEALLOCATE PREPARE bursa_stmt;

SET @bursa_sql = IF(@bursa_punya_kunci,
    'UPDATE notifikasi n JOIN tmp_bursa_dummy_pindah m ON n.kunci_aktivitas = CONCAT(''lamaran:diajukan:'', m.id_lamaran)
     SET n.isi_pesan = REPLACE(n.isi_pesan, CONCAT(m.nama_awal, '' mengajukan lamaran''), CONCAT(m.nama_baru, '' mengajukan lamaran''))
     WHERE n.tipe_user = ''pemberi_kerja''',
    'DO 0');
PREPARE bursa_stmt FROM @bursa_sql;
EXECUTE bursa_stmt;
DEALLOCATE PREPARE bursa_stmt;

UPDATE lamaran a
JOIN tmp_bursa_dummy_pindah m ON m.id_lamaran = a.id_lamaran
SET a.id_pencari = m.pencari_baru;
SET @bursa_lamaran_dipindah = ROW_COUNT();


DELETE k FROM keahlian_pencari_kerja k
JOIN pencari_kerja pc ON pc.id_pencari=k.id_pencari
JOIN keahlian master ON master.id_keahlian=k.id_keahlian
WHERE @bursa_siap AND NOT @bursa_v2 AND pc.id_pencari BETWEEN 3 AND 10
  AND k.deskripsi_keahlian=CONCAT('Keahlian data dummy: ',master.nama_keahlian)
  AND k.file_surat_rekomendasi IS NULL AND k.status_verifikasi_keahlian='terverifikasi';
SET @bursa_keahlian_dikurangi=ROW_COUNT();

INSERT INTO keahlian_pencari_kerja
    (id_pencari,id_keahlian,judul_keahlian,deskripsi_keahlian,status_verifikasi_keahlian,tanggal_upload)
SELECT e.id_pencari,e.id_keahlian,k.nama_keahlian,CONCAT('Keahlian dummy v2: ',k.nama_keahlian),'terverifikasi',pc.tanggal_daftar
FROM tmp_bursa_dummy_tambahan e
JOIN keahlian k ON k.id_keahlian=e.id_keahlian
JOIN pencari_kerja pc ON pc.id_pencari=e.id_pencari
WHERE @bursa_siap AND NOT @bursa_v2
  AND NOT EXISTS (SELECT 1 FROM keahlian_pencari_kerja ada WHERE ada.id_pencari=e.id_pencari
      AND ada.id_keahlian=e.id_keahlian AND ada.status_verifikasi_keahlian='terverifikasi');
SET @bursa_keahlian_ditambah=ROW_COUNT();

SELECT @bursa_siap AS data_siap,@bursa_lamaran_dipindah AS lamaran_dipindah,
       @bursa_keahlian_dikurangi AS keahlian_lama_dikurangi,@bursa_keahlian_ditambah AS keahlian_ditambah;
SELECT p.status_pekerjaan,COUNT(*) AS jumlah_lamaran_dummy,
       SUM(NOT EXISTS (SELECT 1 FROM keahlian_pencari_kerja k WHERE k.id_pencari=a.id_pencari
         AND k.id_keahlian=p.id_keahlian AND k.status_verifikasi_keahlian='terverifikasi')) AS belum_cocok
FROM tmp_bursa_dummy_lamaran d JOIN lamaran a ON a.id_lamaran=d.id_lamaran AND a.id_pekerjaan=d.id_pekerjaan
  AND DATE(a.tanggal_submit)=d.tanggal_submit AND a.id_pencari IN (d.awal,d.versi_1,d.target_awal,d.target_v1)
JOIN pekerjaan p ON p.id_pekerjaan=a.id_pekerjaan GROUP BY p.status_pekerjaan ORDER BY p.status_pekerjaan;
SELECT id_pencari,COUNT(DISTINCT id_keahlian) AS keahlian_terverifikasi
FROM keahlian_pencari_kerja WHERE id_pencari BETWEEN 1 AND 10 AND status_verifikasi_keahlian='terverifikasi'
GROUP BY id_pencari ORDER BY id_pencari;

COMMIT;
DROP TEMPORARY TABLE tmp_bursa_dummy_tambahan;
DROP TEMPORARY TABLE tmp_bursa_dummy_pindah;
DROP TEMPORARY TABLE tmp_bursa_dummy_lamaran;

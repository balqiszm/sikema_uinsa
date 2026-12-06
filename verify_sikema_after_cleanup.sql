-- REVIEW/VERIFICATION ONLY. DO NOT EXECUTE against production before approval.
SELECT TABLE_NAME, TABLE_ROWS FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() ORDER BY TABLE_NAME;
SELECT 'role' AS table_name, COUNT(*) AS rows_now FROM role;
SELECT 'pengguna', COUNT(*) FROM pengguna;
SELECT 'organisasi', COUNT(*) FROM organisasi;
SELECT 'ruangan', COUNT(*) FROM ruangan;
SELECT 'log_akun', COUNT(*) FROM log_akun;

SELECT 'pengajuan_kegiatan', COUNT(*) FROM pengajuan_kegiatan;
SELECT 'proposal', COUNT(*) FROM proposal;
SELECT 'rab', COUNT(*) FROM rab;
SELECT 'rab_item', COUNT(*) FROM rab_item;
SELECT 'pengajuan_dana', COUNT(*) FROM pengajuan_dana;
SELECT 'peminjaman_ruangan', COUNT(*) FROM peminjaman_ruangan;
SELECT 'jadwal_ruangan', COUNT(*) FROM jadwal_ruangan;
SELECT 'lpj', COUNT(*) FROM lpj;
SELECT 'lpj_realisasi', COUNT(*) FROM lpj_realisasi;
SELECT 'keputusan', COUNT(*) FROM keputusan;
SELECT 'riwayat_status', COUNT(*) FROM riwayat_status;
SELECT 'notifikasi', COUNT(*) FROM notifikasi;
SELECT 'nodin_sk', COUNT(*) FROM nodin_sk;
SELECT 'tanda_tangan_elektronik', COUNT(*) FROM tanda_tangan_elektronik;
SELECT 'dokumen_pendukung', COUNT(*) FROM dokumen_pendukung;
SELECT 'dokumen_arsip', COUNT(*) FROM dokumen_arsip;

-- FK metadata and orphan checks.
SELECT TABLE_NAME, CONSTRAINT_NAME, COLUMN_NAME, REFERENCED_TABLE_NAME, REFERENCED_COLUMN_NAME
FROM information_schema.KEY_COLUMN_USAGE
WHERE TABLE_SCHEMA = DATABASE() AND REFERENCED_TABLE_NAME IS NOT NULL
ORDER BY TABLE_NAME, CONSTRAINT_NAME;
SELECT 'orphan proposal', COUNT(*) FROM proposal p LEFT JOIN pengajuan_kegiatan k ON k.id_pengajuan=p.id_pengajuan WHERE k.id_pengajuan IS NULL;
SELECT 'orphan lpj', COUNT(*) FROM lpj l LEFT JOIN pengajuan_kegiatan k ON k.id_pengajuan=l.id_pengajuan WHERE k.id_pengajuan IS NULL;
SELECT 'orphan rab_item', COUNT(*) FROM rab_item i LEFT JOIN rab r ON r.id_rab=i.id_rab WHERE r.id_rab IS NULL;
SELECT 'orphan lpj_realisasi', COUNT(*) FROM lpj_realisasi x LEFT JOIN lpj l ON l.id_lpj=x.id_lpj WHERE l.id_lpj IS NULL;

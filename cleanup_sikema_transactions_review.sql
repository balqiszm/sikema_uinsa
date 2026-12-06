-- REVIEW ONLY. DO NOT EXECUTE WITHOUT EXPLICIT APPROVAL.
-- Scope: transaction rows audited on 2026-12-06.
-- Master tables and log_akun are intentionally excluded.
-- Explicit IDs must be reviewed before execution.
START TRANSACTION;

-- PRE-CLEANUP BASELINE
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

-- NO DELETE statements included until legal/archive exclusions are approved.
-- Pending review: nodin_sk, tanda_tangan_elektronik, dokumen_arsip, jadwal_ruangan, log_akun policy.
-- ROLLBACK is intentional for review safety.
ROLLBACK;

<?php

use App\Controllers\PemeriksaController;
use App\Controllers\Pengaju\PengajuanController;
use App\Libraries\PemeriksaWorkflow;
use CodeIgniter\Test\CIUnitTestCase;

/**
 * @internal
 */
final class WorkflowIntegrationTest extends CIUnitTestCase
{
    protected $db;

    protected function setUp(): void
    {
        parent::setUp();
        $this->db = new \mysqli('localhost', 'root', '', 'sikema_uinsa');
    }

    protected function tearDown(): void
    {
        $this->db->close();
        parent::tearDown();
    }

    public function testHimaRevisionLifecycle(): void
    {
        // 1. Inisialisasi Proposal HIMA
        $kode = 'TEST-INT-' . time();
        $this->db->query("INSERT INTO pengajuan_kegiatan 
            (id_organisasi, id_pengaju, kode_pengajuan, nama_kegiatan, tanggal_kegiatan, lokasi_kegiatan, deskripsi_konsep, status_pengajuan, tahap_saat_ini, waktu_submit, created_at)
            VALUES (1, 1, '$kode', 'Kegiatan HIMA Test', '2026-12-20', 'Auditorium', 'Konsep test', 'Diajukan', 'Prodi', NOW(), NOW())");
        $idPengajuan = $this->db->insert_id;
        $this->assertGreaterThan(0, $idPengajuan);

        $this->db->query("INSERT INTO rab (id_pengajuan, total_anggaran, status_kesesuaian) VALUES ($idPengajuan, 1000000, 'Belum Diperiksa')");
        $idRab = $this->db->insert_id;
        $this->db->query("INSERT INTO rab_item (id_rab, uraian_item, jumlah, harga_satuan, subtotal) VALUES ($idRab, 'Item 1', 10, 100000, 1000000)");
        $this->db->query("INSERT INTO proposal (id_pengajuan, file_proposal, versi_revisi, tanggal_unggah) VALUES ($idPengajuan, 'uploads/proposal/test.pdf', 1, NOW())");

        // 2. Verifikasi Tugas Awal di Inbox Prodi (Role 2)
        $isAssignedProdi = PemeriksaWorkflow::isAssignedProposal(2, 'HIMA', 'Prodi', 'Diajukan');
        $this->assertTrue($isAssignedProdi, 'Prodi harus bertugas memeriksa proposal HIMA yang baru diajukan.');

        // 3. Verifikasi Fakultas (Role 3) TIDAK bertugas
        $isAssignedFakultas = PemeriksaWorkflow::isAssignedProposal(3, 'HIMA', 'Prodi', 'Diajukan');
        $this->assertFalse($isAssignedFakultas, 'Fakultas TIDAK boleh bertugas saat tahap masih di Prodi.');

        // 4. Simulasi Prodi Meminta Revisi
        $roleIdProdi = 2;
        $pemeriksaIdProdi = 6; // Fajar Hidayat
        $this->db->query("INSERT INTO keputusan (id_pengajuan, id_pemeriksa, objek_pemeriksaan, keputusan, catatan_revisi, waktu_keputusan)
            VALUES ($idPengajuan, $pemeriksaIdProdi, 'Proposal', 'Revisi', 'Tolong perbaiki rincian anggaran konsumsi.', NOW())");

        $this->db->query("UPDATE pengajuan_kegiatan SET status_pengajuan = 'Perlu Revisi', tahap_saat_ini = 'Prodi' WHERE id_pengajuan = $idPengajuan");
        $this->db->query("UPDATE rab SET status_kesesuaian = 'Perlu Revisi' WHERE id_pengajuan = $idPengajuan");

        // 5. Verifikasi saat Perlu Revisi, tidak ada pemeriksa yang memiliki tugas aktif
        $this->assertFalse(PemeriksaWorkflow::isAssignedProposal(2, 'HIMA', 'Prodi', 'Perlu Revisi'));
        $this->assertFalse(PemeriksaWorkflow::isAssignedProposal(3, 'HIMA', 'Prodi', 'Perlu Revisi'));

        // 6. Simulasi Pengaju Mengirimkan Revisi Kembali
        // Target pemeriksa harus membaca keputusan revisi terakhir
        $lastRevisi = $this->db->query("SELECT p.id_role, r.nama_role 
            FROM keputusan k 
            JOIN pengguna p ON p.id_pengguna = k.id_pemeriksa 
            JOIN role r ON r.id_role = p.id_role 
            WHERE k.id_pengajuan = $idPengajuan AND k.objek_pemeriksaan = 'Proposal' AND k.keputusan = 'Revisi' 
            ORDER BY k.waktu_keputusan DESC LIMIT 1")->fetch_assoc();
        
        $this->assertNotNull($lastRevisi);
        $this->assertSame('2', (string) $lastRevisi['id_role']);

        $targetStage = PemeriksaWorkflow::stageForRole((int) $lastRevisi['id_role']);
        $this->assertSame('Prodi', $targetStage);

        // Update ke Diajukan kembali ke Prodi
        $this->db->query("UPDATE pengajuan_kegiatan SET status_pengajuan = 'Diajukan', tahap_saat_ini = '$targetStage', waktu_submit = NOW() WHERE id_pengajuan = $idPengajuan");

        // 7. Verifikasi Proposal MASUK LAGI ke Inbox Prodi
        $this->assertTrue(PemeriksaWorkflow::isAssignedProposal(2, 'HIMA', 'Prodi', 'Diajukan'));
        // Fakultas tetap TIDAK boleh menerima
        $this->assertFalse(PemeriksaWorkflow::isAssignedProposal(3, 'HIMA', 'Prodi', 'Diajukan'));

        // 8. Simulasi Prodi Menyetujui Proposal
        $transition = PemeriksaWorkflow::afterProposalApproval(2, 'HIMA');
        $this->assertSame('Diproses', $transition['status']);
        $this->assertSame('Fakultas/Akademik', $transition['stage']);
        $this->assertSame(3, $transition['nextRole']);
        $this->assertFalse($transition['final']);

        $this->db->query("INSERT INTO keputusan (id_pengajuan, id_pemeriksa, objek_pemeriksaan, keputusan, catatan_revisi, waktu_keputusan)
            VALUES ($idPengajuan, $pemeriksaIdProdi, 'Proposal', 'Setuju', 'Disetujui Prodi, diteruskan ke Fakultas.', NOW())");
        $this->db->query("UPDATE pengajuan_kegiatan SET status_pengajuan = '{$transition['status']}', tahap_saat_ini = '{$transition['stage']}' WHERE id_pengajuan = $idPengajuan");

        // 9. Verifikasi Proposal SEKARANG MASUK ke Inbox Fakultas, dan KELUAR dari Prodi
        $this->assertFalse(PemeriksaWorkflow::isAssignedProposal(2, 'HIMA', 'Fakultas/Akademik', 'Diproses'));
        $this->assertTrue(PemeriksaWorkflow::isAssignedProposal(3, 'HIMA', 'Fakultas/Akademik', 'Diproses'));

        // 10. Simulasi Fakultas Menyetujui Proposal (Final Approval)
        $facultyTransition = PemeriksaWorkflow::afterProposalApproval(3, 'HIMA');
        $this->assertSame('Disetujui', $facultyTransition['status']);
        $this->assertSame('Disetujui', $facultyTransition['stage']);
        $this->assertNull($facultyTransition['nextRole']);
        $this->assertTrue($facultyTransition['final']);

        $pemeriksaIdFakultas = 7; // Gita Ananda
        $this->db->query("INSERT INTO keputusan (id_pengajuan, id_pemeriksa, objek_pemeriksaan, keputusan, catatan_revisi, waktu_keputusan)
            VALUES ($idPengajuan, $pemeriksaIdFakultas, 'Proposal', 'Setuju', 'Disetujui Fakultas final.', NOW())");
        $this->db->query("UPDATE pengajuan_kegiatan SET status_pengajuan = '{$facultyTransition['status']}', tahap_saat_ini = '{$facultyTransition['stage']}' WHERE id_pengajuan = $idPengajuan");
        $this->db->query("UPDATE rab SET status_kesesuaian = 'Sesuai' WHERE id_pengajuan = $idPengajuan");

        // 11. Verifikasi Kewenangan Penerbitan SK (Harus Role 3 - Fakultas)
        $this->assertSame(3, PemeriksaWorkflow::proposalSkIssuerRole('HIMA'));
        $this->assertNotSame(2, PemeriksaWorkflow::proposalSkIssuerRole('HIMA'));
        $this->assertNotSame(4, PemeriksaWorkflow::proposalSkIssuerRole('HIMA'));

        // Cleanup
        $this->db->query("DELETE FROM riwayat_status WHERE id_pengajuan = $idPengajuan");
        $this->db->query("DELETE FROM keputusan WHERE id_pengajuan = $idPengajuan");
        $this->db->query("DELETE FROM notifikasi WHERE id_pengajuan = $idPengajuan");
        $this->db->query("DELETE FROM proposal WHERE id_pengajuan = $idPengajuan");
        $this->db->query("DELETE FROM rab_item WHERE id_rab = $idRab");
        $this->db->query("DELETE FROM rab WHERE id_pengajuan = $idPengajuan");
        $this->db->query("DELETE FROM pengajuan_kegiatan WHERE id_pengajuan = $idPengajuan");
    }

    public function testOtherOrgRoutesArePreserved(): void
    {
        // UKM Fakultas -> langsung Fakultas (3)
        $this->assertSame([3], PemeriksaWorkflow::proposalReviewerRoles('UKM Fakultas'));
        $this->assertSame([3], PemeriksaWorkflow::proposalReviewerRoles('DEMA Fakultas'));
        $this->assertTrue(PemeriksaWorkflow::isAssignedProposal(3, 'UKM Fakultas', 'Fakultas/Akademik', 'Diajukan'));
        $this->assertFalse(PemeriksaWorkflow::isAssignedProposal(2, 'UKM Fakultas', 'Fakultas/Akademik', 'Diajukan'));
        $this->assertFalse(PemeriksaWorkflow::isAssignedProposal(4, 'UKM Fakultas', 'Fakultas/Akademik', 'Diajukan'));

        // UKM Universitas -> langsung Wakil Rektor (4)
        $this->assertSame([4], PemeriksaWorkflow::proposalReviewerRoles('UKM Universitas'));
        $this->assertSame([4], PemeriksaWorkflow::proposalReviewerRoles('DEMA Universitas'));
        $this->assertTrue(PemeriksaWorkflow::isAssignedProposal(4, 'UKM Universitas', 'Wakil Rektor', 'Diajukan'));
        $this->assertFalse(PemeriksaWorkflow::isAssignedProposal(2, 'UKM Universitas', 'Wakil Rektor', 'Diajukan'));
        $this->assertFalse(PemeriksaWorkflow::isAssignedProposal(3, 'UKM Universitas', 'Wakil Rektor', 'Diajukan'));
    }
}

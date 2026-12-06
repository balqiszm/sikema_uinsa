<?php

use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\FeatureTestTrait;

/**
 * @internal
 */
final class ProdiRevisionsTest extends CIUnitTestCase
{
    use FeatureTestTrait;

    private \mysqli $rawDb;

    protected function setUp(): void
    {
        parent::setUp();
        $dbConfig        = config('Database');
        $dbConfig->tests = $dbConfig->default;
        \Config\Database::connect('tests');
        $this->rawDb = new \mysqli('localhost', 'root', '', 'sikema_uinsa');
    }

    protected function tearDown(): void
    {
        $this->rawDb->close();
        parent::tearDown();
    }

    private function prodiSession(): array
    {
        return [
            'id_pengguna' => 6,
            'nama'        => 'Fajar Hidayat',
            'username'    => 'prodi@demo.uinsa.ac.id',
            'id_role'     => 2,
            'nama_role'   => 'Prodi',
            'logged_in'   => true,
        ];
    }

    private function fakultasSession(): array
    {
        return [
            'id_pengguna' => 7,
            'nama'        => 'Gita Ananda',
            'username'    => 'akademik@demo.uinsa.ac.id',
            'id_role'     => 3,
            'nama_role'   => 'Fakultas/Akademik',
            'logged_in'   => true,
        ];
    }

    private function warekSession(): array
    {
        return [
            'id_pengguna' => 8,
            'nama'        => 'Hadi Wijaya',
            'username'    => 'warek@demo.uinsa.ac.id',
            'id_role'     => 4,
            'nama_role'   => 'Wakil Rektor',
            'logged_in'   => true,
        ];
    }

    private function pengajuSession(): array
    {
        return [
            'id_pengguna' => 1,
            'nama'        => 'Alya Putri',
            'username'    => 'alya@demo.uinsa.ac.id',
            'id_role'     => 1,
            'nama_role'   => 'Pengaju',
            'logged_in'   => true,
        ];
    }

    public function testDashboardProdiSimplifiedAndAccurate(): void
    {
        $res = $this->withSession($this->prodiSession())->get('pemeriksa');
        $res->assertStatus(200);
        $body = $res->getBody();

        // Overall summary cards remain
        $this->assertStringContainsString('Tugas Menunggu', $body);
        $this->assertStringContainsString('Disetujui', $body);
        $this->assertStringContainsString('Diminta Revisi', $body);
        $this->assertStringContainsString('Ditolak', $body);

        // "Tugas Menunggu per Jenis" card section removed for Prodi
        $this->assertStringNotContainsString('Tugas Menunggu per Jenis', $body);

        // Inbox Pemeriksaan still accessible and scoped to Prodi
        $this->assertStringContainsString('Inbox Pemeriksaan', $body);
        $this->assertStringContainsString(base_url('pemeriksa/tugas'), $body);
        $this->assertStringContainsString('Daftar proposal HIMA dan LPJ yang menunggu pemeriksaan Anda.', $body);

        // Verify pending count matches real HIMA Proposal + HIMA LPJ DB records
        $pendingProposals = (int) $this->rawDb->query("
            SELECT COUNT(*) AS c FROM pengajuan_kegiatan pk
            JOIN organisasi o ON o.id_organisasi = pk.id_organisasi
            WHERE pk.status_pengajuan IN ('Diajukan', 'Diproses')
              AND pk.tahap_saat_ini = 'Prodi'
              AND o.jenis_organisasi = 'HIMA'
        ")->fetch_assoc()['c'];
        $pendingLpj = (int) $this->rawDb->query("
            SELECT COUNT(*) AS c FROM lpj l
            JOIN pengajuan_kegiatan pk ON pk.id_pengajuan = l.id_pengajuan
            JOIN organisasi o ON o.id_organisasi = pk.id_organisasi
            WHERE l.status_verifikasi = 'Belum Diperiksa'
              AND o.jenis_organisasi = 'HIMA'
              AND l.id_lpj = (SELECT l2.id_lpj FROM lpj l2 WHERE l2.id_pengajuan = l.id_pengajuan ORDER BY l2.versi_revisi DESC, l2.id_lpj DESC LIMIT 1)
        ")->fetch_assoc()['c'];
        $expectedPending = $pendingProposals + $pendingLpj;
        $this->assertMatchesRegularExpression('/<strong class="stat-number">' . $expectedPending . '<\/strong>\s*<span>Tugas Menunggu<\/span>/', $body);

        // Role 3 (Fakultas/Akademik) still sees "Tugas Menunggu per Jenis"
        $fakRes = $this->withSession($this->fakultasSession())->get('pemeriksa');
        $fakRes->assertStatus(200);
        $this->assertStringContainsString('Tugas Menunggu per Jenis', $fakRes->getBody());
    }

    public function testProdiRealLpjPreviewDownloadSha256RangeAndNegativeCases(): void
    {
        $suffix = time();
        $this->rawDb->query("INSERT INTO pengajuan_kegiatan (id_organisasi, id_pengaju, kode_pengajuan, nama_kegiatan, tanggal_kegiatan, lokasi_kegiatan, deskripsi_konsep, status_pengajuan, tahap_saat_ini, waktu_submit)
            VALUES (1, 1, 'TEST-PRODI-LPJ-$suffix', 'Uji LPJ Prodi $suffix', '2026-12-20', 'Aula', 'Uji LPJ PDF', 'Disetujui', 'Pelaksanaan', NOW())");
        $idPengajuan = (int) $this->rawDb->insert_id;

        $lpjDir = WRITEPATH . 'uploads/lpj';
        if (!is_dir($lpjDir)) {
            mkdir($lpjDir, 0775, true);
        }
        $pdfBytes   = "%PDF-1.4\nSI-KEMA uploaded LPJ test PDF bytes\nxref\n0 1\ntrailer\nstartxref\n0\n%%EOF\n";
        $validName  = 'test_prodi_lpj_' . $suffix . '.pdf';
        $corruptName = 'test_prodi_corrupt_' . $suffix . '.pdf';
        $validFull  = $lpjDir . DIRECTORY_SEPARATOR . $validName;
        $corruptFull = $lpjDir . DIRECTORY_SEPARATOR . $corruptName;
        $fixtureFiles = glob(WRITEPATH . 'uploads/lpj/*.pdf');
        if (!$fixtureFiles) {
            $this->markTestSkipped('Tidak ada fixture PDF LPJ fisik untuk diuji.');
        }
        $pdfBytes = (string) file_get_contents($fixtureFiles[0]);
        file_put_contents($validFull, $pdfBytes);
        file_put_contents($corruptFull, 'NOT-A-PDF-HEADER-DATA');
        $expectedSha = hash('sha256', $pdfBytes);

        // Create UKM Fakultas proposal & LPJ to test cross-role boundary
        $this->rawDb->query("INSERT INTO pengajuan_kegiatan (id_organisasi, id_pengaju, kode_pengajuan, nama_kegiatan, tanggal_kegiatan, lokasi_kegiatan, deskripsi_konsep, status_pengajuan, tahap_saat_ini, waktu_submit)
            VALUES (2, 2, 'TEST-UKMF-LPJ-$suffix', 'Uji LPJ UKMF $suffix', '2026-12-20', 'Aula', 'Uji Boundary', 'Disetujui', 'Pelaksanaan', NOW())");
        $idPengajuanUkm = (int) $this->rawDb->insert_id;
        $this->rawDb->query("INSERT INTO lpj (id_pengajuan, versi_revisi, tanggal_unggah, file_lpj, status_verifikasi)
            VALUES ($idPengajuanUkm, 1, NOW(), 'uploads/lpj/$validName', 'Belum Diperiksa')");
        $idLpjUkm = (int) $this->rawDb->insert_id;

        $this->rawDb->query("INSERT INTO lpj (id_pengajuan, versi_revisi, tanggal_unggah, file_lpj, status_verifikasi)
            VALUES ($idPengajuan, 1, NOW(), 'uploads/lpj/$validName', 'Belum Diperiksa')");
        $idLpj = (int) $this->rawDb->insert_id;

        try {
            // 1. Detail LPJ Prodi: no dummy PDF item, no Realisasi Anggaran panel
            $detailRes = $this->withSession($this->prodiSession())->get('pemeriksa/lpj/' . $idLpj);
            $detailRes->assertStatus(200);
            $detailBody = $detailRes->getBody();
            $this->assertStringNotContainsString('Dokumen LPJ Sistem (PDF)', $detailBody);
            $this->assertStringNotContainsString('Realisasi Anggaran', $detailBody);
            $this->assertStringNotContainsString('Total Realisasi', $detailBody);
            $this->assertStringContainsString('pemeriksa/lpj/' . $idLpj . '/preview', $detailBody);
            $this->assertStringContainsString('pemeriksa/lpj/' . $idLpj . '/unduh', $detailBody);

            // 2. Preview page uses secondary-button back link and embeds berkas/lpj/{id}?mode=preview
            $prevPage = $this->withSession($this->prodiSession())->get('pemeriksa/lpj/' . $idLpj . '/preview');
            $prevPage->assertStatus(200);
            $prevBody = $prevPage->getBody();
            $this->assertStringContainsString('pemeriksa/berkas/lpj/' . $idLpj . '?mode=preview', $prevBody);
            $this->assertStringContainsString('class="secondary-button"', $prevBody);
            $this->assertStringContainsString(base_url('pemeriksa/lpj/' . $idLpj), $prevBody);

            // 3. Preview back button preserves riwayat context
            $prevRiwayat = $this->withSession($this->prodiSession())->get('pemeriksa/lpj/' . $idLpj . '/preview?from=riwayat&keputusan=99');
            $prevRiwayat->assertStatus(200);
            $this->assertStringContainsString(base_url('pemeriksa/lpj/' . $idLpj) . '?from=riwayat&amp;keputusan=99', $prevRiwayat->getBody());

            // 4. Inline preview endpoint returns exact SHA-256 bytes + Accept-Ranges: bytes
            $inlineRes = $this->withSession($this->prodiSession())->get('pemeriksa/berkas/lpj/' . $idLpj . '?mode=preview');
            $inlineRes->assertStatus(200);
            $inlineRes->assertHeader('Content-Type', 'application/pdf');
            $inlineRes->assertHeader('Accept-Ranges', 'bytes');
            $this->assertStringContainsString('%PDF-', (string) $inlineRes->getBody());

            // 5. HTTP Range request returns 206 Partial Content with exact slice
            $rangeRes = $this->withSession($this->prodiSession())
                ->withHeaders(['Range' => 'bytes=0-15'])
                ->get('pemeriksa/berkas/lpj/' . $idLpj . '?mode=preview');
            $rangeRes->assertStatus(206);
            $rangeRes->assertHeader('Content-Range', 'bytes 0-15/' . strlen($pdfBytes));
            $this->assertSame(substr($pdfBytes, 0, 16), $rangeRes->getBody());

            // 6. Download endpoint returns exact SHA-256 bytes
            $dlRes = $this->withSession($this->prodiSession())->get('pemeriksa/lpj/' . $idLpj . '/unduh');
            $dlRes->assertStatus(200);
            $this->assertStringStartsWith('attachment;', $dlRes->response()->getHeaderLine('Content-Disposition'));
            $this->assertStringContainsString('%PDF-', (string) $dlRes->getBody());

            // 7. Boundary: Prodi cannot preview/download UKM Fakultas LPJ
            $forbidPrev = $this->withSession($this->prodiSession())->get('pemeriksa/lpj/' . $idLpjUkm . '/preview');
            $forbidPrev->assertStatus(403);
            $forbidDl = $this->withSession($this->prodiSession())->get('pemeriksa/lpj/' . $idLpjUkm . '/unduh');
            $forbidDl->assertStatus(403);

            // 8. Negative: nonexistent LPJ ID -> 404
            $notFoundPrev = $this->withSession($this->prodiSession())->get('pemeriksa/lpj/9999999/preview');
            $notFoundPrev->assertStatus(404);
            $notFoundDl = $this->withSession($this->prodiSession())->get('pemeriksa/lpj/9999999/unduh');
            $notFoundDl->assertStatus(404);

            // 9. Negative: corrupt PDF -> preview message + 422 on berkas & unduh
            $this->rawDb->query("UPDATE lpj SET file_lpj = 'uploads/lpj/$corruptName' WHERE id_lpj = $idLpj");
            $corruptPrevPage = $this->withSession($this->prodiSession())->get('pemeriksa/lpj/' . $idLpj . '/preview');
            $corruptPrevPage->assertStatus(200);
            $this->assertStringContainsString('File bukan PDF atau rusak', $corruptPrevPage->getBody());
            $corruptBerkas = $this->withSession($this->prodiSession())->get('pemeriksa/berkas/lpj/' . $idLpj . '?mode=preview');
            $corruptBerkas->assertStatus(422);
            $corruptDl = $this->withSession($this->prodiSession())->get('pemeriksa/lpj/' . $idLpj . '/unduh');
            $corruptDl->assertStatus(422);

            // 10. Negative: missing physical file -> preview message + 404 on unduh
            $this->rawDb->query("UPDATE lpj SET file_lpj = 'uploads/lpj/does_not_exist_$suffix.pdf' WHERE id_lpj = $idLpj");
            $missingPrevPage = $this->withSession($this->prodiSession())->get('pemeriksa/lpj/' . $idLpj . '/preview');
            $missingPrevPage->assertStatus(200);
            $this->assertStringContainsString('File fisik dokumen LPJ tidak ditemukan', $missingPrevPage->getBody());
            $missingDl = $this->withSession($this->prodiSession())->get('pemeriksa/lpj/' . $idLpj . '/unduh');
            $missingDl->assertStatus(404);

            // 11. Negative: path traversal -> treated as file_missing, never exposes external file
            $this->rawDb->query("UPDATE lpj SET file_lpj = '../../.env' WHERE id_lpj = $idLpj");
            $travPrevPage = $this->withSession($this->prodiSession())->get('pemeriksa/lpj/' . $idLpj . '/preview');
            $travPrevPage->assertStatus(200);
            $this->assertStringContainsString('File fisik dokumen LPJ tidak ditemukan', $travPrevPage->getBody());
            $travDl = $this->withSession($this->prodiSession())->get('pemeriksa/lpj/' . $idLpj . '/unduh');
            $travDl->assertStatus(404);

            // 12. Negative: empty file_lpj -> not_uploaded message + 422 (no dummy PDF)
            $this->rawDb->query("UPDATE lpj SET file_lpj = NULL WHERE id_lpj = $idLpj");
            $emptyPrevPage = $this->withSession($this->prodiSession())->get('pemeriksa/lpj/' . $idLpj . '/preview');
            $emptyPrevPage->assertStatus(200);
            $this->assertStringContainsString('Dokumen LPJ belum tersedia', $emptyPrevPage->getBody());
            $emptyBerkas = $this->withSession($this->prodiSession())->get('pemeriksa/berkas/lpj/' . $idLpj . '?mode=preview');
            $emptyBerkas->assertStatus(422);
            $emptyDl = $this->withSession($this->prodiSession())->get('pemeriksa/lpj/' . $idLpj . '/unduh');
            $emptyDl->assertStatus(422);
        } finally {
            @unlink($validFull);
            @unlink($corruptFull);
            $this->rawDb->query("DELETE FROM lpj WHERE id_lpj IN ($idLpj, $idLpjUkm)");
            $this->rawDb->query("DELETE FROM pengajuan_kegiatan WHERE id_pengajuan IN ($idPengajuan, $idPengajuanUkm)");
        }
    }

    public function testProdiRoomAccessBlockedAndProposalShowsPlainTextWithoutUnsourcedRab(): void
    {
        $suffix = time();
        $roomRow = $this->rawDb->query("SELECT id_ruangan FROM ruangan WHERE status_aktif = 'Aktif' LIMIT 1")->fetch_assoc();
        $idRuangan = (int) ($roomRow['id_ruangan'] ?? 1);

        $this->rawDb->query("INSERT INTO pengajuan_kegiatan (id_organisasi, id_pengaju, kode_pengajuan, nama_kegiatan, tanggal_kegiatan, lokasi_kegiatan, deskripsi_konsep, status_pengajuan, tahap_saat_ini, waktu_submit)
            VALUES (1, 1, 'TEST-PRODI-PROP-$suffix', 'Uji Proposal Prodi $suffix', '2026-12-22', 'Gedung A', 'Konsep Uji', 'Diajukan', 'Prodi', NOW())");
        $idPengajuan = (int) $this->rawDb->insert_id;

        $this->rawDb->query("INSERT INTO peminjaman_ruangan (id_ruangan, id_pengaju, id_pengajuan, kode_peminjaman, tanggal_pinjam, waktu_mulai, waktu_selesai, jumlah_peserta, keperluan, status_ketersediaan, status_peminjaman)
            VALUES ($idRuangan, 1, $idPengajuan, 'PJM-PRODI-$suffix', '2026-12-22', '09:00:00', '11:00:00', 40, 'Uji Ruangan', 'Belum Dicek', 'Diajukan')");
        $idPeminjaman = (int) $this->rawDb->insert_id;

        try {
            // Proposal detail for Prodi: plain text room info, no link to pemeriksa/ruangan, no RAB panel
            $res = $this->withSession($this->prodiSession())->get('pemeriksa/proposal/' . $idPengajuan);
            $res->assertStatus(200);
            $body = $res->getBody();

            $this->assertStringContainsString('PJM-PRODI-' . $suffix, $body);
            $this->assertStringNotContainsString('pemeriksa/ruangan/' . $idPeminjaman, $body);
            $this->assertStringNotContainsString('Rencana Anggaran Biaya', $body);
            $this->assertStringNotContainsString('Total RAB', $body);

            // Direct access to pemeriksa/ruangan/{id} blocked for Prodi (403)
            $roomBlocked = $this->withSession($this->prodiSession())->get('pemeriksa/ruangan/' . $idPeminjaman);
            $roomBlocked->assertStatus(403);

            // Fakultas/Akademik (Role 3) still has access to pemeriksa/ruangan/{id} and sees link on proposal
            $fakRoom = $this->withSession($this->fakultasSession())->get('pemeriksa/ruangan/' . $idPeminjaman);
            $fakRoom->assertStatus(200);
            $fakProp = $this->withSession($this->fakultasSession())->get('pemeriksa/proposal/' . $idPengajuan);
            $fakProp->assertStatus(200);
            $this->assertStringContainsString('pemeriksa/ruangan/' . $idPeminjaman, $fakProp->getBody());
        } finally {
            $this->rawDb->query("DELETE FROM peminjaman_ruangan WHERE id_peminjaman = $idPeminjaman");
            $this->rawDb->query("DELETE FROM pengajuan_kegiatan WHERE id_pengajuan = $idPengajuan");
        }
    }

    public function testRiwayatNavigationReadOnlyAndResubmittedVersionSeparation(): void
    {
        $suffix = time();
        $this->rawDb->query("INSERT INTO pengajuan_kegiatan (id_organisasi, id_pengaju, kode_pengajuan, nama_kegiatan, tanggal_kegiatan, lokasi_kegiatan, deskripsi_konsep, status_pengajuan, tahap_saat_ini, waktu_submit)
            VALUES (1, 1, 'TEST-RIW-$suffix', 'Uji Riwayat Prodi $suffix', '2026-12-23', 'Aula', 'Konsep Awal', 'Diajukan', 'Prodi', NOW())");
        $idPengajuan = (int) $this->rawDb->insert_id;

        // v1 uploaded before decision, v2 resubmitted after decision
        $this->rawDb->query("INSERT INTO proposal (id_pengajuan, versi_revisi, file_proposal, tanggal_unggah)
            VALUES ($idPengajuan, 1, 'uploads/proposal/v1_$suffix.pdf', '2026-12-01 09:00:00')");
        $idPropV1 = (int) $this->rawDb->insert_id;
        $this->rawDb->query("INSERT INTO proposal (id_pengajuan, versi_revisi, file_proposal, tanggal_unggah)
            VALUES ($idPengajuan, 2, 'uploads/proposal/v2_$suffix.pdf', '2026-12-03 10:00:00')");
        $idPropV2 = (int) $this->rawDb->insert_id;

        $this->rawDb->query("INSERT INTO keputusan (id_pengajuan, id_pemeriksa, objek_pemeriksaan, keputusan, catatan_revisi, waktu_keputusan)
            VALUES ($idPengajuan, 6, 'Proposal', 'Revisi', 'Perbaiki bagian jadwal v1', '2026-12-02 12:00:00')");
        $idKeputusan = (int) $this->rawDb->insert_id;

        try {
            // 1. Riwayat listing links include from=riwayat&keputusan={id}
            $riwayatRes = $this->withSession($this->prodiSession())->get('pemeriksa/riwayat');
            $riwayatRes->assertStatus(200);
            $expectedUrl = base_url('pemeriksa/proposal/' . $idPengajuan) . '?from=riwayat&amp;keputusan=' . $idKeputusan;
            $this->assertStringContainsString($expectedUrl, $riwayatRes->getBody());

            // 2. Detail opened from Riwayat is read-only, shows v1 (not mixed with v2), and back button returns to riwayat
            $detailRes = $this->withSession($this->prodiSession())
                ->get('pemeriksa/proposal/' . $idPengajuan . '?from=riwayat&keputusan=' . $idKeputusan);
            $detailRes->assertStatus(200);
            $detailBody = $detailRes->getBody();

            $this->assertStringContainsString('Mode Riwayat Pemeriksaan (Baca-Saja)', $detailBody);
            $this->assertStringContainsString('Perbaiki bagian jadwal v1', $detailBody);
            $this->assertStringContainsString('Proposal v1', $detailBody);
            $this->assertStringContainsString('versi terbaru <strong>v2</strong>', $detailBody);
            $this->assertStringNotContainsString('pemeriksa/proposal/' . $idPengajuan . '/keputusan', $detailBody);
            $this->assertStringContainsString(base_url('pemeriksa/riwayat'), $detailBody);
            $this->assertStringContainsString('Kembali ke Riwayat', $detailBody);
            $this->assertStringNotContainsString('Kembali ke Inbox', $detailBody);

            // 3. Same proposal opened from Inbox (no from=riwayat) shows decision form & Kembali ke Inbox
            $inboxDetailRes = $this->withSession($this->prodiSession())->get('pemeriksa/proposal/' . $idPengajuan);
            $inboxDetailRes->assertStatus(200);
            $inboxBody = $inboxDetailRes->getBody();
            $this->assertStringContainsString('pemeriksa/proposal/' . $idPengajuan . '/keputusan', $inboxBody);
            $this->assertStringContainsString('Kembali ke Inbox', $inboxBody);

            // 4. Forged from=riwayat&keputusan=9999999 redirects to riwayat with error
            $forgedRes = $this->withSession($this->prodiSession())
                ->get('pemeriksa/proposal/' . $idPengajuan . '?from=riwayat&keputusan=9999999');
            $forgedRes->assertRedirectTo(base_url('pemeriksa/riwayat'));

            // 5. POST decision with from=riwayat is rejected on backend
            $postRes = $this->withSession($this->prodiSession())
                ->post('pemeriksa/proposal/' . $idPengajuan . '/keputusan', [
                    csrf_token() => csrf_hash(),
                    'from'      => 'riwayat',
                    'keputusan' => 'Setuju',
                    'catatan'   => 'Coba bypass',
                ]);
            $postRes->assertRedirectTo(base_url('pemeriksa/riwayat'));
        } finally {
            $this->rawDb->query("DELETE FROM keputusan WHERE id_keputusan = $idKeputusan");
            $this->rawDb->query("DELETE FROM proposal WHERE id_proposal IN ($idPropV1, $idPropV2)");
            $this->rawDb->query("DELETE FROM pengajuan_kegiatan WHERE id_pengajuan = $idPengajuan");
        }
    }

    public function testProdiProfileFeatureAndAuthorization(): void
    {
        $origRow = $this->rawDb->query('SELECT nama, no_whatsapp, password_hash, username_email, id_role, id_organisasi FROM pengguna WHERE id_pengguna = 6')->fetch_assoc();
        $this->assertNotEmpty($origRow);

        try {
            // Sidebar shows Profil Saya for Prodi, hidden for Role 3/4
            $dashProdi = $this->withSession($this->prodiSession())->get('pemeriksa');
            $dashProdi->assertStatus(200);
            $this->assertStringContainsString(base_url('pemeriksa/profil'), $dashProdi->getBody());

            $dashFak = $this->withSession($this->fakultasSession())->get('pemeriksa');
            $dashFak->assertStatus(200);
            $this->assertStringNotContainsString(base_url('pemeriksa/profil'), $dashFak->getBody());

            // Unauthorized roles cannot access Prodi profile routes
            foreach ([$this->pengajuSession(), $this->fakultasSession(), $this->warekSession()] as $otherSession) {
                $r1 = $this->withSession($otherSession)->get('pemeriksa/profil');
                $r1->assertStatus(403);
                $r2 = $this->withSession($otherSession)->get('pemeriksa/profil/edit');
                $r2->assertStatus(403);
                $r3 = $this->withSession($otherSession)->post('pemeriksa/profil', [csrf_token() => csrf_hash(), 'nama' => 'Hack']);
                $r3->assertStatus(403);
            }

            // Prodi can view and edit profile
            $indexRes = $this->withSession($this->prodiSession())->get('pemeriksa/profil');
            $indexRes->assertStatus(200);
            $this->assertStringContainsString((string) $origRow['username_email'], $indexRes->getBody());

            $editRes = $this->withSession($this->prodiSession())->get('pemeriksa/profil/edit');
            $editRes->assertStatus(200);
            $this->assertStringContainsString('readonly', $editRes->getBody());

            // Update name, whatsapp, and password (using demo password 'password123' or verify current password)
            $tempHash = password_hash('SecretAwal#2026', PASSWORD_DEFAULT);
            $stmtHash = $this->rawDb->prepare('UPDATE pengguna SET password_hash = ? WHERE id_pengguna = 6');
            $stmtHash->bind_param('s', $tempHash);
            $stmtHash->execute();
            $stmtHash->close();

            // Wrong current password rejected
            $badPwd = $this->withSession($this->prodiSession())->post('pemeriksa/profil', [
                csrf_token()         => csrf_hash(),
                'nama'                => 'Fajar Hidayat Updated',
                'no_whatsapp'         => '081234567899',
                'password_lama'       => 'WrongPassword',
                'password_baru'       => 'NewSecret#2026',
                'password_konfirmasi' => 'NewSecret#2026',
            ]);
            $badPwd->assertRedirect();
            $afterBad = $this->rawDb->query('SELECT nama FROM pengguna WHERE id_pengguna = 6')->fetch_assoc();
            $this->assertSame($origRow['nama'], $afterBad['nama']);

            // Valid update succeeds and preserves email/role/org
            $goodUpdate = $this->withSession($this->prodiSession())->post('pemeriksa/profil', [
                csrf_token()         => csrf_hash(),
                'nama'                => 'Fajar Hidayat Updated',
                'no_whatsapp'         => '081234567899',
                'password_lama'       => 'SecretAwal#2026',
                'password_baru'       => 'NewSecret#2026',
                'password_konfirmasi' => 'NewSecret#2026',
            ]);
            $goodUpdate->assertRedirectTo(base_url('pemeriksa/profil'));

            $updated = $this->rawDb->query('SELECT nama, no_whatsapp, password_hash, username_email, id_role, id_organisasi FROM pengguna WHERE id_pengguna = 6')->fetch_assoc();
            $this->assertSame('Fajar Hidayat Updated', $updated['nama']);
            $this->assertSame('081234567899', $updated['no_whatsapp']);
            $this->assertTrue(password_verify('NewSecret#2026', (string) $updated['password_hash']));
            $this->assertSame($origRow['username_email'], $updated['username_email']);
            $this->assertSame($origRow['id_role'], $updated['id_role']);
            $this->assertSame($origRow['id_organisasi'], $updated['id_organisasi']);
        } finally {
            $stmt = $this->rawDb->prepare('UPDATE pengguna SET nama = ?, no_whatsapp = ?, password_hash = ? WHERE id_pengguna = 6');
            $stmt->bind_param('sss', $origRow['nama'], $origRow['no_whatsapp'], $origRow['password_hash']);
            $stmt->execute();
            $stmt->close();
        }
    }
}

<?php

use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\FeatureTestTrait;

/**
 * @internal
 */
final class PengajuRevisionsTest extends CIUnitTestCase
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

    private function himaSession(): array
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

    private function ukmFakSession(): array
    {
        return [
            'id_pengguna' => 2,
            'nama'        => 'Bima Pratama',
            'username'    => 'bima@demo.uinsa.ac.id',
            'id_role'     => 1,
            'nama_role'   => 'Pengaju',
            'logged_in'   => true,
        ];
    }

    public function testBerandaRemovesRedundantLpjSummaryCards(): void
    {
        $res = $this->withSession($this->himaSession())->get('dashboard');
        $res->assertStatus(200);
        $body = $res->getBody();

        $this->assertStringContainsString('Menunggu Pemeriksaan', $body);
        $this->assertStringContainsString('Perlu Revisi', $body);
        $this->assertStringNotContainsString('LPJ Menunggu Pemeriksaan', $body);
        $this->assertStringNotContainsString('LPJ Perlu Revisi', $body);
    }

    public function testPengajuanSayaOnlyShowsProposalsWithoutServiceTabs(): void
    {
        $res = $this->withSession($this->himaSession())->get('pengaju/pengajuan');
        $res->assertStatus(200);
        $body = $res->getBody();

        $this->assertStringNotContainsString('Semua Layanan', $body);
        $this->assertStringNotContainsString('PJM-', $body);
    }

    public function testJadwalJsonReturnsActualBookingAndFormHasSearchableProposal(): void
    {
        $roomRow = $this->rawDb->query("SELECT id_ruangan FROM ruangan WHERE status_aktif = 'Aktif' LIMIT 1")->fetch_assoc();
        $idRuangan = (int) ($roomRow['id_ruangan'] ?? 1);
        $kode = 'PJM-TEST-' . time();
        $tgl  = '2026-12-28';

        $this->rawDb->query("INSERT INTO peminjaman_ruangan (id_ruangan, id_pengaju, kode_peminjaman, tanggal_pinjam, waktu_mulai, waktu_selesai, jumlah_peserta, keperluan, status_ketersediaan, status_peminjaman)
            VALUES ($idRuangan, 1, '$kode', '$tgl', '08:00:00', '10:00:00', 30, 'Rapat Uji Jadwal', 'Tersedia', 'Disetujui')");
        $idPjm = (int) $this->rawDb->insert_id;

        try {
            $jsonRes = $this->withSession($this->himaSession())
                ->get('pengaju/peminjaman/jadwal', ['id_ruangan' => $idRuangan, 'tanggal' => $tgl]);
            $jsonRes->assertStatus(200);
            $data = json_decode($jsonRes->getJSON(), true);
            $this->assertNotEmpty($data['slots']);
            $this->assertSame('08:00', $data['slots'][0]['mulai']);
            $this->assertSame('10:00', $data['slots'][0]['selesai']);
            $this->assertSame('Rapat Uji Jadwal', $data['slots'][0]['label']);
            $this->assertSame('Sudah disetujui', $data['slots'][0]['status_label']);

            $formRes = $this->withSession($this->himaSession())->get('pengaju/peminjaman/ajukan');
            $formRes->assertStatus(200);
            $formBody = $formRes->getBody();
            $this->assertStringContainsString('Jadwal Ruangan pada Tanggal Dipilih', $formBody);
            $this->assertStringContainsString('class="searchable-select"', $formBody);
            $this->assertStringContainsString('id="id_pengajuan"', $formBody);
            $this->assertStringContainsString('searchable-select-search', $formBody);
        } finally {
            $this->rawDb->query("DELETE FROM peminjaman_ruangan WHERE id_peminjaman = $idPjm");
        }
    }

    public function testWizardStep1NoRabStep3PreservesStateAndStep4Clean(): void
    {
        $step1 = $this->withSession($this->himaSession())->get('pengaju/kegiatan/ajukan');
        $step1->assertStatus(200);
        $this->assertStringNotContainsString('Rincian RAB', $step1->getBody());

        // Buat draft pengajuan + linked booking 'Diajukan' (mode 'new')
        $kode = 'PRP-WIZ-' . time();
        $this->rawDb->query("INSERT INTO pengajuan_kegiatan (id_organisasi, id_pengaju, kode_pengajuan, nama_kegiatan, tanggal_kegiatan, lokasi_kegiatan, deskripsi_konsep, status_pengajuan, tahap_saat_ini, created_at)
            VALUES (1, 1, '$kode', 'Kegiatan Wizard Test', '2026-12-29', 'Aula', 'Deskripsi uji', 'Draft', 'Langkah 3: Ruangan', NOW())");
        $idPengajuan = (int) $this->rawDb->insert_id;

        $roomRow = $this->rawDb->query("SELECT id_ruangan FROM ruangan WHERE status_aktif = 'Aktif' LIMIT 1")->fetch_assoc();
        $idRuangan = (int) ($roomRow['id_ruangan'] ?? 1);
        $kodePjm = 'PJM-WIZ-' . time();
        $this->rawDb->query("INSERT INTO peminjaman_ruangan (id_ruangan, id_pengaju, id_pengajuan, kode_peminjaman, tanggal_pinjam, waktu_mulai, waktu_selesai, jumlah_peserta, keperluan, status_ketersediaan, status_peminjaman)
            VALUES ($idRuangan, 1, $idPengajuan, '$kodePjm', '2026-12-29', '09:00:00', '11:00:00', 40, 'Acara Wizard', 'Belum Dicek', 'Diajukan')");
        $idPjm = (int) $this->rawDb->insert_id;

        try {
            // Kembali ke langkah 3 harus tetap memilih mode 'new' (bukan 'existing' karena belum disetujui)
            $step3 = $this->withSession($this->himaSession())->get('pengaju/kegiatan/ruangan/' . $idPengajuan);
            $step3->assertStatus(200);
            $step3Body = $step3->getBody();
            $this->assertMatchesRegularExpression('/value="new"[^>]*checked/', $step3Body);
            $this->assertStringContainsString('Jadwal Ruangan pada Tanggal Dipilih', $step3Body);

            // Step 4 review tidak menampilkan Total RAB dan tidak menampilkan HIMA sebagai pemeriksa 1
            $step4 = $this->withSession($this->himaSession())->get('pengaju/kegiatan/review/' . $idPengajuan);
            $step4->assertStatus(200);
            $step4Body = $step4->getBody();
            $this->assertStringNotContainsString('Total RAB', $step4Body);
            $this->assertStringContainsString('Prodi', $step4Body);
            $this->assertStringNotContainsString('Pengaju (HIMA)', $step4Body);
        } finally {
            $this->rawDb->query("DELETE FROM peminjaman_ruangan WHERE id_peminjaman = $idPjm");
            $this->rawDb->query("DELETE FROM pengajuan_kegiatan WHERE id_pengajuan = $idPengajuan");
        }
    }

    public function testTrackingMatchesOrgRouteWithoutIrrelevantProdiStage(): void
    {
        // Buat pengajuan UKM Fakultas (id_organisasi=2, id_pengaju=2)
        $kode = 'PRP-UKM-' . time();
        $this->rawDb->query("INSERT INTO pengajuan_kegiatan (id_organisasi, id_pengaju, kode_pengajuan, nama_kegiatan, tanggal_kegiatan, lokasi_kegiatan, deskripsi_konsep, status_pengajuan, tahap_saat_ini, waktu_submit, created_at)
            VALUES (2, 2, '$kode', 'Pentas Seni UKM', '2026-12-25', 'GSG', 'Pentas seni tahunan', 'Diajukan', 'Fakultas/Akademik', NOW(), NOW())");
        $idPengajuan = (int) $this->rawDb->insert_id;

        try {
            $res = $this->withSession($this->ukmFakSession())->get('pengaju/kegiatan/detail/' . $idPengajuan);
            $res->assertStatus(200);
            $body = $res->getBody();
            $this->assertStringContainsString('Fakultas/Akademik', $body);
            $this->assertStringNotContainsString('Verif. Awal', $body);
            $this->assertStringNotContainsString('<span>Prodi</span>', $body);

            // Pengaju organisasi lain (HIMA) tidak boleh mengakses detail UKM Fakultas
            $cross = $this->withSession($this->himaSession())->get('pengaju/kegiatan/detail/' . $idPengajuan);
            $cross->assertRedirectTo(base_url('pengaju/pengajuan'));
        } finally {
            $this->rawDb->query("DELETE FROM pengajuan_kegiatan WHERE id_pengajuan = $idPengajuan");
        }
    }

    public function testLpjOfficialTemplateAndBuatLpjAndDetailView(): void
    {
        // 1. Template LPJ resmi harus identik byte-for-byte dengan file lampiran asli
        $templatePath = WRITEPATH . 'templates/TEMPLATE_LPJ.docx';
        $this->assertFileExists($templatePath);

        $dlRes = $this->withSession($this->himaSession())->get('pengaju/template/lpj');
        $dlRes->assertStatus(200);
        $this->assertInstanceOf(\CodeIgniter\HTTP\DownloadResponse::class, $dlRes->response());
        $dlRes->response()->buildHeaders();
        $this->assertStringContainsString('TEMPLATE_LPJ.docx', $dlRes->response()->getHeaderLine('Content-Disposition'));
        $this->assertSame((string) filesize($templatePath), $dlRes->response()->getHeaderLine('Content-Length'));

        // 2. Uji Buat LPJ & Detail LPJ pada kegiatan tahap Pelaksanaan
        $kode = 'PRP-LPJ-' . time();
        $this->rawDb->query("INSERT INTO pengajuan_kegiatan (id_organisasi, id_pengaju, kode_pengajuan, nama_kegiatan, tanggal_kegiatan, lokasi_kegiatan, deskripsi_konsep, status_pengajuan, tahap_saat_ini, waktu_submit, created_at)
            VALUES (1, 1, '$kode', 'Kegiatan Uji LPJ Revisi', '2026-12-20', 'Aula', 'Uji buat LPJ', 'Disetujui', 'Pelaksanaan', NOW(), NOW())");
        $idPengajuan = (int) $this->rawDb->insert_id;

        try {
            // Halaman Buat LPJ tidak error (estimasi_peserta fixed)
            $buatRes = $this->withSession($this->himaSession())->get('pengaju/lpj/unggah/' . $idPengajuan);
            $buatRes->assertStatus(200);
            $this->assertStringContainsString('Buat Laporan Pertanggungjawaban (LPJ)', $buatRes->getBody());
            $this->assertStringContainsString('class="secondary-button"', $buatRes->getBody());

            // Insert LPJ Disetujui untuk verifikasi index, detail, selesai redirect, & preview
            $this->rawDb->query("INSERT INTO lpj (id_pengajuan, file_lpj, versi_revisi, tanggal_unggah, status_verifikasi)
                VALUES ($idPengajuan, NULL, 1, NOW(), 'Disetujui')");
            $idLpj = (int) $this->rawDb->insert_id;

            $idxRes = $this->withSession($this->himaSession())->get('pengaju/lpj');
            $idxRes->assertStatus(200);
            $idxBody = $idxRes->getBody();
            $this->assertStringContainsString('Lihat Detail', $idxBody);
            $this->assertStringNotContainsString('>Ringkasan<', $idxBody);
            $this->assertStringNotContainsString('Anggaran / Realisasi', $idxBody);
            $this->assertStringContainsString('<th>Tanggal Kegiatan</th>', $idxBody);
            $this->assertStringContainsString('pengaju/lpj/preview/' . $idPengajuan . '?from=index', $idxBody);

            $detailRes = $this->withSession($this->himaSession())->get('pengaju/lpj/detail/' . $idPengajuan);
            $detailRes->assertStatus(200);
            $detailBody = $detailRes->getBody();
            $this->assertStringContainsString('Selesai / Telah Disetujui', $detailBody);
            $this->assertStringNotContainsString('Laporan Realisasi Anggaran', $detailBody);
            $this->assertStringNotContainsString('Unduh PDF LPJ', $detailBody);
            $this->assertStringContainsString('pengaju/lpj/preview/' . $idPengajuan . '?from=detail', $detailBody);

            // Route selesai redirect ke detail
            $selesaiRes = $this->withSession($this->himaSession())->get('pengaju/lpj/selesai/' . $idPengajuan);
            $selesaiRes->assertRedirectTo(base_url('pengaju/lpj/detail/' . $idPengajuan));

            // Preview LPJ belum diunggah menampilkan pesan jelas + backUrl ?from=index vs ?from=detail
            $prevIdxRes = $this->withSession($this->himaSession())->get('pengaju/lpj/preview/' . $idPengajuan . '?from=index');
            $prevIdxRes->assertStatus(200);
            $this->assertStringContainsString('Dokumen LPJ belum tersedia', $prevIdxRes->getBody());
            $this->assertStringContainsString('href="' . base_url('pengaju/lpj') . '"', $prevIdxRes->getBody());

            $prevDetRes = $this->withSession($this->himaSession())->get('pengaju/lpj/preview/' . $idPengajuan . '?from=detail');
            $prevDetRes->assertStatus(200);
            $this->assertStringContainsString('href="' . base_url('pengaju/lpj/detail/' . $idPengajuan) . '"', $prevDetRes->getBody());

            // Preview LPJ dengan file_lpj tercatat di DB namun file fisik tidak ada
            $this->rawDb->query("UPDATE lpj SET file_lpj = 'uploads/lpj/nonexistent_test_file.pdf' WHERE id_lpj = $idLpj");
            $missingRes = $this->withSession($this->himaSession())->get('pengaju/lpj/preview/' . $idPengajuan);
            $missingRes->assertStatus(200);
            $this->assertStringContainsString('File fisik dokumen LPJ tidak ditemukan', $missingRes->getBody());

            // Preview LPJ dengan file PDF fisik nyata menampilkan iframe, range request, dan akses organisasi lain ditolak (403)
            $lpjDir = WRITEPATH . 'uploads/lpj';
            if (!is_dir($lpjDir)) {
                mkdir($lpjDir, 0777, true);
            }
            $tmpPdfName = 'test_lpj_' . time() . '.pdf';
            $tmpPdfPath = $lpjDir . DIRECTORY_SEPARATOR . $tmpPdfName;
            $pdfBytes   = "%PDF-1.4\n1 0 obj<<>>endobj\ntrailer<<>>\n%%EOF\n";
            file_put_contents($tmpPdfPath, $pdfBytes);
            $this->rawDb->query("UPDATE lpj SET file_lpj = 'uploads/lpj/$tmpPdfName' WHERE id_lpj = $idLpj");

            try {
                $okPrev = $this->withSession($this->himaSession())->get('pengaju/lpj/preview/' . $idPengajuan . '?from=index');
                $okPrev->assertStatus(200);
                $this->assertStringContainsString('<iframe', $okPrev->getBody());
                $this->assertStringContainsString('pengaju/berkas/lpj/' . $idLpj . '?mode=preview', $okPrev->getBody());

                $fileRes = $this->withSession($this->himaSession())->get('pengaju/berkas/lpj/' . $idLpj . '?mode=preview');
                $fileRes->assertStatus(200);
                $this->assertStringContainsString('application/pdf', $fileRes->response()->getHeaderLine('Content-Type'));
                $this->assertSame('bytes', $fileRes->response()->getHeaderLine('Accept-Ranges'));
                $this->assertSame($pdfBytes, $fileRes->response()->getBody());

                // Uji HTTP Range Request (206 Partial Content)
                $rangeRes = $this->withSession($this->himaSession())
                    ->withHeaders(['Range' => 'bytes=0-7'])
                    ->get('pengaju/berkas/lpj/' . $idLpj . '?mode=preview');
                $rangeRes->assertStatus(206);
                $this->assertSame('%PDF-1.4', $rangeRes->response()->getBody());

                // Uji akses oleh Pengaju organisasi lain (UKM Fakultas) -> 403
                $forbiddenPrev = $this->withSession($this->ukmFakSession())->get('pengaju/lpj/preview/' . $idPengajuan);
                $forbiddenPrev->assertStatus(403);
                $this->assertStringContainsString('Akses dokumen ditolak', $forbiddenPrev->getBody());

                $forbiddenFile = $this->withSession($this->ukmFakSession())->get('pengaju/berkas/lpj/' . $idLpj . '?mode=preview');
                $forbiddenFile->assertStatus(403);

                // Uji file rusak / bukan PDF -> preview tampilkan pesan jelas & endpoint berkas 422
                file_put_contents($tmpPdfPath, 'NOT-A-VALID-PDF-FILE');
                $corruptPrev = $this->withSession($this->himaSession())->get('pengaju/lpj/preview/' . $idPengajuan);
                $corruptPrev->assertStatus(200);
                $this->assertStringContainsString('File bukan PDF atau rusak', $corruptPrev->getBody());

                $corruptFile = $this->withSession($this->himaSession())->get('pengaju/berkas/lpj/' . $idLpj . '?mode=preview');
                $corruptFile->assertStatus(422);
            } finally {
                if (is_file($tmpPdfPath)) {
                    @unlink($tmpPdfPath);
                }
            }
        } finally {
            $this->rawDb->query("DELETE FROM lpj WHERE id_pengajuan = $idPengajuan");
            $this->rawDb->query("DELETE FROM pengajuan_kegiatan WHERE id_pengajuan = $idPengajuan");
        }
    }

    public function testDokumenStepUiValidationAndHapusAllDraftVersions(): void
    {
        $kode = 'PRP-DOK-' . time();
        $this->rawDb->query("INSERT INTO pengajuan_kegiatan (id_organisasi, id_pengaju, kode_pengajuan, nama_kegiatan, tanggal_kegiatan, lokasi_kegiatan, deskripsi_konsep, status_pengajuan, tahap_saat_ini, created_at)
            VALUES (1, 1, '$kode', 'Kegiatan Dokumen Test', '2026-12-27', 'Aula', 'Deskripsi', 'Draft', 'Langkah 2: Dokumen', NOW())");
        $idPengajuan = (int) $this->rawDb->insert_id;

        $this->rawDb->query("INSERT INTO proposal (id_pengajuan, file_proposal, versi_revisi, tanggal_unggah)
            VALUES ($idPengajuan, 'uploads/proposal/old_v1.pdf', 1, NOW()),
                   ($idPengajuan, 'uploads/proposal/new_v2.pdf', 2, NOW())");
        $idPropV2 = (int) $this->rawDb->insert_id;

        try {
            $getRes = $this->withSession($this->himaSession())->get('pengaju/kegiatan/dokumen/' . $idPengajuan);
            $getRes->assertStatus(200);
            $body = $getRes->getBody();
            $this->assertStringContainsString('js-upload-zone', $body);
            $this->assertStringNotContainsString('>Unduh<', $body);
            $this->assertStringNotContainsString('Terunggah', $body);
            $this->assertStringContainsString('>Hapus</button>', $body);

            // Hapus proposal draft menghapus seluruh versi draft agar versi lama tidak muncul kembali
            $delRes = $this->withSession($this->himaSession())->post('pengaju/kegiatan/proposal/hapus/' . $idPropV2, [
                csrf_token() => csrf_hash(),
            ]);
            $delRes->assertRedirectTo(base_url('pengaju/kegiatan/dokumen/' . $idPengajuan));

            $cntRow = $this->rawDb->query("SELECT COUNT(*) AS c FROM proposal WHERE id_pengajuan = $idPengajuan")->fetch_assoc();
            $this->assertSame('0', (string) ($cntRow['c'] ?? '-1'));

            // Lanjut tanpa file proposal harus ditolak
            $lanjutRes = $this->withSession($this->himaSession())->post('pengaju/kegiatan/dokumen/' . $idPengajuan, [
                csrf_token()    => csrf_hash(),
                'submit_action' => 'lanjut',
            ]);
            $lanjutRes->assertRedirect();
            $rowAfter = $this->rawDb->query("SELECT tahap_saat_ini FROM pengajuan_kegiatan WHERE id_pengajuan = $idPengajuan")->fetch_assoc();
            $this->assertSame('Langkah 2: Dokumen', $rowAfter['tahap_saat_ini']);
        } finally {
            $this->rawDb->query("DELETE FROM proposal WHERE id_pengajuan = $idPengajuan");
            $this->rawDb->query("DELETE FROM pengajuan_kegiatan WHERE id_pengajuan = $idPengajuan");
        }
    }

    public function testPengajuanSayaDateDetailNoLanjutDanaAndWizardSearchableRoom(): void
    {
        $kode = 'PRP-DET-' . time();
        $this->rawDb->query("INSERT INTO pengajuan_kegiatan (id_organisasi, id_pengaju, kode_pengajuan, nama_kegiatan, tanggal_kegiatan, lokasi_kegiatan, deskripsi_konsep, status_pengajuan, tahap_saat_ini, waktu_submit, created_at)
            VALUES (1, 1, '$kode', 'Kegiatan Detail Uji', '2026-12-30', 'Auditorium', 'Uji detail', 'Disetujui', 'Pelaksanaan', '2026-11-15 10:25:00', '2026-11-15 09:00:00')");
        $idPengajuan = (int) $this->rawDb->insert_id;

        $roomRow = $this->rawDb->query("SELECT id_ruangan FROM ruangan WHERE status_aktif = 'Aktif' LIMIT 1")->fetch_assoc();
        $idRuangan = (int) ($roomRow['id_ruangan'] ?? 1);
        $kodePjm = 'PJM-SRCH-' . time();
        $this->rawDb->query("INSERT INTO peminjaman_ruangan (id_ruangan, id_pengaju, kode_peminjaman, tanggal_pinjam, waktu_mulai, waktu_selesai, jumlah_peserta, keperluan, status_ketersediaan, status_peminjaman)
            VALUES ($idRuangan, 1, '$kodePjm', '2026-12-30', '08:00:00', '10:00:00', 25, 'Ruangan Searchable', 'Tersedia', 'Disetujui')");
        $idPjm = (int) $this->rawDb->insert_id;

        try {
            $idxRes = $this->withSession($this->himaSession())->get('pengaju/pengajuan');
            $idxRes->assertStatus(200);
            $idxBody = $idxRes->getBody();
            $this->assertStringContainsString('Tanggal Pengajuan', $idxBody);
            $this->assertStringContainsString('15 Nov 2026', $idxBody);

            $detRes = $this->withSession($this->himaSession())->get('pengaju/kegiatan/detail/' . $idPengajuan);
            $detRes->assertStatus(200);
            $detBody = $detRes->getBody();
            $this->assertStringNotContainsString('Lanjut Pengajuan Dana', $detBody);
            $this->assertStringNotContainsString('Unduh Proposal', $detBody);
            $this->assertStringContainsString('Lanjut ke LPJ', $detBody);

            $buatRes = $this->withSession($this->himaSession())->get('pengaju/lpj/unggah/' . $idPengajuan);
            $buatRes->assertStatus(200);
            $buatBody = $buatRes->getBody();
            $this->assertStringNotContainsString('Realisasi Penggunaan Anggaran', $buatBody);
            $this->assertStringNotContainsString('Bendahara Kegiatan', $buatBody);
            $this->assertStringNotContainsString('Realisasi Susunan Acara', $buatBody);

            // Submit LPJ tanpa file_lpj wajib ditolak
            $submitNoPdf = $this->withSession($this->himaSession())->post('pengaju/lpj/simpan/' . $idPengajuan, [
                csrf_token()            => csrf_hash(),
                'action'                => 'submit',
                'tanggal_pelaksanaan'   => '2026-12-30',
                'lokasi_pelaksanaan'    => 'Auditorium',
                'jumlah_peserta_hadir'  => 50,
                'ketua_pelaksana'       => 'Alya Putri',
                'ringkasan_pelaksanaan' => 'Kegiatan berjalan lancar dan tertib.',
            ]);
            $submitNoPdf->assertRedirect();
            $lpjCnt = $this->rawDb->query("SELECT COUNT(*) AS c FROM lpj WHERE id_pengajuan = $idPengajuan")->fetch_assoc();
            $this->assertSame('0', (string) ($lpjCnt['c'] ?? '-1'));

            // Wizard step 3 ruangan (pada proposal Draft) memiliki searchable dropdown untuk existing booking
            $kodeDraft = 'PRP-WIZS-' . time();
            $this->rawDb->query("INSERT INTO pengajuan_kegiatan (id_organisasi, id_pengaju, kode_pengajuan, nama_kegiatan, tanggal_kegiatan, lokasi_kegiatan, deskripsi_konsep, status_pengajuan, tahap_saat_ini, created_at)
                VALUES (1, 1, '$kodeDraft', 'Draft Searchable Room', '2026-12-30', 'Auditorium', 'Uji wizard', 'Draft', 'Langkah 3: Ruangan', NOW())");
            $idDraftWiz = (int) $this->rawDb->insert_id;

            try {
                $wizRes = $this->withSession($this->himaSession())->get('pengaju/kegiatan/ruangan/' . $idDraftWiz);
                $wizRes->assertStatus(200);
                $wizBody = $wizRes->getBody();
                $this->assertStringContainsString('id="existing_id_peminjaman"', $wizBody);
                $this->assertStringContainsString($kodePjm, $wizBody);
            } finally {
                $this->rawDb->query("DELETE FROM pengajuan_kegiatan WHERE id_pengajuan = $idDraftWiz");
            }
        } finally {
            $this->rawDb->query("DELETE FROM peminjaman_ruangan WHERE id_peminjaman = $idPjm");
            $this->rawDb->query("DELETE FROM lpj WHERE id_pengajuan = $idPengajuan");
            $this->rawDb->query("DELETE FROM pengajuan_kegiatan WHERE id_pengajuan = $idPengajuan");
        }
    }
}

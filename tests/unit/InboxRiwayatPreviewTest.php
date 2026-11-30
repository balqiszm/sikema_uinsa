<?php

use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\FeatureTestTrait;

/**
 * @internal
 */
final class InboxRiwayatPreviewTest extends CIUnitTestCase
{
    use FeatureTestTrait;

    protected function setUp(): void
    {
        parent::setUp();
        $dbConfig = config('Database');
        $dbConfig->tests = $dbConfig->default;
        \Config\Database::connect('tests');
    }

    private function sessionForRole(int $userId, int $roleId, string $roleName, string $name): array
    {
        return [
            'id_pengguna' => $userId,
            'nama'        => $name,
            'username'    => strtolower($roleName) . '@demo.uinsa.ac.id',
            'id_role'     => $roleId,
            'nama_role'   => $roleName,
            'logged_in'   => true,
        ];
    }

    public function testSidebarHasNoDuplicateDashboardForAllExaminerRoles(): void
    {
        $roles = [
            [6, 2, 'Prodi', 'Fajar Hidayat'],
            [7, 3, 'Fakultas/Akademik', 'Gita Ananda'],
            [8, 4, 'Wakil Rektor', 'Hadi Wijaya'],
        ];

        foreach ($roles as [$uid, $rid, $rname, $uname]) {
            $res = $this->withSession($this->sessionForRole($uid, $rid, $rname, $uname))
                ->get('pemeriksa');
            $res->assertStatus(200);
            $body = $res->getBody();

            $this->assertStringContainsString('Dashboard ' . $rname, $body);
            $this->assertStringNotContainsString('<span>Beranda</span>', $body, "Role {$rname} tidak boleh memiliki menu Beranda duplikat.");
        }
    }

    public function testInboxSortingFilteringAndNoSideDropdownAcrossRoles(): void
    {
        // Fakultas/Akademik (Role 3)
        $res = $this->withSession($this->sessionForRole(7, 3, 'Fakultas/Akademik', 'Gita Ananda'))
            ->get('pemeriksa/tugas?sort=nomor&dir=asc');
        $res->assertStatus(200);
        $body = $res->getBody();

        // Pastikan tidak ada select filter di dalam form search bar (.review-filter)
        if (preg_match('/<form[^>]*class="review-filter"[^>]*>(.*?)<\/form>/s', $body, $m)) {
            $this->assertStringNotContainsString('<select', $m[1], 'Tidak boleh ada dropdown filter di samping search bar.');
        }

        // Pastikan kolom Pengajuan bukan link sorting
        $this->assertStringContainsString('<th>Pengajuan</th>', $body);
        $this->assertStringContainsString('sort=nomor&amp;dir=desc', $body);
        $this->assertStringContainsString('sort=waktu&amp;dir=asc', $body);

        // Uji filter kategori di Inbox Prodi (Role 2) hanya menampilkan jenis Proposal & LPJ
        $resProdi = $this->withSession($this->sessionForRole(6, 2, 'Prodi', 'Fajar Hidayat'))
            ->get('pemeriksa/tugas');
        $resProdi->assertStatus(200);
        $prodiBody = $resProdi->getBody();
        $this->assertStringContainsString('<option value="proposal"', $prodiBody);
        $this->assertStringContainsString('<option value="lpj"', $prodiBody);
        $this->assertStringNotContainsString('<option value="ruangan"', $prodiBody);
        $this->assertStringNotContainsString('<option value="dana"', $prodiBody);

        // Uji filter kategori di Inbox Wakil Rektor (Role 4) hanya menampilkan Proposal, Dana, LPJ (bukan Ruangan)
        $resWarek = $this->withSession($this->sessionForRole(8, 4, 'Wakil Rektor', 'Hadi Wijaya'))
            ->get('pemeriksa/tugas');
        $resWarek->assertStatus(200);
        $warekBody = $resWarek->getBody();
        $this->assertStringContainsString('<option value="proposal"', $warekBody);
        $this->assertStringContainsString('<option value="dana"', $warekBody);
        $this->assertStringNotContainsString('<option value="ruangan"', $warekBody);
    }

    public function testRiwayatSortingAndCategoryFilters(): void
    {
        $res = $this->withSession($this->sessionForRole(7, 3, 'Fakultas/Akademik', 'Gita Ananda'))
            ->get('pemeriksa/riwayat?sort=nomor&dir=asc&keputusan=Setuju');
        $res->assertStatus(200);
        $body = $res->getBody();

        $this->assertStringContainsString('<th>Pengajuan</th>', $body);
        $this->assertStringContainsString('name="objek"', $body);
        $this->assertStringContainsString('name="keputusan"', $body);
        $this->assertStringContainsString('name="org"', $body);
        $this->assertStringContainsString('sort=nomor&amp;dir=desc', $body);
    }

    public function testDocumentPreviewAccessControlAndInlineHeaders(): void
    {
        // Cari salah satu file proposal fisik yang ada di DB
        $db  = new \mysqli('localhost', 'root', '', 'sikema_uinsa');
        $row = $db->query("SELECT pr.id_proposal, pr.file_proposal, o.jenis_organisasi 
                           FROM proposal pr 
                           JOIN pengajuan_kegiatan pk ON pk.id_pengajuan = pr.id_pengajuan 
                           JOIN organisasi o ON o.id_organisasi = pk.id_organisasi 
                           WHERE o.jenis_organisasi = 'HIMA' 
                           ORDER BY pr.id_proposal DESC LIMIT 1")->fetch_assoc();
        $db->close();

        if (!$row || !is_file(WRITEPATH . ltrim((string) $row['file_proposal'], '/\\'))) {
            $this->markTestSkipped('Tidak ada file proposal HIMA fisik untuk diuji.');
        }

        $idProposal = (int) $row['id_proposal'];

        // 1. Unauthenticated -> redirect ke login
        $unauth = $this->get('pemeriksa/berkas/proposal/' . $idProposal . '?mode=preview');
        $unauth->assertRedirectTo(base_url('login'));

        // 2. Prodi (berhak untuk HIMA) -> 200 inline PDF
        $prodiRes = $this->withSession($this->sessionForRole(6, 2, 'Prodi', 'Fajar Hidayat'))
            ->get('pemeriksa/berkas/proposal/' . $idProposal . '?mode=preview');
        $prodiRes->assertStatus(200);
        $prodiRes->assertHeader('Content-Type', 'application/pdf');
        $this->assertStringStartsWith('inline;', $prodiRes->response()->getHeaderLine('Content-Disposition'));

        // 3. Wakil Rektor (TIDAK berhak untuk HIMA) -> 404 PageNotFoundException
        $this->expectException(\CodeIgniter\Exceptions\PageNotFoundException::class);
        $this->withSession($this->sessionForRole(8, 4, 'Wakil Rektor', 'Hadi Wijaya'))
            ->get('pemeriksa/berkas/proposal/' . $idProposal . '?mode=preview');
    }
}

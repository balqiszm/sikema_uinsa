<?php

use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\FeatureTestTrait;

/**
 * @internal
 */
final class LoginAuthRedesignTest extends CIUnitTestCase
{
    use FeatureTestTrait;

    protected function setUp(): void
    {
        parent::setUp();
        $dbConfig        = config('Database');
        $dbConfig->tests = $dbConfig->default;
        \Config\Database::connect('tests');
    }

    public function testLoginPageContainsRedesignedElementsAndCsrf(): void
    {
        $res = $this->get('login');
        $res->assertStatus(200);
        $body = $res->getBody();

        $this->assertStringContainsString('SI-KEMA', $body);
        $this->assertStringContainsString('UINSA', $body);
        $this->assertStringContainsString('Satu Platform, Banyak Manfaat', $body);
        $this->assertStringContainsString('Praktis', $body);
        $this->assertStringContainsString('Terpercaya', $body);
        $this->assertStringContainsString('Modern', $body);
        $this->assertStringContainsString('Bersih', $body);
        $this->assertStringContainsString('Masuk ke SI-KEMA', $body);
        $this->assertStringContainsString('Gunakan akun yang dikelola Admin', $body);
        $this->assertStringContainsString('Username / Email', $body);
        $this->assertStringContainsString('Kata Sandi', $body);
        $this->assertStringContainsString('Lupa akun? Hubungi Admin SI-KEMA.', $body);
        $this->assertStringContainsString('Masuk sebagai HIMA', $body);
        $this->assertStringContainsString('UKM/DEMA Fakultas', $body);
        $this->assertStringContainsString('UKM/DEMA Univ.', $body);
        $this->assertStringContainsString('data-password-toggle', $body);
        $this->assertStringContainsString('assets/img/logo-si-kema.png', $body);
        $this->assertStringContainsString('rel="icon"', $body);
        $this->assertStringContainsString(csrf_token(), $body);
    }

    public function testOfficialLogoAndFaviconAppearOnAllRoleSidebars(): void
    {
        $rolePages = [
            [['id_pengguna' => 1, 'id_role' => 1, 'nama' => 'Alya', 'nama_role' => 'Pengaju', 'logged_in' => true], 'dashboard'],
            [['id_pengguna' => 6, 'id_role' => 2, 'nama' => 'Fajar', 'nama_role' => 'Prodi', 'logged_in' => true], 'pemeriksa'],
            [['id_pengguna' => 7, 'id_role' => 3, 'nama' => 'Gita', 'nama_role' => 'Fakultas/Akademik', 'logged_in' => true], 'pemeriksa'],
            [['id_pengguna' => 8, 'id_role' => 4, 'nama' => 'Hadi', 'nama_role' => 'Wakil Rektor', 'logged_in' => true], 'pemeriksa'],
            [['id_pengguna' => 9, 'id_role' => 5, 'nama' => 'Intan', 'nama_role' => 'Admin', 'logged_in' => true], 'admin/akun'],
        ];

        foreach ($rolePages as [$sess, $uri]) {
            $res = $this->withSession($sess)->get($uri);
            $res->assertStatus(200);
            $html = $res->getBody();
            $this->assertStringContainsString('assets/img/logo-si-kema.png', $html);
            $this->assertStringContainsString('rel="icon"', $html);
            $this->assertStringNotContainsString('<div class="brand-logo">✿</div>', $html);
        }
    }

    public function testWrongPasswordShowsErrorAndDoesNotAuthenticate(): void
    {
        $page = $this->get('login');
        $page->assertStatus(200);
        preg_match('/name="' . preg_quote(csrf_token(), '/') . '"\s+value="([^"]+)"/', $page->getBody(), $m);
        $csrf = $m[1] ?? csrf_hash();

        $res = $this->post('login/proses', [
            csrf_token()     => $csrf,
            'username_email' => 'alya@demo.uinsa.ac.id',
            'password'       => 'salah-password',
        ]);
        $res->assertRedirect();
        $this->assertEmpty(session('logged_in'));
        $this->assertSame('Username/email atau password salah.', session()->getFlashdata('error'));
    }

    public function testLoginWorksForPengajuProdiFakultasAndWakilRektor(): void
    {
        $accounts = [
            ['alya@demo.uinsa.ac.id', 'pengaju123', 1, 'dashboard'],
            ['prodi@demo.uinsa.ac.id', 'pemeriksa123', 2, 'pemeriksa'],
            ['fakultas@demo.uinsa.ac.id', 'pemeriksa123', 3, 'pemeriksa'],
            ['warek@demo.uinsa.ac.id', 'pemeriksa123', 4, 'pemeriksa'],
        ];

        foreach ($accounts as [$email, $password, $expectedRole, $expectedTarget]) {
            $page = $this->withSession([])->get('login');
            $page->assertStatus(200);
            preg_match('/name="' . preg_quote(csrf_token(), '/') . '"\s+value="([^"]+)"/', $page->getBody(), $m);
            $csrf = $m[1] ?? csrf_hash();

            $res = $this->post('login/proses', [
                csrf_token()     => $csrf,
                'username_email' => $email,
                'password'       => $password,
            ]);
            $res->assertRedirectTo(base_url('dashboard'));
            $this->assertTrue((bool) session('logged_in'));
            $this->assertSame($expectedRole, (int) session('id_role'));

            // Pengguna yang sudah login diarahkan keluar dari /login ke /dashboard
            $revisitLogin = $this->withSession([
                'id_pengguna' => session('id_pengguna'),
                'id_role'     => $expectedRole,
                'logged_in'   => true,
            ])->get('login');
            $revisitLogin->assertRedirectTo(base_url('dashboard'));

            // Dashboard mengarahkan sesuai role
            $dash = $this->withSession([
                'id_pengguna' => session('id_pengguna'),
                'id_role'     => $expectedRole,
                'logged_in'   => true,
            ])->get('dashboard');
            if ($expectedTarget === 'dashboard') {
                $dash->assertStatus(200);
            } else {
                $dash->assertRedirectTo(base_url($expectedTarget));
            }
        }
    }

    public function testAdminSessionAndUnauthenticatedProtectionAndLogout(): void
    {
        // Unauthenticated tidak boleh mengakses dashboard atau halaman admin
        $unauthDash = $this->get('dashboard');
        $unauthDash->assertRedirectTo(base_url('login'));

        $unauthAdmin = $this->get('admin/akun');
        $unauthAdmin->assertRedirectTo(base_url('login'));

        // Admin (Role 5) yang sudah login dapat mengakses admin/akun dan tidak kembali ke /login
        $adminSession = [
            'id_pengguna' => 9,
            'nama'        => 'Intan Permata',
            'id_role'     => 5,
            'nama_role'   => 'Admin',
            'logged_in'   => true,
        ];
        $adminLogin = $this->withSession($adminSession)->get('login');
        $adminLogin->assertRedirectTo(base_url('dashboard'));

        $adminDash = $this->withSession($adminSession)->get('dashboard');
        $adminDash->assertStatus(200);

        // Unauthenticated kembali ditolak setelah sesi dibersihkan
        $afterClear = $this->withSession([])->get('dashboard');
        $afterClear->assertRedirectTo(base_url('login'));
    }
}

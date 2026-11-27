<?php

namespace App\Controllers;

use App\Models\PenggunaModel;

class AuthController extends BaseController
{
    public function login()
    {
        // Jika sudah login, langsung ke dashboard
        if (session()->get('logged_in')) {
            return redirect()->to(base_url('dashboard'));
        }

        return view('auth/login');
    }

    public function prosesLogin()
    {
        $username = $this->request->getPost('username_email');
        $password = $this->request->getPost('password');

        // Validasi input
        if (empty($username) || empty($password)) {
            return redirect()->back()
                ->withInput()
                ->with('error', 'Username/email dan password wajib diisi.');
        }

        $penggunaModel = new PenggunaModel();

        // Cari akun berdasarkan username atau email
        $akun = $penggunaModel
            ->where('username_email', $username)
            ->first();

        // Periksa akun dan password
        if (!$akun || !password_verify($password, $akun['password_hash'])) {
            return redirect()->back()
                ->withInput()
                ->with('error', 'Username/email atau password salah.');
        }

        // Periksa status akun
        if ($akun['status_akun'] !== 'Aktif') {
            return redirect()->back()
                ->with('error', 'Akun kamu tidak aktif atau diblokir.');
        }

        // Ambil informasi role
        $db = \Config\Database::connect();

        $role = $db->table('role')
            ->where('id_role', $akun['id_role'])
            ->get()
            ->getRowArray();

        // Simpan data login ke session
        session()->set([
            'id_pengguna' => $akun['id_pengguna'],
            'nama'        => $akun['nama'],
            'username'    => $akun['username_email'],
            'id_role'     => $akun['id_role'],
            'nama_role'   => $role['nama_role'] ?? '',
            'logged_in'   => true,
        ]);

        // Perbarui waktu login terakhir
        $penggunaModel->update($akun['id_pengguna'], [
            'last_login' => date('Y-m-d H:i:s'),
        ]);

        return redirect()->to(base_url('dashboard'));
    }

    public function logout()
    {
        session()->destroy();

        return redirect()->to(base_url('login'))
            ->with('success', 'Kamu berhasil logout.');
    }
}

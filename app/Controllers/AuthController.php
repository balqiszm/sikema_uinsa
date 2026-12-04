<?php

namespace App\Controllers;

use App\Models\PenggunaModel;

class AuthController extends BaseController
{
    public function showLogin()
    {
        // Always display the login view, even if a user is already logged in.
        // This route is used for the root URL '/' as required.
        return view('auth/login');
    }

   public function login()
    {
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
        // Explicitly clear all authentication related session data
        $keys = ['id_pengguna', 'nama', 'username', 'id_role', 'nama_role', 'logged_in'];
        foreach ($keys as $key) {
            session()->remove($key);
        }
        // Destroy the entire session to prevent any leftover data
        session()->destroy();

        // Regenerate session ID for security
        session()->start(); // start a new session
        session()->regenerate();

        return redirect()->to(base_url('login'))
            ->with('success', 'Kamu berhasil logout.');
    }
}

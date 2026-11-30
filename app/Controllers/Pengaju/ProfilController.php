<?php

namespace App\Controllers\Pengaju;

use App\Models\PenggunaModel;

class ProfilController extends BasePengajuController
{
    public function index()
    {
        $pengaju = $this->getCurrentPengaju();
        $idPengguna = (int) session()->get('id_pengguna');
        $akun = (new PenggunaModel())->find($idPengguna);

        if (!$pengaju || !$akun || (int) $akun['id_role'] !== 1) {
            return redirect()->to(base_url('dashboard'))
                ->with('error', 'Profil pengaju tidak ditemukan.');
        }

        return view('pengaju/profil/index', [
            'pengaju' => $pengaju,
            'akun'    => $akun,
        ]);
    }

    public function edit()
    {
        $pengaju = $this->getCurrentPengaju();
        $idPengguna = (int) session()->get('id_pengguna');
        $akun = (new PenggunaModel())->find($idPengguna);

        if (!$pengaju || !$akun || (int) $akun['id_role'] !== 1) {
            return redirect()->to(base_url('dashboard'))
                ->with('error', 'Profil pengaju tidak ditemukan.');
        }

        return view('pengaju/profil/edit', [
            'pengaju' => $pengaju,
            'akun'    => $akun,
        ]);
    }

    public function update()
    {
        $idPengguna = (int) session()->get('id_pengguna');
        $penggunaModel = new PenggunaModel();
        $akun = $penggunaModel->find($idPengguna);

        if (!$akun || (int) $akun['id_role'] !== 1) {
            return redirect()->to(base_url('dashboard'))
                ->with('error', 'Profil pengaju tidak ditemukan.');
        }

        $nama = trim((string) $this->request->getPost('nama'));
        $namaLength = mb_strlen($nama);
        if ($namaLength < 3 || $namaLength > 150) {
            return redirect()->back()->withInput()
                ->with('errors', ['Nama wajib diisi dengan panjang 3 sampai 150 karakter.']);
        }

        $noWhatsApp = trim((string) $this->request->getPost('no_whatsapp'));
        $passwordLama = (string) $this->request->getPost('password_lama');
        $passwordBaru = (string) $this->request->getPost('password_baru');
        $passwordKonfirmasi = (string) $this->request->getPost('password_konfirmasi');
        $errors = [];

        if ($noWhatsApp !== '' && !preg_match('/^\+?[0-9][0-9\s()-]{6,23}$/', $noWhatsApp)) {
            $errors[] = 'Nomor WhatsApp hanya boleh berisi angka, spasi, +, tanda kurung, atau tanda hubung.';
        }

        if ($passwordLama !== '' || $passwordBaru !== '' || $passwordKonfirmasi !== '') {
            if (!password_verify($passwordLama, (string) $akun['password_hash'])) {
                $errors[] = 'Kata sandi saat ini tidak sesuai.';
            }
            if (strlen($passwordBaru) < 8) {
                $errors[] = 'Kata sandi baru minimal 8 karakter.';
            }
            if ($passwordBaru !== $passwordKonfirmasi) {
                $errors[] = 'Konfirmasi kata sandi baru tidak sama.';
            }
        }

        if ($errors !== []) {
            return redirect()->back()->withInput()->with('errors', $errors);
        }

        $data = [
            'nama'        => $nama,
            'no_whatsapp' => $noWhatsApp,
        ];
        if ($passwordBaru !== '') {
            $data['password_hash'] = password_hash($passwordBaru, PASSWORD_DEFAULT);
        }

        if (!$penggunaModel->update($idPengguna, $data)) {
            return redirect()->back()->withInput()
                ->with('error', 'Profil gagal disimpan. Silakan coba lagi.');
        }

        session()->set('nama', $nama);

        return redirect()->to(base_url('pengaju/profil'))
            ->with('success', 'Profil berhasil diperbarui.');
    }
}

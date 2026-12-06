<?php

namespace App\Controllers;

use App\Models\PenggunaModel;

class PemeriksaProfilController extends BaseController
{
    public function index()
    {
        $profil = $this->getCurrentPemeriksaProfile();
        if (!$profil) {
            return $this->forbiddenOrRedirect();
        }

        return view('pemeriksa/profil/index', [
            'profil' => $profil,
        ]);
    }

    public function edit()
    {
        $profil = $this->getCurrentPemeriksaProfile();
        if (!$profil) {
            return $this->forbiddenOrRedirect();
        }

        return view('pemeriksa/profil/edit', [
            'profil' => $profil,
        ]);
    }

    public function update()
    {
        $idPengguna    = (int) session()->get('id_pengguna');
        $penggunaModel = new PenggunaModel();
        $akun          = $penggunaModel->find($idPengguna);

        if (
            !$akun
            || (int) $akun['id_pengguna'] !== $idPengguna
            || !in_array((int) $akun['id_role'], [2, 3, 4], true)
            || !in_array((int) session()->get('id_role'), [2, 3, 4], true)
        ) {
            return $this->forbiddenOrRedirect();
        }

        $nama       = trim((string) $this->request->getPost('nama'));
        $namaLength = mb_strlen($nama);
        $errors     = [];

        if ($namaLength < 3 || $namaLength > 150) {
            $errors[] = 'Nama wajib diisi dengan panjang 3 sampai 150 karakter.';
        }

        $noWhatsApp         = trim((string) $this->request->getPost('no_whatsapp'));
        $passwordLama       = (string) $this->request->getPost('password_lama');
        $passwordBaru       = (string) $this->request->getPost('password_baru');
        $passwordKonfirmasi = (string) $this->request->getPost('password_konfirmasi');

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
            'no_whatsapp' => $noWhatsApp !== '' ? $noWhatsApp : null,
        ];
        if ($passwordBaru !== '') {
            $data['password_hash'] = password_hash($passwordBaru, PASSWORD_DEFAULT);
        }

        if (!$penggunaModel->update($idPengguna, $data)) {
            return redirect()->back()->withInput()
                ->with('error', 'Profil gagal disimpan. Silakan coba lagi.');
        }

        session()->set('nama', $nama);

        return redirect()->to(base_url('pemeriksa/profil'))
            ->with('success', 'Profil berhasil diperbarui.');
    }

    private function getCurrentPemeriksaProfile(): ?array
    {
        if (!in_array((int) session()->get('id_role'), [2, 3, 4], true)) {
            return null;
        }

        $idPengguna = (int) session()->get('id_pengguna');
        if ($idPengguna <= 0) {
            return null;
        }

        $row = \Config\Database::connect()
            ->table('pengguna p')
            ->select('p.*, r.nama_role, o.nama_organisasi, o.jenis_organisasi, o.prodi_fakultas_induk')
            ->join('role r', 'r.id_role = p.id_role', 'inner')
            ->join('organisasi o', 'o.id_organisasi = p.id_organisasi', 'left')
            ->where('p.id_pengguna', $idPengguna)
            ->whereIn('p.id_role', [2, 3, 4])
            ->get()
            ->getRowArray();

        return $row ?: null;
    }

    private function forbiddenOrRedirect()
    {
        if (!in_array((int) session()->get('id_role'), [2, 3, 4], true)) {
            $body = is_file(APPPATH . 'Views/errors/403.php')
                ? view('errors/403')
                : '403 Forbidden – Akses tidak diperbolehkan.';
            return $this->response->setStatusCode(403)->setBody($body);
        }

        return redirect()->to(base_url('pemeriksa'))
            ->with('error', 'Profil pemeriksa tidak ditemukan.');
    }
}

<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Models\PenggunaModel;

class TambahAkunController extends BaseController
{
    public function index()
    {
        $db = \Config\Database::connect();

        $data['role'] = $db->table('role')
            ->orderBy('nama_role', 'ASC')
            ->get()
            ->getResultArray();

        $data['organisasi'] = $db->table('organisasi')
            ->where('status_aktif', 'Aktif')
            ->orderBy('nama_organisasi', 'ASC')
            ->get()
            ->getResultArray();

        return view('admin/akun/tambah', $data);
    }

    public function simpan()
    {
        $rules = [
            'nama' => 'required',
            'username_email' => 'required|valid_email|is_unique[pengguna.username_email]',
            'password' => 'required|min_length[8]',
            'id_role' => 'required|integer',
            'status_akun' => 'required',
        ];

        if (!$this->validate($rules)) {
            return redirect()->back()
                ->withInput()
                ->with('errors', $this->validator->getErrors());
        }

        $model = new PenggunaModel();

        $model->insert([
            'nama' => $this->request->getPost('nama'),
            'username_email' => $this->request->getPost('username_email'),
            'password_hash' => password_hash(
                $this->request->getPost('password'),
                PASSWORD_DEFAULT
            ),
            'id_role' => $this->request->getPost('id_role'),
            'id_organisasi' => $this->request->getPost('id_organisasi') ?: null,
            'no_whatsapp' => $this->request->getPost('no_whatsapp'),
            'status_akun' => $this->request->getPost('status_akun'),
        ]);

        return redirect()->to(base_url('admin/akun'))
            ->with('success', 'Akun berhasil ditambahkan.');
    }


    public function edit($id)
    {
        $penggunaModel = new PenggunaModel();

        $data['akun'] = $penggunaModel->find($id);

        if (!$data['akun']) {
            return redirect()->to(base_url('admin/akun'))
                ->with('error', 'Akun tidak ditemukan.');
        }

        $db = \Config\Database::connect();

        $data['role'] = $db->table('role')
            ->orderBy('nama_role', 'ASC')
            ->get()
            ->getResultArray();

        $data['organisasi'] = $db->table('organisasi')
            ->where('status_aktif', 'Aktif')
            ->orderBy('nama_organisasi', 'ASC')
            ->get()
            ->getResultArray();

        return view('admin/akun/edit', $data);
    }

    public function update($id)
    {
        $penggunaModel = new PenggunaModel();

        $akun = $penggunaModel->find($id);

        if (!$akun) {
            return redirect()->to(base_url('admin/akun'))
                ->with('error', 'Akun tidak ditemukan.');
        }

        $rules = [
            'nama' => 'required',
            'username_email' =>
                "required|valid_email|is_unique[pengguna.username_email,id_pengguna,{$id}]",
            'id_role' => 'required|integer',
            'status_akun' => 'required',
        ];

        if (!$this->validate($rules)) {
            return redirect()->back()
                ->withInput()
                ->with('errors', $this->validator->getErrors());
        }

        $dataUpdate = [
            'nama' => $this->request->getPost('nama'),
            'username_email' => $this->request->getPost('username_email'),
            'id_role' => $this->request->getPost('id_role'),
            'id_organisasi' =>
                $this->request->getPost('id_organisasi') ?: null,
            'no_whatsapp' => $this->request->getPost('no_whatsapp'),
            'status_akun' => $this->request->getPost('status_akun'),
        ];

        $password = $this->request->getPost('password');

        if (!empty($password)) {
            if (strlen($password) < 8) {
                return redirect()->back()
                    ->withInput()
                    ->with('errors', [
                        'Password minimal 8 karakter.'
                    ]);
            }

            $dataUpdate['password_hash'] = password_hash(
                $password,
                PASSWORD_DEFAULT
            );
        }

        $penggunaModel->update($id, $dataUpdate);

        return redirect()->to(base_url('admin/akun'))
            ->with('success', 'Akun berhasil diperbarui.');
    }

}

<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Models\PenggunaModel;

class AkunController extends BaseController
{
    public function index()
    {
        $penggunaModel = new PenggunaModel();

        $data['pengguna'] = $penggunaModel
            ->select('
                pengguna.id_pengguna,
                pengguna.nama,
                pengguna.username_email,
                pengguna.status_akun,
                role.nama_role,
                organisasi.nama_organisasi
            ')
            ->join('role', 'role.id_role = pengguna.id_role')
            ->join(
                'organisasi',
                'organisasi.id_organisasi = pengguna.id_organisasi',
                'left'
            )
            ->orderBy('pengguna.id_pengguna', 'ASC')
            ->findAll();

        return view('admin/akun/index', $data);
    }

    
    public function hapus($id)
    {
        $penggunaModel = new \App\Models\PenggunaModel();

        $akun = $penggunaModel->find($id);

        if (!$akun) {
            return redirect()->to(base_url('admin/akun'))
                ->with('error', 'Akun tidak ditemukan.');
        }

        $penggunaModel->delete($id);

        return redirect()->to(base_url('admin/akun'))
            ->with('success', 'Akun berhasil dihapus.');
    }   

}

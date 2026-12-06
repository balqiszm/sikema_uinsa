<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;

class PeranUnitController extends BaseController
{
    public function index()
    {
        $db = \Config\Database::connect();

        // Mengambil data role
        $data['role'] = $db->table('role')
            ->orderBy('id_role', 'ASC')
            ->get()
            ->getResultArray();

        // Mengambil data unit organisasi
        $data['organisasi'] = $db->table('organisasi')
            ->select('
                organisasi.id_organisasi,
                organisasi.nama_organisasi,
                organisasi.jenis_organisasi,
                organisasi.id_induk,
                organisasi.prodi_fakultas_induk,
                organisasi.status_aktif,
                induk.nama_organisasi AS nama_induk
            ')
            ->join(
                'organisasi AS induk',
                'induk.id_organisasi = organisasi.id_induk',
                'left'
            )
            ->orderBy('organisasi.id_organisasi', 'ASC')
            ->get()
            ->getResultArray();

        return view('admin/peran_unit/index', $data);
    }
}

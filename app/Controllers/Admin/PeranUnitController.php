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
        $page = max(1, (int) $this->request->getGet('page_organisasi'));
        $perPage = in_array((int) $this->request->getGet('per_page_organisasi'), [10, 25, 50, 100], true) ? (int) $this->request->getGet('per_page_organisasi') : 10;
        $orgBuilder = $db->table('organisasi')
            ->select('organisasi.id_organisasi, organisasi.nama_organisasi, organisasi.jenis_organisasi, organisasi.id_induk, organisasi.prodi_fakultas_induk, organisasi.status_aktif, induk.nama_organisasi AS nama_induk')
            ->join('organisasi AS induk', 'induk.id_organisasi = organisasi.id_induk', 'left')
            ->orderBy('organisasi.id_organisasi', 'ASC');
        $pager = service('pager');
        $countBuilder = clone $orgBuilder;
        $pager->makeLinks($page, $perPage, $countBuilder->countAllResults(), 'si_kema', 0, 'organisasi');
        $data['organisasi'] = $orgBuilder->limit($perPage, ($page - 1) * $perPage)->get()->getResultArray();
        $data['pager'] = $pager;
        $data['pagerGroup'] = 'organisasi';
        $data['page'] = $page;
        $data['perPage'] = $perPage;
        /* legacy query below replaced by paged query */
        $data['organisasi_legacy'] = $db->table('organisasi')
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

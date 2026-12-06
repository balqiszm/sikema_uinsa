<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;

class RuanganController extends BaseController
{
    public function index()
    {
        $db = \Config\Database::connect();
        $q = trim((string) $this->request->getGet('q'));
        $builder = $db->table('ruangan');
        if ($q !== '') {
            $builder->groupStart()->like('nama_ruangan', $q)->orLike('gedung_lokasi', $q)->orLike('pengelola', $q)->groupEnd();
        }
        $builder->orderBy('id_ruangan', 'ASC');
        $pager = service('pager');
        $page = max(1, (int) $this->request->getGet('page_ruangan'));
        $perPage = in_array((int) $this->request->getGet('per_page_ruangan'), [10, 25, 50, 100], true) ? (int) $this->request->getGet('per_page_ruangan') : 10;
        $total = clone $builder;
        $totalCount = $total->countAllResults();
        $pager->makeLinks($page, $perPage, $totalCount, 'si_kema', 0, 'ruangan');
        $ruangan = $builder->limit($perPage, ($page - 1) * $perPage)->get()->getResultArray();
        return view('admin/ruangan/index', [
            'ruangan' => $ruangan,
            'pager' => $pager,
            'page' => $page,
            'perPage' => $perPage,
            'pagerGroup' => 'ruangan',
            'q' => $q,
        ]);
    }
}

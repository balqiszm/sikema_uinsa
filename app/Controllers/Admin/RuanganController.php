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
        $total = clone $builder;
        $pager->makeLinks($page, 15, $total->countAllResults(), 'default_full');
        $ruangan = $builder->limit(15, ($page - 1) * 15)->get()->getResultArray();
        return view('admin/ruangan/index', [
            'ruangan' => $ruangan,
            'pager' => $pager,
            'page' => $page,
            'pagerGroup' => 'ruangan',
            'q' => $q,
        ]);
    }
}

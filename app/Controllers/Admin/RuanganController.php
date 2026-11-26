<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;

class RuanganController extends BaseController
{
    public function index()
    {
        $db = \Config\Database::connect();

        $data['ruangan'] = $db->table('ruangan')
            ->orderBy('id_ruangan', 'ASC')
            ->get()
            ->getResultArray();

        return view('admin/ruangan/index', $data);
    }
}

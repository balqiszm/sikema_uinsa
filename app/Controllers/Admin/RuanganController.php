<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;

class RuanganController extends BaseController
{
    public function index()
    {
        return view('admin/ruangan/index');
    }
}

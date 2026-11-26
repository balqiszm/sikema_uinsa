<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;

class PeranUnitController extends BaseController
{
    public function index()
    {
        return view('admin/peran_unit/index');
    }
}

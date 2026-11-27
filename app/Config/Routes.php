<?php

use CodeIgniter\Router\RouteCollection;

/** @var RouteCollection $routes */
//$routes->get('/', 'Home::index');
$routes->get('/', 'AuthController::login');
$routes->get('/login', 'AuthController::login');
$routes->post('login/proses', 'AuthController::prosesLogin');
$routes->get('logout', 'AuthController::logout');
$routes->get('dashboard', 'DashboardController::index');
$routes->get('admin/akun', 'Admin\AkunController::index');
$routes->get(
    'admin/peran-unit',
    'Admin\PeranUnitController::index'
);
$routes->get(
    'admin/ruangan',
    'Admin\RuanganController::index'
);
$routes->get('admin/akun/tambah', 'Admin\TambahAkunController::index');
$routes->post('admin/akun/simpan', 'Admin\TambahAkunController::simpan');
$routes->get('admin/akun/edit/(:num)', 'Admin\TambahAkunController::edit/$1');
$routes->post('admin/akun/update/(:num)', 'Admin\TambahAkunController::update/$1');
$routes->post(
    'admin/akun/hapus/(:num)',
    'Admin\AkunController::hapus/$1'
);
$routes->get(
    'admin/ruangan/tambah',
    'Admin\TambahRuanganController::index'
);

$routes->post(
    'admin/ruangan/simpan',
    'Admin\TambahRuanganController::simpan'
);
$routes->get(
    'admin/ruangan/edit/(:num)',
    'Admin\TambahRuanganController::edit/$1'
);

$routes->post(
    'admin/ruangan/update/(:num)',
    'Admin\TambahRuanganController::update/$1'
);
$routes->post(
    'admin/ruangan/hapus/(:num)',
    'Admin\TambahRuanganController::hapus/$1'
);

$routes->get(
    'admin/organisasi/tambah',
    'Admin\TambahOrganisasiController::index'
);

$routes->post(
    'admin/organisasi/simpan',
    'Admin\TambahOrganisasiController::simpan'
);


$routes->get(
    'admin/organisasi/edit/(:num)',
    'Admin\TambahOrganisasiController::edit/$1'
);

$routes->post(
    'admin/organisasi/update/(:num)',
    'Admin\TambahOrganisasiController::update/$1'
);


$routes->post(
    'admin/organisasi/hapus/(:num)',
    'Admin\TambahOrganisasiController::hapus/$1'
);

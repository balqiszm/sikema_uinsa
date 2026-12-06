<?php

use CodeIgniter\Router\RouteCollection;

/** @var RouteCollection $routes */

// ==============================
// AUTHENTICATION
// ==============================
$routes->get('/', 'AuthController::login');
$routes->get('login', 'AuthController::login');
$routes->post('login/proses', 'AuthController::prosesLogin');
$routes->get('logout', 'AuthController::logout');

// ==============================
// DASHBOARD
// ==============================
$routes->get(
    'dashboard',
    'DashboardController::index',
    ['filter' => ['auth', 'role:1,2,3,4,5']]
);

// ==============================
// ADMIN - KELOLA AKUN
// ==============================
$routes->get(
    'admin/akun',
    'Admin\AkunController::index',
    ['filter' => ['auth', 'role:5']]
);

$routes->get(
    'admin/akun/tambah',
    'Admin\TambahAkunController::index',
    ['filter' => ['auth', 'role:5']]
);

$routes->post(
    'admin/akun/simpan',
    'Admin\TambahAkunController::simpan',
    ['filter' => ['auth', 'role:5']]
);

$routes->get(
    'admin/akun/edit/(:num)',
    'Admin\TambahAkunController::edit/$1',
    ['filter' => ['auth', 'role:5']]
);

$routes->post(
    'admin/akun/update/(:num)',
    'Admin\TambahAkunController::update/$1',
    ['filter' => ['auth', 'role:5']]
);

$routes->post(
    'admin/akun/hapus/(:num)',
    'Admin\AkunController::hapus/$1',
    ['filter' => ['auth', 'role:5']]
);

// ==============================
// ADMIN - PERAN & UNIT ORGANISASI
// ==============================
$routes->get(
    'admin/peran-unit',
    'Admin\PeranUnitController::index',
    ['filter' => ['auth', 'role:5']]
);

$routes->get(
    'admin/organisasi/tambah',
    'Admin\TambahOrganisasiController::index',
    ['filter' => ['auth', 'role:5']]
);

$routes->post(
    'admin/organisasi/simpan',
    'Admin\TambahOrganisasiController::simpan',
    ['filter' => ['auth', 'role:5']]
);

$routes->get(
    'admin/organisasi/edit/(:num)',
    'Admin\TambahOrganisasiController::edit/$1',
    ['filter' => ['auth', 'role:5']]
);

$routes->post(
    'admin/organisasi/update/(:num)',
    'Admin\TambahOrganisasiController::update/$1',
    ['filter' => ['auth', 'role:5']]
);

$routes->post(
    'admin/organisasi/hapus/(:num)',
    'Admin\TambahOrganisasiController::hapus/$1',
    ['filter' => ['auth', 'role:5']]
);

// ==============================
// ADMIN - DATA RUANGAN
// ==============================
$routes->get(
    'admin/ruangan',
    'Admin\RuanganController::index',
    ['filter' => ['auth', 'role:5']]
);

$routes->get(
    'admin/ruangan/tambah',
    'Admin\TambahRuanganController::index',
    ['filter' => ['auth', 'role:5']]
);

$routes->post(
    'admin/ruangan/simpan',
    'Admin\TambahRuanganController::simpan',
    ['filter' => ['auth', 'role:5']]
);

$routes->get(
    'admin/ruangan/edit/(:num)',
    'Admin\TambahRuanganController::edit/$1',
    ['filter' => ['auth', 'role:5']]
);

$routes->post(
    'admin/ruangan/update/(:num)',
    'Admin\TambahRuanganController::update/$1',
    ['filter' => ['auth', 'role:5']]
);

$routes->post(
    'admin/ruangan/hapus/(:num)',
    'Admin\TambahRuanganController::hapus/$1',
    ['filter' => ['auth', 'role:5']]
);

// ==============================
// PENGAJU - PENGAJUAN KEGIATAN, REVISI, TRACKING
// ==============================
$routes->get('pengaju/pengajuan', 'Pengaju\PengajuanController::index', ['filter' => ['auth', 'role:1']]);
$routes->get('pengaju/kegiatan/ajukan', 'Pengaju\PengajuanController::ajukan', ['filter' => ['auth', 'role:1']]);
$routes->get('pengaju/kegiatan/edit/(:num)', 'Pengaju\PengajuanController::edit/$1', ['filter' => ['auth', 'role:1']]);
$routes->post('pengaju/kegiatan/simpan', 'Pengaju\PengajuanController::simpan', ['filter' => ['auth', 'role:1']]);

$routes->get('pengaju/kegiatan/dokumen/(:num)', 'Pengaju\PengajuanController::dokumen/$1', ['filter' => ['auth', 'role:1']]);
$routes->post('pengaju/kegiatan/dokumen/(:num)', 'Pengaju\PengajuanController::simpanDokumen/$1', ['filter' => ['auth', 'role:1']]);
$routes->post('pengaju/kegiatan/proposal/hapus/(:num)', 'Pengaju\PengajuanController::hapusProposal/$1', ['filter' => ['auth', 'role:1']]);
$routes->post('pengaju/kegiatan/dokumen/hapus/(:num)', 'Pengaju\PengajuanController::hapusDokumen/$1', ['filter' => ['auth', 'role:1']]);

$routes->get('pengaju/kegiatan/ruangan/(:num)', 'Pengaju\PengajuanController::ruangan/$1', ['filter' => ['auth', 'role:1']]);
$routes->post('pengaju/kegiatan/ruangan/(:num)', 'Pengaju\PengajuanController::simpanRuangan/$1', ['filter' => ['auth', 'role:1']]);

$routes->get('pengaju/kegiatan/review/(:num)', 'Pengaju\PengajuanController::review/$1', ['filter' => ['auth', 'role:1']]);
$routes->post('pengaju/kegiatan/submit/(:num)', 'Pengaju\PengajuanController::submit/$1', ['filter' => ['auth', 'role:1']]);

$routes->get('pengaju/kegiatan/detail/(:num)', 'Pengaju\PengajuanController::detail/$1', ['filter' => ['auth', 'role:1']]);
$routes->get('pengaju/kegiatan/revisi/(:num)', 'Pengaju\PengajuanController::revisi/$1', ['filter' => ['auth', 'role:1']]);
$routes->post('pengaju/kegiatan/revisi/(:num)', 'Pengaju\PengajuanController::simpanRevisi/$1', ['filter' => ['auth', 'role:1']]);

$routes->get('pengaju/template/(:alpha)', 'Pengaju\PengajuanController::template/$1', ['filter' => ['auth', 'role:1']]);
$routes->get('pengaju/berkas/(:segment)/(:num)', 'Pengaju\PengajuanController::berkas/$1/$2', ['filter' => ['auth', 'role:1']]);

// ==============================
// PENGAJU - PEMINJAMAN RUANGAN (UC-07)
// ==============================
$routes->get('pengaju/peminjaman', 'Pengaju\PeminjamanController::index', ['filter' => ['auth', 'role:1']]);
$routes->get('pengaju/peminjaman/ajukan', 'Pengaju\PeminjamanController::ajukan', ['filter' => ['auth', 'role:1']]);
$routes->get('pengaju/peminjaman/jadwal', 'Pengaju\PeminjamanController::jadwalJson', ['filter' => ['auth', 'role:1']]);
$routes->post('pengaju/peminjaman/simpan', 'Pengaju\PeminjamanController::simpan', ['filter' => ['auth', 'role:1']]);
$routes->get('pengaju/peminjaman/detail/(:num)', 'Pengaju\PeminjamanController::detail/$1', ['filter' => ['auth', 'role:1']]);
$routes->get('pengaju/peminjaman/revisi/(:num)', 'Pengaju\PeminjamanController::revisi/$1', ['filter' => ['auth', 'role:1']]);
$routes->post('pengaju/peminjaman/revisi/(:num)', 'Pengaju\PeminjamanController::simpanRevisi/$1', ['filter' => ['auth', 'role:1']]);

// ==============================
// PENGAJU - SK, DANA & PELAKSANAAN (UC-10, UC-12)
// ==============================
$routes->get('pengaju/sk-dana', 'Pengaju\SkDanaController::index', ['filter' => ['auth', 'role:1']]);
$routes->get('pengaju/sk-dana/ajukan/(:num)', 'Pengaju\SkDanaController::ajukanDana/$1', ['filter' => ['auth', 'role:1']]);
$routes->post('pengaju/sk-dana/simpan/(:num)', 'Pengaju\SkDanaController::simpanDana/$1', ['filter' => ['auth', 'role:1']]);
$routes->get('pengaju/sk-dana/status/(:num)', 'Pengaju\SkDanaController::statusDana/$1', ['filter' => ['auth', 'role:1']]);
$routes->get('pengaju/sk-dana/revisi/(:num)', 'Pengaju\SkDanaController::revisiDana/$1', ['filter' => ['auth', 'role:1']]);
$routes->post('pengaju/sk-dana/revisi/(:num)', 'Pengaju\SkDanaController::simpanRevisiDana/$1', ['filter' => ['auth', 'role:1']]);
$routes->post('pengaju/sk-dana/pelaksanaan/(:num)', 'Pengaju\SkDanaController::tandaiPelaksanaan/$1', ['filter' => ['auth', 'role:1']]);

// ==============================
// PENGAJU - LPJ (UC-13)
// ==============================
$routes->get('pengaju/lpj', 'Pengaju\LpjController::index', ['filter' => ['auth', 'role:1']]);
$routes->get('pengaju/lpj/unggah/(:num)', 'Pengaju\LpjController::unggah/$1', ['filter' => ['auth', 'role:1']]);
$routes->post('pengaju/lpj/simpan/(:num)', 'Pengaju\LpjController::simpan/$1', ['filter' => ['auth', 'role:1']]);
$routes->get('pengaju/lpj/detail/(:num)', 'Pengaju\LpjController::detail/$1', ['filter' => ['auth', 'role:1']]);
$routes->get('pengaju/lpj/preview/(:num)', 'Pengaju\LpjController::preview/$1', ['filter' => ['auth', 'role:1']]);
$routes->get('pengaju/lpj/unduh/(:num)', 'Pengaju\LpjController::unduh/$1', ['filter' => ['auth', 'role:1']]);
$routes->post('pengaju/lpj/lampiran/hapus/(:num)', 'Pengaju\LpjController::hapusLampiran/$1', ['filter' => ['auth', 'role:1']]);
$routes->get('pengaju/lpj/selesai/(:num)', 'Pengaju\LpjController::selesai/$1', ['filter' => ['auth', 'role:1']]);

// ==============================
// PENGAJU - NOTIFIKASI (UC-06)
// ==============================
$routes->get('pengaju/notifikasi', 'Pengaju\NotifikasiController::index', ['filter' => ['auth', 'role:1']]);
$routes->get('pengaju/notifikasi/buka/(:num)', 'Pengaju\NotifikasiController::buka/$1', ['filter' => ['auth', 'role:1']]);
$routes->get('pengaju/profil', 'Pengaju\ProfilController::index', ['filter' => ['auth', 'role:1']]);
$routes->get('pengaju/profil/edit', 'Pengaju\ProfilController::edit', ['filter' => ['auth', 'role:1']]);
$routes->post('pengaju/profil', 'Pengaju\ProfilController::update', ['filter' => ['auth', 'role:1']]);

// ==============================
// PEMERIKSA - PROPOSAL, RUANGAN, DANA & RIWAYAT
// ==============================
$routes->get('pemeriksa', 'PemeriksaController::dashboard', ['filter' => ['auth', 'role:2,3,4']]);
$routes->get('pemeriksa/tugas', 'PemeriksaController::tugas', ['filter' => ['auth', 'role:2,3,4']]);
$routes->get('pemeriksa/riwayat', 'PemeriksaController::riwayat', ['filter' => ['auth', 'role:2,3,4']]);
$routes->get('pemeriksa/notifikasi', 'PemeriksaController::notifikasi', ['filter' => ['auth', 'role:2,3,4']]);
$routes->get('pemeriksa/notifikasi/buka/(:num)', 'PemeriksaController::bukaNotifikasi/$1', ['filter' => ['auth', 'role:2,3,4']]);

$routes->get('pemeriksa/proposal/(:num)', 'PemeriksaController::proposal/$1', ['filter' => ['auth', 'role:2,3,4']]);
$routes->post('pemeriksa/proposal/(:num)/keputusan', 'PemeriksaController::putusanProposal/$1', ['filter' => ['auth', 'role:2,3,4']]);
$routes->post('pemeriksa/proposal/(:num)/terbitkan-sk', 'PemeriksaController::terbitkanSkProposal/$1', ['filter' => ['auth', 'role:3,4']]);

$routes->get('pemeriksa/ruangan/(:num)', 'PemeriksaController::ruangan/$1', ['filter' => ['auth', 'role:3']]);
$routes->post('pemeriksa/ruangan/(:num)/keputusan', 'PemeriksaController::putusanRuangan/$1', ['filter' => ['auth', 'role:3']]);
$routes->post('pemeriksa/ruangan/(:num)/terbitkan-nota-dinas', 'PemeriksaController::terbitkanNotaDinas/$1', ['filter' => ['auth', 'role:3']]);

$routes->get('pemeriksa/dana/(:num)', 'PemeriksaController::dana/$1', ['filter' => ['auth', 'role:3,4']]);
$routes->post('pemeriksa/dana/(:num)/keputusan', 'PemeriksaController::putusanDana/$1', ['filter' => ['auth', 'role:3,4']]);
$routes->post('pemeriksa/dana/(:num)/terbitkan-sk', 'PemeriksaController::terbitkanSkDana/$1', ['filter' => ['auth', 'role:3,4']]);
$routes->post('pemeriksa/dana/(:num)/pencairan', 'PemeriksaController::catatPencairanDana/$1', ['filter' => ['auth', 'role:3,4']]);

$routes->get('pemeriksa/lpj/(:num)', 'PemeriksaController::lpj/$1', ['filter' => ['auth', 'role:2,3,4']]);
$routes->get('pemeriksa/lpj/(:num)/preview', 'PemeriksaController::previewLpj/$1', ['filter' => ['auth', 'role:2,3,4']]);
$routes->get('pemeriksa/lpj/(:num)/unduh', 'PemeriksaController::unduhLpj/$1', ['filter' => ['auth', 'role:2,3,4']]);
$routes->post('pemeriksa/lpj/(:num)/keputusan', 'PemeriksaController::putusanLpj/$1', ['filter' => ['auth', 'role:2,3,4']]);

$routes->get('pemeriksa/berkas/(:segment)/(:num)', 'PemeriksaController::berkas/$1/$2', ['filter' => ['auth', 'role:2,3,4']]);

$routes->get('pemeriksa/profil', 'PemeriksaProfilController::index', ['filter' => ['auth', 'role:2,3,4']]);
$routes->get('pemeriksa/profil/edit', 'PemeriksaProfilController::edit', ['filter' => ['auth', 'role:2,3,4']]);
$routes->post('pemeriksa/profil', 'PemeriksaProfilController::update', ['filter' => ['auth', 'role:2,3,4']]);

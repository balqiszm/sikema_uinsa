
<?= $this->extend('layouts/main') ?>

<?= $this->section('title') ?>
Kelola Akun
<?= $this->endSection() ?>

<?= $this->section('content') ?>

<div class="page-heading">
    <h1>Kelola Akun</h1>
    <p>Kelola akun pengguna SI-KEMA UINSA.</p>
</div>

<?php if (session()->getFlashdata('success')): ?>
    <div class="alert-success">
        <?= session()->getFlashdata('success') ?>
    </div>
<?php endif; ?>

<?php if (session()->getFlashdata('error')): ?>
    <div class="alert-danger">
        <?= session()->getFlashdata('error') ?>
    </div>
<?php endif; ?>

<form class="account-toolbar" method="get" action="<?= base_url('admin/akun') ?>">
    <div class="account-search">
        <span>⌕</span>
        <input type="search" name="q" value="<?= esc($filters['q']) ?>" placeholder="Cari nama atau email...">
    </div>
    <button type="submit" class="primary-button">Cari</button>
    <a href="<?= base_url('admin/akun') ?>" class="secondary-button">Reset</a>

    <a href="<?= base_url('admin/akun/tambah') ?>"
        class="primary-button">
        + Tambah Akun
    </a>
</form>

<div class="account-table-card">
    <div class="table-heading">
        <h2>Daftar Akun Pengguna</h2>
        <span>Data akun sistem</span>
    </div>

    <form method="get" action="<?= base_url('admin/akun') ?>">
        <input type="hidden" name="q" value="<?= esc($filters['q']) ?>">
        <input type="hidden" name="page_akun" value="<?= esc($page ?? 1) ?>">
    <div class="table-wrapper">
        <table class="account-table">
            <thead>
                <tr>
                    <th>No.</th>
                    <th>Nama Pengguna</th>
                    <th>Username</th>
                    <th>Peran</th>
                    <th>Organisasi</th>
                    <th>Status</th>
                    <th>Aksi</th>
                </tr>
                <tr class="table-filter-row">
                    <th></th><th></th><th></th>
                    <th><select name="role" aria-label="Filter peran" onchange="this.form.submit()"><option value="0">Semua peran</option><?php foreach ($roles as $role): ?><option value="<?= $role['id_role'] ?>" <?= $filters['role'] == $role['id_role'] ? 'selected' : '' ?>><?= esc($role['nama_role']) ?></option><?php endforeach; ?></select></th>
                    <th><select name="org" aria-label="Filter organisasi" onchange="this.form.submit()"><option value="0">Semua organisasi</option><?php foreach ($organisasi as $item): ?><option value="<?= $item['id_organisasi'] ?>" <?= $filters['org'] == $item['id_organisasi'] ? 'selected' : '' ?>><?= esc($item['nama_organisasi']) ?></option><?php endforeach; ?></select></th>
                    <th><select name="status" aria-label="Filter status" onchange="this.form.submit()"><option value="">Semua status</option><?php foreach (['Aktif','Nonaktif','Diblokir'] as $item): ?><option value="<?= $item ?>" <?= $filters['status'] === $item ? 'selected' : '' ?>><?= $item ?></option><?php endforeach; ?></select></th>
                    <th></th>
                </tr>
            </thead>

            
            
            <tbody>
                <?php foreach ($pengguna as $akun): ?>
                    <tr>
                        <td><?= esc($akun['id_pengguna']) ?></td>
                        <td><?= esc($akun['nama']) ?></td>
                        <td><?= esc($akun['username_email']) ?></td>
                        <td><?= esc($akun['nama_role']) ?></td>
                        <td><?= esc($akun['nama_organisasi'] ?? '-') ?></td>
                        <td><?= esc($akun['status_akun']) ?></td>

                        <td>
                            <a
                                href="<?= base_url('admin/akun/edit/' . $akun['id_pengguna']) ?>"
                                class="btn-secondary"
                            >
                                Edit
                            </a>

                            <form
                                action="<?= base_url('admin/akun/hapus/' . $akun['id_pengguna']) ?>"
                                method="post"
                                style="display: inline;"
                                onsubmit="return confirm('Yakin ingin menghapus akun <?= esc($akun['nama'], 'js') ?>?')"
                            >
                                <?= csrf_field() ?>

                                <button type="submit" class="btn-danger">
                                    Hapus
                                </button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>

        </table>
    </div>
    </form>
    <?php if (!empty($pager)): ?>
        <div class="pagination-links"><?= $pager->links('akun', 'si_kema') ?></div>
    <?php endif; ?>
</div>
<?= $this->endSection() ?>

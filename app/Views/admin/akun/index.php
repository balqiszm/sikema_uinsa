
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

<div class="account-toolbar">
    <div class="account-search">
        <span>⌕</span>
        <input type="search" placeholder="Cari nama atau username...">
    </div>

    <a href="<?= base_url('admin/akun/tambah') ?>"
        class="primary-button">
        + Tambah Akun
    </a>
</div>

<div class="account-table-card">
    <div class="table-heading">
        <h2>Daftar Akun Pengguna</h2>
        <span>Data akun sistem</span>
    </div>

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
</div>

<?= $this->endSection() ?>

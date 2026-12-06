
<?= $this->extend('layouts/main') ?>

<?= $this->section('title') ?>
Data Ruangan
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<?php $page = max(1, (int) ($page ?? 1)); $perPage = in_array((int) ($perPage ?? 10), [10, 25, 50, 100], true) ? (int) $perPage : 10; ?>

<div class="page-heading">
    <h1>Data Ruangan</h1>
    <p>Kelola informasi ruangan yang digunakan dalam peminjaman kegiatan.</p>
</div>

<form class="account-toolbar" method="get" action="<?= base_url('admin/ruangan') ?>">
    <div class="account-search">
        <span>⌕</span>
        <input type="search" name="q" value="<?= esc($q) ?>" placeholder="Cari nama ruangan, gedung, atau pengelola...">
    </div>
    <button type="submit" class="primary-button">Cari</button>
    <a href="<?= base_url('admin/ruangan') ?>" class="secondary-button">Reset</a>

    <a href="<?= base_url('admin/ruangan/tambah') ?>" class="btn-primary">
        + Tambah Ruangan
    </a>
</form>

<div class="account-table-card">

    <div class="table-heading">
        <h2>Daftar Ruangan</h2>
        <span>Data fasilitas kampus</span>
    </div>

    <div class="table-wrapper">
        <table class="account-table">
            <thead>
                <tr>
                    <th>No</th>
                    <th>ID Ruangan</th>
                    <th>Nama Ruangan</th>
                    <th>Gedung / Lokasi</th>
                    <th>Kapasitas</th>
                    <th>Pengelola</th>
                    <th>Status</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($ruangan as $index => $item): ?>
                    <tr>
                        <td><?= (($page - 1) * $perPage) + $index + 1 ?></td>
                        <td><?= esc($item['id_ruangan']) ?></td>
                        <td><?= esc($item['nama_ruangan']) ?></td>
                        <td><?= esc($item['gedung_lokasi']) ?></td>
                        <td><?= esc($item['kapasitas']) ?> orang</td>
                        <td><?= esc($item['pengelola'] ?? '-') ?></td>
                        <td><?= esc($item['status_aktif']) ?></td>
                        <td>
                            <a
                                href="<?= base_url('admin/ruangan/edit/' . $item['id_ruangan']) ?>"
                                class="btn-secondary"
                            >
                                Edit
                            </a>
                            <form
                                action="<?= base_url('admin/ruangan/hapus/' . $item['id_ruangan']) ?>"
                                method="post"
                                style="display: inline;"
                                onsubmit="return confirm('Yakin ingin menghapus ruangan ini?')"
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

    <?php if (!empty($pager)): ?>
        <div class="pagination-links"><?= $pager->links('ruangan', 'si_kema') ?></div>
    <?php endif; ?>
</div>

<div class="authority-notice">
    <div class="notice-icon">◷</div>

    <div>
        <strong>Informasi pengelolaan ruangan</strong>
        <p>
            Data ruangan digunakan sebagai dasar pemeriksaan
            ketersediaan dan bentrokan jadwal peminjaman.
        </p>
    </div>
</div>

<?= $this->endSection() ?>

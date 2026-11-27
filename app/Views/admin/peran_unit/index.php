
<?= $this->extend('layouts/main') ?>

<?= $this->section('title') ?>
Peran & Unit
<?= $this->endSection() ?>

<?= $this->section('content') ?>

<div class="page-heading">
    <h1>Peran & Unit Organisasi</h1>
    <p>Kelola peran pengguna dan unit organisasi SI-KEMA.</p>
</div>

<?php if (session()->getFlashdata('success')): ?>
    <div class="alert-success">
        <?= esc(session()->getFlashdata('success')) ?>
    </div>
<?php endif; ?>

<?php if (session()->getFlashdata('error')): ?>
    <div class="alert-danger">
        <?= esc(session()->getFlashdata('error')) ?>
    </div>
<?php endif; ?>

<div class="management-grid">

    <!-- Pengelolaan Peran -->
    <section class="management-card">
        <div class="management-header">
            <div>
                <h2>Peran Pengguna</h2>
                <p>Daftar peran yang tersedia dalam sistem.</p>
            </div>

            <button class="primary-button" type="button">
                + Tambah Peran
            </button>
        </div>

        <div class="table-wrapper">
            <table class="account-table">
                <thead>
                    <tr>
                        <th>No.</th>
                        <th>Nama Peran</th>
                        <th>Keterangan</th>
                    </tr>
                </thead>

                <tbody>
                    <tr>
                        <td>1</td>
                        <td>Pengaju</td>
                        <td>Mengajukan dan mengelola kegiatan organisasi.</td>
                    </tr>
                    <tr>
                        <td>2</td>
                        <td>Prodi</td>
                        <td>Memeriksa pengajuan sesuai kewenangan Prodi.</td>
                    </tr>
                    <tr>
                        <td>3</td>
                        <td>Fakultas</td>
                        <td>Memeriksa pengajuan sesuai kewenangan Fakultas.</td>
                    </tr>
                    <tr>
                        <td>4</td>
                        <td>Wakil Rektor</td>
                        <td>Memeriksa pengajuan tingkat universitas.</td>
                    </tr>
                    <tr>
                        <td>5</td>
                        <td>Admin</td>
                        <td>Mengelola akun dan data pendukung sistem.</td>
                    </tr>
                </tbody>
            </table>
        </div>
    </section>

    <!-- Pengelolaan Unit -->
    <section class="management-card">
        <div class="management-header">
            <div>
                <h2>Unit Organisasi</h2>
                <p>Daftar organisasi yang terdaftar dalam sistem.</p>
            </div>

            <a href="<?= base_url('admin/organisasi/tambah') ?>" class="btn-primary">
                + Tambah Unit Organisasi
            </a>
        </div>

        <div class="table-wrapper">
            <table class="account-table">
                <thead>
                    <tr>
                        <th>No.</th>
                        <th>Nama Unit</th>
                        <th>Tingkat</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($organisasi as $item): ?>
                        <tr>
                            <td><?= esc($item['id_organisasi']) ?></td>
                            <td><?= esc($item['nama_organisasi']) ?></td>
                            <td><?= esc($item['jenis_organisasi']) ?></td>
                            <td><?= esc($item['nama_induk'] ?? '-') ?></td>
                            <td><?= esc($item['prodi_fakultas_induk'] ?? '-') ?></td>
                            <td><?= esc($item['status_aktif']) ?></td>
                            <td style="white-space: nowrap;">
                                <a
                                    href="<?= base_url('admin/organisasi/edit/' . $item['id_organisasi']) ?>"
                                    class="btn-secondary"
                                >
                                    Edit
                                </a>
                            </td>
                            <td style="white-space: nowrap;">
                                <a
                                    href="<?= base_url('admin/organisasi/edit/' . $item['id_organisasi']) ?>"
                                    class="btn-secondary"
                                >
                                    Edit
                                </a>

                                <form
                                    action="<?= base_url('admin/organisasi/hapus/' . $item['id_organisasi']) ?>"
                                    method="post"
                                    style="display: inline-block; margin-left: 6px;"
                                    onsubmit="return confirm('Yakin ingin menghapus unit organisasi ini?')"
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
    </section>

</div>

<div class="authority-notice">
    <div class="notice-icon">◷</div>

    <div>
        <strong>Pengaturan jalur pemeriksa</strong>
        <p>
            Peran dan unit organisasi digunakan untuk menentukan
            kewenangan pemeriksaan pengajuan sesuai struktur SI-KEMA.
        </p>
    </div>
</div>

<?= $this->endSection() ?>

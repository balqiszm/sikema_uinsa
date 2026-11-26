
<?= $this->extend('layouts/main') ?>

<?= $this->section('title') ?>
Tambah Ruangan
<?= $this->endSection() ?>

<?= $this->section('content') ?>

<div class="page-header">
    <div>
        <h1>Tambah Ruangan</h1>
        <p>Tambahkan data ruangan baru ke SI-KEMA.</p>
    </div>
</div>

<?php if (session()->has('errors')): ?>
    <div class="alert-danger">
        <ul>
            <?php foreach (session('errors') as $error): ?>
                <li><?= esc($error) ?></li>
            <?php endforeach; ?>
        </ul>
    </div>
<?php endif; ?>

<div class="account-form">
    <form action="<?= base_url('admin/ruangan/simpan') ?>" method="post">
        <?= csrf_field() ?>

        <div class="form-group">
            <label>Nama Ruangan</label>
            <input
                type="text"
                name="nama_ruangan"
                value="<?= old('nama_ruangan') ?>"
                required
            >
        </div>

        <div class="form-group">
            <label>Gedung / Lokasi</label>
            <input
                type="text"
                name="gedung_lokasi"
                value="<?= old('gedung_lokasi') ?>"
                required
            >
        </div>

        <div class="form-group">
            <label>Kapasitas</label>
            <input
                type="number"
                name="kapasitas"
                value="<?= old('kapasitas') ?>"
                min="1"
                required
            >
        </div>

        <div class="form-group">
            <label>Pengelola</label>
            <input
                type="text"
                name="pengelola"
                value="<?= old('pengelola') ?>"
                required
            >
        </div>

        <div class="form-group">
            <label>Status Ruangan</label>
            <select name="status_aktif" required>
                <option value="Aktif" <?= old('status_aktif') == 'Aktif' ? 'selected' : '' ?>>
                    Aktif
                </option>
                <option value="Nonaktif" <?= old('status_aktif') == 'Nonaktif' ? 'selected' : '' ?>>
                    Nonaktif
                </option>
            </select>
        </div>

        <div class="form-actions">
            <a href="<?= base_url('admin/ruangan') ?>" class="btn-secondary">
                Batal
            </a>

            <button type="submit" class="btn-primary">
                Simpan Ruangan
            </button>
        </div>
    </form>
</div>

<?= $this->endSection() ?>

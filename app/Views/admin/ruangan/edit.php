
<?= $this->extend('layouts/main') ?>

<?= $this->section('title') ?>
Edit Ruangan
<?= $this->endSection() ?>

<?= $this->section('content') ?>

<div class="page-header">
    <div>
        <h1>Edit Ruangan</h1>
        <p>Perbarui informasi ruangan.</p>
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
    <form
        action="<?= base_url('admin/ruangan/update/' . $ruangan['id_ruangan']) ?>"
        method="post"
    >
        <?= csrf_field() ?>

        <div class="form-group">
            <label>Nama Ruangan</label>
            <input
                type="text"
                name="nama_ruangan"
                value="<?= old('nama_ruangan', $ruangan['nama_ruangan']) ?>"
                required
            >
        </div>

        <div class="form-group">
            <label>Gedung / Lokasi</label>
            <input
                type="text"
                name="gedung_lokasi"
                value="<?= old('gedung_lokasi', $ruangan['gedung_lokasi']) ?>"
                required
            >
        </div>

        <div class="form-group">
            <label>Kapasitas</label>
            <input
                type="number"
                name="kapasitas"
                min="1"
                value="<?= old('kapasitas', $ruangan['kapasitas']) ?>"
                required
            >
        </div>

        <div class="form-group">
            <label>Pengelola</label>
            <input
                type="text"
                name="pengelola"
                value="<?= old('pengelola', $ruangan['pengelola']) ?>"
                required
            >
        </div>

        <div class="form-group">
            <label>Status Ruangan</label>
            <select name="status_aktif" required>
                <option
                    value="Aktif"
                    <?= old('status_aktif', $ruangan['status_aktif']) == 'Aktif' ? 'selected' : '' ?>
                >
                    Aktif
                </option>

                <option
                    value="Nonaktif"
                    <?= old('status_aktif', $ruangan['status_aktif']) == 'Nonaktif' ? 'selected' : '' ?>
                >
                    Nonaktif
                </option>
            </select>
        </div>

        <div class="form-actions">
            <a href="<?= base_url('admin/ruangan') ?>" class="btn-secondary">
                Batal
            </a>

            <button type="submit" class="btn-primary">
                Simpan Perubahan
            </button>
        </div>
    </form>
</div>

<?= $this->endSection() ?>


<?= $this->extend('layouts/main') ?>

<?= $this->section('title') ?>
Edit Unit Organisasi
<?= $this->endSection() ?>

<?= $this->section('content') ?>

<div class="page-header">
    <div>
        <h1>Edit Unit Organisasi</h1>
        <p>Perbarui informasi unit organisasi.</p>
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

<?php if (session()->getFlashdata('error')): ?>
    <div class="alert-danger">
        <?= esc(session()->getFlashdata('error')) ?>
    </div>
<?php endif; ?>

<div class="account-form">
    <form
        action="<?= base_url('admin/organisasi/update/' . $akunOrganisasi['id_organisasi']) ?>"
        method="post"
    >
        <?= csrf_field() ?>

        <div class="form-group">
            <label>Nama Unit Organisasi</label>
            <input
                type="text"
                name="nama_organisasi"
                value="<?= old('nama_organisasi', $akunOrganisasi['nama_organisasi']) ?>"
                required
            >
        </div>

        <div class="form-group">
            <label>Jenis Organisasi</label>
            <input
                type="text"
                name="jenis_organisasi"
                value="<?= old('jenis_organisasi', $akunOrganisasi['jenis_organisasi']) ?>"
                required
            >
        </div>

        <div class="form-group">
            <label>Organisasi Induk</label>
            <select name="id_induk">
                <option value="">Tidak memiliki induk</option>

                <?php foreach ($organisasi as $item): ?>
                    <option
                        value="<?= $item['id_organisasi'] ?>"
                        <?= old('id_induk', $akunOrganisasi['id_induk']) == $item['id_organisasi'] ? 'selected' : '' ?>
                    >
                        <?= esc($item['nama_organisasi']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="form-group">
            <label>Prodi / Fakultas Induk</label>
            <input
                type="text"
                name="prodi_fakultas_induk"
                value="<?= old('prodi_fakultas_induk', $akunOrganisasi['prodi_fakultas_induk']) ?>"
            >
        </div>

        <div class="form-group">
            <label>Status Organisasi</label>
            <select name="status_aktif" required>
                <option
                    value="Aktif"
                    <?= old('status_aktif', $akunOrganisasi['status_aktif']) == 'Aktif' ? 'selected' : '' ?>
                >
                    Aktif
                </option>

                <option
                    value="Nonaktif"
                    <?= old('status_aktif', $akunOrganisasi['status_aktif']) == 'Nonaktif' ? 'selected' : '' ?>
                >
                    Nonaktif
                </option>
            </select>
        </div>

        <div class="form-actions">
            <a href="<?= base_url('admin/peran-unit') ?>" class="btn-secondary">
                Batal
            </a>

            <button type="submit" class="btn-primary">
                Simpan Perubahan
            </button>
        </div>
    </form>
</div>

<?= $this->endSection() ?>

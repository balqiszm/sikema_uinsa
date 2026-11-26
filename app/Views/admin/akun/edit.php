
<?= $this->extend('layouts/main') ?>

<?= $this->section('title') ?>
Edit Akun
<?= $this->endSection() ?>

<?= $this->section('content') ?>

<div class="page-header">
    <div>
        <h1>Edit Akun</h1>
        <p>Perbarui informasi akun pengguna.</p>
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
        action="<?= base_url('admin/akun/update/' . $akun['id_pengguna']) ?>"
        method="post"
    >
        <?= csrf_field() ?>

        <div class="form-group">
            <label>Nama Lengkap</label>
            <input
                type="text"
                name="nama"
                value="<?= old('nama', $akun['nama']) ?>"
                required
            >
        </div>

        <div class="form-group">
            <label>Email / Username</label>
            <input
                type="email"
                name="username_email"
                value="<?= old('username_email', $akun['username_email']) ?>"
                required
            >
        </div>

        <div class="form-group">
            <label>Password Baru</label>
            <input
                type="password"
                name="password"
                placeholder="Kosongkan jika tidak ingin mengganti password"
            >
            <small>Password minimal 8 karakter jika ingin diganti.</small>
        </div>

        <div class="form-group">
            <label>Role</label>
            <select name="id_role" required>
                <?php foreach ($role as $item): ?>
                    <option
                        value="<?= $item['id_role'] ?>"
                        <?= old('id_role', $akun['id_role']) == $item['id_role'] ? 'selected' : '' ?>
                    >
                        <?= esc($item['nama_role']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="form-group">
            <label>Organisasi</label>
            <select name="id_organisasi">
                <option value="">Tidak ada organisasi</option>

                <?php foreach ($organisasi as $item): ?>
                    <option
                        value="<?= $item['id_organisasi'] ?>"
                        <?= old('id_organisasi', $akun['id_organisasi']) == $item['id_organisasi'] ? 'selected' : '' ?>
                    >
                        <?= esc($item['nama_organisasi']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="form-group">
            <label>No. WhatsApp</label>
            <input
                type="text"
                name="no_whatsapp"
                value="<?= old('no_whatsapp', $akun['no_whatsapp']) ?>"
            >
        </div>

        <div class="form-group">
            <label>Status Akun</label>
            <select name="status_akun" required>
                <?php
                $status = ['Aktif', 'Nonaktif', 'Diblokir'];
                ?>

                <?php foreach ($status as $item): ?>
                    <option
                        value="<?= $item ?>"
                        <?= old('status_akun', $akun['status_akun']) == $item ? 'selected' : '' ?>
                    >
                        <?= $item ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="form-actions">
            <a href="<?= base_url('admin/akun') ?>" class="btn-secondary">
                Batal
            </a>

            <button type="submit" class="btn-primary">
                Simpan Perubahan
            </button>
        </div>

    </form>

</div>

<?= $this->endSection() ?>

<?= $this->extend('layouts/main') ?>

<?= $this->section('title') ?>
Edit Profil
<?= $this->endSection() ?>

<?= $this->section('content') ?>

<div class="page-heading">
    <div style="display: flex; justify-content: space-between; align-items: flex-start; gap: 16px; flex-wrap: wrap;">
        <div>
            <h1>Edit Profil</h1>
            <p>Perbarui nama, nomor WhatsApp, atau kata sandi akun Anda.</p>
        </div>
        <a href="<?= base_url('pemeriksa/profil') ?>" class="secondary-button">← Kembali ke Profil</a>
    </div>
</div>

<?php if (session()->has('error')): ?>
    <div class="alert-danger"><?= esc(session('error')) ?></div>
<?php endif; ?>

<?php if (session()->has('errors')): ?>
    <div class="alert-danger">
        <?php foreach (session('errors') as $error): ?>
            <p><?= esc($error) ?></p>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<div class="proposal-card" style="max-width: 760px;">
    <form action="<?= base_url('pemeriksa/profil') ?>" method="post" class="proposal-form">
        <?= csrf_field() ?>

        <h3>Informasi Akun</h3>
        <div class="form-group">
            <label for="nama" class="form-label">Nama <span class="required-mark">*</span></label>
            <input id="nama" name="nama" type="text" class="form-input" maxlength="150" value="<?= esc(old('nama', $profil['nama'])) ?>" required>
        </div>

        <div class="form-group">
            <label for="username_email" class="form-label">Email</label>
            <input id="username_email" type="email" class="form-input" value="<?= esc($profil['username_email']) ?>" readonly>
            <p class="review-hint">Email, peran, dan unit program studi dikelola administrator dan tidak dapat diubah dari halaman profil.</p>
        </div>

        <div class="form-group">
            <label for="no_whatsapp" class="form-label">Nomor WhatsApp</label>
            <input id="no_whatsapp" name="no_whatsapp" type="tel" class="form-input" maxlength="25" value="<?= esc(old('no_whatsapp', $profil['no_whatsapp'] ?? '')) ?>" placeholder="Contoh: 081234567890">
        </div>

        <hr style="border: 0; border-top: 1px solid var(--border); margin: 16px 0;">
        <h3>Ganti Kata Sandi (opsional)</h3>
        <p class="review-hint">Kosongkan bagian ini jika tidak ingin mengganti kata sandi.</p>

        <div class="form-group">
            <label for="password_lama" class="form-label">Kata sandi saat ini</label>
            <input id="password_lama" name="password_lama" type="password" class="form-input" autocomplete="current-password">
        </div>

        <div class="form-group">
            <label for="password_baru" class="form-label">Kata sandi baru</label>
            <input id="password_baru" name="password_baru" type="password" class="form-input" minlength="8" autocomplete="new-password">
        </div>

        <div class="form-group">
            <label for="password_konfirmasi" class="form-label">Konfirmasi kata sandi baru</label>
            <input id="password_konfirmasi" name="password_konfirmasi" type="password" class="form-input" minlength="8" autocomplete="new-password">
        </div>

        <div class="proposal-actions">
            <a href="<?= base_url('pemeriksa/profil') ?>" class="secondary-button">Batal</a>
            <button type="submit" class="primary-button">Simpan Profil</button>
        </div>
    </form>
</div>

<?= $this->endSection() ?>

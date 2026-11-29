<?= $this->extend('layouts/main') ?>

<?= $this->section('title') ?>
Profil Saya
<?= $this->endSection() ?>

<?= $this->section('content') ?>

<div class="page-heading">
    <h1>Profil Saya</h1>
    <p>Perbarui nama, nomor WhatsApp, atau kata sandi akun Anda.</p>
</div>

<?php if (session()->has('success')): ?>
    <div class="alert-success"><?= esc(session('success')) ?></div>
<?php endif; ?>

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

<div class="account-table-card" style="max-width: 760px;">
    <form action="<?= base_url('pengaju/profil') ?>" method="post" class="review-form">
        <?= csrf_field() ?>

        <h3>Informasi Akun</h3>
        <label for="nama">Nama</label>
        <input id="nama" name="nama" type="text" maxlength="150" value="<?= esc(old('nama', $akun['nama'])) ?>" required>

        <label for="username_email">Email</label>
        <input id="username_email" type="email" value="<?= esc($akun['username_email']) ?>" readonly>
        <p class="review-hint">Email, peran, dan organisasi dikelola administrator dan tidak dapat diubah dari halaman profil.</p>

        <label for="no_whatsapp">Nomor WhatsApp</label>
        <input id="no_whatsapp" name="no_whatsapp" type="tel" maxlength="25" value="<?= esc(old('no_whatsapp', $akun['no_whatsapp'] ?? '')) ?>" placeholder="Contoh: 081234567890">

        <hr style="border: 0; border-top: 1px solid var(--border); margin: 12px 0;">
        <h3>Ganti Kata Sandi (opsional)</h3>
        <p class="review-hint">Kosongkan bagian ini jika tidak ingin mengganti kata sandi.</p>

        <label for="password_lama">Kata sandi saat ini</label>
        <input id="password_lama" name="password_lama" type="password" autocomplete="current-password">

        <label for="password_baru">Kata sandi baru</label>
        <input id="password_baru" name="password_baru" type="password" minlength="8" autocomplete="new-password">

        <label for="password_konfirmasi">Konfirmasi kata sandi baru</label>
        <input id="password_konfirmasi" name="password_konfirmasi" type="password" minlength="8" autocomplete="new-password">

        <div class="form-actions">
            <button type="submit" class="primary-button">Simpan Profil</button>
        </div>
    </form>
</div>

<?= $this->endSection() ?>

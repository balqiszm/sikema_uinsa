<?= $this->extend('layouts/main') ?>

<?= $this->section('title') ?>
Profil Saya
<?= $this->endSection() ?>

<?= $this->section('content') ?>

<div class="page-heading">
    <div style="display: flex; justify-content: space-between; align-items: flex-start; gap: 16px; flex-wrap: wrap;">
        <div>
            <h1>Profil Saya</h1>
            <p>Informasi akun dan unit organisasi pengaju yang terdaftar pada SI-KEMA.</p>
        </div>
        <a href="<?= base_url('pengaju/profil/edit') ?>" class="primary-button">Edit Profil</a>
    </div>
</div>

<?php if (session()->has('success')): ?>
    <div class="alert-success"><?= esc(session('success')) ?></div>
<?php endif; ?>

<?php if (session()->has('error')): ?>
    <div class="alert-danger"><?= esc(session('error')) ?></div>
<?php endif; ?>

<div class="proposal-card" style="max-width: 760px;">
    <h3 style="margin-bottom: 18px;">Informasi Akun</h3>
    <div class="detail-grid-2" style="gap: 16px;">
        <div>
            <span class="form-label" style="display: block; color: var(--text-muted); font-size: 0.85rem;">Nama Lengkap</span>
            <p style="font-weight: 600; margin-top: 4px;"><?= esc($akun['nama']) ?></p>
        </div>
        <div>
            <span class="form-label" style="display: block; color: var(--text-muted); font-size: 0.85rem;">Email</span>
            <p style="font-weight: 600; margin-top: 4px;"><?= esc($akun['username_email']) ?></p>
        </div>
        <div>
            <span class="form-label" style="display: block; color: var(--text-muted); font-size: 0.85rem;">Nomor WhatsApp</span>
            <p style="font-weight: 600; margin-top: 4px;"><?= esc($akun['no_whatsapp'] ?: '-') ?></p>
        </div>
        <div>
            <span class="form-label" style="display: block; color: var(--text-muted); font-size: 0.85rem;">Status Akun</span>
            <p style="margin-top: 4px;"><span class="status-badge disetujui"><?= esc($akun['status_akun'] ?? 'Aktif') ?></span></p>
        </div>
        <div>
            <span class="form-label" style="display: block; color: var(--text-muted); font-size: 0.85rem;">Peran</span>
            <p style="font-weight: 600; margin-top: 4px;"><?= esc($pengaju['nama_role'] ?? 'Pengaju') ?></p>
        </div>
        <div>
            <span class="form-label" style="display: block; color: var(--text-muted); font-size: 0.85rem;">Unit Organisasi</span>
            <p style="font-weight: 600; margin-top: 4px;">
                <?= esc($pengaju['nama_organisasi'] ?? '-') ?>
                <?php if (!empty($pengaju['jenis_organisasi'])): ?>
                    (<?= esc($pengaju['jenis_organisasi']) ?>)
                <?php endif; ?>
            </p>
        </div>
    </div>
    <p class="review-hint" style="margin-top: 20px;">Email, peran, dan unit organisasi dikelola administrator dan tidak dapat diubah dari halaman profil.</p>
</div>

<?= $this->endSection() ?>

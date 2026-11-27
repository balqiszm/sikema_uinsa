<?= $this->extend('layouts/main') ?>

<?= $this->section('title') ?>
Konfirmasi Unggah LPJ
<?= $this->endSection() ?>

<?= $this->section('content') ?>

<div class="page-heading">
    <h1>Konfirmasi Unggah LPJ</h1>
    <p>Laporan Pertanggungjawaban telah tercatat dan diteruskan ke verifikator.</p>
</div>

<div class="confirm-card">
    <div class="confirm-icon">✓</div>
    <h2 style="color: var(--green-dark); font-size: 16px; margin-bottom: 6px;">
        <?= !empty($isRevisi) ? 'Revisi LPJ Berhasil Dikirim' : 'LPJ Berhasil Diunggah' ?>
    </h2>
    <p style="color: var(--text-muted); font-size: 10px;">
        Verifikator telah menerima notifikasi untuk memeriksa LPJ kegiatan Anda.
    </p>

    <div class="confirm-summary">
        <dl class="detail-kv">
            <dt>Kode Pengajuan</dt>
            <dd><?= esc($pengajuan['kode_pengajuan']) ?></dd>

            <dt>Kegiatan</dt>
            <dd><?= esc($pengajuan['nama_kegiatan']) ?></dd>

            <dt>Verifikator LPJ</dt>
            <dd><?= esc($verifikator['label'] ?? '-') ?></dd>
        </dl>
    </div>

    <div style="margin-bottom: 16px;">
        <span class="status-badge diproses">Menunggu Verifikasi</span>
    </div>

    <div style="display: flex; flex-direction: column; gap: 10px; align-items: center;">
        <a href="<?= base_url('pengaju/lpj') ?>" class="primary-button" style="text-decoration: none; width: 100%; max-width: 280px;">
            Kembali ke Daftar LPJ →
        </a>
        <a href="<?= base_url('dashboard') ?>" class="secondary-button" style="width: 100%; max-width: 280px;">
            Kembali ke Beranda
        </a>
    </div>
</div>

<?= $this->endSection() ?>

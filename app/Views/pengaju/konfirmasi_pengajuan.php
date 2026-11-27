<?= $this->extend('layouts/main') ?>

<?= $this->section('title') ?>
Konfirmasi Pengajuan
<?= $this->endSection() ?>

<?= $this->section('content') ?>

<div class="page-heading">
    <h1>Konfirmasi Pengajuan</h1>
    <p>Pengajuan tersimpan dan notifikasi dikirim ke pemeriksa.</p>
</div>

<div class="confirm-card">
    <div class="confirm-icon">✓</div>
    <h2 style="color: var(--green-dark); font-size: 16px; margin-bottom: 6px;">
        <?= !empty($isRevisi) ? 'Revisian Berhasil Dikirim' : 'Pengajuan Berhasil Dikirim' ?>
    </h2>
    <p style="color: var(--text-muted); font-size: 10px;">
        Proposal kamu telah diteruskan ke pemeriksa sesuai jalur organisasi.
    </p>

    <div class="confirm-summary">
        <dl class="detail-kv">
            <dt>ID Pengajuan</dt>
            <dd><?= esc($pengajuan['kode_pengajuan']) ?></dd>

            <dt>Kegiatan</dt>
            <dd><?= esc($pengajuan['nama_kegiatan']) ?></dd>

            <dt>Pemeriksa</dt>
            <dd>
                <?php if (!empty($jalurPemeriksa)): ?>
                    <?= esc(implode(' → ', array_column($jalurPemeriksa, 'peran'))) ?>
                <?php else: ?>
                    <?= esc($pengajuan['tahap_saat_ini']) ?>
                <?php endif; ?>
            </dd>
        </dl>
    </div>

    <div style="margin-bottom: 16px;">
        <span class="status-badge diproses">Menunggu</span>
    </div>

    <div style="display: flex; flex-direction: column; gap: 10px; align-items: center;">
        <a href="<?= base_url('pengaju/kegiatan/detail/' . (int) $pengajuan['id_pengajuan']) ?>" class="primary-button" style="text-decoration: none; width: 100%; max-width: 280px;">
            Lihat Status Pengajuan →
        </a>
        <a href="<?= base_url('dashboard') ?>" class="secondary-button" style="width: 100%; max-width: 280px;">
            Kembali ke Beranda
        </a>
    </div>
</div>

<?= $this->endSection() ?>

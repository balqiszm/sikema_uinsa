<?= $this->extend('layouts/main') ?>

<?= $this->section('title') ?>
Kegiatan Selesai
<?= $this->endSection() ?>

<?= $this->section('content') ?>

<div class="page-heading">
    <h1>Ringkasan Kegiatan Selesai</h1>
    <p><?= esc($pengajuan['kode_pengajuan']) ?> — <?= esc($pengajuan['nama_kegiatan']) ?></p>
</div>

<div class="info-banner" style="margin-bottom: 18px;">
    <div>
        <strong>LPJ Disetujui &amp; Kegiatan Selesai</strong>
        <p style="margin-top: 2px;">Seluruh tahapan pengajuan, pelaksanaan, hingga verifikasi LPJ telah tuntas.</p>
    </div>
</div>

<div class="detail-grid-2">
    <div class="detail-card">
        <h3>Informasi Kegiatan</h3>
        <dl class="detail-kv">
            <dt>Kode Pengajuan</dt>
            <dd><?= esc($pengajuan['kode_pengajuan']) ?></dd>

            <dt>Nama Kegiatan</dt>
            <dd><?= esc($pengajuan['nama_kegiatan']) ?></dd>

            <dt>Tanggal</dt>
            <dd><?= esc($pengajuan['tanggal_kegiatan']) ?></dd>

            <dt>Lokasi</dt>
            <dd><?= esc($pengajuan['lokasi_kegiatan'] ?: '-') ?></dd>

            <dt>Status Akhir</dt>
            <dd><span class="status-badge selesai"><?= esc($pengajuan['status_pengajuan']) ?></span></dd>
        </dl>
    </div>

    <div class="detail-card">
        <h3>Riwayat Proses Kegiatan</h3>
        <?php if (empty($riwayat)): ?>
            <p style="font-size: 10px; color: var(--text-muted);">Belum ada riwayat tercatat.</p>
        <?php else: ?>
            <div class="timeline-list">
                <?php foreach ($riwayat as $r): ?>
                    <div class="timeline-item">
                        <div class="timeline-dot"></div>
                        <div class="timeline-content">
                            <strong><?= esc($r['aksi']) ?></strong>
                            <div style="font-size: 9px; color: var(--text-muted); margin-top: 2px;">
                                <?= esc($r['waktu']) ?> · <?= esc($r['nama_pelaku'] ?? '-') ?> (<?= esc($r['role_pelaku'] ?? '-') ?>)
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</div>

<div class="form-actions" style="margin-top: 18px;">
    <a href="<?= base_url('pengaju/lpj') ?>" class="secondary-button">← Kembali ke Daftar LPJ</a>
    <a href="<?= base_url('pengaju/lpj/preview/' . (int) $pengajuan['id_pengajuan']) ?>" class="secondary-button">Preview Dokumen LPJ</a>
    <a href="<?= base_url('pengaju/lpj/unduh/' . (int) $pengajuan['id_pengajuan']) ?>" class="secondary-button">↓ Unduh PDF LPJ</a>
    <a href="<?= base_url('pengaju/kegiatan/detail/' . (int) $pengajuan['id_pengajuan']) ?>" class="primary-button" style="text-decoration: none;">Lihat Detail Tracking</a>
</div>

<?= $this->endSection() ?>

<?= $this->extend('layouts/main') ?>

<?= $this->section('title') ?>
Pemeriksaan LPJ
<?= $this->endSection() ?>

<?= $this->section('content') ?>

<?php
$statusClass = match ($lpj['status_verifikasi']) {
    'Disetujui' => 'disetujui',
    'Ditolak' => 'ditolak',
    'Perlu Revisi' => 'revisi',
    default => 'diproses',
};
?>

<div class="page-heading">
    <h1>Pemeriksaan LPJ</h1>
    <p><?= esc($lpj['kode_pengajuan']) ?> · <?= esc($lpj['nama_organisasi']) ?></p>
</div>

<?= view('pemeriksa/_messages') ?>

<div class="reviewer-summary">
    <div>
        <h2><?= esc($lpj['nama_kegiatan']) ?></h2>
        <p><?= esc($lpj['nama_pengaju']) ?> · <?= esc($lpj['jenis_organisasi']) ?></p>
    </div>
    <span class="status-badge <?= $statusClass ?>"><?= esc($lpj['status_verifikasi']) ?> · v<?= (int) $lpj['versi_revisi'] ?></span>
</div>

<div class="detail-grid-2">
    <section class="detail-card">
        <h3>Informasi Kegiatan</h3>
        <dl class="detail-kv">
            <dt>Tanggal</dt>
            <dd><?= esc($lpj['tanggal_kegiatan']) ?></dd>
            <dt>Lokasi</dt>
            <dd><?= esc($lpj['lokasi_kegiatan'] ?: '-') ?></dd>
            <dt>Tanggal Unggah</dt>
            <dd><?= esc($lpj['tanggal_unggah']) ?></dd>
        </dl>
        <div class="review-files">
            <h4>Dokumen LPJ</h4>
            <a href="<?= base_url('pemeriksa/berkas/lpj/' . (int) $lpj['id_lpj']) ?>" class="file-item">
                LPJ v<?= (int) $lpj['versi_revisi'] ?>
                <span class="table-action">Unduh PDF</span>
            </a>
            <?php foreach ($documents as $document): ?>
                <a href="<?= base_url('pemeriksa/berkas/lpj-pendukung/' . (int) $document['id_dokumen']) ?>" class="file-item">
                    <?= esc($document['nama_file']) ?>
                    <span class="table-action">Unduh</span>
                </a>
            <?php endforeach; ?>
        </div>
    </section>

    <section class="detail-card">
        <h3>Riwayat Keputusan LPJ</h3>
        <?php if (empty($decisions)): ?>
            <p class="empty-state">Belum ada keputusan pemeriksa.</p>
        <?php else: ?>
            <div class="timeline-list">
                <?php foreach ($decisions as $decision): ?>
                    <div class="timeline-item">
                        <span class="timeline-time"><?= esc(date('d M H:i', strtotime((string) $decision['waktu_keputusan']))) ?></span>
                        <div>
                            <strong><?= esc($decision['role_pemeriksa'] ?: 'Pemeriksa') ?> · <?= esc($decision['keputusan']) ?></strong>
                            <p class="review-hint"><?= esc($decision['catatan_revisi'] ?: 'Tanpa catatan') ?></p>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>
</div>

<?php if ($canReview): ?>
    <section class="detail-card review-action-card">
        <?= view('pemeriksa/_decision_form', [
            'actionUrl' => base_url('pemeriksa/lpj/' . (int) $lpj['id_lpj'] . '/keputusan'),
        ]) ?>
    </section>
<?php else: ?>
    <div class="info-banner">
        <div>
            <strong>LPJ ini tidak sedang menunggu keputusan Anda.</strong>
            <p>Anda tetap dapat melihat dokumen dan riwayat pemeriksaan sesuai kewenangan.</p>
        </div>
    </div>
<?php endif; ?>

<section class="detail-card">
    <h3>Riwayat Pengajuan</h3>
    <?= view('pemeriksa/_history', ['history' => $history]) ?>
</section>

<div class="form-actions"><a href="<?= base_url('pemeriksa/tugas') ?>" class="secondary-button">Kembali ke Inbox</a></div>

<?= $this->endSection() ?>

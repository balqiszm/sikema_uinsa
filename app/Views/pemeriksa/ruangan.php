<?= $this->extend('layouts/main') ?>

<?= $this->section('title') ?>
Pemeriksaan Peminjaman Ruangan
<?= $this->endSection() ?>

<?= $this->section('content') ?>

<?php
$statusClass = match ($peminjaman['status_peminjaman']) {
    'Disetujui' => 'disetujui',
    'Ditolak', 'Dibatalkan' => 'ditolak',
    'Perlu Revisi' => 'revisi',
    default => 'diproses',
};
?>

<div class="page-heading">
    <h1>Pemeriksaan Peminjaman Ruangan</h1>
    <p><?= esc($peminjaman['kode_peminjaman']) ?> · <?= esc($peminjaman['nama_organisasi'] ?: '-') ?></p>
</div>

<?= view('pemeriksa/_messages') ?>

<?php if (!empty($isRiwayatMode) && !empty($riwayatDecision)): ?>
    <div class="info-banner" style="margin-bottom: 16px;">
        <div>
            <strong>Mode Riwayat Pemeriksaan (Baca-Saja)</strong>
            <p>
                Keputusan Anda: <strong><?= esc($riwayatDecision['keputusan']) ?></strong>
                · <?= esc($riwayatDecision['waktu_keputusan']) ?>
                <?php if (!empty($riwayatDecision['catatan_revisi'])): ?>
                    · Catatan: <?= esc($riwayatDecision['catatan_revisi']) ?>
                <?php endif; ?>
            </p>
        </div>
    </div>
<?php endif; ?>

<div class="reviewer-summary">
    <div>
        <h2><?= esc($peminjaman['nama_ruangan'] ?: 'Permohonan Ruangan') ?></h2>
        <p><?= esc($peminjaman['nama_pengaju']) ?> · <?= esc($peminjaman['keperluan']) ?></p>
    </div>
    <span class="status-badge <?= $statusClass ?>"><?= esc($peminjaman['status_peminjaman']) ?></span>
</div>

<div class="detail-grid-2">
    <section class="detail-card">
        <h3>Informasi Permohonan</h3>
        <dl class="detail-kv">
            <dt>Kode</dt><dd><?= esc($peminjaman['kode_peminjaman']) ?></dd>
            <dt>Organisasi</dt><dd><?= esc($peminjaman['nama_organisasi'] ?: '-') ?></dd>
            <dt>Ruangan</dt><dd><?= esc($peminjaman['nama_ruangan'] ?: '-') ?> · <?= esc($peminjaman['gedung_lokasi'] ?: '-') ?></dd>
            <dt>Tanggal</dt><dd><?= esc($peminjaman['tanggal_pinjam']) ?></dd>
            <dt>Waktu</dt><dd><?= esc(substr((string) $peminjaman['waktu_mulai'], 0, 5)) ?>–<?= esc(substr((string) $peminjaman['waktu_selesai'], 0, 5)) ?> WIB</dd>
            <dt>Kapasitas</dt><dd><?= (int) $peminjaman['jumlah_peserta'] ?> peserta / kapasitas <?= (int) ($peminjaman['kapasitas'] ?? 0) ?></dd>
            <dt>Ketersediaan</dt><dd><?= esc($peminjaman['status_ketersediaan']) ?></dd>
            <dt>Kegiatan Terkait</dt>
            <dd>
                <?php if ($canViewProposal && !empty($peminjaman['nama_kegiatan'])): ?>
                    <a href="<?= base_url('pemeriksa/proposal/' . (int) $peminjaman['id_pengajuan']) ?>"><?= esc($peminjaman['nama_kegiatan']) ?></a>
                <?php elseif (!empty($peminjaman['nama_kegiatan'])): ?>
                    <?= esc($peminjaman['nama_kegiatan']) ?>
                <?php else: ?>
                    Tidak ada proposal terkait
                <?php endif; ?>
            </dd>
        </dl>
    </section>
    <section class="detail-card">
        <h3><?= $canReview ? 'Pemeriksaan Jadwal' : 'Informasi Jadwal' ?></h3>
        <p class="review-copy">
            <?= $canReview
                ? 'Pastikan tanggal, waktu, kapasitas, dan ketersediaan ruangan sesuai sebelum menyetujui permohonan.'
                : 'Informasi jadwal dan riwayat permohonan ruangan.' ?>
        </p>
        <?php if ($peminjaman['status_peminjaman'] === 'Disetujui'): ?>
            <div class="alert-success">Permohonan ini telah disetujui.</div>
        <?php endif; ?>
        <?php if ($nodin): ?>
            <div class="review-files">
                <h4>Nota Dinas</h4>
                <div class="file-item">
                    <span><?= esc($nodin['nomor_dokumen']) ?> · <?= esc($nodin['tanggal_terbit']) ?></span>
                    <?php if (!empty($nodin['file_dokumen'])): ?>
                        <div style="display: flex; gap: 6px;">
                            <a href="<?= base_url('pemeriksa/berkas/nodin-sk/' . (int) $nodin['id_dokumen_admin']) ?>?mode=preview"
                               class="table-action js-doc-preview"
                               data-preview-url="<?= base_url('pemeriksa/berkas/nodin-sk/' . (int) $nodin['id_dokumen_admin']) ?>?mode=preview"
                               data-download-url="<?= base_url('pemeriksa/berkas/nodin-sk/' . (int) $nodin['id_dokumen_admin']) ?>"
                               data-doc-title="Nota Dinas <?= esc($nodin['nomor_dokumen']) ?>"
                               data-doc-ext="pdf">Lihat</a>
                            <a href="<?= base_url('pemeriksa/berkas/nodin-sk/' . (int) $nodin['id_dokumen_admin']) ?>" class="table-action">Unduh PDF</a>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        <?php endif; ?>
    </section>
</div>

<?php if ($canReview): ?>
    <section class="detail-card review-action-card">
        <?= view('pemeriksa/_decision_form', [
            'actionUrl' => base_url('pemeriksa/ruangan/' . (int) $peminjaman['id_peminjaman'] . '/keputusan'),
        ]) ?>
    </section>
<?php endif; ?>

<?php if ($canIssue): ?>
    <section class="detail-card review-action-card">
        <h3>Penerbitan Nota Dinas</h3>
        <p class="review-hint">Nota Dinas dapat diterbitkan setelah permohonan ruangan disetujui.</p>
        <form action="<?= base_url('pemeriksa/ruangan/' . (int) $peminjaman['id_peminjaman'] . '/terbitkan-nota-dinas') ?>" method="post" enctype="multipart/form-data" class="review-form">
            <?= csrf_field() ?>
            <label for="nomor_dokumen">Nomor Nota Dinas</label>
            <input id="nomor_dokumen" type="text" name="nomor_dokumen" value="<?= esc(old('nomor_dokumen')) ?>" maxlength="100" required>
            <label for="tanggal_terbit">Tanggal Terbit</label>
            <input id="tanggal_terbit" type="date" name="tanggal_terbit" value="<?= esc(old('tanggal_terbit', date('Y-m-d'))) ?>" required>
            <label for="file_dokumen">Lampiran PDF (opsional, maksimal 10 MB)</label>
            <input id="file_dokumen" type="file" name="file_dokumen" accept="application/pdf,.pdf">
            <div class="form-actions"><button type="submit" class="primary-button">Terbitkan Nota Dinas</button></div>
        </form>
    </section>
<?php endif; ?>

<div class="detail-grid-2">
    <section class="detail-card">
        <h3>Riwayat Keputusan</h3>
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
    <section class="detail-card">
        <h3>Riwayat Permohonan</h3>
        <?= view('pemeriksa/_history', ['history' => $history]) ?>
    </section>
</div>

<div class="form-actions"><a href="<?= esc($backUrl ?? base_url('pemeriksa/tugas')) ?>" class="secondary-button"><?= esc($backLabel ?? 'Kembali ke Inbox') ?></a></div>

<?= view('pemeriksa/_doc_preview_modal') ?>

<?= $this->endSection() ?>

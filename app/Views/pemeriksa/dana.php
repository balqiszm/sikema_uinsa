<?= $this->extend('layouts/main') ?>

<?= $this->section('title') ?>
Pemeriksaan Pengajuan Dana
<?= $this->endSection() ?>

<?= $this->section('content') ?>

<?php
$statusClass = match ($dana['status_pemeriksaan']) {
    'Disetujui' => 'disetujui',
    'Ditolak' => 'ditolak',
    'Perlu Revisi' => 'revisi',
    default => 'diproses',
};
?>

<div class="page-heading">
    <h1>Pemeriksaan Pengajuan Dana</h1>
    <p><?= esc($dana['kode_pengajuan']) ?> · <?= esc($dana['nama_organisasi']) ?></p>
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
        <h2><?= esc($dana['nama_kegiatan']) ?></h2>
        <p><?= esc($dana['nama_pengaju']) ?> · <?= esc($dana['jenis_organisasi']) ?></p>
    </div>
    <span class="status-badge <?= $statusClass ?>"><?= esc($dana['status_pemeriksaan']) ?></span>
</div>

<div class="detail-grid-2">
    <section class="detail-card">
        <h3>Ringkasan Pengajuan</h3>
        <dl class="detail-kv">
            <dt>Organisasi</dt><dd><?= esc($dana['nama_organisasi']) ?></dd>
            <dt>Tanggal Kegiatan</dt><dd><?= esc($dana['tanggal_kegiatan']) ?></dd>
            <dt>Lokasi</dt><dd><?= esc($dana['lokasi_kegiatan'] ?: '-') ?></dd>
            <dt>Anggaran RAB</dt><dd>Rp <?= number_format((float) $dana['total_anggaran'], 0, ',', '.') ?></dd>
            <dt>Nominal Diajukan</dt><dd><strong>Rp <?= number_format((float) $dana['nominal'], 0, ',', '.') ?></strong></dd>
            <dt>Status RAB</dt><dd><?= esc($dana['status_kesesuaian'] ?: '-') ?></dd>
            <dt>Status Pencairan</dt>
            <dd>
                <span class="status-badge <?= ($dana['status_pencairan'] ?? '') === 'Cair' ? 'disetujui' : 'diproses' ?>">
                    <?= esc($dana['status_pencairan'] ?? 'Belum Cair') ?>
                </span>
                <?php if (!empty($dana['tanggal_pencairan'])): ?>
                    · <?= esc($dana['tanggal_pencairan']) ?>
                <?php endif; ?>
            </dd>
            <dt>Pemeriksa</dt><dd><?= esc(session()->get('nama_role') ?? '-') ?></dd>
        </dl>
        <div class="review-copy">
            <h4>Konsep Kegiatan</h4>
            <p><?= nl2br(esc($dana['deskripsi_konsep'] ?: 'Belum diisi.')) ?></p>
        </div>
        <div class="review-files">
            <h4>Dokumen Proposal &amp; Pendukung</h4>
            <?php if (!empty($proposalFile)): ?>
                <div class="file-item">
                    <span>Proposal v<?= (int) $proposalFile['versi_revisi'] ?></span>
                    <div style="display: flex; gap: 6px;">
                        <a href="<?= base_url('pemeriksa/berkas/proposal/' . (int) $proposalFile['id_proposal']) ?>?mode=preview"
                           class="table-action js-doc-preview"
                           data-preview-url="<?= base_url('pemeriksa/berkas/proposal/' . (int) $proposalFile['id_proposal']) ?>?mode=preview"
                           data-download-url="<?= base_url('pemeriksa/berkas/proposal/' . (int) $proposalFile['id_proposal']) ?>"
                           data-doc-title="Proposal v<?= (int) $proposalFile['versi_revisi'] ?>"
                           data-doc-ext="pdf">Lihat</a>
                        <a href="<?= base_url('pemeriksa/berkas/proposal/' . (int) $proposalFile['id_proposal']) ?>" class="table-action">Unduh PDF</a>
                    </div>
                </div>
            <?php endif; ?>
            <?php foreach ($documents ?? [] as $document): ?>
                <?php $docExt = strtolower(pathinfo((string) $document['nama_file'], PATHINFO_EXTENSION)); ?>
                <div class="file-item">
                    <span><?= esc($document['nama_file']) ?></span>
                    <div style="display: flex; gap: 6px;">
                        <a href="<?= base_url('pemeriksa/berkas/pendukung/' . (int) $document['id_dokumen']) ?>?mode=preview"
                           class="table-action js-doc-preview"
                           data-preview-url="<?= base_url('pemeriksa/berkas/pendukung/' . (int) $document['id_dokumen']) ?>?mode=preview"
                           data-download-url="<?= base_url('pemeriksa/berkas/pendukung/' . (int) $document['id_dokumen']) ?>"
                           data-doc-title="<?= esc($document['nama_file']) ?>"
                           data-doc-ext="<?= esc($docExt) ?>">Lihat</a>
                        <a href="<?= base_url('pemeriksa/berkas/pendukung/' . (int) $document['id_dokumen']) ?>" class="table-action">Unduh</a>
                    </div>
                </div>
            <?php endforeach; ?>
            <p style="margin-top: 8px;">
                <a href="<?= base_url('pemeriksa/proposal/' . (int) $dana['id_pengajuan']) ?>" class="table-action">Lihat Detail Proposal &amp; Riwayat</a>
            </p>
        </div>
    </section>
    <section class="detail-card">
        <h3>Rincian RAB</h3>
        <?php if (empty($items)): ?>
            <p class="empty-state">Belum ada rincian item RAB.</p>
        <?php else: ?>
            <div class="table-wrapper">
                <table class="account-table">
                    <thead>
                        <tr><th>Uraian</th><th>Jumlah</th><th>Harga Satuan</th><th>Subtotal</th></tr>
                    </thead>
                    <tbody>
                    <?php foreach ($items as $item): ?>
                        <tr>
                            <td><?= esc($item['uraian_item']) ?></td>
                            <td><?= (int) $item['jumlah'] ?></td>
                            <td>Rp <?= number_format((float) $item['harga_satuan'], 0, ',', '.') ?></td>
                            <td>Rp <?= number_format((float) $item['subtotal'], 0, ',', '.') ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </section>
</div>

<?php if ($canReview): ?>
    <section class="detail-card review-action-card">
        <?= view('pemeriksa/_decision_form', [
            'actionUrl' => base_url('pemeriksa/dana/' . (int) $dana['id_dana'] . '/keputusan'),
        ]) ?>
    </section>
<?php endif; ?>

<?php if ($canIssueSk): ?>
    <section class="detail-card review-action-card">
        <h3>Penerbitan SK Dana</h3>
        <p class="review-hint">SK dapat diterbitkan oleh pemeriksa dana yang berwenang setelah pengajuan dana disetujui.</p>
        <form action="<?= base_url('pemeriksa/dana/' . (int) $dana['id_dana'] . '/terbitkan-sk') ?>" method="post" enctype="multipart/form-data" class="review-form">
            <?= csrf_field() ?>
            <label for="nomor_dokumen">Nomor SK</label>
            <input id="nomor_dokumen" type="text" name="nomor_dokumen" value="<?= esc(old('nomor_dokumen')) ?>" maxlength="100" required>
            <label for="tanggal_terbit">Tanggal Terbit</label>
            <input id="tanggal_terbit" type="date" name="tanggal_terbit" value="<?= esc(old('tanggal_terbit', date('Y-m-d'))) ?>" required>
            <label for="file_dokumen">Lampiran PDF (opsional, maksimal 10 MB)</label>
            <input id="file_dokumen" type="file" name="file_dokumen" accept="application/pdf,.pdf">
            <div class="form-actions"><button type="submit" class="primary-button">Terbitkan SK</button></div>
        </form>
    </section>
<?php elseif ($sk): ?>
    <div class="info-banner">
        <div>
            <strong>SK Dana telah diterbitkan</strong>
            <p>Nomor <?= esc($sk['nomor_dokumen']) ?> · <?= esc($sk['tanggal_terbit']) ?></p>
        </div>
        <?php if (!empty($sk['file_dokumen'])): ?>
            <div style="display: flex; gap: 8px;">
                <a href="<?= base_url('pemeriksa/berkas/nodin-sk/' . (int) $sk['id_dokumen_admin']) ?>?mode=preview"
                   class="secondary-button js-doc-preview"
                   data-preview-url="<?= base_url('pemeriksa/berkas/nodin-sk/' . (int) $sk['id_dokumen_admin']) ?>?mode=preview"
                   data-download-url="<?= base_url('pemeriksa/berkas/nodin-sk/' . (int) $sk['id_dokumen_admin']) ?>"
                   data-doc-title="SK <?= esc($sk['nomor_dokumen']) ?>"
                   data-doc-ext="pdf">Lihat</a>
                <a href="<?= base_url('pemeriksa/berkas/nodin-sk/' . (int) $sk['id_dokumen_admin']) ?>" class="secondary-button">Unduh PDF</a>
            </div>
        <?php endif; ?>
    </div>
<?php endif; ?>

<?php if (!empty($canRecordDisbursement)): ?>
    <section class="detail-card review-action-card">
        <h3>Catat Pencairan Dana</h3>
        <p class="review-hint">Catat tanggal dan nominal pencairan setelah dana disetujui agar pengaju dapat melanjutkan ke tahap Pelaksanaan.</p>
        <form action="<?= base_url('pemeriksa/dana/' . (int) $dana['id_dana'] . '/pencairan') ?>" method="post" class="review-form">
            <?= csrf_field() ?>
            <label for="tanggal_pencairan">Tanggal Pencairan</label>
            <input id="tanggal_pencairan" type="date" name="tanggal_pencairan" value="<?= esc(old('tanggal_pencairan', date('Y-m-d'))) ?>" required>
            <label for="nominal_pencairan">Nominal Pencairan (Rp)</label>
            <input id="nominal_pencairan" type="number" step="0.01" min="1" name="nominal" value="<?= esc(old('nominal', (float) $dana['nominal'])) ?>" required>
            <div class="form-actions"><button type="submit" class="primary-button">Catat Pencairan Dana</button></div>
        </form>
    </section>
<?php elseif (($dana['status_pencairan'] ?? '') === 'Cair'): ?>
    <div class="info-banner">
        <div>
            <strong>Dana telah dicairkan</strong>
            <p>Rp <?= number_format((float) $dana['nominal'], 0, ',', '.') ?> · Tanggal <?= esc($dana['tanggal_pencairan'] ?: '-') ?></p>
        </div>
    </div>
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
        <h3>Riwayat Pengajuan Dana</h3>
        <?= view('pemeriksa/_history', ['history' => $history]) ?>
    </section>
</div>

<div class="form-actions"><a href="<?= esc($backUrl ?? base_url('pemeriksa/tugas')) ?>" class="secondary-button"><?= esc($backLabel ?? 'Kembali ke Inbox') ?></a></div>

<?= view('pemeriksa/_doc_preview_modal') ?>

<?= $this->endSection() ?>

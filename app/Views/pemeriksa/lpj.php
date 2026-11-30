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
$totalRab    = (float) ($rab['total_anggaran'] ?? 0);
$nominalCair = (float) ($dana['nominal'] ?? 0);
$totalReal   = (float) ($lpj['total_realisasi'] ?? 0);
$basisDana   = $nominalCair > 0 ? $nominalCair : $totalRab;
$sisaDana    = $basisDana - $totalReal;
?>

<div class="page-heading">
    <div style="display: flex; justify-content: space-between; align-items: flex-start; gap: 12px; flex-wrap: wrap;">
        <div>
            <h1>Pemeriksaan LPJ</h1>
            <p><?= esc($lpj['kode_pengajuan']) ?> · <?= esc($lpj['nama_organisasi']) ?></p>
        </div>
        <div style="display: flex; gap: 8px; flex-wrap: wrap;">
            <a href="<?= base_url('pemeriksa/lpj/' . (int) $lpj['id_lpj'] . '/preview') ?>" class="secondary-button">Preview Dokumen</a>
            <a href="<?= base_url('pemeriksa/lpj/' . (int) $lpj['id_lpj'] . '/unduh') ?>" class="secondary-button">↓ Unduh PDF LPJ</a>
        </div>
    </div>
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
        <h3>Informasi Pelaksanaan Kegiatan</h3>
        <dl class="detail-kv">
            <dt>Tanggal Pelaksanaan</dt>
            <dd><?= esc($lpj['tanggal_pelaksanaan'] ?: $lpj['tanggal_kegiatan']) ?></dd>
            <dt>Lokasi</dt>
            <dd><?= esc($lpj['lokasi_pelaksanaan'] ?: ($lpj['lokasi_kegiatan'] ?: '-')) ?></dd>
            <dt>Peserta Hadir</dt>
            <dd><?= esc($lpj['jumlah_peserta_hadir'] ?? '-') ?> orang</dd>
            <dt>Ketua / Bendahara</dt>
            <dd><?= esc($lpj['ketua_pelaksana'] ?: $lpj['nama_pengaju']) ?> / <?= esc($lpj['bendahara'] ?: '-') ?></dd>
            <dt>Nomor SK / Nodin</dt>
            <dd>SK: <?= esc($sk['nomor_dokumen'] ?? '-') ?> · Nodin: <?= esc($nodin['nomor_dokumen'] ?? '-') ?></dd>
            <dt>Tanggal Unggah</dt>
            <dd><?= esc($lpj['tanggal_unggah']) ?></dd>
        </dl>

        <?php if (!empty($lpj['ringkasan_pelaksanaan'])): ?>
            <h4 style="margin-top: 12px;">Ringkasan Pelaksanaan &amp; Capaian</h4>
            <p style="font-size: 11px; line-height: 1.5; margin-top: 4px;"><?= nl2br(esc($lpj['ringkasan_pelaksanaan'])) ?></p>
        <?php endif; ?>
        <?php if (!empty($lpj['kendala_evaluasi'])): ?>
            <h4 style="margin-top: 10px;">Evaluasi &amp; Kendala</h4>
            <p style="font-size: 11px; line-height: 1.5; margin-top: 4px;"><?= nl2br(esc($lpj['kendala_evaluasi'])) ?></p>
        <?php endif; ?>

        <div class="review-files" style="margin-top: 14px;">
            <h4>Dokumen &amp; Lampiran LPJ</h4>
            <?php if (!empty($lpj['file_lpj'])): ?>
                <div class="file-item">
                    <span>PDF LPJ Diunggah v<?= (int) $lpj['versi_revisi'] ?></span>
                    <div style="display: flex; gap: 6px;">
                        <a href="<?= base_url('pemeriksa/berkas/lpj/' . (int) $lpj['id_lpj']) ?>?mode=preview"
                           class="table-action js-doc-preview"
                           data-preview-url="<?= base_url('pemeriksa/berkas/lpj/' . (int) $lpj['id_lpj']) ?>?mode=preview"
                           data-download-url="<?= base_url('pemeriksa/berkas/lpj/' . (int) $lpj['id_lpj']) ?>"
                           data-doc-title="PDF LPJ Diunggah v<?= (int) $lpj['versi_revisi'] ?>"
                           data-doc-ext="pdf">Lihat</a>
                        <a href="<?= base_url('pemeriksa/berkas/lpj/' . (int) $lpj['id_lpj']) ?>" class="table-action">Unduh PDF</a>
                    </div>
                </div>
            <?php endif; ?>
            <div class="file-item">
                <span>Dokumen LPJ Sistem (PDF)</span>
                <div style="display: flex; gap: 6px;">
                    <a href="<?= base_url('pemeriksa/lpj/' . (int) $lpj['id_lpj'] . '/preview') ?>" class="table-action">Lihat</a>
                    <a href="<?= base_url('pemeriksa/lpj/' . (int) $lpj['id_lpj'] . '/unduh') ?>" class="table-action">Unduh PDF</a>
                </div>
            </div>
            <?php foreach ($documents as $document): ?>
                <?php $docExt = strtolower(pathinfo((string) $document['nama_file'], PATHINFO_EXTENSION)); ?>
                <div class="file-item">
                    <span><?= esc($document['nama_file']) ?></span>
                    <div style="display: flex; gap: 6px;">
                        <a href="<?= base_url('pemeriksa/berkas/lpj-pendukung/' . (int) $document['id_dokumen']) ?>?mode=preview"
                           class="table-action js-doc-preview"
                           data-preview-url="<?= base_url('pemeriksa/berkas/lpj-pendukung/' . (int) $document['id_dokumen']) ?>?mode=preview"
                           data-download-url="<?= base_url('pemeriksa/berkas/lpj-pendukung/' . (int) $document['id_dokumen']) ?>"
                           data-doc-title="<?= esc($document['nama_file']) ?>"
                           data-doc-ext="<?= esc($docExt) ?>">Lihat</a>
                        <a href="<?= base_url('pemeriksa/berkas/lpj-pendukung/' . (int) $document['id_dokumen']) ?>" class="table-action">Unduh</a>
                    </div>
                </div>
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

<section class="proposal-card" style="margin-top: 18px;">
    <h3 style="margin-bottom: 12px;">Realisasi Anggaran</h3>
    <div class="table-wrapper">
        <table class="rab-table">
            <thead>
                <tr>
                    <th>No</th>
                    <th>Uraian Pengeluaran</th>
                    <th>Anggaran RAB (Rp)</th>
                    <th>Realisasi (Rp)</th>
                    <th>Selisih (Rp)</th>
                    <th>Bukti / Keterangan</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($realisasiItems)): ?>
                    <tr><td colspan="6" style="text-align: center; color: var(--text-muted);">Belum ada rincian realisasi anggaran terstruktur.</td></tr>
                <?php else: ?>
                    <?php foreach ($realisasiItems as $idx => $ri): ?>
                        <tr>
                            <td><?= $idx + 1 ?></td>
                            <td><?= esc($ri['uraian_pengeluaran']) ?></td>
                            <td>Rp <?= number_format((float) $ri['anggaran_rab'], 0, ',', '.') ?></td>
                            <td>Rp <?= number_format((float) $ri['realisasi_biaya'], 0, ',', '.') ?></td>
                            <td>Rp <?= number_format((float) $ri['anggaran_rab'] - (float) $ri['realisasi_biaya'], 0, ',', '.') ?></td>
                            <td><?= esc($ri['keterangan'] ?: '-') ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
    <div class="rab-footer" style="flex-wrap: wrap; gap: 16px;">
        <div><span class="rab-total-label">Total RAB:</span> <strong>Rp <?= number_format($totalRab, 0, ',', '.') ?></strong></div>
        <div><span class="rab-total-label">Dana Cair:</span> <strong>Rp <?= number_format($nominalCair, 0, ',', '.') ?></strong></div>
        <div><span class="rab-total-label">Total Realisasi:</span> <span class="rab-total-value">Rp <?= number_format($totalReal, 0, ',', '.') ?></span></div>
        <div><span class="rab-total-label">Sisa Dana:</span> <strong>Rp <?= number_format($sisaDana, 0, ',', '.') ?></strong></div>
    </div>
</section>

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

<?= view('pemeriksa/_doc_preview_modal') ?>

<?= $this->endSection() ?>

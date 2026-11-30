<?= $this->extend('layouts/main') ?>

<?= $this->section('title') ?>
Detail LPJ Kegiatan
<?= $this->endSection() ?>

<?= $this->section('content') ?>

<?php
$st = $lpj['status_verifikasi'];
$badgeClass = match ($st) {
    'Disetujui'    => 'disetujui',
    'Perlu Revisi' => 'revisi',
    'Draft'        => 'draft',
    'Ditolak'      => 'ditolak',
    default        => 'diproses',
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
            <a href="<?= base_url('pengaju/lpj') ?>" class="back-link">&larr; Kembali ke Daftar LPJ</a>
            <h1>Detail LPJ Kegiatan</h1>
            <p><?= esc($pengajuan['kode_pengajuan']) ?> — <?= esc($pengajuan['nama_kegiatan']) ?></p>
        </div>
        <div style="display: flex; gap: 8px; flex-wrap: wrap;">
            <a href="<?= base_url('pengaju/lpj/preview/' . (int) $pengajuan['id_pengajuan']) ?>" class="secondary-button">Preview Dokumen</a>
            <a href="<?= base_url('pengaju/lpj/unduh/' . (int) $pengajuan['id_pengajuan']) ?>" class="secondary-button">↓ Unduh PDF LPJ</a>
            <?php if (in_array($st, ['Draft', 'Perlu Revisi', 'Ditolak'], true)): ?>
                <a href="<?= base_url('pengaju/lpj/unggah/' . (int) $pengajuan['id_pengajuan']) ?>" class="primary-button">
                    <?= $st === 'Perlu Revisi' ? 'Perbaiki Revisi' : 'Edit LPJ' ?>
                </a>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php if (session()->has('error')): ?>
    <div class="alert-danger"><?= esc(session('error')) ?></div>
<?php endif; ?>

<?php if (session()->has('success')): ?>
    <div class="alert-success"><?= esc(session('success')) ?></div>
<?php endif; ?>

<div class="detail-grid-2">
    <div class="detail-card">
        <h3>Identitas &amp; Pelaksanaan Kegiatan</h3>
        <dl class="detail-kv">
            <dt>Status Verifikasi</dt>
            <dd><span class="status-badge <?= $badgeClass ?>"><?= esc($st) ?> · v<?= (int) $lpj['versi_revisi'] ?></span></dd>

            <dt>Verifikator LPJ</dt>
            <dd><?= esc($verifikator['label'] ?? '-') ?></dd>

            <dt>Tanggal Pelaksanaan</dt>
            <dd><?= esc($lpj['tanggal_pelaksanaan'] ?: $pengajuan['tanggal_kegiatan']) ?></dd>

            <dt>Lokasi Pelaksanaan</dt>
            <dd><?= esc($lpj['lokasi_pelaksanaan'] ?: ($pengajuan['lokasi_kegiatan'] ?: '-')) ?></dd>

            <dt>Peserta Hadir</dt>
            <dd><?= esc($lpj['jumlah_peserta_hadir'] ?? '-') ?> orang (Rencana: -)</dd>

            <dt>Ketua Pelaksana</dt>
            <dd><?= esc($lpj['ketua_pelaksana'] ?: $pengajuan['nama_pengaju']) ?></dd>

            <dt>Bendahara</dt>
            <dd><?= esc($lpj['bendahara'] ?: '-') ?></dd>

            <dt>Nomor SK / Nota Dinas</dt>
            <dd>SK: <?= esc($sk['nomor_dokumen'] ?? '-') ?> · Nodin: <?= esc($nodin['nomor_dokumen'] ?? '-') ?></dd>
        </dl>

        <?php if (!empty($lpj['ringkasan_pelaksanaan'])): ?>
            <h4 style="margin-top: 14px;">Ringkasan Pelaksanaan &amp; Capaian</h4>
            <p style="font-size: 11px; line-height: 1.5; margin-top: 4px;"><?= nl2br(esc($lpj['ringkasan_pelaksanaan'])) ?></p>
        <?php endif; ?>

        <?php if (!empty($lpj['kendala_evaluasi'])): ?>
            <h4 style="margin-top: 12px;">Evaluasi &amp; Kendala</h4>
            <p style="font-size: 11px; line-height: 1.5; margin-top: 4px;"><?= nl2br(esc($lpj['kendala_evaluasi'])) ?></p>
        <?php endif; ?>
    </div>

    <div class="detail-card">
        <h3>Berkas &amp; Lampiran LPJ</h3>
        <div class="file-list" style="margin-bottom: 16px;">
            <div class="file-item">
                <div><strong>Dokumen LPJ Sistem (PDF)</strong></div>
                <a href="<?= base_url('pengaju/lpj/unduh/' . (int) $pengajuan['id_pengajuan']) ?>" class="table-action" style="text-decoration: none;">Unduh PDF</a>
            </div>
            <?php if (!empty($lpj['file_lpj'])): ?>
                <div class="file-item">
                    <div><strong>PDF LPJ Diunggah v<?= (int) $lpj['versi_revisi'] ?></strong></div>
                    <a href="<?= base_url('pengaju/berkas/lpj/' . (int) $lpj['id_lpj']) ?>" class="table-action" style="text-decoration: none;">Unduh</a>
                </div>
            <?php endif; ?>
            <?php foreach ($pendukung as $pd): ?>
                <div class="file-item">
                    <div>
                        <strong><?= esc($pd['nama_file']) ?></strong>
                        <div style="font-size: 9px; color: var(--text-muted);"><?= number_format((float) $pd['ukuran_kb'], 1) ?> KB</div>
                    </div>
                    <a href="<?= base_url('pengaju/berkas/pendukung/' . (int) $pd['id_dokumen']) ?>" class="table-action" style="text-decoration: none;">Unduh</a>
                </div>
            <?php endforeach; ?>
        </div>

        <h3>Catatan Keputusan Verifikator</h3>
        <?php if (empty($decisions)): ?>
            <p style="font-size: 10px; color: var(--text-muted);">Belum ada catatan keputusan dari verifikator.</p>
        <?php else: ?>
            <div class="timeline-list">
                <?php foreach ($decisions as $d): ?>
                    <div class="timeline-item">
                        <div class="timeline-dot"></div>
                        <div class="timeline-content">
                            <strong><?= esc($d['role_pemeriksa'] ?? 'Pemeriksa') ?> · <?= esc($d['keputusan']) ?></strong>
                            <p style="font-size: 10px; margin-top: 2px;"><?= esc($d['catatan_revisi'] ?: 'Tanpa catatan') ?></p>
                            <div style="font-size: 9px; color: var(--text-muted);"><?= esc($d['waktu_keputusan']) ?></div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</div>

<div class="proposal-card" style="margin-top: 18px;">
    <h3 style="margin-bottom: 12px;">Laporan Realisasi Anggaran</h3>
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
                    <tr><td colspan="6" style="text-align: center; color: var(--text-muted);">Belum ada rincian realisasi anggaran.</td></tr>
                <?php else: ?>
                    <?php foreach ($realisasiItems as $idx => $ri): ?>
                        <?php $selisih = (float) $ri['anggaran_rab'] - (float) $ri['realisasi_biaya']; ?>
                        <tr>
                            <td><?= $idx + 1 ?></td>
                            <td><?= esc($ri['uraian_pengeluaran']) ?></td>
                            <td>Rp <?= number_format((float) $ri['anggaran_rab'], 0, ',', '.') ?></td>
                            <td>Rp <?= number_format((float) $ri['realisasi_biaya'], 0, ',', '.') ?></td>
                            <td>Rp <?= number_format($selisih, 0, ',', '.') ?></td>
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
</div>

<div class="detail-card" style="margin-top: 18px;">
    <h3>Riwayat Status Kegiatan &amp; LPJ</h3>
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

<?= $this->endSection() ?>

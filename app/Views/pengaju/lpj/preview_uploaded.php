<?= $this->extend('layouts/main') ?>

<?= $this->section('title') ?>
Preview Dokumen LPJ
<?= $this->endSection() ?>

<?= $this->section('content') ?>

<?php
$st = $lpj['status_verifikasi'] ?? null;
$badgeClass = match ($st) {
    'Disetujui'    => 'disetujui',
    'Perlu Revisi' => 'revisi',
    'Draft'        => 'draft',
    'Ditolak'      => 'ditolak',
    default        => 'diproses',
};
$errorType = $errorType ?? (!empty($fileMissing) ? 'file_missing' : ($hasFile ? null : 'not_uploaded'));
?>

<div class="page-heading">
    <div style="display: flex; justify-content: space-between; align-items: center; gap: 12px; flex-wrap: wrap;">
        <div>
            <h1>Preview Dokumen LPJ</h1>
            <p><?= esc($pengajuan['kode_pengajuan'] ?? '-') ?> — <?= esc($pengajuan['nama_kegiatan'] ?? '-') ?></p>
        </div>
        <div style="display: flex; gap: 8px; align-items: center;">
            <?php if ($lpj): ?>
                <span class="status-badge <?= $badgeClass ?>">
                    <?= esc($st === 'Disetujui' ? 'Selesai / Telah Disetujui' : $st) ?> · v<?= (int) $lpj['versi_revisi'] ?>
                </span>
            <?php endif; ?>
            <a href="<?= esc($backUrl) ?>" class="secondary-button" style="text-decoration: none;">← Kembali</a>
        </div>
    </div>
</div>

<div class="proposal-card">
    <?php if ($hasFile && $previewUrl): ?>
        <div style="display: flex; justify-content: space-between; align-items: center; gap: 10px; flex-wrap: wrap; margin-bottom: 12px; padding: 10px 14px; background: #f8fbf9; border: 1px solid var(--border); border-radius: 10px;">
            <div style="font-size: 12px;">
                <strong>Dokumen Asli:</strong>
                <span><?= esc($fileName ?? basename((string) ($lpj['file_lpj'] ?? 'LPJ.pdf'))) ?></span>
                <?php if (!empty($fileSizeKb)): ?>
                    <span style="color: var(--text-muted);">(<?= number_format((float) $fileSizeKb, 1) ?> KB · PDF)</span>
                <?php endif; ?>
            </div>
            <a href="<?= esc($previewUrl) ?>" target="_blank" rel="noopener" class="secondary-button" style="text-decoration: none; padding: 6px 12px; font-size: 11px;">
                Buka PDF di Tab Baru
            </a>
        </div>
        <iframe
            src="<?= esc($previewUrl) ?>#view=FitH"
            title="Preview Dokumen LPJ"
            style="width: 100%; height: 80vh; min-height: 560px; border: 1px solid var(--border); border-radius: 10px; background: #fff;"
        ></iframe>
    <?php else: ?>
        <?php
        [$errTitle, $errMsg] = match ($errorType) {
            'forbidden' => [
                'Akses dokumen ditolak',
                'Anda tidak memiliki hak akses untuk melihat dokumen LPJ milik organisasi lain.',
            ],
            'metadata_missing' => [
                'Metadata dokumen LPJ tidak ditemukan',
                'Data pengajuan atau metadata dokumen LPJ belum tersedia di database.',
            ],
            'file_missing' => [
                'File fisik dokumen LPJ tidak ditemukan',
                'Berkas LPJ tercatat pada sistem, namun file fisik tidak ditemukan di penyimpanan server. Silakan unggah ulang berkas LPJ (PDF).',
            ],
            'corrupt_pdf' => [
                'File bukan PDF atau rusak',
                'Berkas yang tersimpan tidak berformat PDF yang valid atau rusak sehingga tidak dapat dibaca. Silakan unggah ulang file PDF yang valid.',
            ],
            default => [
                'Dokumen LPJ belum tersedia',
                'Dokumen LPJ belum diunggah oleh Pengaju pada versi ini. Silakan unggah berkas LPJ (PDF) pada halaman pengisian LPJ.',
            ],
        };
        ?>
        <div class="info-banner" style="margin: 0;">
            <div>
                <strong><?= esc($errTitle) ?></strong>
                <p style="margin-top: 4px;"><?= esc($errMsg) ?></p>
            </div>
            <?php if ($lpj && in_array($st, ['Draft', 'Perlu Revisi', 'Ditolak'], true) && $errorType !== 'forbidden'): ?>
                <a href="<?= base_url('pengaju/lpj/unggah/' . (int) $pengajuan['id_pengajuan']) ?>" class="primary-button" style="text-decoration: none;">
                    Unggah Dokumen LPJ
                </a>
            <?php endif; ?>
        </div>
    <?php endif; ?>
</div>

<?= $this->endSection() ?>

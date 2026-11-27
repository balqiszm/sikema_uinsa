<?= $this->extend('layouts/main') ?>

<?= $this->section('title') ?>
Unggah LPJ Kegiatan
<?= $this->endSection() ?>

<?= $this->section('content') ?>

<div class="page-heading">
    <h1><?= !empty($catatanRevisi) ? 'Unggah Ulang LPJ (Revisi)' : 'Unggah LPJ Kegiatan' ?></h1>
    <p><?= esc($pengajuan['kode_pengajuan']) ?> — <?= esc($pengajuan['nama_kegiatan']) ?></p>
</div>

<?php if (session()->has('errors')): ?>
    <div class="alert-danger" style="margin: 0 0 16px;">
        <ul style="margin: 0; padding-left: 16px;">
            <?php foreach ((array) session('errors') as $err): ?>
                <li><?= esc($err) ?></li>
            <?php endforeach; ?>
        </ul>
    </div>
<?php endif; ?>

<?php if (!empty($catatanRevisi)): ?>
    <div class="warning-banner">
        <div>
            <strong>Catatan Revisi LPJ</strong>
            <p style="margin-top: 4px;"><?= esc($catatanRevisi['catatan_revisi'] ?: 'Harap perbaiki dokumen LPJ sesuai arahan verifikator.') ?></p>
            <div style="font-size: 9px; margin-top: 4px; color: #92400e;">
                Oleh: <?= esc($catatanRevisi['nama_pemeriksa'] ?? '-') ?> (<?= esc($catatanRevisi['role_pemeriksa'] ?? '-') ?>) · <?= esc($catatanRevisi['waktu_keputusan'] ?? '') ?>
            </div>
        </div>
    </div>
<?php endif; ?>

<div class="detail-grid-2">
    <div class="detail-card">
        <h3>Form Unggah Dokumen LPJ</h3>
        <form action="<?= base_url('pengaju/lpj/simpan/' . (int) $pengajuan['id_pengajuan']) ?>" method="post" enctype="multipart/form-data">
            <?= csrf_field() ?>

            <div class="form-group">
                <label class="form-label" for="file_lpj">Dokumen Utama LPJ (PDF, maks. 10 MB) <span class="required">*</span></label>
                <div class="upload-zone">
                    <input type="file" id="file_lpj" name="file_lpj" accept="application/pdf,.pdf" required style="font-size: 11px;">
                    <p style="font-size: 9px; color: var(--text-muted); margin-top: 6px;">
                        Format wajib PDF. Belum punya format? <a href="<?= base_url('pengaju/template/lpj') ?>" style="color: var(--green-dark); font-weight: 600;">Unduh Template LPJ</a>
                    </p>
                </div>
            </div>

            <div class="form-group">
                <label class="form-label" for="dokumen_pendukung">Dokumen Pendukung / Bukti Kwitansi / Dokumentasi (PDF, opsional, bisa banyak)</label>
                <div class="upload-zone">
                    <input type="file" id="dokumen_pendukung" name="dokumen_pendukung[]" accept="application/pdf,.pdf" multiple style="font-size: 11px;">
                </div>
            </div>

            <div class="info-banner" style="margin-bottom: 14px;">
                <div>
                    <strong>Verifikator LPJ (BR-11)</strong>
                    <p style="margin-top: 2px;">LPJ akan dikirim ke <strong><?= esc($verifikator['label'] ?? 'Pemeriksa') ?></strong> untuk diverifikasi.</p>
                </div>
            </div>

            <div class="form-actions">
                <a href="<?= base_url('pengaju/lpj') ?>" class="secondary-button">← Kembali</a>
                <button type="submit" class="primary-button">Kirim LPJ</button>
            </div>
        </form>
    </div>

    <div class="detail-card">
        <h3>Riwayat Berkas LPJ Saat Ini</h3>
        <?php if ($lpj): ?>
            <dl class="detail-kv" style="margin-bottom: 12px;">
                <dt>Versi Terakhir</dt>
                <dd>v<?= (int) $lpj['versi_revisi'] ?></dd>

                <dt>Status Verifikasi</dt>
                <dd>
                    <span class="status-badge <?= $lpj['status_verifikasi'] === 'Perlu Revisi' ? 'revisi' : 'diproses' ?>">
                        <?= esc($lpj['status_verifikasi']) ?>
                    </span>
                </dd>

                <dt>Tanggal Unggah</dt>
                <dd><?= esc($lpj['tanggal_unggah']) ?></dd>
            </dl>

            <div class="file-list">
                <div class="file-item">
                    <div>
                        <strong>File LPJ v<?= (int) $lpj['versi_revisi'] ?></strong>
                    </div>
                    <a href="<?= base_url('pengaju/berkas/lpj/' . (int) $lpj['id_lpj']) ?>" class="table-action" style="text-decoration: none;">
                        Unduh
                    </a>
                </div>
                <?php foreach ($pendukung as $pd): ?>
                    <div class="file-item">
                        <div>
                            <strong><?= esc($pd['nama_file']) ?></strong>
                            <div style="font-size: 9px; color: var(--text-muted);"><?= (int) $pd['ukuran_kb'] ?> KB</div>
                        </div>
                        <a href="<?= base_url('pengaju/berkas/pendukung/' . (int) $pd['id_dokumen']) ?>" class="table-action" style="text-decoration: none;">
                            Unduh
                        </a>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <p style="font-size: 10px; color: var(--text-muted);">
                Belum ada berkas LPJ yang diunggah untuk kegiatan ini.
            </p>
        <?php endif; ?>
    </div>
</div>

<?= $this->endSection() ?>

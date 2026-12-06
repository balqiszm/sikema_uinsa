<?= $this->extend('layouts/main') ?>

<?= $this->section('title') ?>
Revisi &amp; Ajukan Kembali
<?= $this->endSection() ?>

<?= $this->section('content') ?>

<div class="page-heading">
    <h1>Revisi &amp; Ajukan Kembali</h1>
    <p>Perbaiki proposal atau data kegiatan, simpan draft, atau ajukan kembali ke pemeriksa yang sesuai.</p>
</div>

<div class="danger-banner">
    <div>
        <strong>
            Catatan revisi dari <?= esc($catatanRevisi['role_pemeriksa'] ?? $targetPemeriksa) ?>
        </strong>
        <p style="margin-top: 4px;">
            <?= esc($catatanRevisi['catatan_revisi'] ?? 'Silakan perbaiki berkas atau data kegiatan sesuai arahan pemeriksa.') ?>
        </p>
    </div>
</div>

<?php if (session()->has('success')): ?>
    <div class="alert-success"><?= esc(session('success')) ?></div>
<?php endif; ?>

<?php if (session()->has('errors')): ?>
    <div class="alert-danger" style="margin: 0 0 16px;">
        <?php foreach (session('errors') as $err): ?>
            <p><?= esc($err) ?></p>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<div class="proposal-card">
    <form action="<?= base_url('pengaju/kegiatan/revisi/' . (int) $pengajuan['id_pengajuan']) ?>" method="post" enctype="multipart/form-data" class="proposal-form">
        <?= csrf_field() ?>

        <div class="form-grid-2">
            <!-- Upload Proposal Revisi -->
            <div class="form-group">
                <div style="display: flex; justify-content: space-between; align-items: center;">
                    <label for="file_proposal">Proposal Hasil Revisi (PDF)</label>
                    <a href="<?= base_url('pengaju/template/proposal') ?>" class="table-action" style="text-decoration: none;">
                        ↓ Unduh Template
                    </a>
                </div>
                <div class="upload-zone">
                    <p style="font-size: 10px; color: var(--text-muted);">Unggah versi baru proposal (PDF) jika ada perubahan berkas</p>
                    <input type="file" id="file_proposal" name="file_proposal" accept="application/pdf,.pdf">
                </div>
                <?php if ($proposal): ?>
                    <div class="file-list">
                        <div class="file-item">
                            <div class="file-meta">
                                <strong><?= esc(basename((string) $proposal['file_proposal'])) ?></strong>
                                <small>Versi saat ini: v<?= (int) $proposal['versi_revisi'] ?></small>
                            </div>
                            <a href="<?= base_url('pengaju/berkas/proposal/' . (int) $proposal['id_proposal']) ?>" class="table-action" style="text-decoration: none;">Unduh</a>
                        </div>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Upload Dokumen Pendukung -->
            <div class="form-group">
                <label for="dokumen_pendukung">Dokumen Pendukung Tambahan (PDF)</label>
                <div class="upload-zone js-revision-upload-zone">
                    <p style="font-size: 10px; color: var(--text-muted);">Bisa unggah lebih dari satu file PDF</p>
                    <input type="file" id="dokumen_pendukung" name="dokumen_pendukung[]" accept="application/pdf,.pdf" multiple>
                    <button type="button" class="table-action js-cancel-upload" style="display:none;color:#dc2626;margin-top:6px;">Batalkan</button>
                </div>
                <?php if (!empty($pendukung)): ?>
                    <div class="file-list">
                        <?php foreach ($pendukung as $dok): ?>
                            <div class="file-item">
                                <div class="file-meta">
                                    <strong><?= esc($dok['nama_file']) ?></strong>
                                    <small><?= number_format((float) ($dok['ukuran_kb'] ?? 0), 1) ?> KB · PDF</small>
                                </div>
                                <div style="display: flex; gap: 6px;">
                                    <a href="<?= base_url('pengaju/berkas/pendukung/' . (int) $dok['id_dokumen']) ?>" class="table-action" style="text-decoration: none;">Unduh</a>
                                    <button type="submit" form="hapus-dok-rev-<?= (int) $dok['id_dokumen'] ?>" class="table-action" style="color: #dc2626;" onclick="return confirm('Hapus dokumen ini?')">Hapus</button>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <hr style="border: none; border-top: 1px solid var(--border); margin: 4px 0;">

        <div class="form-group">
            <label for="nama_kegiatan">Nama Kegiatan <span class="required-mark">*</span></label>
            <input type="text" id="nama_kegiatan" name="nama_kegiatan" value="<?= esc(old('nama_kegiatan', $pengajuan['nama_kegiatan'])) ?>" required>
        </div>

        <div class="form-grid-2">
            <div class="form-group">
                <label for="tanggal_kegiatan">Tanggal Kegiatan <span class="required-mark">*</span></label>
                <input type="date" id="tanggal_kegiatan" name="tanggal_kegiatan" value="<?= esc(old('tanggal_kegiatan', $pengajuan['tanggal_kegiatan'])) ?>" required>
            </div>
            <div class="form-group">
                <label for="lokasi_kegiatan">Lokasi <span class="required-mark">*</span></label>
                <input type="text" id="lokasi_kegiatan" name="lokasi_kegiatan" value="<?= esc(old('lokasi_kegiatan', $pengajuan['lokasi_kegiatan'])) ?>" required>
            </div>
        </div>

        <div class="form-group">
            <label for="deskripsi_konsep">Deskripsi / Konsep Kegiatan <span class="required-mark">*</span></label>
            <textarea id="deskripsi_konsep" name="deskripsi_konsep" required><?= esc(old('deskripsi_konsep', $pengajuan['deskripsi_konsep'])) ?></textarea>
        </div>

        <div class="info-banner" style="margin-bottom: 0;">
            <div>
                <strong>Dikirim kembali ke:</strong> <?= esc($targetPemeriksa) ?> (<?= esc($pengaju['jenis_organisasi'] ?? '-') ?>)
            </div>
        </div>

        <div class="proposal-actions">
            <a href="<?= base_url('pengaju/kegiatan/detail/' . (int) $pengajuan['id_pengajuan']) ?>" class="secondary-button">← Kembali</a>
            <div class="proposal-actions-right">
                <button type="submit" name="submit_action" value="draft" class="secondary-button">Simpan Draft</button>
                <button type="submit" name="submit_action" value="ajukan" class="primary-button">Ajukan Kembali →</button>
            </div>
        </div>
    </form>

    <?php foreach ($pendukung as $dok): ?>
        <form id="hapus-dok-rev-<?= (int) $dok['id_dokumen'] ?>" action="<?= base_url('pengaju/kegiatan/dokumen/hapus/' . (int) $dok['id_dokumen']) ?>" method="post" style="display:none;">
            <?= csrf_field() ?>
        </form>
    <?php endforeach; ?>
</div>
<script>
document.querySelectorAll('.js-revision-upload-zone').forEach(function (zone) {
    const input = zone.querySelector('input[type="file"]');
    const cancel = zone.querySelector('.js-cancel-upload');
    if (!input || !cancel) return;
    input.addEventListener('change', function () { cancel.style.display = input.files.length ? 'inline-block' : 'none'; });
    cancel.addEventListener('click', function () { input.value = ''; cancel.style.display = 'none'; });
});
</script>

<?= $this->endSection() ?>

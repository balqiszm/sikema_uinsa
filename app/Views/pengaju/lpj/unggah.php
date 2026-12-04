<?= $this->extend('layouts/main') ?>

<?= $this->section('title') ?>
<?= !empty($catatanRevisi) ? 'Perbaiki Revisi LPJ' : ($lpj && $lpj['status_verifikasi'] === 'Draft' ? 'Edit Draft LPJ' : 'Buat LPJ Kegiatan') ?>
<?= $this->endSection() ?>

<?= $this->section('content') ?>

<?php
$totalRab    = (float) ($rab['total_anggaran'] ?? 0);
$nominalCair = (float) ($dana['nominal'] ?? 0);
$basisDana   = $nominalCair > 0 ? $nominalCair : $totalRab;
?>

<div class="page-heading">
    <div style="display: flex; justify-content: space-between; align-items: flex-start; gap: 12px; flex-wrap: wrap;">
        <div>
            <h1><?= !empty($catatanRevisi) ? 'Perbaiki Revisi LPJ' : ($lpj && $lpj['status_verifikasi'] === 'Draft' ? 'Edit Draft LPJ Kegiatan' : 'Buat Laporan Pertanggungjawaban (LPJ)') ?></h1>
            <p><?= esc($pengajuan['kode_pengajuan']) ?> — <?= esc($pengajuan['nama_kegiatan']) ?></p>
        </div>
        <a href="<?= base_url('pengaju/lpj') ?>" class="secondary-button" style="text-decoration: none;">← Kembali</a>
    </div>
</div>

<?php if (session()->has('success')): ?>
    <div class="alert-success"><?= esc(session('success')) ?></div>
<?php endif; ?>

<?php if (session()->has('error')): ?>
    <div class="alert-danger"><?= esc(session('error')) ?></div>
<?php endif; ?>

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
    <div class="warning-banner" style="margin-bottom: 18px;">
        <div>
            <strong>Catatan Revisi LPJ</strong>
            <p style="margin-top: 4px;"><?= esc($catatanRevisi['catatan_revisi'] ?: 'Harap perbaiki LPJ sesuai arahan verifikator.') ?></p>
            <div style="font-size: 9px; margin-top: 4px; color: #92400e;">
                Oleh: <?= esc($catatanRevisi['nama_pemeriksa'] ?? '-') ?> (<?= esc($catatanRevisi['role_pemeriksa'] ?? '-') ?>) · <?= esc($catatanRevisi['waktu_keputusan'] ?? '') ?>
            </div>
        </div>
    </div>
<?php endif; ?>

<div class="proposal-card" style="margin-bottom: 18px;">
    <h3 style="margin-bottom: 12px;">Data Kegiatan dari Sistem</h3>
    <div class="detail-grid-2" style="gap: 12px;">
        <div>
            <span style="font-size: 10px; color: var(--text-muted);">Organisasi Penyelenggara</span>
            <p style="font-weight: 600;"><?= esc($pengajuan['nama_organisasi']) ?> (<?= esc($pengajuan['jenis_organisasi']) ?>)</p>
        </div>
        <div>
            <span style="font-size: 10px; color: var(--text-muted);">Verifikator LPJ</span>
            <p style="font-weight: 600;"><?= esc($verifikator['label'] ?? '-') ?></p>
        </div>
        <div>
            <span style="font-size: 10px; color: var(--text-muted);">Nomor SK / Nota Dinas</span>
            <p style="font-weight: 600;">
                SK: <?= esc($sk['nomor_dokumen'] ?? '-') ?> · Nota Dinas: <?= esc($nodin['nomor_dokumen'] ?? '-') ?>
            </p>
        </div>
    </div>
</div>

<div class="proposal-card">
    <form action="<?= base_url('pengaju/lpj/simpan/' . (int) $pengajuan['id_pengajuan']) ?>" method="post" enctype="multipart/form-data" class="proposal-form">
        <?= csrf_field() ?>

        <h3>1. Laporan Pelaksanaan Kegiatan</h3>
        <div class="form-grid-2">
            <div class="form-group">
                <label class="form-label" for="tanggal_pelaksanaan">Tanggal Pelaksanaan Aktual <span class="required-mark">*</span></label>
                <input type="date" id="tanggal_pelaksanaan" name="tanggal_pelaksanaan" class="form-input" value="<?= esc(old('tanggal_pelaksanaan', $lpj['tanggal_pelaksanaan'] ?? $pengajuan['tanggal_kegiatan'])) ?>">
            </div>
            <div class="form-group">
                <label class="form-label" for="lokasi_pelaksanaan">Lokasi / Ruangan Aktual <span class="required-mark">*</span></label>
                <input type="text" id="lokasi_pelaksanaan" name="lokasi_pelaksanaan" class="form-input" maxlength="200" value="<?= esc(old('lokasi_pelaksanaan', $lpj['lokasi_pelaksanaan'] ?? $pengajuan['lokasi_kegiatan'])) ?>">
            </div>
        </div>

        <div class="form-grid-2">
            <div class="form-group">
                <label class="form-label" for="jumlah_peserta_hadir">Jumlah Peserta Hadir <span class="required-mark">*</span></label>
                <input type="number" min="1" id="jumlah_peserta_hadir" name="jumlah_peserta_hadir" class="form-input" value="<?= esc(old('jumlah_peserta_hadir', $lpj['jumlah_peserta_hadir'] ?? '')) ?>">
            </div>
            <div class="form-group">
                <label class="form-label" for="ketua_pelaksana">Ketua Pelaksana <span class="required-mark">*</span></label>
                <input type="text" id="ketua_pelaksana" name="ketua_pelaksana" class="form-input" maxlength="150" value="<?= esc(old('ketua_pelaksana', $lpj['ketua_pelaksana'] ?? $pengajuan['nama_pengaju'])) ?>">
            </div>
        </div>

        <div class="form-group">
            <label class="form-label" for="ringkasan_pelaksanaan">Ringkasan Pelaksanaan &amp; Capaian Kegiatan <span class="required-mark">*</span></label>
            <textarea id="ringkasan_pelaksanaan" name="ringkasan_pelaksanaan" class="form-input" rows="4" placeholder="Jelaskan jalannya kegiatan, capaian tujuan, dan luaran yang dihasilkan..."><?= esc(old('ringkasan_pelaksanaan', $lpj['ringkasan_pelaksanaan'] ?? '')) ?></textarea>
        </div>

        <div class="form-group">
            <label class="form-label" for="kendala_evaluasi">Kendala &amp; Evaluasi Pelaksanaan</label>
            <textarea id="kendala_evaluasi" name="kendala_evaluasi" class="form-input" rows="3" placeholder="Uraikan kendala yang ditemui serta solusi/rekomendasi untuk kegiatan berikutnya..."><?= esc(old('kendala_evaluasi', $lpj['kendala_evaluasi'] ?? '')) ?></textarea>
        </div>

        <div class="form-group">
            <label class="form-label" for="catatan_penutup">Catatan Penutup</label>
            <textarea id="catatan_penutup" name="catatan_penutup" class="form-input" rows="2" placeholder="Catatan penutup laporan pertanggungjawaban (opsional)"><?= esc(old('catatan_penutup', $lpj['catatan_penutup'] ?? '')) ?></textarea>
        </div>

        <h3 style="margin-top: 20px;">2. Dokumen LPJ &amp; Lampiran Berkas</h3>
        <div class="form-grid-2">
            <div class="form-group">
                <label class="form-label" for="file_lpj">Dokumen LPJ Bertanda Tangan (PDF, wajib saat kirim LPJ, maks. 10 MB) <span class="required-mark">*</span></label>
                <div class="upload-zone">
                    <input type="file" id="file_lpj" name="file_lpj" accept="application/pdf,.pdf" style="font-size: 11px;">
                    <p style="font-size: 9px; color: var(--text-muted); margin-top: 6px;">
                        Gunakan template LPJ resmi (<a href="<?= base_url('pengaju/template/lpj') ?>" style="color: var(--green-dark); font-weight: 600;">Unduh TEMPLATE_LPJ.docx</a>) lalu unggah berkas LPJ Anda dalam format PDF.
                    </p>
                </div>
                <?php if (!empty($lpj['file_lpj'])): ?>
                    <p style="font-size: 10px; margin-top: 6px;">
                        File tersimpan: <a href="<?= base_url('pengaju/lpj/preview/' . (int) $pengajuan['id_pengajuan'] . '?from=detail') ?>" style="color: var(--green-dark); font-weight: 600;">Preview Dokumen Tersimpan</a>
                    </p>
                <?php endif; ?>
            </div>

            <div class="form-group">
                <label class="form-label" for="dokumen_pendukung">Bukti Nota/Kuitansi, Daftar Hadir &amp; Foto Dokumentasi (PDF/JPG/PNG, maks. 10 MB/file)</label>
                <div class="upload-zone">
                    <input type="file" id="dokumen_pendukung" name="dokumen_pendukung[]" accept="application/pdf,image/jpeg,image/png,.pdf,.jpg,.jpeg,.png" multiple style="font-size: 11px;">
                    <p style="font-size: 9px; color: var(--text-muted); margin-top: 6px;">
                        Dapat memilih lebih dari satu file (PDF nota, foto dokumentasi JPG/PNG, daftar hadir).
                    </p>
                </div>
            </div>
        </div>

        <div class="info-banner" style="margin: 14px 0;">
            <div>
                <strong>Verifikator LPJ (BR-11)</strong>
                <p style="margin-top: 2px;">Setelah dikirim, LPJ akan diperiksa oleh <strong><?= esc($verifikator['label'] ?? 'Pemeriksa') ?></strong>.</p>
            </div>
        </div>

        <div class="proposal-actions">
            <a href="<?= base_url('pengaju/lpj') ?>" class="secondary-button">← Kembali</a>
            <div class="proposal-actions-right">
                <?php if ($lpj): ?>
                    <a href="<?= base_url('pengaju/lpj/preview/' . (int) $pengajuan['id_pengajuan'] . '?from=detail') ?>" class="secondary-button">Preview Dokumen</a>
                <?php endif; ?>
                <button type="submit" name="action" value="draft" class="secondary-button">Simpan Draft</button>
                <button type="submit" name="action" value="submit" class="primary-button">Kirim LPJ</button>
            </div>
        </div>
    </form>
</div>

<?php if (!empty($pendukung)): ?>
    <div class="proposal-card" style="margin-top: 18px;">
        <h3 style="margin-bottom: 12px;">Lampiran Tersimpan (<?= count($pendukung) ?>)</h3>
        <div class="file-list">
            <?php foreach ($pendukung as $pd): ?>
                <div class="file-item">
                    <div>
                        <strong><?= esc($pd['nama_file']) ?></strong>
                        <div style="font-size: 9px; color: var(--text-muted);"><?= number_format((float) $pd['ukuran_kb'], 1) ?> KB · <?= esc($pd['tanggal_unggah']) ?></div>
                    </div>
                    <div style="display: flex; gap: 8px;">
                        <a href="<?= base_url('pengaju/berkas/pendukung/' . (int) $pd['id_dokumen']) ?>" class="table-action" style="text-decoration: none;">Unduh</a>
                        <form action="<?= base_url('pengaju/lpj/lampiran/hapus/' . (int) $pd['id_dokumen']) ?>" method="post" style="display: inline;" onsubmit="return confirm('Hapus lampiran ini?');">
                            <?= csrf_field() ?>
                            <button type="submit" class="table-action" style="color: #b91c1c; border-color: #fca5a5;">Hapus</button>
                        </form>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
<?php endif; ?>

<?= $this->endSection() ?>

<?= $this->extend('layouts/main') ?>

<?= $this->section('title') ?>
Pengajuan Proposal Kegiatan — Dokumen
<?= $this->endSection() ?>

<?= $this->section('content') ?>

<div class="page-heading">
    <h1>Pengajuan Proposal Kegiatan</h1>
    <p>Langkah 2 dari 4 — Unggah proposal dan dokumen pendukung.</p>
</div>

<div class="stepper" aria-label="Tahapan Pengajuan">
    <div class="step-item done">
        <span class="step-number">✓</span>
        <div class="step-label">
            <strong>Info Kegiatan</strong>
            <small>Tersimpan</small>
        </div>
    </div>

    <div class="step-item active">
        <span class="step-number">2</span>
        <div class="step-label">
            <strong>Dokumen</strong>
            <small>Sedang diisi</small>
        </div>
    </div>

    <div class="step-item">
        <span class="step-number">3</span>
        <div class="step-label">
            <strong>Ruangan (opsional)</strong>
            <small>Cek jadwal &amp; pinjam</small>
        </div>
    </div>

    <div class="step-item">
        <span class="step-number">4</span>
        <div class="step-label">
            <strong>Review &amp; Submit</strong>
            <small>Konfirmasi akhir</small>
        </div>
    </div>
</div>

<?php if (session()->has('success')): ?>
    <div class="alert-success">
        <?= esc(session('success')) ?>
    </div>
<?php endif; ?>

<?php if (session()->has('errors')): ?>
    <div class="alert-danger" style="margin: 0 0 16px;">
        <?php foreach (session('errors') as $err): ?>
            <p><?= esc($err) ?></p>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<div class="proposal-card">
    <form action="<?= base_url('pengaju/kegiatan/dokumen/' . (int) $pengajuan['id_pengajuan']) ?>" method="post" enctype="multipart/form-data" class="proposal-form">
        <?= csrf_field() ?>

        <div class="form-grid-2">
            <!-- Proposal Kegiatan -->
            <div class="form-group">
                <div style="display: flex; justify-content: space-between; align-items: center; gap: 8px;">
                    <label for="file_proposal">Proposal Kegiatan (PDF) <span class="required-mark">*</span></label>
                    <a href="<?= base_url('pengaju/template/proposal') ?>" class="table-action" style="text-decoration: none;">
                        ↓ Unduh Template Proposal
                    </a>
                </div>

                <div class="upload-zone js-upload-zone" data-target="file_proposal">
                    <p class="js-upload-label" style="font-size: 11px; color: var(--text-muted); margin: 0 0 6px;">Tarik &amp; lepas berkas PDF ke sini atau klik untuk memilih (maks. 10 MB)</p>
                    <input type="file" id="file_proposal" name="file_proposal" accept="application/pdf,.pdf">
                </div>

                <?php if (!empty($proposal)): ?>
                    <div class="file-list">
                        <div class="file-item">
                            <div class="file-meta">
                                <strong><?= esc(basename((string) $proposal['file_proposal'])) ?></strong>
                                <small>Versi <?= (int) $proposal['versi_revisi'] ?> · PDF · Diunggah <?= esc($proposal['tanggal_unggah']) ?></small>
                            </div>
                            <div style="display: flex; gap: 6px; align-items: center;">
                                <button type="submit" form="hapus-proposal-<?= (int) $proposal['id_proposal'] ?>" class="table-action" style="color: #dc2626;" onclick="return confirm('Hapus berkas proposal ini?')">Hapus</button>
                            </div>
                        </div>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Dokumen Pendukung -->
            <div class="form-group">
                <label for="dokumen_pendukung">Dokumen Pendukung (boleh lebih dari satu, PDF)</label>
                <div class="upload-zone js-upload-zone" data-target="dokumen_pendukung">
                    <p class="js-upload-label" style="font-size: 11px; color: var(--text-muted); margin: 0 0 6px;">Tarik &amp; lepas satu atau beberapa berkas PDF ke sini atau klik untuk memilih</p>
                    <input type="file" id="dokumen_pendukung" name="dokumen_pendukung[]" accept="application/pdf,.pdf" multiple>
                </div>

                <div class="file-list">
                    <?php if (!empty($nodinRuangan)): ?>
                        <div class="file-item">
                            <div class="file-meta">
                                <strong>Nota Dinas Peminjaman Ruangan (<?= esc($nodinRuangan['nomor_dokumen']) ?>)</strong>
                                <small><?= esc($nodinRuangan['nama_ruangan'] ?? 'Ruangan') ?> · Otomatis dari peminjaman</small>
                            </div>
                        </div>
                    <?php endif; ?>

                    <?php foreach ($pendukung as $dok): ?>
                        <div class="file-item">
                            <div class="file-meta">
                                <strong><?= esc($dok['nama_file']) ?></strong>
                                <small><?= number_format((float) ($dok['ukuran_kb'] ?? 0), 1) ?> KB · PDF</small>
                            </div>
                            <div style="display: flex; gap: 6px; align-items: center;">
                                <button type="submit" form="hapus-dok-<?= (int) $dok['id_dokumen'] ?>" class="table-action" style="color: #dc2626;" onclick="return confirm('Hapus dokumen pendukung ini?')">Hapus</button>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>

        <p style="font-size: 9px; color: var(--text-muted);">
            Hanya format PDF. Unduh template agar susunan proposal sesuai ketentuan. Dokumen pendukung boleh lebih dari satu.
        </p>

        <div class="proposal-actions">
            <a href="<?= base_url('pengaju/kegiatan/edit/' . (int) $pengajuan['id_pengajuan']) ?>" class="secondary-button">
                ← Kembali
            </a>

            <div class="proposal-actions-right">
                <button type="submit" name="submit_action" value="draft" class="secondary-button">
                    Simpan Draft
                </button>
                <button type="submit" name="submit_action" value="lanjut" class="primary-button">
                    Lanjut: Ruangan →
                </button>
            </div>
        </div>
    </form>

    <?php if (!empty($proposal)): ?>
        <form id="hapus-proposal-<?= (int) $proposal['id_proposal'] ?>" action="<?= base_url('pengaju/kegiatan/proposal/hapus/' . (int) $proposal['id_proposal']) ?>" method="post" style="display:none;">
            <?= csrf_field() ?>
        </form>
    <?php endif; ?>

    <?php foreach ($pendukung as $dok): ?>
        <form id="hapus-dok-<?= (int) $dok['id_dokumen'] ?>" action="<?= base_url('pengaju/kegiatan/dokumen/hapus/' . (int) $dok['id_dokumen']) ?>" method="post" style="display:none;">
            <?= csrf_field() ?>
        </form>
    <?php endforeach; ?>
</div>

<style>
    .js-upload-zone { cursor: pointer; transition: border-color .15s ease, background-color .15s ease; }
    .js-upload-zone.is-dragover { border-color: var(--primary-green, #004e2b); background-color: rgba(0, 78, 43, 0.05); }
    .js-upload-selected { margin-top: 6px; font-size: 11px; color: var(--primary-green, #004e2b); font-weight: 600; }
</style>
<script>
(function () {
    document.querySelectorAll('.js-upload-zone').forEach(function (zone) {
        var input = zone.querySelector('input[type="file"]');
        if (!input) return;

        var info = document.createElement('div');
        info.className = 'js-upload-selected';
        zone.appendChild(info);
        var cancel = document.createElement('button');
        cancel.type = 'button';
        cancel.className = 'table-action';
        cancel.style.cssText = 'display:none; margin-top:6px; color:#dc2626;';
        cancel.textContent = 'Batalkan';
        zone.appendChild(cancel);

        function updateLabel() {
            if (!input.files || input.files.length === 0) {
                info.textContent = '';
                cancel.style.display = 'none';
                return;
            }
            var names = Array.prototype.map.call(input.files, function (f) { return f.name; });
            info.textContent = 'Dipilih (' + names.length + '): ' + names.join(', ');
            cancel.style.display = 'inline-block';
        }
        cancel.addEventListener('click', function (e) {
            e.stopPropagation();
            input.value = '';
            updateLabel();
        });

        zone.addEventListener('click', function (e) {
            if (e.target !== input) input.click();
        });
        input.addEventListener('change', updateLabel);

        ['dragenter', 'dragover'].forEach(function (evt) {
            zone.addEventListener(evt, function (e) {
                e.preventDefault();
                zone.classList.add('is-dragover');
            });
        });
        ['dragleave', 'drop'].forEach(function (evt) {
            zone.addEventListener(evt, function (e) {
                e.preventDefault();
                zone.classList.remove('is-dragover');
            });
        });
        zone.addEventListener('drop', function (e) {
            if (e.dataTransfer && e.dataTransfer.files && e.dataTransfer.files.length) {
                input.files = e.dataTransfer.files;
                updateLabel();
            }
        });
    });
})();
</script>

<?= $this->endSection() ?>

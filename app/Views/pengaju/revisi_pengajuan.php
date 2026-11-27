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

<?php
$rows = !empty($rabItems) ? $rabItems : [['uraian_item' => '', 'jumlah' => 1, 'harga_satuan' => 0]];
?>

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
                <div class="upload-zone">
                    <p style="font-size: 10px; color: var(--text-muted);">Bisa unggah lebih dari satu file PDF</p>
                    <input type="file" id="dokumen_pendukung" name="dokumen_pendukung[]" accept="application/pdf,.pdf" multiple>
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

        <div class="form-group">
            <label for="susunan_acara">Susunan Acara <span class="required-mark">*</span></label>
            <textarea id="susunan_acara" name="susunan_acara" required><?= esc(old('susunan_acara', $pengajuan['susunan_acara'])) ?></textarea>
        </div>

        <div class="rab-section">
            <div class="rab-header">
                <h3>Rincian RAB</h3>
                <button type="button" class="table-action" id="btn-tambah-rab">+ Tambah Item</button>
            </div>
            <div class="table-wrapper">
                <table class="rab-table">
                    <thead>
                        <tr>
                            <th>Uraian Item</th>
                            <th style="width: 110px;">Jumlah</th>
                            <th style="width: 170px;">Harga Satuan (Rp)</th>
                            <th style="width: 150px;">Subtotal</th>
                            <th style="width: 80px;">Aksi</th>
                        </tr>
                    </thead>
                    <tbody id="rab-tbody">
                        <?php foreach ($rows as $row): ?>
                            <?php $sub = (int) $row['jumlah'] * (float) $row['harga_satuan']; ?>
                            <tr class="rab-row">
                                <td><input type="text" name="rab_uraian[]" value="<?= esc($row['uraian_item'] ?? '') ?>"></td>
                                <td><input type="number" name="rab_jumlah[]" class="rab-jumlah" min="1" value="<?= (int) $row['jumlah'] ?>"></td>
                                <td><input type="number" name="rab_harga[]" class="rab-harga" min="0" step="100" value="<?= (int) $row['harga_satuan'] ?>"></td>
                                <td class="rab-subtotal">Rp <?= number_format($sub, 0, ',', '.') ?></td>
                                <td><button type="button" class="table-action btn-hapus-rab">Hapus</button></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <div class="rab-footer">
                <span class="rab-total-label">Total RAB</span>
                <span class="rab-total-value" id="rab-total-display">Rp <?= number_format((float) ($rab['total_anggaran'] ?? 0), 0, ',', '.') ?></span>
            </div>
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
(function () {
    const tbody = document.getElementById('rab-tbody');
    const addBtn = document.getElementById('btn-tambah-rab');
    const totalDisplay = document.getElementById('rab-total-display');
    function fmt(n) { return 'Rp ' + Math.round(n).toLocaleString('id-ID'); }
    function recalc() {
        let total = 0;
        tbody.querySelectorAll('.rab-row').forEach((r) => {
            const j = Math.max(0, parseInt(r.querySelector('.rab-jumlah').value || '0', 10));
            const h = Math.max(0, parseFloat(r.querySelector('.rab-harga').value || '0'));
            const s = j * h;
            r.querySelector('.rab-subtotal').textContent = fmt(s);
            total += s;
        });
        totalDisplay.textContent = fmt(total);
    }
    addBtn.addEventListener('click', () => {
        const tr = document.createElement('tr');
        tr.className = 'rab-row';
        tr.innerHTML = '<td><input type="text" name="rab_uraian[]"></td><td><input type="number" name="rab_jumlah[]" class="rab-jumlah" min="1" value="1"></td><td><input type="number" name="rab_harga[]" class="rab-harga" min="0" step="100" value="0"></td><td class="rab-subtotal">Rp 0</td><td><button type="button" class="table-action btn-hapus-rab">Hapus</button></td>';
        tbody.appendChild(tr);
        recalc();
    });
    tbody.addEventListener('input', (e) => {
        if (e.target.classList.contains('rab-jumlah') || e.target.classList.contains('rab-harga')) recalc();
    });
    tbody.addEventListener('click', (e) => {
        if (e.target.classList.contains('btn-hapus-rab')) {
            const rows = tbody.querySelectorAll('.rab-row');
            if (rows.length > 1) e.target.closest('.rab-row').remove();
            recalc();
        }
    });
    recalc();
})();
</script>

<?= $this->endSection() ?>

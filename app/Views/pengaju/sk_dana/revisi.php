<?= $this->extend('layouts/main') ?>

<?= $this->section('title') ?>
Revisi Pengajuan Dana
<?= $this->endSection() ?>

<?= $this->section('content') ?>

<div class="page-heading">
    <h1>Revisi Pengajuan Dana</h1>
    <p><?= esc($pengajuan['kode_pengajuan']) ?> — <?= esc($pengajuan['nama_kegiatan']) ?></p>
</div>

<?php if (!empty($keputusan['catatan_revisi'])): ?>
    <div class="warning-banner">
        <div>
            <strong>Catatan Pemeriksa</strong>
            <p style="margin-top: 4px;"><?= nl2br(esc($keputusan['catatan_revisi'])) ?></p>
        </div>
    </div>
<?php endif; ?>

<?php if (session()->has('errors')): ?>
    <div class="alert-danger" style="margin: 0 0 16px;">
        <ul style="margin: 0; padding-left: 16px;">
            <?php foreach ((array) session()->getFlashdata('errors') as $error): ?>
                <li><?= esc($error) ?></li>
            <?php endforeach; ?>
        </ul>
    </div>
<?php endif; ?>

<?php if (session()->has('error')): ?>
    <div class="alert-danger" style="margin: 0 0 16px;"><?= esc(session()->getFlashdata('error')) ?></div>
<?php endif; ?>

<div class="detail-grid-2">
    <section class="detail-card">
        <h3>Ringkasan RAB</h3>
        <dl class="detail-kv">
            <dt>Total RAB</dt>
            <dd>Rp <?= number_format((float) ($rab['total_anggaran'] ?? 0), 0, ',', '.') ?></dd>
            <dt>Status RAB</dt>
            <dd><?= esc($rab['status_kesesuaian'] ?? '-') ?></dd>
            <dt>Nominal saat ini</dt>
            <dd>Rp <?= number_format((float) $dana['nominal'], 0, ',', '.') ?></dd>
        </dl>
        <p class="review-copy">Perbarui nominal sesuai catatan pemeriksa. Rincian RAB proposal tetap tersimpan dan dapat dilihat dari halaman pengajuan kegiatan.</p>
    </section>
    <section class="detail-card">
        <h3>Ajukan Kembali Dana</h3>
        <form action="<?= base_url('pengaju/sk-dana/revisi/' . (int) $pengajuan['id_pengajuan']) ?>" method="post">
            <?= csrf_field() ?>
            <div class="form-group">
                <label class="form-label" for="nominal">Nominal Dana Diajukan (Rp)</label>
                <input type="number" id="nominal" name="nominal" class="form-input" min="1" step="1"
                    value="<?= esc(old('nominal', (string) $dana['nominal'])) ?>" required>
            </div>
            <div class="info-banner">
                <div>
                    <strong>Catatan riwayat tetap tersimpan</strong>
                    <p style="margin-top: 4px;">Setelah dikirim kembali, pengajuan dana akan masuk ke inbox pemeriksa sesuai jenis organisasi.</p>
                </div>
            </div>
            <div class="form-actions">
                <a href="<?= base_url('pengaju/sk-dana/status/' . (int) $pengajuan['id_pengajuan']) ?>" class="secondary-button">Kembali</a>
                <button type="submit" class="primary-button">Ajukan Kembali</button>
            </div>
        </form>
    </section>
</div>

<?= $this->endSection() ?>

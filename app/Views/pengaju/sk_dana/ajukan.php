<?= $this->extend('layouts/main') ?>

<?= $this->section('title') ?>
Ajukan Dana Kegiatan
<?= $this->endSection() ?>

<?= $this->section('content') ?>

<div class="page-heading">
    <h1>Ajukan Dana Kegiatan</h1>
    <p><?= esc($pengajuan['kode_pengajuan']) ?> — <?= esc($pengajuan['nama_kegiatan']) ?></p>
</div>

<?php if (session()->has('error')): ?>
    <div class="alert-danger" style="margin: 0 0 16px;">
        <?= esc(session('error')) ?>
    </div>
<?php endif; ?>

<div class="detail-grid-2">
    <div class="detail-card">
        <h3>Rincian RAB Proposal</h3>
        <?php if (empty($rabItems)): ?>
            <p style="font-size: 10px; color: var(--text-muted);">Tidak ada item RAB tercatat.</p>
        <?php else: ?>
            <div class="table-wrapper">
                <table class="account-table">
                    <thead>
                        <tr>
                            <th>Uraian Item</th>
                            <th>Qty</th>
                            <th>Harga Satuan</th>
                            <th>Subtotal</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($rabItems as $item): ?>
                            <tr>
                                <td><?= esc($item['uraian_item'] ?? '-') ?></td>
                                <td><?= (int) $item['jumlah'] ?></td>
                                <td>Rp <?= number_format((float) $item['harga_satuan'], 0, ',', '.') ?></td>
                                <td>Rp <?= number_format((float) $item['subtotal'], 0, ',', '.') ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
        <div style="margin-top: 12px; font-weight: 700; font-size: 12px; color: var(--green-dark); text-align: right;">
            Total Anggaran RAB: Rp <?= number_format((float) ($rab['total_anggaran'] ?? 0), 0, ',', '.') ?>
        </div>
    </div>

    <div class="detail-card">
        <h3>Form Pengajuan Dana</h3>
        <form action="<?= base_url('pengaju/sk-dana/simpan/' . (int) $pengajuan['id_pengajuan']) ?>" method="post">
            <?= csrf_field() ?>

            <div class="form-group">
                <label class="form-label" for="nominal">Nominal Dana Diajukan (Rp)</label>
                <input type="number" id="nominal" name="nominal" class="form-input" min="1" step="1000" value="<?= (int) ($rab['total_anggaran'] ?? 0) ?>" required>
            </div>

            <div class="info-banner" style="margin-bottom: 16px;">
                <div>
                    <strong>Ketentuan (UC-10 &amp; BR-09)</strong>
                    <p style="margin-top: 2px;">Pengajuan dana akan dikirim ke pemeriksa RAB sesuai tingkat organisasi untuk verifikasi anggaran dan pencairan.</p>
                </div>
            </div>

            <div class="form-actions">
                <a href="<?= base_url('pengaju/sk-dana') ?>" class="secondary-button">← Kembali</a>
                <button type="submit" class="primary-button">Kirim Pengajuan Dana</button>
            </div>
        </form>
    </div>
</div>

<?= $this->endSection() ?>

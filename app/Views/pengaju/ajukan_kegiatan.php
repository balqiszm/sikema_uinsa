<?= $this->extend('layouts/main') ?>

<?= $this->section('title') ?>
Pengajuan Proposal Kegiatan
<?= $this->endSection() ?>

<?= $this->section('content') ?>

<div class="page-heading">
    <h1>Pengajuan Proposal Kegiatan</h1>
    <p>Langkah 1 dari 4 — Isi informasi kegiatan.</p>
</div>

<!-- Stepper 4 Tahap -->
<div class="stepper" aria-label="Tahapan Pengajuan">
    <div class="step-item active">
        <span class="step-number">1</span>
        <div class="step-label">
            <strong>Info Kegiatan</strong>
            <small>Sedang diisi</small>
        </div>
    </div>

    <div class="step-item">
        <span class="step-number">2</span>
        <div class="step-label">
            <strong>Dokumen</strong>
            <small>Unggah proposal</small>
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

<!-- Jalur Pemeriksa Otomatis -->
<div class="checker-route-box">
    <div class="notice-icon">◷</div>
    <div>
        <strong>
            Jalur Pemeriksa Otomatis —
            <?= esc($pengaju['nama_organisasi'] ?? '-') ?>
            (<?= esc($pengaju['jenis_organisasi'] ?? '-') ?>)
        </strong>
        <?php if (!empty($jalurPemeriksa)): ?>
            <div class="checker-chips">
                <?php foreach ($jalurPemeriksa as $idx => $step): ?>
                    <?php if ($idx > 0): ?>
                        <span>→</span>
                    <?php endif; ?>
                    <span class="checker-chip">
                        <?= esc($step['tahap']) ?>: <?= esc($step['peran']) ?>
                    </span>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <p style="font-size: 9px;">Jalur pemeriksa menyesuaikan data unit organisasi Anda.</p>
        <?php endif; ?>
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

<?php
$oldUraian = old('rab_uraian');
$oldJumlah = old('rab_jumlah');
$oldHarga  = old('rab_harga');

$rows = [];
if (is_array($oldUraian)) {
    $count = count($oldUraian);
    for ($i = 0; $i < $count; $i++) {
        $rows[] = [
            'uraian_item'  => $oldUraian[$i] ?? '',
            'jumlah'       => $oldJumlah[$i] ?? 1,
            'harga_satuan' => $oldHarga[$i] ?? 0,
        ];
    }
} elseif (!empty($rabItems)) {
    $rows = $rabItems;
} else {
    $rows[] = [
        'uraian_item'  => '',
        'jumlah'       => 1,
        'harga_satuan' => 0,
    ];
}
?>

<div class="proposal-card">
    <form action="<?= base_url('pengaju/kegiatan/simpan') ?>" method="post" class="proposal-form" id="form-langkah-1">
        <?= csrf_field() ?>

        <?php if (!empty($pengajuan['id_pengajuan'])): ?>
            <input type="hidden" name="id_pengajuan" value="<?= (int) $pengajuan['id_pengajuan'] ?>">
        <?php endif; ?>

        <div class="form-group">
            <label for="nama_kegiatan">Nama Kegiatan <span class="required-mark">*</span></label>
            <input
                type="text"
                id="nama_kegiatan"
                name="nama_kegiatan"
                maxlength="200"
                placeholder="Contoh: Seminar Nasional Teknologi Informasi 2026"
                value="<?= esc(old('nama_kegiatan', $pengajuan['nama_kegiatan'] ?? '')) ?>"
                required
            >
        </div>

        <div class="form-grid-2">
            <div class="form-group">
                <label for="tanggal_kegiatan">Tanggal Kegiatan <span class="required-mark">*</span></label>
                <input
                    type="date"
                    id="tanggal_kegiatan"
                    name="tanggal_kegiatan"
                    value="<?= esc(old('tanggal_kegiatan', $pengajuan['tanggal_kegiatan'] ?? '')) ?>"
                    required
                >
            </div>

            <div class="form-group">
                <label for="lokasi_kegiatan">Lokasi <span class="required-mark">*</span></label>
                <input
                    type="text"
                    id="lokasi_kegiatan"
                    name="lokasi_kegiatan"
                    maxlength="200"
                    placeholder="Contoh: Auditorium UINSA / Gedung FST"
                    value="<?= esc(old('lokasi_kegiatan', $pengajuan['lokasi_kegiatan'] ?? '')) ?>"
                >
            </div>
        </div>

        <div class="form-group">
            <label for="deskripsi_konsep">Deskripsi / Konsep Kegiatan <span class="required-mark">*</span></label>
            <textarea
                id="deskripsi_konsep"
                name="deskripsi_konsep"
                placeholder="Jelaskan latar belakang, tujuan, sasaran peserta, dan konsep pelaksanaan kegiatan..."
            ><?= esc(old('deskripsi_konsep', $pengajuan['deskripsi_konsep'] ?? '')) ?></textarea>
        </div>

        <div class="proposal-actions">
            <a href="<?= base_url('pengaju/pengajuan') ?>" class="secondary-button">
                Kembali
            </a>

            <div class="proposal-actions-right">
                <button
                    type="submit"
                    name="submit_action"
                    value="draft"
                    class="secondary-button"
                    formnovalidate
                >
                    Simpan Draft
                </button>

                <button
                    type="submit"
                    name="submit_action"
                    value="lanjut"
                    class="primary-button"
                >
                    Lanjut: Dokumen →
                </button>
            </div>
        </div>
    </form>
</div>

<?= $this->endSection() ?>

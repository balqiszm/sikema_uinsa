<?= $this->extend('layouts/main') ?>

<?= $this->section('title') ?>
Konfirmasi Peminjaman Ruangan
<?= $this->endSection() ?>

<?= $this->section('content') ?>

<div class="page-heading">
    <h1>Konfirmasi Peminjaman Ruangan</h1>
    <p>Permohonan peminjaman ruangan telah tercatat dan dikirim ke pemeriksa.</p>
</div>

<div class="confirm-card">
    <div class="confirm-icon">✓</div>
    <h2 style="color: var(--green-dark); font-size: 16px; margin-bottom: 6px;">
        Permohonan Peminjaman Terkirim
    </h2>
    <p style="color: var(--text-muted); font-size: 10px;">
        Permohonan Anda menunggu pemeriksaan ketersediaan dan persetujuan dari Fakultas/Akademik.
    </p>

    <div class="confirm-summary">
        <dl class="detail-kv">
            <dt>Kode Peminjaman</dt>
            <dd><?= esc($peminjaman['kode_peminjaman'] ?? '-') ?></dd>

            <dt>Ruangan</dt>
            <dd>
                <?= esc($peminjaman['nama_ruangan'] ?? '-') ?>
                <?php if (!empty($peminjaman['gedung_lokasi'])): ?>
                    (<?= esc($peminjaman['gedung_lokasi']) ?>)
                <?php endif; ?>
            </dd>

            <dt>Tanggal &amp; Waktu</dt>
            <dd>
                <?= esc($peminjaman['tanggal_pinjam'] ?? '-') ?> ·
                <?= esc(substr((string) ($peminjaman['waktu_mulai'] ?? ''), 0, 5)) ?> – <?= esc(substr((string) ($peminjaman['waktu_selesai'] ?? ''), 0, 5)) ?> WIB
            </dd>

            <dt>Keperluan</dt>
            <dd><?= esc($peminjaman['keperluan'] ?? '-') ?></dd>
        </dl>
    </div>

    <div style="margin-bottom: 16px;">
        <span class="status-badge diproses"><?= esc($peminjaman['status_peminjaman'] ?? 'Diajukan') ?></span>
    </div>

    <div style="display: flex; flex-direction: column; gap: 10px; align-items: center;">
        <a href="<?= base_url('pengaju/peminjaman/detail/' . (int) ($peminjaman['id_peminjaman'] ?? 0)) ?>" class="primary-button" style="text-decoration: none; width: 100%; max-width: 280px;">
            Lihat Detail Peminjaman →
        </a>
        <a href="<?= base_url('pengaju/peminjaman') ?>" class="secondary-button" style="width: 100%; max-width: 280px;">
            Daftar Peminjaman Ruangan
        </a>
    </div>
</div>

<?= $this->endSection() ?>

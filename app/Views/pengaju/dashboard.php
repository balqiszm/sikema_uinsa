<?= $this->extend('layouts/main') ?>

<?= $this->section('title') ?>
Beranda Pengaju
<?= $this->endSection() ?>

<?= $this->section('content') ?>

<div class="page-heading">
    <h1>Halo, <?= esc(session()->get('nama') ?? 'Pengguna') ?>!</h1>
    <p>
        <?= esc($subtitle ?? 'Selamat datang di SI-KEMA UINSA.') ?>
        <?php if (!empty($pengaju['nama_organisasi'])): ?>
            — <strong><?= esc($pengaju['nama_organisasi']) ?></strong>
        <?php endif; ?>
    </p>
</div>

<?php if (session()->has('error')): ?>
    <div class="alert-danger" style="margin: 0 0 16px;">
        <?= esc(session('error')) ?>
    </div>
<?php endif; ?>

<?php if (session()->has('success')): ?>
    <div class="alert-success">
        <?= esc(session('success')) ?>
    </div>
<?php endif; ?>

<div class="stats-grid">
    <div class="stat-card">
        <strong class="stat-number"><?= (int) ($stats['proposal'] ?? 0) ?></strong>
        <span>Proposal</span>
    </div>
    <div class="stat-card">
        <strong class="stat-number"><?= (int) ($stats['ruangan'] ?? 0) ?></strong>
        <span>Peminjaman Ruangan</span>
    </div>
    <div class="stat-card">
        <strong class="stat-number"><?= (int) ($stats['draft'] ?? 0) ?></strong>
        <span>Draft Proposal</span>
    </div>
    <div class="stat-card">
        <strong class="stat-number blue"><?= (int) ($stats['dalam_proses'] ?? 0) ?></strong>
        <span>Menunggu Pemeriksaan</span>
    </div>
    <div class="stat-card">
        <strong class="stat-number orange"><?= (int) ($stats['perlu_revisi'] ?? 0) ?></strong>
        <span>Perlu Revisi</span>
    </div>
    <div class="stat-card">
        <strong class="stat-number"><?= (int) ($stats['disetujui'] ?? 0) ?></strong>
        <span>Disetujui / Selesai</span>
    </div>
    <div class="stat-card">
        <strong class="stat-number orange"><?= (int) ($stats['ditolak'] ?? 0) ?></strong>
        <span>Ditolak / Dibatalkan</span>
    </div>
    <div class="stat-card">
        <strong class="stat-number blue"><?= (int) ($stats['lpj_diproses'] ?? 0) ?></strong>
        <span>LPJ Menunggu Pemeriksaan</span>
    </div>
    <div class="stat-card">
        <strong class="stat-number orange"><?= (int) ($stats['lpj_revisi'] ?? 0) ?></strong>
        <span>LPJ Perlu Revisi</span>
    </div>
</div>

<section class="quick-section">
    <h2>Layanan Utama</h2>

    <div class="quick-grid">
        <article class="quick-card">
            <div class="quick-icon">◫</div>
            <div class="quick-info">
                <h3>1. Peminjaman Ruangan</h3>
                <p>Ajukan ruangan dengan atau tanpa proposal kegiatan.</p>
                <a href="<?= base_url('pengaju/peminjaman/ajukan') ?>" class="action-button">
                    Ajukan <span>→</span>
                </a>
            </div>
        </article>

        <article class="quick-card">
            <div class="quick-icon">✿</div>
            <div class="quick-info">
                <h3>2. Proposal Kegiatan</h3>
                <p>Ajukan proposal, RAB, dan unggah dokumen pendukung kegiatan.</p>
                <a href="<?= base_url('pengaju/kegiatan/ajukan') ?>" class="action-button">
                    Ajukan <span>→</span>
                </a>
            </div>
        </article>
    </div>
</section>

<div class="account-table-card" style="margin-top: 22px;">
    <div class="table-heading">
        <div>
            <h2>Pengajuan Terbaru</h2>
            <span>Ringkasan aktivitas pengajuan terbaru <?= esc($pengaju['nama_organisasi'] ?? 'organisasi Anda') ?></span>
        </div>
        <a href="<?= base_url('pengaju/pengajuan') ?>" class="table-action" style="text-decoration: none;">
            Lihat Semua →
        </a>
    </div>

    <div class="table-wrapper">
        <table class="account-table">
            <thead>
                <tr>
                    <th>Kegiatan</th>
                    <th>Layanan</th>
                    <th>Pemeriksa</th>
                    <th>Diperbarui</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($recentItems)): ?>
                    <tr>
                        <td colspan="5" style="text-align: center; color: #7b8798; padding: 26px;">
                            <strong>Belum ada pengajuan</strong><br>
                            <small>Pilih salah satu layanan di atas untuk membuat pengajuan pertama.</small>
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($recentItems as $row): ?>
                        <?php
                        $st = $row['status'];
                        $badgeClass = match ($st) {
                            'Draft'        => 'draft',
                            'Perlu Revisi' => 'revisi',
                            'Disetujui'    => 'disetujui',
                            'Selesai'      => 'selesai',
                            'Ditolak', 'Dibatalkan' => 'ditolak',
                            default        => 'diproses',
                        };
                        ?>
                        <tr>
                            <td>
                                <a href="<?= esc($row['url']) ?>" style="color: var(--green-dark); font-weight: 700; text-decoration: none;">
                                    <?= esc($row['kegiatan']) ?>
                                </a>
                            </td>
                            <td><?= esc($row['layanan']) ?></td>
                            <td><?= esc($row['pemeriksa']) ?></td>
                            <td><?= !empty($row['sort_date']) ? esc(date('d M Y', strtotime((string) $row['sort_date']))) : '-' ?></td>
                            <td>
                                <span class="status-badge <?= $badgeClass ?>">
                                    <?= esc($st) ?>
                                </span>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?= $this->endSection() ?>

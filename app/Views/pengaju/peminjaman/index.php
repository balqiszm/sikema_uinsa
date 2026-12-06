<?= $this->extend('layouts/main') ?>

<?= $this->section('title') ?>
Peminjaman Ruangan
<?= $this->endSection() ?>

<?= $this->section('content') ?>

<div class="page-heading">
    <h1>Peminjaman Ruangan</h1>
    <p>Daftar permohonan peminjaman ruangan organisasi serta status ketersediaan dan Nota Dinas.</p>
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

<div class="account-toolbar">
    <div class="filter-tabs" style="margin-bottom: 0;">
        <?php
        $tabs = [
            'semua'     => 'Semua',
            'dicek'     => 'Sedang Dicek',
            'revisi'    => 'Perlu Revisi',
            'disetujui' => 'Disetujui',
            'ditolak'   => 'Ditolak',
        ];
        foreach ($tabs as $key => $label):
            $params = [];
            if ($key !== 'semua') {
                $params['status'] = $key;
            }
            if ($search !== '') {
                $params['q'] = $search;
            }
            $url = base_url('pengaju/peminjaman') . ($params ? '?' . http_build_query($params) : '');
        ?>
            <a href="<?= esc($url) ?>" class="filter-tab <?= $statusFilter === $key ? 'active' : '' ?>">
                <?= esc($label) ?>
            </a>
        <?php endforeach; ?>
    </div>

    <a href="<?= base_url('pengaju/peminjaman/ajukan') ?>" class="primary-button" style="text-decoration: none;">
        + Ajukan Peminjaman
    </a>
</div>

<form action="<?= base_url('pengaju/peminjaman') ?>" method="get" class="search-box" style="width: 100%; margin-bottom: 16px; max-width: 460px;">
    <span class="search-icon">⌕</span>
    <input type="search" name="q" value="<?= esc($search) ?>" placeholder="Cari kode, ruangan, atau keperluan..." aria-label="Cari peminjaman">
    <?php if ($statusFilter !== 'semua'): ?>
        <input type="hidden" name="status" value="<?= esc($statusFilter) ?>">
    <?php endif; ?>
    <button type="submit" class="secondary-button" style="padding: 7px 12px;">Cari</button>
</form>

<div class="account-table-card">
    <div class="table-heading">
        <div>
            <h2>Daftar Peminjaman Ruangan</h2>
            <span>
                Organisasi <?= esc($pengaju['nama_organisasi'] ?? 'Pengaju') ?> (<?= count($peminjaman) ?> data)
            </span>
        </div>
    </div>

    <div class="table-wrapper">
        <table class="account-table">
            <thead>
                <tr>
                    <th>Ruangan</th>
                    <th>Tanggal &amp; Waktu</th>
                    <th>Keperluan</th>
                    <th>Kegiatan Terkait</th>
                    <th>Status</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($peminjaman)): ?>
                    <tr>
                        <td colspan="6" style="text-align: center; color: #7b8798;">
                            Belum ada permohonan peminjaman ruangan pada kategori ini.
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($peminjaman as $row): ?>
                        <?php
                        $st = $row['status_peminjaman'];
                        $badgeClass = match ($st) {
                            'Disetujui'              => 'disetujui',
                            'Perlu Revisi'           => 'revisi',
                            'Ditolak', 'Dibatalkan'  => 'ditolak',
                            default                  => 'diproses',
                        };
                        ?>
                        <tr>
                            <td>
                                <strong><?= esc($row['nama_ruangan'] ?? 'Ruangan') ?></strong>
                                <div style="font-size: 9px; color: var(--text-muted); margin-top: 2px;">
                                    <?= esc($row['kode_peminjaman']) ?>
                                    <?php if (!empty($row['gedung_lokasi'])): ?>
                                        · <?= esc($row['gedung_lokasi']) ?>
                                    <?php endif; ?>
                                </div>
                            </td>
                            <td>
                                <?= esc($row['tanggal_pinjam']) ?>
                                <div style="font-size: 9px; color: var(--text-muted); margin-top: 2px;">
                                    <?= esc(substr((string) $row['waktu_mulai'], 0, 5)) ?> – <?= esc(substr((string) $row['waktu_selesai'], 0, 5)) ?> WIB
                                </div>
                            </td>
                            <td>
                                <?= esc($row['keperluan']) ?>
                                <div style="font-size: 9px; color: var(--text-muted); margin-top: 2px;">
                                    <?= (int) ($row['jumlah_peserta'] ?? 0) ?> peserta
                                </div>
                            </td>
                            <td>
                                <?php if (!empty($row['nama_kegiatan'])): ?>
                                    <span><?= esc($row['nama_kegiatan']) ?></span>
                                    <div style="font-size: 9px; color: var(--text-muted); margin-top: 2px;">
                                        <?= esc($row['kode_pengajuan'] ?? '') ?>
                                    </div>
                                <?php else: ?>
                                    <span style="color: var(--text-muted);">Tanpa proposal</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <span class="status-badge <?= $badgeClass ?>">
                                    <?= esc($st) ?>
                                </span>
                            </td>
                            <td>
                                <a href="<?= base_url('pengaju/peminjaman/detail/' . (int) $row['id_peminjaman']) ?>" class="table-action" style="text-decoration: none;">
                                    Lihat detail
                                </a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
    <?php if (!empty($pager)): ?><div class="pagination-links"><?= $pager->links('peminjaman', 'si_kema') ?></div><?php endif; ?>
</div>

<?= $this->endSection() ?>

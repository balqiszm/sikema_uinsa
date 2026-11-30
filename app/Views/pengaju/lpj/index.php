<?= $this->extend('layouts/main') ?>

<?= $this->section('title') ?>
LPJ Kegiatan
<?= $this->endSection() ?>

<?= $this->section('content') ?>

<div class="page-heading">
    <h1>Laporan Pertanggungjawaban (LPJ)</h1>
    <p>Buat laporan pelaksanaan, isi realisasi anggaran, simpan draft, atau kirim LPJ untuk diverifikasi.</p>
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
            'semua'    => 'Semua',
            'belum'    => 'Menunggu LPJ',
            'draft'    => 'Draft',
            'diproses' => 'Dalam Pemeriksaan',
            'revisi'   => 'Perlu Revisi',
            'selesai'  => 'Disetujui / Selesai',
            'ditolak'  => 'Ditolak',
        ];
        foreach ($tabs as $key => $label):
            $params = [];
            if ($key !== 'semua') {
                $params['status'] = $key;
            }
            if ($search !== '') {
                $params['q'] = $search;
            }
            $url = base_url('pengaju/lpj') . ($params ? '?' . http_build_query($params) : '');
        ?>
            <a href="<?= esc($url) ?>" class="filter-tab <?= $statusFilter === $key ? 'active' : '' ?>">
                <?= esc($label) ?>
            </a>
        <?php endforeach; ?>
    </div>

    <a href="<?= base_url('pengaju/template/lpj') ?>" class="secondary-button" style="font-size: 11px; padding: 7px 12px;">
        ↓ Unduh Template LPJ
    </a>
</div>

<form action="<?= base_url('pengaju/lpj') ?>" method="get" class="search-box" style="width: 100%; margin-bottom: 16px; max-width: 460px;">
    <span class="search-icon">⌕</span>
    <input type="search" name="q" value="<?= esc($search) ?>" placeholder="Cari nama atau kode kegiatan..." aria-label="Cari LPJ">
    <?php if ($statusFilter !== 'semua'): ?>
        <input type="hidden" name="status" value="<?= esc($statusFilter) ?>">
    <?php endif; ?>
    <button type="submit" class="secondary-button" style="padding: 7px 12px;">Cari</button>
</form>

<div class="account-table-card">
    <div class="table-heading">
        <div>
            <h2>Daftar LPJ Kegiatan</h2>
            <span>Kegiatan yang siap atau telah memasuki tahap pelaporan LPJ (<?= count($items) ?> data)</span>
        </div>
    </div>

    <div class="table-wrapper">
        <table class="account-table">
            <thead>
                <tr>
                    <th>Kegiatan</th>
                    <th>Verifikator LPJ</th>
                    <th>Anggaran / Realisasi</th>
                    <th>Versi</th>
                    <th>Status LPJ</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($items)): ?>
                    <tr>
                        <td colspan="6" style="text-align: center; color: #7b8798;">
                            Belum ada kegiatan yang siap untuk pelaporan LPJ pada kategori ini.
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($items as $it): ?>
                        <?php
                        $k   = $it['pengajuan'];
                        $lpj = $it['lpj'];
                        $st  = $it['display_status'];
                        $badgeClass = match ($st) {
                            'Disetujui'    => 'disetujui',
                            'Perlu Revisi' => 'revisi',
                            'Menunggu LPJ', 'Draft' => 'draft',
                            'Ditolak'      => 'ditolak',
                            default        => 'diproses',
                        };
                        ?>
                        <tr>
                            <td>
                                <strong><?= esc($k['nama_kegiatan']) ?></strong>
                                <div style="font-size: 9px; color: var(--text-muted); margin-top: 2px;">
                                    <?= esc($k['kode_pengajuan']) ?> · <?= esc($k['tanggal_kegiatan']) ?>
                                </div>
                            </td>
                            <td><?= esc($it['verifikator']) ?></td>
                            <td>
                                <div>RAB: Rp <?= number_format((float) ($k['total_anggaran'] ?? 0), 0, ',', '.') ?></div>
                                <div style="font-size: 10px; color: var(--text-muted);">
                                    Realisasi: <?= $lpj ? 'Rp ' . number_format((float) ($lpj['total_realisasi'] ?? 0), 0, ',', '.') : '-' ?>
                                </div>
                            </td>
                            <td><?= $lpj ? 'v' . (int) $lpj['versi_revisi'] : '-' ?></td>
                            <td>
                                <span class="status-badge <?= $badgeClass ?>">
                                    <?= esc($st) ?>
                                </span>
                            </td>
                            <td>
                                <div style="display: flex; gap: 6px; flex-wrap: wrap;">
                                    <?php if ($st === 'Disetujui'): ?>
                                        <a href="<?= base_url('pengaju/lpj/selesai/' . (int) $k['id_pengajuan']) ?>" class="table-action" style="text-decoration: none;">
                                            Ringkasan
                                        </a>
                                        <a href="<?= base_url('pengaju/lpj/preview/' . (int) $k['id_pengajuan']) ?>" class="table-action" style="text-decoration: none;">
                                            Preview
                                        </a>
                                    <?php elseif ($st === 'Perlu Revisi'): ?>
                                        <a href="<?= base_url('pengaju/lpj/unggah/' . (int) $k['id_pengajuan']) ?>" class="table-action" style="text-decoration: none; border-color: #fca5a5; color: #b91c1c;">
                                            Perbaiki Revisi
                                        </a>
                                        <a href="<?= base_url('pengaju/lpj/detail/' . (int) $k['id_pengajuan']) ?>" class="table-action" style="text-decoration: none;">
                                            Detail
                                        </a>
                                    <?php elseif ($st === 'Draft'): ?>
                                        <a href="<?= base_url('pengaju/lpj/unggah/' . (int) $k['id_pengajuan']) ?>" class="table-action" style="text-decoration: none;">
                                            Edit Draft
                                        </a>
                                        <a href="<?= base_url('pengaju/lpj/preview/' . (int) $k['id_pengajuan']) ?>" class="table-action" style="text-decoration: none;">
                                            Preview
                                        </a>
                                    <?php elseif ($lpj): ?>
                                        <a href="<?= base_url('pengaju/lpj/detail/' . (int) $k['id_pengajuan']) ?>" class="table-action" style="text-decoration: none;">
                                            Lihat Detail
                                        </a>
                                        <a href="<?= base_url('pengaju/lpj/preview/' . (int) $k['id_pengajuan']) ?>" class="table-action" style="text-decoration: none;">
                                            Preview
                                        </a>
                                    <?php else: ?>
                                        <a href="<?= base_url('pengaju/lpj/unggah/' . (int) $k['id_pengajuan']) ?>" class="table-action" style="text-decoration: none;">
                                            Buat LPJ
                                        </a>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?= $this->endSection() ?>

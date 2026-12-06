<?= $this->extend('layouts/main') ?>

<?= $this->section('title') ?>
Pengajuan Saya
<?= $this->endSection() ?>

<?= $this->section('content') ?>

<div class="page-heading">
    <h1>Pengajuan Saya</h1>
    <p>Daftar pengajuan proposal kegiatan milik <?= esc($pengaju['nama_organisasi'] ?? 'organisasi Anda') ?>.</p>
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
        $statusTabs = [
            'semua'     => 'Semua Status',
            'draft'     => 'Draft',
            'diproses'  => 'Diproses',
            'revisi'    => 'Perlu Revisi',
            'disetujui' => 'Disetujui',
            'selesai'   => 'Selesai',
            'ditolak'   => 'Ditolak',
        ];
        foreach ($statusTabs as $key => $label):
            $params = [];
            if ($key !== 'semua') {
                $params['status'] = $key;
            }
            if ($search !== '') {
                $params['q'] = $search;
            }
            $url = base_url('pengaju/pengajuan') . ($params ? '?' . http_build_query($params) : '');
        ?>
            <a href="<?= esc($url) ?>" class="filter-tab <?= $statusFilter === $key ? 'active' : '' ?>">
                <?= esc($label) ?>
            </a>
        <?php endforeach; ?>
    </div>

    <a href="<?= base_url('pengaju/kegiatan/ajukan') ?>" class="primary-button" style="text-decoration: none;">
        + Ajukan Proposal
    </a>
</div>

<div class="account-table-card">
    <div class="table-heading">
        <div>
            <h2>Daftar Pengajuan</h2>
            <span><?= count($pengajuan) ?> data sesuai filter</span>
        </div>
    </div>

    <div class="table-wrapper">
        <table class="account-table">
            <thead>
                <tr>
                    <th>Nomor</th>
                    <th>Nama Kegiatan</th>
                    <th>Tanggal Pengajuan</th>
                    <th>Tahap</th>
                    <th>Status</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($pengajuan)): ?>
                    <tr>
                        <td colspan="6" style="text-align: center; color: #7b8798; padding: 26px;">
                            Tidak ada pengajuan proposal yang sesuai dengan filter ini.
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($pengajuan as $item): ?>
                        <?php
                        $status = $item['display_status'];
                        $badgeClass = match ($status) {
                            'Draft'       => 'draft',
                            'Perlu Revisi' => 'revisi',
                            'Disetujui'   => 'disetujui',
                            'Selesai'     => 'selesai',
                            'Ditolak', 'Dibatalkan' => 'ditolak',
                            default       => 'diproses',
                        };
                        ?>
                        <tr>
                            <td><?= esc($item['reference']) ?></td>
                            <td><strong><?= esc($item['name']) ?></strong></td>
                            <td><?= esc(!empty($item['date']) ? date('d M Y, H:i', strtotime((string) $item['date'])) : '-') ?></td>
                            <td><?= esc($item['stage']) ?></td>
                            <td>
                                <span class="status-badge <?= $badgeClass ?>"><?= esc($status) ?></span>
                            </td>
                            <td>
                                <a href="<?= esc($item['url']) ?>" class="table-action" style="text-decoration: none;">
                                    <?= $status === 'Draft' || $status === 'Perlu Revisi' ? 'Lanjutkan / Revisi' : 'Lihat detail' ?>
                                </a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
    <?php if (!empty($pager)): ?><div class="pagination-links"><?= $pager->links('pengajuan', 'si_kema') ?></div><?php endif; ?>
</div>

<?= $this->endSection() ?>

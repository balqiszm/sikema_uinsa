<?= $this->extend('layouts/main') ?>

<?= $this->section('title') ?>
Riwayat Pemeriksaan
<?= $this->endSection() ?>

<?= $this->section('content') ?>

<?php
$isProdi = ((int) ($roleId ?? session()->get('id_role')) === 2);
$buildSortUrl = static function (string $col) use ($sort, $dir, $term, $objekFilter, $keputusanFilter, $orgFilter, $isProdi): string {
    $nextDir = ($sort === $col && $dir === 'asc') ? 'desc' : 'asc';
    $params  = array_filter([
        'q'         => $term,
        'objek'     => $objekFilter,
        'keputusan' => $keputusanFilter,
        'org'       => $isProdi ? '' : $orgFilter,
        'sort'      => $col,
        'dir'       => $nextDir,
    ], static fn ($v): bool => $v !== '');

    return base_url('pemeriksa/riwayat') . ($params ? '?' . http_build_query($params) : '');
};
$sortIcon = static function (string $col) use ($sort, $dir): string {
    if ($sort !== $col) {
        return '⇅';
    }
    return $dir === 'asc' ? '▲' : '▼';
};
$keputusanLabels = [
    'Setuju' => 'Disetujui',
    'Revisi' => 'Perlu Revisi',
    'Tolak'  => 'Ditolak',
];
$hasActiveFilter = ($term !== '' || $objekFilter !== '' || $keputusanFilter !== '' || (!$isProdi && $orgFilter !== ''));
?>

<div class="page-heading">
    <h1>Riwayat Pemeriksaan</h1>
    <p>Keputusan dan catatan yang pernah Anda berikan.</p>
</div>

<?= view('pemeriksa/_messages') ?>

<form action="<?= base_url('pemeriksa/riwayat') ?>" method="get" class="review-filter">
    <input type="hidden" name="objek" value="<?= esc($objekFilter) ?>">
    <input type="hidden" name="keputusan" value="<?= esc($keputusanFilter) ?>">
    <?php if (!$isProdi): ?>
        <input type="hidden" name="org" value="<?= esc($orgFilter) ?>">
    <?php endif; ?>
    <input type="hidden" name="sort" value="<?= esc($sort) ?>">
    <input type="hidden" name="dir" value="<?= esc($dir) ?>">
    <input type="search" name="q" value="<?= esc($term) ?>" placeholder="Cari nomor, nama pengajuan, organisasi, atau catatan...">
    <button type="submit" class="primary-button">Cari</button>
    <?php if ($hasActiveFilter): ?>
        <a href="<?= base_url('pemeriksa/riwayat') ?>" class="secondary-button" style="text-decoration: none;">Reset</a>
    <?php endif; ?>
</form>

<div class="account-table-card">
    <div class="table-heading">
        <h2>Keputusan Tersimpan</h2>
        <span><?= count($history) ?> catatan</span>
    </div>
    <form action="<?= base_url('pemeriksa/riwayat') ?>" method="get" id="riwayat-col-filter-form">
        <input type="hidden" name="q" value="<?= esc($term) ?>">
        <input type="hidden" name="sort" value="<?= esc($sort) ?>">
        <input type="hidden" name="dir" value="<?= esc($dir) ?>">

        <div class="table-wrapper">
            <table class="account-table">
                <thead>
                    <tr>
                        <th>
                            <a href="<?= esc($buildSortUrl('nomor')) ?>" class="th-sort-link <?= $sort === 'nomor' ? 'active' : '' ?>">
                                Nomor <span class="sort-indicator"><?= $sortIcon('nomor') ?></span>
                            </a>
                        </th>
                        <th>Pengajuan</th>
                        <th>Organisasi</th>
                        <th>Objek</th>
                        <th>Keputusan</th>
                        <th>Catatan</th>
                        <th>
                            <a href="<?= esc($buildSortUrl('waktu')) ?>" class="th-sort-link <?= $sort === 'waktu' ? 'active' : '' ?>">
                                Waktu <span class="sort-indicator"><?= $sortIcon('waktu') ?></span>
                            </a>
                        </th>
                        <th>Aksi</th>
                    </tr>
                    <tr class="table-filter-row">
                        <th></th>
                        <th></th>
                        <th>
                            <?php if (!$isProdi): ?>
                            <select name="org" class="col-filter-select" aria-label="Filter organisasi" onchange="this.form.submit()">
                                <option value="">Semua organisasi</option>
                                <?php foreach ($availableOrgs as $org): ?>
                                    <option value="<?= esc($org) ?>" <?= strcasecmp($orgFilter, $org) === 0 ? 'selected' : '' ?>>
                                        <?= esc($org) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <?php endif; ?>
                        </th>
                        <th>
                            <select name="objek" class="col-filter-select" aria-label="Filter jenis pemeriksaan" onchange="this.form.submit()">
                                <option value="">Semua jenis</option>
                                <?php foreach ($allowedObjects as $obj): ?>
                                    <option value="<?= esc($obj) ?>" <?= $objekFilter === $obj ? 'selected' : '' ?>>
                                        <?= esc($obj) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </th>
                        <th>
                            <select name="keputusan" class="col-filter-select" aria-label="Filter status keputusan" onchange="this.form.submit()">
                                <option value="">Semua keputusan</option>
                                <?php foreach ($keputusanLabels as $kVal => $kLabel): ?>
                                    <option value="<?= esc($kVal) ?>" <?= $keputusanFilter === $kVal ? 'selected' : '' ?>>
                                        <?= esc($kLabel) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </th>
                        <th></th>
                        <th></th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                <?php if (empty($history)): ?>
                    <tr>
                        <td colspan="8" style="text-align: center; padding: 24px; color: var(--text-muted);">
                            Belum ada keputusan pemeriksaan yang cocok dengan filter ini.
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($history as $item): ?>
                        <?php
                        $kBadge = match ($item['keputusan']) {
                            'Setuju' => 'disetujui',
                            'Tolak'  => 'ditolak',
                            default  => 'revisi',
                        };
                        ?>
                        <tr>
                            <td><?= esc($item['reference'] ?: '-') ?></td>
                            <td><?= esc($item['name'] ?: '-') ?></td>
                            <td><?= esc($item['nama_organisasi'] ?: '-') ?></td>
                            <td><?= esc($item['objek_pemeriksaan']) ?></td>
                            <td><span class="status-badge <?= $kBadge ?>"><?= esc($keputusanLabels[$item['keputusan']] ?? $item['keputusan']) ?></span></td>
                            <td><?= esc($item['catatan_revisi'] ?: '-') ?></td>
                            <td><?= esc($item['waktu_keputusan']) ?></td>
                            <td><a href="<?= esc($item['url']) ?>" class="table-action">Detail</a></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </form>
    <?php if (!empty($pager)): ?><div class="pagination-links"><?= $pager->links('riwayat', 'si_kema') ?></div><?php endif; ?>
</div>

<?= $this->endSection() ?>

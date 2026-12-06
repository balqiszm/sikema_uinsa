<?= $this->extend('layouts/main') ?>

<?= $this->section('title') ?>
Inbox Pemeriksaan
<?= $this->endSection() ?>

<?= $this->section('content') ?>

<?php
$isProdi = ((int) ($roleId ?? session()->get('id_role')) === 2);
$buildSortUrl = static function (string $col) use ($sort, $dir, $term, $type, $statusFilter, $orgFilter, $isProdi): string {
    $nextDir = ($sort === $col && $dir === 'asc') ? 'desc' : 'asc';
    $params  = array_filter([
        'q'      => $term,
        'jenis'  => $type,
        'status' => $statusFilter,
        'org'    => $isProdi ? '' : $orgFilter,
        'sort'   => $col,
        'dir'    => $nextDir,
    ], static fn ($v): bool => $v !== '');

    return base_url('pemeriksa/tugas') . ($params ? '?' . http_build_query($params) : '');
};
$sortIcon = static function (string $col) use ($sort, $dir): string {
    if ($sort !== $col) {
        return '⇅';
    }
    return $dir === 'asc' ? '▲' : '▼';
};
$hasActiveFilter = ($term !== '' || $type !== '' || $statusFilter !== '' || $orgFilter !== '');
?>

<div class="page-heading">
    <h1>Inbox Pemeriksaan</h1>
    <p>Tugas yang menunggu pemeriksaan berdasarkan peran dan jalur organisasi.</p>
</div>

<?= view('pemeriksa/_messages') ?>

<form action="<?= base_url('pemeriksa/tugas') ?>" method="get" class="review-filter">
    <input type="hidden" name="jenis" value="<?= esc($type) ?>">
    <input type="hidden" name="status" value="<?= esc($statusFilter) ?>">
    <?php if (!$isProdi): ?>
        <input type="hidden" name="org" value="<?= esc($orgFilter) ?>">
    <?php endif; ?>
    <input type="hidden" name="sort" value="<?= esc($sort) ?>">
    <input type="hidden" name="dir" value="<?= esc($dir) ?>">
    <input type="search" name="q" value="<?= esc($term) ?>" placeholder="Cari nomor, nama kegiatan, pemohon, atau organisasi...">
    <button type="submit" class="primary-button">Cari</button>
    <?php if ($hasActiveFilter): ?>
        <a href="<?= base_url('pemeriksa/tugas') ?>" class="secondary-button" style="text-decoration: none;">Reset</a>
    <?php endif; ?>
</form>

<div class="account-table-card">
    <div class="table-heading">
        <h2>Tugas Menunggu</h2>
        <span><?= count($tasks) ?> tugas</span>
    </div>
    <form action="<?= base_url('pemeriksa/tugas') ?>" method="get" id="inbox-col-filter-form">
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
                        <th>Pemohon</th>
                        <th>Jenis</th>
                        <th>Status</th>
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
                        <th></th>
                        <th>
                            <select name="jenis" class="col-filter-select" aria-label="Filter jenis tugas" onchange="this.form.submit()">
                                <option value="">Semua jenis</option>
                                <?php foreach ($allowedTypes as $key => $label): ?>
                                    <option value="<?= esc($key) ?>" <?= $type === $key ? 'selected' : '' ?>>
                                        <?= esc($label) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </th>
                        <th>
                            <select name="status" class="col-filter-select" aria-label="Filter status tugas" onchange="this.form.submit()">
                                <option value="">Semua status</option>
                                <?php foreach ($availableStatuses as $st): ?>
                                    <option value="<?= esc($st) ?>" <?= strcasecmp($statusFilter, $st) === 0 ? 'selected' : '' ?>>
                                        <?= esc($st) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </th>
                        <th></th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                <?php if (empty($tasks)): ?>
                    <tr>
                        <td colspan="8" style="text-align: center; padding: 24px; color: var(--text-muted);">
                            Tidak ada tugas yang cocok dengan filter atau pencarian ini.
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($tasks as $task): ?>
                        <tr>
                            <td><?= esc($task['reference']) ?></td>
                            <td>
                                <strong><?= esc($task['name']) ?></strong>
                                <?php if ($task['amount'] > 0): ?>
                                    <div class="review-hint">Rp <?= number_format((float) $task['amount'], 0, ',', '.') ?></div>
                                <?php endif; ?>
                            </td>
                            <td><?= esc($task['organization']) ?></td>
                            <td><?= esc($task['submitter']) ?></td>
                            <td><?= esc($task['label']) ?></td>
                            <td><span class="status-badge diproses"><?= esc($task['status']) ?></span></td>
                            <td><?= esc($task['date'] ?: '-') ?></td>
                            <td><a href="<?= esc($task['url']) ?>" class="table-action">Buka</a></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </form>
    <?php if (!empty($pager)): ?><div class="pagination-links"><?= $pager->links('tugas', 'si_kema') ?></div><?php endif; ?>
</div>

<?= $this->endSection() ?>

<?= $this->extend('layouts/main') ?>

<?= $this->section('title') ?>
Dashboard <?= esc(session()->get('nama_role') ?? 'Pemeriksa') ?>
<?= $this->endSection() ?>

<?= $this->section('content') ?>

<div class="page-heading">
    <h1>Dashboard <?= esc(session()->get('nama_role') ?? 'Pemeriksa') ?></h1>
    <p><?= esc($focus) ?></p>
</div>

<?= view('pemeriksa/_messages') ?>

<div class="stats-grid">
    <div class="stat-card">
        <strong class="stat-number"><?= (int) $stats['menunggu'] ?></strong>
        <span>Tugas Menunggu</span>
    </div>
    <div class="stat-card">
        <strong class="stat-number"><?= (int) $stats['disetujui'] ?></strong>
        <span>Disetujui</span>
    </div>
    <div class="stat-card">
        <strong class="stat-number orange"><?= (int) $stats['revisi'] ?></strong>
        <span>Diminta Revisi</span>
    </div>
    <div class="stat-card">
        <strong class="stat-number blue"><?= (int) $stats['ditolak'] ?></strong>
        <span>Ditolak</span>
    </div>
</div>

<?php $isProdi = ((int) ($roleId ?? session()->get('id_role')) === 2); ?>
<?php $isWarek = ((int) ($roleId ?? session()->get('id_role')) === 4); ?>

<?php if (!$isProdi && !$isWarek): ?>
<section class="reviewer-section">
    <div class="reviewer-section-heading">
        <div>
            <h2>Tugas Menunggu per Jenis</h2>
            <p>Pilih jenis tugas untuk membuka daftar pemeriksaan yang menjadi kewenangan Anda.</p>
        </div>
    </div>
    <div class="stats-grid">
        <?php foreach ([
            'proposal' => 'Proposal',
            'ruangan'  => 'Peminjaman Ruangan',
            'dana'     => 'Pengajuan Dana',
            'lpj'      => 'LPJ',
        ] as $type => $label): ?>
            <div class="stat-card">
                <strong class="stat-number"><?= (int) ($taskCounts[$type] ?? 0) ?></strong>
                <span><?= esc($label) ?></span>
                <a href="<?= base_url('pemeriksa/tugas?jenis=' . $type) ?>" class="table-action">Buka daftar →</a>
            </div>
        <?php endforeach; ?>
    </div>
</section>
<?php endif; ?>

<section class="reviewer-section">
    <div class="reviewer-section-heading">
        <div>
            <h2>Inbox Pemeriksaan</h2>
            <p><?= $isProdi
                ? 'Daftar proposal HIMA dan LPJ yang menunggu pemeriksaan Anda.'
                : 'Daftar proposal, peminjaman, pengajuan dana, dan LPJ sesuai kewenangan Anda.' ?></p>
        </div>
        <a href="<?= base_url('pemeriksa/tugas') ?>" class="secondary-button">Lihat Semua Tugas</a>
    </div>

    <div class="account-table-card">
        <?php if (empty($tasks)): ?>
            <p class="empty-state">Tidak ada tugas pemeriksaan yang menunggu saat ini.</p>
        <?php else: ?>
            <div class="table-wrapper">
                <table class="account-table">
                    <thead>
                        <tr>
                            <th>Nomor</th>
                            <th>Pengajuan</th>
                            <th>Organisasi</th>
                            <th>Jenis</th>
                            <th>Status</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($tasks as $task): ?>
                        <tr>
                            <td><?= esc($task['reference']) ?></td>
                            <td>
                                <strong><?= esc($task['name']) ?></strong>
                                <div class="review-hint"><?= esc($task['submitter']) ?></div>
                            </td>
                            <td><?= esc($task['organization']) ?></td>
                            <td><?= esc($task['label']) ?></td>
                            <td><span class="status-badge diproses"><?= esc($task['status']) ?></span></td>
                            <td><a href="<?= esc($task['url']) ?>" class="table-action">Periksa</a></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</section>

<div class="authority-notice">
    <span class="notice-icon">ⓘ</span>
    <div>
        <strong>Setiap keputusan tercatat</strong>
        <p>Keputusan, catatan pemeriksaan, penerusan tugas, dan dokumen resmi tersimpan di riwayat pengajuan.</p>
    </div>
</div>

<?= $this->endSection() ?>

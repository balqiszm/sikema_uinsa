<?= $this->extend('layouts/main') ?>

<?= $this->section('title') ?>
Pengajuan Saya
<?= $this->endSection() ?>

<?= $this->section('content') ?>

<div class="page-heading">
    <h1>Pengajuan Saya</h1>
    <p>Seluruh pengajuan proposal organisasi dan status terbarunya.</p>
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
            'draft'     => 'Draft',
            'diproses'  => 'Diproses',
            'revisi'    => 'Perlu Revisi',
            'disetujui' => 'Disetujui',
            'selesai'   => 'Selesai',
        ];
        foreach ($tabs as $key => $label):
            $url = base_url('pengaju/pengajuan' . ($key === 'semua' ? '' : '?status=' . $key));
        ?>
            <a href="<?= $url ?>" class="filter-tab <?= $statusFilter === $key ? 'active' : '' ?>">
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
            <h2>Daftar Proposal Kegiatan</h2>
            <span>
                Hanya menampilkan pengajuan milik <?= esc($pengaju['nama_organisasi'] ?? 'Organisasi') ?>
                (<?= count($pengajuan) ?> data)
            </span>
        </div>
    </div>

    <div class="table-wrapper">
        <table class="account-table">
            <thead>
                <tr>
                    <th>Kegiatan</th>
                    <th>Layanan</th>
                    <th>Tahap</th>
                    <th>Total RAB</th>
                    <th>Status</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($pengajuan)): ?>
                    <tr>
                        <td colspan="6" style="text-align: center; color: #7b8798;">
                            Belum ada pengajuan pada kategori ini. Klik "+ Ajukan Proposal" untuk memulai.
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($pengajuan as $item): ?>
                        <?php
                        $st = $item['display_status'];
                        $badgeClass = match ($st) {
                            'Draft'        => 'draft',
                            'Perlu Revisi' => 'revisi',
                            'Disetujui'    => 'disetujui',
                            'Selesai'      => 'selesai',
                            'Ditolak'      => 'ditolak',
                            default        => 'diproses',
                        };
                        ?>
                        <tr>
                            <td>
                                <strong><?= esc($item['nama_kegiatan']) ?></strong>
                                <div style="font-size: 9px; color: var(--text-muted); margin-top: 2px;">
                                    <?= esc($item['kode_pengajuan']) ?> · <?= esc($item['tanggal_kegiatan']) ?>
                                </div>
                            </td>
                            <td><?= esc($item['layanan_label']) ?></td>
                            <td><?= esc($item['tahap_saat_ini'] ?? '-') ?></td>
                            <td>Rp <?= number_format((float) ($item['total_anggaran'] ?? 0), 0, ',', '.') ?></td>
                            <td>
                                <span class="status-badge <?= $badgeClass ?>">
                                    <?= esc($st) ?>
                                </span>
                            </td>
                            <td>
                                <?php if ($st === 'Draft'): ?>
                                    <a href="<?= base_url('pengaju/kegiatan/edit/' . (int) $item['id_pengajuan']) ?>" class="table-action" style="text-decoration: none;">
                                        Lanjutkan
                                    </a>
                                <?php elseif ($st === 'Perlu Revisi'): ?>
                                    <a href="<?= base_url('pengaju/kegiatan/revisi/' . (int) $item['id_pengajuan']) ?>" class="table-action" style="text-decoration: none; border-color: #fca5a5; color: #b91c1c;">
                                        Revisi Pengajuan
                                    </a>
                                <?php else: ?>
                                    <a href="<?= base_url('pengaju/kegiatan/detail/' . (int) $item['id_pengajuan']) ?>" class="table-action" style="text-decoration: none;">
                                        Lihat detail
                                    </a>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php if ($statusFilter === 'draft' && !empty($pengajuan)): ?>
    <div class="info-banner" style="margin-top: 16px;">
        <div>
            <strong>Draft proposal tersimpan</strong>
            <p style="margin-top: 2px;">Pengajuan proposal belum dikirim. Kamu bisa melanjutkan dan mengubahnya kapan saja.</p>
        </div>
    </div>
<?php endif; ?>

<?= $this->endSection() ?>

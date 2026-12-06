<?= $this->extend('layouts/main') ?>

<?= $this->section('title') ?>
Notifikasi
<?= $this->endSection() ?>

<?= $this->section('content') ?>

<div class="page-heading">
    <h1>Notifikasi</h1>
    <p>Pembaruan status proposal, peminjaman ruangan, pencairan dana, dan verifikasi LPJ.</p>
</div>

<?php if (session()->has('error')): ?>
    <div class="alert-danger" style="margin: 0 0 16px;">
        <?= esc(session('error')) ?>
    </div>
<?php endif; ?>

<div class="account-table-card" style="padding: 18px;">
    <?php if (empty($notifikasi)): ?>
        <div style="text-align: center; padding: 32px 16px; color: var(--text-muted); font-size: 11px;">
            Belum ada notifikasi untuk akun Anda.
        </div>
    <?php else: ?>
        <div class="notif-list">
            <?php foreach ($notifikasi as $n): ?>
                <?php $isUnread = ($n['status_baca'] ?? '') === 'Belum Dibaca'; ?>
                <div class="notif-card <?= $isUnread ? 'unread' : '' ?>">
                    <div>
                        <div style="font-size: 11px; color: var(--text-main); font-weight: <?= $isUnread ? '600' : '500' ?>;">
                            <?= esc($n['pesan']) ?>
                        </div>
                        <div style="font-size: 9px; color: var(--text-muted); margin-top: 4px;">
                            <?= esc($n['waktu']) ?>
                            <?php if (!empty($n['nama_kegiatan'])): ?>
                                · <?= esc($n['kode_pengajuan']) ?> (<?= esc($n['nama_kegiatan']) ?>)
                            <?php elseif (!empty($n['nama_ruangan'])): ?>
                                · <?= esc($n['kode_peminjaman']) ?> (<?= esc($n['nama_ruangan']) ?>)
                            <?php endif; ?>
                        </div>
                    </div>
                    <a href="<?= base_url('pengaju/notifikasi/buka/' . (int) $n['id_notifikasi']) ?>" class="table-action" style="text-decoration: none; white-space: nowrap;">
                        Lihat →
                    </a>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
    <?php if (!empty($pager)): ?>
        <div class="pagination-links"><?= $pager->links('notifikasi', 'si_kema') ?></div>
    <?php endif; ?>
</div>

<?= $this->endSection() ?>

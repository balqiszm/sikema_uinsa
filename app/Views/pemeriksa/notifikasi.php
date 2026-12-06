<?= $this->extend('layouts/main') ?>

<?= $this->section('title') ?>
Notifikasi Pemeriksa
<?= $this->endSection() ?>

<?= $this->section('content') ?>

<div class="page-heading">
    <h1>Notifikasi</h1>
    <p>Pemberitahuan tugas baru dan hasil tindak lanjut pemeriksaan.</p>
</div>

<?= view('pemeriksa/_messages') ?>

<div class="reviewer-notifications">
    <?php if (empty($notifications)): ?>
        <div class="detail-card"><p class="empty-state">Belum ada notifikasi.</p></div>
    <?php else: ?>
        <?php foreach ($notifications as $notification): ?>
            <article class="reviewer-notification <?= $notification['status_baca'] === 'Belum Dibaca' ? 'unread' : '' ?>">
                <div>
                    <strong><?= esc($notification['pesan']) ?></strong>
                    <p class="review-hint"><?= esc($notification['waktu']) ?></p>
                </div>
                <a href="<?= base_url('pemeriksa/notifikasi/buka/' . (int) $notification['id_notifikasi']) ?>" class="table-action">
                    <?= $notification['status_baca'] === 'Belum Dibaca' ? 'Buka' : 'Lihat tugas' ?>
                </a>
            </article>
        <?php endforeach; ?>
    <?php endif; ?>
    <?php if (!empty($pager)): ?><div class="pagination-links"><?= $pager->links('notifikasi', 'si_kema') ?></div><?php endif; ?>
</div>

<?= $this->endSection() ?>

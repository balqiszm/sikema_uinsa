<?= $this->extend('layouts/main') ?>

<?= $this->section('title') ?>
Riwayat Pemeriksaan
<?= $this->endSection() ?>

<?= $this->section('content') ?>

<div class="page-heading">
    <h1>Riwayat Pemeriksaan</h1>
    <p>Keputusan dan catatan yang pernah Anda berikan.</p>
</div>

<?= view('pemeriksa/_messages') ?>

<div class="account-table-card">
    <div class="table-heading">
        <h2>Keputusan Tersimpan</h2>
        <span><?= count($history) ?> catatan terakhir</span>
    </div>
    <?php if (empty($history)): ?>
        <p class="empty-state">Belum ada keputusan pemeriksaan.</p>
    <?php else: ?>
        <div class="table-wrapper">
            <table class="account-table">
                <thead>
                    <tr>
                        <th>Nomor</th>
                        <th>Pengajuan</th>
                        <th>Organisasi</th>
                        <th>Objek</th>
                        <th>Keputusan</th>
                        <th>Catatan</th>
                        <th>Waktu</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($history as $item): ?>
                    <tr>
                        <td><?= esc($item['reference'] ?: '-') ?></td>
                        <td><?= esc($item['name'] ?: '-') ?></td>
                        <td><?= esc($item['nama_organisasi'] ?: '-') ?></td>
                        <td><?= esc($item['objek_pemeriksaan']) ?></td>
                        <td><?= esc($item['keputusan']) ?></td>
                        <td><?= esc($item['catatan_revisi'] ?: '-') ?></td>
                        <td><?= esc($item['waktu_keputusan']) ?></td>
                        <td><a href="<?= esc($item['url']) ?>" class="table-action">Detail</a></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<?= $this->endSection() ?>

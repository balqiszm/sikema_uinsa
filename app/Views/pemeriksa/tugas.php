<?= $this->extend('layouts/main') ?>

<?= $this->section('title') ?>
Inbox Pemeriksaan
<?= $this->endSection() ?>

<?= $this->section('content') ?>

<div class="page-heading">
    <h1>Inbox Pemeriksaan</h1>
    <p>Tugas yang menunggu pemeriksaan berdasarkan peran dan jalur organisasi.</p>
</div>

<?= view('pemeriksa/_messages') ?>

<form action="<?= base_url('pemeriksa/tugas') ?>" method="get" class="review-filter">
    <input type="search" name="q" value="<?= esc($term) ?>" placeholder="Cari nomor, kegiatan, atau organisasi">
    <select name="jenis" aria-label="Filter jenis pengajuan">
        <option value="" <?= $type === '' ? 'selected' : '' ?>>Semua jenis tugas</option>
        <option value="proposal" <?= $type === 'proposal' ? 'selected' : '' ?>>Proposal</option>
        <option value="ruangan" <?= $type === 'ruangan' ? 'selected' : '' ?>>Peminjaman Ruangan</option>
        <option value="dana" <?= $type === 'dana' ? 'selected' : '' ?>>Pengajuan Dana</option>
        <option value="lpj" <?= $type === 'lpj' ? 'selected' : '' ?>>LPJ</option>
    </select>
    <button type="submit" class="primary-button">Terapkan</button>
</form>

<div class="account-table-card">
    <div class="table-heading">
        <h2>Tugas Menunggu</h2>
        <span><?= count($tasks) ?> tugas</span>
    </div>
    <?php if (empty($tasks)): ?>
        <p class="empty-state">Tidak ada tugas yang cocok dengan pencarian ini.</p>
    <?php else: ?>
        <div class="table-wrapper">
            <table class="account-table">
                <thead>
                    <tr>
                        <th>Nomor</th>
                        <th>Pengajuan</th>
                        <th>Organisasi</th>
                        <th>Pemohon</th>
                        <th>Jenis</th>
                        <th>Status</th>
                        <th>Waktu</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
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
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<?= $this->endSection() ?>

<?= $this->extend('layouts/main') ?>

<?= $this->section('title') ?>
SK, Dana &amp; Pelaksanaan
<?= $this->endSection() ?>

<?= $this->section('content') ?>

<div class="page-heading">
    <h1>SK, Dana &amp; Pelaksanaan</h1>
    <p>Pantau pengajuan dana RAB, penerbitan SK/Nota Dinas, dan kesiapan tahap pelaksanaan kegiatan.</p>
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

<div class="account-table-card">
    <div class="table-heading">
        <div>
            <h2>Kegiatan Disetujui (<?= count($kegiatanList) ?>)</h2>
            <span>Pengajuan dana hanya tersedia setelah proposal kegiatan disetujui (BR-08).</span>
        </div>
    </div>

    <div class="table-wrapper">
        <table class="account-table">
            <thead>
                <tr>
                    <th>Kegiatan</th>
                    <th>Total RAB</th>
                    <th>Status Dana</th>
                    <th>SK / Nota Dinas</th>
                    <th>Tahap</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($kegiatanList)): ?>
                    <tr>
                        <td colspan="6" style="text-align: center; color: #7b8798;">
                            Belum ada proposal kegiatan yang disetujui.
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($kegiatanList as $k): ?>
                        <?php
                        $pid   = (int) $k['id_pengajuan'];
                        $dana  = $danaByPengajuan[$pid] ?? null;
                        $sk    = $skByPengajuan[$pid] ?? null;
                        $nodin = $nodinByPengajuan[$pid] ?? null;
                        ?>
                        <tr>
                            <td>
                                <strong><?= esc($k['nama_kegiatan']) ?></strong>
                                <div style="font-size: 9px; color: var(--text-muted); margin-top: 2px;">
                                    <?= esc($k['kode_pengajuan']) ?> · <?= esc($k['tanggal_kegiatan']) ?>
                                </div>
                            </td>
                            <td>Rp <?= number_format((float) ($k['total_anggaran'] ?? 0), 0, ',', '.') ?></td>
                            <td>
                                <?php if ($dana): ?>
                                    <span class="status-badge <?= $dana['status_pencairan'] === 'Cair' ? 'disetujui' : 'diproses' ?>">
                                        <?= esc($dana['status_pemeriksaan']) ?> / <?= esc($dana['status_pencairan']) ?>
                                    </span>
                                <?php else: ?>
                                    <span class="status-badge draft">Belum Diajukan</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if ($sk): ?>
                                    <span class="status-badge disetujui">SK Terbit</span>
                                <?php elseif ($nodin): ?>
                                    <span class="status-badge disetujui">Nodin Terbit</span>
                                <?php else: ?>
                                    <span style="font-size: 10px; color: var(--text-muted);">Belum Terbit</span>
                                <?php endif; ?>
                            </td>
                            <td><?= esc($k['tahap_saat_ini'] ?? '-') ?></td>
                            <td>
                                <?php if (!$dana): ?>
                                    <a href="<?= base_url('pengaju/sk-dana/ajukan/' . $pid) ?>" class="table-action" style="text-decoration: none;">
                                        Ajukan Dana
                                    </a>
                                <?php else: ?>
                                    <a href="<?= base_url('pengaju/sk-dana/status/' . $pid) ?>" class="table-action" style="text-decoration: none;">
                                        Lihat Status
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

<?= $this->endSection() ?>

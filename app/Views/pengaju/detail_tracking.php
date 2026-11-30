<?= $this->extend('layouts/main') ?>

<?= $this->section('title') ?>
Detail &amp; Tracking Pengajuan
<?= $this->endSection() ?>

<?= $this->section('content') ?>

<?php
$st         = $pengajuan['status_pengajuan'];
$tahap      = (string) ($pengajuan['tahap_saat_ini'] ?? '');
$jenisOrg   = (string) ($pengaju['jenis_organisasi'] ?? '');
$isHima     = $jenisOrg === 'HIMA';
$isUniv     = in_array($jenisOrg, ['UKM Universitas', 'DEMA Universitas'], true);
$isSelesai  = ($st === 'Selesai') || ($tahap === 'Selesai') || ($lpj && $lpj['status_verifikasi'] === 'Disetujui');

$badgeClass = match (true) {
    $isSelesai             => 'selesai',
    $st === 'Draft'        => 'draft',
    $st === 'Perlu Revisi' => 'revisi',
    $st === 'Disetujui'    => 'disetujui',
    $st === 'Ditolak'      => 'ditolak',
    default                => 'diproses',
};

// Hitung progress 6 tahap (Diajukan -> Prodi -> Fakultas/WR -> Dana -> Pelaksanaan -> LPJ)
$step2Label = $isHima ? 'Prodi' : 'Verif. Awal';
$step3Label = $isUniv ? 'Wakil Rektor' : 'Fakultas';

$currentStage = 1;
if ($isSelesai) {
    $currentStage = 7;
} elseif ($lpj !== null || $tahap === 'LPJ') {
    $currentStage = 6;
} elseif ($tahap === 'Pelaksanaan') {
    $currentStage = 5;
} elseif ($dana !== null || $st === 'Disetujui') {
    $currentStage = 4;
} elseif (stripos($tahap, 'Fakultas') !== false || stripos($tahap, 'Wakil Rektor') !== false) {
    $currentStage = 3;
} elseif (stripos($tahap, 'Prodi') !== false) {
    $currentStage = 2;
}
?>

<div class="page-heading">
    <h1>Detail &amp; Tracking Pengajuan</h1>
    <p>Pantau tahapan, catatan pemeriksa, dan riwayat pengajuan kegiatan.</p>
</div>

<?php if (session()->has('error')): ?>
    <div class="alert-danger" style="margin: 0 0 16px;"><?= esc(session('error')) ?></div>
<?php endif; ?>

<?php if (session()->has('success')): ?>
    <div class="alert-success"><?= esc(session('success')) ?></div>
<?php endif; ?>

<div class="proposal-card">
    <div style="display: flex; justify-content: space-between; align-items: flex-start; gap: 12px; flex-wrap: wrap;">
        <div>
            <h2 style="color: var(--green-dark); font-size: 16px; font-weight: 800;">
                <?= esc($pengajuan['nama_kegiatan']) ?>
            </h2>
            <p style="font-size: 10px; color: var(--text-muted); margin-top: 3px;">
                <?= esc($pengaju['nama_organisasi'] ?? '-') ?> · <?= esc($pengajuan['kode_pengajuan']) ?>
            </p>
        </div>

        <span class="status-badge <?= $badgeClass ?>">
            <?= esc($isSelesai ? 'Selesai' : $st) ?>
        </span>
    </div>

    <!-- Horizontal 6-stage tracking -->
    <div class="tracking-bar">
        <?php
        $stages = [
            1 => 'Diajukan',
            2 => $step2Label,
            3 => $step3Label,
            4 => 'Dana',
            5 => 'Pelaksanaan',
            6 => 'LPJ',
        ];
        foreach ($stages as $num => $lbl):
            $nodeClass = '';
            $dotText   = (string) $num;
            if ($num < $currentStage) {
                $nodeClass = 'done';
                $dotText   = '✓';
            } elseif ($num === $currentStage) {
                if ($st === 'Perlu Revisi') {
                    $nodeClass = 'revisi';
                    $dotText   = '!';
                } else {
                    $nodeClass = 'active';
                }
            }
        ?>
            <div class="track-node <?= $nodeClass ?>">
                <span class="track-dot"><?= $dotText ?></span>
                <span><?= esc($lbl) ?></span>
            </div>
        <?php endforeach; ?>
    </div>

    <!-- Banner Status & Aksi -->
    <?php if ($st === 'Perlu Revisi'): ?>
        <div class="danger-banner">
            <div>
                <strong>
                    Catatan revisi dari <?= esc($latestKeputusan['role_pemeriksa'] ?? $tahap) ?>
                    <?php if (!empty($latestKeputusan['waktu_keputusan'])): ?>
                        (<?= esc($latestKeputusan['waktu_keputusan']) ?>)
                    <?php endif; ?>
                </strong>
                <p style="margin-top: 4px;">
                    <?= esc($latestKeputusan['catatan_revisi'] ?? 'Pemeriksa meminta revisi proposal/dokumen. Silakan perbaiki dan ajukan kembali.') ?>
                </p>
            </div>
            <a href="<?= base_url('pengaju/kegiatan/revisi/' . (int) $pengajuan['id_pengajuan']) ?>" class="primary-button" style="text-decoration: none; white-space: nowrap;">
                Revisi Pengajuan →
            </a>
        </div>
    <?php elseif ($st === 'Ditolak'): ?>
        <div class="danger-banner">
            <div>
                <strong>Proposal Ditolak</strong>
                <p style="margin-top: 4px;">
                    <?= esc($latestKeputusan['catatan_revisi'] ?? 'Pengajuan tidak disetujui oleh pemeriksa.') ?>
                </p>
            </div>
        </div>
    <?php elseif ($isSelesai): ?>
        <div class="alert-success" style="display: flex; justify-content: space-between; align-items: center; gap: 12px;">
            <div>
                <strong>Kegiatan Selesai</strong>
                <p style="margin-top: 2px; font-size: 10px;">Seluruh proses pengajuan hingga LPJ telah disetujui dan diarsipkan.</p>
            </div>
            <a href="<?= base_url('pengaju/lpj/selesai/' . (int) $pengajuan['id_pengajuan']) ?>" class="secondary-button">
                Lihat Ringkasan Selesai
            </a>
        </div>
    <?php elseif ($st === 'Disetujui'): ?>
        <div class="alert-success" style="display: flex; justify-content: space-between; align-items: center; gap: 12px; flex-wrap: wrap;">
            <div>
                <strong>Proposal telah disetujui</strong>
                <p style="margin-top: 2px; font-size: 10px;">
                    Layanan pengajuan dana kini terbuka. Pantau juga SK, Nota Dinas, dan Pelaksanaan.
                </p>
            </div>
            <div style="display: flex; gap: 8px;">
                <?php if (!$dana): ?>
                    <a href="<?= base_url('pengaju/sk-dana/ajukan/' . (int) $pengajuan['id_pengajuan']) ?>" class="primary-button" style="text-decoration: none;">
                        Lanjut Pengajuan Dana →
                    </a>
                <?php else: ?>
                    <a href="<?= base_url('pengaju/sk-dana/status/' . (int) $pengajuan['id_pengajuan']) ?>" class="primary-button" style="text-decoration: none;">
                        Lihat Status Dana &amp; SK →
                    </a>
                <?php endif; ?>
            </div>
        </div>
    <?php elseif ($st === 'Draft'): ?>
        <div class="warning-banner">
            <div>
                <strong>Pengajuan masih berstatus Draft</strong>
                <p style="margin-top: 4px;">Lengkapi seluruh langkah wizard lalu tekan Submit Pengajuan.</p>
            </div>
            <a href="<?= base_url('pengaju/kegiatan/edit/' . (int) $pengajuan['id_pengajuan']) ?>" class="primary-button" style="text-decoration: none;">
                Lanjutkan Draft →
            </a>
        </div>
    <?php else: ?>
        <div class="info-banner">
            <div>
                <strong>Sedang diperiksa <?= esc($tahap ?: 'Pemeriksa') ?></strong>
                <p style="margin-top: 4px;">Kamu akan menerima notifikasi saat ada keputusan. Jalur: <?= esc(implode(' → ', array_column($jalurPemeriksa, 'peran'))) ?>.</p>
            </div>
        </div>
    <?php endif; ?>
</div>

<div class="detail-grid-2">
    <div class="detail-card">
        <h3>Informasi Kegiatan</h3>
        <dl class="detail-kv">
            <dt>Tanggal</dt>
            <dd><?= esc($pengajuan['tanggal_kegiatan']) ?></dd>

            <dt>Lokasi</dt>
            <dd><?= esc($pengajuan['lokasi_kegiatan'] ?: '-') ?></dd>

            <dt>Anggaran (RAB)</dt>
            <dd>Rp <?= number_format((float) ($rab['total_anggaran'] ?? 0), 0, ',', '.') ?></dd>

            <dt>Pemeriksa</dt>
            <dd><?= esc(!empty($jalurPemeriksa) ? implode(' → ', array_column($jalurPemeriksa, 'peran')) : '-') ?></dd>

            <dt>Diajukan</dt>
            <dd><?= esc($pengajuan['waktu_submit'] ?? $pengajuan['created_at']) ?></dd>

            <dt>Proposal</dt>
            <dd>
                <?php if ($proposal): ?>
                    <div style="display: flex; gap: 8px; flex-wrap: wrap; align-items: center;">
                        <a href="<?= base_url('pengaju/berkas/proposal/' . (int) $proposal['id_proposal']) ?>?mode=preview" target="_blank" rel="noopener" class="table-action" style="text-decoration: none;">
                            Lihat (v<?= (int) $proposal['versi_revisi'] ?>)
                        </a>
                        <a href="<?= base_url('pengaju/berkas/proposal/' . (int) $proposal['id_proposal']) ?>" style="color: var(--green-dark); font-weight: 700;">
                            Unduh Proposal
                        </a>
                    </div>
                <?php else: ?>
                    -
                <?php endif; ?>
            </dd>

            <dt>Ruangan</dt>
            <dd>
                <?php if ($ruangan): ?>
                    <a href="<?= base_url('pengaju/peminjaman/detail/' . (int) $ruangan['id_peminjaman']) ?>" style="color: var(--green-dark); font-weight: 700;">
                        <?= esc($ruangan['nama_ruangan']) ?> (<?= esc($ruangan['status_peminjaman']) ?>)
                    </a>
                <?php else: ?>
                    Tidak ada peminjaman ruangan terkait
                <?php endif; ?>
            </dd>
        </dl>

        <?php if (!empty($pendukung)): ?>
            <div style="margin-top: 12px; padding-top: 10px; border-top: 1px solid var(--border);">
                <strong style="font-size: 10px; color: var(--text-main);">Dokumen Pendukung:</strong>
                <div class="file-list">
                    <?php foreach ($pendukung as $dok): ?>
                        <div class="file-item">
                            <span><?= esc($dok['nama_file']) ?></span>
                            <div style="display: flex; gap: 6px;">
                                <a href="<?= base_url('pengaju/berkas/pendukung/' . (int) $dok['id_dokumen']) ?>?mode=preview" target="_blank" rel="noopener" class="table-action" style="text-decoration: none;">Lihat</a>
                                <a href="<?= base_url('pengaju/berkas/pendukung/' . (int) $dok['id_dokumen']) ?>" class="table-action" style="text-decoration: none;">Unduh</a>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endif; ?>
    </div>

    <div class="detail-card">
        <h3>Riwayat Status</h3>
        <?php if (empty($riwayat)): ?>
            <p style="font-size: 10px; color: var(--text-muted);">Belum ada riwayat status tercatat.</p>
        <?php else: ?>
            <div class="timeline-list">
                <?php foreach ($riwayat as $r): ?>
                    <div class="timeline-item">
                        <span class="timeline-time"><?= esc(date('d M H:i', strtotime((string) $r['waktu']))) ?></span>
                        <div>
                            <strong><?= esc($r['aksi']) ?></strong>
                            <p style="color: var(--text-muted); font-size: 9px; margin-top: 2px;">
                                <?= esc($r['tahap_proses']) ?> · <?= esc($r['status']) ?>
                                <?php if (!empty($r['nama_pelaku'])): ?>
                                    oleh <?= esc($r['nama_pelaku']) ?>
                                <?php endif; ?>
                            </p>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</div>

<div style="margin-top: 16px;">
    <a href="<?= base_url('pengaju/pengajuan') ?>" class="secondary-button">← Kembali ke Pengajuan Saya</a>
</div>

<?= $this->endSection() ?>

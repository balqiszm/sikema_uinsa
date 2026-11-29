<?= $this->extend('layouts/main') ?>

<?= $this->section('title') ?>
Detail Peminjaman Ruangan
<?= $this->endSection() ?>

<?= $this->section('content') ?>

<div class="page-heading">
    <h1>Detail Peminjaman Ruangan</h1>
    <p><?= esc($peminjaman['kode_peminjaman']) ?> — <?= esc($peminjaman['nama_ruangan'] ?? 'Ruangan') ?></p>
</div>

<?php if (session()->has('success')): ?>
    <div class="alert-success" style="margin: 0 0 16px;"><?= esc(session()->getFlashdata('success')) ?></div>
<?php endif; ?>

<?php
$st = $peminjaman['status_peminjaman'];
$badgeClass = match ($st) {
    'Disetujui'             => 'disetujui',
    'Perlu Revisi'          => 'revisi',
    'Ditolak', 'Dibatalkan' => 'ditolak',
    default                 => 'diproses',
};
?>

<?php if ($st === 'Perlu Revisi' && $keputusan): ?>
    <div class="warning-banner">
        <div>
            <strong>Permohonan Perlu Revisi</strong>
            <p style="margin-top: 4px;"><?= esc($keputusan['catatan_revisi'] ?: 'Periksa kembali jadwal atau keperluan peminjaman.') ?></p>
        </div>
    </div>
<?php elseif ($st === 'Ditolak' && $keputusan): ?>
    <div class="danger-banner">
        <div>
            <strong>Permohonan Ditolak</strong>
            <p style="margin-top: 4px;"><?= esc($keputusan['catatan_revisi'] ?: 'Permohonan peminjaman ruangan tidak disetujui.') ?></p>
        </div>
    </div>
<?php elseif ($st === 'Disetujui'): ?>
    <div class="info-banner">
        <div>
            <strong>Peminjaman Ruangan Disetujui</strong>
            <p style="margin-top: 2px;">Ruangan dapat digunakan sesuai jadwal yang tertera.</p>
        </div>
    </div>
<?php endif; ?>

<div class="detail-grid-2">
    <div class="detail-card">
        <h3>Informasi Peminjaman</h3>
        <dl class="detail-kv">
            <dt>Kode Peminjaman</dt>
            <dd><?= esc($peminjaman['kode_peminjaman']) ?></dd>

            <dt>Ruangan</dt>
            <dd><?= esc($peminjaman['nama_ruangan'] ?? '-') ?> (<?= esc($peminjaman['gedung_lokasi'] ?? '-') ?>)</dd>

            <dt>Kapasitas</dt>
            <dd><?= (int) ($peminjaman['kapasitas'] ?? 0) ?> orang (Peserta: <?= (int) ($peminjaman['jumlah_peserta'] ?? 0) ?>)</dd>

            <dt>Tanggal &amp; Jam</dt>
            <dd><?= esc($peminjaman['tanggal_pinjam']) ?> · <?= esc(substr((string) $peminjaman['waktu_mulai'], 0, 5)) ?> – <?= esc(substr((string) $peminjaman['waktu_selesai'], 0, 5)) ?> WIB</dd>

            <dt>Keperluan</dt>
            <dd><?= esc($peminjaman['keperluan']) ?></dd>

            <dt>Kegiatan Terkait</dt>
            <dd>
                <?php if (!empty($peminjaman['nama_kegiatan'])): ?>
                    <a href="<?= base_url('pengaju/kegiatan/detail/' . (int) $peminjaman['id_pengajuan']) ?>" style="color: var(--green-dark); font-weight: 600;">
                        <?= esc($peminjaman['nama_kegiatan']) ?> (<?= esc($peminjaman['kode_pengajuan']) ?>)
                    </a>
                <?php else: ?>
                    Tanpa proposal kegiatan
                <?php endif; ?>
            </dd>
        </dl>
    </div>

    <div class="detail-card">
        <h3>Status Pemeriksaan &amp; Nota Dinas</h3>
        <dl class="detail-kv">
            <dt>Status Peminjaman</dt>
            <dd><span class="status-badge <?= $badgeClass ?>"><?= esc($st) ?></span></dd>

            <dt>Ketersediaan</dt>
            <dd><?= esc($peminjaman['status_ketersediaan'] ?? 'Belum Dicek') ?></dd>

            <?php if ($keputusan): ?>
                <dt>Pemeriksa</dt>
                <dd><?= esc($keputusan['nama_pemeriksa'] ?? '-') ?> (<?= esc($keputusan['role_pemeriksa'] ?? '-') ?>)</dd>

                <dt>Waktu Keputusan</dt>
                <dd><?= esc($keputusan['waktu_keputusan'] ?? '-') ?></dd>
            <?php endif; ?>
        </dl>

        <div style="margin-top: 14px; padding-top: 12px; border-top: 1px solid var(--border);">
            <h4 style="font-size: 11px; margin-bottom: 8px;">Nota Dinas Peminjaman</h4>
            <?php if ($nodin): ?>
                <div class="file-item">
                    <div>
                        <strong><?= esc($nodin['nomor_dokumen']) ?></strong>
                        <div style="font-size: 9px; color: var(--text-muted);">
                            Diterbitkan <?= esc($nodin['tanggal_terbit']) ?> oleh <?= esc($nodin['nama_penerbit'] ?? $nodin['role_penerbit'] ?? 'Fakultas/Akademik') ?>
                        </div>
                    </div>
                    <?php if (!empty($nodin['file_dokumen'])): ?>
                        <a href="<?= base_url('pengaju/berkas/nodin-sk/' . (int) $nodin['id_dokumen_admin']) ?>" class="table-action" style="text-decoration: none;">
                            Unduh PDF
                        </a>
                    <?php endif; ?>
                </div>
            <?php else: ?>
                <p style="font-size: 10px; color: var(--text-muted);">
                    Nota Dinas belum diterbitkan oleh Fakultas/Akademik.
                </p>
            <?php endif; ?>
        </div>
    </div>
</div>

<div class="form-actions" style="margin-top: 18px;">
    <?php if ($st === 'Perlu Revisi'): ?>
        <a href="<?= base_url('pengaju/peminjaman/revisi/' . (int) $peminjaman['id_peminjaman']) ?>" class="primary-button">Perbaiki &amp; Ajukan Kembali</a>
    <?php endif; ?>
    <a href="<?= base_url('pengaju/peminjaman') ?>" class="secondary-button">← Kembali ke Daftar Peminjaman</a>
</div>

<?= $this->endSection() ?>

<?= $this->extend('layouts/main') ?>

<?= $this->section('title') ?>
Status SK, Dana &amp; Pelaksanaan
<?= $this->endSection() ?>

<?= $this->section('content') ?>

<div class="page-heading">
    <h1>Status SK, Dana &amp; Pelaksanaan</h1>
    <p><?= esc($pengajuan['kode_pengajuan']) ?> — <?= esc($pengajuan['nama_kegiatan']) ?></p>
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

<?php if ($dana && $dana['status_pemeriksaan'] === 'Perlu Revisi'): ?>
    <div class="warning-banner">
        <div>
            <strong>Pengajuan Dana Perlu Revisi</strong>
            <p style="margin-top: 4px;"><?= esc($latestDecision['catatan_revisi'] ?? 'Periksa kembali nominal dan catatan pemeriksa.') ?></p>
        </div>
        <a href="<?= base_url('pengaju/sk-dana/revisi/' . (int) $pengajuan['id_pengajuan']) ?>" class="primary-button">Perbaiki &amp; Ajukan Kembali</a>
    </div>
<?php endif; ?>

<div class="detail-grid-2">
    <div class="detail-card">
        <h3>Status Pengajuan Dana (RAB)</h3>
        <?php if ($dana): ?>
            <dl class="detail-kv">
                <dt>Nominal Diajukan</dt>
                <dd>Rp <?= number_format((float) $dana['nominal'], 0, ',', '.') ?></dd>

                <dt>Pemeriksa RAB</dt>
                <dd><?= esc($pemeriksaRab) ?></dd>

                <dt>Status Pemeriksaan</dt>
                <dd>
                    <span class="status-badge <?= $dana['status_pemeriksaan'] === 'Disetujui' ? 'disetujui' : ($dana['status_pemeriksaan'] === 'Perlu Revisi' ? 'revisi' : 'diproses') ?>">
                        <?= esc($dana['status_pemeriksaan']) ?>
                    </span>
                </dd>

                <dt>Status Pencairan</dt>
                <dd>
                    <span class="status-badge <?= $dana['status_pencairan'] === 'Cair' ? 'disetujui' : 'diproses' ?>">
                        <?= esc($dana['status_pencairan']) ?>
                    </span>
                </dd>
                <?php if ($latestDecision): ?>
                    <dt>Catatan Pemeriksa</dt>
                    <dd><?= esc($latestDecision['catatan_revisi'] ?: 'Tidak ada catatan.') ?></dd>
                <?php endif; ?>
            </dl>
        <?php else: ?>
            <p style="font-size: 10px; color: var(--text-muted); margin-bottom: 12px;">
                Pengajuan dana belum dikirim untuk kegiatan ini.
            </p>
            <a href="<?= base_url('pengaju/sk-dana/ajukan/' . (int) $pengajuan['id_pengajuan']) ?>" class="primary-button" style="text-decoration: none;">
                Ajukan Dana Sekarang
            </a>
        <?php endif; ?>
    </div>

    <div class="detail-card">
        <h3>SK Kegiatan &amp; Nota Dinas</h3>
        <dl class="detail-kv">
            <dt>Surat Keputusan (SK)</dt>
            <dd>
                <?php if ($sk): ?>
                    <strong><?= esc($sk['nomor_dokumen']) ?></strong> (<?= esc($sk['tanggal_terbit']) ?>)
                    <?php if (!empty($sk['file_dokumen'])): ?>
                        <div style="margin-top: 4px; display: flex; gap: 6px; flex-wrap: wrap;">
                            <a href="<?= base_url('pengaju/berkas/nodin-sk/' . (int) $sk['id_dokumen_admin']) ?>?mode=preview" target="_blank" rel="noopener" class="table-action" style="text-decoration: none;">Lihat SK</a>
                            <a href="<?= base_url('pengaju/berkas/nodin-sk/' . (int) $sk['id_dokumen_admin']) ?>" class="table-action" style="text-decoration: none;">Unduh SK</a>
                        </div>
                    <?php endif; ?>
                <?php else: ?>
                    <span style="color: var(--text-muted);">Belum diterbitkan</span>
                <?php endif; ?>
            </dd>

            <dt>Nota Dinas</dt>
            <dd>
                <?php if ($nodin): ?>
                    <strong><?= esc($nodin['nomor_dokumen']) ?></strong> (<?= esc($nodin['tanggal_terbit']) ?>)
                    <?php if (!empty($nodin['file_dokumen'])): ?>
                        <div style="margin-top: 4px; display: flex; gap: 6px; flex-wrap: wrap;">
                            <a href="<?= base_url('pengaju/berkas/nodin-sk/' . (int) $nodin['id_dokumen_admin']) ?>?mode=preview" target="_blank" rel="noopener" class="table-action" style="text-decoration: none;">Lihat Nota Dinas</a>
                            <a href="<?= base_url('pengaju/berkas/nodin-sk/' . (int) $nodin['id_dokumen_admin']) ?>" class="table-action" style="text-decoration: none;">Unduh Nota Dinas</a>
                        </div>
                    <?php endif; ?>
                <?php else: ?>
                    <span style="color: var(--text-muted);">Belum diterbitkan</span>
                <?php endif; ?>
            </dd>

            <dt>Tahap Kegiatan</dt>
            <dd><strong><?= esc($pengajuan['tahap_saat_ini'] ?? '-') ?></strong></dd>
        </dl>

        <?php
        $syaratTerpenuhi = ($sk !== null || $nodin !== null) || ($dana && $dana['status_pencairan'] === 'Cair');
        $sudahPelaksanaan = in_array($pengajuan['tahap_saat_ini'] ?? '', ['Pelaksanaan', 'LPJ', 'Selesai'], true);
        ?>
        <?php if ($pengajuan['status_pengajuan'] === 'Disetujui' && $syaratTerpenuhi && !$sudahPelaksanaan): ?>
            <form action="<?= base_url('pengaju/sk-dana/pelaksanaan/' . (int) $pengajuan['id_pengajuan']) ?>" method="post" style="margin-top: 14px;">
                <?= csrf_field() ?>
                <button type="submit" class="primary-button">Tandai Masuk Tahap Pelaksanaan →</button>
            </form>
        <?php elseif ($sudahPelaksanaan): ?>
            <div style="margin-top: 14px;">
                <a href="<?= base_url('pengaju/lpj/unggah/' . (int) $pengajuan['id_pengajuan']) ?>" class="primary-button" style="text-decoration: none;">
                    Lanjut ke Unggah LPJ →
                </a>
            </div>
        <?php endif; ?>
    </div>
</div>

<div class="form-actions" style="margin-top: 18px;">
    <a href="<?= base_url('pengaju/sk-dana') ?>" class="secondary-button">← Kembali ke Daftar SK &amp; Dana</a>
</div>

<?= $this->endSection() ?>

<?= $this->extend('layouts/main') ?>

<?= $this->section('title') ?>
Pengajuan Proposal Kegiatan — Review &amp; Submit
<?= $this->endSection() ?>

<?= $this->section('content') ?>

<div class="page-heading">
    <h1>Pengajuan Proposal Kegiatan</h1>
    <p>Langkah 4 dari 4 — Periksa kembali ringkasan pengajuan sebelum submit.</p>
</div>

<div class="stepper" aria-label="Tahapan Pengajuan">
    <div class="step-item done">
        <span class="step-number">✓</span>
        <div class="step-label">
            <strong>Info Kegiatan</strong>
            <small>Tersimpan</small>
        </div>
    </div>

    <div class="step-item done">
        <span class="step-number">✓</span>
        <div class="step-label">
            <strong>Dokumen</strong>
            <small>Tersimpan</small>
        </div>
    </div>

    <div class="step-item done">
        <span class="step-number">✓</span>
        <div class="step-label">
            <strong>Ruangan (opsional)</strong>
            <small>Tersimpan</small>
        </div>
    </div>

    <div class="step-item active">
        <span class="step-number">4</span>
        <div class="step-label">
            <strong>Review &amp; Submit</strong>
            <small>Konfirmasi akhir</small>
        </div>
    </div>
</div>

<?php if (session()->has('errors')): ?>
    <div class="alert-danger" style="margin: 0 0 16px;">
        <?php foreach (session('errors') as $err): ?>
            <p><?= esc($err) ?></p>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<div class="detail-grid-2">
    <div class="detail-card">
        <h3>Ringkasan Pengajuan</h3>
        <dl class="detail-kv">
            <dt>Nama kegiatan</dt>
            <dd><?= esc($pengajuan['nama_kegiatan']) ?></dd>

            <dt>Tanggal</dt>
            <dd><?= esc($pengajuan['tanggal_kegiatan']) ?></dd>

            <dt>Lokasi</dt>
            <dd><?= esc($pengajuan['lokasi_kegiatan'] ?: '-') ?></dd>

            <dt>Total RAB</dt>
            <dd>Rp <?= number_format((float) ($rab['total_anggaran'] ?? 0), 0, ',', '.') ?> (<?= count($rabItems) ?> item)</dd>

            <dt>Proposal</dt>
            <dd>
                <?php if ($proposal): ?>
                    <?= esc(basename((string) $proposal['file_proposal'])) ?>
                    <span class="status-badge disetujui" style="margin-left: 6px;">Siap</span>
                <?php else: ?>
                    <span class="status-badge revisi">Belum diunggah</span>
                <?php endif; ?>
            </dd>

            <dt>Dok. pendukung</dt>
            <dd>
                <?php if (!empty($pendukung)): ?>
                    <?= count($pendukung) ?> file (<?= esc(implode(', ', array_column($pendukung, 'nama_file'))) ?>)
                <?php else: ?>
                    Tidak ada
                <?php endif; ?>
            </dd>

            <dt>Ruangan</dt>
            <dd>
                <?php if ($ruangan): ?>
                    <?= esc($ruangan['nama_ruangan']) ?> · <?= esc($ruangan['tanggal_pinjam']) ?>
                    (<?= esc(substr($ruangan['waktu_mulai'], 0, 5)) ?>–<?= esc(substr($ruangan['waktu_selesai'], 0, 5)) ?>)
                    [<?= esc($ruangan['status_peminjaman']) ?>]
                <?php else: ?>
                    Tidak mengajukan peminjaman ruangan
                <?php endif; ?>
            </dd>
        </dl>
    </div>

    <div class="detail-card">
        <h3>Jalur Pemeriksa</h3>
        <div class="timeline-list">
            <div class="timeline-item">
                <span class="track-dot" style="background: var(--green-dark); color: #fff;">1</span>
                <div>
                    <strong><?= esc($pengaju['nama_organisasi'] ?? 'Organisasi Pengaju') ?></strong>
                    <p style="color: var(--text-muted); margin-top: 2px;">Pengaju (<?= esc($pengaju['jenis_organisasi'] ?? '-') ?>)</p>
                </div>
            </div>
            <?php foreach ($jalurPemeriksa as $idx => $step): ?>
                <div class="timeline-item">
                    <span class="track-dot" style="background: #dbeafe; color: #1e40af;"><?= $idx + 2 ?></span>
                    <div>
                        <strong><?= esc($step['peran']) ?></strong>
                        <p style="color: var(--text-muted); margin-top: 2px;"><?= esc($step['tahap']) ?> · <?= esc($step['keterangan']) ?></p>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</div>

<div class="proposal-card" style="margin-top: 16px;">
    <form action="<?= base_url('pengaju/kegiatan/submit/' . (int) $pengajuan['id_pengajuan']) ?>" method="post">
        <?= csrf_field() ?>
        <div class="proposal-actions" style="margin-top: 0; padding-top: 0; border-top: none;">
            <a href="<?= base_url('pengaju/kegiatan/ruangan/' . (int) $pengajuan['id_pengajuan']) ?>" class="secondary-button">
                ← Kembali
            </a>

            <div class="proposal-actions-right">
                <a href="<?= base_url('pengaju/pengajuan?status=draft') ?>" class="secondary-button">
                    Simpan Draft
                </a>
                <button type="submit" class="primary-button">
                    Submit Pengajuan →
                </button>
            </div>
        </div>
    </form>
</div>

<?= $this->endSection() ?>

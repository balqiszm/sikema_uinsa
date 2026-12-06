<?= $this->extend('layouts/main') ?>

<?= $this->section('title') ?>
Pemeriksaan Proposal
<?= $this->endSection() ?>

<?= $this->section('content') ?>

<?php
$statusClass = match ($pengajuan['status_pengajuan']) {
    'Disetujui' => 'disetujui',
    'Ditolak' => 'ditolak',
    'Perlu Revisi' => 'revisi',
    default => 'diproses',
};
$currentRoleId = (int) ($roleId ?? session()->get('id_role'));
$isProdi       = $currentRoleId === 2;
$isWarek       = $currentRoleId === 4;
$isRiwayat     = !empty($isRiwayatMode);
$showRabCard   = $currentRoleId !== 3 && $rab && (!empty($items) || (float) ($rab['total_anggaran'] ?? 0) > 0);
$hasNewerVersion = $isRiwayat
    && !empty($latestProposal)
    && !empty($proposal)
    && (int) $latestProposal['id_proposal'] !== (int) $proposal['id_proposal'];
?>

<div class="page-heading">
    <h1>Pemeriksaan Proposal</h1>
    <p><?= esc($pengajuan['kode_pengajuan']) ?> · <?= esc($pengajuan['nama_organisasi']) ?></p>
</div>

<?= view('pemeriksa/_messages') ?>

<?php if ($isRiwayat && !empty($riwayatDecision)): ?>
    <div class="info-banner" style="margin-bottom: 16px;">
        <div>
            <strong>Mode Riwayat Pemeriksaan (Baca-Saja)</strong>
            <p>
                Keputusan Anda: <strong><?= esc($riwayatDecision['keputusan']) ?></strong>
                · <?= esc($riwayatDecision['waktu_keputusan']) ?>
                <?php if (!empty($riwayatDecision['catatan_revisi'])): ?>
                    · Catatan: <?= esc($riwayatDecision['catatan_revisi']) ?>
                <?php endif; ?>
            </p>
            <?php if ($hasNewerVersion): ?>
                <p style="margin-top: 6px;">
                    Menampilkan Proposal versi <strong>v<?= (int) $proposal['versi_revisi'] ?></strong> saat keputusan dibuat.
                    Pengaju telah mengirim versi terbaru <strong>v<?= (int) $latestProposal['versi_revisi'] ?></strong>
                    (<?= esc($latestProposal['tanggal_unggah']) ?>) pada pengajuan aktif.
                </p>
            <?php endif; ?>
        </div>
    </div>
<?php endif; ?>

<div class="reviewer-summary">
    <div>
        <h2><?= esc($pengajuan['nama_kegiatan']) ?></h2>
        <p><?= esc($pengajuan['nama_pengaju']) ?> · <?= esc($pengajuan['jenis_organisasi']) ?></p>
        <p style="font-size: 10px; color: var(--text-muted);">Status kegiatan: <?= esc($pengajuan['tahap_saat_ini'] ?: '-') ?></p>
    </div>
    <span class="status-badge <?= $statusClass ?>"><?= esc($pengajuan['status_pengajuan']) ?></span>
</div>

<div class="<?= $showRabCard ? 'detail-grid-2' : '' ?>">
    <section class="detail-card">
        <h3>Informasi Kegiatan</h3>
        <dl class="detail-kv">
            <dt>Organisasi</dt>
            <dd><?= esc($pengajuan['nama_organisasi']) ?></dd>
            <dt>Unit Induk</dt>
            <dd><?= esc($pengajuan['prodi_fakultas_induk'] ?: '-') ?></dd>
            <dt>Tanggal</dt>
            <dd><?= esc($pengajuan['tanggal_kegiatan']) ?></dd>
            <dt>Lokasi</dt>
            <dd><?= esc($pengajuan['lokasi_kegiatan'] ?: '-') ?></dd>
            <dt>Tahap</dt>
            <dd><?= esc($pengajuan['tahap_saat_ini'] ?: '-') ?></dd>
            <dt>Dikirim</dt>
            <dd><?= esc($pengajuan['waktu_submit'] ?: $pengajuan['created_at']) ?></dd>
        </dl>
        <div class="review-copy">
            <h4>Deskripsi / Konsep</h4>
            <p><?= nl2br(esc($pengajuan['deskripsi_konsep'] ?: 'Belum diisi.')) ?></p>
        </div>
        <div class="review-files">
            <h4>Proposal dan Dokumen Pendukung</h4>
            <?php if ($proposal): ?>
                <div class="file-item">
                    <span>Proposal v<?= (int) $proposal['versi_revisi'] ?> · <?= esc($proposal['tanggal_unggah']) ?></span>
                    <div style="display: flex; gap: 6px;">
                        <a href="<?= base_url('pemeriksa/berkas/proposal/' . (int) $proposal['id_proposal']) ?>?mode=preview"
                           class="table-action js-doc-preview"
                           data-preview-url="<?= base_url('pemeriksa/berkas/proposal/' . (int) $proposal['id_proposal']) ?>?mode=preview"
                           data-download-url="<?= base_url('pemeriksa/berkas/proposal/' . (int) $proposal['id_proposal']) ?>"
                           data-doc-title="Proposal v<?= (int) $proposal['versi_revisi'] ?>"
                           data-doc-ext="pdf">Lihat</a>
                        <a href="<?= base_url('pemeriksa/berkas/proposal/' . (int) $proposal['id_proposal']) ?>" class="table-action">Unduh PDF</a>
                    </div>
                </div>
            <?php else: ?>
                <p class="empty-state">Belum ada file proposal.</p>
            <?php endif; ?>
            <?php foreach ($documents as $document): ?>
                <?php $docExt = strtolower(pathinfo((string) $document['nama_file'], PATHINFO_EXTENSION)); ?>
                <div class="file-item">
                    <span><?= esc($document['nama_file']) ?></span>
                    <div style="display: flex; gap: 6px;">
                        <a href="<?= base_url('pemeriksa/berkas/pendukung/' . (int) $document['id_dokumen']) ?>?mode=preview"
                           class="table-action js-doc-preview"
                           data-preview-url="<?= base_url('pemeriksa/berkas/pendukung/' . (int) $document['id_dokumen']) ?>?mode=preview"
                           data-download-url="<?= base_url('pemeriksa/berkas/pendukung/' . (int) $document['id_dokumen']) ?>"
                           data-doc-title="<?= esc($document['nama_file']) ?>"
                           data-doc-ext="<?= esc($docExt) ?>">Lihat</a>
                        <a href="<?= base_url('pemeriksa/berkas/pendukung/' . (int) $document['id_dokumen']) ?>" class="table-action">Unduh</a>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
        <?php if ($room): ?>
            <div class="review-files">
                <h4>Peminjaman Ruangan Terkait</h4>
                <?php if ($isProdi || $isWarek): ?>
                    <div class="file-item">
                        <span><?= esc($room['kode_peminjaman']) ?> · <?= esc($room['nama_ruangan'] ?: 'Ruangan') ?> · <?= esc($room['status_peminjaman']) ?></span>
                    </div>
                <?php else: ?>
                    <a href="<?= base_url('pemeriksa/ruangan/' . (int) $room['id_peminjaman']) ?>" class="file-item">
                        <?= esc($room['kode_peminjaman']) ?> · <?= esc($room['nama_ruangan'] ?: 'Ruangan') ?> · <?= esc($room['status_peminjaman']) ?>
                        <span class="table-action">Lihat</span>
                    </a>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </section>

    <?php if ($showRabCard): ?>
    <section class="detail-card">
        <h3>Rencana Anggaran Biaya</h3>
        <div class="review-total">
            <span>Total RAB</span>
            <strong>Rp <?= number_format((float) $rab['total_anggaran'], 0, ',', '.') ?></strong>
            <span class="status-badge <?= $rab['status_kesesuaian'] === 'Sesuai' ? 'disetujui' : 'diproses' ?>">
                <?= esc($rab['status_kesesuaian']) ?>
            </span>
        </div>
        <?php if (!empty($items)): ?>
            <div class="table-wrapper">
                <table class="account-table">
                    <thead>
                        <tr><th>Uraian</th><th>Jumlah</th><th>Harga Satuan</th><th>Subtotal</th></tr>
                    </thead>
                    <tbody>
                    <?php foreach ($items as $item): ?>
                        <tr>
                            <td><?= esc($item['uraian_item']) ?></td>
                            <td><?= (int) $item['jumlah'] ?></td>
                            <td>Rp <?= number_format((float) $item['harga_satuan'], 0, ',', '.') ?></td>
                            <td>Rp <?= number_format((float) $item['subtotal'], 0, ',', '.') ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php else: ?>
            <p class="empty-state">Belum ada rincian item RAB.</p>
        <?php endif; ?>
    </section>
    <?php endif; ?>
</div>

<?php if ($canReview): ?>
    <section class="detail-card review-action-card">
        <?= view('pemeriksa/_decision_form', [
            'actionUrl' => base_url('pemeriksa/proposal/' . (int) $pengajuan['id_pengajuan'] . '/keputusan'),
        ]) ?>
    </section>
<?php elseif (!$isRiwayat): ?>
    <div class="info-banner">
        <div>
            <strong>Proposal tidak sedang menunggu keputusan Anda.</strong>
            <p>Anda tetap dapat melihat riwayat pemeriksaan sesuai kewenangan.</p>
        </div>
    </div>
<?php endif; ?>

<?php if ($canIssueSk): ?>
    <section class="detail-card review-action-card">
        <h3>Penerbitan SK</h3>
        <p class="review-hint">Pemeriksa akhir yang berwenang dapat menerbitkan SK setelah proposal disetujui.</p>
        <form action="<?= base_url('pemeriksa/proposal/' . (int) $pengajuan['id_pengajuan'] . '/terbitkan-sk') ?>" method="post" enctype="multipart/form-data" class="review-form">
            <?= csrf_field() ?>
            <label for="nomor_dokumen">Nomor SK</label>
            <input id="nomor_dokumen" type="text" name="nomor_dokumen" value="<?= esc(old('nomor_dokumen')) ?>" maxlength="100" required>
            <label for="tanggal_terbit">Tanggal Terbit</label>
            <input id="tanggal_terbit" type="date" name="tanggal_terbit" value="<?= esc(old('tanggal_terbit', date('Y-m-d'))) ?>" required>
            <label for="file_dokumen">Lampiran PDF (opsional, maksimal 10 MB)</label>
            <input id="file_dokumen" type="file" name="file_dokumen" accept="application/pdf,.pdf">
            <div class="form-actions"><button type="submit" class="primary-button">Terbitkan SK</button></div>
        </form>
    </section>
<?php elseif ($sk): ?>
    <div class="info-banner">
        <div>
            <strong>SK telah diterbitkan</strong>
            <p>Nomor <?= esc($sk['nomor_dokumen']) ?> · <?= esc($sk['tanggal_terbit']) ?></p>
        </div>
        <?php if (!empty($sk['file_dokumen'])): ?>
            <div style="display: flex; gap: 8px;">
                <a href="<?= base_url('pemeriksa/berkas/nodin-sk/' . (int) $sk['id_dokumen_admin']) ?>?mode=preview"
                   class="secondary-button js-doc-preview"
                   data-preview-url="<?= base_url('pemeriksa/berkas/nodin-sk/' . (int) $sk['id_dokumen_admin']) ?>?mode=preview"
                   data-download-url="<?= base_url('pemeriksa/berkas/nodin-sk/' . (int) $sk['id_dokumen_admin']) ?>"
                   data-doc-title="SK <?= esc($sk['nomor_dokumen']) ?>"
                   data-doc-ext="pdf">Lihat</a>
                <a href="<?= base_url('pemeriksa/berkas/nodin-sk/' . (int) $sk['id_dokumen_admin']) ?>" class="secondary-button">Unduh PDF</a>
            </div>
        <?php endif; ?>
    </div>
<?php endif; ?>

<div class="detail-grid-2">
    <section class="detail-card">
        <h3>Riwayat Keputusan</h3>
        <?php if (empty($decisions)): ?>
            <p class="empty-state">Belum ada keputusan pemeriksa.</p>
        <?php else: ?>
            <div class="timeline-list">
                <?php foreach ($decisions as $decision): ?>
                    <div class="timeline-item">
                        <span class="timeline-time"><?= esc(date('d M H:i', strtotime((string) $decision['waktu_keputusan']))) ?></span>
                        <div>
                            <strong><?= esc($decision['role_pemeriksa'] ?: 'Pemeriksa') ?> · <?= esc($decision['keputusan']) ?></strong>
                            <p class="review-hint"><?= esc($decision['catatan_revisi'] ?: 'Tanpa catatan') ?></p>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>
    <section class="detail-card">
        <h3>Riwayat Pengajuan</h3>
        <?= view('pemeriksa/_history', ['history' => $history]) ?>
    </section>
</div>

<div class="form-actions"><a href="<?= esc($backUrl ?? base_url('pemeriksa/tugas')) ?>" class="secondary-button"><?= esc($backLabel ?? 'Kembali ke Inbox') ?></a></div>

<?= view('pemeriksa/_doc_preview_modal') ?>

<?= $this->endSection() ?>

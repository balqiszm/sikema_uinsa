<?= $this->extend('layouts/main') ?>

<?= $this->section('title') ?>
Preview Dokumen LPJ
<?= $this->endSection() ?>

<?= $this->section('content') ?>

<?php
$totalRab    = (float) ($rab['total_anggaran'] ?? 0);
$nominalCair = (float) ($dana['nominal'] ?? 0);
$totalReal   = (float) ($lpj['total_realisasi'] ?? 0);
$basisDana   = $nominalCair > 0 ? $nominalCair : $totalRab;
$sisaDana    = $basisDana - $totalReal;
?>

<style>
@media print {
    .sidebar, .topbar, .no-print { display: none !important; }
    .main-area { margin-left: 0 !important; padding: 0 !important; }
    .lpj-paper { box-shadow: none !important; border: none !important; padding: 0 !important; }
}
.lpj-paper {
    background: #fff;
    border: 1px solid var(--border);
    border-radius: 12px;
    padding: 32px;
    max-width: 860px;
    margin: 0 auto;
    color: #1f2937;
    line-height: 1.55;
}
.lpj-paper h2 { font-size: 16px; margin-bottom: 4px; color: #064e3b; }
.lpj-paper h3 { font-size: 13px; margin: 18px 0 8px; padding-bottom: 4px; border-bottom: 1px solid #d1d5db; color: #064e3b; }
.lpj-paper table { width: 100%; border-collapse: collapse; font-size: 11px; margin-top: 8px; }
.lpj-paper th, .lpj-paper td { border: 1px solid #d1d5db; padding: 6px 8px; text-align: left; }
.lpj-paper th { background: #f1f7f3; font-weight: 600; }
</style>

<div class="page-heading no-print">
    <div style="display: flex; justify-content: space-between; align-items: center; gap: 12px; flex-wrap: wrap;">
        <div>
            <a href="<?= esc($backUrl) ?>" class="back-link">&larr; Kembali</a>
            <h1>Preview Dokumen LPJ</h1>
        </div>
        <div style="display: flex; gap: 8px;">
            <button type="button" onclick="window.print()" class="secondary-button">🖨 Cetak / Save PDF</button>
            <a href="<?= esc($downloadUrl) ?>" class="primary-button">↓ Unduh PDF LPJ</a>
        </div>
    </div>
</div>

<div class="lpj-paper">
    <div style="display: flex; align-items: center; justify-content: center; gap: 16px; border-bottom: 2px solid #064e3b; padding-bottom: 14px; margin-bottom: 18px;">
        <img src="<?= base_url('assets/img/logo-si-kema.png') ?>?v=<?= @filemtime(FCPATH . 'assets/img/logo-si-kema.png') ?: '1' ?>" alt="Logo SI-KEMA UINSA" style="width: 56px; height: 56px; object-fit: contain; flex-shrink: 0;">
        <div style="text-align: center;">
            <div style="font-size: 11px; font-weight: 600; letter-spacing: 0.5px;">UNIVERSITAS ISLAM NEGERI SUNAN AMPEL SURABAYA</div>
            <h2>LAPORAN PERTANGGUNGJAWABAN (LPJ) KEGIATAN</h2>
            <div style="font-size: 13px; font-weight: 600;"><?= esc($pengajuan['nama_kegiatan']) ?></div>
            <div style="font-size: 11px; color: #4b5563;">
                <?= esc($pengajuan['nama_organisasi']) ?> · <?= esc($pengajuan['kode_pengajuan']) ?> · Versi <?= (int) $lpj['versi_revisi'] ?> (<?= esc($lpj['status_verifikasi']) ?>)
            </div>
        </div>
    </div>

    <h3>I. Identitas &amp; Dasar Pelaksanaan</h3>
    <table>
        <tbody>
            <tr><th style="width: 32%;">Nama Kegiatan</th><td><?= esc($pengajuan['nama_kegiatan']) ?></td></tr>
            <tr><th>Penyelenggara</th><td><?= esc($pengajuan['nama_organisasi']) ?> (<?= esc($pengajuan['jenis_organisasi']) ?>)</td></tr>
            <tr><th>Tanggal Pelaksanaan</th><td><?= esc($lpj['tanggal_pelaksanaan'] ?: $pengajuan['tanggal_kegiatan']) ?></td></tr>
            <tr><th>Tempat / Lokasi</th><td><?= esc($lpj['lokasi_pelaksanaan'] ?: ($pengajuan['lokasi_kegiatan'] ?: '-')) ?></td></tr>
            <tr><th>Jumlah Peserta Hadir</th><td><?= esc($lpj['jumlah_peserta_hadir'] ?? '-') ?> orang (Rencana: - orang)</td></tr>
            <tr><th>Ketua Pelaksana / Bendahara</th><td><?= esc($lpj['ketua_pelaksana'] ?: $pengajuan['nama_pengaju']) ?> / <?= esc($lpj['bendahara'] ?: '-') ?></td></tr>
            <tr><th>Nomor SK Kegiatan</th><td><?= esc($sk['nomor_dokumen'] ?? '-') ?></td></tr>
            <tr><th>Nomor Nota Dinas Ruangan</th><td><?= esc($nodin['nomor_dokumen'] ?? '-') ?></td></tr>
            <tr><th>Verifikator LPJ</th><td><?= esc($verifikator['label'] ?? '-') ?></td></tr>
        </tbody>
    </table>

    <h3>II. Pelaksanaan, Capaian &amp; Evaluasi</h3>
    <p style="font-size: 11px; margin-top: 6px;"><strong>Ringkasan Pelaksanaan &amp; Capaian:</strong><br><?= nl2br(esc($lpj['ringkasan_pelaksanaan'] ?: ($pengajuan['deskripsi_konsep'] ?? '-'))) ?></p>
    <?php if (!empty($lpj['realisasi_susunan_acara'])): ?>
        <p style="font-size: 11px; margin-top: 8px;"><strong>Realisasi Susunan Acara:</strong><br><?= nl2br(esc($lpj['realisasi_susunan_acara'])) ?></p>
    <?php endif; ?>
    <?php if (!empty($lpj['kendala_evaluasi'])): ?>
        <p style="font-size: 11px; margin-top: 8px;"><strong>Kendala &amp; Evaluasi:</strong><br><?= nl2br(esc($lpj['kendala_evaluasi'])) ?></p>
    <?php endif; ?>

    <h3>III. Laporan Keuangan (RAB vs Realisasi)</h3>
    <table>
        <tbody>
            <tr><th style="width: 32%;">Dana Disetujui (RAB)</th><td>Rp <?= number_format($totalRab, 0, ',', '.') ?></td></tr>
            <tr><th>Nominal Dana Cair</th><td>Rp <?= number_format($nominalCair, 0, ',', '.') ?><?= !empty($dana['tanggal_pencairan']) ? ' (Tgl: ' . esc($dana['tanggal_pencairan']) . ')' : '' ?></td></tr>
            <tr><th>Total Realisasi Pengeluaran</th><td><strong>Rp <?= number_format($totalReal, 0, ',', '.') ?></strong></td></tr>
            <tr><th>Sisa / Selisih Dana</th><td><strong>Rp <?= number_format($sisaDana, 0, ',', '.') ?></strong></td></tr>
        </tbody>
    </table>

    <?php if (!empty($realisasiItems)): ?>
        <table>
            <thead>
                <tr>
                    <th style="width: 36px;">No</th>
                    <th>Uraian Pengeluaran</th>
                    <th>Anggaran RAB</th>
                    <th>Realisasi</th>
                    <th>Selisih</th>
                    <th>Keterangan / Nota</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($realisasiItems as $idx => $ri): ?>
                    <tr>
                        <td><?= $idx + 1 ?></td>
                        <td><?= esc($ri['uraian_pengeluaran']) ?></td>
                        <td>Rp <?= number_format((float) $ri['anggaran_rab'], 0, ',', '.') ?></td>
                        <td>Rp <?= number_format((float) $ri['realisasi_biaya'], 0, ',', '.') ?></td>
                        <td>Rp <?= number_format((float) $ri['anggaran_rab'] - (float) $ri['realisasi_biaya'], 0, ',', '.') ?></td>
                        <td><?= esc($ri['keterangan'] ?: '-') ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>

    <h3>IV. Lampiran &amp; Penutup</h3>
    <?php if (empty($pendukung)): ?>
        <p style="font-size: 11px; color: #6b7280;">Tidak ada lampiran tambahan.</p>
    <?php else: ?>
        <ol style="font-size: 11px; padding-left: 18px;">
            <?php foreach ($pendukung as $pd): ?>
                <li><?= esc($pd['nama_file']) ?> (<?= number_format((float) $pd['ukuran_kb'], 1) ?> KB)</li>
            <?php endforeach; ?>
        </ol>
    <?php endif; ?>
    <?php if (!empty($lpj['catatan_penutup'])): ?>
        <p style="font-size: 11px; margin-top: 8px;"><?= nl2br(esc($lpj['catatan_penutup'])) ?></p>
    <?php endif; ?>
</div>

<?= $this->endSection() ?>

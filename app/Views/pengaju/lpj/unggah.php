<?= $this->extend('layouts/main') ?>

<?= $this->section('title') ?>
<?= !empty($catatanRevisi) ? 'Perbaiki Revisi LPJ' : ($lpj && $lpj['status_verifikasi'] === 'Draft' ? 'Edit Draft LPJ' : 'Buat LPJ Kegiatan') ?>
<?= $this->endSection() ?>

<?= $this->section('content') ?>

<?php
$totalRab    = (float) ($rab['total_anggaran'] ?? 0);
$nominalCair = (float) ($dana['nominal'] ?? 0);
$basisDana   = $nominalCair > 0 ? $nominalCair : $totalRab;
?>

<div class="page-heading">
    <a href="<?= base_url('pengaju/lpj') ?>" class="back-link">&larr; Kembali ke Daftar LPJ</a>
    <h1><?= !empty($catatanRevisi) ? 'Perbaiki Revisi LPJ' : ($lpj && $lpj['status_verifikasi'] === 'Draft' ? 'Edit Draft LPJ Kegiatan' : 'Buat Laporan Pertanggungjawaban (LPJ)') ?></h1>
    <p><?= esc($pengajuan['kode_pengajuan']) ?> — <?= esc($pengajuan['nama_kegiatan']) ?></p>
</div>

<?php if (session()->has('success')): ?>
    <div class="alert-success"><?= esc(session('success')) ?></div>
<?php endif; ?>

<?php if (session()->has('error')): ?>
    <div class="alert-danger"><?= esc(session('error')) ?></div>
<?php endif; ?>

<?php if (session()->has('errors')): ?>
    <div class="alert-danger" style="margin: 0 0 16px;">
        <ul style="margin: 0; padding-left: 16px;">
            <?php foreach ((array) session('errors') as $err): ?>
                <li><?= esc($err) ?></li>
            <?php endforeach; ?>
        </ul>
    </div>
<?php endif; ?>

<?php if (!empty($catatanRevisi)): ?>
    <div class="warning-banner" style="margin-bottom: 18px;">
        <div>
            <strong>Catatan Revisi LPJ</strong>
            <p style="margin-top: 4px;"><?= esc($catatanRevisi['catatan_revisi'] ?: 'Harap perbaiki LPJ sesuai arahan verifikator.') ?></p>
            <div style="font-size: 9px; margin-top: 4px; color: #92400e;">
                Oleh: <?= esc($catatanRevisi['nama_pemeriksa'] ?? '-') ?> (<?= esc($catatanRevisi['role_pemeriksa'] ?? '-') ?>) · <?= esc($catatanRevisi['waktu_keputusan'] ?? '') ?>
            </div>
        </div>
    </div>
<?php endif; ?>

<div class="proposal-card" style="margin-bottom: 18px;">
    <h3 style="margin-bottom: 12px;">Data Kegiatan dari Sistem</h3>
    <div class="detail-grid-2" style="gap: 12px;">
        <div>
            <span style="font-size: 10px; color: var(--text-muted);">Organisasi Penyelenggara</span>
            <p style="font-weight: 600;"><?= esc($pengajuan['nama_organisasi']) ?> (<?= esc($pengajuan['jenis_organisasi']) ?>)</p>
        </div>
        <div>
            <span style="font-size: 10px; color: var(--text-muted);">Verifikator LPJ</span>
            <p style="font-weight: 600;"><?= esc($verifikator['label'] ?? '-') ?></p>
        </div>
        <div>
            <span style="font-size: 10px; color: var(--text-muted);">Nomor SK / Nota Dinas</span>
            <p style="font-weight: 600;">
                SK: <?= esc($sk['nomor_dokumen'] ?? '-') ?> · Nota Dinas: <?= esc($nodin['nomor_dokumen'] ?? '-') ?>
            </p>
        </div>
        <div>
            <span style="font-size: 10px; color: var(--text-muted);">RAB Disetujui / Dana Cair</span>
            <p style="font-weight: 600;">
                Rp <?= number_format($totalRab, 0, ',', '.') ?>
                <?php if ($nominalCair > 0): ?>
                    · Cair: Rp <?= number_format($nominalCair, 0, ',', '.') ?>
                <?php endif; ?>
            </p>
        </div>
    </div>
</div>

<div class="proposal-card">
    <form action="<?= base_url('pengaju/lpj/simpan/' . (int) $pengajuan['id_pengajuan']) ?>" method="post" enctype="multipart/form-data" class="proposal-form">
        <?= csrf_field() ?>

        <h3>1. Laporan Pelaksanaan Kegiatan</h3>
        <div class="form-grid-2">
            <div class="form-group">
                <label class="form-label" for="tanggal_pelaksanaan">Tanggal Pelaksanaan Aktual <span class="required-mark">*</span></label>
                <input type="date" id="tanggal_pelaksanaan" name="tanggal_pelaksanaan" class="form-input" value="<?= esc(old('tanggal_pelaksanaan', $lpj['tanggal_pelaksanaan'] ?? $pengajuan['tanggal_kegiatan'])) ?>">
            </div>
            <div class="form-group">
                <label class="form-label" for="lokasi_pelaksanaan">Lokasi / Ruangan Aktual <span class="required-mark">*</span></label>
                <input type="text" id="lokasi_pelaksanaan" name="lokasi_pelaksanaan" class="form-input" maxlength="200" value="<?= esc(old('lokasi_pelaksanaan', $lpj['lokasi_pelaksanaan'] ?? $pengajuan['lokasi_kegiatan'])) ?>">
            </div>
        </div>

        <div class="form-grid-2">
            <div class="form-group">
                <label class="form-label" for="jumlah_peserta_hadir">Jumlah Peserta Hadir <span class="required-mark">*</span></label>
                <input type="number" min="1" id="jumlah_peserta_hadir" name="jumlah_peserta_hadir" class="form-input" value="<?= esc(old('jumlah_peserta_hadir', $lpj['jumlah_peserta_hadir'] ?? $pengajuan['estimasi_peserta'])) ?>">
            </div>
            <div class="form-group">
                <label class="form-label" for="ketua_pelaksana">Ketua Pelaksana <span class="required-mark">*</span></label>
                <input type="text" id="ketua_pelaksana" name="ketua_pelaksana" class="form-input" maxlength="150" value="<?= esc(old('ketua_pelaksana', $lpj['ketua_pelaksana'] ?? $pengajuan['nama_pengaju'])) ?>">
            </div>
        </div>

        <div class="form-group">
            <label class="form-label" for="bendahara">Bendahara Kegiatan</label>
            <input type="text" id="bendahara" name="bendahara" class="form-input" maxlength="150" value="<?= esc(old('bendahara', $lpj['bendahara'] ?? '')) ?>" placeholder="Nama bendahara kegiatan">
        </div>

        <div class="form-group">
            <label class="form-label" for="ringkasan_pelaksanaan">Ringkasan Pelaksanaan &amp; Capaian Kegiatan <span class="required-mark">*</span></label>
            <textarea id="ringkasan_pelaksanaan" name="ringkasan_pelaksanaan" class="form-input" rows="4" placeholder="Jelaskan jalannya kegiatan, capaian tujuan, dan luaran yang dihasilkan..."><?= esc(old('ringkasan_pelaksanaan', $lpj['ringkasan_pelaksanaan'] ?? '')) ?></textarea>
        </div>

        <div class="form-group">
            <label class="form-label" for="realisasi_susunan_acara">Realisasi Susunan Acara</label>
            <textarea id="realisasi_susunan_acara" name="realisasi_susunan_acara" class="form-input" rows="3" placeholder="Catatan realisasi jadwal/susunan acara..."><?= esc(old('realisasi_susunan_acara', $lpj['realisasi_susunan_acara'] ?? $pengajuan['susunan_acara'])) ?></textarea>
        </div>

        <div class="form-group">
            <label class="form-label" for="kendala_evaluasi">Kendala &amp; Evaluasi Pelaksanaan</label>
            <textarea id="kendala_evaluasi" name="kendala_evaluasi" class="form-input" rows="3" placeholder="Uraikan kendala yang ditemui serta solusi/rekomendasi untuk kegiatan berikutnya..."><?= esc(old('kendala_evaluasi', $lpj['kendala_evaluasi'] ?? '')) ?></textarea>
        </div>

        <div class="form-group">
            <label class="form-label" for="catatan_penutup">Catatan Penutup</label>
            <textarea id="catatan_penutup" name="catatan_penutup" class="form-input" rows="2" placeholder="Catatan penutup laporan pertanggungjawaban (opsional)"><?= esc(old('catatan_penutup', $lpj['catatan_penutup'] ?? '')) ?></textarea>
        </div>

        <div class="rab-section">
            <div class="rab-header">
                <div>
                    <h3>2. Realisasi Penggunaan Anggaran</h3>
                    <p style="font-size: 10px; color: var(--text-muted);">Bandingkan anggaran RAB yang disetujui dengan realisasi biaya yang benar-benar dikeluarkan.</p>
                </div>
                <button type="button" id="add-realisasi-row" class="secondary-button" style="padding: 7px 12px; font-size: 11px;">+ Tambah Item</button>
            </div>

            <div class="table-wrapper">
                <table class="rab-table" id="realisasi-table">
                    <thead>
                        <tr>
                            <th>Uraian Pengeluaran</th>
                            <th style="width: 140px;">Anggaran RAB (Rp)</th>
                            <th style="width: 150px;">Realisasi (Rp)</th>
                            <th style="width: 130px;">Selisih (Rp)</th>
                            <th>Bukti / Keterangan</th>
                            <th style="width: 60px;">Hapus</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        $rowsToRender = !empty($realisasiItems) ? $realisasiItems : [[
                            'id_rab_item'        => null,
                            'uraian_pengeluaran' => '',
                            'anggaran_rab'       => 0,
                            'realisasi_biaya'    => 0,
                            'keterangan'         => '',
                        ]];
                        foreach ($rowsToRender as $rItem):
                        ?>
                            <tr class="realisasi-row">
                                <td>
                                    <input type="hidden" name="realisasi_rab_id[]" value="<?= (int) ($rItem['id_rab_item'] ?? 0) ?>">
                                    <input type="text" name="realisasi_uraian[]" class="form-input" value="<?= esc($rItem['uraian_pengeluaran'] ?? '') ?>" placeholder="Nama item pengeluaran">
                                </td>
                                <td>
                                    <input type="number" step="0.01" min="0" name="realisasi_anggaran[]" class="form-input inp-rab" value="<?= esc((float) ($rItem['anggaran_rab'] ?? 0)) ?>">
                                </td>
                                <td>
                                    <input type="number" step="0.01" min="0" name="realisasi_biaya[]" class="form-input inp-real" value="<?= esc((float) ($rItem['realisasi_biaya'] ?? 0)) ?>">
                                </td>
                                <td class="cell-selisih" style="font-weight: 600;">Rp 0</td>
                                <td>
                                    <input type="text" name="realisasi_keterangan[]" class="form-input" value="<?= esc($rItem['keterangan'] ?? '') ?>" placeholder="No. Nota / Keterangan">
                                </td>
                                <td>
                                    <button type="button" class="table-action remove-row-btn" style="color: #b91c1c;">×</button>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <div class="rab-footer" style="flex-wrap: wrap; gap: 16px;">
                <div>
                    <span class="rab-total-label">Total Anggaran RAB:</span>
                    <strong id="total-rab-display">Rp <?= number_format($totalRab, 0, ',', '.') ?></strong>
                </div>
                <div>
                    <span class="rab-total-label">Total Realisasi:</span>
                    <span class="rab-total-value" id="total-real-display">Rp 0</span>
                </div>
                <div>
                    <span class="rab-total-label">Sisa Dana (Basis <?= $nominalCair > 0 ? 'Dana Cair' : 'RAB' ?>):</span>
                    <strong id="sisa-dana-display" data-basis="<?= $basisDana ?>">Rp 0</strong>
                </div>
            </div>
        </div>

        <h3 style="margin-top: 20px;">3. Dokumentasi &amp; Lampiran Berkas</h3>
        <div class="form-grid-2">
            <div class="form-group">
                <label class="form-label" for="file_lpj">Dokumen LPJ Bertanda Tangan (PDF, opsional, maks. 10 MB)</label>
                <div class="upload-zone">
                    <input type="file" id="file_lpj" name="file_lpj" accept="application/pdf,.pdf" style="font-size: 11px;">
                    <p style="font-size: 9px; color: var(--text-muted); margin-top: 6px;">
                        Opsional jika Anda menggunakan dokumen LPJ terstruktur dari sistem. Anda juga dapat mengunduh PDF hasil isian di atas.
                    </p>
                </div>
                <?php if (!empty($lpj['file_lpj'])): ?>
                    <p style="font-size: 10px; margin-top: 6px;">
                        File tersimpan: <a href="<?= base_url('pengaju/berkas/lpj/' . (int) $lpj['id_lpj']) ?>" style="color: var(--green-dark); font-weight: 600;">Unduh PDF Tersimpan</a>
                    </p>
                <?php endif; ?>
            </div>

            <div class="form-group">
                <label class="form-label" for="dokumen_pendukung">Bukti Nota/Kuitansi, Daftar Hadir &amp; Foto Dokumentasi (PDF/JPG/PNG, maks. 10 MB/file)</label>
                <div class="upload-zone">
                    <input type="file" id="dokumen_pendukung" name="dokumen_pendukung[]" accept="application/pdf,image/jpeg,image/png,.pdf,.jpg,.jpeg,.png" multiple style="font-size: 11px;">
                    <p style="font-size: 9px; color: var(--text-muted); margin-top: 6px;">
                        Dapat memilih lebih dari satu file (PDF nota, foto dokumentasi JPG/PNG, daftar hadir).
                    </p>
                </div>
            </div>
        </div>

        <div class="info-banner" style="margin: 14px 0;">
            <div>
                <strong>Verifikator LPJ (BR-11)</strong>
                <p style="margin-top: 2px;">Setelah dikirim, LPJ akan diperiksa oleh <strong><?= esc($verifikator['label'] ?? 'Pemeriksa') ?></strong>.</p>
            </div>
        </div>

        <div class="proposal-actions">
            <a href="<?= base_url('pengaju/lpj') ?>" class="secondary-button">← Kembali</a>
            <div class="proposal-actions-right">
                <?php if ($lpj): ?>
                    <a href="<?= base_url('pengaju/lpj/preview/' . (int) $pengajuan['id_pengajuan']) ?>" class="secondary-button">Preview Dokumen</a>
                <?php endif; ?>
                <button type="submit" name="action" value="draft" class="secondary-button">Simpan Draft</button>
                <button type="submit" name="action" value="submit" class="primary-button">Kirim LPJ</button>
            </div>
        </div>
    </form>
</div>

<?php if (!empty($pendukung)): ?>
    <div class="proposal-card" style="margin-top: 18px;">
        <h3 style="margin-bottom: 12px;">Lampiran Tersimpan (<?= count($pendukung) ?>)</h3>
        <div class="file-list">
            <?php foreach ($pendukung as $pd): ?>
                <div class="file-item">
                    <div>
                        <strong><?= esc($pd['nama_file']) ?></strong>
                        <div style="font-size: 9px; color: var(--text-muted);"><?= number_format((float) $pd['ukuran_kb'], 1) ?> KB · <?= esc($pd['tanggal_unggah']) ?></div>
                    </div>
                    <div style="display: flex; gap: 8px;">
                        <a href="<?= base_url('pengaju/berkas/pendukung/' . (int) $pd['id_dokumen']) ?>" class="table-action" style="text-decoration: none;">Unduh</a>
                        <form action="<?= base_url('pengaju/lpj/lampiran/hapus/' . (int) $pd['id_dokumen']) ?>" method="post" style="display: inline;" onsubmit="return confirm('Hapus lampiran ini?');">
                            <?= csrf_field() ?>
                            <button type="submit" class="table-action" style="color: #b91c1c; border-color: #fca5a5;">Hapus</button>
                        </form>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
<?php endif; ?>

<script>
(function () {
    const tbody = document.querySelector('#realisasi-table tbody');
    const addBtn = document.getElementById('add-realisasi-row');
    const totalRabEl = document.getElementById('total-rab-display');
    const totalRealEl = document.getElementById('total-real-display');
    const sisaEl = document.getElementById('sisa-dana-display');

    function fmt(n) {
        return 'Rp ' + Math.round(n).toLocaleString('id-ID');
    }

    function recalc() {
        let sumRab = 0;
        let sumReal = 0;
        tbody.querySelectorAll('tr.realisasi-row').forEach(function (tr) {
            const rab = parseFloat(tr.querySelector('.inp-rab').value) || 0;
            const real = parseFloat(tr.querySelector('.inp-real').value) || 0;
            sumRab += rab;
            sumReal += real;
            tr.querySelector('.cell-selisih').textContent = fmt(rab - real);
        });
        const basis = parseFloat(sisaEl.dataset.basis) || sumRab;
        totalRabEl.textContent = fmt(sumRab);
        totalRealEl.textContent = fmt(sumReal);
        sisaEl.textContent = fmt(basis - sumReal);
    }

    tbody.addEventListener('input', recalc);
    tbody.addEventListener('click', function (e) {
        if (e.target.classList.contains('remove-row-btn')) {
            const rows = tbody.querySelectorAll('tr.realisasi-row');
            if (rows.length > 1) {
                e.target.closest('tr').remove();
                recalc();
            }
        }
    });

    addBtn.addEventListener('click', function () {
        const tr = document.createElement('tr');
        tr.className = 'realisasi-row';
        tr.innerHTML =
            '<td><input type="hidden" name="realisasi_rab_id[]" value="0"><input type="text" name="realisasi_uraian[]" class="form-input" placeholder="Nama item pengeluaran"></td>' +
            '<td><input type="number" step="0.01" min="0" name="realisasi_anggaran[]" class="form-input inp-rab" value="0"></td>' +
            '<td><input type="number" step="0.01" min="0" name="realisasi_biaya[]" class="form-input inp-real" value="0"></td>' +
            '<td class="cell-selisih" style="font-weight: 600;">Rp 0</td>' +
            '<td><input type="text" name="realisasi_keterangan[]" class="form-input" placeholder="No. Nota / Keterangan"></td>' +
            '<td><button type="button" class="table-action remove-row-btn" style="color: #b91c1c;">×</button></td>';
        tbody.appendChild(tr);
        recalc();
    });

    recalc();
})();
</script>

<?= $this->endSection() ?>

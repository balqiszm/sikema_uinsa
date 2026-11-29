<?= $this->extend('layouts/main') ?>

<?= $this->section('title') ?>
Revisi Peminjaman Ruangan
<?= $this->endSection() ?>

<?= $this->section('content') ?>

<div class="page-heading">
    <h1>Revisi Peminjaman Ruangan</h1>
    <p><?= esc($peminjaman['kode_peminjaman']) ?> · Perbarui informasi sesuai catatan pemeriksa.</p>
</div>

<?php if (!empty($keputusan['catatan_revisi'])): ?>
    <div class="warning-banner">
        <div>
            <strong>Catatan Fakultas/Akademik</strong>
            <p style="margin-top: 4px;"><?= nl2br(esc($keputusan['catatan_revisi'])) ?></p>
        </div>
    </div>
<?php endif; ?>

<?php if (session()->has('errors')): ?>
    <div class="alert-danger" style="margin: 0 0 16px;">
        <ul style="margin: 0; padding-left: 16px;">
            <?php foreach ((array) session()->getFlashdata('errors') as $error): ?>
                <li><?= esc($error) ?></li>
            <?php endforeach; ?>
        </ul>
    </div>
<?php endif; ?>

<form action="<?= base_url('pengaju/peminjaman/revisi/' . (int) $peminjaman['id_peminjaman']) ?>" method="post">
    <?= csrf_field() ?>
    <div class="detail-grid-2">
        <section class="detail-card">
            <h3>Perbarui Permohonan</h3>
            <div class="form-group">
                <label class="form-label" for="id_ruangan">Ruangan</label>
                <select id="id_ruangan" name="id_ruangan" class="form-input" required>
                    <?php foreach ($ruangans as $room): ?>
                        <option value="<?= (int) $room['id_ruangan'] ?>"
                            <?= (string) old('id_ruangan', $peminjaman['id_ruangan']) === (string) $room['id_ruangan'] ? 'selected' : '' ?>>
                            <?= esc($room['nama_ruangan']) ?> (<?= esc($room['gedung_lokasi']) ?> · Kapasitas <?= (int) $room['kapasitas'] ?>)
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-row">
                <div class="form-group">
                    <label class="form-label" for="tanggal_pinjam">Tanggal Pinjam</label>
                    <input type="date" id="tanggal_pinjam" name="tanggal_pinjam" class="form-input"
                        value="<?= esc(old('tanggal_pinjam', $peminjaman['tanggal_pinjam'])) ?>" required>
                </div>
                <div class="form-group">
                    <label class="form-label" for="jumlah_peserta">Jumlah Peserta</label>
                    <input type="number" id="jumlah_peserta" name="jumlah_peserta" class="form-input" min="1"
                        value="<?= esc(old('jumlah_peserta', (string) $peminjaman['jumlah_peserta'])) ?>" required>
                </div>
            </div>
            <div class="form-row">
                <div class="form-group">
                    <label class="form-label" for="waktu_mulai">Jam Mulai</label>
                    <input type="time" id="waktu_mulai" name="waktu_mulai" class="form-input"
                        value="<?= esc(old('waktu_mulai', substr((string) $peminjaman['waktu_mulai'], 0, 5))) ?>" required>
                </div>
                <div class="form-group">
                    <label class="form-label" for="waktu_selesai">Jam Selesai</label>
                    <input type="time" id="waktu_selesai" name="waktu_selesai" class="form-input"
                        value="<?= esc(old('waktu_selesai', substr((string) $peminjaman['waktu_selesai'], 0, 5))) ?>" required>
                </div>
            </div>
            <div class="form-group">
                <label class="form-label" for="keperluan">Keperluan</label>
                <input type="text" id="keperluan" name="keperluan" class="form-input" maxlength="255"
                    value="<?= esc(old('keperluan', $peminjaman['keperluan'])) ?>" required>
            </div>
        </section>
        <section class="detail-card">
            <h3>Pengajuan Kembali</h3>
            <p class="review-copy">Setelah dikirim, permohonan akan kembali masuk ke inbox pemeriksaan Fakultas/Akademik. Riwayat dan catatan pemeriksaan sebelumnya tetap tersimpan.</p>
            <div class="info-banner" style="margin-top: 14px;">
                <div>
                    <strong>Proposal terkait tidak berubah</strong>
                    <p style="margin-top: 4px;">Permohonan ini tetap terhubung dengan pengajuan kegiatan yang sama.</p>
                </div>
            </div>
        </section>
    </div>
    <div class="form-actions" style="margin-top: 18px;">
        <a href="<?= base_url('pengaju/peminjaman/detail/' . (int) $peminjaman['id_peminjaman']) ?>" class="secondary-button">Kembali</a>
        <button type="submit" class="primary-button">Ajukan Kembali</button>
    </div>
</form>

<?= $this->endSection() ?>

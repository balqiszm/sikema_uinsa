<?= $this->extend('layouts/main') ?>

<?= $this->section('title') ?>
Pengajuan Proposal Kegiatan — Ruangan
<?= $this->endSection() ?>

<?= $this->section('content') ?>

<div class="page-heading">
    <h1>Pengajuan Proposal Kegiatan</h1>
    <p>Langkah 3 dari 4 — Ruangan bisa diajukan sekalian, ditautkan, atau dilewati.</p>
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

    <div class="step-item active">
        <span class="step-number">3</span>
        <div class="step-label">
            <strong>Ruangan (opsional)</strong>
            <small>Sedang diisi</small>
        </div>
    </div>

    <div class="step-item">
        <span class="step-number">4</span>
        <div class="step-label">
            <strong>Review &amp; Submit</strong>
            <small>Konfirmasi akhir</small>
        </div>
    </div>
</div>

<?php if (session()->has('success')): ?>
    <div class="alert-success"><?= esc(session('success')) ?></div>
<?php endif; ?>

<?php if (session()->has('errors')): ?>
    <div class="alert-danger" style="margin: 0 0 16px;">
        <?php foreach (session('errors') as $err): ?>
            <p><?= esc($err) ?></p>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<div class="info-banner">
    <div>
        <strong>Ketentuan Peminjaman Ruangan Kampus</strong>
        <p style="margin-top: 4px;">
            Jika kegiatan memerlukan ruangan kampus, peminjaman ruangan tetap melalui pemeriksaan ketersediaan dan persetujuan Fakultas/Akademik (tidak otomatis disetujui).
        </p>
    </div>
</div>

<div class="proposal-card">
    <form action="<?= base_url('pengaju/kegiatan/ruangan/' . (int) $pengajuan['id_pengajuan']) ?>" method="post" class="proposal-form">
        <?= csrf_field() ?>

        <?php
        $defaultMode = $linkedPeminjaman ? 'existing' : 'skip';
        $mode        = old('mode_ruangan', $defaultMode);
        ?>

        <div class="form-group">
            <label>Peminjaman Ruangan untuk Kegiatan Ini</label>
            <div style="display: flex; flex-direction: column; gap: 8px;">
                <label style="display: flex; align-items: center; gap: 8px; font-weight: 500;">
                    <input type="radio" name="mode_ruangan" value="skip" style="width: auto;" <?= $mode === 'skip' ? 'checked' : '' ?>>
                    Tidak memerlukan peminjaman ruangan kampus / Lewati langkah ini
                </label>

                <label style="display: flex; align-items: center; gap: 8px; font-weight: 500;">
                    <input type="radio" name="mode_ruangan" value="existing" style="width: auto;" <?= $mode === 'existing' ? 'checked' : '' ?>>
                    Sudah melakukan peminjaman ruangan sebelumnya (kaitkan data peminjaman)
                </label>

                <label style="display: flex; align-items: center; gap: 8px; font-weight: 500;">
                    <input type="radio" name="mode_ruangan" value="new" style="width: auto;" <?= $mode === 'new' ? 'checked' : '' ?>>
                    Ajukan peminjaman ruangan baru untuk kegiatan ini
                </label>
            </div>
        </div>

        <div id="panel-existing" class="form-group" style="display: none; padding: 14px; border: 1px solid var(--border); border-radius: 12px; background: #f9fcfa;">
            <label for="existing_id_peminjaman">Pilih Peminjaman Ruangan Organisasi Anda</label>
            <select id="existing_id_peminjaman" name="existing_id_peminjaman">
                <option value="">-- Pilih Peminjaman Ruangan --</option>
                <?php foreach ($existingPeminjamanList as $pjm): ?>
                    <option value="<?= (int) $pjm['id_peminjaman'] ?>" <?= ((int) ($linkedPeminjaman['id_peminjaman'] ?? 0) === (int) $pjm['id_peminjaman']) ? 'selected' : '' ?>>
                        <?= esc($pjm['kode_peminjaman']) ?> — <?= esc($pjm['nama_ruangan']) ?> (<?= esc($pjm['tanggal_pinjam']) ?> <?= esc(substr($pjm['waktu_mulai'], 0, 5)) ?>–<?= esc(substr($pjm['waktu_selesai'], 0, 5)) ?>) [<?= esc($pjm['status_peminjaman']) ?>]
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div id="panel-new" style="display: none; padding: 14px; border: 1px solid var(--border); border-radius: 12px; background: #f9fcfa;">
            <div class="form-grid-2">
                <div class="form-group">
                    <label for="id_ruangan">Ruangan</label>
                    <select id="id_ruangan" name="id_ruangan">
                        <option value="">-- Pilih Ruangan --</option>
                        <?php foreach ($ruangans as $r): ?>
                            <option value="<?= (int) $r['id_ruangan'] ?>" <?= (int) old('id_ruangan') === (int) $r['id_ruangan'] ? 'selected' : '' ?>>
                                <?= esc($r['nama_ruangan']) ?> — <?= esc($r['gedung_lokasi']) ?> (kap. <?= (int) $r['kapasitas'] ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label for="tanggal_pinjam">Tanggal Peminjaman</label>
                    <input type="date" id="tanggal_pinjam" name="tanggal_pinjam" value="<?= esc(old('tanggal_pinjam', $pengajuan['tanggal_kegiatan'])) ?>">
                </div>

                <div class="form-group">
                    <label for="waktu_mulai">Jam Mulai</label>
                    <input type="time" id="waktu_mulai" name="waktu_mulai" value="<?= esc(old('waktu_mulai', '08:00')) ?>">
                </div>

                <div class="form-group">
                    <label for="waktu_selesai">Jam Selesai</label>
                    <input type="time" id="waktu_selesai" name="waktu_selesai" value="<?= esc(old('waktu_selesai', '12:00')) ?>">
                </div>

                <div class="form-group">
                    <label for="jumlah_peserta">Perkiraan Jumlah Peserta</label>
                    <input type="number" id="jumlah_peserta" name="jumlah_peserta" min="1" value="<?= esc(old('jumlah_peserta', '50')) ?>">
                </div>

                <div class="form-group">
                    <label for="keperluan">Keperluan</label>
                    <input type="text" id="keperluan" name="keperluan" value="<?= esc(old('keperluan', $pengajuan['nama_kegiatan'])) ?>">
                </div>
            </div>
        </div>

        <div class="proposal-actions">
            <a href="<?= base_url('pengaju/kegiatan/dokumen/' . (int) $pengajuan['id_pengajuan']) ?>" class="secondary-button">
                ← Kembali
            </a>

            <div class="proposal-actions-right">
                <button type="submit" name="submit_action" value="draft" class="secondary-button">
                    Simpan Draft
                </button>
                <button type="submit" name="submit_action" value="lanjut" class="primary-button">
                    Lanjut: Review →
                </button>
            </div>
        </div>
    </form>
</div>

<script>
(function () {
    const radios = document.querySelectorAll('input[name="mode_ruangan"]');
    const panelExisting = document.getElementById('panel-existing');
    const panelNew = document.getElementById('panel-new');

    function syncPanels() {
        const checked = document.querySelector('input[name="mode_ruangan"]:checked');
        const val = checked ? checked.value : 'skip';
        panelExisting.style.display = val === 'existing' ? 'flex' : 'none';
        panelNew.style.display = val === 'new' ? 'block' : 'none';
    }

    radios.forEach((r) => r.addEventListener('change', syncPanels));
    syncPanels();
})();
</script>

<?= $this->endSection() ?>

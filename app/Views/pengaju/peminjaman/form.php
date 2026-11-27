<?= $this->extend('layouts/main') ?>

<?= $this->section('title') ?>
Ajukan Peminjaman Ruangan
<?= $this->endSection() ?>

<?= $this->section('content') ?>

<div class="page-heading">
    <h1>Ajukan Peminjaman Ruangan</h1>
    <p>Periksa ketersediaan jadwal dan kirim permohonan peminjaman ruangan ke Fakultas/Akademik.</p>
</div>

<?php if (session()->has('errors')): ?>
    <div class="alert-danger" style="margin: 0 0 16px;">
        <ul style="margin: 0; padding-left: 16px;">
            <?php foreach ((array) session('errors') as $err): ?>
                <li><?= esc($err) ?></li>
            <?php endforeach; ?>
        </ul>
    </div>
<?php endif; ?>

<form action="<?= base_url('pengaju/peminjaman/simpan') ?>" method="post">
    <?= csrf_field() ?>

    <div class="detail-grid-2">
        <div class="detail-card">
            <h3>Informasi Ruangan &amp; Waktu</h3>

            <div class="form-group">
                <label class="form-label" for="id_ruangan">Pilih Ruangan <span class="required">*</span></label>
                <select id="id_ruangan" name="id_ruangan" class="form-input" required>
                    <option value="">-- Pilih Ruangan --</option>
                    <?php foreach ($ruangans as $r): ?>
                        <option value="<?= (int) $r['id_ruangan'] ?>" <?= (string) old('id_ruangan') === (string) $r['id_ruangan'] ? 'selected' : '' ?>>
                            <?= esc($r['nama_ruangan']) ?> (<?= esc($r['gedung_lokasi']) ?> · Kapasitas <?= (int) $r['kapasitas'] ?>)
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label class="form-label" for="tanggal_pinjam">Tanggal Pinjam <span class="required">*</span></label>
                    <input type="date" id="tanggal_pinjam" name="tanggal_pinjam" class="form-input" value="<?= esc(old('tanggal_pinjam')) ?>" required>
                </div>
                <div class="form-group">
                    <label class="form-label" for="jumlah_peserta">Jumlah Peserta <span class="required">*</span></label>
                    <input type="number" id="jumlah_peserta" name="jumlah_peserta" class="form-input" min="1" value="<?= esc(old('jumlah_peserta', '30')) ?>" required>
                </div>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label class="form-label" for="waktu_mulai">Jam Mulai <span class="required">*</span></label>
                    <input type="time" id="waktu_mulai" name="waktu_mulai" class="form-input" value="<?= esc(old('waktu_mulai', '08:00')) ?>" required>
                </div>
                <div class="form-group">
                    <label class="form-label" for="waktu_selesai">Jam Selesai <span class="required">*</span></label>
                    <input type="time" id="waktu_selesai" name="waktu_selesai" class="form-input" value="<?= esc(old('waktu_selesai', '12:00')) ?>" required>
                </div>
            </div>

            <div class="form-group">
                <label class="form-label" for="keperluan">Keperluan Peminjaman <span class="required">*</span></label>
                <input type="text" id="keperluan" name="keperluan" class="form-input" placeholder="Contoh: Rapat Koordinasi Panitia" value="<?= esc(old('keperluan')) ?>" required>
            </div>

            <div class="form-group">
                <label class="form-label">Keterkaitan dengan Proposal Kegiatan</label>
                <div style="display: flex; gap: 16px; margin-bottom: 10px; font-size: 11px;">
                    <label style="display: flex; align-items: center; gap: 6px; cursor: pointer;">
                        <input type="radio" name="keterkaitan" value="tanpa" <?= old('keterkaitan', 'tanpa') === 'tanpa' ? 'checked' : '' ?>>
                        Tanpa proposal kegiatan
                    </label>
                    <label style="display: flex; align-items: center; gap: 6px; cursor: pointer;">
                        <input type="radio" name="keterkaitan" value="proposal" <?= old('keterkaitan') === 'proposal' ? 'checked' : '' ?>>
                        Terkait proposal yang disetujui
                    </label>
                </div>

                <div id="proposalSelectBox" style="<?= old('keterkaitan') === 'proposal' ? '' : 'display:none;' ?>">
                    <select name="id_pengajuan" class="form-input">
                        <option value="">-- Pilih Proposal Disetujui --</option>
                        <?php foreach ($approvedProposals as $prop): ?>
                            <option value="<?= (int) $prop['id_pengajuan'] ?>" <?= (string) old('id_pengajuan') === (string) $prop['id_pengajuan'] ? 'selected' : '' ?>>
                                <?= esc($prop['kode_pengajuan']) ?> — <?= esc($prop['nama_kegiatan']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
        </div>

        <div class="detail-card">
            <h3>Jadwal Ruangan pada Tanggal Dipilih</h3>
            <p style="font-size: 10px; color: var(--text-muted); margin-bottom: 12px;">
                Pilih ruangan dan tanggal untuk melihat slot waktu yang sudah terpakai atau sedang menunggu persetujuan.
            </p>
            <div id="jadwalList" style="display: flex; flex-direction: column; gap: 8px;">
                <div style="font-size: 10px; color: var(--text-muted); padding: 12px; border: 1px dashed var(--border); border-radius: 8px; text-align: center;">
                    Pilih ruangan dan tanggal untuk memeriksa jadwal.
                </div>
            </div>

            <div class="info-banner" style="margin-top: 16px;">
                <div>
                    <strong>Alur Pemeriksaan (BR-06)</strong>
                    <p style="margin-top: 2px;">Permohonan peminjaman ruangan akan diperiksa oleh Fakultas/Akademik sebelum Nota Dinas diterbitkan.</p>
                </div>
            </div>
        </div>
    </div>

    <div class="form-actions" style="margin-top: 18px;">
        <a href="<?= base_url('pengaju/peminjaman') ?>" class="secondary-button">← Kembali</a>
        <button type="submit" class="primary-button">Kirim Permohonan Peminjaman</button>
    </div>
</form>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const radios = document.querySelectorAll('input[name="keterkaitan"]');
    const box    = document.getElementById('proposalSelectBox');
    radios.forEach(function (r) {
        r.addEventListener('change', function () {
            box.style.display = this.value === 'proposal' ? 'block' : 'none';
        });
    });

    const ruanganEl = document.getElementById('id_ruangan');
    const tanggalEl = document.getElementById('tanggal_pinjam');
    const listEl    = document.getElementById('jadwalList');

    function loadJadwal() {
        const rid = ruanganEl.value;
        const tgl = tanggalEl.value;
        if (!rid || !tgl) {
            listEl.innerHTML = '<div style="font-size:10px;color:var(--text-muted);padding:12px;border:1px dashed var(--border);border-radius:8px;text-align:center;">Pilih ruangan dan tanggal untuk memeriksa jadwal.</div>';
            return;
        }
        listEl.innerHTML = '<div style="font-size:10px;color:var(--text-muted);">Memeriksa jadwal...</div>';
        fetch('<?= base_url('pengaju/peminjaman/jadwal') ?>?id_ruangan=' + encodeURIComponent(rid) + '&tanggal=' + encodeURIComponent(tgl))
            .then(function (res) { return res.json(); })
            .then(function (data) {
                const slots = data.slots || [];
                if (slots.length === 0) {
                    listEl.innerHTML = '<div class="schedule-slot" style="border-color:#bbf7d0;background:#f0fdf4;"><span style="color:#15803d;font-weight:600;">Belum ada jadwal terpakai pada tanggal ini.</span></div>';
                    return;
                }
                listEl.innerHTML = slots.map(function (s) {
                    const cls = s.status === 'Terpakai' ? 'revisi' : 'diproses';
                    return '<div class="schedule-slot">'
                        + '<div><strong>' + s.mulai + ' – ' + s.selesai + ' WIB</strong>'
                        + '<div style="font-size:9px;color:var(--text-muted);">' + s.label + '</div></div>'
                        + '<span class="status-badge ' + cls + '">' + s.status + '</span>'
                        + '</div>';
                }).join('');
            })
            .catch(function () {
                listEl.innerHTML = '<div style="font-size:10px;color:#b91c1c;">Gagal memuat jadwal ruangan.</div>';
            });
    }

    ruanganEl.addEventListener('change', loadJadwal);
    tanggalEl.addEventListener('change', loadJadwal);
    if (ruanganEl.value && tanggalEl.value) {
        loadJadwal();
    }
});
</script>

<?= $this->endSection() ?>

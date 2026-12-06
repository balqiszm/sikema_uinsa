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
                <?php
                $roomOptions = array_map(static function (array $room): array {
                    return [
                        'value' => (int) $room['id_ruangan'],
                        'label' => $room['nama_ruangan'] . ' (' . $room['gedung_lokasi'] . ' · Kapasitas ' . (int) $room['kapasitas'] . ')',
                        'search' => strtolower($room['nama_ruangan'] . ' ' . $room['gedung_lokasi']),
                    ];
                }, $ruangans);
                echo view('pengaju/_searchable_select', [
                    'name' => 'id_ruangan',
                    'id' => 'id_ruangan',
                    'selectedValue' => old('id_ruangan'),
                    'placeholder' => '-- Pilih Ruangan --',
                    'searchPlaceholder' => 'Cari nama ruangan...',
                    'emptyText' => 'Ruangan tidak ditemukan.',
                    'options' => $roomOptions,
                ]);
                ?>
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
                    <?php
                    $proposalOptions = array_map(static function (array $prop): array {
                        return [
                            'value'  => (int) $prop['id_pengajuan'],
                            'label'  => $prop['kode_pengajuan'] . ' — ' . $prop['nama_kegiatan'],
                            'search' => strtolower($prop['kode_pengajuan'] . ' ' . $prop['nama_kegiatan']),
                        ];
                    }, $approvedProposals);
                    echo view('pengaju/_searchable_select', [
                        'name'              => 'id_pengajuan',
                        'id'                => 'id_pengajuan',
                        'selectedValue'     => old('id_pengajuan'),
                        'placeholder'       => '-- Pilih Proposal Disetujui --',
                        'searchPlaceholder' => 'Cari nomor atau nama proposal yang disetujui...',
                        'emptyText'         => 'Tidak ada proposal disetujui yang cocok.',
                        'options'           => $proposalOptions,
                    ]);
                    ?>
                    <?php if (empty($approvedProposals)): ?>
                        <p style="font-size: 10px; color: var(--text-muted); margin-top: 6px;">
                            Belum ada proposal berstatus Disetujui yang dapat dikaitkan.
                        </p>
                    <?php endif; ?>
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
    const mulaiEl   = document.getElementById('waktu_mulai');
    const selesaiEl = document.getElementById('waktu_selesai');
    const listEl    = document.getElementById('jadwalList');
    let currentSlots = [];

    function escapeHtml(str) {
        return String(str || '').replace(/[&<>"']/g, function (c) {
            return ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[c];
        });
    }

    function renderOverlapWarning() {
        const oldWarn = document.getElementById('jadwalOverlapWarn');
        if (oldWarn) oldWarn.remove();
        const m = mulaiEl ? mulaiEl.value : '';
        const s = selesaiEl ? selesaiEl.value : '';
        if (!m || !s || currentSlots.length === 0) return;

        const conflict = currentSlots.find(function (slot) {
            return slot.mulai < s && slot.selesai > m;
        });
        if (conflict) {
            const warn = document.createElement('div');
            warn.id = 'jadwalOverlapWarn';
            warn.className = 'alert-danger';
            warn.style.margin = '4px 0 0';
            warn.textContent = 'Jam yang dipilih (' + m + '–' + s + ') berbenturan dengan "' + conflict.label + '" (' + conflict.mulai + '–' + conflict.selesai + '). Silakan pilih jam lain.';
            listEl.prepend(warn);
        }
    }

    function loadJadwal() {
        const rid = ruanganEl.value;
        const tgl = tanggalEl.value;
        currentSlots = [];
        if (!rid || !tgl) {
            listEl.innerHTML = '<div style="font-size:10px;color:var(--text-muted);padding:12px;border:1px dashed var(--border);border-radius:8px;text-align:center;">Pilih ruangan dan tanggal untuk memeriksa jadwal.</div>';
            return;
        }
        listEl.innerHTML = '<div style="font-size:10px;color:var(--text-muted);padding:10px;">Memuat jadwal ruangan...</div>';
        fetch('<?= base_url('pengaju/peminjaman/jadwal') ?>?id_ruangan=' + encodeURIComponent(rid) + '&tanggal=' + encodeURIComponent(tgl))
            .then(function (res) {
                if (!res.ok) throw new Error('HTTP ' + res.status);
                return res.json();
            })
            .then(function (data) {
                const slots = Array.isArray(data.slots) ? data.slots : [];
                currentSlots = slots;
                if (slots.length === 0) {
                    listEl.innerHTML = '<div class="schedule-slot" style="border-color:#bbf7d0;background:#f0fdf4;"><span style="color:#15803d;font-weight:600;">Belum ada jadwal penggunaan ruangan pada tanggal ini. Ruangan tersedia untuk dipilih.</span></div>';
                    return;
                }
                listEl.innerHTML = slots.map(function (s) {
                    const isApproved = s.status === 'Disetujui';
                    const cls = isApproved ? 'disetujui' : 'diproses';
                    const stLabel = s.status_label || (isApproved ? 'Sudah disetujui' : 'Menunggu persetujuan');
                    return '<div class="schedule-slot">'
                        + '<div><strong>' + escapeHtml(s.mulai) + '–' + escapeHtml(s.selesai) + ' — ' + escapeHtml(s.label) + '</strong>'
                        + '<div style="font-size:9px;color:var(--text-muted);">' + escapeHtml(stLabel) + '</div></div>'
                        + '<span class="status-badge ' + cls + '">' + escapeHtml(stLabel) + '</span>'
                        + '</div>';
                }).join('');
                renderOverlapWarning();
            })
            .catch(function () {
                listEl.innerHTML = '<div class="alert-danger" style="margin:0;">Gagal memuat jadwal ruangan dari server. Silakan coba lagi.</div>';
            });
    }

    ruanganEl.addEventListener('change', loadJadwal);
    tanggalEl.addEventListener('change', loadJadwal);
    if (mulaiEl) mulaiEl.addEventListener('change', renderOverlapWarning);
    if (selesaiEl) selesaiEl.addEventListener('change', renderOverlapWarning);
    if (ruanganEl.value && tanggalEl.value) {
        loadJadwal();
    }
});
</script>

<?= $this->endSection() ?>

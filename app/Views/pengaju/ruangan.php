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
        $mode = old('mode_ruangan', $wizardMode ?? 'skip');
        $newDefaults = $wizardNewData ?? [
            'id_ruangan'     => '',
            'tanggal_pinjam' => $pengajuan['tanggal_kegiatan'],
            'waktu_mulai'    => '08:00',
            'waktu_selesai'  => '12:00',
            'jumlah_peserta' => '50',
            'keperluan'      => $pengajuan['nama_kegiatan'],
        ];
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
            <label for="existing_id_peminjaman">Pilih Peminjaman Ruangan yang Sudah Disetujui</label>
            <?php
            $existingOptions = array_map(static function (array $pjm): array {
                $label = $pjm['kode_peminjaman'] . ' — ' . ($pjm['nama_ruangan'] ?? '-')
                    . ' (' . $pjm['tanggal_pinjam'] . ' ' . substr((string) $pjm['waktu_mulai'], 0, 5)
                    . '–' . substr((string) $pjm['waktu_selesai'], 0, 5) . ') [' . $pjm['status_peminjaman'] . ']';
                return [
                    'value'  => (int) $pjm['id_peminjaman'],
                    'label'  => $label,
                    'search' => strtolower($pjm['kode_peminjaman'] . ' ' . ($pjm['nama_ruangan'] ?? '') . ' ' . ($pjm['keperluan'] ?? '')),
                ];
            }, $existingPeminjamanList);
            echo view('pengaju/_searchable_select', [
                'name'              => 'existing_id_peminjaman',
                'id'                => 'existing_id_peminjaman',
                'selectedValue'     => old('existing_id_peminjaman', $linkedPeminjaman['id_peminjaman'] ?? ''),
                'placeholder'       => '-- Pilih Peminjaman Ruangan Disetujui --',
                'searchPlaceholder' => 'Cari nomor peminjaman, nama ruangan, atau keperluan...',
                'emptyText'         => 'Tidak ada peminjaman ruangan disetujui yang cocok.',
                'options'           => $existingOptions,
            ]);
            ?>
            <?php if (empty($existingPeminjamanList)): ?>
                <p style="font-size: 10px; color: var(--text-muted); margin-top: 6px;">
                    Belum ada peminjaman ruangan berstatus Disetujui yang tersedia untuk dikaitkan.
                </p>
            <?php endif; ?>
        </div>

        <div id="panel-new" style="display: none; padding: 14px; border: 1px solid var(--border); border-radius: 12px; background: #f9fcfa;">
            <div class="detail-grid-2" style="gap: 16px;">
                <div class="form-grid-2">
                    <div class="form-group">
                        <label for="id_ruangan">Ruangan</label>
                        <?php
                        $roomOptions = array_map(static function (array $room): array {
                            return [
                                'value' => (int) $room['id_ruangan'],
                                'label' => $room['nama_ruangan'] . ' — ' . $room['gedung_lokasi'] . ' (kap. ' . (int) $room['kapasitas'] . ')',
                                'search' => strtolower($room['nama_ruangan'] . ' ' . $room['gedung_lokasi']),
                            ];
                        }, $ruangans);
                        echo view('pengaju/_searchable_select', [
                            'name' => 'id_ruangan',
                            'id' => 'id_ruangan',
                            'selectedValue' => old('id_ruangan', $newDefaults['id_ruangan']),
                            'placeholder' => '-- Pilih Ruangan --',
                            'searchPlaceholder' => 'Cari nama ruangan...',
                            'emptyText' => 'Ruangan tidak ditemukan.',
                            'options' => $roomOptions,
                        ]);
                        ?>
                    </div>

                    <div class="form-group">
                        <label for="tanggal_pinjam">Tanggal Peminjaman</label>
                        <input type="date" id="tanggal_pinjam" name="tanggal_pinjam" value="<?= esc(old('tanggal_pinjam', $newDefaults['tanggal_pinjam'])) ?>">
                    </div>

                    <div class="form-group">
                        <label for="waktu_mulai">Jam Mulai</label>
                        <input type="time" id="waktu_mulai" name="waktu_mulai" value="<?= esc(old('waktu_mulai', $newDefaults['waktu_mulai'])) ?>">
                    </div>

                    <div class="form-group">
                        <label for="waktu_selesai">Jam Selesai</label>
                        <input type="time" id="waktu_selesai" name="waktu_selesai" value="<?= esc(old('waktu_selesai', $newDefaults['waktu_selesai'])) ?>">
                    </div>

                    <div class="form-group">
                        <label for="jumlah_peserta">Perkiraan Jumlah Peserta</label>
                        <input type="number" id="jumlah_peserta" name="jumlah_peserta" min="1" value="<?= esc(old('jumlah_peserta', $newDefaults['jumlah_peserta'])) ?>">
                    </div>

                    <div class="form-group">
                        <label for="keperluan">Keperluan</label>
                        <input type="text" id="keperluan" name="keperluan" value="<?= esc(old('keperluan', $newDefaults['keperluan'])) ?>">
                    </div>
                </div>

                <div>
                    <h4 style="font-size: 12px; color: var(--green-dark); margin-bottom: 6px;">Jadwal Ruangan pada Tanggal Dipilih</h4>
                    <p style="font-size: 10px; color: var(--text-muted); margin-bottom: 10px;">
                        Menampilkan jadwal penggunaan ruangan aktual pada tanggal yang dipilih.
                    </p>
                    <div id="wizardJadwalList" style="display: flex; flex-direction: column; gap: 8px;">
                        <div style="font-size: 10px; color: var(--text-muted); padding: 12px; border: 1px dashed var(--border); border-radius: 8px; text-align: center;">
                            Pilih ruangan dan tanggal untuk memeriksa jadwal.
                        </div>
                    </div>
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

    const ruanganEl = document.getElementById('id_ruangan');
    const tanggalEl = document.getElementById('tanggal_pinjam');
    const mulaiEl   = document.getElementById('waktu_mulai');
    const selesaiEl = document.getElementById('waktu_selesai');
    const listEl    = document.getElementById('wizardJadwalList');
    let currentSlots = [];

    function escHtml(s) {
        return String(s || '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[c]);
    }

    function renderOverlap() {
        const old = document.getElementById('wizardJadwalOverlap');
        if (old) old.remove();
        const m = mulaiEl ? mulaiEl.value : '';
        const s = selesaiEl ? selesaiEl.value : '';
        if (!m || !s || currentSlots.length === 0) return;
        const conflict = currentSlots.find((sl) => sl.mulai < s && sl.selesai > m);
        if (conflict) {
            const warn = document.createElement('div');
            warn.id = 'wizardJadwalOverlap';
            warn.className = 'alert-danger';
            warn.style.margin = '4px 0 0';
            warn.textContent = 'Jam yang dipilih (' + m + '–' + s + ') berbenturan dengan "' + conflict.label + '" (' + conflict.mulai + '–' + conflict.selesai + ').';
            listEl.prepend(warn);
        }
    }

    function loadWizardJadwal() {
        if (!ruanganEl || !tanggalEl || !listEl) return;
        const rid = ruanganEl.value;
        const tgl = tanggalEl.value;
        currentSlots = [];
        if (!rid || !tgl) {
            listEl.innerHTML = '<div style="font-size:10px;color:var(--text-muted);padding:12px;border:1px dashed var(--border);border-radius:8px;text-align:center;">Pilih ruangan dan tanggal untuk memeriksa jadwal.</div>';
            return;
        }
        listEl.innerHTML = '<div style="font-size:10px;color:var(--text-muted);padding:10px;">Memuat jadwal ruangan...</div>';
        fetch('<?= base_url('pengaju/peminjaman/jadwal') ?>?id_ruangan=' + encodeURIComponent(rid) + '&tanggal=' + encodeURIComponent(tgl))
            .then((res) => {
                if (!res.ok) throw new Error('HTTP ' + res.status);
                return res.json();
            })
            .then((data) => {
                const slots = Array.isArray(data.slots) ? data.slots : [];
                currentSlots = slots;
                if (slots.length === 0) {
                    listEl.innerHTML = '<div class="schedule-slot" style="border-color:#bbf7d0;background:#f0fdf4;"><span style="color:#15803d;font-weight:600;">Belum ada jadwal penggunaan ruangan pada tanggal ini. Ruangan tersedia untuk dipilih.</span></div>';
                    return;
                }
                listEl.innerHTML = slots.map((s) => {
                    const isApp = s.status === 'Disetujui';
                    const cls = isApp ? 'disetujui' : 'diproses';
                    const lbl = s.status_label || (isApp ? 'Sudah disetujui' : 'Menunggu persetujuan');
                    return '<div class="schedule-slot"><div><strong>' + escHtml(s.mulai) + '–' + escHtml(s.selesai) + ' — ' + escHtml(s.label) + '</strong><div style="font-size:9px;color:var(--text-muted);">' + escHtml(lbl) + '</div></div><span class="status-badge ' + cls + '">' + escHtml(lbl) + '</span></div>';
                }).join('');
                renderOverlap();
            })
            .catch(() => {
                listEl.innerHTML = '<div class="alert-danger" style="margin:0;">Gagal memuat jadwal ruangan dari server.</div>';
            });
    }

    if (ruanganEl) ruanganEl.addEventListener('change', loadWizardJadwal);
    if (tanggalEl) tanggalEl.addEventListener('change', loadWizardJadwal);
    if (mulaiEl) mulaiEl.addEventListener('change', renderOverlap);
    if (selesaiEl) selesaiEl.addEventListener('change', renderOverlap);
    if (ruanganEl && ruanganEl.value && tanggalEl && tanggalEl.value) {
        loadWizardJadwal();
    }
})();
</script>

<?= $this->endSection() ?>

<?= $this->extend('layouts/main') ?>

<?= $this->section('title') ?>
Pengajuan Proposal Kegiatan
<?= $this->endSection() ?>

<?= $this->section('content') ?>

<div class="page-heading">
    <h1>Pengajuan Proposal Kegiatan</h1>
    <p>Langkah 1 dari 4 — Isi informasi kegiatan.</p>
</div>

<!-- Stepper 4 Tahap -->
<div class="stepper" aria-label="Tahapan Pengajuan">
    <div class="step-item active">
        <span class="step-number">1</span>
        <div class="step-label">
            <strong>Info Kegiatan</strong>
            <small>Sedang diisi</small>
        </div>
    </div>

    <div class="step-item">
        <span class="step-number">2</span>
        <div class="step-label">
            <strong>Dokumen</strong>
            <small>Unggah proposal</small>
        </div>
    </div>

    <div class="step-item">
        <span class="step-number">3</span>
        <div class="step-label">
            <strong>Ruangan (opsional)</strong>
            <small>Cek jadwal &amp; pinjam</small>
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

<!-- Jalur Pemeriksa Otomatis -->
<div class="checker-route-box">
    <div class="notice-icon">◷</div>
    <div>
        <strong>
            Jalur Pemeriksa Otomatis —
            <?= esc($pengaju['nama_organisasi'] ?? '-') ?>
            (<?= esc($pengaju['jenis_organisasi'] ?? '-') ?>)
        </strong>
        <?php if (!empty($jalurPemeriksa)): ?>
            <div class="checker-chips">
                <?php foreach ($jalurPemeriksa as $idx => $step): ?>
                    <?php if ($idx > 0): ?>
                        <span>→</span>
                    <?php endif; ?>
                    <span class="checker-chip">
                        <?= esc($step['tahap']) ?>: <?= esc($step['peran']) ?>
                    </span>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <p style="font-size: 9px;">Jalur pemeriksa menyesuaikan data unit organisasi Anda.</p>
        <?php endif; ?>
    </div>
</div>

<?php if (session()->has('success')): ?>
    <div class="alert-success">
        <?= esc(session('success')) ?>
    </div>
<?php endif; ?>

<?php if (session()->has('errors')): ?>
    <div class="alert-danger" style="margin: 0 0 16px;">
        <?php foreach (session('errors') as $err): ?>
            <p><?= esc($err) ?></p>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<?php
$oldUraian = old('rab_uraian');
$oldJumlah = old('rab_jumlah');
$oldHarga  = old('rab_harga');

$rows = [];
if (is_array($oldUraian)) {
    $count = count($oldUraian);
    for ($i = 0; $i < $count; $i++) {
        $rows[] = [
            'uraian_item'  => $oldUraian[$i] ?? '',
            'jumlah'       => $oldJumlah[$i] ?? 1,
            'harga_satuan' => $oldHarga[$i] ?? 0,
        ];
    }
} elseif (!empty($rabItems)) {
    $rows = $rabItems;
} else {
    $rows[] = [
        'uraian_item'  => '',
        'jumlah'       => 1,
        'harga_satuan' => 0,
    ];
}
?>

<div class="proposal-card">
    <form action="<?= base_url('pengaju/kegiatan/simpan') ?>" method="post" class="proposal-form" id="form-langkah-1">
        <?= csrf_field() ?>

        <?php if (!empty($pengajuan['id_pengajuan'])): ?>
            <input type="hidden" name="id_pengajuan" value="<?= (int) $pengajuan['id_pengajuan'] ?>">
        <?php endif; ?>

        <div class="form-group">
            <label for="nama_kegiatan">Nama Kegiatan <span class="required-mark">*</span></label>
            <input
                type="text"
                id="nama_kegiatan"
                name="nama_kegiatan"
                maxlength="200"
                placeholder="Contoh: Seminar Nasional Teknologi Informasi 2026"
                value="<?= esc(old('nama_kegiatan', $pengajuan['nama_kegiatan'] ?? '')) ?>"
                required
            >
        </div>

        <div class="form-grid-2">
            <div class="form-group">
                <label for="tanggal_kegiatan">Tanggal Kegiatan <span class="required-mark">*</span></label>
                <input
                    type="date"
                    id="tanggal_kegiatan"
                    name="tanggal_kegiatan"
                    value="<?= esc(old('tanggal_kegiatan', $pengajuan['tanggal_kegiatan'] ?? '')) ?>"
                    required
                >
            </div>

            <div class="form-group">
                <label for="lokasi_kegiatan">Lokasi <span class="required-mark">*</span></label>
                <input
                    type="text"
                    id="lokasi_kegiatan"
                    name="lokasi_kegiatan"
                    maxlength="200"
                    placeholder="Contoh: Auditorium UINSA / Gedung FST"
                    value="<?= esc(old('lokasi_kegiatan', $pengajuan['lokasi_kegiatan'] ?? '')) ?>"
                >
            </div>
        </div>

        <div class="form-group">
            <label for="deskripsi_konsep">Deskripsi / Konsep Kegiatan <span class="required-mark">*</span></label>
            <textarea
                id="deskripsi_konsep"
                name="deskripsi_konsep"
                placeholder="Jelaskan latar belakang, tujuan, sasaran peserta, dan konsep pelaksanaan kegiatan..."
            ><?= esc(old('deskripsi_konsep', $pengajuan['deskripsi_konsep'] ?? '')) ?></textarea>
        </div>

        <div class="form-group">
            <label for="susunan_acara">Susunan Acara <span class="required-mark">*</span></label>
            <textarea
                id="susunan_acara"
                name="susunan_acara"
                placeholder="Contoh:&#10;08.00 - 08.30 : Registrasi Peserta&#10;08.30 - 09.00 : Pembukaan"
            ><?= esc(old('susunan_acara', $pengajuan['susunan_acara'] ?? '')) ?></textarea>
        </div>

        <!-- Rincian RAB Dinamis -->
        <div class="rab-section">
            <div class="rab-header">
                <h3>Rincian RAB</h3>
                <button type="button" class="table-action" id="btn-tambah-rab">
                    + Tambah Item
                </button>
            </div>

            <div class="table-wrapper">
                <table class="rab-table" id="rab-table">
                    <thead>
                        <tr>
                            <th>Uraian Item</th>
                            <th style="width: 110px;">Jumlah</th>
                            <th style="width: 170px;">Harga Satuan (Rp)</th>
                            <th style="width: 160px;">Subtotal</th>
                            <th style="width: 80px;">Aksi</th>
                        </tr>
                    </thead>
                    <tbody id="rab-tbody">
                        <?php foreach ($rows as $row): ?>
                            <?php
                            $jml = (int) ($row['jumlah'] ?? 1);
                            $hrg = (float) ($row['harga_satuan'] ?? 0);
                            $sub = $jml * $hrg;
                            ?>
                            <tr class="rab-row">
                                <td>
                                    <input
                                        type="text"
                                        name="rab_uraian[]"
                                        maxlength="200"
                                        placeholder="Contoh: Konsumsi Peserta"
                                        value="<?= esc($row['uraian_item'] ?? '') ?>"
                                    >
                                </td>
                                <td>
                                    <input
                                        type="number"
                                        name="rab_jumlah[]"
                                        class="rab-jumlah"
                                        min="1"
                                        step="1"
                                        value="<?= $jml ?>"
                                    >
                                </td>
                                <td>
                                    <input
                                        type="number"
                                        name="rab_harga[]"
                                        class="rab-harga"
                                        min="0"
                                        step="100"
                                        value="<?= (int) $hrg ?>"
                                    >
                                </td>
                                <td class="rab-subtotal">
                                    Rp <?= number_format($sub, 0, ',', '.') ?>
                                </td>
                                <td>
                                    <button type="button" class="table-action btn-hapus-rab">
                                        Hapus
                                    </button>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <div class="rab-footer">
                <span class="rab-total-label">Total Rincian Anggaran Biaya (RAB)</span>
                <span class="rab-total-value" id="rab-total-display">
                    Rp <?= number_format((float) ($totalAnggaran ?? 0), 0, ',', '.') ?>
                </span>
            </div>
        </div>

        <div class="proposal-actions">
            <a href="<?= base_url('pengaju/pengajuan') ?>" class="secondary-button">
                Kembali
            </a>

            <div class="proposal-actions-right">
                <button
                    type="submit"
                    name="submit_action"
                    value="draft"
                    class="secondary-button"
                    formnovalidate
                >
                    Simpan Draft
                </button>

                <button
                    type="submit"
                    name="submit_action"
                    value="lanjut"
                    class="primary-button"
                >
                    Lanjut: Dokumen →
                </button>
            </div>
        </div>
    </form>
</div>

<script>
(function () {
    const tbody = document.getElementById('rab-tbody');
    const addBtn = document.getElementById('btn-tambah-rab');
    const totalDisplay = document.getElementById('rab-total-display');

    function formatRupiah(angka) {
        return 'Rp ' + Math.round(angka).toLocaleString('id-ID');
    }

    function recalculateRab() {
        let total = 0;
        const rows = tbody.querySelectorAll('.rab-row');

        rows.forEach((row) => {
            const jumlahInput = row.querySelector('.rab-jumlah');
            const hargaInput = row.querySelector('.rab-harga');
            const subtotalCell = row.querySelector('.rab-subtotal');

            const jumlah = Math.max(0, parseInt(jumlahInput.value || '0', 10));
            const harga = Math.max(0, parseFloat(hargaInput.value || '0'));
            const subtotal = jumlah * harga;

            subtotalCell.textContent = formatRupiah(subtotal);
            total += subtotal;
        });

        totalDisplay.textContent = formatRupiah(total);
    }

    function createRabRow() {
        const tr = document.createElement('tr');
        tr.className = 'rab-row';
        tr.innerHTML = `
            <td>
                <input type="text" name="rab_uraian[]" maxlength="200" placeholder="Contoh: Perlengkapan Acara">
            </td>
            <td>
                <input type="number" name="rab_jumlah[]" class="rab-jumlah" min="1" step="1" value="1">
            </td>
            <td>
                <input type="number" name="rab_harga[]" class="rab-harga" min="0" step="100" value="0">
            </td>
            <td class="rab-subtotal">Rp 0</td>
            <td>
                <button type="button" class="table-action btn-hapus-rab">Hapus</button>
            </td>
        `;
        return tr;
    }

    addBtn.addEventListener('click', () => {
        tbody.appendChild(createRabRow());
        recalculateRab();
    });

    tbody.addEventListener('input', (e) => {
        if (e.target.classList.contains('rab-jumlah') || e.target.classList.contains('rab-harga')) {
            recalculateRab();
        }
    });

    tbody.addEventListener('click', (e) => {
        if (e.target.classList.contains('btn-hapus-rab')) {
            const rows = tbody.querySelectorAll('.rab-row');
            if (rows.length <= 1) {
                const row = rows[0];
                row.querySelector('input[name="rab_uraian[]"]').value = '';
                row.querySelector('.rab-jumlah').value = 1;
                row.querySelector('.rab-harga').value = 0;
            } else {
                e.target.closest('.rab-row').remove();
            }
            recalculateRab();
        }
    });

    recalculateRab();
})();
</script>

<?= $this->endSection() ?>

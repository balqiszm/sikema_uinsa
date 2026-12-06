<?= $this->extend('layouts/main') ?>

<?= $this->section('title') ?>
SK &amp; Pelaksanaan
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<div class="page-heading">
    <h1>SK &amp; Pelaksanaan</h1>
    <p>Pusat pemantauan kegiatan yang telah disetujui.</p>
</div>

<?php if (session()->has('error')): ?><div class="alert-danger" style="margin-bottom:16px;"><?= esc(session('error')) ?></div><?php endif; ?>
<?php if (session()->has('success')): ?><div class="alert-success"><?= esc(session('success')) ?></div><?php endif; ?>

<div class="account-table-card">
    <div class="table-heading"><h2>Kegiatan Disetujui (<?= count($kegiatanList) ?>)</h2></div>
    <div class="table-wrapper">
        <table class="account-table">
            <thead><tr>
                <th>Kegiatan</th><th>Organisasi</th><th>Tanggal</th>
                <th>Status Proposal</th><th>Status Pelaksanaan</th><th>Status SK</th><th>Aksi</th>
            </tr></thead>
            <tbody>
            <?php if (empty($kegiatanList)): ?>
                <tr><td colspan="7" style="text-align:center;color:#7b8798;">Belum ada kegiatan yang disetujui.</td></tr>
            <?php else: foreach ($kegiatanList as $k):
                $pid = (int) $k['id_pengajuan'];
                $sk = $skByPengajuan[$pid] ?? null;
                $nodin = $nodinByPengajuan[$pid] ?? null;
                $stage = (string) ($k['tahap_saat_ini'] ?: 'Belum Dimulai');
            ?>
                <tr>
                    <td><strong><?= esc($k['nama_kegiatan']) ?></strong><div style="font-size:9px;color:var(--text-muted);"> <?= esc($k['kode_pengajuan']) ?></div></td>
                    <td><?= esc($k['nama_organisasi'] ?? '-') ?></td>
                    <td><?= esc($k['tanggal_kegiatan']) ?></td>
                    <td><span class="status-badge disetujui"><?= esc($k['status_pengajuan']) ?></span></td>
                    <td><span class="status-badge <?= in_array($stage, ['Pelaksanaan','LPJ'], true) ? 'disetujui' : 'diproses' ?>"><?= esc($stage) ?></span></td>
                    <td><?= $sk ? '<span class="status-badge disetujui">SK Terbit</span>' : ($nodin ? '<span class="status-badge disetujui">Nodin Terbit</span>' : '<span style="font-size:10px;color:var(--text-muted);">Belum Diterbitkan</span>') ?></td>
                    <td><button type="button" class="table-action js-toggle-detail" aria-expanded="false" data-target="detail-<?= $pid ?>">Detail</button></td>
                </tr>
                <tr id="detail-<?= $pid ?>" hidden><td colspan="7">
                    <div class="detail-card" style="margin:8px 0;">
                        <h3><?= esc($k['nama_kegiatan']) ?></h3>
                        <dl class="detail-kv">
                            <dt>Organisasi</dt><dd><?= esc($k['nama_organisasi'] ?? '-') ?></dd>
                            <dt>Tanggal kegiatan</dt><dd><?= esc($k['tanggal_kegiatan']) ?></dd>
                            <dt>Lokasi</dt><dd><?= esc($k['lokasi_kegiatan'] ?: '-') ?></dd>
                            <dt>Status proposal</dt><dd><?= esc($k['status_pengajuan']) ?></dd>
                            <dt>Status pelaksanaan</dt><dd><?= esc($stage) ?></dd>
                            <dt>Status SK</dt><dd><?= $sk ? 'Diterbitkan: ' . esc($sk['nomor_dokumen']) : 'Belum Diterbitkan' ?></dd>
                            <dt>Status Nota Dinas</dt><dd><?= $nodin ? 'Tersedia: ' . esc($nodin['nomor_dokumen']) : 'Belum Tersedia' ?></dd>
                        </dl>
                        <div style="display:flex;gap:8px;flex-wrap:wrap;margin-top:12px;">
                            <a class="table-action" href="<?= base_url('pengaju/kegiatan/detail/' . $pid) ?>">Riwayat &amp; Dokumen</a>
                            <?php if ($nodin && !empty($nodin['file_dokumen'])): ?>
                                <a class="table-action" href="<?= base_url('pengaju/berkas/nodin-sk/' . (int) $nodin['id_dokumen_admin']) ?>">Unduh Nota Dinas</a>
                            <?php endif; ?>
                            <?php if (!empty($k['tahap_saat_ini']) && in_array($k['tahap_saat_ini'], ['Pelaksanaan','LPJ'], true)): ?>
                                <a class="table-action" href="<?= base_url('pengaju/lpj/unggah/' . $pid) ?>">Pelaksanaan / LPJ</a>
                            <?php endif; ?>
                            <?php if ($sk && !empty($sk['file_dokumen'])): ?><a class="table-action" href="<?= base_url('pengaju/berkas/nodin-sk/' . (int) $sk['id_dokumen_admin']) ?>">Unduh SK</a><?php endif; ?>
                            <?php if ($k['status_pengajuan'] === 'Disetujui' && !in_array($k['tahap_saat_ini'], ['Pelaksanaan', 'LPJ', 'Selesai'], true)): ?>
                                <form action="<?= base_url('pengaju/sk-dana/pelaksanaan/' . $pid) ?>" method="post" style="display:inline;" onsubmit="return confirm('Ubah status kegiatan menjadi Sedang Dilaksanakan?');">
                                    <?= csrf_field() ?>
                                    <button type="submit" class="primary-button">Ubah Status Kegiatan</button>
                                </form>
                            <?php endif; ?>
                        </div>
                    </div>
                </td></tr>
            <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>
    <?php if (!empty($pager)): ?><div class="pagination-links"><?= $pager->links('kegiatan', 'si_kema') ?></div><?php endif; ?>
</div>
<script>
const selectedPengajuan = <?= (int) ($selectedPengajuan ?? 0) ?>;
function toggleDetail(button) {
    const row = document.getElementById(button.dataset.target);
    if (!row) return;
    row.hidden = !row.hidden;
    button.setAttribute('aria-expanded', String(!row.hidden));
    button.textContent = row.hidden ? 'Detail' : 'Tutup';
    if (!row.hidden) row.scrollIntoView({ behavior: 'smooth', block: 'center' });
}
document.addEventListener('click', function (event) {
    const button = event.target.closest('.js-toggle-detail');
    if (!button) return;
    toggleDetail(button);
});
document.addEventListener('DOMContentLoaded', function () {
    if (!selectedPengajuan) return;
    const button = document.querySelector('.js-toggle-detail[data-target="detail-' + selectedPengajuan + '"]');
    if (button) toggleDetail(button);
});
</script>
<?= $this->endSection() ?>

<?= $this->extend('layouts/main') ?>

<?= $this->section('title') ?>
Data Ruangan
<?= $this->endSection() ?>

<?= $this->section('content') ?>

<div class="page-heading">
    <h1>Data Ruangan</h1>
    <p>Kelola informasi ruangan yang digunakan dalam peminjaman kegiatan.</p>
</div>

<div class="account-toolbar">
    <div class="account-search">
        <span>⌕</span>
        <input type="search" placeholder="Cari nama ruangan atau gedung...">
    </div>

    <a href="<?= base_url('admin/ruangan/tambah') ?>" class="btn-primary">
        + Tambah Ruangan
    </a>
</div>

<div class="account-table-card">

    <div class="table-heading">
        <h2>Daftar Ruangan</h2>
        <span>Data fasilitas kampus</span>
    </div>

    <div class="table-wrapper">
        <table class="account-table">
            <thead>
                <tr>
                    <th>No.</th>
                    <th>Nama Ruangan</th>
                    <th>Gedung / Lokasi</th>
                    <th>Kapasitas</th>
                    <th>Pengelola</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($ruangan as $item): ?>
                    <tr>
                        <td><?= esc($item['id_ruangan']) ?></td>
                        <td><?= esc($item['nama_ruangan']) ?></td>
                        <td><?= esc($item['gedung_lokasi']) ?></td>
                        <td><?= esc($item['kapasitas']) ?> orang</td>
                        <td><?= esc($item['pengelola'] ?? '-') ?></td>
                        <td><?= esc($item['status_aktif']) ?></td>                        
                        <td>
                            <a
                                href="<?= base_url('admin/ruangan/edit/' . $item['id_ruangan']) ?>"
                                class="btn-secondary"
                            >
                                Edit
                            </a>
                            <form
                                action="<?= base_url('admin/ruangan/hapus/' . $item['id_ruangan']) ?>"
                                method="post"
                                style="display: inline;"
                                onsubmit="return confirm('Yakin ingin menghapus ruangan ini?')"
                            >
                                <?= csrf_field() ?>

                                <button type="submit" class="btn-danger">
                                    Hapus
                                </button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>

</div>

<div class="authority-notice">
    <div class="notice-icon">◷</div>

    <div>
        <strong>Informasi pengelolaan ruangan</strong>
        <p>
            Data ruangan digunakan sebagai dasar pemeriksaan
            ketersediaan dan bentrokan jadwal peminjaman.
        </p>
    </div>
</div>

<?= $this->endSection() ?>

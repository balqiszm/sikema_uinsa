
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

    <button class="primary-button" type="button">
        + Tambah Ruangan
    </button>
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
                <tr>
                    <td>1</td>
                    <td>Ruang Seminar</td>
                    <td>Gedung Terpadu</td>
                    <td>100 orang</td>
                    <td>Fakultas</td>
                    <td>
                        <button class="table-action" type="button">
                            Detail
                        </button>
                    </td>
                </tr>

                <tr>
                    <td>2</td>
                    <td>Ruang Kelas 1</td>
                    <td>Gedung Fakultas</td>
                    <td>40 orang</td>
                    <td>Fakultas</td>
                    <td>
                        <button class="table-action" type="button">
                            Detail
                        </button>
                    </td>
                </tr>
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

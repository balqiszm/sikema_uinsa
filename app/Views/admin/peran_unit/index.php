
<?= $this->extend('layouts/main') ?>

<?= $this->section('title') ?>
Peran & Unit
<?= $this->endSection() ?>

<?= $this->section('content') ?>

<div class="page-heading">
    <h1>Peran & Unit Organisasi</h1>
    <p>Kelola peran pengguna dan unit organisasi SI-KEMA.</p>
</div>

<div class="management-grid">

    <!-- Pengelolaan Peran -->
    <section class="management-card">
        <div class="management-header">
            <div>
                <h2>Peran Pengguna</h2>
                <p>Daftar peran yang tersedia dalam sistem.</p>
            </div>

            <button class="primary-button" type="button">
                + Tambah Peran
            </button>
        </div>

        <div class="table-wrapper">
            <table class="account-table">
                <thead>
                    <tr>
                        <th>No.</th>
                        <th>Nama Peran</th>
                        <th>Keterangan</th>
                    </tr>
                </thead>

                <tbody>
                    <tr>
                        <td>1</td>
                        <td>Pengaju</td>
                        <td>Mengajukan dan mengelola kegiatan organisasi.</td>
                    </tr>
                    <tr>
                        <td>2</td>
                        <td>Prodi</td>
                        <td>Memeriksa pengajuan sesuai kewenangan Prodi.</td>
                    </tr>
                    <tr>
                        <td>3</td>
                        <td>Fakultas</td>
                        <td>Memeriksa pengajuan sesuai kewenangan Fakultas.</td>
                    </tr>
                    <tr>
                        <td>4</td>
                        <td>Wakil Rektor</td>
                        <td>Memeriksa pengajuan tingkat universitas.</td>
                    </tr>
                    <tr>
                        <td>5</td>
                        <td>Admin</td>
                        <td>Mengelola akun dan data pendukung sistem.</td>
                    </tr>
                </tbody>
            </table>
        </div>
    </section>

    <!-- Pengelolaan Unit -->
    <section class="management-card">
        <div class="management-header">
            <div>
                <h2>Unit Organisasi</h2>
                <p>Daftar organisasi yang terdaftar dalam sistem.</p>
            </div>

            <button class="primary-button" type="button">
                + Tambah Unit
            </button>
        </div>

        <div class="table-wrapper">
            <table class="account-table">
                <thead>
                    <tr>
                        <th>No.</th>
                        <th>Nama Unit</th>
                        <th>Tingkat</th>
                    </tr>
                </thead>

                <tbody>
                    <tr>
                        <td>1</td>
                        <td>HIMA Sistem Informasi</td>
                        <td>Program Studi</td>
                    </tr>
                    <tr>
                        <td>2</td>
                        <td>UKM Universitas</td>
                        <td>Universitas</td>
                    </tr>
                    <tr>
                        <td>3</td>
                        <td>DEMA Fakultas</td>
                        <td>Fakultas</td>
                    </tr>
                </tbody>
            </table>
        </div>
    </section>

</div>

<div class="authority-notice">
    <div class="notice-icon">◷</div>

    <div>
        <strong>Pengaturan jalur pemeriksa</strong>
        <p>
            Peran dan unit organisasi digunakan untuk menentukan
            kewenangan pemeriksaan pengajuan sesuai struktur SI-KEMA.
        </p>
    </div>
</div>

<?= $this->endSection() ?>

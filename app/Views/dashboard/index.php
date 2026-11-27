
<?= $this->extend('layouts/main') ?>

<?= $this->section('title') ?>
Beranda Admin
<?= $this->endSection() ?>

<?= $this->section('content') ?>

<h2>
    Selamat datang,
    <?= esc(session()->get('nama') ?? 'Pengguna') ?>!
</h2>

<p>
    Kamu login sebagai
    <?= esc(session()->get('nama_role') ?? '-') ?>.
</p>

<div class="page-heading">
    <h1>Beranda Admin</h1>
    <p>Ringkasan akun, unit organisasi, dan data pendukung sistem.</p>
</div>

<!-- Statistik -->
<div class="stats-grid">

    <div class="stat-card">
        <strong class="stat-number">24</strong>
        <span>Akun Aktif</span>
    </div>

    <div class="stat-card">
        <strong class="stat-number orange">3</strong>
        <span>Akun Nonaktif</span>
    </div>

    <div class="stat-card">
        <strong class="stat-number blue">9</strong>
        <span>Unit Organisasi</span>
    </div>

    <div class="stat-card">
        <strong class="stat-number">6</strong>
        <span>Ruangan</span>
    </div>

</div>

<!-- Kelola Cepat -->
<section class="quick-section">

    <h2>Kelola Cepat</h2>

    <div class="quick-grid">

        <article class="quick-card">
            <div class="quick-icon">♧</div>

            <div class="quick-info">
                <h3>Kelola Akun</h3>
                <p>Buat, ubah, dan nonaktifkan akun pengguna.</p>

                <a href="#" class="action-button">
                    Buka <span>→</span>
                </a>
            </div>
        </article>

        <article class="quick-card">
            <div class="quick-icon">▱</div>

            <div class="quick-info">
                <h3>Peran &amp; Unit</h3>
                <p>Atur peran dan jalur pemeriksa unit organisasi.</p>

                <a href="#" class="action-button">
                    Buka <span>→</span>
                </a>
            </div>
        </article>

        <article class="quick-card">
            <div class="quick-icon">♙</div>

            <div class="quick-info">
                <h3>Data Ruangan</h3>
                <p>Kelola data ruangan untuk cek ketersediaan.</p>

                <a href="#" class="action-button">
                    Buka <span>→</span>
                </a>
            </div>
        </article>

    </div>
</section>

<!-- Batas kewenangan -->
<div class="authority-notice">
    <div class="notice-icon">◷</div>

    <div>
        <strong>Batas kewenangan Admin</strong>
        <p>
            Admin mengelola akun, peran, unit organisasi, dan data ruangan.
            Admin tidak ikut memutuskan persetujuan pengajuan (SRS 2.7).
        </p>
    </div>
</div>

<?= $this->endSection() ?>

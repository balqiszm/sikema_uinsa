
<?= $this->extend('layouts/main') ?>

<?= $this->section('title') ?>
Dashboard Admin
<?= $this->endSection() ?>

<?= $this->section('content') ?>

<div class="page-heading">
    <h1>Dashboard Admin</h1>
    <p>Selamat datang, <?= esc(session()->get('nama') ?? 'Admin') ?>. Ringkasan data akun, unit organisasi, dan ruangan.</p>
</div>

<div class="stats-grid">
    <div class="stat-card">
        <strong class="stat-number"><?= (int) ($stats['active_users'] ?? 0) ?></strong>
        <span>Akun Aktif</span>
    </div>
    <div class="stat-card">
        <strong class="stat-number orange"><?= (int) ($stats['inactive_users'] ?? 0) ?></strong>
        <span>Akun Nonaktif</span>
    </div>
    <div class="stat-card">
        <strong class="stat-number blue"><?= (int) ($stats['active_organizations'] ?? 0) ?></strong>
        <span>Unit Aktif</span>
    </div>
    <div class="stat-card">
        <strong class="stat-number"><?= (int) ($stats['active_rooms'] ?? 0) ?></strong>
        <span>Ruangan Aktif</span>
    </div>
</div>

<section class="quick-section">
    <h2>Kelola Cepat</h2>
    <div class="quick-grid">
        <article class="quick-card">
            <div class="quick-icon">♧</div>
            <div class="quick-info">
                <h3>Kelola Akun</h3>
                <p>Buat, ubah, dan nonaktifkan akun pengguna.</p>
                <a href="<?= base_url('admin/akun') ?>" class="action-button">
                    Buka <span>→</span>
                </a>
            </div>
        </article>
        <article class="quick-card">
            <div class="quick-icon">▱</div>
            <div class="quick-info">
                <h3>Peran &amp; Unit</h3>
                <p>Atur peran dan jalur pemeriksa unit organisasi.</p>
                <a href="<?= base_url('admin/peran-unit') ?>" class="action-button">
                    Buka <span>→</span>
                </a>
            </div>
        </article>
        <article class="quick-card">
            <div class="quick-icon">♙</div>
            <div class="quick-info">
                <h3>Data Ruangan</h3>
                <p>Kelola data ruangan untuk cek ketersediaan.</p>
                <a href="<?= base_url('admin/ruangan') ?>" class="action-button">
                    Buka <span>→</span>
                </a>
            </div>
        </article>
    </div>
</section>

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

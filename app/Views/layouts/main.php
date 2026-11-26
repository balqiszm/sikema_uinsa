
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $this->renderSection('title') ?> | SI-KEMA</title>

    <link rel="stylesheet" href="<?= base_url('assets/css/style.css') ?>">
</head>
<body>

<div class="app-shell">

    <aside class="sidebar">
        <div class="brand">
            <div class="brand-logo">✿</div>
            <div>
                <strong>SI-KEMA</strong>
                <small>UINSA</small>
            </div>
        </div>

        <nav class="sidebar-nav">
            <a href="<?= base_url('dashboard') ?>"
                class="nav-link <?= uri_string() === 'dashboard' ? 'active' : '' ?>">
                <span class="nav-icon">⌂</span>
                <span>Beranda</span>
            </a>

            <a href="<?= base_url('admin/akun') ?>"
                class="nav-link <?= uri_string() === 'admin/akun' ? 'active' : '' ?>">
                <span class="nav-icon">♧</span>
                <span>Kelola Akun</span>
            </a>

            <a href="<?= base_url('admin/peran-unit') ?>"
                class="nav-link <?= uri_string() === 'admin/peran-unit' ? 'active' : '' ?>">
                <span class="nav-icon">▱</span>
                <span>Peran &amp; Unit</span>
            </a>

            <a href="<?= base_url('admin/ruangan') ?>"
                class="nav-link <?= uri_string() === 'admin/ruangan' ? 'active' : '' ?>">
                <span class="nav-icon">♙</span>
                <span>Data Ruangan</span>
            </a>
        </nav>

        <a href="<?= base_url('login') ?>" class="logout-link">
            <span class="nav-icon">⇥</span>
            <span>Keluar</span>
        </a>
    </aside>

    <main class="main-area">

        <header class="topbar">
            <div class="topbar-right">
                <button class="notification-button" type="button" aria-label="Notifikasi">
                    ♧
                    <span class="notification-dot"></span>
                </button>

                <div class="profile">
                    <div class="profile-avatar">AD</div>
                    <div class="profile-text">
                        <strong>Admin SI-KEMA</strong>
                        <small>Pengelola Sistem</small>
                    </div>
                </div>
            </div>
        </header>

        <section class="page-content">
            <?= $this->renderSection('content') ?>
        </section>

        <footer class="app-footer">
            <span>Layar 02 / 10 · Fitur SRS 1.5 - 2.7</span>
            <span>SI-KEMA UINSA · Prototype Admin</span>
        </footer>

    </main>

</div>

</body>
</html>

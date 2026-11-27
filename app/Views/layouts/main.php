<?php
$roleId = (int) session()->get('id_role');
$unreadCount = 0;
if ($roleId === 1 && session()->get('id_pengguna')) {
    $unreadCount = \Config\Database::connect()
        ->table('notifikasi')
        ->where('id_penerima', (int) session()->get('id_pengguna'))
        ->where('status_baca', 'Belum Dibaca')
        ->countAllResults();
}
$uri = uri_string();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $this->renderSection('title') ?> | SI-KEMA</title>

    <link rel="stylesheet" href="<?= base_url('assets/css/style.css') ?>?v=<?= @filemtime(FCPATH . 'assets/css/style.css') ?: '1' ?>">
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
                class="nav-link <?= $uri === 'dashboard' ? 'active' : '' ?>">
                <span class="nav-icon">⌂</span>
                <span>Beranda</span>
            </a>

<?php if ($roleId === 1): ?>
            <a href="<?= base_url('pengaju/peminjaman') ?>"
                class="nav-link <?= str_starts_with($uri, 'pengaju/peminjaman') ? 'active' : '' ?>">
                <span class="nav-icon">◫</span>
                <span>Peminjaman Ruangan</span>
            </a>

            <a href="<?= base_url('pengaju/pengajuan') ?>"
                class="nav-link <?= (str_starts_with($uri, 'pengaju/pengajuan') || str_starts_with($uri, 'pengaju/kegiatan')) ? 'active' : '' ?>">
                <span class="nav-icon">▤</span>
                <span>Pengajuan Saya</span>
            </a>

            <a href="<?= base_url('pengaju/sk-dana') ?>"
                class="nav-link <?= str_starts_with($uri, 'pengaju/sk-dana') ? 'active' : '' ?>">
                <span class="nav-icon">▷</span>
                <span>SK, Dana &amp; Pelaksanaan</span>
            </a>

            <a href="<?= base_url('pengaju/lpj') ?>"
                class="nav-link <?= str_starts_with($uri, 'pengaju/lpj') ? 'active' : '' ?>">
                <span class="nav-icon">◪</span>
                <span>LPJ</span>
            </a>

            <a href="<?= base_url('pengaju/notifikasi') ?>"
                class="nav-link <?= str_starts_with($uri, 'pengaju/notifikasi') ? 'active' : '' ?>">
                <span class="nav-icon">⍾</span>
                <span>Notifikasi</span>
                <?php if ($unreadCount > 0): ?>
                    <span class="nav-badge"><?= $unreadCount ?></span>
                <?php endif; ?>
            </a>
<?php endif; ?>

<?php if ($roleId === 5): ?>
            <a href="<?= base_url('admin/akun') ?>"
                class="nav-link <?= $uri === 'admin/akun' ? 'active' : '' ?>">
                <span class="nav-icon">♧</span>
                <span>Kelola Akun</span>
            </a>

            <a href="<?= base_url('admin/peran-unit') ?>"
                class="nav-link <?= $uri === 'admin/peran-unit' ? 'active' : '' ?>">
                <span class="nav-icon">▱</span>
                <span>Peran &amp; Unit</span>
            </a>

            <a href="<?= base_url('admin/ruangan') ?>"
                class="nav-link <?= $uri === 'admin/ruangan' ? 'active' : '' ?>">
                <span class="nav-icon">♙</span>
                <span>Data Ruangan</span>
            </a>
<?php endif; ?>
        </nav>

        <a href="<?= base_url('logout') ?>" class="logout-link">
            <span class="nav-icon">⇥</span>
            <span>Keluar</span>
        </a>
    </aside>

    <main class="main-area">

        <header class="topbar">
            <?php if ($roleId === 1): ?>
                <form action="<?= base_url('pengaju/pengajuan') ?>" method="get" class="search-box">
                    <span class="search-icon">⌕</span>
                    <input type="text" name="q" value="<?= esc((string) request()->getGet('q')) ?>" placeholder="Cari fitur atau pengajuan di SI-KEMA..." aria-label="Pencarian">
                </form>
            <?php else: ?>
                <div class="search-box">
                    <span class="search-icon">⌕</span>
                    <input type="text" placeholder="Cari kegiatan atau pengajuan..." aria-label="Pencarian">
                </div>
            <?php endif; ?>

            <div class="topbar-right">
                <?php if ($roleId === 1): ?>
                    <a href="<?= base_url('pengaju/notifikasi') ?>" class="notification-button" aria-label="Notifikasi" style="text-decoration: none;">
                        ⍾
                        <?php if ($unreadCount > 0): ?>
                            <span class="notification-dot"></span>
                        <?php endif; ?>
                    </a>
                <?php else: ?>
                    <button class="notification-button" type="button" aria-label="Notifikasi">
                        ♧
                        <span class="notification-dot"></span>
                    </button>
                <?php endif; ?>

                <div class="profile">
                    <div class="profile-avatar">
                        <?= strtoupper(substr(session()->get('nama') ?? 'U', 0, 2)) ?>
                    </div>

                    <div class="profile-text">
                        <strong>
                            <?= esc(session()->get('nama') ?? 'Pengguna') ?>
                        </strong>

                        <small>
                            <?= esc(session()->get('nama_role') ?? '-') ?>
                        </small>
                    </div>
                </div>
            </div>
        </header>

        <section class="page-content">
            <?= $this->renderSection('content') ?>
        </section>

        <footer class="app-footer">
            <span>SI-KEMA UINSA · <?= $roleId === 1 ? 'Portal Pengaju' : 'Portal ' . esc(session()->get('nama_role') ?? 'Pengguna') ?></span>
            <span>
                <?= esc(session()->get('nama') ?? 'Pengguna') ?>
                (<?= esc(session()->get('nama_role') ?? '-') ?>)
            </span>
            <a href="<?= base_url('logout') ?>" class="nav-link">
                Logout
            </a>
        </footer>

    </main>

</div>

</body>
</html>

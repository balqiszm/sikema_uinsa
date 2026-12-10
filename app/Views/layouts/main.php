<?php
$roleId = (int) session()->get('id_role');
$unreadCount = 0;
if (in_array($roleId, [1, 2, 3, 4], true) && session()->get('id_pengguna')) {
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

    <link rel="icon" type="image/png" href="<?= base_url('assets/img/logo-si-kema.png') ?>?v=<?= @filemtime(FCPATH . 'assets/img/logo-si-kema.png') ?: '1' ?>">
    <link rel="stylesheet" href="<?= base_url('assets/css/style.css') ?>?v=<?= @filemtime(FCPATH . 'assets/css/style.css') ?: '1' ?>">
</head>
<body>
<?php
$flashMessages = [];
foreach (['success' => 'Berhasil', 'error' => 'Gagal', 'warning' => 'Peringatan', 'info' => 'Informasi'] as $type => $title) {
    $message = session()->getFlashdata($type);
    if ($message) {
        $flashMessages[] = ['type' => $type, 'title' => $title, 'message' => (string) $message];
    }
}
if (count($flashMessages) > 1) {
    $priority = ['success' => 4, 'error' => 3, 'warning' => 2, 'info' => 1];
    usort($flashMessages, static fn (array $a, array $b): int =>
        ($priority[$b['type']] ?? 0) <=> ($priority[$a['type']] ?? 0)
    );
    $flashMessages = [array_shift($flashMessages)];
}
?>
<div id="si-toast-container" class="si-toast-container" aria-live="polite" aria-atomic="true"></div>
<div class="si-dialog-overlay" id="si-confirm-dialog" hidden>
    <div class="si-dialog" role="dialog" aria-modal="true" aria-labelledby="si-dialog-title">
        <div class="si-dialog-icon">!</div>
        <h2 id="si-dialog-title">Konfirmasi tindakan</h2>
        <p id="si-dialog-message"></p>
        <div class="si-dialog-actions">
            <button type="button" class="si-btn si-btn-cancel" data-dialog-cancel>Batal</button>
            <button type="button" class="si-btn si-btn-danger" data-dialog-confirm>Konfirmasi</button>
        </div>
    </div>
</div>

<div class="app-shell">

    <aside class="sidebar">
        <div class="brand">
            <div class="brand-logo">
                <img src="<?= base_url('assets/img/logo-si-kema.png') ?>?v=<?= @filemtime(FCPATH . 'assets/img/logo-si-kema.png') ?: '1' ?>" alt="Logo SI-KEMA UINSA">
            </div>
            <div>
                <strong>SI-KEMA</strong>
                <small>UINSA</small>
            </div>
        </div>

        <nav class="sidebar-nav">
<?php if (!in_array($roleId, [2, 3, 4], true)): ?>
            <a href="<?= base_url('dashboard') ?>"
                class="nav-link <?= $uri === 'dashboard' ? 'active' : '' ?>">
                <span class="nav-icon">⌂</span>
                <span>Beranda</span>
            </a>
<?php endif; ?>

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
                <span>SK &amp; Pelaksanaan</span>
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

            <a href="<?= base_url('pengaju/profil') ?>"
                class="nav-link <?= str_starts_with($uri, 'pengaju/profil') ? 'active' : '' ?>">
                <span class="nav-icon">◉</span>
                <span>Profil Saya</span>
            </a>
<?php endif; ?>

<?php if (in_array($roleId, [2, 3, 4], true)): ?>
<?php
$isDetailUri = str_starts_with($uri, 'pemeriksa/proposal')
    || str_starts_with($uri, 'pemeriksa/ruangan')
    || str_starts_with($uri, 'pemeriksa/dana')
    || str_starts_with($uri, 'pemeriksa/lpj');
$isRiwayatNav = str_starts_with($uri, 'pemeriksa/riwayat')
    || ($isDetailUri && (string) request()->getGet('from') === 'riwayat');
?>
            <a href="<?= base_url('pemeriksa') ?>"
                class="nav-link <?= ($uri === 'pemeriksa' || $uri === 'dashboard') ? 'active' : '' ?>">
                <span class="nav-icon">⌂</span>
                <span>Dashboard <?= esc(session()->get('nama_role') ?? 'Pemeriksa') ?></span>
            </a>

            <a href="<?= base_url('pemeriksa/tugas') ?>"
                class="nav-link <?= (!$isRiwayatNav && (str_starts_with($uri, 'pemeriksa/tugas') || $isDetailUri)) ? 'active' : '' ?>">
                <span class="nav-icon">▤</span>
                <span>Inbox Pemeriksaan</span>
            </a>

            <a href="<?= base_url('pemeriksa/riwayat') ?>"
                class="nav-link <?= $isRiwayatNav ? 'active' : '' ?>">
                <span class="nav-icon">◷</span>
                <span>Riwayat Pemeriksaan</span>
            </a>

            <a href="<?= base_url('pemeriksa/notifikasi') ?>"
                class="nav-link <?= str_starts_with($uri, 'pemeriksa/notifikasi') ? 'active' : '' ?>">
                <span class="nav-icon">⍾</span>
                <span>Notifikasi</span>
                <?php if ($unreadCount > 0): ?>
                    <span class="nav-badge"><?= $unreadCount ?></span>
                <?php endif; ?>
            </a>

<?php if (in_array($roleId, [2, 3, 4], true)): ?>
            <a href="<?= base_url('pemeriksa/profil') ?>"
                class="nav-link <?= str_starts_with($uri, 'pemeriksa/profil') ? 'active' : '' ?>">
                <span class="nav-icon">◉</span>
                <span>Profil Saya</span>
            </a>
<?php endif; ?>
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

        <a href="<?= base_url('logout') ?>" class="logout-link" data-confirm-logout>
            <span class="nav-icon">⇥</span>
            <span>Keluar</span>
        </a>
    </aside>

    <main class="main-area">

        <header class="topbar">
            <div class="topbar-spacer" aria-hidden="true"></div>
            <div class="topbar-right">
                <?php if (in_array($roleId, [1, 2, 3, 4], true)): ?>
                    <a href="<?= base_url($roleId === 1 ? 'pengaju/notifikasi' : 'pemeriksa/notifikasi') ?>" class="notification-button" aria-label="Notifikasi" style="text-decoration: none;">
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

                <div class="profile-menu">
                    <button type="button" class="profile profile-trigger" aria-haspopup="true" aria-expanded="false" aria-controls="profile-dropdown">
                        <div class="profile-avatar">
                            <?= strtoupper(substr(session()->get('nama') ?? 'U', 0, 2)) ?>
                        </div>
                        <div class="profile-text">
                            <strong><?= esc(session()->get('nama') ?? 'Pengguna') ?></strong>
                            <small><?= esc(session()->get('nama_role') ?? '-') ?></small>
                        </div>
                    </button>
                    <div class="profile-dropdown" id="profile-dropdown" hidden>
                        <a href="<?= base_url(in_array($roleId, [2, 3, 4], true) ? 'pemeriksa/profil' : ($roleId === 1 ? 'pengaju/profil' : 'admin/akun')) ?>">◉ <span>Profil</span></a>
                        <a href="<?= base_url('logout') ?>" data-confirm-logout>⇥ <span>Logout</span></a>
                    </div>
                </div>
            </div>
        </header>
        <script>
        (() => {
            const trigger = document.querySelector('.profile-trigger');
            const menu = document.getElementById('profile-dropdown');
            if (!trigger || !menu) return;
            const close = () => { menu.hidden = true; trigger.setAttribute('aria-expanded', 'false'); };
            trigger.addEventListener('click', (event) => { event.stopPropagation(); menu.hidden = !menu.hidden; trigger.setAttribute('aria-expanded', String(!menu.hidden)); });
            menu.addEventListener('click', () => close());
            document.addEventListener('click', (event) => { if (!event.target.closest('.profile-menu')) close(); });
            document.addEventListener('keydown', (event) => { if (event.key === 'Escape') { close(); trigger.focus(); } });
        })();
        </script>

        <section class="page-content">
            <?= $this->renderSection('content') ?>
        </section>

        <footer class="app-footer">
            <span>SI-KEMA UINSA · <?= $roleId === 1 ? 'Portal Pengaju' : 'Portal ' . esc(session()->get('nama_role') ?? 'Pengguna') ?></span>
            <span>
                <?= esc(session()->get('nama') ?? 'Pengguna') ?>
                (<?= esc(session()->get('nama_role') ?? '-') ?>)
            </span>
            <a href="<?= base_url('logout') ?>" class="nav-link" data-confirm-logout>
                Logout
            </a>
        </footer>

    </main>

</div>

<script>
(() => {
    const container = document.getElementById('si-toast-container');
    const flashMessages = <?= json_encode($flashMessages, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>;
    const icons = {success: '✓', error: '!', warning: '⚠', info: 'i'};
    const showToast = ({type = 'info', title = 'Informasi', message = ''}) => {
        const toast = document.createElement('div');
        toast.className = `si-toast si-toast-${type}`;
        toast.innerHTML = `<span class="si-toast-icon">${icons[type] || icons.info}</span><div><strong></strong><p></p></div><button type="button" aria-label="Tutup notifikasi">×</button>`;
        toast.querySelector('strong').textContent = title;
        toast.querySelector('p').textContent = message;
        toast.querySelector('button').addEventListener('click', () => toast.remove());
        container.appendChild(toast);
        if (type !== 'error' && type !== 'warning') setTimeout(() => toast.remove(), 4500);
    };
    flashMessages.forEach(showToast);
    window.siToast = showToast;

    const overlay = document.getElementById('si-confirm-dialog');
    const message = document.getElementById('si-dialog-message');
    let pending = null;
    const closeDialog = () => { overlay.hidden = true; pending = null; };
    const openDialog = (text, callback) => { message.textContent = text; pending = callback; overlay.hidden = false; overlay.querySelector('[data-dialog-confirm]').focus(); };
    overlay.querySelector('[data-dialog-cancel]').addEventListener('click', closeDialog);
    overlay.querySelector('[data-dialog-confirm]').addEventListener('click', () => { const callback = pending; closeDialog(); if (callback) callback(); });
    document.addEventListener('keydown', (event) => { if (event.key === 'Escape' && !overlay.hidden) closeDialog(); });
    document.querySelectorAll('[data-confirm-logout]').forEach((link) => link.addEventListener('click', (event) => {
        event.preventDefault(); openDialog('Apakah Anda yakin ingin keluar dari SI-KEMA?', () => { window.location.href = link.href; });
    }));
    document.querySelectorAll('form[onsubmit*="confirm"], [onclick*="confirm("]').forEach((element) => {
        const text = (element.getAttribute('onsubmit') || element.getAttribute('onclick') || '').match(/confirm\(['"]([^'"]+)/)?.[1];
        if (!text) return;
        element.removeAttribute(element.hasAttribute('onsubmit') ? 'onsubmit' : 'onclick');
        element.addEventListener('submit', (event) => { event.preventDefault(); openDialog(text, () => element.submit()); });
    });
})();
</script>

</body>
</html>

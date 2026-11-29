<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#064e3b">
    <title>Masuk | SI-KEMA UINSA</title>
    <link rel="stylesheet" href="<?= base_url('assets/css/style.css') ?>">
</head>
<body class="login-page">
    <main class="login-shell">
        <section class="login-showcase" aria-label="Tentang SI-KEMA">
            <a class="login-brand" href="<?= base_url() ?>" aria-label="SI-KEMA UINSA">
                <span class="login-brand-mark" aria-hidden="true">
                    <svg viewBox="0 0 32 32" fill="none">
                        <path d="M7 23.5 15.8 7l9.1 16.5h-5.1l-4.1-7.7-4.1 7.7H7Z" fill="currentColor"/>
                        <path d="M12.1 23.5h13.1" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"/>
                    </svg>
                </span>
                <span>
                    <strong>SI-KEMA</strong>
                    <small>UIN SUNAN AMPEL SURABAYA</small>
                </span>
            </a>

            <div class="login-showcase-copy">
                <span class="login-eyebrow"><span aria-hidden="true"></span> PORTAL KEGIATAN MAHASISWA</span>
                <h1>Rencanakan kegiatan.<br>Wujudkan dampaknya.</h1>
                <p>Kelola pengajuan kegiatan, peminjaman ruang, hingga laporan pertanggungjawaban dalam satu portal terpadu.</p>
            </div>

            <div class="login-highlights" aria-label="Layanan SI-KEMA">
                <div class="login-highlight">
                    <span class="login-highlight-icon" aria-hidden="true">
                        <svg viewBox="0 0 24 24" fill="none">
                            <path d="M7 3.75h7l4 4v12.5H7a2 2 0 0 1-2-2v-12.5a2 2 0 0 1 2-2Z" stroke="currentColor" stroke-width="1.7" stroke-linejoin="round"/>
                            <path d="M14 4v4h4M8.5 12h6.5M8.5 15.5h6.5" stroke="currentColor" stroke-width="1.7" stroke-linecap="round"/>
                        </svg>
                    </span>
                    <span><strong>Pengajuan terarah</strong><small>Proses kegiatan lebih tertata</small></span>
                </div>
                <div class="login-highlight">
                    <span class="login-highlight-icon" aria-hidden="true">
                        <svg viewBox="0 0 24 24" fill="none">
                            <path d="M12 3.5 19 6v5.3c0 4.3-2.9 7.4-7 9.2-4.1-1.8-7-4.9-7-9.2V6l7-2.5Z" stroke="currentColor" stroke-width="1.7" stroke-linejoin="round"/>
                            <path d="m9 12 2 2 4-4" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"/>
                        </svg>
                    </span>
                    <span><strong>Alur transparan</strong><small>Pantau status setiap tahapan</small></span>
                </div>
            </div>

            <div class="login-showcase-footer">
                <span>TERPADU</span><i aria-hidden="true"></i><span>TRANSPARAN</span><i aria-hidden="true"></i><span>AKUNTABEL</span>
            </div>
        </section>

        <section class="login-content" aria-labelledby="login-title">
            <div class="login-card">
                <div class="login-mobile-brand" aria-hidden="true">
                    <span class="login-brand-mark">
                        <svg viewBox="0 0 32 32" fill="none">
                            <path d="M7 23.5 15.8 7l9.1 16.5h-5.1l-4.1-7.7-4.1 7.7H7Z" fill="currentColor"/>
                            <path d="M12.1 23.5h13.1" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"/>
                        </svg>
                    </span>
                    <strong>SI-KEMA <small>UINSA</small></strong>
                </div>
                <span class="login-card-label">AKSES PORTAL</span>
                <h2 id="login-title">Selamat datang</h2>
                <p class="login-intro">Masuk dengan akun SI-KEMA untuk melanjutkan.</p>

                <?php if (session()->getFlashdata('error')): ?>
                    <div class="login-alert login-alert-error" role="alert">
                        <span class="login-alert-icon" aria-hidden="true">!</span>
                        <span><?= esc(session()->getFlashdata('error')) ?></span>
                    </div>
                <?php endif; ?>

                <?php if (session()->getFlashdata('success')): ?>
                    <div class="login-alert login-alert-success" role="status">
                        <span class="login-alert-icon" aria-hidden="true">✓</span>
                        <span><?= esc(session()->getFlashdata('success')) ?></span>
                    </div>
                <?php endif; ?>

                <form class="login-form" action="<?= base_url('login/proses') ?>" method="post">
                    <?= csrf_field() ?>

                    <div class="login-field">
                        <label for="username_email">Email atau nama pengguna</label>
                        <div class="login-input-wrap">
                            <svg viewBox="0 0 24 24" fill="none" aria-hidden="true">
                                <circle cx="12" cy="8" r="3.25" stroke="currentColor" stroke-width="1.7"/>
                                <path d="M5.5 19c.6-3 2.8-4.5 6.5-4.5s5.9 1.5 6.5 4.5" stroke="currentColor" stroke-width="1.7" stroke-linecap="round"/>
                            </svg>
                            <input
                                id="username_email"
                                type="text"
                                name="username_email"
                                placeholder="nama@uinsa.ac.id"
                                value="<?= esc(old('username_email')) ?>"
                                autocomplete="username"
                                autocapitalize="none"
                                required
                            >
                        </div>
                    </div>

                    <div class="login-field">
                        <label for="login-password">Kata sandi</label>
                        <div class="login-input-wrap">
                            <svg viewBox="0 0 24 24" fill="none" aria-hidden="true">
                                <rect x="5" y="10" width="14" height="10" rx="2" stroke="currentColor" stroke-width="1.7"/>
                                <path d="M8 10V7.5a4 4 0 0 1 8 0V10m-4 4v2" stroke="currentColor" stroke-width="1.7" stroke-linecap="round"/>
                            </svg>
                            <input
                                id="login-password"
                                type="password"
                                name="password"
                                placeholder="Masukkan kata sandi"
                                autocomplete="current-password"
                                required
                            >
                            <button class="login-password-toggle" type="button" aria-controls="login-password" aria-pressed="false" data-password-toggle>Tampilkan</button>
                        </div>
                    </div>

                    <button class="login-submit" type="submit">
                        <span>Masuk ke portal</span>
                        <svg viewBox="0 0 24 24" fill="none" aria-hidden="true">
                            <path d="M5 12h14m-6-6 6 6-6 6" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>
                        </svg>
                    </button>
                </form>

                <div class="login-help">
                    <span class="login-help-icon" aria-hidden="true">i</span>
                    <p>Kesulitan masuk? Hubungi administrator fakultas atau unit Anda.</p>
                </div>
            </div>
            <footer class="login-footer">© <?= date('Y') ?> SI-KEMA UINSA <span aria-hidden="true">·</span> Sistem Informasi Kegiatan Mahasiswa</footer>
        </section>
    </main>

    <script>
        const passwordInput = document.getElementById('login-password');
        const passwordToggle = document.querySelector('[data-password-toggle]');

        passwordToggle.addEventListener('click', () => {
            const showPassword = passwordInput.type === 'password';
            passwordInput.type = showPassword ? 'text' : 'password';
            passwordToggle.textContent = showPassword ? 'Sembunyikan' : 'Tampilkan';
            passwordToggle.setAttribute('aria-pressed', String(showPassword));
        });
    </script>
</body>
</html>

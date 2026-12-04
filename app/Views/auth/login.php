<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#005B46">
    <title>Masuk | SI-KEMA UINSA</title>
    <link rel="icon" type="image/png" href="<?= base_url('assets/img/logo-si-kema.png') ?>?v=<?= @filemtime(FCPATH . 'assets/img/logo-si-kema.png') ?: '1' ?>">
    <link rel="stylesheet" href="<?= base_url('assets/css/style.css') ?>?v=<?= @filemtime(FCPATH . 'assets/css/style.css') ?: '1' ?>">
</head>
<body class="login-page">
    <main class="login-shell">
        <section class="login-showcase" aria-label="Tentang SI-KEMA">
            <div class="login-showcase-inner">
                <a class="login-brand" href="<?= base_url() ?>" aria-label="SI-KEMA UINSA">
                    <span class="login-brand-mark">
                        <img src="<?= base_url('assets/img/logo-si-kema.png') ?>?v=<?= @filemtime(FCPATH . 'assets/img/logo-si-kema.png') ?: '1' ?>" alt="Logo SI-KEMA UINSA" class="login-brand-img">
                    </span>
                    <span class="login-brand-text">
                        <strong>SI-KEMA<br>UINSA</strong>
                        <small>Satu Platform, Banyak Manfaat</small>
                    </span>
                </a>

                <p class="login-description">
                    Sistem informasi untuk mendukung pengelolaan kegiatan organisasi mahasiswa di lingkungan UINSA secara terintegrasi, transparan, dan efisien.
                </p>

                <div class="login-highlights" aria-label="Keunggulan SI-KEMA">
                    <div class="login-highlight">
                        <span class="login-highlight-icon" aria-hidden="true">
                            <svg viewBox="0 0 24 24" fill="none">
                                <polygon points="8 6 18 12 8 18 8 6" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round"/>
                            </svg>
                        </span>
                        <span>Praktis</span>
                    </div>
                    <div class="login-highlight">
                        <span class="login-highlight-icon" aria-hidden="true">
                            <svg viewBox="0 0 24 24" fill="none">
                                <rect x="5" y="11" width="14" height="9" rx="2" stroke="currentColor" stroke-width="1.8"/>
                                <path d="M8 11V8a4 4 0 0 1 8 0v3" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/>
                            </svg>
                        </span>
                        <span>Terpercaya</span>
                    </div>
                    <div class="login-highlight">
                        <span class="login-highlight-icon" aria-hidden="true">
                            <svg viewBox="0 0 24 24" fill="none">
                                <rect x="4" y="5" width="16" height="15" rx="2" stroke="currentColor" stroke-width="1.8"/>
                                <path d="M8 3v4M16 3v4M4 10h16" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/>
                            </svg>
                        </span>
                        <span>Modern</span>
                    </div>
                    <div class="login-highlight">
                        <span class="login-highlight-icon" aria-hidden="true">
                            <svg viewBox="0 0 24 24" fill="none">
                                <circle cx="12" cy="8.5" r="3.2" stroke="currentColor" stroke-width="1.8"/>
                                <path d="M6 19c.7-3 3-4.5 6-4.5s5.3 1.5 6 4.5" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/>
                            </svg>
                        </span>
                        <span>Bersih</span>
                    </div>
                </div>
            </div>
        </section>

        <section class="login-content" aria-labelledby="login-title">
            <div class="login-card">
                <h1 id="login-title">Masuk ke SI-KEMA</h1>
                <p class="login-intro">Gunakan akun yang dikelola Admin</p>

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

                <form class="login-form" action="<?= base_url('login/proses') ?>" method="post" id="login-form">
                    <?= csrf_field() ?>

                    <div class="login-field">
                        <label for="username_email">Username / Email</label>
                        <div class="login-input-wrap">
                            <svg viewBox="0 0 24 24" fill="none" aria-hidden="true">
                                <rect x="3.5" y="5.5" width="17" height="13" rx="2" stroke="currentColor" stroke-width="1.7"/>
                                <path d="m4.5 7 7.5 5.5L19.5 7" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"/>
                            </svg>
                            <input
                                id="username_email"
                                type="text"
                                name="username_email"
                                placeholder="akun@uinsa.ac.id"
                                value="<?= esc(old('username_email')) ?>"
                                autocomplete="username"
                                autocapitalize="none"
                                required
                            >
                        </div>
                    </div>

                    <div class="login-field">
                        <label for="login-password">Kata Sandi</label>
                        <div class="login-input-wrap">
                            <svg viewBox="0 0 24 24" fill="none" aria-hidden="true">
                                <rect x="5" y="10.5" width="14" height="9.5" rx="2" stroke="currentColor" stroke-width="1.7"/>
                                <path d="M8 10.5V7.8a4 4 0 0 1 8 0v2.7" stroke="currentColor" stroke-width="1.7" stroke-linecap="round"/>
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

                    <p class="login-help-text">Lupa akun? Hubungi Admin SI-KEMA.</p>

                    <button class="login-submit" type="submit" id="login-submit-btn">
                        <span class="login-submit-label">Masuk</span>
                        <svg viewBox="0 0 24 24" fill="none" aria-hidden="true">
                            <path d="M5 12h14m-5-5 5 5-5 5" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                        </svg>
                    </button>

                    <p class="login-role-caption">Masuk sebagai HIMA · UKM/DEMA Fakultas · UKM/DEMA Univ.</p>
                </form>
            </div>
        </section>
    </main>

    <footer class="login-srs-footer">
        Layar 01 / 23 · Fitur SRS 1.1 · 1.2 · 1.3 · 1.5
    </footer>

    <script>
        (function () {
            const passwordInput = document.getElementById('login-password');
            const passwordToggle = document.querySelector('[data-password-toggle]');
            const loginForm = document.getElementById('login-form');
            const submitBtn = document.getElementById('login-submit-btn');

            if (passwordToggle && passwordInput) {
                passwordToggle.addEventListener('click', function () {
                    const showPassword = passwordInput.type === 'password';
                    passwordInput.type = showPassword ? 'text' : 'password';
                    passwordToggle.textContent = showPassword ? 'Sembunyikan' : 'Tampilkan';
                    passwordToggle.setAttribute('aria-pressed', String(showPassword));
                });
            }

            if (loginForm && submitBtn) {
                loginForm.addEventListener('submit', function () {
                    const label = submitBtn.querySelector('.login-submit-label');
                    if (label) {
                        label.textContent = 'Memproses...';
                    }
                    submitBtn.disabled = true;
                    submitBtn.classList.add('is-loading');
                });
            }
        })();
    </script>
</body>
</html>

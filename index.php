<?php
declare(strict_types=1);

require_once __DIR__ . '/config/auth.php';

// Tangani aksi logout
if (isset($_GET['aksi']) && $_GET['aksi'] === 'logout') {
    logoutUser();
    clearRememberMe();
    header('Location: index.php?pesan=logout');
    exit;
}

// Pemeriksaan sesi atau cookie ingat saya untuk login otomatis (khusus Pelanggan)
if (!isLoggedIn() && (!isset($_GET['pesan']) || $_GET['pesan'] !== 'logout')) {
    if (checkRememberMe()) {
        if (isAdmin()) {
            logoutUser();
            clearRememberMe();
        } else {
            header('Location: beranda_utama.php');
            exit;
        }
    }
}

// Jika sudah login, arahkan sesuai role
if (isLoggedIn()) {
    if (isAdmin()) {
        header('Location: admin/dashboard.php');
    } else {
        header('Location: beranda_utama.php');
    }
    exit;
}

$csrfToken = generateCsrfToken();
$errorMsg = null;
$successMsg = null;
$rememberedUser = $_COOKIE['aissya_remember_user'] ?? '';
$rememberChecked = !empty($rememberedUser);

if (isset($_GET['pesan'])) {
    if ($_GET['pesan'] === 'gagal') {
        $errorMsg = 'Username atau kata sandi tidak sesuai. Silakan coba kembali.';
    } elseif ($_GET['pesan'] === 'logout') {
        $successMsg = 'Anda berhasil keluar dari sistem.';
    } elseif ($_GET['pesan'] === 'belum_login') {
        $errorMsg = 'Silakan masuk terlebih dahulu untuk mengakses halaman tersebut.';
    } elseif ($_GET['pesan'] === 'terdaftar') {
        $successMsg = 'Pendaftaran akun berhasil! Silakan masuk dengan akun baru Anda.';
    }
}

// Proses submit login
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {
        $errorMsg = 'Sesi keamanan tidak valid (Token CSRF tidak cocok). Silakan muat ulang halaman.';
    } else {
        $username = trim((string)($_POST['username'] ?? ''));
        $password = (string)($_POST['password'] ?? '');
        $remember = isset($_POST['remember_me']) && $_POST['remember_me'] === '1';

        if ($username === '' || $password === '') {
            $errorMsg = 'Username dan kata sandi wajib diisi.';
        } else {
            if (attemptLogin($username, $password)) {
                if (isAdmin()) {
                    // Halaman index.php khusus untuk Pelanggan; Admin wajib masuk lewat login_admin.php
                    logoutUser();
                    clearRememberMe();
                    $errorMsg = 'Kombinasi username dan password salah.';
                } else {
                    $user = currentUser();
                    if ($remember && $user) {
                        setRememberMe($user['username'], $user['id']);
                    } else {
                        clearRememberMe();
                    }
                    header('Location: beranda_utama.php');
                    exit;
                }
            } else {
                $errorMsg = 'Kombinasi username dan password salah.';
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Sistem Informasi Pemesanan & Penjemputan Laundry Online Aissya Laundry Nunukan">
    <title>Masuk - Aissya Laundry</title>

    <!-- Deteksi Instan Preferensi Tema (Light / Dark) -->
    <script>
        (function() {
            const savedTheme = localStorage.getItem('aissya_theme') || 'light';
            document.documentElement.setAttribute('data-theme', savedTheme);
            document.documentElement.setAttribute('data-bs-theme', savedTheme);
        })();
    </script>

    <!-- Google Fonts Plus Jakarta Sans -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css">
    <link rel="stylesheet" href="assets/css/style.css?v=<?= (string)(@filemtime(__DIR__ . '/assets/css/style.css') ?: '1.0'); ?>">

    <style>
        body, html {
            min-height: 100%;
            margin: 0;
            font-family: 'Plus Jakarta Sans', sans-serif;
        }

        .auth-top-bar {
            width: 100%;
            max-width: 520px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 24px;
            z-index: 3;
            position: relative;
        }

        .btn-auth-back {
            background-color: transparent;
            color: #64748b;
            font-size: 0.88rem;
            font-weight: 600;
            text-decoration: none;
            padding: 6px 14px;
            border-radius: 9999px;
            border: 1px solid #cbd5e1;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            transition: all 0.2s ease;
        }

        .btn-auth-back:hover {
            color: #0284c7;
            border-color: #0284c7;
            background-color: rgba(2, 132, 199, 0.05);
        }

        [data-theme="dark"] .btn-auth-back {
            color: #94a3b8;
            border-color: #334155;
        }

        [data-theme="dark"] .btn-auth-back:hover {
            color: #38bdf8;
            border-color: #38bdf8;
            background-color: rgba(56, 189, 248, 0.1);
        }

        .theme-toggle-auth-btn {
            background: transparent;
            border: 1px solid #cbd5e1;
            color: #0284c7;
            width: 38px;
            height: 38px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            transition: all 0.2s ease;
        }

        .theme-toggle-auth-btn:hover {
            border-color: #0284c7;
            background-color: rgba(2, 132, 199, 0.08);
            transform: scale(1.05);
        }

        [data-theme="dark"] .theme-toggle-auth-btn {
            border-color: #334155;
            color: #38bdf8;
        }

        [data-theme="dark"] .theme-toggle-auth-btn:hover {
            border-color: #38bdf8;
            background-color: rgba(56, 189, 248, 0.12);
        }
    </style>
</head>
<body class="auth-wrapper">

    <!-- Animasi Gelembung Sabun di Latar Belakang -->
    <div class="bubble-container" aria-hidden="true">
        <div class="bubble"></div>
        <div class="bubble"></div>
        <div class="bubble"></div>
        <div class="bubble"></div>
        <div class="bubble"></div>
        <div class="bubble"></div>
        <div class="bubble"></div>
    </div>

    <!-- Skip Link Aksesibilitas (Modul 02) -->
    <a href="#login-form" class="skip-link">Lewati ke form masuk</a>

    <!-- Top Action Bar (Kembali ke Beranda & Toggle Tema) -->
    <div class="auth-top-bar anim-header">
        <a href="beranda_utama.php" class="btn-auth-back" title="Kembali ke Beranda Utama">
            <i class="bi bi-arrow-left"></i>
            <span>Beranda Utama</span>
        </a>
        <button type="button" class="theme-toggle-auth-btn" id="authThemeToggle" title="Ganti Mode Terang / Gelap" aria-label="Ganti tema tampilan">
            <i class="bi bi-moon-stars-fill theme-icon"></i>
        </button>
    </div>

    <main id="main-content" class="container position-relative" style="z-index: 2;">
        <div class="row justify-content-center">
            <div class="col-11 col-sm-9 col-md-6 col-lg-5 col-xl-4">

                <!-- Header Branding Sesuai Figma -->
                <header class="text-center mb-4 anim-header">
                    <a href="beranda_utama.php" class="text-decoration-none d-inline-block mb-1">
                        <div class="brand-title-wrap">
                            <span class="brand-text-dark fs-2">AISSYA</span>
                            <span class="brand-text-accent fs-2 ms-1">LAUNDRY</span>
                        </div>
                        <div class="brand-subtag" style="letter-spacing: 2px;">FAST AND CLEAN SERVICE</div>
                    </a>
                    <p class="text-secondary small mb-0 mt-2">Sistem Pemesanan &amp; Penjemputan Laundry Online Nunukan</p>
                </header>

                <!-- Kartu Login Modern -->
                <div class="card auth-card p-4 shadow-lg anim-card">
                    <div class="card-body p-sm-2">
                        
                        <div class="text-center mb-4">
                            <div class="d-inline-flex align-items-center justify-content-center rounded-circle mb-3" style="width: 50px; height: 50px; background-color: rgba(2, 132, 199, 0.1); color: #0284c7;">
                                <i class="bi bi-shield-lock-fill fs-4"></i>
                            </div>
                            <h2 class="auth-card-title mb-1">Silakan Masuk</h2>
                            <p class="auth-card-subtitle">Masukkan akun untuk mengakses sistem pemesanan</p>
                        </div>

                        <!-- Feedback State: Pesan Notifikasi Error / Sukses -->
                        <?php if ($errorMsg): ?>
                            <div class="alert alert-danger py-2 px-3 small d-flex align-items-center mb-3 rounded-3" role="alert">
                                <i class="bi bi-exclamation-triangle-fill me-2 fs-6"></i>
                                <span><?= e($errorMsg) ?></span>
                            </div>
                        <?php endif; ?>

                        <?php if ($successMsg): ?>
                            <div class="alert alert-success py-2 px-3 small d-flex align-items-center mb-3 rounded-3" role="status">
                                <i class="bi bi-check-circle-fill me-2 fs-6"></i>
                                <span><?= e($successMsg) ?></span>
                            </div>
                        <?php endif; ?>

                        <!-- Form Login Pelanggan -->
                        <form id="login-form" action="<?= e(basename($_SERVER['PHP_SELF'] ?? 'index.php')) ?>" method="POST" novalidate>
                            <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                            <!-- Field Username -->
                            <div class="text-start mb-3 anim-delay-1">
                                <label for="inputUsername" class="form-label fw-semibold small mb-1">Username / Email</label>
                                <div class="input-group auth-input-group">
                                    <span class="input-group-text"><i class="bi bi-person-fill"></i></span>
                                    <input type="text" id="inputUsername" name="username" class="form-control" placeholder="Masukkan username atau email" required autocomplete="username" value="<?= e($_POST['username'] ?? $rememberedUser) ?>">
                                </div>
                            </div>

                            <!-- Field Password -->
                            <div class="text-start mb-3 anim-delay-2">
                                <label for="inputPassword" class="form-label fw-semibold small mb-1">Kata Sandi</label>
                                <div class="input-group auth-input-group">
                                    <span class="input-group-text"><i class="bi bi-lock-fill"></i></span>
                                    <input type="password" id="inputPassword" name="password" class="form-control" placeholder="Masukkan kata sandi" required autocomplete="current-password" value="">
                                    <button type="button" class="btn-toggle-password" id="togglePassword" title="Lihat password" aria-label="Tampilkan atau sembunyikan kata sandi" aria-pressed="false">
                                        <i class="bi bi-eye" id="toggleIcon" aria-hidden="true"></i>
                                    </button>
                                </div>
                            </div>

                            <!-- Centang Ingat Saya -->
                            <div class="d-flex justify-content-between align-items-center mb-4 anim-delay-2">
                                <div class="form-check text-start">
                                    <input class="form-check-input" type="checkbox" name="remember_me" id="rememberMe" value="1" <?= $rememberChecked ? 'checked' : '' ?> style="cursor: pointer;">
                                    <label class="form-check-label small user-select-none" for="rememberMe" style="cursor: pointer;">
                                        Ingat Saya di perangkat ini
                                    </label>
                                </div>
                            </div>

                            <!-- Tombol Masuk -->
                            <div class="anim-delay-3">
                                <button type="submit" class="btn btn-auth-submit w-100 d-flex align-items-center justify-content-center gap-2">
                                    <span>Masuk Sekarang</span>
                                    <i class="bi bi-arrow-right fs-5"></i>
                                </button>
                            </div>
                        </form>

                        <!-- Navigasi Daftar Akun -->
                        <div class="border-top pt-3 text-center mt-4 anim-delay-4">
                            <p class="small text-secondary mb-0">
                                Belum punya akun? 
                                <a href="register.php" class="fw-bold text-decoration-none ms-1" style="color: #0284c7;">Silakan Daftar</a>
                            </p>
                        </div>

                    </div>
                </div>

            </div>
        </div>
    </main>

    <footer class="text-center py-3 position-relative" style="z-index: 2;">
        <small class="text-secondary opacity-75">&copy; 2026 Aissya Laundry Nunukan &middot; Proyek Individu Pemrograman Web OBE UBT</small>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Fitur Toggle Lihat / Sembunyikan Password (Modul 05 Event)
        const togglePassword = document.getElementById('togglePassword');
        const inputPassword = document.getElementById('inputPassword');
        const toggleIcon = document.getElementById('toggleIcon');

        if (togglePassword && inputPassword) {
            togglePassword.addEventListener('click', function () {
                const isPassword = inputPassword.getAttribute('type') === 'password';
                inputPassword.setAttribute('type', isPassword ? 'text' : 'password');
                togglePassword.setAttribute('aria-pressed', isPassword ? 'true' : 'false');
                toggleIcon.classList.toggle('bi-eye', !isPassword);
                toggleIcon.classList.toggle('bi-eye-slash', isPassword);
            });
        }

        // Fitur Toggle Tema Light / Dark di Halaman Login
        const authThemeToggle = document.getElementById('authThemeToggle');
        function syncThemeIcons(theme) {
            document.querySelectorAll('.theme-icon').forEach(icon => {
                icon.classList.toggle('bi-moon-stars-fill', theme === 'dark');
                icon.classList.toggle('bi-sun-fill', theme === 'light');
            });
        }

        const currentTheme = localStorage.getItem('aissya_theme') || 'light';
        syncThemeIcons(currentTheme);

        if (authThemeToggle) {
            authThemeToggle.addEventListener('click', function() {
                const active = document.documentElement.getAttribute('data-theme') || 'light';
                const nextTheme = active === 'dark' ? 'light' : 'dark';
                document.documentElement.setAttribute('data-theme', nextTheme);
                document.documentElement.setAttribute('data-bs-theme', nextTheme);
                localStorage.setItem('aissya_theme', nextTheme);
                syncThemeIcons(nextTheme);
            });
        }
    </script>
</body>
</html>
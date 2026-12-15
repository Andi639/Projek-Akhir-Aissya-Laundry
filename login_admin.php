<?php
declare(strict_types=1);

require_once __DIR__ . '/config/auth.php';

// Tangani aksi logout admin
if (isset($_GET['aksi']) && $_GET['aksi'] === 'logout') {
    logoutUser();
    clearRememberMe();
    header('Location: login_admin.php?pesan=logout');
    exit;
}

// Jika sudah login sebagai admin, langsung arahkan ke dashboard admin.
// Jika masih ada sesi pelanggan biasa, bersihkan agar form login admin tetap tampil.
if (isLoggedIn()) {
    if (isAdmin()) {
        header('Location: admin/dashboard.php');
        exit;
    }
    logoutUser();
    clearRememberMe();
}

$csrfToken = generateCsrfToken();
$errorMsg = null;
$successMsg = null;

if (isset($_GET['pesan'])) {
    if ($_GET['pesan'] === 'logout') {
        $successMsg = 'Anda berhasil keluar dari panel Administrator.';
    } elseif ($_GET['pesan'] === 'belum_login') {
        $errorMsg = 'Silakan masuk sebagai Administrator untuk mengakses dashboard pengelola.';
    }
}

// Proses submit login khusus Admin
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {
        $errorMsg = 'Sesi keamanan tidak valid (Token CSRF tidak cocok). Silakan muat ulang halaman.';
    } else {
        $username = trim((string)($_POST['username'] ?? ''));
        $password = (string)($_POST['password'] ?? '');

        if ($username === '' || $password === '') {
            $errorMsg = 'Username dan kata sandi Administrator wajib diisi.';
        } elseif (attemptLogin($username, $password)) {
            if (isAdmin()) {
                header('Location: admin/dashboard.php');
                exit;
            }
            // Tolak akun non-admin pada portal khusus admin
            logoutUser();
            clearRememberMe();
            $errorMsg = 'Kredensial Administrator tidak sesuai. Silakan periksa kembali.';
        } else {
            $errorMsg = 'Kredensial Administrator tidak sesuai. Silakan periksa kembali.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Portal Masuk Khusus Administrator Aissya Laundry Nunukan">
    <title>Login Admin - Aissya Laundry Nunukan</title>

    <script>
        (function() {
            const savedTheme = localStorage.getItem('aissya_theme') || 'light';
            document.documentElement.setAttribute('data-theme', savedTheme);
            document.documentElement.setAttribute('data-bs-theme', savedTheme);
        })();
    </script>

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
        .admin-badge-pill {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            background: #0f172a;
            color: #38bdf8;
            font-size: 0.75rem;
            font-weight: 700;
            letter-spacing: 0.04em;
            text-transform: uppercase;
            padding: 5px 12px;
            border-radius: 9999px;
            margin-bottom: 12px;
        }
        .btn-admin-submit {
            background: linear-gradient(135deg, #0f172a 0%, #1e293b 100%);
            color: #ffffff;
            border: none;
            border-radius: 9999px;
            padding: 12px 20px;
            font-weight: 700;
            transition: transform 0.15s ease, box-shadow 0.2s ease;
            box-shadow: 0 8px 18px -4px rgba(15, 23, 42, 0.4);
        }
        .btn-admin-submit:hover {
            color: #38bdf8;
            transform: translateY(-1px);
            box-shadow: 0 10px 22px -4px rgba(15, 23, 42, 0.5);
        }
    </style>
</head>
<body class="auth-body">

    <div class="auth-bg-bubbles" aria-hidden="true">
        <div class="bubble"></div>
        <div class="bubble"></div>
        <div class="bubble"></div>
        <div class="bubble"></div>
        <div class="bubble"></div>
        <div class="bubble"></div>
        <div class="bubble"></div>
    </div>

    <a href="#admin-login-form" class="skip-link">Lewati ke form masuk admin</a>

    <div class="auth-top-bar anim-header" style="justify-content: flex-end;">
        <button type="button" class="theme-toggle-auth-btn" id="authThemeToggle" title="Ganti Mode Terang / Gelap" aria-label="Ganti tema tampilan">
            <i class="bi bi-moon-stars-fill theme-icon"></i>
        </button>
    </div>

    <main id="main-content" class="container position-relative" style="z-index: 2;">
        <div class="row justify-content-center">
            <div class="col-11 col-sm-9 col-md-6 col-lg-5 col-xl-4">

                <header class="text-center mb-4 anim-header">
                    <a href="beranda_utama.php" class="text-decoration-none d-inline-block mb-1">
                        <div class="brand-title-wrap">
                            <span class="brand-text-dark fs-2">AISSYA</span>
                            <span class="brand-text-accent fs-2 ms-1">LAUNDRY</span>
                        </div>
                        <div class="brand-subtag" style="letter-spacing: 2px;">PORTAL PENGELOLA &amp; ADMIN</div>
                    </a>
                </header>

                <div class="card auth-card p-4 shadow-lg anim-card" style="border-top: 4px solid #0f172a;">
                    <div class="card-body p-sm-2">

                        <div class="text-center mb-4">
                            <span class="admin-badge-pill">
                                <i class="bi bi-shield-lock-fill"></i>
                                <span>Akses Khusus Pengelola</span>
                            </span>
                            <h1 class="auth-card-title mb-1">Login Administrator</h1>
                            <p class="auth-card-subtitle">Kelola antrean cucian, pembayaran, dan katalog layanan</p>
                        </div>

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

                        <form id="admin-login-form" action="login_admin.php" method="POST" novalidate>
                            <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">

                            <div class="text-start mb-3">
                                <label for="inputAdminUser" class="form-label fw-semibold small mb-1">Username / Email Admin</label>
                                <div class="input-group auth-input-group">
                                    <span class="input-group-text"><i class="bi bi-person-badge-fill"></i></span>
                                    <input type="text" id="inputAdminUser" name="username" class="form-control" placeholder="Masukkan username atau email admin" required autocomplete="username" value="<?= e($_POST['username'] ?? '') ?>">
                                </div>
                            </div>

                            <div class="text-start mb-4">
                                <label for="inputAdminPass" class="form-label fw-semibold small mb-1">Kata Sandi Admin</label>
                                <div class="input-group auth-input-group">
                                    <span class="input-group-text"><i class="bi bi-key-fill"></i></span>
                                    <input type="password" id="inputAdminPass" name="password" class="form-control" placeholder="Masukkan kata sandi" required autocomplete="current-password">
                                    <button type="button" class="btn-toggle-password" id="togglePassword" title="Lihat password" aria-label="Tampilkan atau sembunyikan kata sandi" aria-pressed="false">
                                        <i class="bi bi-eye" id="toggleIcon" aria-hidden="true"></i>
                                    </button>
                                </div>
                            </div>

                            <button type="submit" class="btn btn-admin-submit w-100 d-flex align-items-center justify-content-center gap-2">
                                <i class="bi bi-box-arrow-in-right fs-5"></i>
                                <span>Masuk ke Dashboard Admin</span>
                            </button>
                        </form>

                    </div>
                </div>

            </div>
        </div>
    </main>

    <footer class="text-center py-3 position-relative" style="z-index: 2;">
        <small class="text-secondary opacity-75">&copy; 2026 Aissya Laundry Nunukan &middot; Portal Administrator</small>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        const togglePassword = document.getElementById('togglePassword');
        const inputPassword = document.getElementById('inputAdminPass');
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

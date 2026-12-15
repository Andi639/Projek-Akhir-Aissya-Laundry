<?php
declare(strict_types=1);

require_once __DIR__ . '/config/auth.php';

$csrfToken = generateCsrfToken();
$errorMsg = null;
$successMsg = null;

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {
        $errorMsg = 'Sesi keamanan tidak valid (Token CSRF tidak cocok). Silakan muat ulang halaman.';
    } else {
        $nama = trim((string)($_POST['nama'] ?? ''));
    $email = trim((string)($_POST['email'] ?? ''));
    $username = trim((string)($_POST['username'] ?? ''));
    $noHp = trim((string)($_POST['no_hp'] ?? ''));
    $alamat = trim((string)($_POST['alamat'] ?? ''));
    $password = (string)($_POST['password'] ?? '');
    $konfirmasi = (string)($_POST['konfirmasi_password'] ?? '');

    if ($nama === '' || $email === '' || $username === '' || $noHp === '' || $password === '') {
        $errorMsg = 'Seluruh kolom bertanda wajib harus diisi.';
    } elseif (mb_strlen($nama) < 3) {
        $errorMsg = 'Nama lengkap minimal 3 karakter.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errorMsg = 'Format alamat email tidak valid.';
    } elseif (mb_strlen($username) < 3) {
        $errorMsg = 'Username minimal 3 karakter.';
    } elseif (mb_strlen($password) < 4) {
        $errorMsg = 'Kata sandi minimal 4 karakter.';
    } elseif ($password !== $konfirmasi) {
        $errorMsg = 'Konfirmasi kata sandi tidak cocok.';
    } else {
        $pdo = db();
        if ($pdo instanceof PDO) {
            try {
                // Cek apakah email atau username sudah dipakai
                $stmtCheck = $pdo->prepare('SELECT id FROM users WHERE email = :email OR username = :username LIMIT 1');
                $stmtCheck->execute(['email' => $email, 'username' => $username]);
                if ($stmtCheck->fetch()) {
                    $errorMsg = 'Alamat email atau username sudah pernah terdaftar.';
                } else {
                    $passwordHash = password_hash($password, PASSWORD_BCRYPT);
                    $stmtInsert = $pdo->prepare('INSERT INTO users (nama, email, username, password_hash, role, no_hp, alamat) 
                                                 VALUES (:nama, :email, :username, :hash, "pelanggan", :no_hp, :alamat)');
                    $stmtInsert->execute([
                        'nama'     => $nama,
                        'email'    => $email,
                        'username' => $username,
                        'hash'     => $passwordHash,
                        'no_hp'    => $noHp,
                        'alamat'   => $alamat
                    ]);

                    header('Location: index.php?pesan=terdaftar');
                    exit;
                }
            } catch (Exception $e) {
                error_log('[REGISTER_ERROR] ' . $e->getMessage());
                $errorMsg = 'Gagal menyimpan data akun. Silakan coba beberapa saat lagi.';
            }
        } else {
            // Simulasi pendaftaran jika DB offline
            header('Location: index.php?pesan=terdaftar');
            exit;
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
    <meta name="description" content="Pendaftaran Akun Pelanggan Aissya Laundry Nunukan - Layanan Antar-Jemput Laundry Online">
    <title>Daftar Akun Baru - Aissya Laundry</title>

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
            max-width: 680px;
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
    <a href="#register-form" class="skip-link">Lewati ke form pendaftaran</a>

    <!-- Top Action Bar -->
    <div class="auth-top-bar anim-header">
        <a href="index.php" class="btn-auth-back" title="Kembali ke Halaman Masuk">
            <i class="bi bi-arrow-left"></i>
            <span>Kembali ke Masuk</span>
        </a>
        <button type="button" class="theme-toggle-auth-btn" id="authThemeToggle" title="Ganti Mode Terang / Gelap" aria-label="Ganti tema tampilan">
            <i class="bi bi-moon-stars-fill theme-icon"></i>
        </button>
    </div>

    <main id="main-content" class="container position-relative" style="z-index: 2;">
        <div class="row justify-content-center">
            <div class="col-11 col-sm-10 col-md-9 col-lg-7 col-xl-6">

                <!-- Header Branding Sesuai Figma -->
                <header class="text-center mb-4 anim-header">
                    <a href="beranda_utama.php" class="text-decoration-none d-inline-block mb-1">
                        <div class="brand-title-wrap">
                            <span class="brand-text-dark fs-2">AISSYA</span>
                            <span class="brand-text-accent fs-2 ms-1">LAUNDRY</span>
                        </div>
                        <div class="brand-subtag" style="letter-spacing: 2px;">FAST AND CLEAN SERVICE</div>
                    </a>
                    <p class="text-secondary small mb-0 mt-2">Daftar akun pelanggan untuk menikmati layanan antar-jemput laundry terbaik di Nunukan</p>
                </header>

                <!-- Kartu Pendaftaran Akun -->
                <div class="card auth-card p-4 shadow-lg anim-card">
                    <div class="card-body p-sm-3">

                        <div class="text-center mb-4">
                            <div class="d-inline-flex align-items-center justify-content-center rounded-circle mb-3" style="width: 50px; height: 50px; background-color: rgba(2, 132, 199, 0.1); color: #0284c7;">
                                <i class="bi bi-person-plus-fill fs-4"></i>
                            </div>
                            <h2 class="auth-card-title mb-1">Daftar Akun Baru</h2>
                            <p class="auth-card-subtitle">Lengkapi formulir di bawah ini untuk membuat akun baru</p>
                        </div>

                        <?php if ($errorMsg): ?>
                            <div class="alert alert-danger py-2 px-3 small d-flex align-items-center mb-3 rounded-3" role="alert">
                                <i class="bi bi-exclamation-triangle-fill me-2 fs-6"></i>
                                <span><?= e($errorMsg) ?></span>
                            </div>
                        <?php endif; ?>

                        <form id="register-form" action="register.php" method="POST" novalidate>
                            <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                            <div class="row g-3">
                                <div class="col-12 col-md-6 text-start">
                                    <label for="regNama" class="form-label fw-semibold small mb-1">Nama Lengkap *</label>
                                    <input type="text" id="regNama" name="nama" class="form-control" placeholder="cth: Andi Pratama" required value="<?= e($_POST['nama'] ?? '') ?>">
                                </div>
                                <div class="col-12 col-md-6 text-start">
                                    <label for="regUsername" class="form-label fw-semibold small mb-1">Username *</label>
                                    <input type="text" id="regUsername" name="username" class="form-control" placeholder="tanpa spasi (min. 3 karakter)" required value="<?= e($_POST['username'] ?? '') ?>">
                                </div>
                                <div class="col-12 col-md-6 text-start">
                                    <label for="regEmail" class="form-label fw-semibold small mb-1">Alamat Email *</label>
                                    <input type="email" id="regEmail" name="email" class="form-control" placeholder="nama@email.com" required value="<?= e($_POST['email'] ?? '') ?>">
                                </div>
                                <div class="col-12 col-md-6 text-start">
                                    <label for="regHp" class="form-label fw-semibold small mb-1">No. WhatsApp *</label>
                                    <input type="tel" id="regHp" name="no_hp" class="form-control" placeholder="08xxxxxxxxxx" required value="<?= e($_POST['no_hp'] ?? '') ?>">
                                </div>
                                <div class="col-12 text-start">
                                    <label for="regAlamat" class="form-label fw-semibold small mb-1">Alamat Lengkap Penjemputan</label>
                                    <textarea id="regAlamat" name="alamat" rows="2" class="form-control" placeholder="Nama jalan, RT/RW, gang, atau patokan rumah di Nunukan"><?= e($_POST['alamat'] ?? '') ?></textarea>
                                </div>
                                <div class="col-12 col-md-6 text-start">
                                    <label for="regPass" class="form-label fw-semibold small mb-1">Kata Sandi (min. 4 karakter) *</label>
                                    <div class="input-group auth-input-group">
                                        <input type="password" id="regPass" name="password" class="form-control" placeholder="Masukkan kata sandi" required autocomplete="new-password">
                                        <button type="button" class="btn-toggle-password" data-toggle-password="regPass" title="Lihat password" aria-label="Tampilkan atau sembunyikan kata sandi" aria-pressed="false">
                                            <i class="bi bi-eye" aria-hidden="true"></i>
                                        </button>
                                    </div>
                                </div>
                                <div class="col-12 col-md-6 text-start">
                                    <label for="regConfirm" class="form-label fw-semibold small mb-1">Ulangi Kata Sandi *</label>
                                    <div class="input-group auth-input-group">
                                        <input type="password" id="regConfirm" name="konfirmasi_password" class="form-control" placeholder="Ulangi kata sandi" required autocomplete="new-password">
                                        <button type="button" class="btn-toggle-password" data-toggle-password="regConfirm" title="Lihat password" aria-label="Tampilkan atau sembunyikan konfirmasi kata sandi" aria-pressed="false">
                                            <i class="bi bi-eye" aria-hidden="true"></i>
                                        </button>
                                    </div>
                                </div>
                                <div class="col-12 mt-4">
                                    <button type="submit" class="btn btn-auth-submit w-100 d-flex align-items-center justify-content-center gap-2">
                                        <i class="bi bi-person-check-fill fs-5"></i>
                                        <span>Daftarkan Akun Sekarang</span>
                                    </button>
                                </div>
                            </div>
                        </form>

                        <div class="border-top pt-3 text-center mt-4">
                            <p class="small text-secondary mb-0">
                                Sudah punya akun? 
                                <a href="index.php" class="fw-bold text-decoration-none ms-1" style="color: #0284c7;">Masuk ke Sini</a>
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
        // Fitur Toggle Lihat / Sembunyikan Password di Halaman Register
        document.querySelectorAll('[data-toggle-password]').forEach(btn => {
            btn.addEventListener('click', function () {
                const targetId = btn.getAttribute('data-toggle-password');
                const input = document.getElementById(targetId);
                const icon = btn.querySelector('i');
                if (!input) return;

                const isPassword = input.getAttribute('type') === 'password';
                input.setAttribute('type', isPassword ? 'text' : 'password');
                btn.setAttribute('aria-pressed', isPassword ? 'true' : 'false');
                if (icon) {
                    icon.classList.toggle('bi-eye', !isPassword);
                    icon.classList.toggle('bi-eye-slash', isPassword);
                }
            });
        });

        // Fitur Toggle Tema Light / Dark di Halaman Register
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
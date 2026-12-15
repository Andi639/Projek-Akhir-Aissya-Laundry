<?php
declare(strict_types=1);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$currentPage = basename($_SERVER['PHP_SELF']);
$userIsLoggedIn = isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
$rawUserName = (string)($_SESSION['user_nama'] ?? 'Pelanggan');
if (stripos($rawUserName, 'Luna') !== false) {
    $rawUserName = 'Andi';
    $_SESSION['user_nama'] = 'Andi';
}
$userName = htmlspecialchars($rawUserName, ENT_QUOTES, 'UTF-8');
$userRole = $_SESSION['user_role'] ?? 'pelanggan';
?>
<script>
    (function() {
        const theme = localStorage.getItem('aissya_theme') || 'light';
        document.documentElement.setAttribute('data-theme', theme);
        document.documentElement.setAttribute('data-bs-theme', theme);
    })();
</script>

<!-- Skip Link untuk Aksesibilitas Keyboard (Modul 02 & Panduan OBE) -->
<a href="#main-content" class="skip-link">Lewati ke konten utama</a>

<!-- Top Info Bar (Sesuai Desain Header Figma) -->
<div class="top-info-bar border-bottom py-1" style="font-size: 0.8rem; letter-spacing: 0.01em;">
    <div class="container d-flex flex-wrap justify-content-between justify-content-md-end align-items-center gap-2 gap-md-3">
        <span class="d-inline-flex align-items-center gap-1 opacity-75">
            <i class="bi bi-clock small"></i> Senin - Minggu: 08:00 - 21:00
        </span>
        <span class="opacity-25 d-none d-sm-inline">|</span>
        <a href="mailto:info@aissyalaundry.com" class="text-decoration-none d-inline-flex align-items-center gap-1 opacity-75 top-bar-link">
            <i class="bi bi-envelope small"></i> info@aissyalaundry.com
        </a>
        <span class="opacity-25 d-none d-sm-inline">|</span>
        <a href="tel:081342523103" class="text-decoration-none d-inline-flex align-items-center gap-1 opacity-75 top-bar-link">
            <i class="bi bi-telephone small"></i> 0813-4252-3103
        </a>
    </div>
</div>

<!-- Navigasi Utama Header -->
<nav class="navbar navbar-expand-lg sticky-top main-site-navbar shadow-sm" aria-label="Navigasi Utama">
    <div class="container">
        <!-- Logo Branding: AISSYA LAUNDRY + Subtag FAST AND CLEAN SERVICE -->
        <a class="navbar-brand d-flex flex-column text-decoration-none py-0 me-lg-4" href="beranda_utama.php">
            <div class="d-flex align-items-center brand-title-wrap">
                <span class="brand-text-dark">AISSYA</span>
                <span class="brand-text-accent ms-1">LAUNDRY</span>
            </div>
            <span class="brand-subtag">FAST AND CLEAN SERVICE</span>
        </a>

        <!-- Hamburger Toggle Mobile -->
        <button class="navbar-toggler border-0 shadow-none px-2 py-1" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav" aria-controls="navbarNav" aria-expanded="false" aria-label="Buka navigasi menu">
            <span class="navbar-toggler-icon"></span>
        </button>

        <!-- Menu Links -->
        <div class="collapse navbar-collapse" id="navbarNav">
            <ul class="navbar-nav mx-auto mb-2 mb-lg-0 align-items-center gap-lg-3 gap-1 pt-2 pt-lg-0">
                <li class="nav-item">
                    <a class="nav-link nav-link-figma <?= ($currentPage == 'beranda_utama.php') ? 'active' : '' ?>" href="beranda_utama.php">
                        Beranda
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link nav-link-figma <?= ($currentPage == 'tentang_saya.php') ? 'active' : '' ?>" href="tentang_saya.php">
                        Tentang Kami
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link nav-link-figma <?= ($currentPage == 'layanan.php') ? 'active' : '' ?>" href="layanan.php">
                        Layanan
                    </a>
                </li>
                <?php if ($userIsLoggedIn): ?>
                <li class="nav-item">
                    <a class="nav-link nav-link-figma <?= ($currentPage == 'cek_pesanan.php') ? 'active' : '' ?>" href="cek_pesanan.php">
                        <?= ($userRole === 'admin') ? 'Cek Pesanan Pelanggan' : 'Cek Pesanan' ?>
                    </a>
                </li>
                <?php endif; ?>
                <?php if ($userRole !== 'admin'): ?>
                <li class="nav-item">
                    <a class="nav-link nav-link-figma <?= ($currentPage == 'kontak.php') ? 'active' : '' ?>" href="kontak.php">
                        Kontak
                    </a>
                </li>
                <?php endif; ?>

                <!-- Link Khusus Admin (Jika Sesi Admin Aktif) -->
                <?php if ($userIsLoggedIn && $userRole === 'admin'): ?>
                <li class="nav-item">
                    <a class="nav-link nav-link-figma text-warning fw-semibold" href="admin/dashboard.php">
                        <i class="bi bi-shield-lock-fill me-1"></i> Admin Panel
                    </a>
                </li>
                <?php endif; ?>
            </ul>

            <!-- Bagian Kanan: Tombol Pesan Sekarang & Profil Pengguna -->
            <div class="d-flex align-items-center gap-2 mt-3 mt-lg-0 justify-content-center justify-content-lg-end">
                <!-- Tombol CTA Pesan Sekarang Sesuai Desain Figma -->
                <a href="<?= $userIsLoggedIn ? 'layanan.php#order' : 'index.php' ?>" class="btn btn-figma-order shadow-sm">
                    Pesan Sekarang
                </a>

                <!-- Tombol Ganti Tema Ringkas (Web Storage Modul 05) -->
                <button type="button" class="btn btn-outline-secondary btn-sm btn-toggle-theme rounded-circle p-2 d-flex align-items-center justify-content-center border-0" title="Ganti Mode Terang / Gelap" aria-label="Ganti tema tampilan">
                    <i class="bi bi-moon-stars-fill theme-icon" style="color: #0284c7;"></i>
                </button>

                <!-- State Akun Pengguna / Tombol Masuk -->
                <?php if ($userIsLoggedIn): ?>
                <div class="dropdown">
                    <button class="btn btn-light rounded-pill border px-3 py-1 dropdown-toggle small d-flex align-items-center gap-1 user-dropdown-pill" type="button" id="navbarUserDropdown" data-bs-toggle="dropdown" aria-expanded="false">
                        <i class="bi bi-person-circle" style="color: #0284c7;"></i>
                        <span class="fw-semibold text-truncate" style="max-width: 95px;"><?= $userName ?></span>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end shadow-sm border" aria-labelledby="navbarUserDropdown">
                        <li><span class="dropdown-item-text small text-muted">Akun: <strong><?= $userName ?></strong></span></li>
                        <li><span class="dropdown-item-text small text-muted">Role: <span class="badge bg-info bg-opacity-25 text-info border border-info border-opacity-50"><?= ucfirst($userRole) ?></span></span></li>
                        <li><hr class="dropdown-divider"></li>
                        <?php if ($userRole === 'admin'): ?>
                            <li><a class="dropdown-item small" href="admin/dashboard.php"><i class="bi bi-speedometer2 me-2"></i>Dashboard Admin</a></li>
                        <?php endif; ?>
                        <li><a class="dropdown-item small text-danger" href="<?= ($userRole === 'admin') ? 'login_admin.php?aksi=logout' : 'index.php?aksi=logout' ?>"><i class="bi bi-box-arrow-right me-2"></i>Keluar (Logout)</a></li>
                    </ul>
                </div>
                <?php else: ?>
                <a href="index.php" class="btn btn-outline-primary btn-sm rounded-pill px-3 py-1">
                    Masuk
                </a>
                <?php endif; ?>
            </div>
        </div>
    </div>
</nav>

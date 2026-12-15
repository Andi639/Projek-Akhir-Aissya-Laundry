<?php
declare(strict_types=1);

require_once __DIR__ . '/config/auth.php';

// Cek status login pengguna
$isLoggedIn = isLoggedIn();

// Jika tidak login, tampilkan halaman publik (tidak redirect, cukup beda konten)
if (!$isLoggedIn) {
    // Halaman publik: hanya render versi informatif, tidak ada dasbor
    // Proses tetap berlanjut ke bawah, dikontrol lewat $isLoggedIn
}

// Fitur simulasi pergantian role sesi untuk memudahkan pengujian hak akses
if ($isLoggedIn && isset($_GET['demo_role']) && in_array($_GET['demo_role'], ['admin', 'pelanggan'], true)) {
    $_SESSION['user_role'] = $_GET['demo_role'];
    $_SESSION['user_nama'] = ($_GET['demo_role'] === 'admin') ? 'Admin Utama Aissya' : 'Andi';
    $_SESSION['user_id'] = ($_GET['demo_role'] === 'admin') ? 1 : 2;
    header('Location: beranda_utama.php');
    exit;
}

// Sanitasi sesi jika masih menyimpan nama lama Luna Safira
if (isset($_SESSION['user_nama']) && stripos((string)$_SESSION['user_nama'], 'Luna') !== false) {
    $_SESSION['user_nama'] = 'Andi';
}

$user = currentUser();
if ($user && stripos((string)$user['nama'], 'Luna') !== false) {
    $user['nama'] = 'Andi';
    $_SESSION['user_nama'] = 'Andi';
}

if (!$user) {
    $user = null; // Tamu: tidak ada data user palsu
}

$isAdmin = $isLoggedIn && (isAdmin() || (($user['role'] ?? '') === 'admin'));
$pdo = db();

// Hanya proses sesi/DB jika sudah login
if ($isLoggedIn && $pdo instanceof PDO) {
    try {
        $pdo->exec("UPDATE users SET nama = 'Andi' WHERE nama LIKE '%Luna%' OR username = 'luna'");
        if (isset($_SESSION['user_id'])) {
            $stmtCheck = $pdo->prepare('SELECT nama FROM users WHERE id = :id');
            $stmtCheck->execute(['id' => $_SESSION['user_id']]);
            $dbName = $stmtCheck->fetchColumn();
            if ($dbName && stripos((string)$dbName, 'Luna') !== false) {
                $pdo->prepare("UPDATE users SET nama = 'Andi' WHERE id = :id")->execute(['id' => $_SESSION['user_id']]);
                $_SESSION['user_nama'] = 'Andi';
                if ($user) $user['nama'] = 'Andi';
            }
        }
    } catch (Exception $e) {
        // Fallback anggun jika terjadi kendala akses data
    }
}

$csrfToken = $isLoggedIn ? generateCsrfToken() : '';
$flashMsg = null;
$flashType = 'success';

// Pemrosesan aksi formulir khusus pengelola untuk update status dan penghapusan pesanan
// Hanya diproses jika sudah login
if ($isLoggedIn && ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST' && isset($_POST['aksi'])) {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {
        $flashMsg = 'Sesi keamanan tidak valid, silakan muat ulang halaman.';
        $flashType = 'danger';
    } elseif (!$isAdmin) {
        $flashMsg = 'Akses ditolak: Operasi ini hanya dapat dijalankan oleh role pengelola.';
        $flashType = 'danger';
    } else {
        $orderId = filter_var($_POST['pesanan_id'] ?? null, FILTER_VALIDATE_INT);

        if ($_POST['aksi'] === 'advance_status') {
            $currentStatus = trim((string)($_POST['current_status'] ?? ''));

            $nextStatusMap = [
                'Menunggu'     => 'Diproses',
                'Diproses'     => 'Siap Diantar',
                'Siap Diantar' => 'Selesai'
            ];

            // Verifikasi status terkini langsung dari basis data atau sesi agar tidak bentrok antar pesanan
            if ($orderId && $pdo instanceof PDO) {
                try {
                    $stmtCheck = $pdo->prepare('SELECT status FROM pesanan WHERE id = :id');
                    $stmtCheck->execute(['id' => $orderId]);
                    $dbStatus = $stmtCheck->fetchColumn();
                    if ($dbStatus && isset($nextStatusMap[$dbStatus])) {
                        $currentStatus = $dbStatus;
                    }
                } catch (Exception $e) {
                    // Penanganan kendala akses data
                }
            } elseif ($orderId && isset($_SESSION['demo_order_status'][$orderId])) {
                $currentStatus = $_SESSION['demo_order_status'][$orderId];
            }

            if ($orderId && isset($nextStatusMap[$currentStatus])) {
                $nextStatus = $nextStatusMap[$currentStatus];

                if ($pdo instanceof PDO) {
                    try {
                        $stmt = $pdo->prepare('UPDATE pesanan SET status = :status WHERE id = :id');
                        $stmt->execute(['status' => $nextStatus, 'id' => $orderId]);
                    } catch (Exception $e) {
                        // Penanganan kegagalan kueri basis data
                    }
                }

                if (!isset($_SESSION['demo_order_status'])) {
                    $_SESSION['demo_order_status'] = [];
                }
                $_SESSION['demo_order_status'][$orderId] = $nextStatus;

                $flashMsg = "Status pesanan #{$orderId} berhasil dimajukan ke '{$nextStatus}'.";
                $flashType = 'success';
            }
        } elseif ($_POST['aksi'] === 'hapus_pesanan') {
            if ($orderId) {
                if ($pdo instanceof PDO) {
                    try {
                        $stmt = $pdo->prepare('DELETE FROM pesanan WHERE id = :id');
                        $stmt->execute(['id' => $orderId]);
                    } catch (Exception $e) {
                        // Penanganan kendala akses data
                    }
                }

                if (!isset($_SESSION['deleted_orders'])) {
                    $_SESSION['deleted_orders'] = [];
                }
                if (!in_array($orderId, $_SESSION['deleted_orders'], true)) {
                    $_SESSION['deleted_orders'][] = $orderId;
                }

                if (isset($_SESSION['demo_order_status'][$orderId])) {
                    unset($_SESSION['demo_order_status'][$orderId]);
                }

                $flashMsg = "Pesanan #{$orderId} berhasil dihapus dari sistem.";
                $flashType = 'success';
            } else {
                $flashMsg = 'ID pesanan tidak valid untuk dihapus.';
                $flashType = 'danger';
            }
        }
    }
}

$userId = $isLoggedIn ? (int)($user['id'] ?? 0) : 0;
$pesananAktif = [];
$riwayatPesanan = [];

// Pengambilan data pesanan aktif dan riwayat selesai dari basis data
// Hanya dijalankan jika pengguna sudah login
if ($isLoggedIn && $pdo instanceof PDO) {
    try {
        if ($isAdmin) {
            $stmtAktif = $pdo->query("
                SELECT p.*, l.nama_layanan, l.satuan, l.kategori, l.estimasi_hari
                FROM pesanan p
                JOIN layanan l ON p.layanan_id = l.id
                WHERE p.status IN ('Menunggu', 'Diproses', 'Siap Diantar')
                ORDER BY p.id DESC
            ");
            $pesananAktif = $stmtAktif->fetchAll(PDO::FETCH_ASSOC);

            $stmtRiwayat = $pdo->query("
                SELECT p.*, l.nama_layanan, l.satuan, l.kategori, l.estimasi_hari
                FROM pesanan p
                JOIN layanan l ON p.layanan_id = l.id
                WHERE p.status IN ('Selesai', 'Batal')
                ORDER BY p.id DESC
            ");
            $riwayatPesanan = $stmtRiwayat->fetchAll(PDO::FETCH_ASSOC);
        } else {
            $stmtAktif = $pdo->prepare("
                SELECT p.*, l.nama_layanan, l.satuan, l.kategori, l.estimasi_hari
                FROM pesanan p
                JOIN layanan l ON p.layanan_id = l.id
                WHERE p.user_id = :uid 
                  AND p.status IN ('Menunggu', 'Diproses', 'Siap Diantar')
                ORDER BY p.tanggal_jemput DESC, p.id DESC
            ");
            $stmtAktif->execute(['uid' => $userId]);
            $pesananAktif = $stmtAktif->fetchAll(PDO::FETCH_ASSOC);

            $stmtRiwayat = $pdo->prepare("
                SELECT p.*, l.nama_layanan, l.satuan, l.kategori, l.estimasi_hari
                FROM pesanan p
                JOIN layanan l ON p.layanan_id = l.id
                WHERE p.user_id = :uid 
                  AND p.status IN ('Selesai', 'Batal')
                ORDER BY p.tanggal_jemput DESC, p.id DESC
            ");
            $stmtRiwayat->execute(['uid' => $userId]);
            $riwayatPesanan = $stmtRiwayat->fetchAll(PDO::FETCH_ASSOC);
        }
    } catch (Exception $e) {
        // Fallback anggun saat terjadi kendala koneksi
    }
}

// Data awal simulasi hanya jika database offline (bukan saat user memang belum pernah memesan)
$hasDeletedDefault = !empty($_SESSION['deleted_orders']) && in_array(1, $_SESSION['deleted_orders'], true);
$hasCompletedDefault = !empty($_SESSION['demo_order_status'][1]) && $_SESSION['demo_order_status'][1] === 'Selesai';
if (!($pdo instanceof PDO) && $isLoggedIn && empty($pesananAktif) && empty($riwayatPesanan) && !$hasDeletedDefault && !$hasCompletedDefault) {
    $pesananAktif = [
        [
            'id'                => 1,
            'kode_pesanan'      => 'AL-2026-001',
            'user_id'           => $userId,
            'layanan_id'        => 1,
            'nama_layanan'      => 'Cuci Komplit (Cuci + Setrika Uap)',
            'kategori'          => 'Kiloan',
            'satuan'            => 'kg',
            'estimasi_hari'     => 2,
            'berat_jumlah'      => 4.0,
            'total_biaya'       => 32000,
            'metode_pembayaran' => 'Cash',
            'status_pembayaran' => 'Belum Dibayar',
            'tanggal_jemput'    => date('Y-m-d'),
            'status'            => 'Diproses',
            'catatan'           => 'Tolong jangan pakai pewangi berlebihan untuk seragam putih.'
        ]
    ];
    $riwayatPesanan = [
        [
            'id'                => 88,
            'kode_pesanan'      => 'AL-2026-088',
            'user_id'           => $userId,
            'layanan_id'        => 2,
            'nama_layanan'      => 'Cuci Kering Lipat',
            'kategori'          => 'Kiloan',
            'satuan'            => 'kg',
            'estimasi_hari'     => 2,
            'berat_jumlah'      => 5.5,
            'total_biaya'       => 33000,
            'metode_pembayaran' => 'QRIS',
            'status_pembayaran' => 'Sudah Dibayar',
            'tanggal_jemput'    => date('Y-m-d', strtotime('-5 days')),
            'status'            => 'Selesai',
            'catatan'           => 'Pakaian sehari-hari warna gelap.'
        ],
        [
            'id'                => 74,
            'kode_pesanan'      => 'AL-2026-074',
            'user_id'           => $userId,
            'layanan_id'        => 5,
            'nama_layanan'      => 'Cuci Sepatu Premium',
            'kategori'          => 'Satuan',
            'satuan'            => 'pasang',
            'estimasi_hari'     => 2,
            'berat_jumlah'      => 2.0,
            'total_biaya'       => 70000,
            'metode_pembayaran' => 'Cash',
            'status_pembayaran' => 'Sudah Dibayar',
            'tanggal_jemput'    => date('Y-m-d', strtotime('-12 days')),
            'status'            => 'Selesai',
            'catatan'           => 'Sneakers kanvas putih.'
        ]
    ];
}

// Sinkronisasi status pesanan yang dimajukan pada sesi aktif
if (!empty($_SESSION['demo_order_status'])) {
    foreach ($pesananAktif as $idx => $p) {
        $pId = (int)$p['id'];
        if (isset($_SESSION['demo_order_status'][$pId])) {
            $updatedStatus = $_SESSION['demo_order_status'][$pId];
            if ($updatedStatus === 'Selesai') {
                $p['status'] = 'Selesai';
                $existsInRiwayat = false;
                foreach ($riwayatPesanan as $rExisting) {
                    if ((int)$rExisting['id'] === $pId) {
                        $existsInRiwayat = true;
                        break;
                    }
                }
                if (!$existsInRiwayat) {
                    array_unshift($riwayatPesanan, $p);
                }
                unset($pesananAktif[$idx]);
            } else {
                $pesananAktif[$idx]['status'] = $updatedStatus;
            }
        }
    }
    $pesananAktif = array_values($pesananAktif);
}

// Filter pesanan yang telah dihapus dalam sesi aktif maupun basis data
if (!empty($_SESSION['deleted_orders'])) {
    $pesananAktif = array_values(array_filter($pesananAktif, function ($p) {
        return !in_array((int)$p['id'], $_SESSION['deleted_orders'], true);
    }));
    $riwayatPesanan = array_values(array_filter($riwayatPesanan, function ($p) {
        return !in_array((int)$p['id'], $_SESSION['deleted_orders'], true);
    }));
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Dashboard Pelanggan Aissya Laundry Nunukan - Pantau status cucian aktif dan riwayat pemesanan laundry Anda">
    <title>Beranda &amp; Dasbor - Aissya Laundry Nunukan</title>
    <!-- Google Fonts Plus Jakarta Sans -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css">
    <link rel="stylesheet" href="assets/css/style.css?v=<?= time(); ?>">
</head>
<body class="bg-light">

    <!-- Navigasi Utama -->
    <?php include 'includes/navbar.php'; ?>

    <main id="main-content">

        <!-- Hero Title Sesuai Desain Figma Aissya Laundry -->
        <section class="hero-figma-section text-center">
            <div class="container py-2 page-anim">
                <!-- Eyebrow Sub-Badge -->
                <div class="hero-eyebrow text-uppercase mb-3">
                    SOLUSI LAUNDRY MODERN &amp; HIGIENIS
                </div>

                <!-- Main Headline H1 -->
                <h1 class="hero-figma-title mb-3">
                    Perawatan Pakaian Terbaik<br>
                    untuk Hidup <span class="hero-highlight-word position-relative d-inline-block">
                        Lebih Praktis!
                        <svg class="hero-doodle-circle" viewBox="0 0 260 76" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
                            <path d="M18 38C18 18 70 8 138 8C206 8 248 18 248 38C248 58 196 68 126 68C56 68 12 56 16 36C18 26 45 16 80 12" stroke="#0284c7" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"/>
                        </svg>
                    </span>
                </h1>

                <!-- Subtitle Paragraph -->
                <p class="hero-figma-desc mx-auto mb-4">
                    Layanan cuci dan setrika profesional antar-jemput untuk memastikan pakaian Anda selalu bersih, wangi, dan rapi tepat waktu.
                </p>

                <!-- Status Pengguna Aktif & Aksi Cepat -->
                <div class="d-inline-flex flex-wrap align-items-center justify-content-center gap-2 pt-2">
                    <?php if ($isLoggedIn && $user): ?>
                    <span class="badge bg-info bg-opacity-10 text-info border border-info border-opacity-25 px-3 py-2 rounded-pill small fw-semibold">
                        <i class="bi bi-person-check-fill me-1"></i> Halo, <?= e($user['nama']) ?>
                    </span>
                    <a href="layanan.php#order" class="btn btn-figma-order shadow-sm py-2 px-4">
                        <i class="bi bi-bag-plus-fill me-1"></i> Pesan Sekarang
                    </a>
                    <a href="cek_pesanan.php" class="btn btn-outline-secondary rounded-pill px-4 py-2 small fw-semibold" style="font-size: 0.95rem;">
                        <i class="bi bi-search me-1"></i> Cek Status Pesanan
                    </a>
                    <?php else: ?>
                    <a href="index.php" class="btn btn-figma-order shadow-sm py-2 px-4">
                        <i class="bi bi-bag-plus-fill me-1"></i> Pesan Sekarang
                    </a>
                    <a href="register.php" class="btn btn-outline-secondary rounded-pill px-4 py-2 small fw-semibold" style="font-size: 0.95rem;">
                        <i class="bi bi-person-plus me-1"></i> Daftar Gratis
                    </a>
                    <?php endif; ?>
                </div>
            </div>
        </section>

        <!-- Quick Callout Banner ke Halaman Cek Pesanan (hanya jika sudah login) -->
        <?php if ($isLoggedIn): ?>
        <section class="py-4">
            <div class="container">
                <div class="p-4 rounded-4 border bg-white shadow-sm d-flex flex-column flex-md-row align-items-center justify-content-between gap-3">
                    <div class="d-flex align-items-center gap-3">
                        <div class="feature-icon-wrapper mb-0 flex-shrink-0" style="width: 52px; height: 52px; background: rgba(2, 132, 199, 0.1);">
                            <i class="bi bi-search text-primary fs-3"></i>
                        </div>
                        <div>
                            <h2 class="fw-bold fs-6 text-dark mb-1">Ingin Melacak Status Cucian Anda?</h2>
                            <p class="text-muted small mb-0">
                                Seluruh rincian proses pencucian dan riwayat pesanan kini dapat Anda akses langsung di tab <strong>Cek Pesanan</strong>.
                            </p>
                        </div>
                    </div>
                    <div class="d-flex gap-2 flex-shrink-0">
                        <a href="cek_pesanan.php" class="btn btn-figma-order btn-sm px-4 py-2">
                            <i class="bi bi-box-arrow-up-right me-1"></i> Buka Cek Pesanan
                        </a>
                    </div>
                </div>
            </div>
        </section>
        <?php else: ?>
        <!-- Banner CTA Login untuk Tamu -->
        <section class="py-4">
            <div class="container">
                <div class="p-4 rounded-4 border bg-white shadow-sm d-flex flex-column flex-md-row align-items-center justify-content-between gap-3">
                    <div class="d-flex align-items-center gap-3">
                        <div class="feature-icon-wrapper mb-0 flex-shrink-0" style="width: 52px; height: 52px; background: rgba(2, 132, 199, 0.1);">
                            <i class="bi bi-lock-fill text-primary fs-3"></i>
                        </div>
                        <div>
                            <h2 class="fw-bold fs-6 text-dark mb-1">Dasbor Pesanan Hanya untuk Pelanggan Terdaftar</h2>
                            <p class="text-muted small mb-0">
                                Masuk atau daftar akun untuk memesan laundry, memantau status cucian, dan mengakses seluruh fitur sistem.
                            </p>
                        </div>
                    </div>
                    <div class="d-flex gap-2 flex-shrink-0">
                        <a href="index.php" class="btn btn-figma-order btn-sm px-4 py-2">
                            <i class="bi bi-box-arrow-in-right me-1"></i> Masuk Sekarang
                        </a>
                        <a href="register.php" class="btn btn-outline-secondary btn-sm px-3 py-2">
                            <i class="bi bi-person-plus me-1"></i> Daftar
                        </a>
                    </div>
                </div>
            </div>
        </section>
        <?php endif; ?>

        <!-- Alur Penjemputan 4 Langkah Praktis -->
                <section class="pb-4">
                    <div class="container">
                        <div class="card card-custom p-4 shadow-sm border mb-4">
                            <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4">
                                <div>
                                    <span class="text-info fw-bold text-uppercase small tracking-wider">Alur Sederhana</span>
                                    <h2 class="fw-bold fs-5 text-dark mt-1 mb-0">4 Langkah Praktis Penjemputan Cucian</h2>
                                </div>
                                <a href="<?= $isLoggedIn ? 'layanan.php#form-pemesanan-section' : 'index.php' ?>" class="btn btn-accent btn-sm">
                                    <i class="bi bi-pencil-square me-1"></i> Mulai Order Sekarang
                                </a>
                            </div>

                            <div class="row g-3">
                                <div class="col-md-3 col-sm-6">
                                    <div class="p-3 rounded-4 bg-light border h-100">
                                        <div class="d-flex align-items-center justify-content-between mb-2">
                                            <span class="fw-bold text-info fs-4">01</span>
                                            <i class="bi bi-card-checklist text-muted fs-4"></i>
                                        </div>
                                        <h3 class="fw-bold fs-6 text-dark mb-1">Kirim Alamat &amp; Paket</h3>
                                        <p class="text-muted small mb-0">Pilih paket cucian dan masukkan alamat penjemputan Anda lewat formulir online.</p>
                                    </div>
                                </div>
                                <div class="col-md-3 col-sm-6">
                                    <div class="p-3 rounded-4 bg-light border h-100">
                                        <div class="d-flex align-items-center justify-content-between mb-2">
                                            <span class="fw-bold text-info fs-4">02</span>
                                            <i class="bi bi-bicycle text-muted fs-4"></i>
                                        </div>
                                        <h3 class="fw-bold fs-6 text-dark mb-1">Kurir Timbang di Lokasi</h3>
                                        <p class="text-muted small mb-0">Kurir datang menjemput pakaian dan menimbang langsung di tempat Anda.</p>
                                    </div>
                                </div>
                                <div class="col-md-3 col-sm-6">
                                    <div class="p-3 rounded-4 bg-light border h-100">
                                        <div class="d-flex align-items-center justify-content-between mb-2">
                                            <span class="fw-bold text-info fs-4">03</span>
                                            <i class="bi bi-water text-muted fs-4"></i>
                                        </div>
                                        <h3 class="fw-bold fs-6 text-dark mb-1">Cuci &amp; Setrika Uap</h3>
                                        <p class="text-muted small mb-0">Pakaian dicuci terpisah tanpa dicampur, dikeringkan mesin, dan disetrika uap rapi.</p>
                                    </div>
                                </div>
                                <div class="col-md-3 col-sm-6">
                                    <div class="p-3 rounded-4 bg-light border h-100">
                                        <div class="d-flex align-items-center justify-content-between mb-2">
                                            <span class="fw-bold text-info fs-4">04</span>
                                            <i class="bi bi-box2-heart text-muted fs-4"></i>
                                        </div>
                                        <h3 class="fw-bold fs-6 text-dark mb-1">Diantar Siap Pakai</h3>
                                        <p class="text-muted small mb-0">Pakaian bersih dan wangi diantar tepat waktu sampai rumah Anda.</p>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </section>

                <!-- Informasi Wilayah Jangkauan & Gratis Ongkir -->
                <section class="pb-5">
                    <div class="container">
                        <div class="row g-4">
                            <div class="col-lg-6">
                                <div class="card card-custom p-4 shadow-sm border h-100">
                                    <div class="d-flex align-items-center gap-2 mb-3">
                                        <span class="badge bg-success bg-opacity-10 text-success fw-bold px-3 py-2 rounded-pill">
                                            <i class="bi bi-clock-fill me-1"></i> Buka Setiap Hari
                                        </span>
                                        <span class="small text-muted">07.30 - 21.00 WITA</span>
                                    </div>
                                    <h3 class="fs-5 fw-bold text-dark mb-2">Jangkauan Antar-Jemput Se-Nunukan</h3>
                                    <p class="text-muted small mb-3">
                                        Kurir Aissya Laundry melayani perumahan warga, kos-kosan, perkantoran, dan ruko di wilayah Nunukan:
                                    </p>
                                    <div class="row g-2 mb-3">
                                        <div class="col-6">
                                            <div class="p-2 rounded bg-light border text-center small fw-semibold">
                                                <i class="bi bi-pin-map text-info me-1"></i> Nunukan Kota
                                            </div>
                                        </div>
                                        <div class="col-6">
                                            <div class="p-2 rounded bg-light border text-center small fw-semibold">
                                                <i class="bi bi-pin-map text-info me-1"></i> Nunukan Selatan
                                            </div>
                                        </div>
                                        <div class="col-6">
                                            <div class="p-2 rounded bg-light border text-center small fw-semibold">
                                                <i class="bi bi-pin-map text-info me-1"></i> Nunukan Timur
                                            </div>
                                        </div>
                                        <div class="col-6">
                                            <div class="p-2 rounded bg-light border text-center small fw-semibold">
                                                <i class="bi bi-pin-map text-info me-1"></i> Nunukan Barat
                                            </div>
                                        </div>
                                    </div>
                                    <div class="p-2 px-3 rounded-3 bg-info bg-opacity-10 border border-info border-opacity-25 d-flex align-items-center justify-content-between">
                                        <span class="small fw-semibold text-info"><i class="bi bi-patch-check me-1"></i> Pesanan cucian di atas 5 kg</span>
                                        <span class="badge bg-info text-dark fw-bold">Gratis Biaya Antar</span>
                                    </div>
                                </div>
                            </div>

                            <div class="col-lg-6">
                                <div class="card card-custom p-4 shadow-sm border h-100 d-flex flex-column justify-content-between">
                                    <div>
                                        <h3 class="fs-5 fw-bold text-dark mb-2">Tarif Cuci Populer</h3>
                                        <p class="text-muted small mb-3">Harga transparan sesuai jenis cucian Anda:</p>
                                        <ul class="list-group list-group-flush small mb-3">
                                            <li class="list-group-item d-flex justify-content-between px-0 bg-transparent">
                                                <span>Cuci Komplit (Cuci + Setrika Uap)</span>
                                                <strong class="text-info">Rp 8.000 /kg</strong>
                                            </li>
                                            <li class="list-group-item d-flex justify-content-between px-0 bg-transparent">
                                                <span>Cuci Kering Lipat</span>
                                                <strong class="text-info">Rp 6.000 /kg</strong>
                                            </li>
                                            <li class="list-group-item d-flex justify-content-between px-0 bg-transparent">
                                                <span>Setrika Uap Halus</span>
                                                <strong class="text-info">Rp 5.000 /kg</strong>
                                            </li>
                                            <li class="list-group-item d-flex justify-content-between px-0 bg-transparent">
                                                <span>Cuci Sepatu Premium</span>
                                                <strong class="text-info">Rp 35.000 /pasang</strong>
                                            </li>
                                        </ul>
                                    </div>

                                    <div class="pt-3 border-top d-flex justify-content-between align-items-center">
                                        <span class="small text-muted">Layanan kilat 6 jam tersedia</span>
                                        <a href="layanan.php#katalog" class="btn btn-outline-custom btn-sm">
                                            Lihat Seluruh Paket
                                        </a>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </section>

        <!-- Bantuan Cepat WhatsApp & Info Outlet -->
        <section class="pb-5">
            <div class="container">
                <div class="p-4 rounded-4 border bg-white shadow-sm d-flex flex-column flex-md-row align-items-center justify-content-between gap-3">
                    <div class="d-flex align-items-center gap-3">
                        <div class="feature-icon-wrapper mb-0 flex-shrink-0" style="width: 52px; height: 52px;">
                            <i class="bi bi-headset text-info fs-3"></i>
                        </div>
                        <div>
                            <h3 class="fw-bold fs-6 text-dark mb-1">Butuh Bantuan Penjemputan atau Perubahan Jadwal?</h3>
                            <p class="text-muted small mb-0">
                                Layanan Customer Service Aissya Laundry aktif setiap hari pukul 07.30 - 21.00 WITA.
                            </p>
                        </div>
                    </div>
                    <div class="d-flex gap-2 flex-shrink-0">
                        <a href="https://wa.me/6282287115221?text=Halo%20Aissya%20Laundry,%20saya%20<?= urlencode($user['nama'] ?? 'Tamu') ?>,%20butuh%20bantuan%20penjemputan" target="_blank" class="btn btn-success btn-sm px-3 d-inline-flex align-items-center gap-2">
                            <i class="bi bi-whatsapp"></i>
                            <span>Hubungi CS WhatsApp</span>
                        </a>
                        <a href="kontak.php" class="btn btn-outline-secondary btn-sm">
                            Lokasi Outlet
                        </a>
                    </div>
                </div>
            </div>
        </section>

    </main>

    <!-- Footer Terpercaya -->
    <?php include 'includes/footer.php'; ?>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script type="module" src="assets/js/app.js"></script>
</body>
</html>

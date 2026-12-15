<?php
declare(strict_types=1);

require_once __DIR__ . '/config/auth.php';

// Sanitasi nama pengguna jika masih menyimpan Luna
if (isset($_SESSION['user_nama']) && stripos((string)$_SESSION['user_nama'], 'Luna') !== false) {
    $_SESSION['user_nama'] = 'Andi';
}

$user = currentUser();
if ($user && stripos((string)$user['nama'], 'Luna') !== false) {
    $user['nama'] = 'Andi';
    $_SESSION['user_nama'] = 'Andi';
}

// Wajib login untuk mengakses halaman Cek Pesanan
if (!isLoggedIn()) {
    header('Location: index.php?pesan=belum_login');
    exit;
}

$userIsLoggedIn = true;
$isAdmin = isAdmin() || (($user['role'] ?? '') === 'admin');
$userId = (int)($user['id'] ?? 2);
$pdo = db();

$csrfToken = generateCsrfToken();
$flashMsg = null;
$flashType = 'success';

// Pemrosesan aksi pengelola (Advance Status / Hapus) jika ada
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['aksi'])) {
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

            if ($orderId && $pdo instanceof PDO) {
                try {
                    $stmtCheck = $pdo->prepare('SELECT status FROM pesanan WHERE id = :id');
                    $stmtCheck->execute(['id' => $orderId]);
                    $dbStatus = $stmtCheck->fetchColumn();
                    if ($dbStatus && isset($nextStatusMap[$dbStatus])) {
                        $currentStatus = $dbStatus;
                    }
                } catch (Exception $e) {
                    // Fallback aman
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
                        // Log internal
                    }
                }

                if (!isset($_SESSION['demo_order_status'])) {
                    $_SESSION['demo_order_status'] = [];
                }
                $_SESSION['demo_order_status'][$orderId] = $nextStatus;

                $flashMsg = "Status pesanan #{$orderId} berhasil dimajukan ke '{$nextStatus}'.";
                $flashType = 'success';
            }
        } elseif ($_POST['aksi'] === 'update_pembayaran') {
            $statusBayarBaru = trim((string)($_POST['status_pembayaran'] ?? 'Sudah Dibayar'));
            if ($orderId && in_array($statusBayarBaru, ['Belum Dibayar', 'Sudah Dibayar'], true)) {
                if ($pdo instanceof PDO) {
                    try {
                        $stmt = $pdo->prepare('UPDATE pesanan SET status_pembayaran = :bayar WHERE id = :id');
                        $stmt->execute(['bayar' => $statusBayarBaru, 'id' => $orderId]);
                    } catch (Exception $e) {
                        // Log internal
                    }
                }

                if (!isset($_SESSION['demo_payment_status'])) {
                    $_SESSION['demo_payment_status'] = [];
                }
                $_SESSION['demo_payment_status'][$orderId] = $statusBayarBaru;

                $flashMsg = "Status pembayaran pesanan #{$orderId} berhasil diperbarui menjadi '{$statusBayarBaru}'.";
                $flashType = 'success';
            }
        }
    }
}

// Parameter pencarian kode resi / nomor HP
$searchQuery = trim((string)($_GET['q'] ?? ''));

$pesananAktif = [];
$riwayatPesanan = [];
$hasilPencarianKhusus = null;

if ($pdo instanceof PDO) {
    try {
        if ($searchQuery !== '') {
            // Pencarian langsung berdasarkan kode pesanan atau nomor HP
            $stmtCari = $pdo->prepare("
                SELECT p.*, l.nama_layanan, l.satuan, l.kategori, l.estimasi_hari, u.nama as nama_pelanggan, u.no_hp
                FROM pesanan p
                JOIN layanan l ON p.layanan_id = l.id
                JOIN users u ON p.user_id = u.id
                WHERE p.kode_pesanan = :q OR u.no_hp = :q OR p.kode_pesanan LIKE :qlike
                ORDER BY p.id DESC
            ");
            $stmtCari->execute(['q' => $searchQuery, 'qlike' => "%{$searchQuery}%"]);
            $hasilPencarianKhusus = $stmtCari->fetchAll(PDO::FETCH_ASSOC);
        }

        // Ambil data milik user login (jika Admin, tampilkan semua pesanan dari DB agar sinkron dengan Dashboard)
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
        // Fallback aman
    }
}

// Fallback data demo hanya jika database offline (bukan saat user memang belum pernah memesan)
$hasDeletedDefault = !empty($_SESSION['deleted_orders']) && in_array(1, $_SESSION['deleted_orders'], true);
$hasCompletedDefault = !empty($_SESSION['demo_order_status'][1]) && $_SESSION['demo_order_status'][1] === 'Selesai';
if (!($pdo instanceof PDO) && empty($pesananAktif) && empty($riwayatPesanan) && !$hasDeletedDefault && !$hasCompletedDefault) {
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

// Sinkronisasi status sesi aktif
if (!empty($_SESSION['demo_payment_status'])) {
    foreach ($pesananAktif as &$pRef) {
        $pId = (int)$pRef['id'];
        if (isset($_SESSION['demo_payment_status'][$pId])) {
            $pRef['status_pembayaran'] = $_SESSION['demo_payment_status'][$pId];
        }
    }
    unset($pRef);
    foreach ($riwayatPesanan as &$rRef) {
        $rId = (int)$rRef['id'];
        if (isset($_SESSION['demo_payment_status'][$rId])) {
            $rRef['status_pembayaran'] = $_SESSION['demo_payment_status'][$rId];
        }
    }
    unset($rRef);
}

// Sinkronisasi status sesi aktif
if (!empty($_SESSION['demo_order_status'])) {
    foreach ($pesananAktif as $idx => $p) {
        $pId = (int)$p['id'];
        if (isset($_SESSION['demo_order_status'][$pId])) {
            $updatedStatus = $_SESSION['demo_order_status'][$pId];
            if ($updatedStatus === 'Selesai') {
                $p['status'] = 'Selesai';
                array_unshift($riwayatPesanan, $p);
                unset($pesananAktif[$idx]);
            } else {
                $pesananAktif[$idx]['status'] = $updatedStatus;
            }
        }
    }
    $pesananAktif = array_values($pesananAktif);
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Halaman Cek Status & Lacak Pesanan Laundry Online Aissya Laundry Nunukan">
    <title><?= $isAdmin ? 'Cek Pesanan Pelanggan Saya' : 'Cek Pesanan' ?> - Aissya Laundry</title>

    <!-- Google Fonts Plus Jakarta Sans -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css">
    <link rel="stylesheet" href="assets/css/style.css?v=<?= time(); ?>">
</head>
<body class="bg-light">

    <!-- Navigasi Utama -->
    <?php include 'includes/navbar.php'; ?>

    <main id="main-content">
        <!-- Header Banner Halaman Cek Pesanan -->
        <section class="py-5 bg-white border-bottom text-center">
            <div class="container py-2 page-anim">
                <div class="hero-eyebrow text-uppercase mb-2">
                    PELACAKAN REAL-TIME CUCIAN
                </div>
                <h1 class="hero-figma-title mb-3" style="font-size: clamp(2rem, 3.5vw, 2.8rem);">
                    <?= $isAdmin ? 'Cek Pesanan Pelanggan Saya' : 'Cek Status &amp; Lacak Pesanan Anda' ?>
                </h1>
                <p class="hero-figma-desc mx-auto mb-4" style="font-size: 1.05rem;">
                    <?= $isAdmin
                        ? 'Pantau tahapan pengerjaan seluruh cucian pelanggan secara langsung mulai dari penjemputan, pencucian, setrika uap, hingga selesai.'
                        : 'Pantau tahapan pengerjaan pakaian Anda secara langsung mulai dari penjemputan, pencucian, setrika uap, hingga siap diantar kembali.' ?>
                </p>

                <!-- Form Kotak Pencarian Resi -->
                <div class="mx-auto" style="max-width: 580px;">
                    <form action="cek_pesanan.php" method="GET" class="d-flex gap-2 p-1 bg-white rounded-pill border shadow-sm">
                        <input type="text" name="q" class="form-control border-0 rounded-pill px-3 shadow-none" placeholder="Masukkan Kode Booking (misal: AL-2026-001) atau No HP..." value="<?= e($searchQuery) ?>" required>
                        <button type="submit" class="btn btn-figma-order px-4">
                            <i class="bi bi-search me-1"></i> Lacak
                        </button>
                    </form>
                    <?php if ($searchQuery !== ''): ?>
                        <div class="text-center mt-2">
                            <a href="cek_pesanan.php" class="text-decoration-none small text-muted">
                                <i class="bi bi-x-circle me-1"></i> Reset Pencarian
                            </a>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </section>

        <!-- Area Hasil Pencarian & Daftar Pesanan Aktif -->
        <section class="py-5">
            <div class="container">

                <!-- Notifikasi Flash Message -->
                <?php if ($flashMsg): ?>
                    <div class="alert alert-<?= $flashType ?> alert-dismissible fade show py-2 px-3 small rounded-3 mb-4" role="alert">
                        <i class="bi <?= $flashType === 'danger' ? 'bi-exclamation-triangle-fill' : 'bi-check-circle-fill' ?> me-2"></i>
                        <span><?= e($flashMsg) ?></span>
                        <button type="button" class="btn-close py-2" data-bs-dismiss="alert" aria-label="Tutup notifikasi"></button>
                    </div>
                <?php endif; ?>

                <!-- HASIL PENCARIAN KHUSUS JIKA MENGGUNAKAN FORM SEARCH -->
                <?php if ($searchQuery !== ''): ?>
                    <div class="mb-5">
                        <div class="d-flex align-items-center justify-content-between mb-3 flex-wrap gap-2">
                            <h2 class="fs-5 fw-bold mb-0 text-dark">
                                <i class="bi bi-search text-primary me-2"></i>Hasil Pencarian untuk: "<?= e($searchQuery) ?>"
                            </h2>
                            <span class="badge bg-primary px-3 py-2 rounded-pill"><?= is_array($hasilPencarianKhusus) ? count($hasilPencarianKhusus) : 0 ?> Data Ditemukan</span>
                        </div>

                        <?php if (empty($hasilPencarianKhusus)): ?>
                            <div class="card card-custom p-5 text-center shadow-sm">
                                <i class="bi bi-emoji-frown text-muted fs-1 mb-3"></i>
                                <h3 class="fs-5 fw-bold mb-1">Pesanan Tidak Ditemukan</h3>
                                <p class="text-muted small mb-3">Pastikan kode pesanan atau nomor telepon yang Anda masukkan sudah benar.</p>
                                <a href="cek_pesanan.php" class="btn btn-outline-primary btn-sm rounded-pill px-4 mx-auto">Kembali ke Daftar Semua Pesanan</a>
                            </div>
                        <?php else: ?>
                            <div class="d-flex flex-column gap-4">
                                <?php foreach ($hasilPencarianKhusus as $item): ?>
                                    <?php include __DIR__ . '/includes/order_card_template.php'; ?>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                    <hr class="my-5 opacity-25">
                <?php endif; ?>

                <!-- DAFTAR PESANAN AKTIF PENGGUNA -->
                <div class="mb-5">
                    <div class="d-flex align-items-center justify-content-between mb-3 flex-wrap gap-2">
                        <div>
                            <span class="badge bg-info bg-opacity-10 text-info border border-info border-opacity-25 px-3 py-1 rounded-pill small fw-semibold mb-1">
                                SEDANG DIKERJAKAN
                            </span>
                            <h2 class="fs-4 fw-bold mb-0 text-dark">Pesanan Aktif Anda</h2>
                        </div>
                        <a href="layanan.php#order" class="btn btn-figma-order btn-sm py-2 px-3">
                            <i class="bi bi-plus-circle me-1"></i> Pesan Laundry Baru
                        </a>
                    </div>

                    <?php if (empty($pesananAktif)): ?>
                        <div class="card card-custom p-5 text-center shadow-sm">
                            <div class="feature-icon-wrapper mx-auto mb-3" style="width: 64px; height: 64px;">
                                <i class="bi bi-check2-circle text-success fs-2"></i>
                            </div>
                            <h3 class="fs-5 fw-bold text-dark mb-1">Tidak Ada Cucian yang Sedang Berjalan</h3>
                            <p class="text-muted small mb-3" style="max-width: 480px; margin: 0 auto;">
                                Seluruh pesanan Anda telah rampung atau belum ada pemesanan baru. Butuh cucian bersih hari ini?
                            </p>
                            <a href="layanan.php#order" class="btn btn-figma-order btn-sm py-2 px-4 mx-auto">
                                Pesan Penjemputan Sekarang
                            </a>
                        </div>
                    <?php else: ?>
                        <div class="d-flex flex-column gap-4">
                            <?php foreach ($pesananAktif as $item): ?>
                                <?php
                                $status = $item['status'] ?? 'Menunggu';
                                $badgeClass = match($status) {
                                    'Menunggu'     => 'bg-warning text-dark',
                                    'Diproses'     => 'bg-info text-dark',
                                    'Siap Diantar' => 'bg-primary text-white',
                                    default        => 'bg-secondary text-white'
                                };
                                $statusLabel = match($status) {
                                    'Menunggu'     => 'Menunggu Penjemputan Kurir',
                                    'Diproses'     => 'Sedang Dicuci & Setrika Uap',
                                    'Siap Diantar' => 'Siap Diantar ke Rumah',
                                    default        => $status
                                };
                                ?>
                                <div class="card card-custom shadow-sm border p-4">
                                    <div class="d-flex flex-column flex-md-row justify-content-between align-items-start align-items-md-center gap-3 border-bottom pb-3 mb-3">
                                        <div>
                                            <div class="d-flex align-items-center gap-2 mb-1">
                                                <span class="fw-bold fs-5 text-primary">#<?= e($item['kode_pesanan']) ?></span>
                                                <span class="badge <?= $badgeClass ?> px-3 py-1 rounded-pill small"><?= $statusLabel ?></span>
                                            </div>
                                            <div class="small text-muted">
                                                <i class="bi bi-calendar3 me-1"></i> Tgl Jemput: <?= date('d M Y', strtotime($item['tanggal_jemput'])) ?>
                                                <span class="mx-2">&bull;</span>
                                                <i class="bi bi-clock-history me-1"></i> Estimasi: <?= e((string)($item['estimasi_hari'] ?? 2)) ?> Hari Kerja
                                            </div>
                                        </div>
                                        <div class="text-md-end">
                                            <span class="small text-muted d-block">Total Biaya</span>
                                            <span class="fs-4 fw-bold text-success">Rp <?= number_format((float)($item['total_biaya'] ?? 0), 0, ',', '.') ?></span>
                                        </div>
                                    </div>

                                    <!-- Stepper Visual Progress Cucian -->
                                    <div class="order-stepper-wrap py-2 my-2">
                                        <div class="order-stepper position-relative d-flex justify-content-between">
                                            <?php
                                            $steps = ['Menunggu', 'Diproses', 'Siap Diantar', 'Selesai'];
                                            $currIdx = array_search($status, $steps, true);
                                            if ($currIdx === false) $currIdx = 0;
                                            ?>
                                            <?php foreach ($steps as $idx => $stepName): ?>
                                                <?php
                                                $isPassed = $idx <= $currIdx;
                                                $isActive = $idx === $currIdx;
                                                $icon = match($stepName) {
                                                    'Menunggu'     => 'bi-clock',
                                                    'Diproses'     => 'bi-water',
                                                    'Siap Diantar' => 'bi-truck',
                                                    'Selesai'      => 'bi-check-lg'
                                                };
                                                ?>
                                                <div class="step-node text-center <?= $isActive ? 'active' : '' ?> <?= $isPassed ? 'completed' : '' ?>">
                                                    <div class="step-icon mb-1">
                                                        <i class="bi <?= $icon ?>"></i>
                                                    </div>
                                                    <span class="step-label d-block small"><?= $stepName ?></span>
                                                </div>
                                            <?php endforeach; ?>
                                        </div>
                                    </div>

                                    <!-- Rincian Paket & Info Catatan -->
                                    <div class="row g-3 bg-light p-3 rounded-3 mt-2 border">
                                        <div class="col-sm-6 col-md-4">
                                            <span class="small text-muted d-block">Paket Layanan</span>
                                            <strong class="text-dark"><?= e($item['nama_layanan']) ?></strong>
                                        </div>
                                        <div class="col-sm-6 col-md-4">
                                            <span class="small text-muted d-block">Bobot / Jumlah</span>
                                            <strong class="text-dark"><?= e((string)$item['berat_jumlah']) ?> <?= e($item['satuan'] ?? 'kg') ?></strong>
                                        </div>
                                        <div class="col-12 col-md-4">
                                            <span class="small text-muted d-block">Catatan Khusus</span>
                                            <span class="small text-dark"><?= e($item['catatan'] ?: 'Tidak ada catatan khusus') ?></span>
                                        </div>
                                    </div>

                                    <!-- Tombol Aksi Pengelola (Khusus Admin) -->
                                    <?php if ($isAdmin && $status !== 'Selesai'): ?>
                                        <div class="mt-3 pt-3 border-top d-flex justify-content-end">
                                            <form action="cek_pesanan.php" method="POST" class="d-inline">
                                                <input type="hidden" name="csrf_token" value="<?= $csrfToken ?>">
                                                <input type="hidden" name="aksi" value="advance_status">
                                                <input type="hidden" name="pesanan_id" value="<?= (int)$item['id'] ?>">
                                                <input type="hidden" name="current_status" value="<?= e($status) ?>">
                                                <button type="submit" class="btn btn-sm btn-outline-primary rounded-pill px-3">
                                                    <i class="bi bi-arrow-right-circle me-1"></i> Majukan Status Pengerjaan
                                                </button>
                                            </form>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>

                <!-- RIWAYAT PESANAN SELESAI -->
                <div>
                    <h2 class="fs-4 fw-bold mb-3 text-dark">
                        <i class="bi bi-clock-history text-secondary me-2"></i>Riwayat Pesanan Selesai
                    </h2>

                    <?php if (empty($riwayatPesanan)): ?>
                        <div class="card card-custom p-4 text-center text-muted small shadow-sm">
                            Belum ada riwayat transaksi cucian yang selesai.
                        </div>
                    <?php else: ?>
                        <div class="card card-custom shadow-sm border overflow-hidden">
                            <div class="table-responsive">
                                <table class="table table-hover align-middle mb-0">
                                    <thead class="table-light">
                                        <tr class="small text-muted">
                                            <th class="ps-4">Kode Booking</th>
                                            <th>Paket Layanan</th>
                                            <th>Bobot / Jml</th>
                                            <th>Total Biaya</th>
                                            <th>Tgl Selesai</th>
                                            <th>Status</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($riwayatPesanan as $r): ?>
                                            <tr>
                                                <td class="ps-4 fw-bold text-primary">#<?= e($r['kode_pesanan']) ?></td>
                                                <td><?= e($r['nama_layanan']) ?></td>
                                                <td><?= e((string)$r['berat_jumlah']) ?> <?= e($r['satuan'] ?? 'kg') ?></td>
                                                <td class="fw-bold text-success">Rp <?= number_format((float)($r['total_biaya'] ?? 0), 0, ',', '.') ?></td>
                                                <td class="small text-muted"><?= date('d M Y', strtotime($r['tanggal_jemput'])) ?></td>
                                                <td>
                                                    <span class="badge bg-success bg-opacity-25 text-success border border-success border-opacity-50 px-3 py-1 rounded-pill">
                                                        <i class="bi bi-check-circle-fill me-1"></i> Selesai
                                                    </span>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>

            </div>
        </section>
    </main>

    <!-- Footer Standar -->
    <?php include 'includes/footer.php'; ?>

    <!-- Bootstrap 5 JS Bundle -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="assets/js/app.js?v=<?= time(); ?>"></script>
</body>
</html>

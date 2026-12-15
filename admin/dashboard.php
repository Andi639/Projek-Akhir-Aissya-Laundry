<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/config/auth.php';

// Proteksi Halaman Admin (Otorisasi Akses - Modul 10 & Panduan OBE)
requireAdmin('../beranda_utama.php', '../login_admin.php');

$pdo = db();
$msg = null;
$msgType = 'success';
$activeTab = trim((string)($_GET['tab'] ?? ($_POST['tab'] ?? 'order')));
if (!in_array($activeTab, ['order', 'layanan'], true)) {
    $activeTab = 'order';
}

// Handle Action: Update Status Pesanan via Prepared Statement
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['aksi'])) {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {
        $msg = 'Sesi keamanan tidak valid (Token CSRF kadaluarsa).';
        $msgType = 'danger';
    } else {
        $aksi = $_POST['aksi'];

        // 1. Update Status Pesanan & Pembayaran
        if ($aksi === 'update_status') {
            $activeTab = 'order';
            $pesananId = filter_var($_POST['pesanan_id'] ?? null, FILTER_VALIDATE_INT);
            $statusBaru = trim((string)($_POST['status'] ?? ''));
            $statusBayar = isset($_POST['status_pembayaran']) ? trim((string)$_POST['status_pembayaran']) : null;
            $validStatus = ['Menunggu', 'Diproses', 'Siap Diantar', 'Selesai', 'Batal'];
            $validStatusBayar = ['Belum Dibayar', 'Sudah Dibayar'];

            if ($pesananId && in_array($statusBaru, $validStatus, true) && $pdo instanceof PDO) {
                try {
                    if ($statusBayar && in_array($statusBayar, $validStatusBayar, true)) {
                        $stmt = $pdo->prepare('UPDATE pesanan SET status = :status, status_pembayaran = :bayar WHERE id = :id');
                        $stmt->execute(['status' => $statusBaru, 'bayar' => $statusBayar, 'id' => $pesananId]);
                    } else {
                        $stmt = $pdo->prepare('UPDATE pesanan SET status = :status WHERE id = :id');
                        $stmt->execute(['status' => $statusBaru, 'id' => $pesananId]);
                    }
                    $msg = "Status pesanan #{$pesananId} berhasil diperbarui menjadi '{$statusBaru}'.";
                } catch (Exception $e) {
                    $msg = 'Gagal memperbarui status: ' . $e->getMessage();
                    $msgType = 'danger';
                }
            }
        }

        // 1.B Update Khusus Status Pembayaran (Kurir / Pengelola)
        elseif ($aksi === 'update_pembayaran') {
            $activeTab = 'order';
            $pesananId = filter_var($_POST['pesanan_id'] ?? null, FILTER_VALIDATE_INT);
            $statusBayarBaru = trim((string)($_POST['status_pembayaran'] ?? ''));
            $validStatusBayar = ['Belum Dibayar', 'Sudah Dibayar'];

            if ($pesananId && in_array($statusBayarBaru, $validStatusBayar, true) && $pdo instanceof PDO) {
                try {
                    $stmt = $pdo->prepare('UPDATE pesanan SET status_pembayaran = :bayar WHERE id = :id');
                    $stmt->execute(['bayar' => $statusBayarBaru, 'id' => $pesananId]);
                    $msg = "Status pembayaran pesanan #{$pesananId} berhasil diperbarui menjadi '{$statusBayarBaru}'.";
                } catch (Exception $e) {
                    $msg = 'Gagal memperbarui status pembayaran: ' . $e->getMessage();
                    $msgType = 'danger';
                }
            }
        }

        // 2. Hapus Pesanan
        elseif ($aksi === 'hapus_pesanan') {
            $activeTab = 'order';
            $pesananId = filter_var($_POST['pesanan_id'] ?? null, FILTER_VALIDATE_INT);
            if ($pesananId) {
                if (!isset($_SESSION['deleted_demo_orders'])) {
                    $_SESSION['deleted_demo_orders'] = [];
                }
                if (!in_array($pesananId, $_SESSION['deleted_demo_orders'], true)) {
                    $_SESSION['deleted_demo_orders'][] = $pesananId;
                }

                if ($pdo instanceof PDO) {
                    try {
                        $stmt = $pdo->prepare('DELETE FROM pesanan WHERE id = :id');
                        $stmt->execute(['id' => $pesananId]);
                        $msg = "Pesanan #{$pesananId} berhasil dihapus dari sistem.";
                    } catch (Exception $e) {
                        $msg = 'Gagal menghapus pesanan: ' . $e->getMessage();
                        $msgType = 'danger';
                    }
                } else {
                    $msg = "Pesanan #{$pesananId} berhasil dihapus.";
                }
            }
        }

        // 3. Tambah Layanan Baru
        elseif ($aksi === 'tambah_layanan') {
            $activeTab = 'layanan';
            $nama = trim((string)($_POST['nama_layanan'] ?? ''));
            $kategori = trim((string)($_POST['kategori'] ?? 'Kiloan'));
            $harga = filter_var($_POST['harga'] ?? 0, FILTER_VALIDATE_INT);
            $satuan = trim((string)($_POST['satuan'] ?? 'kg'));
            $estimasi = filter_var($_POST['estimasi_hari'] ?? 2, FILTER_VALIDATE_INT);
            $deskripsi = trim((string)($_POST['deskripsi'] ?? ''));

            if ($nama !== '' && $harga > 0 && $pdo instanceof PDO) {
                try {
                    $stmt = $pdo->prepare('INSERT INTO layanan (nama_layanan, kategori, harga, satuan, estimasi_hari, deskripsi) 
                                           VALUES (:nama, :kategori, :harga, :satuan, :estimasi, :deskripsi)');
                    $stmt->execute([
                        'nama'      => $nama,
                        'kategori'  => $kategori,
                        'harga'     => $harga,
                        'satuan'    => $satuan,
                        'estimasi'  => $estimasi,
                        'deskripsi' => $deskripsi
                    ]);
                    $msg = "Layanan baru '{$nama}' berhasil ditambahkan ke katalog.";
                } catch (Exception $e) {
                    $msg = 'Gagal menambah layanan: ' . $e->getMessage();
                    $msgType = 'danger';
                }
            }
        }

        // 4. Hapus Layanan
        elseif ($aksi === 'hapus_layanan') {
            $activeTab = 'layanan';
            $layananId = filter_var($_POST['layanan_id'] ?? null, FILTER_VALIDATE_INT);
            if ($layananId && $pdo instanceof PDO) {
                try {
                    $stmt = $pdo->prepare('DELETE FROM layanan WHERE id = :id');
                    $stmt->execute(['id' => $layananId]);
                    $msg = "Layanan #{$layananId} berhasil dihapus dari katalog.";
                } catch (Exception $e) {
                    $msg = 'Gagal menghapus layanan: ' . $e->getMessage();
                    $msgType = 'danger';
                }
            }
        }
    }
}

// Ambil data statistik & tabel dari database
$totalPesanan = 0;
$pesananMenunggu = 0;
$pesananProses = 0;
$pesananSelesai = 0;
$daftarPesanan = [];
$daftarLayanan = [];

if ($pdo instanceof PDO) {
    try {
        // Query Statistik via Prepared Statements
        $totalPesanan = (int)$pdo->query('SELECT COUNT(*) FROM pesanan')->fetchColumn();
        $pesananMenunggu = (int)$pdo->query("SELECT COUNT(*) FROM pesanan WHERE status = 'Menunggu'")->fetchColumn();
        $pesananProses = (int)$pdo->query("SELECT COUNT(*) FROM pesanan WHERE status = 'Diproses'")->fetchColumn();
        $pesananSelesai = (int)$pdo->query("SELECT COUNT(*) FROM pesanan WHERE status = 'Selesai'")->fetchColumn();

        // Query Daftar Pesanan dengan JOIN
        $stmtPesanan = $pdo->query('
            SELECT p.*, u.nama as nama_pelanggan, u.no_hp, u.alamat, l.nama_layanan, l.satuan
            FROM pesanan p
            JOIN users u ON p.user_id = u.id
            JOIN layanan l ON p.layanan_id = l.id
            ORDER BY p.id DESC
        ');
        $daftarPesanan = $stmtPesanan->fetchAll();

        // Query Layanan
        $daftarLayanan = $pdo->query('SELECT * FROM layanan ORDER BY id ASC')->fetchAll();
    } catch (Exception $e) {
        // Fallback jika database belum ada data
    }
}

// Fallback demo data hanya jika DB offline (bukan saat DB kosong setelah data dihapus)
if (!($pdo instanceof PDO) && empty($daftarPesanan)) {
    $deletedDemo = $_SESSION['deleted_demo_orders'] ?? [];
    $demoList = [
        [
            'id' => 1,
            'kode_pesanan' => 'AL-2026-001',
            'nama_pelanggan' => 'Andi',
            'no_hp' => '082198765432',
            'nama_layanan' => 'Cuci Komplit (Cuci + Setrika Uap)',
            'berat_jumlah' => 4.0,
            'satuan' => 'kg',
            'total_biaya' => 32000,
            'metode_pembayaran' => 'Cash',
            'status_pembayaran' => 'Belum Dibayar',
            'tanggal_jemput' => date('Y-m-d'),
            'status' => 'Diproses',
            'catatan' => 'Jangan pakai pewangi menyengat.'
        ],
        [
            'id' => 2,
            'kode_pesanan' => 'AL-2026-002',
            'nama_pelanggan' => 'Andi',
            'no_hp' => '082287115221',
            'nama_layanan' => 'Cuci Sepatu Premium',
            'berat_jumlah' => 2.0,
            'satuan' => 'pasang',
            'total_biaya' => 70000,
            'metode_pembayaran' => 'QRIS',
            'status_pembayaran' => 'Sudah Dibayar',
            'tanggal_jemput' => date('Y-m-d'),
            'status' => 'Menunggu',
            'catatan' => 'Midsole tolong dibersihkan ekstra.'
        ]
    ];
    $daftarPesanan = array_values(array_filter($demoList, static fn(array $item): bool => !in_array((int)$item['id'], $deletedDemo, true)));
    $totalPesanan = count($daftarPesanan);
    $pesananMenunggu = count(array_filter($daftarPesanan, static fn(array $item): bool => $item['status'] === 'Menunggu'));
    $pesananProses = count(array_filter($daftarPesanan, static fn(array $item): bool => $item['status'] === 'Diproses'));
    $pesananSelesai = count(array_filter($daftarPesanan, static fn(array $item): bool => $item['status'] === 'Selesai'));
}

// Fallback master data layanan jika database lokal masih kosong
if (empty($daftarLayanan)) {
    $daftarLayanan = [
        [
            'id' => 1,
            'nama_layanan' => 'Cuci Komplit (Cuci + Setrika Uap)',
            'kategori' => 'Kiloan',
            'harga' => 8000,
            'satuan' => 'kg',
            'estimasi_hari' => 2,
            'deskripsi' => 'Pakaian dicuci bersih, diberi pewangi tahan lama, disetrika uap rapi, dan dikemas plastik kedap udara.'
        ],
        [
            'id' => 2,
            'nama_layanan' => 'Cuci Kering Lipat',
            'kategori' => 'Kiloan',
            'harga' => 6000,
            'satuan' => 'kg',
            'estimasi_hari' => 2,
            'deskripsi' => 'Pakaian dicuci bersih higienis, dikeringkan mesin hingga 100%, dan dilipat rapi.'
        ],
        [
            'id' => 3,
            'nama_layanan' => 'Setrika Uap Kiloan',
            'kategori' => 'Kiloan',
            'harga' => 5000,
            'satuan' => 'kg',
            'estimasi_hari' => 1,
            'deskripsi' => 'Layanan khusus setrika uap halus untuk pakaian yang sudah dicuci sendiri di rumah.'
        ],
        [
            'id' => 4,
            'nama_layanan' => 'Cuci Bed Cover & Selimut',
            'kategori' => 'Satuan',
            'harga' => 25000,
            'satuan' => 'pcs',
            'estimasi_hari' => 2,
            'deskripsi' => 'Pembersihan mendalam untuk bed cover besar dan selimut tebal bebas tungau dan debu.'
        ],
        [
            'id' => 5,
            'nama_layanan' => 'Cuci Sepatu Premium',
            'kategori' => 'Satuan',
            'harga' => 35000,
            'satuan' => 'pasang',
            'estimasi_hari' => 2,
            'deskripsi' => 'Deep cleaning khusus material sneakers, kanvas, suede dengan sabun premium anti-rusak.'
        ],
        [
            'id' => 6,
            'nama_layanan' => 'Express Kilat 6 Jam Selesai',
            'kategori' => 'Express',
            'harga' => 15000,
            'satuan' => 'kg',
            'estimasi_hari' => 1,
            'deskripsi' => 'Layanan prioritas selesai hari ini, siap antar kembali ke lokasi pelanggan dalam hitungan jam.'
        ]
    ];
}

$csrfToken = generateCsrfToken();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Panel Pengelola Admin - Aissya Laundry</title>
    <!-- Bootstrap 5 & Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css">
    <link rel="stylesheet" href="../assets/css/style.css?v=<?= time(); ?>">
    <script>
        (function() {
            const theme = localStorage.getItem('aissya_theme') || 'dark';
            document.documentElement.setAttribute('data-theme', theme);
            document.documentElement.setAttribute('data-bs-theme', theme);
        })();
    </script>
    <style>
        .admin-sidebar {
            width: 260px;
            min-height: 100vh;
            background: #0f172a;
            color: #ffffff;
        }
        .admin-sidebar .nav-link {
            color: #94a3b8;
            border-radius: 12px;
            padding: 11px 16px;
            font-size: 0.95rem;
            transition: all 0.2s ease;
            cursor: pointer;
        }
        .admin-sidebar .nav-link:hover {
            color: #ffffff;
            background: rgba(255, 255, 255, 0.08);
        }
        .admin-sidebar .nav-link.active {
            background-color: #06b6d4 !important;
            color: #0b1120 !important;
            font-weight: 700 !important;
            box-shadow: 0 4px 12px rgba(6, 182, 212, 0.35);
        }
        @media (max-width: 991px) {
            .admin-sidebar {
                width: 100%;
                min-height: auto;
            }
        }
    </style>
</head>
<body class="bg-light">

    <div class="d-flex flex-column flex-lg-row">

        <!-- Sidebar Admin -->
        <aside class="admin-sidebar p-3 d-flex flex-column" aria-label="Sidebar Admin">
            <a href="dashboard.php" class="d-flex align-items-center mb-4 text-white text-decoration-none fs-5 fw-bold">
                <i class="bi bi-water text-info me-2 fs-4"></i> Admin Aissya
            </a>
            <hr class="text-secondary my-2">

            <!-- Navigasi Menu Terpisah (Pemisahan Panel Order & Kelola Layanan) -->
            <nav class="nav nav-pills flex-column gap-2 mb-auto" id="adminSidebarNav" role="tablist">
                <button type="button" class="nav-link text-start w-100 border-0 <?= ($activeTab === 'order') ? 'active' : '' ?>" id="tab-order-btn" data-bs-toggle="pill" data-bs-target="#panel-order" role="tab" aria-controls="panel-order" aria-selected="<?= ($activeTab === 'order') ? 'true' : 'false' ?>">
                    <i class="bi bi-speedometer2 me-2"></i> Ringkasan &amp; Order
                </button>
                <button type="button" class="nav-link text-start w-100 border-0 <?= ($activeTab === 'layanan') ? 'active' : '' ?>" id="tab-layanan-btn" data-bs-toggle="pill" data-bs-target="#panel-layanan" role="tab" aria-controls="panel-layanan" aria-selected="<?= ($activeTab === 'layanan') ? 'true' : 'false' ?>">
                    <i class="bi bi-tags me-2"></i> Kelola Layanan
                </button>
                <a href="../beranda_utama.php" class="nav-link text-white opacity-75">
                    <i class="bi bi-arrow-left-circle me-2"></i> Ke Halaman Warga
                </a>
            </nav>

            <hr class="text-secondary my-3">
            <div class="mb-3 px-2 small" style="color: #cbd5e1;">
                Masuk sebagai:<br>
                <strong class="text-light"><?= e($_SESSION['user_nama'] ?? 'Admin') ?></strong>
                <span class="badge bg-warning text-dark d-block mt-1">Role: Administrator</span>
            </div>
            <a href="../login_admin.php?aksi=logout" class="btn btn-outline-danger btn-sm w-100">
                <i class="bi bi-box-arrow-right me-1"></i> Logout Sistem
            </a>
        </aside>

        <!-- Main Content Panel -->
        <main id="main-content" class="flex-grow-1 p-3 p-lg-4">

            <!-- Topbar Header Dinamis Sesuai Menu Aktif -->
            <header class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2 border-bottom pb-3">
                <div>
                    <h1 class="fw-bold fs-3 mb-0" id="page-title"><?= ($activeTab === 'layanan') ? 'Kelola Master Data Layanan' : 'Dashboard Ringkasan &amp; Order' ?></h1>
                    <p class="text-muted small mb-0" id="page-subtitle"><?= ($activeTab === 'layanan') ? 'Kelola katalog paket layanan laundry, kategori, dan tarif operasional.' : 'Pantau metrik harian dan proses seluruh transaksi pesanan cucian masuk.' ?></p>
                </div>
                <div class="d-flex gap-2 align-items-center">
                    <button type="button" class="btn btn-outline-secondary btn-sm btn-toggle-theme" title="Ganti Tema">
                        <i class="bi bi-moon-stars-fill theme-icon text-info"></i>
                    </button>
                    <button type="button" class="btn btn-outline-secondary btn-sm" onclick="location.reload();">
                        <i class="bi bi-arrow-clockwise me-1"></i> Segarkan Data
                    </button>
                    <a href="../api/health.php" target="_blank" class="btn btn-info btn-sm text-dark fw-semibold">
                        <i class="bi bi-activity me-1"></i> Status API
                    </a>
                </div>
            </header>

            <!-- Pesan Notifikasi Sukses/Gagal -->
            <?php if ($msg): ?>
                <div class="alert alert-<?= $msgType ?> alert-dismissible fade show py-2 px-3 small rounded-3 mb-4" role="alert">
                    <i class="bi bi-<?= ($msgType === 'success') ? 'check-circle-fill' : 'exclamation-circle-fill' ?> me-2"></i>
                    <span><?= e($msg) ?></span>
                    <button type="button" class="btn-close py-2" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            <?php endif; ?>

            <!-- Konten Panel Terpisah Berdasarkan Menu Sidebar -->
            <div class="tab-content" id="adminPanelsContent">

                <!-- PANEL 1: RINGKASAN & DAFTAR PESANAN -->
                <div class="tab-pane fade <?= ($activeTab === 'order') ? 'show active' : '' ?>" id="panel-order" role="tabpanel" aria-labelledby="tab-order-btn">
                    <!-- Kartu Statistik Cepat (Modul 10 CRUD) -->
                    <section class="row g-3 mb-4" id="overview">
                        <div class="col-6 col-md-3">
                            <div class="card card-custom p-3 border-start border-4 border-primary shadow-sm">
                                <div class="d-flex justify-content-between align-items-center">
                                    <div>
                                        <span class="text-muted small">Total Pesanan</span>
                                        <h3 class="fw-bold mb-0 text-primary"><?= $totalPesanan ?></h3>
                                    </div>
                                    <i class="bi bi-receipt fs-2 text-primary opacity-50"></i>
                                </div>
                            </div>
                        </div>
                        <div class="col-6 col-md-3">
                            <div class="card card-custom p-3 border-start border-4 border-warning shadow-sm">
                                <div class="d-flex justify-content-between align-items-center">
                                    <div>
                                        <span class="text-muted small">Dalam Proses</span>
                                        <h3 class="fw-bold mb-0 text-warning"><?= $pesananProses ?></h3>
                                    </div>
                                    <i class="bi bi-hourglass-split fs-2 text-warning opacity-50"></i>
                                </div>
                            </div>
                        </div>
                        <div class="col-6 col-md-3">
                            <div class="card card-custom p-3 border-start border-4 border-info shadow-sm">
                                <div class="d-flex justify-content-between align-items-center">
                                    <div>
                                        <span class="text-muted small">Perlu Dijemput</span>
                                        <h3 class="fw-bold mb-0 text-info"><?= $pesananMenunggu ?></h3>
                                    </div>
                                    <i class="bi bi-truck fs-2 text-info opacity-50"></i>
                                </div>
                            </div>
                        </div>
                        <div class="col-6 col-md-3">
                            <div class="card card-custom p-3 border-start border-4 border-success shadow-sm">
                                <div class="d-flex justify-content-between align-items-center">
                                    <div>
                                        <span class="text-muted small">Selesai Cuci</span>
                                        <h3 class="fw-bold mb-0 text-success"><?= $pesananSelesai ?></h3>
                                    </div>
                                    <i class="bi bi-check2-circle fs-2 text-success opacity-50"></i>
                                </div>
                            </div>
                        </div>
                    </section>

                    <!-- Tabel Data Transaksi Pesanan (CRUD Read, Update, Delete) -->
                    <section class="card card-custom shadow-sm mb-4">
                        <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                            <h5 class="fw-bold mb-0"><i class="bi bi-table me-2 text-info"></i>Daftar Seluruh Pesanan Masuk</h5>
                            <span class="badge bg-light text-dark border"><?= count($daftarPesanan) ?> Data</span>
                        </div>
                        <div class="card-body p-0">
                            <div class="table-responsive">
                                <table class="table table-hover align-middle mb-0">
                                    <thead class="table-light">
                                        <tr>
                                            <th>Kode / ID</th>
                                            <th>Pelanggan</th>
                                            <th>Layanan Dipilih</th>
                                            <th>Berat / Jml</th>
                                            <th>Total Biaya</th>
                                            <th>Metode & Status Bayar</th>
                                            <th>Tgl Jemput</th>
                                            <th>Status Pengerjaan</th>
                                            <th>Aksi Pengelola / Kurir</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php if (empty($daftarPesanan)): ?>
                                            <tr>
                                                <td colspan="9" class="text-center py-4 text-muted">Belum ada pesanan yang tercatat di sistem.</td>
                                            </tr>
                                        <?php else: ?>
                                            <?php foreach ($daftarPesanan as $p): ?>
                                                <?php
                                                $metode = $p['metode_pembayaran'] ?? 'Cash';
                                                $statusBayar = $p['status_pembayaran'] ?? 'Belum Dibayar';
                                                $metodeIcon = ($metode === 'QRIS') ? 'bi-qr-code text-primary' : 'bi-cash-stack text-success';
                                                $isLunas = ($statusBayar === 'Sudah Dibayar');
                                                $bayarBadgeClass = $isLunas
                                                    ? 'bg-success bg-opacity-10 text-success border border-success border-opacity-25' 
                                                    : 'bg-danger bg-opacity-10 text-danger border border-danger border-opacity-25';
                                                $bayarIcon = $isLunas ? 'bi-check-circle-fill' : 'bi-hourglass-split';
                                                ?>
                                                <tr>
                                                    <td>
                                                        <strong class="text-info"><?= e($p['kode_pesanan'] ?? 'AL-'.($p['id'] ?? 1)) ?></strong><br>
                                                        <small class="text-muted">#<?= (int)$p['id'] ?></small>
                                                    </td>
                                                    <td>
                                                        <strong><?= e($p['nama_pelanggan'] ?? 'Pelanggan') ?></strong><br>
                                                        <small class="text-muted"><i class="bi bi-whatsapp text-success me-1"></i><?= e($p['no_hp'] ?? '-') ?></small>
                                                    </td>
                                                    <td><?= e($p['nama_layanan'] ?? 'Paket Cuci') ?></td>
                                                    <td><?= e((string)$p['berat_jumlah']) ?> <?= e($p['satuan'] ?? 'kg') ?></td>
                                                    <td class="fw-bold text-success">Rp <?= number_format((float)($p['total_biaya'] ?? 0), 0, ',', '.') ?></td>
                                                    <td>
                                                        <div class="d-flex flex-column gap-1">
                                                            <span class="small fw-semibold"><i class="bi <?= $metodeIcon ?> me-1"></i><?= e($metode) ?></span>
                                                            <span class="badge <?= $bayarBadgeClass ?> py-1 px-2 text-start d-inline-flex align-items-center gap-1" style="width: fit-content; font-size: 0.78rem;">
                                                                <i class="bi <?= $bayarIcon ?>"></i> <?= e($statusBayar) ?>
                                                            </span>
                                                        </div>
                                                    </td>
                                                    <td><?= e($p['tanggal_jemput'] ?? date('Y-m-d')) ?></td>
                                                    <td>
                                                        <?php
                                                        $st = $p['status'] ?? 'Menunggu';
                                                        $badgeClass = match($st) {
                                                             'Menunggu' => 'bg-warning text-dark',
                                                             'Diproses' => 'bg-info text-dark',
                                                             'Siap Diantar' => 'bg-primary text-white',
                                                             'Selesai' => 'bg-success text-white',
                                                             default => 'bg-secondary text-white'
                                                         };
                                                         ?>
                                                         <span class="badge <?= $badgeClass ?> px-2 py-1"><?= e($st) ?></span>
                                                     </td>
                                                     <td>
                                                         <div class="d-flex flex-column gap-1">
                                                             <!-- Form Ubah Status Cepat via POST Terparameterisasi -->
                                                             <form action="dashboard.php" method="POST" class="d-inline-flex gap-1 align-items-center">
                                                                 <input type="hidden" name="csrf_token" value="<?= $csrfToken ?>">
                                                                 <input type="hidden" name="aksi" value="update_status">
                                                                 <input type="hidden" name="tab" value="order">
                                                                 <input type="hidden" name="pesanan_id" value="<?= (int)$p['id'] ?>">

                                                                 <select name="status" class="form-select form-select-sm" style="width: auto;" onchange="this.form.submit()" aria-label="Ubah status pesanan">
                                                                     <option value="Menunggu" <?= ($st === 'Menunggu') ? 'selected' : '' ?>>Menunggu</option>
                                                                     <option value="Diproses" <?= ($st === 'Diproses') ? 'selected' : '' ?>>Diproses</option>
                                                                     <option value="Siap Diantar" <?= ($st === 'Siap Diantar') ? 'selected' : '' ?>>Siap Diantar</option>
                                                                     <option value="Selesai" <?= ($st === 'Selesai') ? 'selected' : '' ?>>Selesai</option>
                                                                     <option value="Batal" <?= ($st === 'Batal') ? 'selected' : '' ?>>Batal</option>
                                                                 </select>
                                                                 <button type="submit" class="btn btn-outline-primary btn-sm" title="Simpan Status Pengerjaan">
                                                                     <i class="bi bi-check2"></i>
                                                                 </button>

                                                                 <!-- Tombol Hapus Pesanan -->
                                                                 <button type="button" class="btn btn-outline-danger btn-sm" title="Hapus Pesanan" onclick="if(confirm('Yakin ingin menghapus pesanan ini?')) { document.getElementById('del-form-<?= (int)$p['id'] ?>').submit(); }">
                                                                     <i class="bi bi-trash"></i>
                                                                 </button>
                                                             </form>

                                                             <!-- Tombol Aksi Cepat Kurir: Update Status Pembayaran -->
                                                             <form action="dashboard.php" method="POST" class="d-inline">
                                                                 <input type="hidden" name="csrf_token" value="<?= $csrfToken ?>">
                                                                 <input type="hidden" name="aksi" value="update_pembayaran">
                                                                 <input type="hidden" name="tab" value="order">
                                                                 <input type="hidden" name="pesanan_id" value="<?= (int)$p['id'] ?>">
                                                                 <input type="hidden" name="status_pembayaran" value="<?= $isLunas ? 'Belum Dibayar' : 'Sudah Dibayar' ?>">
                                                                 
                                                                 <?php if (!$isLunas): ?>
                                                                     <button type="submit" class="btn btn-sm btn-success py-1 px-2 w-100 d-inline-flex align-items-center justify-content-center gap-1" style="font-size: 0.78rem;" title="Klik untuk memverifikasi pembayaran">
                                                                         <i class="bi bi-cash-coin"></i>
                                                                         <span>Tandai Lunas</span>
                                                                     </button>
                                                                 <?php else: ?>
                                                                     <button type="submit" class="btn btn-sm btn-outline-secondary py-1 px-2 w-100 d-inline-flex align-items-center justify-content-center gap-1" style="font-size: 0.78rem;" title="Klik untuk membatalkan status lunas jika ada kesalahan">
                                                                         <i class="bi bi-arrow-counterclockwise"></i>
                                                                         <span>Batal Lunas</span>
                                                                     </button>
                                                                 <?php endif; ?>
                                                             </form>

                                                             <!-- Hidden Form Delete terpisah -->
                                                             <form id="del-form-<?= (int)$p['id'] ?>" action="dashboard.php" method="POST" class="d-none">
                                                                 <input type="hidden" name="csrf_token" value="<?= $csrfToken ?>">
                                                                 <input type="hidden" name="aksi" value="hapus_pesanan">
                                                                 <input type="hidden" name="tab" value="order">
                                                                 <input type="hidden" name="pesanan_id" value="<?= (int)$p['id'] ?>">
                                                             </form>
                                                         </div>
                                                     </td>
                                                 </tr>
                                             <?php endforeach; ?>
                                         <?php endif; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </section>
                </div>

                <!-- PANEL 2: KELOLA LAYANAN & TARIF -->
                <div class="tab-pane fade <?= ($activeTab === 'layanan') ? 'show active' : '' ?>" id="panel-layanan" role="tabpanel" aria-labelledby="tab-layanan-btn">
                    <!-- Section Kelola Layanan (CRUD Tambah, Lihat, Hapus) -->
                    <section class="card card-custom shadow-sm mb-4" id="kelola-layanan">
                        <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center flex-wrap gap-2">
                            <div>
                                <h5 class="fw-bold mb-0"><i class="bi bi-tags me-2 text-info"></i>Master Data Layanan &amp; Tarif</h5>
                                <small class="text-muted">Kelola paket laundry, harga, estimasi durasi, dan kategori layanan</small>
                            </div>
                            <button type="button" class="btn btn-accent btn-sm d-inline-flex align-items-center gap-1" data-bs-toggle="collapse" data-bs-target="#formTambahLayanan">
                                <i class="bi bi-plus-circle"></i>
                                <span>Tambah Layanan Baru</span>
                            </button>
                        </div>
                        <div class="card-body">
                            
                            <!-- Form Tambah Layanan Baru (Collapse) -->
                            <div class="collapse mb-4" id="formTambahLayanan">
                                <div class="card p-3 bg-light border rounded-3">
                                    <h6 class="fw-bold text-dark mb-3">Formulir Tambah Paket Layanan Baru</h6>
                                    <form action="dashboard.php" method="POST">
                                        <input type="hidden" name="csrf_token" value="<?= $csrfToken ?>">
                                        <input type="hidden" name="aksi" value="tambah_layanan">
                                        <input type="hidden" name="tab" value="layanan">

                                        <div class="row g-2">
                                            <div class="col-md-4">
                                                <label class="form-label small fw-semibold">Nama Layanan *</label>
                                                <input type="text" name="nama_layanan" class="form-control form-control-sm" placeholder="cth: Cuci Karpet Tebal" required>
                                            </div>
                                            <div class="col-md-2">
                                                <label class="form-label small fw-semibold">Kategori</label>
                                                <select name="kategori" class="form-select form-select-sm">
                                                    <option value="Kiloan">Kiloan</option>
                                                    <option value="Satuan">Satuan</option>
                                                    <option value="Express">Express</option>
                                                </select>
                                            </div>
                                            <div class="col-md-2">
                                                <label class="form-label small fw-semibold">Harga (Rp) *</label>
                                                <input type="number" name="harga" class="form-control form-control-sm" placeholder="cth: 20000" min="1000" required>
                                            </div>
                                            <div class="col-md-2">
                                                <label class="form-label small fw-semibold">Satuan</label>
                                                <input type="text" name="satuan" class="form-control form-control-sm" value="kg" placeholder="kg/pcs/meter">
                                            </div>
                                            <div class="col-md-2">
                                                <label class="form-label small fw-semibold">Estimasi (Hari)</label>
                                                <input type="number" name="estimasi_hari" class="form-control form-control-sm" value="2" min="1">
                                            </div>
                                            <div class="col-12 mt-2">
                                                <label class="form-label small fw-semibold">Deskripsi Layanan</label>
                                                <input type="text" name="deskripsi" class="form-control form-control-sm" placeholder="Keterangan singkat pengerjaan">
                                            </div>
                                            <div class="col-12 mt-3">
                                                <button type="submit" class="btn btn-primary btn-sm">
                                                    <i class="bi bi-save me-1"></i> Simpan Layanan Baru
                                                </button>
                                            </div>
                                        </div>
                                    </form>
                                </div>
                            </div>

                            <!-- List Layanan Aktif -->
                            <div class="row g-3">
                                <?php foreach ($daftarLayanan as $lay): ?>
                                    <div class="col-md-4">
                                        <div class="border rounded-3 p-3 h-100 bg-white shadow-sm d-flex flex-column justify-content-between">
                                            <div>
                                                <div class="d-flex justify-content-between align-items-start mb-2">
                                                    <span class="badge bg-info bg-opacity-10 text-info fw-bold"><?= e($lay['kategori']) ?></span>
                                                    <span class="fw-bold text-success small">Rp <?= number_format((float)$lay['harga'], 0, ',', '.') ?> /<?= e($lay['satuan']) ?></span>
                                                </div>
                                                <h6 class="fw-bold mt-2 mb-1 text-dark"><?= e($lay['nama_layanan']) ?></h6>
                                                <p class="text-muted small mb-2"><?= e($lay['deskripsi'] ?? '-') ?></p>
                                                <small class="text-secondary d-block"><i class="bi bi-clock me-1"></i>Estimasi: <?= (int)$lay['estimasi_hari'] ?> Hari Pengerjaan</small>
                                            </div>
                                            <div class="border-top pt-2 mt-3 text-end">
                                                <form action="dashboard.php" method="POST" class="d-inline" onsubmit="return confirm('Apakah Anda yakin ingin menghapus layanan <?= e($lay['nama_layanan']) ?>?');">
                                                    <input type="hidden" name="csrf_token" value="<?= $csrfToken ?>">
                                                    <input type="hidden" name="aksi" value="hapus_layanan">
                                                    <input type="hidden" name="tab" value="layanan">
                                                    <input type="hidden" name="layanan_id" value="<?= (int)$lay['id'] ?>">
                                                    <button type="submit" class="btn btn-outline-danger btn-sm py-0 px-2" style="font-size: 0.78rem;" title="Hapus Layanan">
                                                        <i class="bi bi-trash me-1"></i>Hapus Layanan
                                                    </button>
                                                </form>
                                            </div>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>

                        </div>
                    </section>
                </div>

            </div>

        </main>

    </div>

    <!-- Bootstrap Bundle JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Pembaruan Judul & URL saat Menu Sidebar Diklik
        const tabOrderBtn = document.getElementById('tab-order-btn');
        const tabLayananBtn = document.getElementById('tab-layanan-btn');
        const pageTitle = document.getElementById('page-title');
        const pageSubtitle = document.getElementById('page-subtitle');

        if (tabOrderBtn && tabLayananBtn) {
            tabOrderBtn.addEventListener('shown.bs.tab', () => {
                if (pageTitle) pageTitle.textContent = 'Dashboard Ringkasan & Order';
                if (pageSubtitle) pageSubtitle.textContent = 'Pantau metrik harian dan proses seluruh transaksi pesanan cucian masuk.';
                if (window.history.replaceState) {
                    window.history.replaceState(null, '', '?tab=order');
                }
            });

            tabLayananBtn.addEventListener('shown.bs.tab', () => {
                if (pageTitle) pageTitle.textContent = 'Kelola Master Data Layanan';
                if (pageSubtitle) pageSubtitle.textContent = 'Kelola katalog paket layanan laundry, kategori, dan tarif operasional.';
                if (window.history.replaceState) {
                    window.history.replaceState(null, '', '?tab=layanan');
                }
            });
        }

        // Fitur Ganti Tema Terang / Gelap
        document.querySelectorAll('.btn-toggle-theme').forEach(btn => {
            btn.addEventListener('click', () => {
                const current = document.documentElement.getAttribute('data-theme') || 'dark';
                const next = current === 'dark' ? 'light' : 'dark';
                document.documentElement.setAttribute('data-theme', next);
                document.documentElement.setAttribute('data-bs-theme', next);
                localStorage.setItem('aissya_theme', next);
                document.querySelectorAll('.theme-icon').forEach(icon => {
                    icon.classList.toggle('bi-moon-stars-fill', next === 'dark');
                    icon.classList.toggle('bi-sun-fill', next === 'light');
                });
            });
        });
    </script>
</body>
</html>

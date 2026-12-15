<?php
declare(strict_types=1);

require_once __DIR__ . '/config/auth.php';

$user = currentUser();
$isLoggedIn = isLoggedIn();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Katalog Layanan & Form Pemesanan Laundry Online Aissya Laundry Nunukan">
    <title>Layanan &amp; Pemesanan - Aissya Laundry Nunukan</title>
    <!-- Google Fonts Plus Jakarta Sans -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css">
    <link rel="stylesheet" href="assets/css/style.css?v=<?= (string)(@filemtime(__DIR__ . '/assets/css/style.css') ?: '1.0'); ?>">
</head>
<body class="bg-light">

    <!-- Navigasi -->
    <?php include 'includes/navbar.php'; ?>

    <main id="main-content">

        <!-- Header Section -->
        <header class="hero-custom text-center py-5">
            <div class="container py-3 page-anim">
                <span class="badge bg-info bg-opacity-25 border border-info text-info px-3 py-2 rounded-pill mb-2">
                    <i class="bi bi-tag-fill me-1"></i> Transparan &amp; Terjangkau
                </span>
                <h1 class="fw-bold display-6 mb-2 text-white">Daftar Layanan &amp; Pemesanan</h1>
                <p class="lead text-light opacity-75 mb-0" style="font-size: 1.1rem;">
                    Pilih paket kiloan atau satuan, lalu jadwalkan penjemputan langsung ke rumah Anda
                </p>
            </div>
        </header>

        <!-- ====================================================================
             KATALOG LAYANAN DINAMIS (MODUL 04, 05, 07)
             ==================================================================== -->
        <section class="py-5" id="katalog">
            <div class="container py-2">
                
                <!-- Bar Kontrol Interaktif: Pencarian, Filter Kategori, & Limit -->
                <div class="card card-custom p-3 mb-4 shadow-sm">
                    <div class="row g-3 align-items-center">
                        <!-- Input Pencarian Real-Time (Modul 05 Latihan 1) -->
                        <div class="col-12 col-md-5">
                            <label for="search-layanan" class="visually-hidden">Cari Layanan</label>
                            <div class="input-group">
                                <span class="input-group-text bg-white border-end-0"><i class="bi bi-search text-muted"></i></span>
                                <input type="search" id="search-layanan" class="form-control border-start-0" placeholder="Ketik nama paket atau kata kunci...">
                            </div>
                        </div>

                        <!-- Filter Kategori Tombol (Modul 05) -->
                        <div class="col-12 col-md-5">
                            <div class="btn-group w-100 flex-wrap" role="group" aria-label="Filter Kategori Layanan">
                                <button type="button" class="btn btn-accent btn-sm active" data-filter="Semua">Semua</button>
                                <button type="button" class="btn btn-outline-secondary btn-sm" data-filter="Kiloan">Kiloan</button>
                                <button type="button" class="btn btn-outline-secondary btn-sm" data-filter="Satuan">Satuan</button>
                                <button type="button" class="btn btn-outline-secondary btn-sm" data-filter="Express">Express</button>
                            </div>
                        </div>

                        <!-- Limit Item Selector (Modul 05 Latihan 3) -->
                        <div class="col-12 col-md-2">
                            <div class="d-flex align-items-center gap-1 justify-content-md-end">
                                <label for="select-limit" class="small text-muted mb-0">Tampil:</label>
                                <select id="select-limit" class="form-select form-select-sm" style="width: auto;" aria-label="Jumlah item per tampilan">
                                    <option value="5">5 item</option>
                                    <option value="10">10 item</option>
                                    <option value="100">Semua</option>
                                </select>
                            </div>
                        </div>
                    </div>

                    <!-- Ringkasan Statistik Data (Modul 04) -->
                    <div class="mt-2 text-muted small border-top pt-2" id="stat-layanan-info">
                        Memuat ringkasan data layanan...
                    </div>
                </div>

                <!-- State: Loading Indikator (Modul 07) -->
                <div id="api-loading" class="text-center py-5">
                    <div class="spinner-border text-info mb-2" role="status">
                        <span class="visually-hidden">Memuat...</span>
                    </div>
                    <p class="text-muted small mb-0">Mengambil data katalog layanan...</p>
                </div>

                <!-- State: Error Handling dengan Tombol Retry (Modul 07 Latihan 1) -->
                <div id="api-error" class="alert alert-danger d-none my-4 text-center" role="alert">
                    <i class="bi bi-exclamation-triangle-fill fs-3 d-block mb-2"></i>
                    <h5 class="fw-bold">Gagal Terhubung ke Layanan API</h5>
                    <p class="small text-muted mb-3 error-msg-text">Terjadi kendala saat meminta data dari server.</p>
                    <button type="button" id="btn-retry-api" class="btn btn-danger btn-sm">
                        <i class="bi bi-arrow-clockwise me-1"></i> Coba Muat Ulang
                    </button>
                </div>

                <!-- Container Kartu Layanan Hasil Render Dinamis DOM (Modul 05) -->
                <div class="row g-4" id="daftar-layanan-cards" aria-live="polite">
                    <!-- Elemen dirender secara aman melalui JavaScript assets/js/app.js -->
                </div>

                <!-- Pesan Kosong jika pencarian tidak menemukan hasil -->
                <div id="layanan-empty-msg" class="text-center py-5 d-none">
                    <i class="bi bi-search fs-1 text-muted d-block mb-2"></i>
                    <h5 class="text-secondary fw-bold">Layanan Tidak Ditemukan</h5>
                    <p class="text-muted small">Coba gunakan kata kunci pencarian lain atau pilih kategori Semua.</p>
                </div>

            </div>
        </section>

        <!-- ====================================================================
             FORM PEMESANAN AKSESIBEL & VALIDASI (MODUL 06)
             ==================================================================== -->
        <?php if ($isLoggedIn): ?>
        <section class="py-5 bg-white border-top border-bottom" id="form-pemesanan-section">
            <div class="container py-3">
                <div class="row justify-content-center">
                    <div class="col-lg-8">

                        <div class="text-center mb-4">
                            <span class="badge bg-primary bg-opacity-10 text-primary fw-bold px-3 py-2 rounded-pill mb-2">
                                <i class="bi bi-truck me-1"></i> Form Order Penjemputan
                            </span>
                            <h2 class="fw-bold text-dark mb-1">Formulir Pesanan Antar-Jemput</h2>
                            <p class="text-muted small">
                                Isi data penjemputan cucian Anda di bawah ini dengan lengkap dan benar
                            </p>
                        </div>

                        <div class="card card-custom p-4 shadow-sm border">

                            <!-- Status Notifikasi Aksesibel Form (Modul 06) -->
                            <div id="form-status" role="status" aria-live="polite" class="d-none"></div>

                            <!-- Area Preview Data Sebelum Kirim (Modul 06 Langkah 6) -->
                            <div id="preview-pesanan" class="d-none" aria-live="polite"></div>

                            <form id="form-pesanan" novalidate>
                                <div class="row g-3">

                                    <!-- Field 1: Nama Pemesan -->
                                    <div class="col-md-6 text-start">
                                        <label for="nama_pemesan" class="form-label fw-semibold small mb-1">
                                            Nama Lengkap Pemesan <span class="text-danger">*</span>
                                        </label>
                                        <div class="input-group">
                                            <span class="input-group-text bg-light"><i class="bi bi-person"></i></span>
                                            <input type="text" id="nama_pemesan" name="nama_pemesan" class="form-control" placeholder="Nama Anda" required minlength="3" aria-describedby="error-nama_pemesan" value="<?= e($user['nama'] ?? '') ?>">
                                        </div>
                                        <small id="error-nama_pemesan" class="error-feedback"></small>
                                    </div>

                                    <!-- Field 2: No WhatsApp -->
                                    <div class="col-md-6 text-start">
                                        <label for="no_hp" class="form-label fw-semibold small mb-1">
                                            Nomor WhatsApp Aktif <span class="text-danger">*</span>
                                        </label>
                                        <div class="input-group">
                                            <span class="input-group-text bg-light"><i class="bi bi-whatsapp"></i></span>
                                            <input type="tel" id="no_hp" name="no_hp" class="form-control" placeholder="08xxxxxxxxxx" required aria-describedby="error-no_hp" value="<?= e($user['no_hp'] ?? '') ?>">
                                        </div>
                                        <small id="error-no_hp" class="error-feedback"></small>
                                    </div>

                                    <!-- Field 3: Alamat Penjemputan -->
                                    <div class="col-12 text-start">
                                        <label for="alamat" class="form-label fw-semibold small mb-1">
                                            Alamat Lengkap / Patokan Rumah <span class="text-danger">*</span>
                                        </label>
                                        <textarea id="alamat" name="alamat" rows="2" class="form-control" placeholder="Alamat penjemputan cucian di wilayah Kabupaten Nunukan (cth: Jl. Tien Soeharto, Nunukan Timur)" required aria-describedby="error-alamat"></textarea>
                                        <small id="error-alamat" class="error-feedback"></small>
                                    </div>

                                    <!-- Field 4: Jenis Layanan -->
                                    <div class="col-md-6 text-start">
                                        <label for="layanan_id" class="form-label fw-semibold small mb-1">
                                            Pilih Jenis Paket Layanan <span class="text-danger">*</span>
                                        </label>
                                        <select id="layanan_id" name="layanan_id" class="form-select" required aria-describedby="error-layanan_id">
                                            <option value="">-- Memuat opsi layanan... --</option>
                                        </select>
                                        <small id="error-layanan_id" class="error-feedback"></small>
                                    </div>

                                    <!-- Field 5: Perkiraan Berat / Jumlah -->
                                    <div class="col-md-6 text-start">
                                        <label for="berat_jumlah" class="form-label fw-semibold small mb-1">
                                            Estimasi Berat (Kg) / Jumlah Item <span class="text-danger">*</span>
                                        </label>
                                        <div class="input-group">
                                            <input type="number" id="berat_jumlah" name="berat_jumlah" class="form-control" placeholder="cth: 3" min="1" step="0.5" value="1" required aria-describedby="error-berat_jumlah">
                                            <span class="input-group-text bg-light">Unit/Kg</span>
                                        </div>
                                        <small id="error-berat_jumlah" class="error-feedback"></small>
                                    </div>

                                    <!-- Field 6: Tanggal Penjemputan -->
                                    <div class="col-md-6 text-start">
                                        <label for="tanggal_jemput" class="form-label fw-semibold small mb-1">
                                            Jadwal Tanggal Penjemputan <span class="text-danger">*</span>
                                        </label>
                                        <input type="date" id="tanggal_jemput" name="tanggal_jemput" class="form-control" required aria-describedby="error-tanggal_jemput" value="<?= date('Y-m-d') ?>">
                                        <small id="error-tanggal_jemput" class="error-feedback"></small>
                                    </div>

                                    <!-- Estimasi Biaya Real-Time -->
                                    <div class="col-md-6 text-start">
                                        <label class="form-label fw-semibold small mb-1">Perkiraan Biaya (Otomatis):</label>
                                        <div class="p-2 px-3 rounded-2 bg-light border text-info fw-bold fs-5" id="live-estimasi-biaya">
                                            Rp 0
                                        </div>
                                    </div>

                                    <!-- Field: Metode Pembayaran -->
                                    <div class="col-12 text-start">
                                        <label class="form-label fw-semibold small mb-1">
                                            Pilih Metode Pembayaran <span class="text-danger">*</span>
                                        </label>
                                        <div class="row g-2">
                                            <div class="col-md-6">
                                                <div class="form-check p-3 rounded-3 border bg-light d-flex align-items-center gap-2 m-0 h-100">
                                                    <input class="form-check-input ms-0 me-2" type="radio" name="metode_pembayaran" id="metodeCash" value="Cash" checked>
                                                    <label class="form-check-label w-100" for="metodeCash" style="cursor: pointer;">
                                                        <span class="d-flex align-items-center justify-content-between">
                                                            <strong><i class="bi bi-cash-stack text-success me-1"></i> Tunai (Cash)</strong>
                                                            <span class="badge bg-secondary-subtle text-secondary small">Bayar ke Kurir</span>
                                                        </span>
                                                        <small class="text-muted d-block mt-1">Bayar tunai langsung saat kurir menjemput atau mengantar cucian.</small>
                                                    </label>
                                                </div>
                                            </div>
                                            <div class="col-md-6">
                                                <div class="form-check p-3 rounded-3 border bg-light d-flex align-items-center gap-2 m-0 h-100">
                                                    <input class="form-check-input ms-0 me-2" type="radio" name="metode_pembayaran" id="metodeQRIS" value="QRIS">
                                                    <label class="form-check-label w-100" for="metodeQRIS" style="cursor: pointer;">
                                                        <span class="d-flex align-items-center justify-content-between">
                                                            <strong><i class="bi bi-qr-code-scan text-primary me-1"></i> QRIS / E-Wallet</strong>
                                                            <span class="badge bg-primary-subtle text-primary small">Cashless</span>
                                                        </span>
                                                        <small class="text-muted d-block mt-1">Scan QRIS langsung setelah pesan &amp; otomatis kirim bukti ke WhatsApp Admin.</small>
                                                    </label>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="form-text small text-muted mt-2">
                                            <i class="bi bi-info-circle me-1"></i> Status awal pesanan: <span class="badge bg-warning text-dark">Belum Dibayar</span>. Kurir akan memperbarui status menjadi <span class="badge bg-success text-white">Sudah Dibayar</span> setelah menerima pembayaran.
                                        </div>
                                        <small id="error-metode_pembayaran" class="error-feedback"></small>
                                    </div>

                                    <!-- Field 7: Catatan Khusus -->
                                    <div class="col-12 text-start">
                                        <label for="catatan" class="form-label fw-semibold small mb-1">Catatan Tambahan (Opsional)</label>
                                        <input type="text" id="catatan" name="catatan" class="form-control" placeholder="cth: pakaian seragam jangan dicampur, jemput jam 2 siang">
                                    </div>

                                    <!-- Tombol Submit -->
                                    <div class="col-12 mt-4">
                                        <button type="submit" class="btn btn-accent w-100 py-3 fw-bold d-flex align-items-center justify-content-center gap-2">
                                            <i class="bi bi-calendar-check-fill fs-5"></i>
                                            <span>Hitung Rincian &amp; Siapkan Pesanan</span>
                                        </button>
                                        <small class="text-muted d-block text-center mt-2">
                                            <i class="bi bi-shield-lock me-1"></i> Data Anda aman dan diverifikasi secara otomatis pada sistem.
                                        </small>
                                    </div>

                                </div>
                            </form>

                            <!-- Area Pembayaran QRIS & Konfirmasi WhatsApp -->
                            <div id="qris-payment-container" class="mt-4 d-none"></div>

                        </div>

                    </div>
                </div>
            </div>
        </section>
        <?php else: ?>
        <!-- CTA Login untuk Tamu (tidak tampilkan form pemesanan) -->
        <section class="py-5 bg-white border-top border-bottom" id="form-pemesanan-section">
            <div class="container py-3">
                <div class="row justify-content-center">
                    <div class="col-lg-7 text-center">
                        <div class="p-5 rounded-4 border shadow-sm bg-white">
                            <div class="d-inline-flex align-items-center justify-content-center rounded-circle mb-4" style="width: 70px; height: 70px; background-color: rgba(2, 132, 199, 0.1);">
                                <i class="bi bi-lock-fill fs-2" style="color: #0284c7;"></i>
                            </div>
                            <h2 class="fw-bold fs-4 text-dark mb-2">Masuk untuk Memesan Layanan</h2>
                            <p class="text-muted mb-4">
                                Formulir pemesanan antar-jemput laundry hanya tersedia bagi pelanggan yang telah masuk ke akun. Daftar gratis sekarang dan nikmati layanan terbaik Aissya Laundry.
                            </p>
                            <div class="d-flex flex-wrap gap-3 justify-content-center">
                                <a href="index.php" class="btn btn-figma-order px-5 py-2 fw-semibold">
                                    <i class="bi bi-box-arrow-in-right me-2"></i>Masuk Sekarang
                                </a>
                                <a href="register.php" class="btn btn-outline-secondary rounded-pill px-5 py-2 fw-semibold">
                                    <i class="bi bi-person-plus me-2"></i>Daftar Akun
                                </a>
                            </div>
                            <p class="text-muted small mt-3 mb-0">
                                <i class="bi bi-info-circle me-1"></i> Halaman di atas (katalog layanan &amp; tarif) dapat dilihat tanpa login.
                            </p>
                        </div>
                    </div>
                </div>
            </div>
        </section>
        <?php endif; ?>

    </main>

    <!-- Footer -->
    <?php include 'includes/footer.php'; ?>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <!-- Script ES6 Modules (Modul 04, 05, 06, 07) -->
    <script type="module" src="assets/js/app.js?v=20261203-1"></script>
</body>
</html>

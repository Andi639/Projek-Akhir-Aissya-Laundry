<?php
declare(strict_types=1);

require_once __DIR__ . '/config/auth.php';
$isLoggedIn = isLoggedIn();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Kontak dan Lokasi Outlet Aissya Laundry Kabupaten Nunukan">
    <title>Kontak &amp; Lokasi - Aissya Laundry Nunukan</title>
    <!-- Google Fonts Plus Jakarta Sans -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css">
    <link rel="stylesheet" href="assets/css/style.css?v=<?= time(); ?>">
</head>
<body class="bg-light d-flex flex-column min-vh-100">

    <!-- Navigasi -->
    <?php include 'includes/navbar.php'; ?>

    <main id="main-content" class="flex-grow-1">

        <!-- Header Section -->
        <header class="hero-custom text-center py-5">
            <div class="container py-3 page-anim">
                <span class="badge bg-info bg-opacity-25 border border-info text-info px-3 py-2 rounded-pill mb-2">
                    <i class="bi bi-geo-alt-fill me-1"></i> Outlet Resmi Nunukan
                </span>
                <h1 class="fw-bold display-6 mb-2 text-white">Hubungi Kami &amp; Lokasi Outlet</h1>
                <p class="lead text-light opacity-75 mb-0" style="font-size: 1.1rem;">
                    Siap melayani penjemputan dan pengantaran cucian langsung ke rumah atau kost Anda
                </p>
            </div>
        </header>

        <!-- Konten Kontak -->
        <section class="py-5">
            <div class="container py-2">
                <div class="row g-4 justify-content-center">
                    
                    <!-- Informasi Kontak -->
                    <div class="col-lg-5 anim-stagger-1">
                        <article class="card card-custom p-4 h-100 shadow-sm border rounded-4">
                            <h2 class="fw-bold fs-4 text-dark mb-4"><i class="bi bi-info-circle text-info me-2"></i>Informasi Operasional</h2>
                            
                            <div class="d-flex align-items-start gap-3 mb-4">
                                <div class="feature-icon-wrapper flex-shrink-0 mb-0">
                                    <i class="bi bi-geo-alt-fill text-info fs-4"></i>
                                </div>
                                <div>
                                    <h3 class="fw-bold fs-6 mb-1">Alamat Outlet Pusat</h3>
                                    <p class="text-muted small mb-0">Kabupaten Nunukan, Kalimantan Utara (Wilayah Layanan Penjemputan: Nunukan Kota, Nunukan Selatan, Nunukan Timur, dan sekitarnya).</p>
                                </div>
                            </div>

                            <div class="d-flex align-items-start gap-3 mb-4">
                                <div class="feature-icon-wrapper flex-shrink-0 mb-0">
                                    <i class="bi bi-clock-fill text-info fs-4"></i>
                                </div>
                                <div>
                                    <h3 class="fw-bold fs-6 mb-1">Jam Operasional</h3>
                                    <p class="text-muted small mb-0">Senin - Minggu: 07.30 - 21.00 WITA<br><em>Layanan Antar-Jemput online buka setiap hari.</em></p>
                                </div>
                            </div>

                            <div class="d-flex align-items-start gap-3 mb-4">
                                <div class="feature-icon-wrapper flex-shrink-0 mb-0">
                                    <i class="bi bi-whatsapp text-success fs-4"></i>
                                </div>
                                <div>
                                    <h3 class="fw-bold fs-6 mb-1">WhatsApp Customer Service</h3>
                                    <p class="text-muted small mb-1">+62 822-8711-5221 (Andi Muhammad Arsa)</p>
                                    <a href="https://wa.me/6282287115221?text=Halo%20Aissya%20Laundry,%20saya%20mau%20tanya%20layanan" target="_blank" class="btn btn-outline-success btn-sm mt-1">
                                        <i class="bi bi-chat-dots me-1"></i> Chat WhatsApp Sekarang
                                    </a>
                                </div>
                            </div>
                        </article>
                    </div>

                    <!-- Peta & Panduan Wilayah -->
                    <div class="col-lg-7 anim-stagger-2">
                        <article class="card card-custom p-4 h-100 shadow-sm border rounded-4">
                            <h2 class="fw-bold fs-4 text-dark mb-3"><i class="bi bi-map-fill text-info me-2"></i>Area Jangkauan Layanan Antar-Jemput</h2>
                            <p class="text-muted small mb-3">
                                Kurir Aissya Laundry menjangkau seluruh area permukiman, kos-kosan, perkantoran, area pelabuhan, dan perhotelan di Kabupaten Nunukan.
                            </p>
                            
                            <div class="bg-light p-3 rounded-3 border mb-3">
                                <h3 class="fw-bold fs-6 text-dark mb-2"><i class="bi bi-check-all text-success me-1"></i> Keunggulan Layanan Penjemputan Kami:</h3>
                                <ul class="small text-muted mb-0 ps-3">
                                    <li class="mb-1">Timbangan digital dibawa langsung saat kurir menjemput di lokasi Anda.</li>
                                    <li class="mb-1">Nota digital langsung terbit otomatis melalui sistem web Aissya Laundry.</li>
                                    <li class="mb-1">Status cucian dapat dipantau langsung dari dashboard pemesanan.</li>
                                    <li>Gratis ongkos kirim untuk pesanan di atas 5 kg.</li>
                                </ul>
                            </div>

                            <div class="text-center mt-auto pt-3">
                                <a href="<?= $isLoggedIn ? 'layanan.php#order' : 'index.php' ?>" class="btn btn-accent w-100 py-3 fw-bold">
                                    <i class="bi bi-bag-plus-fill me-2"></i>Jadwalkan Penjemputan Cucian Anda Sekarang
                                </a>
                                <?php if (!$isLoggedIn): ?>
                                <p class="text-muted small mt-2 mb-0">
                                    <i class="bi bi-lock me-1"></i> Masuk ke akun terlebih dahulu untuk memesan.
                                </p>
                                <?php endif; ?>
                            </div>
                        </article>
                    </div>

                </div>
            </div>
        </section>

    </main>

    <!-- Footer -->
    <?php include 'includes/footer.php'; ?>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script type="module" src="assets/js/app.js"></script>
</body>
</html>

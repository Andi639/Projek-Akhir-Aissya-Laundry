<?php
declare(strict_types=1);

require_once __DIR__ . '/config/auth.php';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Profil Pengembang Sistem Aissya Laundry Tarakan - Mahasiswa Teknik Komputer UBT">
    <title>Tentang Saya - Aissya Laundry</title>
    <!-- Google Fonts Plus Jakarta Sans -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css">
    <link rel="stylesheet" href="assets/css/style.css?v=<?= time(); ?>">
</head>
<body class="bg-light d-flex flex-column min-vh-100">

    <!-- Panggil Navigasi (Modul 02) -->
    <?php include 'includes/navbar.php'; ?>

    <main id="main-content" class="container py-5 page-anim my-auto">
        <div class="row justify-content-center">
            <div class="col-lg-8">
                <article class="card shadow-sm border-0 p-4 rounded-4">
                    <div class="card-body text-center">
                        
                        <!-- Tempat Foto Diri (Modul 02 alt text informatif) -->
                        <img src="assets/images/arsa.jpg" alt="Foto Profil Pengembang Andi Muhammad Arsa" class="rounded-circle img-thumbnail mb-3 shadow-sm" style="width: 170px; height: 170px; object-fit: cover;" onerror="this.src='https://via.placeholder.com/170?text=Foto+Arsa';">
                        
                        <h1 class="fw-bold mb-1 fs-3">Andi Muhammad Arsa</h1>
                        <p class="text-info fw-semibold mb-3">Mahasiswa Teknik Komputer &middot; Universitas Borneo Tarakan</p>
                        
                        <hr class="my-4">

                        <!-- Deskripsi Diri -->
                        <div class="text-start">
                            <h2 class="fw-bold fs-5 mb-3 text-dark"><i class="bi bi-person-lines-fill text-info me-2"></i>Tentang Saya &amp; Proyek</h2>
                            <p class="text-muted leading-relaxed">
                                Halo! Saya <strong>Andi Muhammad Arsa</strong>, mahasiswa Teknik Komputer Universitas Borneo Tarakan. Web aplikasi <strong>Aissya Laundry</strong> ini saya kembangkan sebagai proyek individu mata kuliah Pemrograman Web berbasis Outcome-Based Education (OBE) sekaligus inovasi digitalisasi usaha laundry keluarga.
                            </p>
                            <p class="text-muted leading-relaxed">
                                Sistem ini mengintegrasikan struktur HTML5 semantik, CSS responsif modern, interaktivitas DOM &amp; Web Storage (JavaScript ES6+), validasi form aksesibel, konsumsi REST API (Fetch &amp; async/await), serta backend PHP 8.4 dan basis data relasional MySQL (PDO &amp; Prepared Statements).
                            </p>

                            <h2 class="fw-bold fs-5 mt-4 mb-3 text-dark"><i class="bi bi-award text-info me-2"></i>Teknologi yang Diterapkan</h2>
                            <div class="d-flex flex-wrap gap-2">
                                <span class="badge bg-primary px-3 py-2">HTML5 Semantik</span>
                                <span class="badge bg-secondary px-3 py-2">CSS3 &amp; Bootstrap 5</span>
                                <span class="badge bg-success px-3 py-2">JavaScript ES6+ &amp; Modules</span>
                                <span class="badge bg-info text-dark px-3 py-2">PHP 8.4 Backend</span>
                                <span class="badge bg-dark px-3 py-2">MySQL / PDO Prepared Statements</span>
                                <span class="badge bg-warning text-dark px-3 py-2">REST API Architecture</span>
                            </div>

                            <h2 class="fw-bold fs-5 mt-4 mb-3 text-dark"><i class="bi bi-envelope-at text-info me-2"></i>Kontak Pengembang</h2>
                            <ul class="list-unstyled text-muted small">
                                <li class="mb-2"><i class="bi bi-envelope text-primary me-2"></i><strong>Email:</strong> <a href="mailto:AndiMuhammadArsa@gmail.com" class="text-decoration-none">AndiMuhammadArsa@gmail.com</a></li>
                                <li class="mb-2"><i class="bi bi-whatsapp text-success me-2"></i><strong>WhatsApp:</strong> <a href="https://wa.me/6282287115221" target="_blank" class="text-decoration-none">+62 822-8711-5221</a></li>
                                <li><i class="bi bi-geo-alt text-danger me-2"></i><strong>Kampus:</strong> Fakultas Teknik, Universitas Borneo Tarakan, Kalimantan Utara</li>
                            </ul>
                        </div>

                    </div>
                </article>
            </div>
        </div>
    </main>

    <!-- Footer -->
    <?php include 'includes/footer.php'; ?>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script type="module" src="assets/js/app.js"></script>
</body>
</html>

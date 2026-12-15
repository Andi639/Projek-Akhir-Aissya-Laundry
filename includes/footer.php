<?php
declare(strict_types=1);
?>
<footer class="site-main-footer border-top py-5 mt-auto">
    <div class="container">
        <div class="row g-4 align-items-center">
            <!-- Brand & Info Usaha -->
            <div class="col-lg-5 text-center text-lg-start">
                <a class="d-inline-flex flex-column text-decoration-none mb-2" href="beranda_utama.php">
                    <div class="d-flex align-items-center brand-title-wrap">
                        <span class="brand-text-dark">AISSYA</span>
                        <span class="brand-text-accent ms-1">LAUNDRY</span>
                    </div>
                    <span class="brand-subtag">FAST AND CLEAN SERVICE</span>
                </a>
                <p class="footer-desc-text mb-0">
                    Layanan cuci kiloan, satuan premium, dan antar-jemput cucian terpercaya untuk warga di seluruh wilayah Kabupaten Nunukan.
                </p>
            </div>

            <!-- Tautan Navigasi Cepat -->
            <div class="col-lg-4 text-center">
                <span class="footer-heading-label d-block text-uppercase small fw-bold mb-3">Navigasi Halaman</span>
                <div class="d-flex flex-wrap justify-content-center gap-3 footer-nav-links">
                    <a href="beranda_utama.php" class="footer-link">Beranda</a>
                    <a href="tentang_saya.php" class="footer-link">Tentang Kami</a>
                    <a href="layanan.php" class="footer-link">Layanan &amp; Tarif</a>
                    <?php if (!empty($_SESSION['user_id'])): ?>
                    <a href="cek_pesanan.php" class="footer-link">Cek Pesanan</a>
                    <?php endif; ?>
                    <a href="kontak.php" class="footer-link">Lokasi &amp; Kontak</a>
                </div>
            </div>

            <!-- Kontak Bantuan & Hak Cipta -->
            <div class="col-lg-3 text-center text-lg-end">
                <a href="https://wa.me/6282287115221" target="_blank" class="btn btn-sm btn-outline-success rounded-pill px-3 py-2 mb-2 d-inline-flex align-items-center gap-2">
                    <i class="bi bi-whatsapp"></i>
                    <span>Hubungi CS WhatsApp</span>
                </a>
                <p class="footer-copyright-text mb-0 small">
                    &copy; 2026 Aissya Laundry Nunukan.<br>Seluruh hak cipta dilindungi.
                </p>
            </div>
        </div>
    </div>
</footer>

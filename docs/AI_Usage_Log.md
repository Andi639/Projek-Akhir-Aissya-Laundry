# AI Usage Log: Catatan Penggunaan Kecerdasan Buatan (AI)

**Proyek:** Sistem Informasi Aissya Laundry  
**Mata Kuliah:** Pemrograman Web (OBE Revisi 4 - 2026)  
**Mahasiswa:** Andi Muhammad Arsa (NIM: 2440304037)  
**Program Studi:** Sarjana Teknik Komputer, Universitas Borneo Tarakan  

> Sesuai ketentuan akademik Bagian 13 dan 19 Panduan Proyek Individu Final OBE, log ini mencatat seluruh interaksi dan penggunaan kecerdasan buatan sebagai alat bantu pengembangan yang terverifikasi dan dapat dipertanggungjawabkan saat sesi defense individu.

---

| Tanggal | Tool AI | Tujuan / Prompt Ringkas | Hasil yang Dipakai | Verifikasi & Perubahan oleh Mahasiswa |
|---|---|---|---|---|
| **05/10/2026** | Antigravity AI | Desain komponen Glassmorphism untuk login box dan gelembung latar belakang | Struktur CSS filter backdrop-blur dan animasi keyframes gelembung | Menyesuaikan kontras teks agar memenuhi standar WCAG AA (4.5:1) dan memastikan responsif di HP. |
| **21/10/2026** | Antigravity AI | Analisis arsitektur sistem dan perancangan skema database 3 tabel relasional | Skema DDL tabel `users`, `layanan`, dan `pesanan` beserta Foreign Key | Mengubah tipe data harga menjadi integer tanpa koma, menambahkan enum status pesanan, dan verifikasi relasi cascade. |
| **04/11/2026** | Antigravity AI | Pembuatan modul JavaScript ES6 (Array methods reduce, filter, find, map) | File `assets/js/utils.js` dan implementasi modular di `app.js` | Memastikan DOM rendering tidak menggunakan `innerHTML` untuk mencegah celah XSS, melainkan `createElement` & `textContent`. |
| **04/11/2026** | Antigravity AI | Pembuatan REST API PHP 8.4 dengan Middleware dan status code semantik | File `api/middleware.php`, `api/health.php`, `api/layanan.php`, dan `api/pesanan.php` | Menguji status code 200, 201, 400, 422, dan 405 melalui browser network dan fetch client. |
| **04/11/2026** | Antigravity AI | Validasi formulir aksesibel client-side dengan `aria-invalid` dan auto-focus | Logika fungsi `validateOrderForm()` pada `assets/js/app.js` | Menambahkan pengecekan tanggal pemesanan agar tidak dapat memilih tanggal lampau dan penanganan keyboard focus. |
| **04/11/2026** | Antigravity AI | Pengujian keamanan dan penyusunan bukti perbaikan before-after | File `docs/Security_Evidence.md` dan implementasi prepared statement PDO | Menguji payload injeksi SQL `' OR '1'='1` untuk membuktikan PDO dengan prepared statement berhasil menolak serangan. |

---

### Pernyataan Integritas Akademik
Seluruh kode yang dihasilkan dengan bantuan AI telah diuji, dipahami alur logikanya, diselaraskan dengan kebutuhan bisnis UMKM Aissya Laundry, dan siap dipertanggungjawabkan serta dimodifikasi secara langsung saat sesi evaluasi / defense praktikum.


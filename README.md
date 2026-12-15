# Aissya Laundry: Sistem Informasi Pemesanan & Penjemputan Laundry Online

**Proyek Individu Mata Kuliah Pemrograman Web (26TJ453127)**  
*Kurikulum Berbasis Outcome-Based Education (OBE) Revisi 4 - 2026*  
**Program Studi:** Sarjana Teknik Komputer, Fakultas Teknik, Universitas Borneo Tarakan  
**Pengembang / Kontributor:** Andi Muhammad Arsa (NIM: 2440304037)  
**Versi Release Candidate:** `v1.0.0-rc1`  
**URL Production (HTTPS):** [https://aissya-laundry.infinityfree.io/](https://aissya-laundry.infinityfree.io/)

---

## 1. Nama dan Tujuan Aplikasi
**Aissya Laundry** adalah aplikasi web full-stack untuk mendigitalkan proses pemesanan, penjemputan, penimbangan, pembayaran (Tunai & QRIS), serta pelacakan status cucian bagi usaha laundry di **Kabupaten Nunukan, Kalimantan Utara**.

---

## 2. Masalah yang Diselesaikan & Pengguna Sasaran

### Masalah yang Diselesaikan:
1. **Pencatatan Konvensional:** Menghindari risiko nota fisik hilang, sobek, atau salah hitung tarif cucian.
2. **Transparansi Penjemputan & Pembayaran:** Pelanggan dapat memesan online, melihat estimasi biaya, membayar via QRIS GoPay Merchant + konfirmasi WhatsApp otomatis, serta memantau progres cucian secara real-time.
3. **Keamanan Data & Akses:** Menerapkan password hashing `bcrypt`, PDO Prepared Statements, proteksi CSRF (`hash_equals`), mitigasi DOM-based XSS, serta pemisahan portal login Pelanggan & Admin (*anti account/role enumeration*).

### Target Pengguna:
* **Pelanggan (Warga Kabupaten Nunukan):** Memilih paket layanan, memesan penjemputan online, membayar QRIS/Tunai, dan melacak status cucian.
* **Administrator / Pengelola Outlet:** Memantau antrean pesanan masuk, mengubah status pengerjaan (auto-save), memverifikasi pembayaran, menghapus pesanan, dan mengelola katalog layanan.

---

## 3. Fitur Utama (Full-Stack)
1. **Portal Autentikasi Terpisah & Aman (`index.php`, `register.php`, `login_admin.php`):**
   - Hashing `bcrypt`, sesi aman (`HttpOnly`, `SameSite=Lax`, `session_regenerate_id`), proteksi CSRF token, serta ikon lihat/sembunyikan kata sandi.
   - Halaman `index.php` khusus pelanggan; `login_admin.php` khusus administrator (tersembunyi dari halaman pelanggan, pesan error generik mencegah *role enumeration*).
2. **Katalog Layanan Dinamis (`layanan.php`, `assets/js/app.js`):**
   - Render DOM aman (`createElement`, `textContent`), pencarian real-time, filter kategori (`Kiloan`, `Satuan`, `Express`), *limit selector*, dan *event delegation*.
3. **Pemesanan Aksesibel & Pembayaran QRIS + WhatsApp Otomatis:**
   - Validasi client-side & server-side (`aria-invalid`, `aria-describedby`, auto-focus error).
   - Metode **Tunai (Cash)** dan **QRIS / E-Wallet** (menampilkan barcode QRIS asli `assets/images/qris-aissya.jpg` dan membuka WhatsApp `wa.me` otomatis berisi rincian order).
4. **Pelacakan Status Real-Time (`cek_pesanan.php`, `beranda_utama.php`):**
   - Progress tracker `Menunggu` &rarr; `Diproses` &rarr; `Siap Diantar` &rarr; `Selesai`, serta riwayat pesanan dari database MySQL.
5. **Dashboard Operasional Admin (`admin/dashboard.php`):**
   - Ringkasan statistik, update status otomatis (`onchange`), tombol *Tandai Lunas / Batal Lunas*, hapus pesanan, dan CRUD katalog layanan.
6. **REST API Modern & Error Boundary (`api/*.php`):**
   - `health.php`, `layanan.php`, `pesanan.php`, `login.php`, `register.php`, `logout.php`, `me.php` dengan status code semantik (`200`, `201`, `400`, `401`, `403`, `404`, `405`, `422`, `500`).
7. **Preferensi UI Web Storage:**
   - Mode Gelap/Terang dan limit item tersimpan di `localStorage`.

---

## 4. Arsitektur / Tech Stack
* **Frontend:** HTML5 Semantik, CSS3 Responsif, Bootstrap 5.3, Bootstrap Icons, JavaScript ES6+ Modules (`utils.js`, `app.js`).
* **Backend:** PHP 8.4 (Strict Types, PDO MySQL, Prepared Statements, Exception Handling).
* **Database:** MySQL 5.7+ / MariaDB (`users`, `layanan`, `pesanan`).
* **Server Lokal / Fallback:** Laragon 5 (Apache 2.4 + MySQL).
* **Hosting Production:** InfinityFree (HTTPS aktif, `sql309.infinityfree.com`).
* **CI/CD:** GitHub Actions PHP 8.4 Syntax Check ([.github/workflows/ci.yml](.github/workflows/ci.yml)).

---

## 5. Persyaratan & Instalasi (Mode Lokal / Fallback Laragon 5 + PHP 8.4)
1. Pastikan **Laragon 5** berjalan (`Start All`: Apache & MySQL hijau) dengan **PHP 8.4**.
2. Simpan proyek di `C:\laragon\www\web-laundry`.
3. Salin `.env.example` menjadi `.env`:
   ```bash
   copy .env.example .env
   ```
4. Impor database melalui HeidiSQL atau phpMyAdmin (`http://localhost/phpmyadmin`):
   - Buat database `aissya_laundry`.
   - Impor [database/aissya_laundry_export.sql](database/aissya_laundry_export.sql) (atau [database/database.sql](database/database.sql)).
5. Buka di browser:
   - Pelanggan: `http://localhost/web-laundry/`
   - Admin: `http://localhost/web-laundry/login_admin.php`

---

## 6. Konfigurasi Environment (`.env`)
```env
APP_ENV=local          # Gunakan 'production' di hosting online
APP_DEBUG=true         # Gunakan 'false' di hosting online (display_errors=Off)
APP_URL=http://localhost/web-laundry

DB_HOST=127.0.0.1
DB_PORT=3306
DB_NAME=aissya_laundry
DB_USER=root
DB_PASS=
```
> File `.env` diabaikan oleh `.gitignore` dan dilindungi oleh `.htaccess` agar tidak dapat diakses publik.

---

## 7. Skema Database & ERD
3 tabel relasional dengan Foreign Key:
* `users` (`id`, `nama`, `email`, `username`, `password_hash`, `role`, `no_hp`, `alamat`)
* `layanan` (`id`, `nama_layanan`, `kategori`, `harga`, `satuan`, `estimasi_hari`, `deskripsi`)
* `pesanan` (`id`, `kode_pesanan`, `user_id` FK, `layanan_id` FK, `berat_jumlah`, `total_biaya`, `metode_pembayaran`, `status_pembayaran`, `tanggal_jemput`, `status`, `catatan`)

Lihat ERD lengkap: [database/ERD.md](database/ERD.md)

---

## 8. Dokumentasi API
Dokumentasi lengkap endpoint aktual (`Method | Endpoint | Tujuan | Auth/Role | Request | Response | Status Code`):
* 📄 [docs/API_Documentation.md](docs/API_Documentation.md)
* 📄 [docs/api.md](docs/api.md)

---

## 9. Akun Demo / Role (Untuk Pengujian Lokal & Dosen)
| Peran (Role) | Portal Login | Username | Password |
|---|---|---|---|
| **Administrator** | `/login_admin.php` | `admin` | `admin123` |
| **Pelanggan** | `/index.php` | `luna` | `luna123` |
| **Pelanggan (Demo)** | `/index.php` | `andi` | `umkm123` |

---

## 10. Testing, Security, Deployment & Screenshot
* **URL Live Production (HTTPS):** [https://aissya-laundry.infinityfree.io/](https://aissya-laundry.infinityfree.io/)
* **Portal Admin Production:** `https://aissya-laundry.infinityfree.io/login_admin.php`
* **Test Plan (14 Kasus Uji + 2 Negative Test):** [TEST_PLAN.md](TEST_PLAN.md)
* **Testing Evidence:** [docs/Testing_Evidence.md](docs/Testing_Evidence.md)
* **Security Evidence (OWASP Top 10:2025 Before-After):** [docs/Security_Evidence.md](docs/Security_Evidence.md)
* **Laporan Praktikum, Latihan & Tugas OBE (Modul 11–15):** [Latihan_dan_Obe.md](Latihan_dan_Obe.md)
* **Panduan Pengguna:** [docs/User_Guide.md](docs/User_Guide.md)
* **Screenshot Aplikasi:** *(Lampirkan tangkapan layar halaman Login Pelanggan, Login Admin, Katalog & Pembayaran QRIS, Cek Pesanan, dan Dashboard Admin saat pengumpulan akhir.)*

---

## 11. Kontributor
* **Andi Muhammad Arsa** (NIM: 2440304037) — Perancangan UI/UX, Pengembangan Frontend & Backend, Database, Pengujian Keamanan, dan Deployment.

---

## 12. AI Usage Disclosure
Pengembangan proyek ini memanfaatkan bantuan AI (debugging, audit keamanan OWASP, dokumentasi teknis, dan perapihan kode) secara transparan dengan verifikasi manual melalui pengujian lokal Laragon 5 (`php -l`, uji API, uji browser) dan pengujian live di InfinityFree. Rincian lengkap dicatat pada [docs/AI_Usage_Log.md](docs/AI_Usage_Log.md).

---

## 13. Lisensi & Sumber Aset
* **Lisensi:** MIT License (untuk keperluan pembelajaran akademik Pemrograman Web OBE — Universitas Borneo Tarakan).
* **Aset Pihak Ketiga:** Bootstrap 5.3 & Bootstrap Icons (MIT), Google Fonts *Plus Jakarta Sans* (OFL), serta library `vlucas/phpdotenv` (BSD-3-Clause).

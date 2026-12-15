# Matriks Bukti Pengujian Sistem (Testing Evidence)

**Proyek:** Aissya Laundry Online  
**Mata Kuliah:** Pemrograman Web (OBE) &middot; Universitas Borneo Tarakan  
**Standar Pengujian:** Jalur Normal, Edge Cases, Boundary Value, dan Penanganan Error  

---

## 1. Pengujian Antarmuka, DOM & Aksesibilitas (Modul 02, 03, 05)

| ID Uji | Komponen yang Diuji | Langkah Pengujian | Hasil yang Diharapkan | Status |
|---|---|---|---|---|
| **TC-UI-01** | Skip-to-content Link | Tekan tombol `Tab` pertama kali saat halaman dimuat | Link "Lewati ke konten utama" muncul di pojok kiri atas dan membawa fokus ke `<main>` | **PASSED** |
| **TC-UI-02** | Keyboard Focus Indicator | Navigasi seluruh form dan tombol hanya dengan keyboard | Muncul outline cyan tebal (`3px solid #06b6d4`) tanpa outline hilang | **PASSED** |
| **TC-UI-03** | Responsivitas Layar | Uji halaman pada resolusi 320px (HP kecil), 768px (Tablet), dan 1280px (Desktop) | Konten menyesuaikan tata letak, tidak ada horizontal scroll bar, tombol memenuhi tap target 44px | **PASSED** |
| **TC-UI-04** | Web Storage Tema | Klik tombol tema di navbar, lalu reload halaman | Pilihan tema (Gelap/Terang) tetap tersimpan di `localStorage` setelah browser direfresh | **PASSED** |
| **TC-UI-05** | Filter Kategori Layanan | Klik tombol kategori "Kiloan", "Satuan", "Express" | Daftar kartu layanan berganti seketika menggunakan fungsi `filterLayanan` tanpa reload | **PASSED** |
| **TC-UI-06** | Pencarian Real-Time | Ketik "Sepatu" pada kotak pencarian layanan | Halaman langsung menyaring dan hanya menampilkan paket Cuci Sepatu | **PASSED** |
| **TC-UI-07** | Event Delegation Detail | Klik tombol "Detail Paket" pada kartu layanan dinamis | Muncul kotak dialog detail informasi pengerjaan dan estimasi hari kerja | **PASSED** |

---

## 2. Pengujian Validasi Formulir Client-Side (Modul 06)

| ID Uji | Kasus Uji | Data Masukan | Respon Sistem | Status |
|---|---|---|---|---|
| **TC-VAL-01** | Field Kosong | Form dikirim dalam keadaan kosong | Submit dicegah (`preventDefault`), field ditandai `aria-invalid="true"`, muncul pesan error dekat field | **PASSED** |
| **TC-VAL-02** | Nama Terlalu Pendek | `nama_pemesan = "An"` (2 karakter) | Muncul error: *"Nama pemesan minimal 3 karakter."*, kursor otomatis fokus ke field nama | **PASSED** |
| **TC-VAL-03** | No WhatsApp Tidak Valid | `no_hp = "abcde"` (Bukan angka) | Muncul error: *"Format nomor WhatsApp tidak valid (contoh: 081234567890)."* | **PASSED** |
| **TC-VAL-04** | Tanggal Jemput Lampau | `tanggal_jemput = 2020-01-01` | Muncul error: *"Tanggal penjemputan tidak boleh tanggal lampau."* | **PASSED** |
| **TC-VAL-05** | Berat/Jumlah Nol atau Negatif | `berat_jumlah = -2` atau `0` | Muncul error: *"Berat atau jumlah cucian harus lebih dari 0."* | **PASSED** |
| **TC-VAL-06** | Jalur Sukses (Data Valid) | Nama: "Andi", HP: "082198765432", Layanan: Komplit, Berat: 4 kg | Muncul kotak **Preview Rincian Pesanan**, kalkulasi biaya otomatis Rp 32.000 | **PASSED** |

---

## 3. Pengujian REST API & Status Code HTTP (Modul 07, 08, 09, 10)

| ID Uji | Endpoint & Method | Skenario Request | Status Code Diharapkan | Hasil Pengujian | Status |
|---|---|---|---|---|---|
| **TC-API-01** | `GET /api/health.php` | Request normal tanpa parameter | `200 OK` | Respon JSON `{status: "ok", php_version: "8.4.11"}` | **PASSED** |
| **TC-API-02** | `GET /api/layanan.php` | Ambil seluruh katalog | `200 OK` | Mengembalikan array JSON 6 layanan aktif | **PASSED** |
| **TC-API-03** | `GET /api/layanan.php?kategori=Express` | Filter kategori Express | `200 OK` | Hanya mengembalikan item berkategori Express | **PASSED** |
| **TC-API-04** | `POST /api/pesanan.php` | Body JSON valid lengkap | `201 Created` | Pesanan tersimpan, kode unik `AL-2026...` dibuat | **PASSED** |
| **TC-API-05** | `POST /api/pesanan.php` | Body JSON rusak sintaks (`{nama:`) | `400 Bad Request` | Pesan error format JSON rusak | **PASSED** |
| **TC-API-06** | `POST /api/pesanan.php` | Data tanggal lampau atau nama kosong | `422 Unprocessable` | Mengembalikan rincian kolom yang gagal aturan bisnis | **PASSED** |
| **TC-API-07** | `DELETE /api/layanan.php` (Anonim) | Mengirim method DELETE tanpa sesi Admin | `401 Unauthorized` | Ditolak oleh guard middleware `requireRoleApi` | **PASSED** |
| **TC-API-08** | Offline Fallback Test | Server database dimatikan | `200 OK (Fallback)` | Sistem otomatis memuat fallback data aman | **PASSED** |

---

## 4. Pengujian CRUD Full-Stack, Validasi & Error Boundary (Modul 11)

| ID Uji | Fitur / Skenario | Endpoint & Method | Input / Parameter | Status Code & Respon | Status |
|---|---|---|---|---|---|
| **TC-M11-01** | Read Collection Pagination | `GET /api/pesanan.php?page=1&limit=5` | `page=1`, `limit=5` | `200 OK` + JSON meta pagination (`page`, `limit`, `total`, `total_pages`) | **PASSED** |
| **TC-M11-02** | Read Single Resource By ID Valid | `GET /api/layanan.php?id=1` | `id=1` | `200 OK` + Objek tunggal detail layanan Cuci Komplit | **PASSED** |
| **TC-M11-03** | Read Single Resource Not Found (Latihan E.2) | `GET /api/layanan.php?id=9999` | `id=9999` (tidak ada di database) | `404 Not Found` + `{"status":404,"message":"Layanan dengan ID #9999 tidak ditemukan."}` | **PASSED** |
| **TC-M11-04** | Create dengan Validasi Ketat | `POST /api/layanan.php` | `{"nama_layanan":"","harga":-500}` | `422 Unprocessable Entity` + Rincian key kesalahan input | **PASSED** |
| **TC-M11-05** | Update Resource By ID Valid | `PUT /api/pesanan.php` | `{"id":1,"status":"Selesai"}` | `200 OK` + Data pesanan terbaru dengan status "Selesai" | **PASSED** |
| **TC-M11-06** | Update Resource ID Tidak Ditemukan | `PUT /api/layanan.php` | `{"id":9999,"nama_layanan":"Baru"}` | `404 Not Found` + Pesan penolakan data tidak ditemukan | **PASSED** |
| **TC-M11-07** | Delete Resource ID Tidak Ditemukan (D.4) | `DELETE /api/layanan.php?id=9999` | `id=9999` (Sesi Admin) | `404 Not Found` + Pesan bahwa resource target tidak ada | **PASSED** |
| **TC-M11-08** | Delete Resource Sukses (D.4) | `DELETE /api/layanan.php?id=7` | `id=7` (Sesi Admin) | `200 OK` + Resource berhasil dihapus dari database | **PASSED** |
| **TC-M11-09** | Simulasi Error DB Tanpa Stack Trace Leak (E.3) | `GET /api/pesanan.php?id=1` (Simulasi DB Crash) | SQL Exception sengaja dipicu | `500 Internal Server Error` + Pesan generik tanpa bocor username/password/stack trace | **PASSED** |

---

## 5. Pengujian Autentikasi, Sesi, RBAC & Hashing (Modul 12)

| ID Uji | Fitur Keamanan | Endpoint & Method | Aksi Pengujian | Respon Diharapkan | Status |
|---|---|---|---|---|---|
| **TC-M12-01** | BCRYPT Password Hashing | `POST /api/register.php` | Daftar user baru dengan kata sandi teks polos | Password di-hash menggunakan algoritma `PASSWORD_BCRYPT` (prefix `$2y$12$`), teks asli tidak pernah disimpan | **PASSED** |
| **TC-M12-02** | Cegah Email Duplikat | `POST /api/register.php` | Mendaftarkan email yang sudah terdaftar | `409 Conflict` + Pesan bahwa email sudah digunakan | **PASSED** |
| **TC-M12-03** | Login Gagal (Bad Credential) | `POST /api/login.php` | Email benar, password salah | `401 Unauthorized` + `{"status":401,"message":"Email atau kata sandi tidak cocok."}` | **PASSED** |
| **TC-M12-04** | Login Sukses & Session Fixation | `POST /api/login.php` | Kredensial benar | `200 OK` + ID sesi diperbarui via `session_regenerate_id(true)`, cookie `PHPSESSID` disematkan | **PASSED** |
| **TC-M12-05** | Profil Endpoint Tanpa Sesi (E.2) | `GET /api/me.php` | Request tanpa cookie sesi | `401 Unauthorized` + `"Sesi login tidak aktif atau telah kedaluwarsa"` | **PASSED** |
| **TC-M12-06** | Profil Endpoint Sesi Valid (E.2) | `GET /api/me.php` | Request dengan cookie sesi aktif | `200 OK` + Data profil user (kolom `password_hash` dikecualikan secara ketat) | **PASSED** |
| **TC-M12-07** | Otorisasi RBAC: Akses Terlarang (E.3) | `DELETE /api/layanan.php?id=2` | Request dengan sesi role `pelanggan` | `403 Forbidden` + `"Akses ditolak: role Anda tidak memiliki izin untuk tindakan ini."` | **PASSED** |
| **TC-M12-08** | Otorisasi RBAC: Akses Diizinkan | `DELETE /api/layanan.php?id=2` | Request dengan sesi role `admin` | `200 OK` + Layanan berhasil dihapus | **PASSED** |
| **TC-M12-09** | Logout Menyeluruh (D.6) | `POST /api/logout.php` | Sesi aktif mengirim logout | `200 OK` + `$_SESSION` dikosongkan, file sesi server dihancurkan, cookie kedaluwarsa | **PASSED** |
| **TC-M12-10** | Verifikasi Pasca-Logout | `GET /api/me.php` | Dipanggil segera setelah TC-M12-09 | `401 Unauthorized` (membuktikan sesi benar-benar hangus) | **PASSED** |

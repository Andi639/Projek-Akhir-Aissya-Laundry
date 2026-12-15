# Dokumentasi REST API: Aissya Laundry System

**Basis URL:** `http://localhost/web-laundry/api`  
**Format Pertukaran Data:** JSON (`Content-Type: application/json; charset=utf-8`)  
**Standar Arsitektur:** RESTful HTTP Semantics (Sesuai Modul 11 & Modul 12)  

---

## 1. Tabel Master Dokumentasi Endpoint (Format Standar Modul 11 Tugas OBE)

| METHOD | PATH | TUJUAN | PARAMETER / REQUEST BODY | CONTOH RESPONSE | STATUS CODE |
|---|---|---|---|---|---|
| `GET` | `/health.php` | Memeriksa ketersediaan server dan database | Tidak ada | `{"status":200,"message":"Layanan API beroperasi normal","data":{"status":"ok"}}` | `200 OK`, `500 Internal Server Error` |
| `GET` | `/layanan.php` | Mengambil seluruh katalog paket layanan (filter kategori, pencarian, dan pagination) | Query: `kategori` (string), `search` (string), `page` (int), `limit` (int) | `{"status":200,"data":[{"id":1,"nama_layanan":"Cuci Komplit",...}],"meta":{"pagination":{"page":1,"limit":10,"total":6,"total_pages":1}}}` | `200 OK`, `500 Internal Server Error` |
| `GET` | `/layanan.php?id={id}` | Mengambil detail spesifik satu paket layanan berdasarkan ID | Query: `id` (int, wajib) | `{"status":200,"message":"Data layanan #1 berhasil diambil","data":{"id":1,"nama_layanan":"Cuci Komplit",...}}` | `200 OK`, `400 Bad Request`, `404 Not Found`, `500 Internal Server Error` |
| `POST` | `/layanan.php` | Menambahkan paket layanan baru ke katalog (Hak Akses: Admin) | JSON Body: `nama_layanan` (string max 100), `kategori` (Kiloan/Satuan/Express), `harga` (int > 0), `satuan` (string), `estimasi_hari` (int > 0), `deskripsi` (string) | `{"status":201,"message":"Layanan baru berhasil ditambahkan","data":{"id":7,...}}` | `201 Created`, `401 Unauthorized`, `403 Forbidden`, `422 Unprocessable Entity`, `500 Internal Server Error` |
| `PUT / PATCH` | `/layanan.php` | Memperbarui data paket layanan berdasarkan ID (Hak Akses: Admin) | JSON Body / Query: `id` (int, wajib), field yang ingin diupdate: `nama_layanan`, `kategori`, `harga`, `satuan`, `estimasi_hari`, `deskripsi` | `{"status":200,"message":"Layanan #1 berhasil diperbarui.","data":{"id":1,...}}` | `200 OK`, `400 Bad Request`, `401 Unauthorized`, `403 Forbidden`, `404 Not Found`, `422 Unprocessable Entity`, `500 Internal Server Error` |
| `DELETE` | `/layanan.php?id={id}` | Menghapus paket layanan dari katalog dengan existence check (Hak Akses: Admin) | Query / Body: `id` (int, wajib) | `{"status":200,"message":"Layanan #7 berhasil dihapus.","data":{"id":7}}` | `200 OK`, `400 Bad Request`, `401 Unauthorized`, `403 Forbidden`, `404 Not Found`, `500 Internal Server Error` |
| `GET` | `/pesanan.php` | Mengambil daftar pesanan cucian (filter status, user_id, search, pagination) | Query: `status` (string), `user_id` (int), `search` (string), `page` (int), `limit` (int) | `{"status":200,"data":[{"id":1,"kode_pesanan":"AL-2026-001",...}],"meta":{"pagination":{"page":1,"limit":10,"total":12,"total_pages":2}}}` | `200 OK`, `500 Internal Server Error` |
| `GET` | `/pesanan.php?id={id}` | Mengambil detail spesifik satu pesanan berdasarkan ID | Query: `id` (int, wajib) | `{"status":200,"message":"Data pesanan #1 berhasil diambil","data":{"id":1,"kode_pesanan":"AL-2026-001",...}}` | `200 OK`, `400 Bad Request`, `404 Not Found`, `500 Internal Server Error` |
| `POST` | `/pesanan.php` | Menerima dan memvalidasi order cucian baru dengan penghitungan total biaya otomatis | JSON Body: `nama` (string), `no_hp` (string angka 10-15 digit), `alamat` (string min 5 char), `layanan_id` (int), `berat_jumlah` (float > 0), `tanggal_jemput` (YYYY-MM-DD), `catatan` (opsional) | `{"status":201,"message":"Pesanan berhasil dibuat","data":{"id":13,"kode_pesanan":"AL-20261112-999","total_biaya":32000,...}}` | `201 Created`, `400 Bad Request`, `404 Not Found (layanan)`, `422 Unprocessable Entity`, `500 Internal Server Error` |
| `PUT / PATCH` | `/pesanan.php` | Memperbarui status pengerjaan atau catatan pesanan berdasarkan ID | JSON Body: `id` (int, wajib), `status` (Menunggu/Diproses/Siap Antar/Selesai/Dibatalkan), `catatan` (opsional) | `{"status":200,"message":"Pesanan #1 berhasil diperbarui","data":{"id":1,"status":"Selesai",...}}` | `200 OK`, `400 Bad Request`, `404 Not Found`, `422 Unprocessable Entity`, `500 Internal Server Error` |
| `DELETE` | `/pesanan.php?id={id}` | Membatalkan / menghapus pesanan dengan existence check (Hak Akses: Admin) | Query / Body: `id` (int, wajib) | `{"status":200,"message":"Pesanan #13 berhasil dihapus","data":{"id":13}}` | `200 OK`, `400 Bad Request`, `401 Unauthorized`, `403 Forbidden`, `404 Not Found`, `500 Internal Server Error` |
| `POST` | `/register.php` | Pendaftaran akun baru pelanggan / petugas dengan hashing kata sandi BCRYPT | JSON Body: `nama` (string), `email` (valid email), `password` (string min 6 char), `no_hp` (string), `alamat` (string), `role` (opsional, default 'pelanggan') | `{"status":201,"message":"Registrasi akun berhasil","data":{"id":5,"nama":"Andi","email":"andi@example.com","role":"pelanggan"}}` | `201 Created`, `400 Bad Request`, `409 Conflict (email ada)`, `422 Unprocessable Entity`, `500 Internal Server Error` |
| `POST` | `/login.php` | Verifikasi kredensial, regenerasi ID sesi, dan inisiasi sesi aktif aman | JSON Body: `email` (string/email), `password` (string) | `{"status":200,"message":"Login berhasil","data":{"user":{"id":2,"nama":"Andi","email":"andi@example.com","role":"pelanggan"}}}` | `200 OK`, `400 Bad Request`, `401 Unauthorized`, `500 Internal Server Error` |
| `GET` | `/me.php` | Mengambil profil user yang sedang aktif terautentikasi (tanpa password_hash) | Header: Cookie `PHPSESSID` otomatis | `{"status":200,"message":"Profil pengguna berhasil diambil","data":{"id":2,"nama":"Andi","email":"andi@example.com","role":"pelanggan"}}` | `200 OK`, `401 Unauthorized`, `500 Internal Server Error` |
| `POST` | `/logout.php` | Mengakhiri sesi, membersihkan $_SESSION, menghapus cookie sesi di browser | Header: Cookie `PHPSESSID` | `{"status":200,"message":"Logout berhasil, sesi telah dihapus"}` | `200 OK` |

---

## 2. Matriks Otorisasi & Hak Akses (Role-Based Access Control) Modul 12

Sistem membedakan derajat wewenang secara mutlak pada level server PHP:

| Endpoint & Action | Publik (Tanpa Login) | Pelanggan / User Biasa | Administrator |
|---|---|---|---|
| `GET /api/layanan.php` | Diizinkan (Katalog Publik) | Diizinkan | Diizinkan |
| `GET /api/layanan.php?id={id}` | Diizinkan | Diizinkan | Diizinkan |
| `POST /api/layanan.php` | Ditolak (`401 Unauthorized`) | Ditolak (`403 Forbidden`) | Diizinkan (`201 Created`) |
| `PUT /api/layanan.php` | Ditolak (`401 Unauthorized`) | Ditolak (`403 Forbidden`) | Diizinkan (`200 OK`) |
| `DELETE /api/layanan.php` | Ditolak (`401 Unauthorized`) | Ditolak (`403 Forbidden`) | Diizinkan (`200 OK`) |
| `GET /api/pesanan.php` | Diizinkan (Riwayat Terbuka) | Diizinkan | Diizinkan |
| `POST /api/pesanan.php` | Diizinkan (Form Booking) | Diizinkan | Diizinkan |
| `PUT /api/pesanan.php` | Diizinkan (Update Status) | Diizinkan | Diizinkan |
| `DELETE /api/pesanan.php` | Ditolak (`401 Unauthorized`) | Ditolak (`403 Forbidden`) | Diizinkan (`200 OK`) |
| `POST /api/register.php` | Diizinkan (Pendaftaran Publik) | Diizinkan | Diizinkan |
| `POST /api/login.php` | Diizinkan (Autentikasi) | Diizinkan | Diizinkan |
| `GET /api/me.php` | Ditolak (`401 Unauthorized`) | Diizinkan (`200 OK`) | Diizinkan (`200 OK`) |
| `POST /api/logout.php` | Diizinkan (`200 OK`) | Diizinkan (`200 OK`) | Diizinkan (`200 OK`) |

---

## 3. Analisis Modul 12 Latihan E.1: Mengapa Tombol UI Tersembunyi Tidak Cukup untuk Otorisasi

Menyembunyikan tombol aksi pada antarmuka (UI) menggunakan properti CSS seperti `display: none`, `visibility: hidden`, atau menghapus elemen dari DOM via JavaScript **bukanlah mekanisme otorisasi yang aman**.

### Alasan Keamanan Teknis:
1. **Client-Side Berada di Bawah Kontrol Pengguna**:
   Kode frontend (HTML, CSS, JavaScript) berjalan seutuhnya di peramban (browser) pengguna. Setiap pengguna dapat membuka browser DevTools (Inspect Element), menghapus kelas CSS tersembunyi, atau mengeksekusi fungsi JavaScript langsung dari Console.
2. **Bypass via HTTP Client**:
   Penyerang tidak memerlukan antarmuka web sama sekali. Penyerang dapat langsung mengirimkan permintaan HTTP menggunakan alat seperti Postman, Thunder Client, curl, atau script Python langsung ke URL endpoint backend (misalnya `DELETE /api/layanan.php?id=1`).
3. **Prinsip Defense in Depth & Server-Side Enforcement**:
   Keamanan otorisasi sejati wajib ditegakkan di sisi server (Server-Side Authorization). Setiap permintaan yang masuk ke endpoint yang dilindungi harus divalidasi status sesi (`requireLoginApi()`) dan hak wewenangnya (`requireRoleApi(['admin'])`). Jika pengguna tidak berwenang, server wajib menolak dengan kode status HTTP `403 Forbidden` sebelum logika bisnis atau database tersentuh.

---

## 4. Analisis Modul 12 Latihan E.3: Perbedaan HTTP 401 Unauthorized vs HTTP 403 Forbidden

| Poin Perbandingan | HTTP 401 Unauthorized | HTTP 403 Forbidden |
|---|---|---|
| **Definisi Semantik** | Pengguna belum terotentikasi (siapa Anda belum diketahui oleh sistem). | Pengguna sudah terotentikasi, namun tidak memiliki wewenang atau hak akses atas sumber daya yang diminta. |
| **Kondisi Sesi / Token** | Sesi tidak ada, cookie sesi hilang/kedaluwarsa, atau kredensial login salah. | Sesi valid dan identitas pengguna dikenali (misalnya login sebagai `pelanggan`), tetapi rute memerlukan wewenang `admin`. |
| **Tindakan Klien yang Sesuai** | Klien harus mengarahkan pengguna ke halaman login untuk memasukkan kredensial yang sah. | Klien tidak perlu meminta login ulang; klien harus menampilkan pesan penolakan hak akses kepada pengguna. |
| **Contoh Kasus di Aissya Laundry** | Mengakses `GET /api/me.php` tanpa cookie sesi, atau memanggil `DELETE /api/layanan.php` saat belum login sama sekali. | Pengguna dengan role `pelanggan` mencoba menghapus paket layanan via `DELETE /api/layanan.php?id=2`. |

---

## 5. Diagram & Analisis Modul 12 D.8: Session-Based vs JWT-Based Authentication

### A. Diagram Alur Kerja

```text
=============================================================================
1. SESSION-BASED AUTHENTICATION (Stateful)
=============================================================================
Client (Browser)                           Server (PHP & DB / File Sesi)
     |                                                  |
     |---- 1. POST /api/login.php {user, pass} -------->|
     |                                                  |-- Verifikasi hash BCRYPT
     |                                                  |-- Buat ID Sesi unik di server
     |                                                  |-- Simpan data user di $_SESSION
     |<--- 2. Set-Cookie: PHPSESSID=abc123xyz ----------|
     |        (HttpOnly, SameSite=Lax)                  |
     |                                                  |
     |---- 3. GET /api/me.php (Cookie: PHPSESSID) ----->|
     |                                                  |-- Cari sesi abc123xyz di server
     |<--- 4. HTTP 200 OK {user profile} ---------------|
     |                                                  |
     |---- 5. POST /api/logout.php (Cookie) ----------->|
     |                                                  |-- Hancurkan sesi di server
     |<--- 6. Set-Cookie: PHPSESSID=deleted; Expires ---|-- Akses langsung hangus

=============================================================================
2. JWT-BASED AUTHENTICATION (Stateless)
=============================================================================
Client (Browser / Mobile)                 Server (Auth API)
     |                                                  |
     |---- 1. POST /api/login {user, pass} ------------>|
     |                                                  |-- Verifikasi hash BCRYPT
     |                                                  |-- Buat Token: Header.Payload.Signature
     |<--- 2. HTTP 200 OK {access_token: "eyJhbG..."} --|-- Server tidak menyimpan token
     |                                                  |
     |---- 3. GET /api/me.php (Auth: Bearer eyJhbG...) >|
     |                                                  |-- Verifikasi Signature token via Secret Key
     |<--- 4. HTTP 200 OK {user profile} ---------------|
     |                                                  |
     |---- 5. Logout di Klien ------------------------->|-- Server tidak bisa langsung membatalkan
     |        (Klien menghapus token lokal)             |   token tanpa blacklist / Redis DB
```

### B. Perbandingan Komparatif

| Kriteria Evaluasi | Session-Based (Stateful) | JWT-Based (Stateless) |
|---|---|---|
| **Penyimpanan State** | **Stateful**: Sesi disimpan di server (file fisik atau memori Redis). Server mengetahui siapa saja pengguna yang sedang aktif secara langsung. | **Stateless**: Server tidak menyimpan data sesi. Seluruh informasi identitas (claims) disimpan di dalam payload token yang dipegang oleh klien. |
| **Lokasi Penyimpanan di Klien** | Disimpan di Cookie peramban dengan atribut keamanan `HttpOnly` dan `SameSite`, terlindung dari akses script JavaScript (kebal serangan XSS pencuri token). | Disimpan di `localStorage`, `sessionStorage`, atau memory runtime JavaScript. Berisiko dieksfiltrasi jika aplikasi memiliki kerentanan XSS. |
| **Prosedur Logout & Pencabutan** | **Sangat Cepat & Pasti**: Saat server memanggil `session_destroy()`, sesi detik itu juga tidak berlaku lagi. Tidak ada celah penyalahgunaan setelah logout. | **Memerlukan Mekanisme Tambahan**: Token yang sudah diterbitkan tetap valid hingga masa kedaluwarsanya habis. Untuk pencabutan seketika, server harus membuat token blacklist di database atau Redis. |
| **Kelebihan Utama** | Sangat aman untuk aplikasi monolitik web berbasis peramban; implementasi native sederhana tanpa pustaka pihak ketiga. | Sangat ideal untuk arsitektur Microservices, Single Sign-On (SSO) multi-domain, dan aplikasi mobile (iOS / Android). |
| **Pilihan pada Aissya Laundry** | **Session-based** dipilih karena memberikan keamanan optimal terhadap XSS melalui atribut cookie `HttpOnly`, kendali logout seketika, dan kompatibilitas native PHP 8.4 di Laragon. |

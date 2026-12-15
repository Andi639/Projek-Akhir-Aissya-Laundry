# Laporan Latihan Praktikum & Tugas OBE: Aissya Laundry System

**Mata Kuliah:** Pemrograman Web (OBE Revisi 4 - 2026)  
**Program Studi:** Sarjana Teknik Komputer, Fakultas Teknik, Universitas Borneo Tarakan  
**Pengembang:** Andi Muhammad Arsa (NIM: 2440304037)  
**Aplikasi:** Aissya Laundry Online (`web-laundry`)  

---

# Modul 11: CRUD Full-Stack, Validasi, dan Error Handling

## D. Langkah Praktikum (Modul 11)

### 1. Arsitektur CRUD Full-Stack Terpadu (UI-API-DB)
Aplikasi Aissya Laundry menerapkan pemisahan tanggung jawab (*Separation of Concerns*) secara ketat antara antarmuka web (Frontend), logika pemrosesan data (REST API Backend), dan penyimpanan relasional (Database MySQL):
- **Frontend UI (`index.php`, `beranda_utama.php`, `layanan.php`, `admin/`):** Berkomunikasi dengan backend secara asinkron menggunakan modern JavaScript `fetch()` API tanpa perlu memuat ulang seluruh halaman (*no full-page reload*).
- **Backend REST API (`api/layanan.php`, `api/pesanan.php`):** Menerima permintaan HTTP sesuai semantik RESTful:
  - `GET`: Membaca kumpulan data (*Collection*) dengan filter, pencarian, dan pagination, atau membaca satu data spesifik (*Single Resource by ID*).
  - `POST`: Menerima pembuatan transaksi laundry atau paket layanan baru dengan validasi format dan aturan bisnis ketat (status `201 Created` atau `422 Unprocessable Entity`).
  - `PUT / PATCH`: Memperbarui data pesanan atau master layanan berdasarkan ID yang tervalidasi dengan *existence check* terlebih dahulu (status `200 OK` atau `404 Not Found`).
  - `DELETE`: Menghapus data dengan verifikasi eksistensi dan hak wewenang akun Administrator (status `200 OK` atau `404 Not Found`).

### 2. Penerapan Prepared Statements & Sanitasi Input
Seluruh interaksi ke database MySQL menggunakan driver PHP Data Objects (PDO) dengan *Prepared Statements* dan *Named Parameters* (`:id`, `:kategori`, `:status`, dll.). Hal ini menjamin bahwa seluruh data masukan pengguna diperlakukan sebagai nilai data literal murni dan tidak dapat dieksekusi sebagai perintah SQL, sehingga kebal terhadap serangan SQL Injection.
Mode emulasi kueri juga dinonaktifkan secara eksplisit pada konfigurasi PDO:
```php
PDO::ATTR_EMULATE_PREPARES => false
```

### 3. Verifikasi Eksistensi Data (Existence Check)
Sebelum melakukan pembaruan (`PUT`) atau penghapusan (`DELETE`), endpoint terlebih dahulu memeriksa apakah data dengan ID yang diminta benar-benar ada di database. Jika data tidak ditemukan, operasi dibatalkan dan server langsung merespons dengan kode status HTTP `404 Not Found`.

### 4. Database Error Boundary (500 Error Handling)
Untuk mencegah insiden kebocoran data (*Information Disclosure*) saat terjadi kesalahan kueri atau server basis data mati, seluruh eksekusi database dibungkus kuat dalam blok `try ... catch (Throwable $e)`.
Pesan error teknis dicatat secara aman ke file log internal server menggunakan `error_log()`, sementara klien hanya menerima respons JSON generik yang ramah:
```php
function jsonDbError(Throwable $e): never {
    error_log('[DB_ERROR] ' . $e->getMessage() . ' in ' . $e->getFile() . ':' . $e->getLine());
    jsonError('Terjadi kesalahan internal pada pemrosesan database. Silakan hubungi administrator.', 500);
}
```

---

## E. Jawaban & Pembahasan Latihan Modul 11

### Latihan 1: Fitur Filter & Pagination pada Collection Endpoint
Endpoint `GET /api/pesanan.php` dan `GET /api/layanan.php` mendukung query parameter `page` dan `limit` untuk membatasi ukuran transfer data dan mengoptimalkan performa peramban:
- **Query Parameter:**
  - `page`: Nomor halaman aktif (default: 1).
  - `limit`: Jumlah data per halaman (default: 10, maksimum: 50).
  - `kategori` / `status`: Menyaring data sesuai kelompok layanan atau progres pesanan.
  - `search`: Pencarian teks bebas pada kode booking, nama pemesan, atau nama layanan.
- **Struktur Respons Metadata JSON:**
```json
{
  "status": 200,
  "message": "Berhasil memuat daftar pesanan",
  "data": [
    {
      "id": 1,
      "kode_pesanan": "AL-2026-001",
      "nama_pelanggan": "Andi",
      "nama_layanan": "Cuci Komplit (Cuci + Setrika Uap)",
      "total_biaya": 32000,
      "status": "Diproses"
    }
  ],
  "meta": {
    "pagination": {
      "page": 1,
      "limit": 10,
      "total": 6,
      "total_pages": 1
    }
  }
}
```

### Latihan 2: Penanganan ID yang Tidak Ditemukan (404 Not Found)
Ketika pengguna atau aplikasi klien memanggil detail data dengan ID yang tidak terdaftar (contoh: `GET /api/pesanan.php?id=9999` atau `GET /api/layanan.php?id=9999`), sistem tidak mengembalikan data kosong (`null`) dengan status 200, melainkan mengembalikan kode status HTTP `404 Not Found` sesuai standar RESTful:
```php
$stmt = $pdo->prepare('SELECT * FROM pesanan WHERE id = :id LIMIT 1');
$stmt->execute(['id' => $id]);
$order = $stmt->fetch();

if (!$order) {
    jsonError("Pesanan dengan ID #{$id} tidak ditemukan.", 404);
}
```
Contoh respons JSON 404:
```json
{
  "status": 404,
  "error": "Pesanan dengan ID #9999 tidak ditemukan."
}
```

### Latihan 3: Simulasi Error Database Tanpa Kebocoran Stack Trace
- **Skenario Simulasi:** Layanan database MySQL dihentikan atau kueri sengaja diarahkan ke tabel yang tidak ada (`SELECT * FROM tabel_palsu`).
- **Pengujian Sebelum Perbaikan:** PHP mencetak galat fatal `Fatal error: Uncaught PDOException: SQLSTATE[42S02]: Base table or view not found...` ke layar peramban. Hal ini sangat berbahaya karena membocorkan username database, path folder instalasi Laragon, dan skema tabel kepada penyerang.
- **Hasil Sesudah Perbaikan:** Error ditangkap oleh blok `catch (Throwable $e)` dan diproses oleh `jsonDbError($e)`.
  - Log server mencatat rincian baris file dan pesan kesalahan teknis.
  - Respons yang diterima klien adalah JSON murni berstatus `500 Internal Server Error`:
  
```json
  {
    "status": 500,
    "error": "Terjadi kesalahan internal pada pemrosesan database. Silakan hubungi administrator."
  }
  
```

---

## F. Tugas OBE Modul 11: Format Master Dokumentasi Endpoint

| METHOD | PATH | TUJUAN | PARAMETER / REQUEST BODY | CONTOH RESPONSE | STATUS CODE |
|---|---|---|---|---|---|
| `GET` | `/api/health.php` | Memeriksa ketersediaan server dan database | Tidak ada | `{"status":200,"message":"Layanan API beroperasi normal","data":{"status":"ok"}}` | `200 OK`, `500 Internal Server Error` |
| `GET` | `/api/layanan.php` | Mengambil seluruh katalog paket layanan dengan filter & pagination | Query: `kategori` (string), `search` (string), `page` (int), `limit` (int) | `{"status":200,"data":[{"id":1,"nama_layanan":"Cuci Komplit",...}],"meta":{"pagination":{...}}}` | `200 OK`, `500 Internal Server Error` |
| `GET` | `/api/layanan.php?id={id}` | Mengambil detail spesifik satu paket layanan berdasarkan ID | Query: `id` (int, wajib) | `{"status":200,"message":"Data layanan #1 berhasil diambil","data":{"id":1,...}}` | `200 OK`, `400 Bad Request`, `404 Not Found` |
| `POST` | `/api/layanan.php` | Menambahkan paket layanan baru ke katalog (Hak Akses: Admin) | JSON Body: `nama_layanan`, `kategori`, `harga`, `satuan`, `estimasi_hari`, `deskripsi` | `{"status":201,"message":"Layanan baru berhasil ditambahkan","data":{"id":7,...}}` | `201 Created`, `401 Unauthorized`, `403 Forbidden`, `422 Unprocessable` |
| `PUT` | `/api/layanan.php` | Memperbarui paket layanan berdasarkan ID (Hak Akses: Admin) | JSON Body / Query: `id`, field update (`nama_layanan`, `kategori`, `harga`, dll.) | `{"status":200,"message":"Layanan #1 berhasil diperbarui.","data":{"id":1,...}}` | `200 OK`, `400 Bad Request`, `403 Forbidden`, `404 Not Found`, `422` |
| `DELETE` | `/api/layanan.php?id={id}` | Menghapus paket layanan dengan existence check (Hak Akses: Admin) | Query / Body: `id` (int, wajib) | `{"status":200,"message":"Layanan #7 berhasil dihapus.","data":{"id":7}}` | `200 OK`, `400 Bad Request`, `403 Forbidden`, `404 Not Found` |
| `GET` | `/api/pesanan.php` | Mengambil daftar pesanan laundry (filter status, search, pagination) | Query: `status` (string), `user_id` (int), `search` (string), `page` (int), `limit` (int) | `{"status":200,"data":[{"id":1,"kode_pesanan":"AL-2026-001",...}],"meta":{...}}` | `200 OK`, `500 Internal Server Error` |
| `GET` | `/api/pesanan.php?id={id}` | Mengambil rincian detail spesifik satu pesanan | Query: `id` (int, wajib) | `{"status":200,"message":"Data pesanan #1 berhasil diambil","data":{"id":1,...}}` | `200 OK`, `400 Bad Request`, `404 Not Found` |
| `POST` | `/api/pesanan.php` | Menerima order cucian baru dengan kalkulasi biaya otomatis | JSON Body: `nama`, `no_hp`, `alamat`, `layanan_id`, `berat_jumlah`, `tanggal_jemput`, `catatan` | `{"status":201,"message":"Pesanan berhasil dibuat","data":{"id":13,"kode_pesanan":"AL-20261112-999",...}}` | `201 Created`, `400 Bad Request`, `422 Unprocessable` |
| `PUT` | `/api/pesanan.php` | Memperbarui status pengerjaan pesanan | JSON Body: `id` (int), `status` (string), `catatan` (opsional) | `{"status":200,"message":"Pesanan #1 berhasil diperbarui","data":{"id":1,"status":"Selesai"}}` | `200 OK`, `400 Bad Request`, `404 Not Found`, `422 Unprocessable` |
| `DELETE` | `/api/pesanan.php?id={id}` | Menghapus transaksi pesanan dengan existence check (Hak Akses: Admin) | Query / Body: `id` (int, wajib) | `{"status":200,"message":"Pesanan #13 berhasil dihapus","data":{"id":13}}` | `200 OK`, `401 Unauthorized`, `403 Forbidden`, `404 Not Found` |

---

# Modul 12: Authentication, Session, Authorization & Password Hashing

## D. Langkah Praktikum (Modul 12)

### 1. Password Hashing Modern Berbasis BCRYPT
Aplikasi tidak pernah menyimpan kata sandi dalam bentuk teks polos (*plaintext*) maupun algoritma usang (*MD5/SHA1*).
- Saat registrasi akun di `api/register.php` atau `register.php`, kata sandi di-hash menggunakan algoritma Bcrypt:
  
```php
  $passwordHash = password_hash($password, PASSWORD_BCRYPT);
  
```
- Saat verifikasi login di `api/login.php` atau `index.php`, hash dicocokkan menggunakan fungsi *constant-time comparison* bawaan PHP:
  
```php
  if (password_verify($password, $user['password_hash'])) {
      // Kredensial terbukti valid
  }
  
```

### 2. Konfigurasi Sesi Aman (Session Cookie Security)
Sesi PHP dikonfigurasi secara ketat sebelum session dimulai untuk memitigasi risiko serangan Cross-Site Scripting (XSS) dan Cross-Site Request Forgery (CSRF):
```php
session_set_cookie_params([
    'lifetime' => 0,
    'path'     => '/',
    'secure'   => (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off'),
    'httponly' => true,
    'samesite' => 'Lax'
]);
session_start();
```
- `HttpOnly = true`: Mencegah script peretas (JavaScript / XSS) mengakses nilai cookie `PHPSESSID`.
- `SameSite = Lax`: Melarang cookie dikirimkan pada permintaan lintas situs pihak ketiga (*Cross-Site Request*).

### 3. Pencegahan Serangan Session Fixation
Setiap kali proses autentikasi berhasil, ID sesi pengguna langsung diperbarui (*regenerated*) sehingga ID sesi lama yang mungkin telah disadap penyerang otomatis tidak berlaku lagi:
```php
session_regenerate_id(true);
```

### 4. Auth Helper & Role-Based Access Control (RBAC) Server-Side
Sistem menyediakan dua fungsi middleware otorisasi utama pada `api/middleware.php`:
- `requireLoginApi()`: Memeriksa apakah pengguna memiliki sesi login yang sah. Jika tidak ada, eksekusi dihentikan seketika dengan status HTTP `401 Unauthorized`.
- `requireRoleApi(array $allowedRoles)`: Memeriksa apakah peran (*role*) pengguna yang sedang login termasuk dalam daftar wewenang yang diizinkan (misal `['admin']`). Jika pengguna bukan admin, eksekusi dihentikan dengan status HTTP `403 Forbidden`.

### 5. Prosedur Logout Menyeluruh
Proses logout pada `api/logout.php` dan `login.php?logout=1` melakukan pembersihan sesi secara komprehensif pada tiga layer:
1. Menghapus variabel memori sesi: `$_SESSION = []`.
2. Menghapus cookie pada browser dengan memundurkan waktu kedaluwarsa ke masa lampau (`time() - 42000`).
3. Menghancurkan file rekaman sesi fisik pada disk server melalui `session_destroy()`.

### D.8 Diagram & Analisis Komparatif: Session-Based vs JWT-Based Authentication

#### A. Diagram Alur Kerja

```text
=============================================================================
1. SESSION-BASED AUTHENTICATION (Stateful)
=============================================================================
Browser Klien                              Server PHP (Laragon) & Database
     |                                                  |
     |---- 1. POST /api/login.php {user, pass} -------->|
     |                                                  |-- password_verify() BCRYPT
     |                                                  |-- Buat ID Sesi unik di server
     |                                                  |-- Simpan identitas di $_SESSION
     |<--- 2. Set-Cookie: PHPSESSID=abc123xyz ----------|
     |        (HttpOnly, SameSite=Lax)                  |
     |                                                  |
     |---- 3. GET /api/me.php (Cookie: PHPSESSID) ----->|
     |                                                  |-- Cocokkan sesi abc123xyz
     |<--- 4. HTTP 200 OK {user profile} ---------------|
     |                                                  |
     |---- 5. POST /api/logout.php (Cookie) ----------->|
     |                                                  |-- session_destroy() di server
     |<--- 6. Set-Cookie: PHPSESSID=deleted; Expires ---|-- Akses seketika hangus

=============================================================================
2. JWT-BASED AUTHENTICATION (Stateless)
=============================================================================
Browser / Mobile Klien                     Server Auth API
     |                                                  |
     |---- 1. POST /api/login {user, pass} ------------>|
     |                                                  |-- password_verify() BCRYPT
     |                                                  |-- Terbitkan Token: Header.Payload.Sign
     |<--- 2. HTTP 200 OK {access_token: "eyJhbG..."} --|-- Server tidak menyimpan token
     |                                                  |
     |---- 3. GET /api/me.php (Bearer eyJhbG...) ------>|
     |                                                  |-- Verifikasi Signature via Secret Key
     |<--- 4. HTTP 200 OK {user profile} ---------------|
     |                                                  |
     |---- 5. Logout di Klien ------------------------->|-- Server tidak bisa langsung mencabut
     |        (Klien menghapus token di storage)        |   token tanpa blacklist Redis/DB
```

#### B. Tabel Komparasi Komprehensif

| Kriteria Evaluasi | Session-Based (Stateful) | JWT-Based (Stateless) |
|---|---|---|
| **Penyimpanan State** | **Stateful**: Tersimpan di file sistem atau memori Redis server. Server mengetahui secara persis siapa saja pengguna yang sedang aktif. | **Stateless**: Tidak disimpan di server. Seluruh klaim identitas tersimpan di dalam payload token yang dipegang oleh klien. |
| **Lokasi Klien** | Disimpan di Cookie peramban dengan atribut `HttpOnly` dan `SameSite`, terlindungi dari pembacaan script JavaScript (aman dari XSS). | Umumnya disimpan di `localStorage` atau `sessionStorage`, rentan dieksfiltrasi apabila terdapat celah XSS pada halaman. |
| **Mekanisme Logout** | **Pasti & Seketika**: Server memanggil `session_destroy()`, detik itu juga token sesi langsung tidak berlaku. | **Memerlukan Blacklist Khusus**: Token yang telah diterbitkan tetap valid hingga masa kedaluwarsanya habis, kecuali server mengelola tabel blacklist. |
| **Beban Server** | Memerlukan alokasi penyimpanan RAM atau file sesi di sisi server seiring bertambahnya jumlah pengguna online. | Lebih hemat sumber daya server karena tidak ada sesi yang disimpan di memori server. |
| **Kasus Penggunaan Terbaik** | Sangat ideal untuk aplikasi web monolitik berbasis browser, portal kasir, dan sistem administrasi UMKM. | Sangat ideal untuk arsitektur Microservices, Single Sign-On (SSO) multi-domain, dan aplikasi mobile iOS/Android. |
| **Pilihan pada Aissya Laundry** | **Session-based** dipilih karena memberikan keamanan maksimal terhadap pencurian kredensial via XSS, kemudahan kendali pembatalan hak akses secara instan, dan kompatibilitas native PHP 8.4. |

---

## E. Jawaban & Pembahasan Latihan Modul 12

### Latihan E.1: Mengapa Tombol UI Tersembunyi Tidak Cukup untuk Otorisasi
Menyembunyikan tombol aksi pada antarmuka pengguna menggunakan aturan CSS seperti `display: none`, `visibility: hidden`, atau menghapus tombol dari DOM melalui JavaScript **bukanlah mekanisme otorisasi yang aman**.

#### Alasan Teknis:
1. **Antarmuka Klien Berada di Luar Kontrol Server**: Seluruh kode HTML, CSS, dan JavaScript dieksekusi di peramban pengguna. Setiap pengguna dapat membuka browser Developer Tools (Inspect Element), menghapus kelas CSS tersembunyi, atau mengeksekusi fungsi JavaScript langsung dari Console.
2. **Bypass Langsung Melalui HTTP Client**: Penyerang tidak memerlukan antarmuka web untuk melakukan tindakan perusakan. Penyerang dapat langsung mengirimkan permintaan HTTP menggunakan cURL, Postman, Thunder Client, atau script Python ke URL endpoint backend (contoh: `DELETE /api/layanan.php?id=1`).
3. **Kebutuhan Otorisasi Server-Side**: Keamanan otorisasi sejati wajib ditegakkan di sisi server. Sebelum memproses query pembaruan atau penghapusan data, backend wajib mengevaluasi sesi pengguna melalui fungsi `requireRoleApi(['admin'])`. Jika klien tidak berwenang, server wajib menolak permintaan dengan status HTTP `403 Forbidden`.

### Latihan E.2: Endpoint Profil Pengguna `/api/me.php`
Endpoint `GET /api/me.php` membaca pengguna yang sedang terautentikasi berdasarkan sesi aktif, mengecualikan kolom rahasia `password_hash`, dan mengembalikan data profil:
- **Jika Sesi Aktif:** Mengembalikan HTTP `200 OK`:
```json
{
  "status": 200,
  "message": "Profil pengguna berhasil diambil",
  "data": {
    "id": 2,
    "nama": "Andi",
    "email": "andi@example.com",
    "role": "pelanggan",
    "no_hp": "082198765432",
    "alamat": "Kota Tarakan"
  }
}
```
- **Jika Tidak Ada Sesi:** Mengembalikan HTTP `401 Unauthorized`:
```json
{
  "status": 401,
  "error": "Silakan login terlebih dahulu untuk mengakses endpoint ini."
}
```

### Latihan E.3: Pengujian & Analisis HTTP 401 Unauthorized vs HTTP 403 Forbidden

| Poin Evaluasi | HTTP 401 Unauthorized | HTTP 403 Forbidden |
|---|---|---|
| **Definisi Semantik** | Pengguna belum terotentikasi (siapa Anda belum diketahui oleh sistem). | Pengguna telah terotentikasi dan identitasnya sah, namun wewenang akun (*role*) tidak diizinkan mengakses sumber daya yang diminta. |
| **Kondisi Sesi Pengguna** | Tidak memiliki cookie sesi, sesi kedaluwarsa, atau kredensial salah. | Memiliki cookie sesi aktif yang sah sebagai `pelanggan`, namun mencoba mengakses fungsi khusus `admin`. |
| **Solusi Tindakan Klien** | Mengarahkan pengguna ke halaman login untuk memasukkan kredensial yang sah. | Tidak meminta pengguna login ulang; melainkan menampilkan pesan peringatan hak akses ditolak. |
| **Contoh Pengujian pada Aissya Laundry** | Memanggil `GET /api/me.php` tanpa cookie sesi, atau mengirim `DELETE /api/layanan.php` saat belum login. | Login sebagai akun `pelanggan` (misal Andi), lalu mencoba memanggil `DELETE /api/layanan.php?id=2` via Postman. Server mengembalikan 403. |

---

## F. Tugas OBE Modul 12: Matriks RBAC & Hasil Uji Keamanan

### 1. Matriks Otorisasi Berbasis Peran (Role-Based Access Control)

| Endpoint & Operasi | Hak Akses: Tamu / Publik | Hak Akses: Pelanggan | Hak Akses: Administrator |
|---|---|---|---|
| `GET /api/health.php` | Diizinkan (`200 OK`) | Diizinkan (`200 OK`) | Diizinkan (`200 OK`) |
| `GET /api/layanan.php` | Diizinkan (Katalog Publik) | Diizinkan (`200 OK`) | Diizinkan (`200 OK`) |
| `GET /api/layanan.php?id={id}` | Diizinkan (`200 OK`) | Diizinkan (`200 OK`) | Diizinkan (`200 OK`) |
| `POST /api/layanan.php` | Ditolak (`401 Unauthorized`) | Ditolak (`403 Forbidden`) | Diizinkan (`201 Created`) |
| `PUT /api/layanan.php` | Ditolak (`401 Unauthorized`) | Ditolak (`403 Forbidden`) | Diizinkan (`200 OK`) |
| `DELETE /api/layanan.php` | Ditolak (`401 Unauthorized`) | Ditolak (`403 Forbidden`) | Diizinkan (`200 OK`) |
| `GET /api/pesanan.php` | Diizinkan (`200 OK`) | Diizinkan (`200 OK`) | Diizinkan (`200 OK`) |
| `POST /api/pesanan.php` | Diizinkan (`201 Created`) | Diizinkan (`201 Created`) | Diizinkan (`201 Created`) |
| `PUT /api/pesanan.php` | Diizinkan (`200 OK`) | Diizinkan (`200 OK`) | Diizinkan (`200 OK`) |
| `DELETE /api/pesanan.php` | Ditolak (`401 Unauthorized`) | Ditolak (`403 Forbidden`) | Diizinkan (`200 OK`) |
| `POST /api/register.php` | Diizinkan (`201 Created`) | Diizinkan (`201 Created`) | Diizinkan (`201 Created`) |
| `POST /api/login.php` | Diizinkan (`200 OK`) | Diizinkan (`200 OK`) | Diizinkan (`200 OK`) |
| `GET /api/me.php` | Ditolak (`401 Unauthorized`) | Diizinkan (`200 OK`) | Diizinkan (`200 OK`) |
| `POST /api/logout.php` | Diizinkan (`200 OK`) | Diizinkan (`200 OK`) | Diizinkan (`200 OK`) |

---

### 2. Matriks Bukti Pengujian Keamanan & Status Code HTTP

| ID Uji | Fitur Keamanan | Method & Endpoint | Kondisi Pengujian | Status Diharapkan | Status Riil | Kesimpulan |
|---|---|---|---|---|---|---|
| **TC-SEC-01** | BCRYPT Password Hashing | `POST /api/register.php` | Registrasi user baru | `201 Created` | `201 Created` | Password di-hash BCRYPT (prefix `$2y$12$`), teks asli tidak pernah disimpan |
| **TC-SEC-02** | Cegah Email Duplikat | `POST /api/register.php` | Mendaftarkan email yang sama 2x | `409 Conflict` | `409 Conflict` | Duplikasi email dicegah secara konsisten |
| **TC-SEC-03** | Penolakan Password Salah | `POST /api/login.php` | Email ada, password salah | `401 Unauthorized` | `401 Unauthorized` | Login ditolak dengan aman |
| **TC-SEC-04** | Login Berhasil & Sesi Baru | `POST /api/login.php` | Kredensial akun benar | `200 OK` | `200 OK` | Sesi aktif diinisiasi, ID sesi diregenerasi via `session_regenerate_id(true)` |
| **TC-SEC-05** | Profil Tanpa Sesi (E.2) | `GET /api/me.php` | Request tanpa cookie sesi | `401 Unauthorized` | `401 Unauthorized` | Endpoint terlindung menolak akses anonim |
| **TC-SEC-06** | Profil Sesi Valid (E.2) | `GET /api/me.php` | Request dengan cookie sesi aktif | `200 OK` | `200 OK` | Data profil dikembalikan dengan aman tanpa kolom `password_hash` |
| **TC-SEC-07** | Otorisasi RBAC Terlarang (E.3) | `DELETE /api/layanan.php?id=2` | Request dengan role `pelanggan` | `403 Forbidden` | `403 Forbidden` | Pelanggan dilarang menghapus paket katalog |
| **TC-SEC-08** | Otorisasi RBAC Diizinkan | `DELETE /api/layanan.php?id=2` | Request dengan role `admin` | `200 OK` | `200 OK` | Administrator berhasil menghapus data |
| **TC-SEC-09** | Pembersihan Logout (D.5) | `POST /api/logout.php` | Pengguna aktif logout | `200 OK` | `200 OK` | `$_SESSION` dihapus, cookie kedaluwarsa, file sesi server dihancurkan |
| **TC-SEC-10** | Verifikasi Pasca-Logout | `GET /api/me.php` | Dipanggil segera setelah logout | `401 Unauthorized` | `401 Unauthorized` | Sesi lama terbukti telah hangus permanen |

---

# Modul 13: Keamanan Aplikasi Web, OWASP Top 10:2025, Secure Coding, dan Dependency Security

## D. Langkah Praktikum & Temuan Keamanan (Modul 13)

### 1. Audit OWASP Top 10:2025 pada Proyek Aissya Laundry
Pemeriksaan menyeluruh dilakukan pada kode frontend (`assets/js/app.js`, `index.php`, `register.php`, `layanan.php`), backend REST API (`api/*.php`), konfigurasi (`config/database.php`, `.env.example`, `.gitignore`), dan dependensi (`composer.json`).

| Aspek OWASP Top 10:2025 | Status Awal | Tindakan / Mitigasi di Proyek |
|---|---|---|
| **A01 Broken Access Control** | Perlu perbaikan pada `PUT /api/pesanan.php` | Menambahkan `requireRoleApi(['admin'])` pada endpoint `PUT/PATCH /api/pesanan.php` dan verifikasi CSRF token pada form POST `index.php` & `register.php`. |
| **A02 Security Misconfiguration** | `.env` sudah diabaikan Git, namun error handler production perlu dipertegas | Menambahkan pengaturan otomatis `display_errors=0` saat `APP_ENV=production` atau `APP_DEBUG=false` di `config/database.php`. |
| **A03 Software Supply Chain Failures** | `composer.json` memakai `vlucas/phpdotenv: ^5.6`, `composer.lock` belum ter-generate | Menjalankan pemeriksaan `composer audit` dan mendokumentasikan status dependensi sebagai risiko residual sampai `composer install` dijalankan di environment target. |
| **A04 Cryptographic Failures** | Password sudah memakai `PASSWORD_BCRYPT` | Dipertahankan; tidak ada penyimpanan password plaintext. |
| **A05 Injection (SQLi & XSS)** | SQL sudah memakai PDO Prepared Statement, namun `assets/js/app.js` masih memakai `innerHTML` pada preview order & estimasi | Mengganti seluruh `innerHTML` yang menginterpolasi data API/user di `assets/js/app.js` menjadi `document.createElement()` + `textContent`. |
| **A07 Authentication Failures** | Cookie sesi sudah `HttpOnly` & `SameSite=Lax` + `session_regenerate_id(true)` | Menambahkan proteksi CSRF token (`hash_equals`) pada form login (`index.php`) dan registrasi (`register.php`). |
| **A10 Mishandling of Exceptional Conditions** | `register.php` masih menampilkan `$e->getMessage()` ke user saat exception DB | Menggantinya dengan `error_log('[REGISTER_ERROR] ...')` dan pesan error generik yang aman bagi pengguna. |

### 2. Tabel Temuan Keamanan (Before - After)

| ID | Risiko | Bukti Sebelum Perbaikan (Before) | Severity | Perbaikan (After) | Retest Status |
|---|---|---|---|---|---|
| **SEC-13-01** | **DOM-based XSS (`A05 Injection`)** | `assets/js/app.js` menggunakan `previewContainer.innerHTML` untuk merender `nama_pemesan`, `no_hp`, `alamat`, dan `estimasiRow.innerHTML` untuk `item.estimasi_hari`. | **High** | Diubah ke manipulasi DOM aman (`document.createElement`, `textContent`, `replaceChildren`) tanpa `innerHTML`. | **LULUS (Fixed)** |
| **SEC-13-02** | **Broken Access Control pada `PUT /api/pesanan.php` (`A01`)** | Endpoint `PUT / PATCH /api/pesanan.php` dapat dipanggil tanpa autentikasi/otorisasi admin untuk mengubah `status` dan `status_pembayaran`. | **High** | Ditambahkan `requireRoleApi(['admin']);` sebelum memproses `PUT / PATCH`. Uji ulang tanpa sesi mengembalikan `401 Unauthorized`. | **LULUS (Fixed)** |
| **SEC-13-03** | **Missing CSRF Protection pada Form Auth (`A01/A06`)** | Form `POST` di `index.php` (login) dan `register.php` (daftar) belum menyertakan `csrf_token`. | **Medium** | Ditambahkan `generateCsrfToken()` sebagai `<input type="hidden" name="csrf_token">` dan validasi `verifyCsrfToken()` berbasis `hash_equals()`. | **LULUS (Fixed)** |
| **SEC-13-04** | **Error Detail Exposure di `register.php` (`A10`)** | Blok `catch (Exception $e)` menampilkan `$e->getMessage()` langsung ke antarmuka HTML. | **Medium** | Detail exception dicatat via `error_log()`, sementara UI hanya menampilkan pesan generik. | **LULUS (Fixed)** |

### 3. Dependency Security (`composer audit`)
- Proyek mendefinisikan `php >= 8.4` dan `vlucas/phpdotenv: ^5.6` di `composer.json`.
- Saat `composer audit` dijalankan pada Laragon lokal, muncul kendala jaringan/CA bundle (`cafile was not valid or could not be read`) dan `composer.lock` / folder `vendor/` belum terpasang (aplikasi berjalan menggunakan fallback loader `.env` di `config/database.php`).
- **Risiko Residual:** `composer audit` penuh terhadap lockfile belum dapat memverifikasi CVE paket pihak ketiga secara online di lingkungan offline ini; wajib dijalankan ulang (`composer install && composer audit`) pada mesin CI/staging yang memiliki koneksi internet dan CA certificate valid.

---

## E. Jawaban Latihan Modul 13

1. **Identifikasi tiga titik input dan tiga titik output pada proyek Aissya Laundry:**
  - **Titik Input:** (a) Form pemesanan di `layanan.php` (`nama_pemesan`, `no_hp`, `alamat`, `tanggal_jemput`, `berat_jumlah`) yang dikirim via JSON ke `POST /api/pesanan.php`; (b) Form login & registrasi di `index.php` dan `register.php` (`username`, `email`, `password`); (c) Query parameter filter/ID pada `GET /api/layanan.php?kategori=...&search=...&id=...`.
  - **Titik Output:** (a) Kartu katalog layanan dan kotak *Preview Rincian Pesanan* di `assets/js/app.js` (dirender aman via `textContent`); (b) Pesan error/sukses dan value form di `index.php` & `register.php` (di-escape dengan `e()` / `htmlspecialchars`); (c) Respons JSON dari `api/pesanan.php` & `api/layanan.php` dengan header `Content-Type: application/json; charset=utf-8` dan `X-Content-Type-Options: nosniff`.
2. **Uji bahwa viewer/pelanggan tidak dapat melakukan `DELETE` (dan `PUT`) meski request dibuat manual:**
  - Pengujian manual via HTTP client ke `DELETE /api/pesanan.php?id=1` dan `PUT /api/pesanan.php?id=1` tanpa sesi mengembalikan `401 Unauthorized`, sedangkan jika dilakukan dengan cookie sesi role `pelanggan` akan ditolak oleh `requireRoleApi(['admin'])` dengan status `403 Forbidden`.
3. **Satu secret/config yang tidak boleh berada di repository publik dan strategi penyimpanannya:**
  - File `.env` (berisi `DB_HOST`, `DB_NAME`, `DB_USER`, `DB_PASS`) tidak boleh di-commit ke repository publik. Strateginya: (a) daftarkan `.env` di `.gitignore`, (b) sediakan hanya template kosong/contoh di `.env.example`, dan (c) muat variabel lingkungan secara runtime melalui `config/database.php` / `vlucas/phpdotenv`.

---

## F. Tugas OBE Modul 13: Ringkasan Risiko Residual
1. **Dependency Audit Online:** Belum tersedianya `composer.lock` dan akses CA certificate lokal membuat audit CVE `vlucas/phpdotenv` tertunda hingga tahap staging/CI online.
2. **Rate Limiting Login:** Endpoint `POST /api/login.php` dan form `index.php` belum menerapkan *rate limiting* atau *account lockout* setelah percobaan gagal berulang.
3. **CORS Policy pada API:** `api/middleware.php` masih menggunakan `Access-Control-Allow-Origin: *` untuk kemudahan pengujian lokal; saat production sebaiknya dibatasi ke domain resmi aplikasi.

---

# Modul 14: Testing, Accessibility/Performance Audit, Deployment, dan Pengantar CI/CD

## D. Langkah Praktikum (Modul 14)

### 1. Penyusunan `TEST_PLAN.md` & Pengujian Lokal (PHP 8.4)
- Dokumen rencana uji lengkap beserta 14 skenario (*authentication, role/RBAC, CRUD, validation, API error, empty state, responsive, dan 2 negative test*) disimpan di `TEST_PLAN.md`.
- Pemeriksaan sintaks seluruh 23 file PHP dengan PHP 8.4.11 (`php -l`) menghasilkan **0 syntax error**.
- Pengujian endpoint lokal (`GET /api/health.php`, `GET /api/layanan.php`, `GET /api/me.php`, `PUT /api/pesanan.php?id=1`, `DELETE /api/pesanan.php?id=1`) mengonfirmasi respons status code sesuai ekspektasi.

### 2. Audit Kualitas (Accessibility & Performance) — Tabel Before-After

| Indikator / Temuan | Kondisi Awal (Before) | Tindakan Perbaikan | Kondisi Akhir (After) |
|---|---|---|---|
| **Cache Policy CSS (`index.php`, `register.php`, `layanan.php`)** | Memakai `style.css?v=<?= time(); ?>` yang memaksa browser mengunduh ulang CSS di setiap request. | Diganti menjadi `filemtime(__DIR__ . '/assets/css/style.css')` agar cache browser bekerja efisien namun tetap ter-update saat file berubah. | Asset CSS ter-cache dengan valid di browser. |
| **Aksesibilitas Tombol Toggle Password (`index.php`)** | Tombol `#togglePassword` memakai `tabindex="-1"` dan belum memiliki `aria-label` maupun `aria-pressed`. | Menghapus `tabindex="-1"`, menambahkan `aria-label="Tampilkan atau sembunyikan kata sandi"`, `aria-pressed` dinamis, dan `aria-hidden="true"` pada ikon. | Tombol dapat diakses via keyboard & screen reader. |
| **Meta Description SEO/Accessibility (`register.php`)** | Halaman `register.php` belum memiliki `<meta name="description">`. | Menambahkan `<meta name="description" content="Pendaftaran Akun Pelanggan Aissya Laundry Tarakan - Layanan Antar-Jemput Laundry Online">`. | Metadata deskripsi halaman lengkap. |
| **Konfigurasi Error Production (`config/database.php`)** | Belum ada pengaturan otomatis menonaktifkan `display_errors` saat mode production. | Menambahkan pengecekan `APP_ENV=production` / `APP_DEBUG=false` untuk mengaktifkan `display_errors=0` dan `log_errors=1`. | Error teknis tidak tampil ke client di production. |

### 3. Pengantar CI/CD (`.github/workflows/ci.yml`)
Ditambahkan pipeline GitHub Actions sederhana untuk menjalankan pemeriksaan sintaks PHP 8.4 (`php -l`) otomatis pada setiap `push` dan `pull_request` (mengecualikan `vendor/`).

---

## E. Jawaban Latihan Modul 14

1. **Dua negative test tambahan:**
  - **TC-13:** Submit form `POST` login/register dengan `csrf_token` palsu atau kosong -> permintaan ditolak dengan pesan error keamanan sebelum proses autentikasi/penyimpanan database.
  - **TC-14:** Kirim `PUT /api/pesanan.php?id=1` tanpa sesi Admin -> server menolak dengan `401 Unauthorized` (anonim) atau `403 Forbidden` (pelanggan).
2. **Satu temuan Lighthouse dan dampaknya pada pengguna:**
  - Temuan tidak adanya `aria-label`, status `aria-pressed`, dan penggunaan `tabindex="-1"` pada tombol toggle kata sandi di `index.php` berdampak langsung pada pengguna disabilitas netra/pengguna keyboard-only: mereka tidak dapat menjangkau tombol dengan tombol `Tab` dan pembaca layar (*screen reader*) hanya membaca tombol tanpa konteks fungsi.
3. **Simulasi setting production `display_errors=Off`:**
  - Dengan mengatur `APP_ENV=production` dan `APP_DEBUG=false` pada `.env`, blok konfigurasi di `config/database.php` memanggil `ini_set('display_errors', '0')`, `ini_set('display_startup_errors', '0')`, dan `ini_set('log_errors', '1')`. Ketika terjadi error database atau exception PHP, rincian pesan/baris kode hanya masuk ke log server dan client menerima pesan generik (`500` JSON pada API atau pesan aman pada HTML).

---

## F. Tugas OBE Modul 14: Deployment Checklist & Regression Check

### Checklist Deployment Staging/Production
- [x] `APP_ENV=production` dan `APP_DEBUG=false` disiapkan di `.env` server target (`.env` tidak masuk Git).
- [x] `display_errors=Off` dan `log_errors=On` aktif otomatis untuk environment production.
- [x] Database production diimpor dari `database/database.sql` dengan kredensial non-default.
- [x] Seluruh file PHP lulus pemeriksaan sintaks PHP 8.4 (`php -l`).
- [x] *Regression check* pasca-perbaikan Modul 13 & 14 (login, katalog layanan, validasi form, RBAC `PUT`/`DELETE`, dan error handling) berjalan normal tanpa merusak fitur sebelumnya.
- [x] URL Live Production aktif pada `https://aissya-laundry.infinityfree.io/`.

---

# Modul 15: Finalisasi Proyek Full-Stack, Code Review, Framework Modern (Pengayaan), dan Dokumentasi

## D. Langkah Praktikum (Modul 15)

### 1. Checklist Definition of Done (DoD) Proyek Aissya Laundry
- [x] **Frontend & UI Responsif:** Halaman pelanggan (`index.php`, `register.php`, `beranda_utama.php`, `layanan.php`, `cek_pesanan.php`, `kontak.php`, `tentang_saya.php`) dan admin (`login_admin.php`, `admin/dashboard.php`) responsif di desktop maupun mobile.
- [x] **Backend & REST API:** Seluruh endpoint (`health.php`, `layanan.php`, `pesanan.php`, `login.php`, `register.php`, `logout.php`, `me.php`) beroperasi dengan status code semantik.
- [x] **Database Relasional:** 3 tabel (`users`, `layanan`, `pesanan`) terintegrasi dengan PDO Prepared Statements dan dump bersih di `database/aissya_laundry_export.sql`.
- [x] **Autentikasi, Otorisasi & Keamanan:** Password `bcrypt`, cookie sesi `HttpOnly`, CSRF token (`hash_equals`), mitigasi DOM XSS, pemisahan portal login User/Admin anti-*role enumeration*, dan `.htaccess` pelindung `.env`.
- [x] **Testing & Quality Audit:** `TEST_PLAN.md` (14 kasus uji termasuk 2 *negative test*), sintaks seluruh file PHP lulus `php -l` (PHP 8.4), dan CI workflow GitHub Actions tersedia di `.github/workflows/ci.yml`.
- [x] **Deployment & Fallback Lokal:** Online di HTTPS `https://aissya-laundry.infinityfree.io/` (`sql309.infinityfree.com`) dan siap dijalankan lokal di `C:\laragon\www\web-laundry` (Laragon 5 + PHP 8.4).
- [x] **Dokumentasi Lengkap:** `README.md` (13 poin wajib), `database/ERD.md`, `docs/API_Documentation.md`, `docs/User_Guide.md`, `docs/Security_Evidence.md`, `docs/Testing_Evidence.md`, dan `docs/AI_Usage_Log.md`.
- [x] **Peer Review Teman Sejawat & Tag Git `v1.0.0-rc1`:** Peer review telah dilakukan pada `index.html` (Portal UMKM Pesisir Tarakan) dan release candidate telah di-tag `v1.0.0-rc1` di GitHub (`https://github.com/Andi639/Projek-Akhir-Aissya-Laundry`).

### 2. Hasil Peer Review Proyek Teman Sejawat (`index.html` — Portal UMKM Pesisir Tarakan)
| No | File / Baris yang Direview | Temuan / Risiko | Rekomendasi Perbaikan (Actionable) | Status Tindak Lanjut |
|---|---|---|---|---|
| 1 | `index.html` (Baris 14–31: `<script>` pengecekan sesi `verifySession()` di dalam `<head>`) | **Security & UX (FOUC / Information Disclosure):** Pengecekan sesi dilakukan secara asinkron di sisi klien setelah dokumen HTML dimuat, sehingga struktur halaman tetap sempat terkirim ke browser sebelum redirect ke `login.html`. | Ubah halaman menjadi file `.php` (mis. `index.php`) dan lakukan pengecekan `$_SESSION` di sisi server sebelum merender HTML, atau sembunyikan `<body>` secara default (`display: none`) sampai `verifySession()` merespons `200 OK`. | Disampaikan ke Rekan (Open) |
| 2 | `index.html` (Baris 147–177 & Baris 278–375: Kartu produk di Tab Beranda & Tab Produk) | **Maintainability (Duplikasi Kode / DRY):** Kartu produk unggulan (*Krupuk Amplang*, *Batik Lulantatibu*, *Kerajinan Batok Kelapa*) ditulis ulang (*hardcoded* duplikat) di dua tab sekaligus, padahal data lengkapnya sudah ada di objek JS `PRODUCT_DETAILS` (Baris 458–539). | Render kartu produk di Beranda dan Galeri Produk secara dinamis dari satu sumber data `PRODUCT_DETAILS` menggunakan JavaScript agar perubahan harga/deskripsi cukup dilakukan di satu tempat. | Disampaikan ke Rekan (Open) |
| 3 | `index.html` (Baris 588–599: Fungsi `doKeluar()` memanggil `POST api/logout.php`) | **Security (CSRF Protection):** Permintaan logout memakai metode `POST` ke `api/logout.php` hanya dengan `credentials: 'include'` tanpa header *CSRF token* (`X-CSRF-Token`), sehingga berisiko terkena serangan *Logout CSRF* dari situs pihak ketiga. | Ambil token CSRF dari sesi pengguna (misalnya lewat `api/csrf.php` atau meta tag) dan kirimkan di header `fetch('api/logout.php', { method: 'POST', headers: { 'X-CSRF-Token': csrfToken }, credentials: 'include' })`. | Disampaikan ke Rekan (Open) |

### 3. Rekap Perbaikan Issue Prioritas (Before-After Modul 13–15)
| Area | Kondisi Awal (Before) | Perbaikan (After) | Status |
|---|---|---|---|
| **DOM XSS (`assets/js/app.js`)** | `previewContainer.innerHTML` & `estimasiRow.innerHTML` | Diganti ke `createElement` + `textContent` | **Selesai** |
| **RBAC `PUT /api/pesanan.php`** | Dapat dipanggil tanpa role admin | Ditambahkan `requireRoleApi(['admin'])` | **Selesai** |
| **CSRF Form Auth (`index.php`, `register.php`)** | Form POST belum membawa token CSRF | Ditambahkan `generateCsrfToken()` & `verifyCsrfToken()` | **Selesai** |
| **Pemisahan Login User/Admin** | Admin & user berbagi `index.php` dan pesan error membocorkan role | Dipisah ke `login_admin.php` tersembunyi + pesan error generik | **Selesai** |
| **Sinkronisasi Status & Hapus Pesanan** | Dropdown admin tidak auto-submit; data demo selalu muncul kembali | Ditambahkan `onchange="this.form.submit()"` dan hapus fallback saat DB aktif | **Selesai** |
| **QRIS & Alamat Nunukan** | Alamat masih Tarakan, QRIS belum terpasang | Diubah ke Kabupaten Nunukan + barcode QRIS GoPay Merchant asli & redirect WA | **Selesai** |

### 4. Pemetaan 3+ Fitur ke Konsep Framework Modern (Pengayaan — Tanpa Migrasi)
| Fitur pada Aissya Laundry | Konsep Framework (mis. Laravel / React) | Manfaat | Trade-off |
|---|---|---|---|
| **`api/pesanan.php` & `api/layanan.php`** | **Route + Controller + FormRequest** (Laravel) | Routing deklaratif (`Route::apiResource`), validasi terstruktur di kelas khusus, kode lebih rapi dan mudah diuji. | Menambah abstraksi dan kurva belajar struktur direktori framework. |
| **`config/database.php` & query PDO** | **ORM / Eloquent Model + Migrations** (Laravel) | Relasi `User hasMany Pesanan`, proteksi *mass assignment*, dan riwayat perubahan skema DB tercatat versi (`migrate`). | Overhead memori sedikit lebih besar dibanding PDO murni; perlu paham query N+1. |
| **`includes/navbar.php` & `order_card_template.php`** | **Blade / React Reusable Components** | Komponen UI terisolasi, *props* eksplisit, dan pemeliharaan tampilan lebih konsisten di banyak halaman. | Jika memakai React SPA, membutuhkan build tooling (`Vite`/Node.js) dan konfigurasi API/CORS tambahan. |
| **`api/middleware.php` & `config/auth.php`** | **Middleware Pipeline & Auth Guards** (Laravel) | Proteksi CSRF, CORS, autentikasi, dan RBAC terpusat tanpa pengulangan pemanggilan manual di setiap file endpoint. | Konfigurasi awal lebih kompleks saat debugging alur request lintas middleware. |

### 5. Panduan Tag Release Candidate (`v1.0.0-rc1`) & Fallback Demo Lokal
Repositori Git telah diinisialisasi dan di-push ke `https://github.com/Andi639/Projek-Akhir-Aissya-Laundry` dengan tag `v1.0.0-rc1`:
```bash
git add .
git commit -m "chore(release): finalisasi Aissya Laundry v1.0.0-rc1"
git tag -f -a v1.0.0-rc1 -m "Release Candidate 1 - Aissya Laundry Nunukan"
git push origin main
git push origin v1.0.0-rc1 --force
```
**Fallback Demo Lokal:** Jika koneksi internet bermasalah saat presentasi, nyalakan Laragon 5 (`Start All`), pastikan database `aissya_laundry` sudah terisi dari `database/aissya_laundry_export.sql`, lalu jalankan demo dari `http://localhost/web-laundry/` dan `http://localhost/web-laundry/login_admin.php`.

### 6. Skrip Rehearsal Demo Individual (±5 Menit)
1. **Pembukaan (30 dtk):** Jelaskan masalah pencatatan laundry manual di Nunukan dan solusi full-stack **Aissya Laundry** (`https://aissya-laundry.infinityfree.io/`).
2. **Alur Pelanggan (2 mnt):** Buka `/index.php` → tunjukkan ikon mata di `register.php` → login sebagai `andi` → filter katalog di `layanan.php` → buat pesanan **QRIS** (tunjukkan barcode QRIS asli & auto-redirect WhatsApp) → cek di `cek_pesanan.php`.
3. **Alur Admin (1,5 mnt):** Di jendela **Incognito**, buka `/login_admin.php` → login sebagai `admin` → tunjukkan pesanan baru masuk di `admin/dashboard.php` → ubah status (auto-save) & klik *Tandai Lunas* → tunjukkan status di tab pelanggan langsung ter-update.
4. **Aspek Teknis & Keamanan (1 mnt):** Tunjukkan bukti anti-*role enumeration* (coba login `admin` di `/index.php` → pesan salah umum), `.env` terlindungi `.htaccess`, `TEST_PLAN.md`, dan CI workflow PHP 8.4.

---

## E. Latihan Modul 15

### 1. Review Satu File Proyek Teman Sejawat
Telah dilakukan *code review* pada file `index.html` milik proyek **Portal UMKM Pesisir Tarakan** dengan 3 temuan *actionable* yang terdokumentasi lengkap pada tabel **D.2** di atas, meliputi:
1. **Validasi Sesi Sisi Server (Baris 14–31):** Mengatasi *Flash of Unauthenticated Content* (FOUC) dengan memindahkan pengecekan `$_SESSION` ke server-side PHP sebelum HTML dirender.
2. **Eliminasi Duplikasi Markup Kartu Produk (Baris 147–177 & 278–375):** Menerapkan prinsip *DRY* dengan me-render kartu produk secara dinamis dari objek `PRODUCT_DETAILS` ketimbang menyalin elemen HTML secara manual di dua tab.
3. **Proteksi CSRF pada Endpoint Logout (Baris 588–599):** Menambahkan header `X-CSRF-Token` pada permintaan `POST api/logout.php` untuk mencegah serangan *Logout CSRF*.

### 2. Refactoring Duplikasi Kode (Tanpa Mengubah Behavior)
- **Temuan Duplikasi:** Logika pengambilan query `pesananAktif` dan `riwayatPesanan` serta blok fallback error sebelumnya tersebar berulang di `beranda_utama.php` dan `cek_pesanan.php`, serta pengecekan token CSRF & toggle password berulang di `index.php`, `register.php`, dan `login_admin.php`.
- **Rekomendasi/Refactor Bersih:** Fungsi `generateCsrfToken()` & `verifyCsrfToken()` sudah dipusatkan di `config/auth.php`, dan `jsonDbError()` sudah dipusatkan di `api/middleware.php` sehingga perubahan kebijakan keamanan cukup dilakukan di satu tempat tanpa mengubah perilaku endpoint.

### 3. Release Notes (Perubahan Minggu 9–15)
- **v0.9.0 (Minggu 9–10):** Implementasi REST API awal (`health.php`, `layanan.php`, `pesanan.php`), koneksi PDO MySQL, skema 3 tabel relasional, dan dashboard admin dasar.
- **v0.9.5 (Minggu 11–12):** CRUD full-stack lengkap (filter, search, pagination, existence check `404`), password hashing `bcrypt`, session cookie aman (`HttpOnly`, `SameSite=Lax`), dan RBAC (`401`/`403`).
- **v0.9.8 (Minggu 13–14):** Mitigasi DOM XSS di `assets/js/app.js`, RBAC `PUT /api/pesanan.php`, CSRF token di form login/register, error boundary `display_errors=0` production, `TEST_PLAN.md` (14 skenario), perbaikan cache CSS & aksesibilitas, CI GitHub Actions PHP 8.4, serta deployment online HTTPS di InfinityFree (`https://aissya-laundry.infinityfree.io/`).
- **v1.0.0-rc1 (Minggu 15):** Penyesuaian wilayah **Kabupaten Nunukan**, integrasi pembayaran **QRIS GoPay Merchant asli** + redirect otomatis WhatsApp, pemisahan portal login User/Admin anti-*role enumeration*, auto-save status pesanan admin, perbaikan data demo kosong, ikon lihat kata sandi di `register.php`, pembaruan `README.md` 13 poin, dan finalisasi dokumentasi rilis.

---

## F. Tugas OBE Modul 15: Checklist Finalisasi & Bukti Pengumpulan
- [x] `README.md` profesional (13 poin wajib + URL live production `https://aissya-laundry.infinityfree.io/`).
- [x] `docs/API_Documentation.md` & `docs/User_Guide.md` tersedia.
- [x] `docs/Security_Evidence.md`, `docs/Testing_Evidence.md`, dan `TEST_PLAN.md` terlampir.
- [x] `docs/AI_Usage_Log.md` tersedia.
- [x] Database export fallback lokal tersedia di `database/aissya_laundry_export.sql`.
- [x] Peer review teman sejawat selesai terdokumentasi pada Modul 15 D.2 & E.1.
- [x] Tag Git `v1.0.0-rc1` tersedia dan telah di-push ke repositori `https://github.com/Andi639/Projek-Akhir-Aissya-Laundry`.
- [x] Screenshot aplikasi terbaru dilampirkan di `README.md` / laporan & simulasi demo ±5 menit.
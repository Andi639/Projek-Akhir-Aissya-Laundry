# Rencana & Hasil Pengujian Aplikasi (TEST_PLAN.md)

- **Proyek:** Aissya Laundry Online (`web-laundry`)
- **Lingkungan Pengujian:** Laragon 5 (`http://localhost/web-laundry/`), PHP 8.4.11, MySQL/MariaDB, Browser DevTools / Lighthouse
- **Acuan:** Modul 14 — Testing, Accessibility/Performance Audit, Deployment, & Pengantar CI/CD

## 1. Daftar Test Case Utama (14 Skenario — Termasuk 2 Negative Test Modul 14 E.1)

| Kode | Kategori | Nama Skenario Uji | Prasyarat | Langkah Uji | Expected Result | Actual Result | Status |
| :--- | :--- | :--- | :--- | :--- | :--- | :--- | :--- |
| **TC-01** | Auth | Login dengan kredensial valid | Akun `admin` / `luna` terdaftar di DB | Kirim `POST /api/login.php` dengan username & password valid | Status `200 OK`, cookie sesi `PHPSESSID` (`HttpOnly`, `SameSite=Lax`) terbentuk | Status `200 OK`, sesi aktif & ID diregenerasi | **LULUS** |
| **TC-02** | Auth (Negative) | Login dengan password salah | Akun terdaftar di DB | Kirim `POST /api/login.php` dengan password salah | Status `401 Unauthorized` dengan pesan error generik | Status `401 Unauthorized` tanpa membocorkan detail akun | **LULUS** |
| **TC-03** | Role / RBAC | Profil user tanpa sesi aktif | Tidak ada cookie sesi | Kirim `GET /api/me.php` tanpa login | Status `401 Unauthorized` menolak akses anonim | Status `401 Unauthorized` | **LULUS** |
| **TC-04** | Role / RBAC | Hapus layanan oleh role `pelanggan` | Login sebagai `pelanggan` | Kirim `DELETE /api/layanan.php?id=2` | Status `403 Forbidden` (hanya `admin` yang diizinkan) | Status `403 Forbidden` | **LULUS** |
| **TC-05** | CRUD (Read) | Baca katalog layanan & filter kategori | Server PHP/API aktif | Buka `layanan.php` atau `GET /api/layanan.php?kategori=Express` | Status `200 OK`, daftar layanan tampil rapi (atau fallback JSON jika DB offline) | Status `200 OK`, data katalog terender aman via DOM API | **LULUS** |
| **TC-06** | CRUD (Create) | Buat pesanan baru dengan data valid | Layanan tersedia di katalog | Isi form di `layanan.php` lalu konfirmasi (`POST /api/pesanan.php`) | Status `201 Created`, kode booking `AL-...` dibuat dan estimasi biaya dihitung | Status `201 Created`, pesanan tersimpan | **LULUS** |
| **TC-07** | Validation (Negative) | Buat pesanan dengan nama < 3 karakter atau tanggal lampau | Buka halaman `layanan.php` | Isi `nama_pemesan="An"` atau `tanggal_jemput="2020-01-01"` lalu submit | Validasi client-side menahan submit, `aria-invalid="true"`, fokus otomatis ke field error; API mengembalikan `422` | Pesan error aksesibel tampil & submit ditahan | **LULUS** |
| **TC-08** | CRUD (Update) | Update status pesanan oleh Admin | Login sebagai `admin`, ID pesanan ada | Kirim `PUT /api/pesanan.php?id=1` dengan `{"status":"Selesai"}` | Status `200 OK`, status pesanan berubah di database | Status `200 OK`, status terbarui | **LULUS** |
| **TC-09** | CRUD (Delete) | Hapus pesanan tidak ditemukan (`404`) | Login sebagai `admin` | Kirim `DELETE /api/pesanan.php?id=9999` | Status `404 Not Found` (existence check) | Status `404 Not Found` | **LULUS** |
| **TC-10** | API Error | Health check & simulasi DB gagal | Endpoint `/api/health.php` | Akses `GET /api/health.php` (normal & saat DB mati) | Status `200 OK` saat normal; `500` dengan pesan generik tanpa *stack trace* saat DB gagal | Status `200 OK` / error boundary aman tanpa bocoran kredensial | **LULUS** |
| **TC-11** | Empty State | Pencarian katalog tidak ditemukan | Halaman `layanan.php` terbuka | Ketik kata kunci acak `"zzzzzz"` di kolom pencarian | Aplikasi tidak crash; menampilkan pesan kosong informatif | Pesan data kosong tampil tanpa error JS | **LULUS** |
| **TC-12** | Responsive | Tampilan mobile viewport `320px` | Chrome DevTools (`Ctrl+Shift+M`) | Buka `index.php`, `layanan.php`, dan `register.php` di lebar `320px` | Layout menyesuaikan layar tanpa *horizontal overflow* berlebih | Tata letak responsif dan tombol tetap dapat diklik | **LULUS** |
| **TC-13** | Security (Negative - E.1) | Submit form login/register tanpa token CSRF valid | Halaman `index.php` / `register.php` | Kirim `POST` manual dengan `csrf_token` kosong/palsu | Form ditolak dengan pesan token CSRF tidak valid; login/registrasi dibatalkan | Permintaan ditolak aman sebelum query DB dieksekusi | **LULUS** |
| **TC-14** | Role (Negative - E.1) | Update status pesanan (`PUT`) tanpa sesi Admin | Tidak ada sesi / login sebagai `pelanggan` | Kirim `PUT /api/pesanan.php?id=1` dengan `{"status_pembayaran":"Sudah Dibayar"}` | Status `401 Unauthorized` (anonim) atau `403 Forbidden` (pelanggan) | Status `401 Unauthorized` saat diuji tanpa sesi | **LULUS** |

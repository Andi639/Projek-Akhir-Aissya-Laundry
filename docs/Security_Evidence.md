# Bukti Pengujian & Perbaikan Keamanan (Security Evidence Before-After)

**Proyek:** Aissya Laundry Online  
**Mata Kuliah:** Pemrograman Web (OBE Revisi 4 - 2026)  
**Pengembang:** Andi Muhammad Arsa (NIM: 2440304037)  

Sesuai Panduan Proyek Individu Bagian 5.F, 10, 11 (Modul 11) dan 12 (Modul 12), dokumen ini memuat bukti risiko keamanan yang diuji secara sistematis dan diperbaiki dengan perbandingan *Before-After*.

---

## 1. Risiko Keamanan 1: Kerentanan SQL Injection (SQLi)

### Deskripsi Masalah:
Pada kode awal sebelum perbaikan, parameter query pengguna digabungkan langsung (*string concatenation*) ke dalam query SQL. Hal ini memungkinkan penyerang memasukkan muatan berbahaya (payload) seperti `' OR '1'='1` untuk melewati autentikasi login atau membaca data pengguna lain tanpa izin.

### Perbandingan Kode (Before vs After):

#### ❌ SEBELUM (Rentan SQL Injection):
```php
// CONTOH KODE RENTAN LAMA:
$kategori = $_GET['kategori'];
// Rentan injeksi karena $kategori disisipkan langsung ke string SQL
$sql = "SELECT * FROM layanan WHERE kategori = '" . $kategori . "'";
$result = $conn->query($sql);
```

#### ✅ SESUDAH (Aman dengan PDO Prepared Statements & Parameter Terikat):
```php
// KODE PERBAIKAN PADA api/layanan.php & config/database.php:
$kategori = isset($_GET['kategori']) ? trim((string)$_GET['kategori']) : null;

// Menggunakan Named Parameter (:kategori) dan Prepared Statement
$stmt = $pdo->prepare('SELECT id, nama_layanan, kategori, harga, satuan, estimasi_hari, deskripsi FROM layanan WHERE kategori = :kategori ORDER BY id ASC');
$stmt->execute(['kategori' => $kategori]);
$data = $stmt->fetchAll();
```

Selain itu, pada `config/database.php`, mode emulasi PDO dinonaktifkan secara eksplisit:
```php
PDO::ATTR_EMULATE_PREPARES => false
```
Hal ini memaksa MySQL server melakukan kompilasi query terlebih dahulu sebelum menerima data, sehingga input pengguna murni dianggap sebagai data biasa dan mustahil diinterpretasikan sebagai instruksi SQL.

### Bukti Pengujian (Testing Evidence):
* **Payload Uji:** `' OR '1'='1`
* **Hasil Pengujian Sebelum Perbaikan:** Seluruh tabel database terpapar dan login terbuka.
* **Hasil Pengujian Sesudah Perbaikan:** Query menghasilkan `0 data` (mencari kategori dengan nilai string literal `"' OR '1'='1"`), aplikasi tetap aman dan stabil.

---

## 2. Risiko Keamanan 2: Kerentanan Cross-Site Scripting (Stored & Reflected XSS)

### Deskripsi Masalah:
Input nama pemesan, catatan, dan alamat ditampilkan kembali ke layar antarmuka pengguna tanpa sanitasi entitas HTML (`echo $nama`). Penyerang dapat menyuntikkan tag `<script>` berbahaya untuk mencuri token sesi atau memanipulasi halaman (*Defacement*).

### Perbandingan Kode (Before vs After):

#### ❌ SEBELUM (Rentan XSS):
```php
// CONTOH KODE RENTAN LAMA:
echo "<h3>Halo, " . $_SESSION['user_nama'] . "</h3>";
echo "<p>Alamat: " . $pesanan['alamat'] . "</p>";
```

#### ✅ SESUDAH (Aman dengan Output Escaping & Safe DOM Rendering):
1. **Pada Backend PHP (`config/auth.php`):**
```php
function e(?string $string): string {
    return htmlspecialchars((string)($string ?? ''), ENT_QUOTES, 'UTF-8');
}
```
Setiap variabel yang ditampilkan ke HTML wajib dibungkus fungsi `e(...)`:
```php
<h3>Halo, <?= e($_SESSION['user_nama']) ?></h3>
<p>Alamat: <?= e($pesanan['alamat']) ?></p>
```

2. **Pada Frontend JavaScript (`assets/js/app.js`):**
Menghindari penggunaan `element.innerHTML = ...` untuk data pengguna. Sebagai gantinya, digunakan metode DOM murni:
```javascript
const title = document.createElement('h5');
title.textContent = item.nama_layanan; // textContent otomatis meng-escape script berbahaya!
```

### Bukti Pengujian (Testing Evidence):
* **Payload Uji:** `<script>alert('XSS-ATTACK-TEST')</script>`
* **Hasil Sebelum Perbaikan:** Dialog alert JavaScript muncul di browser korban.
* **Hasil Sesudah Perbaikan:** Karakter dikonversi menjadi entitas aman `&lt;script&gt;alert('XSS-ATTACK-TEST')&lt;/script&gt;` dan ditampilkan murni sebagai teks biasa tanpa dieksekusi oleh browser.

---

## 3. Risiko Keamanan 3: Penyimpanan Password Teks Polos & Hashing Lemah (Modul 12)

### Deskripsi Masalah:
Penyimpanan password dalam bentuk teks polos (*plaintext*) atau menggunakan algoritma usang seperti MD5/SHA1 sangat rentan terhadap serangan *Rainbow Table* dan kebocoran data.

### Perbaikan yang Diterapkan:
1. Menerapkan algoritma **Bcrypt** modern melalui fungsi bawaan PHP dengan salt unik per pengguna:
   ```php
   $passwordHash = password_hash($password, PASSWORD_BCRYPT);
   ```
2. Verifikasi kata sandi secara aman menggunakan perbandingan waktu konstan (*constant-time comparison*) untuk mencegah serangan *Timing Attack*:
   ```php
   if (password_verify($password, $user['password_hash'])) {
       // Login berhasil
   }
   ```

---

## 4. Risiko Keamanan 4: Broken Access Control & Session Fixation (Modul 12)

### Deskripsi Masalah:
Halaman admin (`admin/dashboard.php`) sebelumnya dapat dibuka langsung oleh siapa saja hanya dengan mengetikkan URL di address bar tanpa autentikasi. Sesi juga rentan terhadap pembajakan (*Session Hijacking*).

### Perbaikan yang Diterapkan:
1. **Middleware Otorisasi Role-Based (`config/auth.php` & `api/middleware.php`):**
   ```php
   function requireRoleApi(array $allowedRoles): array {
       $user = requireLoginApi();
       if (!in_array($user['role'], $allowedRoles, true)) {
           jsonError('Akses ditolak: role Anda tidak memiliki izin untuk tindakan ini.', 403);
       }
       return $user;
   }
   ```
2. **Pencegahan Session Fixation:**
   Setiap kali pengguna berhasil login, ID sesi di-regenerasi secara baru:
   ```php
   session_regenerate_id(true);
   ```
3. **Konfigurasi Cookie Sesi Aman:**
   ```php
   session_set_cookie_params([
       'lifetime' => 0,
       'path' => '/',
       'domain' => '',
       'secure' => $isHttps,
       'httponly' => true,
       'samesite' => 'Lax'
   ]);
   ```
   Atribut `HttpOnly` memastikan cookie sesi tidak dapat dibaca oleh script JavaScript peretas.

---

## 5. Risiko Keamanan 5: Kebocoran Data Sensitif Database pada Error Boundary (Modul 11 E.3)

### Deskripsi Masalah:
Ketika terjadi galat koneksi basis data atau eksekusi query (misalnya server database mati, kesalahan sintaks SQL, atau kegagalan constraint), pesan galat standar PHP seperti `$e->getMessage()` sering kali membocorkan nama tabel, nama kolom, host database, bahkan kredensial username/password ke layar pengguna (Information Disclosure).

### Perbandingan Kode (Before vs After):

#### ❌ SEBELUM (Rentan Information Disclosure):
```php
catch (Exception $e) {
    // RENTAN: Menampilkan seluruh rincian teknis internal server ke klien!
    jsonError('Database query error: ' . $e->getMessage(), 500);
}
```

#### ✅ SESUDAH (Aman dengan Boundary Logging & Generic 500 Response):
```php
function jsonDbError(Throwable $e): never {
    // 1. Simpan rincian teknis lengkap ke error log internal server secara aman
    error_log('[DB_ERROR] ' . $e->getMessage() . ' in ' . $e->getFile() . ':' . $e->getLine());

    // 2. Kirim pesan generik dan aman kepada klien tanpa rincian internal
    jsonError('Terjadi kesalahan internal pada pemrosesan database. Silakan hubungi administrator.', 500);
}
```

### Bukti Pengujian (Testing Evidence):
* **Skenario:** Menghentikan sementara MySQL service atau memanggil tabel non-existent pada saat try-catch.
* **Hasil Sebelum Perbaikan:** Klien menerima detail `SQLSTATE[42S02]: Base table or view not found...` yang mengungkap skema database.
* **Hasil Sesudah Perbaikan:** Klien menerima HTTP `500 Internal Server Error` dengan pesan ramah generik. Detail teknis tersimpan rapi di log web server tanpa ada data privat yang bocor.

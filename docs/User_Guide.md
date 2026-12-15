# Panduan Pengguna (User Guide): Aissya Laundry

---

## 1. Panduan untuk Pelanggan (Warga)

### A. Cara Masuk atau Mendaftar Akun
1. Buka browser dan akses: `http://localhost/web-laundry/`.
2. Jika sudah memiliki akun demo, gunakan:
   * **Username:** `luna`
   * **Password:** `luna123`
3. Jika belum memiliki akun, klik tautan **"Silakan Daftar"** di bawah form login:
   * Masukkan nama lengkap, username, email, nomor WhatsApp, alamat penjemputan, dan password (min. 4 karakter).
   * Klik **"Daftarkan Akun Sekarang"**, lalu login dengan akun baru Anda.

### B. Melihat Katalog & Memilih Paket Laundry
1. Buka menu **"Layanan & Pesan"** di navbar.
2. Anda dapat:
   * Menyaring jenis cucian dengan menekan tombol kategori: **Semua**, **Kiloan**, **Satuan**, atau **Express**.
   * Mengetik nama pakaian (misal: "Sepatu" atau "Bed Cover") di kolom pencarian.
   * Menekan tombol **"Detail Paket"** untuk melihat spesifikasi pengerjaan dan estimasi hari kerja.

### C. Melakukan Pemesanan Antar-Jemput
1. Klik tombol **"Pesan Ini"** pada kartu paket yang Anda inginkan (otomatis mengisi formulir pemesanan).
2. Isi atau periksa kembali data:
   * **Nama & No. WhatsApp:** Nomor kontak yang aktif untuk konfirmasi kurir.
   * **Alamat Penjemputan:** Lokasi rumah, kost, atau kantor Anda di Tarakan.
   * **Estimasi Berat/Jumlah:** Masukkan perkiraan berat (kg) atau jumlah helai. Sistem akan otomatis menghitung perkiraan total biaya secara instan!
   * **Jadwal Penjemputan:** Pilih tanggal kapan kurir harus datang mengambil cucian (tidak boleh tanggal lampau).
   * **Catatan Khusus:** (Opsional) Misalnya instruksi parfum atau pemisahan pakaian putih.
3. Klik tombol **"Hitung Rincian & Siapkan Pesanan"**.
4. Periksa kotak preview rincian, lalu tekan **"Konfirmasi & Kirim Pesanan Sekarang"**.
5. Kode pesanan Anda (contoh: `AL-20261104-123`) akan muncul sebagai bukti pemesanan.

### D. Mengubah Tema Tampilan (Mode Gelap / Terang)
* Klik ikon bulan / matahari di navbar pojok kanan atas untuk beralih antara tema gelap (*Dark Mode*) dan terang (*Light Mode*). Pilihan ini tersimpan otomatis di browser Anda.

---

## 2. Panduan untuk Administrator / Pemilik Outlet

### A. Masuk ke Dashboard Admin
1. Buka halaman login `http://localhost/web-laundry/`.
2. Masukkan kredensial admin:
   * **Username:** `admin`
   * **Password:** `admin123`
3. Anda akan otomatis dialihkan ke **Dashboard Operasional Admin** (`admin/dashboard.php`).

### B. Memantau & Mengubah Status Pesanan
1. Pada tabel **"Daftar Seluruh Pesanan Masuk"**, Anda dapat melihat nama pelanggan, nomor WhatsApp, layanan yang dipilih, tanggal jemput, dan biaya.
2. Untuk memperbarui proses cucian:
   * Pilih status baru pada dropdown di kolom aksi:
     * **Menunggu:** Pesanan baru masuk, belum dijemput kurir.
     * **Diproses:** Cucian sedang dicuci / disetrika di outlet.
     * **Siap Diantar:** Pakaian sudah wangi, bersih, dan dipacking rapi.
     * **Selesai:** Pakaian telah diterima pelanggan dan pembayaran selesai.
     * **Batal:** Pesanan dibatalkan.
   * Klik tombol centang biru (<i class="bi bi-check2"></i>) untuk menyimpan perubahan status.

### C. Menambah Layanan Baru ke Katalog
1. Buka bagian **"Master Data Layanan & Tarif"**.
2. Klik tombol **"+ Tambah Layanan Baru"**.
3. Isi nama layanan, kategori (Kiloan/Satuan/Express), tarif per unit, satuan (kg/pcs/pasang), estimasi hari, dan deskripsi singkat.
4. Klik **"Simpan Layanan Baru"**. Data akan langsung tersedia di katalog dan REST API.

### D. Menghapus Pesanan
* Klik tombol tempat sampah merah (<i class="bi bi-trash"></i>) pada baris pesanan yang ingin dihapus, lalu konfirmasi dialog browser.


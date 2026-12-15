# Dokumentasi Entity Relationship Diagram (ERD) & Kamus Data
**Proyek:** Sistem Informasi Aissya Laundry  
**Mata Kuliah:** Pemrograman Web (OBE Revisi 4 - 2026)  
**Pengembang:** Andi Muhammad Arsa (Teknik Komputer - Universitas Borneo Tarakan)  

---

## 1. Visualisasi Diagram ERD

```mermaid
erDiagram
    USERS ||--o{ PESANAN : "membuat"
    LAYANAN ||--o{ PESANAN : "dipilih dalam"

    USERS {
        bigint id PK
        string nama
        string email UK
        string username UK
        string password_hash
        enum role "admin, pelanggan"
        string no_hp
        text alamat
        timestamp created_at
    }

    LAYANAN {
        bigint id PK
        string nama_layanan
        enum kategori "Kiloan, Satuan, Express"
        int harga
        string satuan "kg, pcs, pasang"
        int estimasi_hari
        text deskripsi
        timestamp created_at
    }

    PESANAN {
        bigint id PK
        string kode_pesanan UK
        bigint user_id FK
        bigint layanan_id FK
        decimal berat_jumlah
        int total_biaya
        timestamp tanggal_pesan
        date tanggal_jemput
        enum status "Menunggu, Diproses, Siap Diantar, Selesai, Batal"
        text catatan
        timestamp created_at
    }
```

---

## 2. Kamus Data (Data Dictionary)

### A. Tabel `users`
Menyimpan data identitas pelanggan dan administrator dengan kata sandi terenkripsi.

| Nama Kolom | Tipe Data | Nullable | Keterangan |
|---|---|---|---|
| `id` | BIGINT UNSIGNED | No | Primary Key, Auto Increment |
| `nama` | VARCHAR(100) | No | Nama lengkap pengguna |
| `email` | VARCHAR(190) | No | Alamat email (Unik) |
| `username` | VARCHAR(80) | No | Username login unik |
| `password_hash` | VARCHAR(255) | No | Password terenkripsi dengan algoritma bcrypt |
| `role` | ENUM('admin','pelanggan') | No | Hak akses (Default: 'pelanggan') |
| `no_hp` | VARCHAR(25) | No | Nomor kontak WhatsApp untuk koordinasi jemputan |
| `alamat` | TEXT | Yes | Alamat penjemputan cucian pelanggan di Tarakan |
| `created_at` | TIMESTAMP | No | Waktu pendaftaran akun |

### B. Tabel `layanan`
Menyimpan katalog jenis paket laundry dan tarif per unit/kg.

| Nama Kolom | Tipe Data | Nullable | Keterangan |
|---|---|---|---|
| `id` | BIGINT UNSIGNED | No | Primary Key, Auto Increment |
| `nama_layanan` | VARCHAR(120) | No | Nama paket cuci |
| `kategori` | ENUM('Kiloan','Satuan','Express') | No | Kategori layanan |
| `harga` | INT UNSIGNED | No | Tarif dalam rupiah (IDR) |
| `satuan` | VARCHAR(20) | No | Satuan takaran ('kg', 'pcs', 'pasang') |
| `estimasi_hari` | INT UNSIGNED | No | Lama pengerjaan (hari) |
| `deskripsi` | TEXT | Yes | Rincian pengerjaan layanan |
| `created_at` | TIMESTAMP | No | Waktu pembuatan data layanan |

### C. Tabel `pesanan`
Menyimpan catatan transaksi penjemputan, status pencucian, dan total biaya.

| Nama Kolom | Tipe Data | Nullable | Keterangan |
|---|---|---|---|
| `id` | BIGINT UNSIGNED | No | Primary Key, Auto Increment |
| `kode_pesanan` | VARCHAR(30) | No | Kode unik transaksi (contoh: 'AL-2026-001') |
| `user_id` | BIGINT UNSIGNED | No | Foreign Key merujuk ke `users.id` (ON DELETE CASCADE) |
| `layanan_id` | BIGINT UNSIGNED | No | Foreign Key merujuk ke `layanan.id` (ON DELETE RESTRICT) |
| `berat_jumlah` | DECIMAL(6,2) | No | Jumlah berat (kg) atau jumlah item (pcs) |
| `total_biaya` | INT UNSIGNED | No | Hasil kalkulasi `berat_jumlah * harga` |
| `tanggal_pesan` | TIMESTAMP | No | Waktu pemesanan dibuat |
| `tanggal_jemput`| DATE | No | Tanggal jadwal kurir menjemput cucian |
| `status` | ENUM(...) | No | Status: 'Menunggu', 'Diproses', 'Siap Diantar', 'Selesai', 'Batal' |
| `catatan` | TEXT | Yes | Catatan khusus dari pelanggan (parfum, noda, dll) |

---

## 3. Penjelasan Hubungan Relasi & Integritas Data
1. **Relasi `users` ke `pesanan` (One-to-Many):**
   Satu pengguna/pelanggan dapat melakukan banyak pesanan laundry seiring waktu. Setiap pesanan dimiliki oleh tepat satu pengguna yang terverifikasi.
2. **Relasi `layanan` ke `pesanan` (One-to-Many):**
   Satu jenis paket layanan (misal Cuci Komplit) dapat dipilih dalam banyak transaksi pesanan.
3. **Integritas Referensial (Foreign Key):**
   - `ON DELETE CASCADE` pada `user_id` memastikan jika akun pengguna dihapus, riwayat pesanannya ikut terhapus bersih.
   - `ON DELETE RESTRICT` pada `layanan_id` mencegah layanan terhapus secara tidak sengaja jika masih memiliki catatan pesanan aktif.


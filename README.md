# Peminjaman Barang

Aplikasi web untuk mengelola peminjaman barang/inventaris desa. Sistem ini mendukung proses booking, peminjaman, pengembalian, denda, serta manajemen data pengguna berdasarkan role.

## Teknologi

- PHP Native
- MySQL
- PDO
- HTML
- CSS
- JavaScript
- Bootstrap Icons offline
- Laragon / PHP built-in server

## Role Pengguna

### Admin

- Mengelola data warga
- Mengelola akun pengguna
- Mengelola kategori barang
- Mengelola data inventaris barang
- Melihat log aktivitas sistem

### Petugas

- Melihat dan memproses booking
- Menyetujui atau menolak peminjaman
- Menyerahkan barang ke peminjam
- Mengonfirmasi pengembalian barang
- Memproses denda dan pembayaran

### User / Warga

- Registrasi dan login
- Melihat katalog barang
- Menambahkan barang ke keranjang
- Membuat booking
- Mengajukan peminjaman
- Mengajukan pengembalian
- Melihat status denda
- Mengelola profil

## Fitur Utama

- Autentikasi multi-role
- Dashboard sesuai role
- Manajemen inventaris barang
- Manajemen kategori barang
- Booking barang berdasarkan jadwal
- Peminjaman langsung
- Keranjang peminjaman
- Pengembalian barang
- Denda otomatis untuk barang rusak, hilang, atau terlambat
- Upload bukti pembayaran denda
- Log aktivitas booking, peminjaman, denda, dan login
- Auto unblock akun jika semua denda sudah lunas
- Proteksi dasar keamanan seperti CSRF token, session hardening, validasi upload, dan ownership check

## Struktur Folder

```text
admin/       Halaman dan fitur admin
auth/        Login, register, logout
config/      Konfigurasi, koneksi database, helper, layout
logs/        Halaman log aktivitas
petugas/     Halaman dan fitur petugas
user/        Halaman dan fitur warga/user
assets/      CSS dan asset tampilan
upload/      Folder upload bukti pembayaran
```

## Instalasi

1. Clone repository:

```bash
git clone https://github.com/AlArif-RM/PeminjamanBarang.git
```

2. Masuk ke folder project:

```bash
cd PeminjamanBarang
```

3. Salin file konfigurasi:

```bash
cp config/config.example.php config/config.php
```

4. Sesuaikan konfigurasi database di `config/config.php`:

```php
define("DB_HOST", "localhost");
define("DB_NAME", "nama_database");
define("DB_USER", "user_database");
define("DB_PASS", "password_database");
```

5. Import database:

- Buat database baru di MySQL/phpMyAdmin
- Import file `sipinjam_desa_FULL.sql`

6. Jalankan aplikasi:

```bash
php -S 127.0.0.1:8000
```

7. Buka di browser:

```text
http://127.0.0.1:8000
```

## Akun Default

```text
Username: admin
Password: admin123
Role: ADMIN
```

Segera ganti password admin setelah instalasi.

## Catatan Database

File `sipinjam_desa_FULL.sql` sudah disanitasi dan hanya menyertakan satu akun admin default. Data warga, transaksi, denda, dan log demo tidak disertakan.

## Keamanan

Beberapa peningkatan keamanan yang sudah diterapkan:

- Password menggunakan hashing
- Session hardening
- CSRF token pada beberapa form utama
- Validasi upload bukti pembayaran
- Pembatasan akses berdasarkan role
- Ownership check pada detail denda user
- File konfigurasi lokal tidak ikut commit

## Lisensi

Project ini dibuat untuk kebutuhan pembelajaran dan pengembangan sistem peminjaman barang.

# Kos Alya — Aplikasi Manajemen Penyewaan Kamar Kos

Aplikasi manajemen kos sederhana berbasis PHP Native dengan Tailwind CSS.

## Struktur Folder

```
kos_alya/
├── config.php          # Koneksi DB (PDO), konstanta harga, fungsi global
├── login.php           # Halaman login admin
├── logout.php          # Proses logout (hapus session)
├── index.php           # Dashboard statistik
├── kamar.php           # CRUD data kamar
├── sewa.php            # Manajemen transaksi sewa
├── includes/
│   ├── header.php      # Layout: HTML head + sidebar + top bar
│   └── footer.php      # Layout: footer + penutup tag HTML
└── database.sql        # Script SQL: buat database, tabel, & data awal
```

## Cara Instalasi

### 1. Persiapan
- Pastikan XAMPP / Laragon sudah aktif (Apache + MySQL)
- Letakkan folder `kos_alya/` di dalam `htdocs/` (XAMPP) atau `www/` (Laragon)

### 2. Setup Database
1. Buka **phpMyAdmin** di browser: `http://localhost/phpmyadmin`
2. Klik **Import** → pilih file `database.sql`
3. Klik **Go** / **Impor**

### 3. Konfigurasi Koneksi
Buka `config.php` dan sesuaikan:
```php
define('DB_HOST', 'localhost');
define('DB_NAME', 'kos_alya');
define('DB_USER', 'root');    // username MySQL Anda
define('DB_PASS', '');        // password MySQL Anda (kosong jika default XAMPP)
```

### 4. Jalankan Aplikasi
Buka browser: `http://localhost/kos_alya/`

## Akun Default
| Username | Password  |
|----------|-----------|
| admin    | admin123  |

## Fitur Utama
- **Dashboard**: Statistik total kamar, kamar terisi/kosong, total pendapatan
- **Data Kamar**: Tambah, edit, hapus kamar + status (Tersedia/Terisi)
- **Transaksi Sewa**: Tambah penghuni baru, kalkulasi otomatis total bayar, daftar penghuni aktif

## Harga Sewa
Harga tetap **Rp 800.000 / bulan** per kamar (dikonfigurasi di `config.php`).

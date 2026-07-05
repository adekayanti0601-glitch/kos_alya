<?php
// ============================================
// config.php — Konfigurasi utama aplikasi
// Berisi: koneksi database, konstanta harga,
// dan pengaturan session global
// ============================================

// --- Konstanta Harga Sewa ---
define('HARGA_PER_BULAN', 800000); // Rp 800.000 per bulan (fixed)
define('APP_NAME', 'Kos Alya');    // Nama aplikasi

// --- Konfigurasi Database ---
define('DB_HOST', 'localhost');
define('DB_NAME', 'kos_alya');
define('DB_USER', 'root');         // Sesuaikan dengan user MySQL Anda
define('DB_PASS', '');             // Sesuaikan dengan password MySQL Anda
define('DB_CHARSET', 'utf8mb4');

/**
 * Fungsi getPDO()
 * Mengembalikan koneksi PDO (singleton pattern sederhana).
 * Menggunakan PDO agar lebih aman (prepared statements)
 * dan mudah mencegah SQL Injection.
 */
function getPDO(): PDO {
    static $pdo = null; // Simpan koneksi agar tidak dibuat berulang kali

    if ($pdo === null) {
        $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=" . DB_CHARSET;
        $options = [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,  // Lempar exception jika error
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,        // Hasil fetch berupa array asosiatif
            PDO::ATTR_EMULATE_PREPARES   => false,                   // Gunakan prepared statement native
        ];

        try {
            $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
        } catch (PDOException $e) {
            // Tampilkan pesan error yang ramah (jangan expose detail di production)
            die('<div style="font-family:sans-serif;padding:2rem;color:red;">
                <strong>Koneksi Database Gagal!</strong><br>
                Periksa konfigurasi di <code>config.php</code>.<br>
                Detail: ' . htmlspecialchars($e->getMessage()) . '
            </div>');
        }
    }

    return $pdo;
}

// --- Mulai Session ---
// Pastikan session hanya dimulai sekali
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/**
 * Fungsi requireLogin()
 * Redirect ke halaman login jika user belum terautentikasi.
 * Dipanggil di awal setiap halaman yang membutuhkan login.
 */
function requireLogin(): void {
    if (empty($_SESSION['user_id'])) {
        header('Location: login.php');
        exit;
    }
}

/**
 * Fungsi formatRupiah()
 * Memformat angka menjadi format mata uang Rupiah.
 * Contoh: 800000 → "Rp 800.000"
 */
function formatRupiah(float $angka): string {
    return 'Rp ' . number_format($angka, 0, ',', '.');
}

/**
 * Fungsi sanitize()
 * Membersihkan input dari karakter berbahaya (XSS prevention).
 */
function sanitize(string $input): string {
    return htmlspecialchars(strip_tags(trim($input)), ENT_QUOTES, 'UTF-8');
}

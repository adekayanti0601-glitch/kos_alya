-- ============================================
-- DATABASE: kos_alya
-- Script SQL untuk setup awal aplikasi
-- ============================================

CREATE DATABASE IF NOT EXISTS kos_alya CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE kos_alya;

-- Tabel users: menyimpan data admin yang bisa login
CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,  -- disimpan dalam bentuk hash (password_hash)
    nama_lengkap VARCHAR(100) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Tabel kamar: menyimpan daftar nomor kamar dan statusnya
CREATE TABLE IF NOT EXISTS kamar (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nomor_kamar VARCHAR(10) NOT NULL UNIQUE,
    status ENUM('Tersedia', 'Terisi') DEFAULT 'Tersedia',
    keterangan TEXT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- Tabel sewa: menyimpan transaksi penyewaan kamar
CREATE TABLE IF NOT EXISTS sewa (
    id INT AUTO_INCREMENT PRIMARY KEY,
    kamar_id INT NOT NULL,
    nama_penghuni VARCHAR(100) NOT NULL,
    no_telepon VARCHAR(20) NOT NULL,
    tanggal_masuk DATE NOT NULL,
    durasi_bulan INT NOT NULL,               -- durasi sewa dalam bulan
    total_bayar DECIMAL(15,2) NOT NULL,      -- dihitung otomatis: durasi x Rp800.000
    status_bayar ENUM('Lunas', 'Belum Lunas') DEFAULT 'Lunas',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (kamar_id) REFERENCES kamar(id) ON DELETE CASCADE
);

-- Tabel pemesanan: menyimpan pesanan kamar dari user publik (belum login)
CREATE TABLE IF NOT EXISTS pemesanan (
    id INT AUTO_INCREMENT PRIMARY KEY,
    kamar_id INT NOT NULL,
    nama_pemesan VARCHAR(100) NOT NULL,
    no_telepon VARCHAR(20) NOT NULL,
    email VARCHAR(100) NULL,
    tanggal_masuk DATE NOT NULL,
    durasi_bulan INT NOT NULL,
    pesan TEXT NULL,                          -- catatan/pesan dari user
    status ENUM('Menunggu', 'Disetujui', 'Ditolak') DEFAULT 'Menunggu',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (kamar_id) REFERENCES kamar(id) ON DELETE CASCADE
);

-- Silakan masukkan data Anda sendiri melalui phpMyAdmin atau aplikasi.

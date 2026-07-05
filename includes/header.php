<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= isset($pageTitle) ? sanitize($pageTitle) . ' — ' : '' ?><?= APP_NAME ?></title>
    <!-- Tailwind CSS via CDN -->
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        // Konfigurasi custom warna Tailwind (Soft Blue / Navy)
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        navy:  { 50:'#eff6ff', 100:'#dbeafe', 500:'#3b82f6', 600:'#2563eb', 700:'#1d4ed8', 800:'#1e40af', 900:'#1e3a8a' },
                        slate: { 50:'#f8fafc', 100:'#f1f5f9', 200:'#e2e8f0', 700:'#334155', 800:'#1e293b', 900:'#0f172a' }
                    }
                }
            }
        }
    </script>
    <style>
        /* Transisi sidebar link */
        .nav-link { transition: background-color 0.2s, color 0.2s; }
        .nav-link.active { background-color: #2563eb; color: #fff; }
    </style>
</head>
<body class="bg-slate-100 min-h-screen flex">

    <!-- ===== SIDEBAR ===== -->
    <aside class="w-64 bg-navy-900 text-white flex flex-col min-h-screen shadow-xl flex-shrink-0">
        <!-- Logo / Brand -->
        <div class="px-6 py-5 border-b border-navy-800">
            <div class="flex items-center gap-3">
                <div class="w-9 h-9 bg-blue-500 rounded-lg flex items-center justify-center font-bold text-white text-lg">K</div>
                <div>
                    <p class="font-bold text-white leading-tight"><?= APP_NAME ?></p>
                    <p class="text-xs text-blue-300">Manajemen Kos</p>
                </div>
            </div>
        </div>

        <!-- Menu Navigasi -->
        <nav class="flex-1 px-3 py-4 space-y-1">
            <?php
            // Tentukan halaman aktif berdasarkan nama file saat ini
            $currentPage = basename($_SERVER['PHP_SELF']);

            // Hitung pemesanan menunggu untuk badge notifikasi
            $pdoHeader = getPDO();
            $badgePemesanan = $pdoHeader->query("SELECT COUNT(*) FROM pemesanan WHERE status = 'Menunggu'")->fetchColumn();

            $menuItems = [
                ['href' => 'index.php',      'icon' => '📊', 'label' => 'Dashboard'],
                ['href' => 'kamar.php',      'icon' => '🏠', 'label' => 'Data Kamar'],
                ['href' => 'sewa.php',       'icon' => '📋', 'label' => 'Transaksi Sewa'],
                ['href' => 'pemesanan.php',  'icon' => '🔔', 'label' => 'Pemesanan Masuk', 'badge' => $badgePemesanan],
            ];
            foreach ($menuItems as $item):
                $isActive = ($currentPage === $item['href']) ? 'active' : '';
            ?>
            <a href="<?= $item['href'] ?>"
               class="nav-link <?= $isActive ?> flex items-center gap-3 px-4 py-2.5 rounded-lg text-sm font-medium text-blue-100 hover:bg-blue-600 hover:text-white">
                <span class="text-base"><?= $item['icon'] ?></span>
                <span class="flex-1"><?= $item['label'] ?></span>
                <?php if (!empty($item['badge']) && $item['badge'] > 0): ?>
                <span class="bg-red-500 text-white text-xs font-bold px-1.5 py-0.5 rounded-full min-w-[20px] text-center">
                    <?= $item['badge'] ?>
                </span>
                <?php endif; ?>
            </a>
            <?php endforeach; ?>
        </nav>

        <!-- Info User & Logout -->
        <div class="px-4 py-4 border-t border-navy-800">
            <p class="text-xs text-blue-300 mb-1">Login sebagai:</p>
            <p class="text-sm font-semibold text-white truncate"><?= sanitize($_SESSION['nama_lengkap'] ?? 'Admin') ?></p>
            <a href="logout.php"
               class="mt-3 flex items-center gap-2 text-sm text-red-300 hover:text-red-200 transition-colors">
                <span>🚪</span> Keluar
            </a>
        </div>
    </aside>

    <!-- ===== KONTEN UTAMA ===== -->
    <main class="flex-1 flex flex-col min-h-screen">
        <!-- Top Bar -->
        <header class="bg-white border-b border-slate-200 px-8 py-4 flex items-center justify-between shadow-sm">
            <h1 class="text-xl font-bold text-slate-800">
                <?= isset($pageTitle) ? sanitize($pageTitle) : APP_NAME ?>
            </h1>
            <span class="text-sm text-slate-500"><?= date('l, d F Y') ?></span>
        </header>

        <!-- Area Konten Halaman -->
        <div class="flex-1 px-8 py-6">

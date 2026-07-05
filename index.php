<?php
// ============================================
// index.php — Dashboard utama aplikasi
// Menampilkan ringkasan statistik kos:
//   total kamar, terisi, kosong, pendapatan
// ============================================
require_once 'config.php';
requireLogin(); // Wajib login

$pageTitle = 'Dashboard';
$pdo = getPDO();

// --- Ambil data statistik dari database ---

// Total semua kamar yang terdaftar
$totalKamar = $pdo->query("SELECT COUNT(*) FROM kamar")->fetchColumn();

// Kamar dengan status 'Terisi'
$kamarTerisi = $pdo->query("SELECT COUNT(*) FROM kamar WHERE status = 'Terisi'")->fetchColumn();

// Kamar yang masih kosong/tersedia
$kamarKosong = $totalKamar - $kamarTerisi;

// Total pendapatan dari semua transaksi sewa yang sudah lunas
$totalPendapatan = $pdo->query("SELECT COALESCE(SUM(total_bayar), 0) FROM sewa WHERE status_bayar = 'Lunas'")->fetchColumn();

// Jumlah transaksi sewa bulan ini
$sewaBulanIni = $pdo->query("
    SELECT COUNT(*) FROM sewa
    WHERE MONTH(tanggal_masuk) = MONTH(CURDATE())
      AND YEAR(tanggal_masuk) = YEAR(CURDATE())
")->fetchColumn();

// Jumlah penghuni yang belum lunas (untuk notifikasi)
$belumLunas = $pdo->query("SELECT COUNT(*) FROM sewa WHERE status_bayar = 'Belum Lunas'")->fetchColumn();

// Daftar sewa yang sudah LUNAS (tampil di dashboard sebagai penghuni aktif terkonfirmasi)
$stmtTerbaru = $pdo->query("
    SELECT s.id, s.nama_penghuni, k.nomor_kamar, s.tanggal_masuk, s.durasi_bulan, s.total_bayar, s.status_bayar
    FROM sewa s
    JOIN kamar k ON s.kamar_id = k.id
    WHERE s.status_bayar = 'Lunas'
    ORDER BY s.created_at DESC
    LIMIT 5
");
$sewaTerbaru = $stmtTerbaru->fetchAll();

// Daftar sewa yang BELUM LUNAS untuk reminder admin
$stmtBelumLunas = $pdo->query("
    SELECT s.id, s.nama_penghuni, k.nomor_kamar, s.tanggal_masuk, s.total_bayar
    FROM sewa s
    JOIN kamar k ON s.kamar_id = k.id
    WHERE s.status_bayar = 'Belum Lunas'
    ORDER BY s.created_at ASC
    LIMIT 5
");
$listBelumLunas = $stmtBelumLunas->fetchAll();

require_once 'includes/header.php';
?>

<!-- ===== KARTU STATISTIK ===== -->
<div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-5 gap-5 mb-8">

    <!-- Kartu: Total Kamar -->
    <div class="bg-white rounded-xl shadow-sm border border-slate-200 p-5 flex items-center gap-4">
        <div class="w-12 h-12 rounded-xl bg-blue-100 flex items-center justify-center text-2xl flex-shrink-0">🏢</div>
        <div>
            <p class="text-sm text-slate-500 font-medium">Total Kamar</p>
            <p class="text-3xl font-bold text-slate-800"><?= $totalKamar ?></p>
        </div>
    </div>

    <!-- Kartu: Kamar Terisi -->
    <div class="bg-white rounded-xl shadow-sm border border-slate-200 p-5 flex items-center gap-4">
        <div class="w-12 h-12 rounded-xl bg-green-100 flex items-center justify-center text-2xl flex-shrink-0">✅</div>
        <div>
            <p class="text-sm text-slate-500 font-medium">Kamar Terisi</p>
            <p class="text-3xl font-bold text-green-600"><?= $kamarTerisi ?></p>
        </div>
    </div>

    <!-- Kartu: Kamar Kosong -->
    <div class="bg-white rounded-xl shadow-sm border border-slate-200 p-5 flex items-center gap-4">
        <div class="w-12 h-12 rounded-xl bg-amber-100 flex items-center justify-center text-2xl flex-shrink-0">🔑</div>
        <div>
            <p class="text-sm text-slate-500 font-medium">Kamar Kosong</p>
            <p class="text-3xl font-bold text-amber-600"><?= $kamarKosong ?></p>
        </div>
    </div>

    <!-- Kartu: Total Pendapatan (dari yang Lunas) -->
    <div class="bg-white rounded-xl shadow-sm border border-slate-200 p-5 flex items-center gap-4">
        <div class="w-12 h-12 rounded-xl bg-blue-600 flex items-center justify-center text-2xl flex-shrink-0">💰</div>
        <div>
            <p class="text-sm text-slate-500 font-medium">Total Pendapatan</p>
            <p class="text-lg font-bold text-blue-700"><?= formatRupiah((float)$totalPendapatan) ?></p>
            <p class="text-xs text-slate-400">dari pembayaran lunas</p>
        </div>
    </div>

    <!-- Kartu: Belum Lunas -->
    <a href="sewa.php" class="bg-white rounded-xl shadow-sm border border-red-200 p-5 flex items-center gap-4 hover:shadow-md transition-shadow">
        <div class="w-12 h-12 rounded-xl bg-red-100 flex items-center justify-center text-2xl flex-shrink-0">⚠️</div>
        <div>
            <p class="text-sm text-slate-500 font-medium">Belum Lunas</p>
            <p class="text-3xl font-bold text-red-500"><?= $belumLunas ?></p>
            <p class="text-xs text-red-400">penghuni</p>
        </div>
    </a>

</div>

<!-- ===== BARIS KEDUA: Progress + Info ===== -->
<div class="grid grid-cols-1 lg:grid-cols-3 gap-5 mb-8">

    <!-- Bar Tingkat Hunian -->
    <div class="bg-white rounded-xl shadow-sm border border-slate-200 p-5 col-span-2">
        <h2 class="font-semibold text-slate-700 mb-4">Tingkat Hunian</h2>
        <?php
        $persenHunian = $totalKamar > 0 ? round(($kamarTerisi / $totalKamar) * 100) : 0;
        ?>
        <div class="flex items-center justify-between text-sm text-slate-600 mb-2">
            <span><?= $kamarTerisi ?> dari <?= $totalKamar ?> kamar terisi</span>
            <span class="font-bold text-blue-600"><?= $persenHunian ?>%</span>
        </div>
        <div class="w-full bg-slate-200 rounded-full h-3">
            <div class="bg-blue-600 h-3 rounded-full transition-all duration-500"
                 style="width: <?= $persenHunian ?>%"></div>
        </div>
        <div class="flex justify-between text-xs text-slate-400 mt-2">
            <span>0%</span>
            <span>50%</span>
            <span>100%</span>
        </div>
    </div>

    <!-- Info Bulan Ini -->
    <div class="bg-blue-600 rounded-xl shadow-sm p-5 text-white flex flex-col justify-between">
        <div>
            <p class="text-blue-200 text-sm font-medium">Transaksi Baru</p>
            <p class="text-4xl font-bold mt-1"><?= $sewaBulanIni ?></p>
            <p class="text-blue-200 text-sm mt-1">sewa bulan <?= date('F Y') ?></p>
        </div>
        <a href="sewa.php"
           class="mt-4 inline-block bg-white text-blue-700 text-sm font-semibold px-4 py-2 rounded-lg hover:bg-blue-50 transition text-center">
            Lihat Semua →
        </a>
    </div>

</div>

<!-- ===== TABEL: Penghuni Sudah Lunas ===== -->
<div class="bg-white rounded-xl shadow-sm border border-slate-200 overflow-hidden mb-6">
    <div class="px-6 py-4 border-b border-slate-100 flex items-center justify-between">
        <h2 class="font-semibold text-slate-700">✅ Penghuni Sudah Lunas</h2>
        <a href="sewa.php" class="text-sm text-blue-600 hover:underline">Lihat semua</a>
    </div>

    <?php if (empty($sewaTerbaru)): ?>
    <div class="px-6 py-10 text-center text-slate-400">
        <p class="text-4xl mb-2">📭</p>
        <p>Belum ada penghuni dengan status lunas.</p>
        <a href="sewa.php" class="mt-3 inline-block text-sm text-blue-600 hover:underline">Kelola Transaksi Sewa</a>
    </div>
    <?php else: ?>
    <div class="overflow-x-auto">
        <table class="w-full text-sm">
            <thead class="bg-slate-50 text-slate-600 font-semibold">
                <tr>
                    <th class="px-6 py-3 text-left">Nama Penghuni</th>
                    <th class="px-6 py-3 text-left">No. Kamar</th>
                    <th class="px-6 py-3 text-left">Tanggal Masuk</th>
                    <th class="px-6 py-3 text-left">Durasi</th>
                    <th class="px-6 py-3 text-left">Total Bayar</th>
                    <th class="px-6 py-3 text-left">Status</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                <?php foreach ($sewaTerbaru as $row): ?>
                <tr class="hover:bg-slate-50 transition-colors">
                    <td class="px-6 py-3 font-medium text-slate-800"><?= sanitize($row['nama_penghuni']) ?></td>
                    <td class="px-6 py-3">
                        <span class="bg-blue-100 text-blue-700 px-2 py-0.5 rounded font-semibold">
                            <?= sanitize($row['nomor_kamar']) ?>
                        </span>
                    </td>
                    <td class="px-6 py-3 text-slate-600"><?= date('d/m/Y', strtotime($row['tanggal_masuk'])) ?></td>
                    <td class="px-6 py-3 text-slate-600"><?= (int)$row['durasi_bulan'] ?> bulan</td>
                    <td class="px-6 py-3 font-semibold text-slate-800"><?= formatRupiah((float)$row['total_bayar']) ?></td>
                    <td class="px-6 py-3">
                        <span class="bg-green-100 text-green-700 text-xs px-2 py-1 rounded-full font-medium">✓ Lunas</span>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php endif; ?>
</div>

<!-- ===== TABEL: Penghuni Belum Lunas ===== -->
<?php if (!empty($listBelumLunas)): ?>
<div class="bg-white rounded-xl shadow-sm border border-red-200 overflow-hidden">
    <div class="px-6 py-4 border-b border-red-100 flex items-center justify-between bg-red-50">
        <h2 class="font-semibold text-red-700">⚠️ Penghuni Belum Lunas
            <span class="ml-2 text-xs bg-red-500 text-white px-2 py-0.5 rounded-full"><?= $belumLunas ?></span>
        </h2>
        <a href="sewa.php" class="text-sm text-red-500 hover:underline">Kelola →</a>
    </div>
    <div class="overflow-x-auto">
        <table class="w-full text-sm">
            <thead class="bg-red-50 text-slate-600 font-semibold">
                <tr>
                    <th class="px-6 py-3 text-left">Nama Penghuni</th>
                    <th class="px-6 py-3 text-left">No. Kamar</th>
                    <th class="px-6 py-3 text-left">Tanggal Masuk</th>
                    <th class="px-6 py-3 text-left">Tagihan</th>
                    <th class="px-6 py-3 text-left">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-red-50">
                <?php foreach ($listBelumLunas as $row): ?>
                <tr class="hover:bg-red-50 transition-colors">
                    <td class="px-6 py-3 font-medium text-slate-800"><?= sanitize($row['nama_penghuni']) ?></td>
                    <td class="px-6 py-3">
                        <span class="bg-blue-100 text-blue-700 px-2 py-0.5 rounded font-semibold">
                            <?= sanitize($row['nomor_kamar']) ?>
                        </span>
                    </td>
                    <td class="px-6 py-3 text-slate-600"><?= date('d/m/Y', strtotime($row['tanggal_masuk'])) ?></td>
                    <td class="px-6 py-3 font-semibold text-red-600"><?= formatRupiah((float)$row['total_bayar']) ?></td>
                    <td class="px-6 py-3">
                        <a href="sewa.php?bayar=<?= $row['id'] ?>&status=Lunas"
                           onclick="return confirm('Tandai <?= sanitize($row['nama_penghuni']) ?> sebagai LUNAS?')"
                           class="bg-green-100 hover:bg-green-200 text-green-700 px-3 py-1.5 rounded-lg text-xs font-medium transition-colors">
                            ✓ Tandai Lunas
                        </a>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<?php endif; ?>

<?php require_once 'includes/footer.php'; ?>

<?php
// ============================================
// user.php — Halaman Publik untuk Penyewa
// Siapapun bisa akses tanpa login.
// Fitur: lihat kamar tersedia, pesan kamar
// ============================================
require_once 'config.php';

$pageTitle = 'Pesan Kamar';
$pdo = getPDO();

$pesan = '';
$error = '';
$sukses = false;

// ============================================
// PROSES PEMESANAN (POST)
// ============================================
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $kamarId      = (int)($_POST['kamar_id'] ?? 0);
    $namaPemesan  = sanitize($_POST['nama_pemesan'] ?? '');
    $noTelepon    = sanitize($_POST['no_telepon'] ?? '');
    $email        = sanitize($_POST['email'] ?? '');
    $tanggalMasuk = sanitize($_POST['tanggal_masuk'] ?? '');
    $durasiBuilan = (int)($_POST['durasi_bulan'] ?? 0);
    $pesanUser    = sanitize($_POST['pesan'] ?? '');

    // --- VALIDASI ---
    if ($kamarId === 0) {
        $error = 'Pilih kamar terlebih dahulu!';
    } elseif (empty($namaPemesan)) {
        $error = 'Nama lengkap wajib diisi!';
    } elseif (empty($noTelepon)) {
        $error = 'Nomor telepon wajib diisi!';
    } elseif (empty($tanggalMasuk) || !strtotime($tanggalMasuk)) {
        $error = 'Tanggal masuk tidak valid!';
    } elseif ($durasiBuilan < 1 || $durasiBuilan > 24) {
        $error = 'Durasi sewa harus antara 1 sampai 24 bulan!';
    } else {
        // Cek kamar masih tersedia
        $cekKamar = $pdo->prepare("SELECT id, nomor_kamar, status FROM kamar WHERE id = ?");
        $cekKamar->execute([$kamarId]);
        $kamarData = $cekKamar->fetch();

        if (!$kamarData) {
            $error = 'Kamar tidak ditemukan!';
        } elseif ($kamarData['status'] === 'Terisi') {
            $error = 'Maaf, kamar tersebut sudah tidak tersedia. Silakan pilih kamar lain.';
        } else {
            // Cek apakah kamar ini sudah ada pemesanan yang masih menunggu
            $cekPesan = $pdo->prepare("SELECT id FROM pemesanan WHERE kamar_id = ? AND status = 'Menunggu'");
            $cekPesan->execute([$kamarId]);
            if ($cekPesan->fetch()) {
                $error = 'Kamar ini sedang dalam proses pemesanan oleh orang lain. Silakan pilih kamar lain.';
            } else {
                try {
                    $stmt = $pdo->prepare("
                        INSERT INTO pemesanan (kamar_id, nama_pemesan, no_telepon, email, tanggal_masuk, durasi_bulan, pesan)
                        VALUES (?, ?, ?, ?, ?, ?, ?)
                    ");
                    $stmt->execute([$kamarId, $namaPemesan, $noTelepon, $email, $tanggalMasuk, $durasiBuilan, $pesanUser]);
                    $sukses = true;
                    $pesan = 'Pemesanan berhasil dikirim! Admin akan segera menghubungi Anda untuk konfirmasi.';
                } catch (PDOException $e) {
                    $error = 'Terjadi kesalahan, silakan coba lagi.';
                }
            }
        }
    }
}

// --- Ambil semua kamar tersedia ---
$kamarTersedia = $pdo->query("
    SELECT k.*, 
           (SELECT COUNT(*) FROM pemesanan p WHERE p.kamar_id = k.id AND p.status = 'Menunggu') AS pending_order
    FROM kamar k
    WHERE k.status = 'Tersedia'
    ORDER BY k.nomor_kamar ASC
")->fetchAll();

// --- Statistik singkat untuk ditampilkan ---
$totalKamar     = $pdo->query("SELECT COUNT(*) FROM kamar")->fetchColumn();
$kamarKosong    = $pdo->query("SELECT COUNT(*) FROM kamar WHERE status = 'Tersedia'")->fetchColumn();
$kamarTerisi    = $totalKamar - $kamarKosong;
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pesan Kamar — <?= APP_NAME ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-slate-50 min-h-screen">

<!-- ===== NAVBAR ===== -->
<nav class="bg-blue-700 shadow-lg sticky top-0 z-50">
    <div class="max-w-5xl mx-auto px-4 py-4 flex items-center justify-between">
        <div class="flex items-center gap-3">
            <div class="w-9 h-9 bg-white rounded-lg flex items-center justify-center font-bold text-blue-700 text-lg">K</div>
            <div>
                <p class="font-bold text-white leading-tight"><?= APP_NAME ?></p>
                <p class="text-blue-200 text-xs">Sistem Pemesanan Kamar Kos</p>
            </div>
        </div>
        <a href="login.php"
           class="text-sm bg-white text-blue-700 font-semibold px-4 py-2 rounded-lg hover:bg-blue-50 transition">
            🔐 Login Admin
        </a>
    </div>
</nav>

<!-- ===== HERO ===== -->
<section class="bg-gradient-to-br from-blue-700 to-blue-500 text-white py-14 px-4">
    <div class="max-w-5xl mx-auto text-center">
        <h1 class="text-3xl md:text-4xl font-bold mb-3">Cari Kamar Kos Nyaman?</h1>
        <p class="text-blue-100 text-lg mb-8">Pesan kamar Anda sekarang. Mudah, cepat, dan langsung dikonfirmasi admin.</p>

        <!-- Statistik -->
        <div class="flex flex-wrap justify-center gap-4">
            <div class="bg-white/20 backdrop-blur rounded-xl px-6 py-4 text-center min-w-[120px]">
                <p class="text-3xl font-bold"><?= $totalKamar ?></p>
                <p class="text-blue-100 text-sm">Total Kamar</p>
            </div>
            <div class="bg-white/20 backdrop-blur rounded-xl px-6 py-4 text-center min-w-[120px]">
                <p class="text-3xl font-bold text-green-300"><?= $kamarKosong ?></p>
                <p class="text-blue-100 text-sm">Tersedia</p>
            </div>
            <div class="bg-white/20 backdrop-blur rounded-xl px-6 py-4 text-center min-w-[120px]">
                <p class="text-3xl font-bold text-red-300"><?= $kamarTerisi ?></p>
                <p class="text-blue-100 text-sm">Terisi</p>
            </div>
            <div class="bg-white/20 backdrop-blur rounded-xl px-6 py-4 text-center min-w-[120px]">
                <p class="text-3xl font-bold text-yellow-300"><?= formatRupiah(HARGA_PER_BULAN) ?></p>
                <p class="text-blue-100 text-sm">Per Bulan</p>
            </div>
        </div>
    </div>
</section>

<div class="max-w-5xl mx-auto px-4 py-10">

    <!-- ===== NOTIFIKASI SUKSES ===== -->
    <?php if ($sukses): ?>
    <div class="mb-8 p-6 bg-green-50 border border-green-200 text-green-700 rounded-2xl text-center shadow-sm">
        <p class="text-4xl mb-3">🎉</p>
        <p class="text-lg font-bold mb-1">Pemesanan Terkirim!</p>
        <p class="text-sm"><?= $pesan ?></p>
        <p class="text-xs text-green-500 mt-2">Simpan nomor telepon Anda, admin akan segera menghubungi untuk konfirmasi.</p>
    </div>
    <?php endif; ?>

    <!-- ===== DAFTAR KAMAR TERSEDIA ===== -->
    <div class="mb-10">
        <h2 class="text-xl font-bold text-slate-800 mb-5">🏠 Kamar Tersedia</h2>

        <?php if (empty($kamarTersedia)): ?>
        <div class="bg-white rounded-2xl border border-slate-200 p-10 text-center text-slate-400 shadow-sm">
            <p class="text-5xl mb-3">😔</p>
            <p class="font-semibold text-slate-600">Semua kamar sedang penuh</p>
            <p class="text-sm mt-1">Silakan cek kembali beberapa saat lagi.</p>
        </div>
        <?php else: ?>
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
            <?php foreach ($kamarTersedia as $k): ?>
            <?php $sedangDipesan = $k['pending_order'] > 0; ?>
            <div class="bg-white rounded-2xl border <?= $sedangDipesan ? 'border-amber-200' : 'border-slate-200' ?> shadow-sm overflow-hidden hover:shadow-md transition-shadow">
                <!-- Header Kartu -->
                <div class="bg-gradient-to-r <?= $sedangDipesan ? 'from-amber-500 to-amber-400' : 'from-blue-600 to-blue-500' ?> px-5 py-4 flex items-center justify-between">
                    <div>
                        <p class="text-white text-xs font-medium opacity-80">Nomor Kamar</p>
                        <p class="text-white text-2xl font-bold"><?= sanitize($k['nomor_kamar']) ?></p>
                    </div>
                    <div class="w-12 h-12 bg-white/20 rounded-xl flex items-center justify-center text-2xl">🏠</div>
                </div>
                <!-- Body Kartu -->
                <div class="px-5 py-4">
                    <div class="flex items-center justify-between mb-3">
                        <?php if ($sedangDipesan): ?>
                        <span class="text-xs bg-amber-100 text-amber-700 px-3 py-1 rounded-full font-medium">⏳ Ada Pemesanan</span>
                        <?php else: ?>
                        <span class="text-xs bg-green-100 text-green-700 px-3 py-1 rounded-full font-medium">✅ Tersedia</span>
                        <?php endif; ?>
                        <span class="text-sm font-bold text-blue-700"><?= formatRupiah(HARGA_PER_BULAN) ?>/bln</span>
                    </div>
                    <?php if (!empty($k['keterangan'])): ?>
                    <p class="text-xs text-slate-500 mb-3"><?= sanitize($k['keterangan']) ?></p>
                    <?php endif; ?>
                    <button
                        onclick="pilihKamar(<?= $k['id'] ?>, '<?= sanitize($k['nomor_kamar']) ?>')"
                        class="w-full <?= $sedangDipesan ? 'bg-amber-500 hover:bg-amber-600' : 'bg-blue-600 hover:bg-blue-700' ?> text-white text-sm font-semibold py-2 rounded-lg transition-colors">
                        <?= $sedangDipesan ? '⚠️ Pesan Juga' : '📝 Pesan Sekarang' ?>
                    </button>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>
    </div>

    <!-- ===== FORM PEMESANAN ===== -->
    <div id="formSection" class="scroll-mt-24">
        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
            <div class="bg-blue-700 px-6 py-5">
                <h2 class="text-white font-bold text-lg">📝 Form Pemesanan Kamar</h2>
                <p class="text-blue-200 text-sm mt-1">Isi data diri Anda, lalu admin akan menghubungi untuk konfirmasi.</p>
            </div>

            <?php if ($error): ?>
            <div class="mx-6 mt-5 p-4 bg-red-50 border border-red-200 text-red-600 rounded-xl flex items-center gap-2 text-sm">
                <span>⚠️</span> <?= sanitize($error) ?>
            </div>
            <?php endif; ?>

            <?php if (empty($kamarTersedia) && !$sukses): ?>
            <div class="p-8 text-center text-slate-400">
                <p class="text-4xl mb-2">🏠</p>
                <p>Tidak ada kamar yang bisa dipesan saat ini.</p>
            </div>
            <?php else: ?>
            <form method="POST" action="user.php#formSection" class="p-6 grid grid-cols-1 md:grid-cols-2 gap-5">

                <!-- Pilih Kamar -->
                <div class="md:col-span-2">
                    <label class="block text-sm font-medium text-slate-600 mb-1.5">Nomor Kamar <span class="text-red-500">*</span></label>
                    <select name="kamar_id" id="kamar_id" required
                            class="w-full px-4 py-2.5 border border-slate-300 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 bg-white">
                        <option value="">-- Pilih Kamar --</option>
                        <?php foreach ($kamarTersedia as $k): ?>
                        <option value="<?= $k['id'] ?>" <?= (isset($_POST['kamar_id']) && $_POST['kamar_id'] == $k['id']) ? 'selected' : '' ?>>
                            Kamar <?= sanitize($k['nomor_kamar']) ?> <?= $k['pending_order'] > 0 ? '(ada pemesanan pending)' : '' ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <!-- Nama Lengkap -->
                <div>
                    <label class="block text-sm font-medium text-slate-600 mb-1.5">Nama Lengkap <span class="text-red-500">*</span></label>
                    <input type="text" name="nama_pemesan" required
                           value="<?= sanitize($_POST['nama_pemesan'] ?? '') ?>"
                           placeholder="Nama lengkap Anda"
                           class="w-full px-4 py-2.5 border border-slate-300 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
                </div>

                <!-- Nomor Telepon -->
                <div>
                    <label class="block text-sm font-medium text-slate-600 mb-1.5">No. Telepon / WhatsApp <span class="text-red-500">*</span></label>
                    <input type="tel" name="no_telepon" required
                           value="<?= sanitize($_POST['no_telepon'] ?? '') ?>"
                           placeholder="08xxxxxxxxxx"
                           class="w-full px-4 py-2.5 border border-slate-300 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
                </div>

                <!-- Email (opsional) -->
                <div>
                    <label class="block text-sm font-medium text-slate-600 mb-1.5">Email <span class="text-slate-400 font-normal">(opsional)</span></label>
                    <input type="email" name="email"
                           value="<?= sanitize($_POST['email'] ?? '') ?>"
                           placeholder="email@contoh.com"
                           class="w-full px-4 py-2.5 border border-slate-300 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
                </div>

                <!-- Tanggal Masuk -->
                <div>
                    <label class="block text-sm font-medium text-slate-600 mb-1.5">Rencana Tanggal Masuk <span class="text-red-500">*</span></label>
                    <input type="date" name="tanggal_masuk" required
                           value="<?= sanitize($_POST['tanggal_masuk'] ?? date('Y-m-d')) ?>"
                           min="<?= date('Y-m-d') ?>"
                           class="w-full px-4 py-2.5 border border-slate-300 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
                </div>

                <!-- Durasi Sewa -->
                <div>
                    <label class="block text-sm font-medium text-slate-600 mb-1.5">Durasi Sewa (Bulan) <span class="text-red-500">*</span></label>
                    <input type="number" name="durasi_bulan" id="durasi_bulan"
                           min="1" max="24"
                           value="<?= (int)($_POST['durasi_bulan'] ?? 1) ?>"
                           required
                           oninput="hitungTotal(this.value)"
                           class="w-full px-4 py-2.5 border border-slate-300 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
                </div>

                <!-- Estimasi Biaya -->
                <div class="md:col-span-2">
                    <div class="p-4 bg-blue-50 border border-blue-200 rounded-xl flex items-center justify-between">
                        <div>
                            <p class="text-sm text-blue-600 font-medium">Estimasi Total Biaya</p>
                            <p class="text-xs text-blue-400 mt-0.5" id="rumusHitung">1 bulan × <?= formatRupiah(HARGA_PER_BULAN) ?></p>
                        </div>
                        <p class="text-2xl font-bold text-blue-700" id="totalBayarDisplay"><?= formatRupiah(HARGA_PER_BULAN) ?></p>
                    </div>
                </div>

                <!-- Pesan/Catatan -->
                <div class="md:col-span-2">
                    <label class="block text-sm font-medium text-slate-600 mb-1.5">Pesan / Catatan <span class="text-slate-400 font-normal">(opsional)</span></label>
                    <textarea name="pesan" rows="3"
                              placeholder="Tulis pesan atau pertanyaan untuk admin..."
                              class="w-full px-4 py-2.5 border border-slate-300 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 resize-none"><?= sanitize($_POST['pesan'] ?? '') ?></textarea>
                </div>

                <!-- Tombol Submit -->
                <div class="md:col-span-2">
                    <button type="submit"
                            class="w-full bg-blue-600 hover:bg-blue-700 text-white font-bold py-3 rounded-xl text-sm transition-colors shadow-sm">
                        🚀 Kirim Pemesanan
                    </button>
                    <p class="text-center text-xs text-slate-400 mt-3">
                        Dengan menekan tombol di atas, pemesanan Anda akan dikirim ke admin untuk dikonfirmasi.
                    </p>
                </div>

            </form>
            <?php endif; ?>
        </div>
    </div>

</div>

<!-- ===== FOOTER ===== -->
<footer class="bg-white border-t border-slate-200 mt-10 py-5 text-center text-xs text-slate-400">
    &copy; <?= date('Y') ?> <?= APP_NAME ?> &mdash; Sistem Pemesanan Kamar Kos
</footer>

<script>
const HARGA_PER_BULAN = <?= HARGA_PER_BULAN ?>;

// Hitung estimasi biaya secara real-time
function hitungTotal(durasi) {
    durasi = parseInt(durasi) || 1;
    if (durasi < 1) durasi = 1;
    if (durasi > 24) durasi = 24;
    const total = durasi * HARGA_PER_BULAN;
    document.getElementById('totalBayarDisplay').textContent = 'Rp ' + total.toLocaleString('id-ID');
    document.getElementById('rumusHitung').textContent = durasi + ' bulan × Rp ' + HARGA_PER_BULAN.toLocaleString('id-ID');
}

// Klik "Pesan Sekarang" di kartu → auto pilih kamar & scroll ke form
function pilihKamar(id, nomor) {
    document.getElementById('kamar_id').value = id;
    document.getElementById('formSection').scrollIntoView({ behavior: 'smooth' });
}
</script>

</body>
</html>

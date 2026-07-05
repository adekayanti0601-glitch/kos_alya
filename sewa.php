<?php
// ============================================
// sewa.php — Manajemen Transaksi Sewa Kamar
// Fitur: Tambah penghuni baru, hitung otomatis
//        total bayar, daftar penghuni aktif,
//        hapus transaksi
// ============================================
require_once 'config.php';
requireLogin();

$pageTitle = 'Transaksi Sewa';
$pdo = getPDO();

$pesan = '';
$error = '';

// ============================================
// PROSES TAMBAH SEWA (POST)
// ============================================
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $kamarId      = (int)($_POST['kamar_id'] ?? 0);
    $namaPenghuni = sanitize($_POST['nama_penghuni'] ?? '');
    $noTelepon    = sanitize($_POST['no_telepon'] ?? '');
    $tanggalMasuk = sanitize($_POST['tanggal_masuk'] ?? '');
    $durasiBuilan = (int)($_POST['durasi_bulan'] ?? 0);
    $statusBayar  = sanitize($_POST['status_bayar'] ?? 'Lunas');

    // --- VALIDASI INPUT ---
    if ($kamarId === 0) {
        $error = 'Pilih kamar terlebih dahulu!';
    } elseif (empty($namaPenghuni)) {
        $error = 'Nama penghuni wajib diisi!';
    } elseif (empty($noTelepon)) {
        $error = 'Nomor telepon wajib diisi!';
    } elseif (empty($tanggalMasuk) || !strtotime($tanggalMasuk)) {
        $error = 'Tanggal masuk tidak valid!';
    } elseif ($durasiBuilan < 1 || $durasiBuilan > 24) {
        $error = 'Durasi sewa harus antara 1 sampai 24 bulan!';
    } elseif (!in_array($statusBayar, ['Lunas', 'Belum Lunas'])) {
        $error = 'Status bayar tidak valid!';
    } else {
        // Cek apakah kamar yang dipilih masih tersedia
        $cekKamar = $pdo->prepare("SELECT status FROM kamar WHERE id = ?");
        $cekKamar->execute([$kamarId]);
        $kamarData = $cekKamar->fetch();

        if (!$kamarData) {
            $error = 'Kamar tidak ditemukan!';
        } elseif ($kamarData['status'] === 'Terisi') {
            $error = 'Kamar yang dipilih sudah terisi! Pilih kamar lain.';
        } else {
            // Hitung total bayar otomatis: durasi (bulan) x harga per bulan
            $totalBayar = $durasiBuilan * HARGA_PER_BULAN;

            try {
                // Mulai transaksi database agar data konsisten
                $pdo->beginTransaction();

                // 1. Masukkan data sewa ke tabel sewa
                $stmtSewa = $pdo->prepare("
                    INSERT INTO sewa (kamar_id, nama_penghuni, no_telepon, tanggal_masuk, durasi_bulan, total_bayar, status_bayar)
                    VALUES (?, ?, ?, ?, ?, ?, ?)
                ");
                $stmtSewa->execute([$kamarId, $namaPenghuni, $noTelepon, $tanggalMasuk, $durasiBuilan, $totalBayar, $statusBayar]);

                // 2. Update status kamar menjadi 'Terisi'
                $stmtKamar = $pdo->prepare("UPDATE kamar SET status = 'Terisi' WHERE id = ?");
                $stmtKamar->execute([$kamarId]);

                $pdo->commit(); // Simpan semua perubahan

                $pesan = "Sewa berhasil ditambahkan! Total bayar: " . formatRupiah($totalBayar);
            } catch (PDOException $e) {
                $pdo->rollBack(); // Batalkan jika ada error
                $error = 'Gagal menyimpan data: ' . $e->getMessage();
            }
        }
    }
}

// ============================================
// PROSES UBAH STATUS BAYAR (GET)
// ============================================
if (isset($_GET['bayar']) && isset($_GET['status'])) {
    $bayarId     = (int)$_GET['bayar'];
    $statusBaru  = $_GET['status'] === 'Lunas' ? 'Lunas' : 'Belum Lunas';
    $stmtBayar   = $pdo->prepare("UPDATE sewa SET status_bayar = ? WHERE id = ?");
    $stmtBayar->execute([$statusBaru, $bayarId]);
    $pesan = 'Status pembayaran berhasil diubah menjadi <strong>' . $statusBaru . '</strong>.';
}

// ============================================
// PROSES HAPUS SEWA (GET)
// ============================================
if (isset($_GET['hapus'])) {
    $hapusId = (int)$_GET['hapus'];

    // Ambil data sewa yang akan dihapus (untuk mendapatkan kamar_id-nya)
    $stmtCek = $pdo->prepare("SELECT kamar_id FROM sewa WHERE id = ?");
    $stmtCek->execute([$hapusId]);
    $sewaData = $stmtCek->fetch();

    if ($sewaData) {
        try {
            $pdo->beginTransaction();

            // 1. Hapus data sewa
            $pdo->prepare("DELETE FROM sewa WHERE id = ?")->execute([$hapusId]);

            // 2. Kembalikan status kamar menjadi 'Tersedia'
            $pdo->prepare("UPDATE kamar SET status = 'Tersedia' WHERE id = ?")->execute([$sewaData['kamar_id']]);

            $pdo->commit();
            $pesan = 'Data sewa berhasil dihapus dan kamar kembali tersedia.';
        } catch (PDOException $e) {
            $pdo->rollBack();
            $error = 'Gagal menghapus data: ' . $e->getMessage();
        }
    } else {
        $error = 'Data sewa tidak ditemukan!';
    }
}

// --- Ambil daftar kamar yang TERSEDIA untuk opsi form ---
$kamarTersedia = $pdo->query("SELECT id, nomor_kamar FROM kamar WHERE status = 'Tersedia' ORDER BY nomor_kamar ASC")->fetchAll();

// --- Ambil semua data sewa beserta info kamar (JOIN) ---
$stmtSewa = $pdo->query("
    SELECT s.*, k.nomor_kamar
    FROM sewa s
    JOIN kamar k ON s.kamar_id = k.id
    ORDER BY s.created_at DESC
");
$daftarSewa = $stmtSewa->fetchAll();

require_once 'includes/header.php';
?>

<!-- ===== PESAN FEEDBACK ===== -->
<?php if ($pesan): ?>
<div class="mb-5 p-4 bg-green-50 border border-green-200 text-green-700 rounded-xl flex items-center gap-2">
    <span>✅</span> <?= sanitize($pesan) ?>
</div>
<?php endif; ?>
<?php if ($error): ?>
<div class="mb-5 p-4 bg-red-50 border border-red-200 text-red-600 rounded-xl flex items-center gap-2">
    <span>⚠️</span> <?= sanitize($error) ?>
</div>
<?php endif; ?>

<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">

    <!-- ===== FORM TAMBAH SEWA ===== -->
    <div class="lg:col-span-1">
        <div class="bg-white rounded-xl shadow-sm border border-slate-200 overflow-hidden">
            <div class="px-6 py-4 bg-blue-600 text-white">
                <h2 class="font-semibold">➕ Tambah Penghuni Baru</h2>
            </div>
            <div class="p-6">
                <?php if (empty($kamarTersedia)): ?>
                <!-- Notifikasi jika tidak ada kamar tersedia -->
                <div class="p-4 bg-amber-50 border border-amber-200 text-amber-700 rounded-lg text-sm text-center">
                    <p class="text-2xl mb-1">🏠</p>
                    <p>Semua kamar sudah terisi.</p>
                    <a href="kamar.php" class="text-blue-600 hover:underline font-medium">Tambah kamar baru</a>
                </div>
                <?php else: ?>
                <form method="POST" action="sewa.php" id="formSewa">

                    <!-- Pilih Kamar -->
                    <div class="mb-4">
                        <label class="block text-sm font-medium text-slate-600 mb-1.5">Nomor Kamar <span class="text-red-500">*</span></label>
                        <select name="kamar_id" required
                                class="w-full px-4 py-2.5 border border-slate-300 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 bg-white">
                            <option value="">-- Pilih Kamar --</option>
                            <?php foreach ($kamarTersedia as $k): ?>
                            <option value="<?= $k['id'] ?>">Kamar <?= sanitize($k['nomor_kamar']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <!-- Nama Penghuni -->
                    <div class="mb-4">
                        <label class="block text-sm font-medium text-slate-600 mb-1.5">Nama Penghuni <span class="text-red-500">*</span></label>
                        <input type="text" name="nama_penghuni" required
                               placeholder="Nama lengkap penghuni"
                               class="w-full px-4 py-2.5 border border-slate-300 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
                    </div>

                    <!-- Nomor Telepon -->
                    <div class="mb-4">
                        <label class="block text-sm font-medium text-slate-600 mb-1.5">No. Telepon <span class="text-red-500">*</span></label>
                        <input type="tel" name="no_telepon" required
                               placeholder="08xxxxxxxxxx"
                               class="w-full px-4 py-2.5 border border-slate-300 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
                    </div>

                    <!-- Tanggal Masuk -->
                    <div class="mb-4">
                        <label class="block text-sm font-medium text-slate-600 mb-1.5">Tanggal Masuk <span class="text-red-500">*</span></label>
                        <input type="date" name="tanggal_masuk" required
                               value="<?= date('Y-m-d') ?>"
                               class="w-full px-4 py-2.5 border border-slate-300 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
                    </div>

                    <!-- Durasi Sewa -->
                    <div class="mb-4">
                        <label class="block text-sm font-medium text-slate-600 mb-1.5">Durasi Sewa (Bulan) <span class="text-red-500">*</span></label>
                        <input type="number" name="durasi_bulan" id="durasi_bulan"
                               min="1" max="24" value="1" required
                               oninput="hitungTotal(this.value)"
                               class="w-full px-4 py-2.5 border border-slate-300 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
                    </div>

                    <!-- Kalkulasi Total Bayar (otomatis) -->
                    <div class="mb-4 p-3 bg-blue-50 border border-blue-200 rounded-lg">
                        <p class="text-xs text-blue-600 font-medium mb-1">Total Bayar (Otomatis)</p>
                        <p class="text-lg font-bold text-blue-700" id="totalBayarDisplay">
                            <?= formatRupiah(HARGA_PER_BULAN) ?>
                        </p>
                        <p class="text-xs text-blue-500 mt-0.5">
                            1 bulan × <?= formatRupiah(HARGA_PER_BULAN) ?>
                        </p>
                    </div>

                    <!-- Status Bayar -->
                    <div class="mb-5">
                        <label class="block text-sm font-medium text-slate-600 mb-1.5">Status Pembayaran</label>
                        <select name="status_bayar"
                                class="w-full px-4 py-2.5 border border-slate-300 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 bg-white">
                            <option value="Lunas">✅ Lunas</option>
                            <option value="Belum Lunas">⏳ Belum Lunas</option>
                        </select>
                    </div>

                    <button type="submit"
                            class="w-full bg-blue-600 hover:bg-blue-700 text-white font-semibold py-2.5 rounded-lg text-sm transition-colors">
                        💾 Simpan Data Sewa
                    </button>
                </form>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- ===== DAFTAR TRANSAKSI SEWA ===== -->
    <div class="lg:col-span-2">
        <div class="bg-white rounded-xl shadow-sm border border-slate-200 overflow-hidden">
            <div class="px-6 py-4 border-b border-slate-100 flex items-center justify-between">
                <h2 class="font-semibold text-slate-700">Daftar Penghuni
                    <span class="ml-2 text-xs bg-blue-100 text-blue-700 px-2 py-0.5 rounded-full"><?= count($daftarSewa) ?></span>
                </h2>
            </div>

            <?php if (empty($daftarSewa)): ?>
            <div class="py-12 text-center text-slate-400">
                <p class="text-4xl mb-2">📋</p>
                <p>Belum ada data transaksi sewa.</p>
            </div>
            <?php else: ?>
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead class="bg-slate-50 text-slate-600 font-semibold">
                        <tr>
                            <th class="px-4 py-3 text-left">Penghuni</th>
                            <th class="px-4 py-3 text-left">Kamar</th>
                            <th class="px-4 py-3 text-left">Masuk</th>
                            <th class="px-4 py-3 text-left">Durasi</th>
                            <th class="px-4 py-3 text-left">Total</th>
                            <th class="px-4 py-3 text-left">Status</th>
                            <th class="px-4 py-3 text-center">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <?php foreach ($daftarSewa as $sewa): ?>
                        <?php
                            // Hitung tanggal selesai sewa
                            $tglMasuk   = new DateTime($sewa['tanggal_masuk']);
                            $tglSelesai = clone $tglMasuk;
                            $tglSelesai->modify('+' . (int)$sewa['durasi_bulan'] . ' months');
                            $selesaiStr = $tglSelesai->format('d/m/Y');

                            // Cek apakah sewa sudah kadaluarsa
                            $sudahKadaluarsa = $tglSelesai < new DateTime();
                        ?>
                        <tr class="hover:bg-slate-50 transition-colors <?= $sudahKadaluarsa ? 'opacity-60' : '' ?>">
                            <td class="px-4 py-3">
                                <p class="font-semibold text-slate-800"><?= sanitize($sewa['nama_penghuni']) ?></p>
                                <p class="text-xs text-slate-400"><?= sanitize($sewa['no_telepon']) ?></p>
                            </td>
                            <td class="px-4 py-3">
                                <span class="bg-blue-100 text-blue-700 px-2 py-0.5 rounded font-bold">
                                    <?= sanitize($sewa['nomor_kamar']) ?>
                                </span>
                            </td>
                            <td class="px-4 py-3 text-slate-600 text-xs">
                                <p><?= date('d/m/Y', strtotime($sewa['tanggal_masuk'])) ?></p>
                                <p class="text-slate-400">s/d <?= $selesaiStr ?></p>
                            </td>
                            <td class="px-4 py-3 text-slate-600"><?= (int)$sewa['durasi_bulan'] ?> bln</td>
                            <td class="px-4 py-3 font-semibold text-slate-800"><?= formatRupiah((float)$sewa['total_bayar']) ?></td>
                            <td class="px-4 py-3">
                                <?php if ($sewa['status_bayar'] === 'Lunas'): ?>
                                <span class="bg-green-100 text-green-700 text-xs px-2 py-1 rounded-full font-medium">✓ Lunas</span>
                                <?php else: ?>
                                <span class="bg-red-100 text-red-600 text-xs px-2 py-1 rounded-full font-medium">⏳ Belum</span>
                                <?php endif; ?>
                                <?php if ($sudahKadaluarsa): ?>
                                <span class="block mt-1 bg-gray-100 text-gray-500 text-xs px-2 py-0.5 rounded-full">Kadaluarsa</span>
                                <?php endif; ?>
                            </td>
                            <td class="px-4 py-3 text-center">
                                <div class="flex items-center justify-center gap-1.5 flex-wrap">
                                    <!-- Tombol Toggle Status Bayar -->
                                    <?php if ($sewa['status_bayar'] === 'Belum Lunas'): ?>
                                    <a href="sewa.php?bayar=<?= $sewa['id'] ?>&status=Lunas"
                                       onclick="return confirm('Tandai pembayaran <?= sanitize($sewa['nama_penghuni']) ?> sebagai LUNAS?')"
                                       class="bg-green-100 hover:bg-green-200 text-green-700 px-3 py-1.5 rounded-lg text-xs font-medium transition-colors">
                                        ✓ Lunas
                                    </a>
                                    <?php else: ?>
                                    <a href="sewa.php?bayar=<?= $sewa['id'] ?>&status=Belum Lunas"
                                       onclick="return confirm('Ubah status pembayaran <?= sanitize($sewa['nama_penghuni']) ?> menjadi BELUM LUNAS?')"
                                       class="bg-amber-100 hover:bg-amber-200 text-amber-700 px-3 py-1.5 rounded-lg text-xs font-medium transition-colors">
                                        ⏳ Batal Lunas
                                    </a>
                                    <?php endif; ?>
                                    <!-- Tombol Hapus -->
                                    <a href="sewa.php?hapus=<?= $sewa['id'] ?>"
                                       onclick="return confirm('Hapus data sewa <?= sanitize($sewa['nama_penghuni']) ?>? Kamar akan dikembalikan ke status Tersedia.')"
                                       class="bg-red-100 hover:bg-red-200 text-red-600 px-3 py-1.5 rounded-lg text-xs font-medium transition-colors">
                                        🗑️
                                    </a>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?php endif; ?>
        </div>
    </div>

</div>

<!-- ===== SCRIPT: Kalkulasi Total Bayar Otomatis ===== -->
<script>
// Konstanta harga per bulan (diambil dari PHP ke JavaScript)
const HARGA_PER_BULAN = <?= HARGA_PER_BULAN ?>;

/**
 * Fungsi hitungTotal()
 * Dipanggil setiap kali input durasi berubah.
 * Menampilkan total bayar secara real-time di form.
 */
function hitungTotal(durasi) {
    durasi = parseInt(durasi) || 1;
    if (durasi < 1) durasi = 1;
    if (durasi > 24) durasi = 24;

    const total = durasi * HARGA_PER_BULAN;

    // Format angka ke format Rupiah
    const formatted = 'Rp ' + total.toLocaleString('id-ID');
    document.getElementById('totalBayarDisplay').textContent = formatted;

    // Update teks penjelasan kalkulasi
    const hargaFormatted = 'Rp ' + HARGA_PER_BULAN.toLocaleString('id-ID');
    document.getElementById('totalBayarDisplay').nextElementSibling.textContent =
        durasi + ' bulan × ' + hargaFormatted;
}
</script>

<?php require_once 'includes/footer.php'; ?>

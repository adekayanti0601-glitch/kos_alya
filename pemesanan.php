<?php
// ============================================
// pemesanan.php — Halaman Admin: Kelola Pemesanan
// Menampilkan semua pesanan dari user publik.
// Admin bisa setujui atau tolak pemesanan.
// ============================================
require_once 'config.php';
requireLogin();

$pageTitle = 'Pemesanan Masuk';
$pdo = getPDO();

$pesan = '';
$error = '';

// ============================================
// PROSES AKSI: SETUJUI atau TOLAK
// ============================================
if (isset($_GET['aksi']) && isset($_GET['id'])) {
    $aksi = $_GET['aksi'];
    $id   = (int)$_GET['id'];

    if (!in_array($aksi, ['setujui', 'tolak'])) {
        $error = 'Aksi tidak valid.';
    } else {
        // Ambil data pemesanan
        $stmtCek = $pdo->prepare("SELECT * FROM pemesanan WHERE id = ?");
        $stmtCek->execute([$id]);
        $dataPesan = $stmtCek->fetch();

        if (!$dataPesan) {
            $error = 'Data pemesanan tidak ditemukan.';
        } elseif ($dataPesan['status'] !== 'Menunggu') {
            $error = 'Pemesanan ini sudah diproses sebelumnya.';
        } else {
            try {
                $pdo->beginTransaction();

                if ($aksi === 'setujui') {
                    // 1. Cek kamar masih tersedia
                    $cekKamar = $pdo->prepare("SELECT status FROM kamar WHERE id = ?");
                    $cekKamar->execute([$dataPesan['kamar_id']]);
                    $kamarData = $cekKamar->fetch();

                    if (!$kamarData || $kamarData['status'] === 'Terisi') {
                        $pdo->rollBack();
                        $error = 'Kamar sudah tidak tersedia! Tidak bisa disetujui.';
                    } else {
                        // 2. Update status pemesanan jadi Disetujui
                        $pdo->prepare("UPDATE pemesanan SET status = 'Disetujui' WHERE id = ?")
                            ->execute([$id]);

                        // 3. Buat entri sewa otomatis
                        $totalBayar = $dataPesan['durasi_bulan'] * HARGA_PER_BULAN;
                        $pdo->prepare("
                            INSERT INTO sewa (kamar_id, nama_penghuni, no_telepon, tanggal_masuk, durasi_bulan, total_bayar, status_bayar)
                            VALUES (?, ?, ?, ?, ?, ?, 'Belum Lunas')
                        ")->execute([
                            $dataPesan['kamar_id'],
                            $dataPesan['nama_pemesan'],
                            $dataPesan['no_telepon'],
                            $dataPesan['tanggal_masuk'],
                            $dataPesan['durasi_bulan'],
                            $totalBayar,
                        ]);

                        // 4. Update status kamar jadi Terisi
                        $pdo->prepare("UPDATE kamar SET status = 'Terisi' WHERE id = ?")
                            ->execute([$dataPesan['kamar_id']]);

                        // 5. Tolak semua pemesanan lain untuk kamar yang sama
                        $pdo->prepare("
                            UPDATE pemesanan SET status = 'Ditolak'
                            WHERE kamar_id = ? AND id != ? AND status = 'Menunggu'
                        ")->execute([$dataPesan['kamar_id'], $id]);

                        $pdo->commit();
                        $pesan = "Pemesanan dari <strong>{$dataPesan['nama_pemesan']}</strong> berhasil disetujui. Data sewa otomatis dibuat.";
                    }
                } else {
                    // Tolak pemesanan
                    $pdo->prepare("UPDATE pemesanan SET status = 'Ditolak' WHERE id = ?")
                        ->execute([$id]);
                    $pdo->commit();
                    $pesan = "Pemesanan dari <strong>{$dataPesan['nama_pemesan']}</strong> telah ditolak.";
                }
            } catch (PDOException $e) {
                $pdo->rollBack();
                $error = 'Gagal memproses: ' . $e->getMessage();
            }
        }
    }
}

// ============================================
// PROSES HAPUS PEMESANAN
// ============================================
if (isset($_GET['hapus'])) {
    $hapusId = (int)$_GET['hapus'];
    $pdo->prepare("DELETE FROM pemesanan WHERE id = ?")->execute([$hapusId]);
    $pesan = 'Data pemesanan berhasil dihapus.';
}

// --- Filter status ---
$filterStatus = $_GET['status'] ?? 'semua';
$allowedStatus = ['semua', 'Menunggu', 'Disetujui', 'Ditolak'];
if (!in_array($filterStatus, $allowedStatus)) $filterStatus = 'semua';

// --- Ambil data pemesanan ---
$sql = "
    SELECT p.*, k.nomor_kamar
    FROM pemesanan p
    JOIN kamar k ON p.kamar_id = k.id
";
if ($filterStatus !== 'semua') {
    $sql .= " WHERE p.status = " . $pdo->quote($filterStatus);
}
$sql .= " ORDER BY p.created_at DESC";

$daftarPemesanan = $pdo->query($sql)->fetchAll();

// --- Hitung badge per status ---
$countMenunggu  = $pdo->query("SELECT COUNT(*) FROM pemesanan WHERE status = 'Menunggu'")->fetchColumn();
$countDisetujui = $pdo->query("SELECT COUNT(*) FROM pemesanan WHERE status = 'Disetujui'")->fetchColumn();
$countDitolak   = $pdo->query("SELECT COUNT(*) FROM pemesanan WHERE status = 'Ditolak'")->fetchColumn();

require_once 'includes/header.php';
?>

<!-- ===== PESAN FEEDBACK ===== -->
<?php if ($pesan): ?>
<div class="mb-5 p-4 bg-green-50 border border-green-200 text-green-700 rounded-xl flex items-center gap-2">
    <span>✅</span> <span><?= $pesan ?></span>
</div>
<?php endif; ?>
<?php if ($error): ?>
<div class="mb-5 p-4 bg-red-50 border border-red-200 text-red-600 rounded-xl flex items-center gap-2">
    <span>⚠️</span> <?= sanitize($error) ?>
</div>
<?php endif; ?>

<!-- ===== KARTU STATISTIK ===== -->
<div class="grid grid-cols-1 sm:grid-cols-3 gap-4 mb-6">
    <div class="bg-white rounded-xl border border-amber-200 p-4 flex items-center gap-4 shadow-sm">
        <div class="w-12 h-12 bg-amber-100 rounded-xl flex items-center justify-center text-2xl">⏳</div>
        <div>
            <p class="text-xs text-slate-500 font-medium">Menunggu Konfirmasi</p>
            <p class="text-3xl font-bold text-amber-600"><?= $countMenunggu ?></p>
        </div>
    </div>
    <div class="bg-white rounded-xl border border-green-200 p-4 flex items-center gap-4 shadow-sm">
        <div class="w-12 h-12 bg-green-100 rounded-xl flex items-center justify-center text-2xl">✅</div>
        <div>
            <p class="text-xs text-slate-500 font-medium">Disetujui</p>
            <p class="text-3xl font-bold text-green-600"><?= $countDisetujui ?></p>
        </div>
    </div>
    <div class="bg-white rounded-xl border border-red-200 p-4 flex items-center gap-4 shadow-sm">
        <div class="w-12 h-12 bg-red-100 rounded-xl flex items-center justify-center text-2xl">❌</div>
        <div>
            <p class="text-xs text-slate-500 font-medium">Ditolak</p>
            <p class="text-3xl font-bold text-red-500"><?= $countDitolak ?></p>
        </div>
    </div>
</div>

<!-- ===== TABEL PEMESANAN ===== -->
<div class="bg-white rounded-xl shadow-sm border border-slate-200 overflow-hidden">
    <div class="px-6 py-4 border-b border-slate-100 flex flex-wrap items-center justify-between gap-3">
        <h2 class="font-semibold text-slate-700">Daftar Pemesanan</h2>
        <!-- Filter Status -->
        <div class="flex gap-2 text-sm flex-wrap">
            <?php
            $filters = [
                'semua'     => ['label' => 'Semua', 'color' => 'bg-slate-100 text-slate-700'],
                'Menunggu'  => ['label' => "⏳ Menunggu ($countMenunggu)", 'color' => 'bg-amber-100 text-amber-700'],
                'Disetujui' => ['label' => "✅ Disetujui ($countDisetujui)", 'color' => 'bg-green-100 text-green-700'],
                'Ditolak'   => ['label' => "❌ Ditolak ($countDitolak)", 'color' => 'bg-red-100 text-red-600'],
            ];
            foreach ($filters as $val => $f):
                $active = $filterStatus === $val ? 'ring-2 ring-blue-400 font-semibold' : 'hover:opacity-80';
            ?>
            <a href="pemesanan.php?status=<?= urlencode($val) ?>"
               class="px-3 py-1.5 rounded-lg transition <?= $f['color'] ?> <?= $active ?>">
                <?= $f['label'] ?>
            </a>
            <?php endforeach; ?>
        </div>
    </div>

    <?php if (empty($daftarPemesanan)): ?>
    <div class="py-14 text-center text-slate-400">
        <p class="text-5xl mb-3">📭</p>
        <p class="font-medium">Belum ada pemesanan<?= $filterStatus !== 'semua' ? ' dengan status ini' : '' ?>.</p>
    </div>
    <?php else: ?>
    <div class="overflow-x-auto">
        <table class="w-full text-sm">
            <thead class="bg-slate-50 text-slate-600 font-semibold">
                <tr>
                    <th class="px-4 py-3 text-left">Pemesan</th>
                    <th class="px-4 py-3 text-left">Kamar</th>
                    <th class="px-4 py-3 text-left">Rencana Masuk</th>
                    <th class="px-4 py-3 text-left">Durasi</th>
                    <th class="px-4 py-3 text-left">Estimasi</th>
                    <th class="px-4 py-3 text-left">Status</th>
                    <th class="px-4 py-3 text-center">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                <?php foreach ($daftarPemesanan as $p): ?>
                <tr class="hover:bg-slate-50 transition-colors">
                    <td class="px-4 py-3">
                        <p class="font-semibold text-slate-800"><?= sanitize($p['nama_pemesan']) ?></p>
                        <p class="text-xs text-slate-400"><?= sanitize($p['no_telepon']) ?></p>
                        <?php if (!empty($p['email'])): ?>
                        <p class="text-xs text-blue-400"><?= sanitize($p['email']) ?></p>
                        <?php endif; ?>
                        <?php if (!empty($p['pesan'])): ?>
                        <p class="text-xs text-slate-400 italic mt-0.5 max-w-[180px] truncate" title="<?= sanitize($p['pesan']) ?>">
                            💬 <?= sanitize($p['pesan']) ?>
                        </p>
                        <?php endif; ?>
                    </td>
                    <td class="px-4 py-3">
                        <span class="bg-blue-100 text-blue-700 px-2 py-0.5 rounded font-bold">
                            <?= sanitize($p['nomor_kamar']) ?>
                        </span>
                    </td>
                    <td class="px-4 py-3 text-slate-600 text-xs">
                        <?= date('d/m/Y', strtotime($p['tanggal_masuk'])) ?>
                        <p class="text-slate-400">dipesan: <?= date('d/m/Y H:i', strtotime($p['created_at'])) ?></p>
                    </td>
                    <td class="px-4 py-3 text-slate-600"><?= (int)$p['durasi_bulan'] ?> bln</td>
                    <td class="px-4 py-3 font-semibold text-slate-700">
                        <?= formatRupiah((float)($p['durasi_bulan'] * HARGA_PER_BULAN)) ?>
                    </td>
                    <td class="px-4 py-3">
                        <?php if ($p['status'] === 'Menunggu'): ?>
                        <span class="inline-flex items-center gap-1 bg-amber-100 text-amber-700 text-xs px-2.5 py-1 rounded-full font-medium">⏳ Menunggu</span>
                        <?php elseif ($p['status'] === 'Disetujui'): ?>
                        <span class="inline-flex items-center gap-1 bg-green-100 text-green-700 text-xs px-2.5 py-1 rounded-full font-medium">✅ Disetujui</span>
                        <?php else: ?>
                        <span class="inline-flex items-center gap-1 bg-red-100 text-red-600 text-xs px-2.5 py-1 rounded-full font-medium">❌ Ditolak</span>
                        <?php endif; ?>
                    </td>
                    <td class="px-4 py-3">
                        <div class="flex items-center justify-center gap-1.5 flex-wrap">
                            <?php if ($p['status'] === 'Menunggu'): ?>
                            <!-- Tombol Setujui -->
                            <a href="pemesanan.php?aksi=setujui&id=<?= $p['id'] ?>"
                               onclick="return confirm('Setujui pemesanan dari <?= sanitize($p['nama_pemesan']) ?>?\nData sewa akan dibuat otomatis.')"
                               class="bg-green-100 hover:bg-green-200 text-green-700 px-3 py-1.5 rounded-lg text-xs font-medium transition-colors">
                                ✅ Setujui
                            </a>
                            <!-- Tombol Tolak -->
                            <a href="pemesanan.php?aksi=tolak&id=<?= $p['id'] ?>"
                               onclick="return confirm('Tolak pemesanan dari <?= sanitize($p['nama_pemesan']) ?>?')"
                               class="bg-red-100 hover:bg-red-200 text-red-600 px-3 py-1.5 rounded-lg text-xs font-medium transition-colors">
                                ❌ Tolak
                            </a>
                            <?php endif; ?>
                            <!-- Tombol Hapus -->
                            <a href="pemesanan.php?hapus=<?= $p['id'] ?>"
                               onclick="return confirm('Hapus data pemesanan ini?')"
                               class="bg-slate-100 hover:bg-slate-200 text-slate-500 px-3 py-1.5 rounded-lg text-xs font-medium transition-colors">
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

<?php require_once 'includes/footer.php'; ?>

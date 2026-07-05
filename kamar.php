<?php
// ============================================
// kamar.php — Manajemen Data Kamar (CRUD)
// Fitur: Tambah, Edit, Hapus kamar
// ============================================
require_once 'config.php';
requireLogin();

$pageTitle = 'Data Kamar';
$pdo = getPDO();

$pesan   = '';       // Pesan sukses
$error   = '';       // Pesan error
$editData = null;    // Data kamar yang sedang diedit (null = mode tambah)

// ============================================
// PROSES AKSI (POST / GET)
// ============================================

// --- TAMBAH atau EDIT KAMAR ---
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id           = isset($_POST['id']) ? (int)$_POST['id'] : 0;
    $nomorKamar   = strtoupper(sanitize($_POST['nomor_kamar'] ?? ''));
    $status       = sanitize($_POST['status'] ?? 'Tersedia');
    $keterangan   = sanitize($_POST['keterangan'] ?? '');

    // Validasi: nomor kamar wajib diisi
    if (empty($nomorKamar)) {
        $error = 'Nomor kamar wajib diisi!';
    }
    // Validasi: status harus nilai yang valid
    elseif (!in_array($status, ['Tersedia', 'Terisi'])) {
        $error = 'Status kamar tidak valid!';
    } else {
        try {
            if ($id > 0) {
                // --- MODE EDIT ---
                // Cek apakah nomor kamar sudah dipakai kamar lain
                $cek = $pdo->prepare("SELECT id FROM kamar WHERE nomor_kamar = ? AND id != ?");
                $cek->execute([$nomorKamar, $id]);
                if ($cek->fetch()) {
                    $error = "Nomor kamar '$nomorKamar' sudah digunakan!";
                } else {
                    $stmt = $pdo->prepare("UPDATE kamar SET nomor_kamar=?, status=?, keterangan=? WHERE id=?");
                    $stmt->execute([$nomorKamar, $status, $keterangan, $id]);
                    $pesan = "Kamar '$nomorKamar' berhasil diperbarui.";
                }
            } else {
                // --- MODE TAMBAH ---
                // Cek duplikasi nomor kamar
                $cek = $pdo->prepare("SELECT id FROM kamar WHERE nomor_kamar = ?");
                $cek->execute([$nomorKamar]);
                if ($cek->fetch()) {
                    $error = "Nomor kamar '$nomorKamar' sudah terdaftar!";
                } else {
                    $stmt = $pdo->prepare("INSERT INTO kamar (nomor_kamar, status, keterangan) VALUES (?, ?, ?)");
                    $stmt->execute([$nomorKamar, $status, $keterangan]);
                    $pesan = "Kamar '$nomorKamar' berhasil ditambahkan.";
                }
            }
        } catch (PDOException $e) {
            $error = 'Terjadi kesalahan database: ' . $e->getMessage();
        }
    }
}

// --- MUAT DATA UNTUK EDIT ---
if (isset($_GET['edit'])) {
    $editId = (int)$_GET['edit'];
    $stmtEdit = $pdo->prepare("SELECT * FROM kamar WHERE id = ?");
    $stmtEdit->execute([$editId]);
    $editData = $stmtEdit->fetch();
}

// --- HAPUS KAMAR ---
if (isset($_GET['hapus'])) {
    $hapusId = (int)$_GET['hapus'];

    // Cek apakah kamar sedang dihuni (ada data sewa aktif)
    $cekSewa = $pdo->prepare("SELECT id FROM sewa WHERE kamar_id = ?");
    $cekSewa->execute([$hapusId]);
    if ($cekSewa->fetch()) {
        $error = 'Kamar tidak bisa dihapus karena masih memiliki data sewa!';
    } else {
        $stmtHapus = $pdo->prepare("DELETE FROM kamar WHERE id = ?");
        $stmtHapus->execute([$hapusId]);
        $pesan = 'Kamar berhasil dihapus.';
    }
}

// --- AMBIL SEMUA DATA KAMAR untuk ditampilkan ---
$daftarKamar = $pdo->query("SELECT * FROM kamar ORDER BY nomor_kamar ASC")->fetchAll();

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

    <!-- ===== FORM TAMBAH / EDIT KAMAR ===== -->
    <div class="lg:col-span-1">
        <div class="bg-white rounded-xl shadow-sm border border-slate-200 overflow-hidden">
            <div class="px-6 py-4 bg-blue-600 text-white">
                <h2 class="font-semibold">
                    <?= $editData ? '✏️ Edit Kamar' : '➕ Tambah Kamar Baru' ?>
                </h2>
            </div>
            <div class="p-6">
                <form method="POST" action="kamar.php">
                    <!-- ID tersembunyi untuk mode edit -->
                    <?php if ($editData): ?>
                    <input type="hidden" name="id" value="<?= (int)$editData['id'] ?>">
                    <?php endif; ?>

                    <!-- Nomor Kamar -->
                    <div class="mb-4">
                        <label class="block text-sm font-medium text-slate-600 mb-1.5">Nomor Kamar <span class="text-red-500">*</span></label>
                        <input
                            type="text"
                            name="nomor_kamar"
                            value="<?= sanitize($editData['nomor_kamar'] ?? '') ?>"
                            placeholder="Contoh: 101, A1, B2"
                            required
                            class="w-full px-4 py-2.5 border border-slate-300 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-blue-500"
                        >
                    </div>

                    <!-- Status Kamar -->
                    <div class="mb-4">
                        <label class="block text-sm font-medium text-slate-600 mb-1.5">Status</label>
                        <select name="status"
                                class="w-full px-4 py-2.5 border border-slate-300 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 bg-white">
                            <option value="Tersedia" <?= ($editData['status'] ?? '') === 'Tersedia' ? 'selected' : '' ?>>✅ Tersedia</option>
                            <option value="Terisi"   <?= ($editData['status'] ?? '') === 'Terisi'   ? 'selected' : '' ?>>🔴 Terisi</option>
                        </select>
                    </div>

                    <!-- Keterangan (opsional) -->
                    <div class="mb-5">
                        <label class="block text-sm font-medium text-slate-600 mb-1.5">Keterangan <span class="text-slate-400 font-normal">(opsional)</span></label>
                        <textarea
                            name="keterangan"
                            rows="3"
                            placeholder="Catatan tambahan tentang kamar..."
                            class="w-full px-4 py-2.5 border border-slate-300 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 resize-none"
                        ><?= sanitize($editData['keterangan'] ?? '') ?></textarea>
                    </div>

                    <!-- Tombol Aksi -->
                    <div class="flex gap-2">
                        <button type="submit"
                                class="flex-1 bg-blue-600 hover:bg-blue-700 text-white font-semibold py-2.5 rounded-lg text-sm transition-colors">
                            <?= $editData ? '💾 Simpan Perubahan' : '➕ Tambah Kamar' ?>
                        </button>
                        <?php if ($editData): ?>
                        <a href="kamar.php"
                           class="px-4 py-2.5 bg-slate-200 hover:bg-slate-300 text-slate-700 font-semibold rounded-lg text-sm transition-colors">
                            Batal
                        </a>
                        <?php endif; ?>
                    </div>
                </form>
            </div>
        </div>

        <!-- Info Harga -->
        <div class="mt-4 bg-blue-50 border border-blue-200 rounded-xl p-4 text-sm text-blue-700">
            <p class="font-semibold mb-1">💡 Info Harga</p>
            <p>Harga sewa tetap: <strong><?= formatRupiah(HARGA_PER_BULAN) ?></strong> / bulan untuk semua kamar.</p>
        </div>
    </div>

    <!-- ===== DAFTAR KAMAR ===== -->
    <div class="lg:col-span-2">
        <div class="bg-white rounded-xl shadow-sm border border-slate-200 overflow-hidden">
            <div class="px-6 py-4 border-b border-slate-100 flex items-center justify-between">
                <h2 class="font-semibold text-slate-700">Daftar Semua Kamar
                    <span class="ml-2 text-xs bg-blue-100 text-blue-700 px-2 py-0.5 rounded-full"><?= count($daftarKamar) ?></span>
                </h2>
            </div>

            <?php if (empty($daftarKamar)): ?>
            <div class="py-12 text-center text-slate-400">
                <p class="text-4xl mb-2">🏠</p>
                <p>Belum ada data kamar. Tambahkan kamar pertama!</p>
            </div>
            <?php else: ?>
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead class="bg-slate-50 text-slate-600 font-semibold">
                        <tr>
                            <th class="px-6 py-3 text-left w-8">#</th>
                            <th class="px-6 py-3 text-left">No. Kamar</th>
                            <th class="px-6 py-3 text-left">Status</th>
                            <th class="px-6 py-3 text-left">Keterangan</th>
                            <th class="px-6 py-3 text-center">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <?php foreach ($daftarKamar as $i => $kamar): ?>
                        <tr class="hover:bg-slate-50 transition-colors">
                            <td class="px-6 py-3 text-slate-400"><?= $i + 1 ?></td>
                            <td class="px-6 py-3 font-bold text-slate-800 text-base"><?= sanitize($kamar['nomor_kamar']) ?></td>
                            <td class="px-6 py-3">
                                <?php if ($kamar['status'] === 'Tersedia'): ?>
                                <span class="inline-flex items-center gap-1 bg-green-100 text-green-700 text-xs px-2.5 py-1 rounded-full font-medium">
                                    <span class="w-1.5 h-1.5 bg-green-500 rounded-full"></span> Tersedia
                                </span>
                                <?php else: ?>
                                <span class="inline-flex items-center gap-1 bg-red-100 text-red-600 text-xs px-2.5 py-1 rounded-full font-medium">
                                    <span class="w-1.5 h-1.5 bg-red-500 rounded-full"></span> Terisi
                                </span>
                                <?php endif; ?>
                            </td>
                            <td class="px-6 py-3 text-slate-500 text-xs"><?= sanitize($kamar['keterangan'] ?: '—') ?></td>
                            <td class="px-6 py-3 text-center">
                                <div class="flex items-center justify-center gap-2">
                                    <!-- Tombol Edit -->
                                    <a href="kamar.php?edit=<?= $kamar['id'] ?>"
                                       class="bg-amber-100 hover:bg-amber-200 text-amber-700 px-3 py-1.5 rounded-lg text-xs font-medium transition-colors">
                                        ✏️ Edit
                                    </a>
                                    <!-- Tombol Hapus (dengan konfirmasi JS) -->
                                    <a href="kamar.php?hapus=<?= $kamar['id'] ?>"
                                       onclick="return confirm('Hapus kamar <?= sanitize($kamar['nomor_kamar']) ?>? Data yang terkait sewa tidak bisa dihapus.')"
                                       class="bg-red-100 hover:bg-red-200 text-red-600 px-3 py-1.5 rounded-lg text-xs font-medium transition-colors">
                                        🗑️ Hapus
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

<?php require_once 'includes/footer.php'; ?>

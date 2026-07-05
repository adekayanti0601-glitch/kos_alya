<?php
// ============================================
// login.php — Halaman autentikasi admin
// ============================================
require_once 'config.php';

// Jika sudah login, langsung arahkan ke dashboard
if (!empty($_SESSION['user_id'])) {
    header('Location: index.php');
    exit;
}

$error = ''; // Variabel untuk menampung pesan error

// --- Proses Form Login (POST) ---
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = sanitize($_POST['username'] ?? '');
    $password = $_POST['password'] ?? ''; // Password tidak di-sanitize sebelum verifikasi

    // Validasi input tidak boleh kosong
    if (empty($username) || empty($password)) {
        $error = 'Username dan password wajib diisi.';
    } else {
        $pdo = getPDO();

        // Cari user berdasarkan username menggunakan prepared statement (cegah SQL Injection)
        $stmt = $pdo->prepare("SELECT id, username, password, nama_lengkap FROM users WHERE username = ?");
        $stmt->execute([$username]);
        $user = $stmt->fetch();

        // Verifikasi password dengan password_verify() (aman untuk bcrypt hash)
        if ($user && password_verify($password, $user['password'])) {
            // Login berhasil: simpan data user ke session
            $_SESSION['user_id']      = $user['id'];
            $_SESSION['username']     = $user['username'];
            $_SESSION['nama_lengkap'] = $user['nama_lengkap'];

            // Regenerasi session ID untuk mencegah Session Fixation Attack
            session_regenerate_id(true);

            header('Location: index.php');
            exit;
        } else {
            $error = 'Username atau password salah.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login — <?= APP_NAME ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="min-h-screen bg-gradient-to-br from-blue-900 via-blue-800 to-blue-600 flex items-center justify-center p-4">

    <div class="w-full max-w-sm">
        <!-- Card Login -->
        <div class="bg-white rounded-2xl shadow-2xl overflow-hidden">
            <!-- Header Card -->
            <div class="bg-blue-700 px-8 py-7 text-center">
                <div class="w-16 h-16 bg-white rounded-2xl flex items-center justify-center mx-auto mb-3 shadow-lg">
                    <span class="text-3xl font-black text-blue-700">K</span>
                </div>
                <h1 class="text-xl font-bold text-white"><?= APP_NAME ?></h1>
                <p class="text-blue-200 text-sm mt-1">Sistem Manajemen Kos</p>
            </div>

            <!-- Body Card -->
            <div class="px-8 py-7">
                <h2 class="text-lg font-semibold text-slate-700 mb-5">Masuk ke Akun Anda</h2>

                <!-- Pesan Error -->
                <?php if ($error): ?>
                <div class="mb-4 p-3 bg-red-50 border border-red-200 text-red-600 text-sm rounded-lg flex items-center gap-2">
                    <span>⚠️</span> <?= sanitize($error) ?>
                </div>
                <?php endif; ?>

                <!-- Form Login -->
                <form method="POST" action="login.php" novalidate>
                    <div class="mb-4">
                        <label for="username" class="block text-sm font-medium text-slate-600 mb-1.5">Username</label>
                        <input
                            type="text"
                            id="username"
                            name="username"
                            value="<?= sanitize($_POST['username'] ?? '') ?>"
                            placeholder="Masukkan username"
                            required
                            class="w-full px-4 py-2.5 border border-slate-300 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent transition"
                        >
                    </div>

                    <div class="mb-6">
                        <label for="password" class="block text-sm font-medium text-slate-600 mb-1.5">Password</label>
                        <input
                            type="password"
                            id="password"
                            name="password"
                            placeholder="Masukkan password"
                            required
                            class="w-full px-4 py-2.5 border border-slate-300 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent transition"
                        >
                    </div>

                    <button
                        type="submit"
                        class="w-full bg-blue-600 hover:bg-blue-700 text-white font-semibold py-2.5 rounded-lg transition-colors text-sm">
                        🔐 Masuk
                    </button>
                </form>

                <p class="text-center text-xs text-slate-400 mt-5">
                    Default: <strong>admin</strong> / <strong>admin123</strong>
                </p>
            </div>
        </div>
    </div>

</body>
</html>

<?php
require_once __DIR__ . '/../config/koneksi.php';
if (isLogin()) {
    redirect('../dashboard/');
}

$csrfToken = generateCSRFToken();
$namaWebsiteLogin = getPengaturan($conn, 'nama_website') ?: 'Buper Jepara';
$logoLogin = getPengaturan($conn, 'logo');
$q = mysqli_query($conn, "SELECT * FROM profil WHERE id = 1");
$profil = mysqli_fetch_assoc($q);
$bgFoto = !empty($profil['foto']) ? '../' . $profil['foto'] : '';

?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e(getPengaturan($conn, 'nama_website') ?: 'Buper Jepara') ?> | Login</title>
    <?php if (!empty($logoLogin)): ?>
    <link rel="icon" href="../<?= e($logoLogin) ?>">
    <?php endif; ?>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:ital,wght@0,200..800;1,200..800&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Plus Jakarta Sans', sans-serif; }
        .card-glass {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
        }
    </style>
</head>
<body class="h-screen overflow-hidden flex flex-col bg-brown-800 relative">
    <?php if (!empty($bgFoto)): ?>
    <div class="fixed inset-0">
        <img src="<?= e($bgFoto) ?>" alt="" class="w-full h-full object-cover">
        <div class="absolute inset-0 bg-gradient-to-r from-brown-900/80 to-brown-800/70"></div>
    </div>
    <?php endif; ?>
    <div class="relative z-10 flex-1 flex items-center justify-center px-4">
        <div class="w-full max-w-md">
            <div class="text-center mb-8 bg-black/50 rounded-xl px-6 py-4 backdrop-blur-sm">
                <h1 class="text-3xl font-bold text-white tracking-wide"><?= e($namaWebsiteLogin) ?></h1>
                <p class="text-emerald-200 text-sm mt-1">Sistem Reservasi Bumi Perkemahan</p>
            </div>
            <div class="card-glass rounded-2xl shadow-2xl p-8">
                <h2 class="text-lg font-semibold text-gray-800 mb-6 text-center">Masukkan Username dan Password</h2>
                <form id="loginForm" method="post" action="proses_login.php" autocomplete="off">
                    <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                    <div class="mb-5">
                        <label for="username" class="block text-sm font-medium text-gray-700 mb-1">Username</label>
                        <input type="text" id="username" name="username" required
                               class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500 outline-none transition"
                               placeholder="Masukkan username">
                    </div>
                    <div class="mb-6">
                        <label for="password" class="block text-sm font-medium text-gray-700 mb-1">Password</label>
                        <div class="relative">
                            <input type="password" id="password" name="password" required
                                   class="w-full px-4 py-3 pr-12 border border-gray-300 rounded-lg focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500 outline-none transition"
                                   placeholder="Masukkan password">
                            <button type="button" id="togglePassword" onclick="togglePasswordVisibility()"
                                    class="absolute inset-y-0 right-0 flex items-center px-4 text-gray-400 hover:text-gray-600 transition"
                                    aria-label="Tampilkan password" tabindex="-1">
                                <svg id="eyeIcon" xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 010-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178z"/>
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                                </svg>
                                <svg id="eyeOffIcon" xmlns="http://www.w3.org/2000/svg" class="hidden h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M3.98 8.223A10.477 10.477 0 001.934 12C3.226 16.338 7.244 19.5 12 19.5c.993 0 1.953-.138 2.863-.395M6.228 6.228A10.45 10.45 0 0112 4.5c4.756 0 8.773 3.162 10.065 7.498a10.523 10.523 0 01-4.293 5.774M6.228 6.228L3 3m3.228 3.228l3.65 3.65m7.894 7.894L21 21m-3.228-3.228l-3.65-3.65m0 0a3 3 0 10-4.243-4.243m4.242 4.242L9.88 9.88"/>
                                </svg>
                            </button>
                        </div>
                    </div>
                    <button type="submit"
                            class="w-full py-3 px-4 bg-purple-700 text-white font-semibold rounded-lg hover:bg-purple-600 transition duration-200 shadow-lg">
                        Masuk
                    </button>
                </form>
            </div>
        </div>
    </div>
    <footer class="relative z-10 bg-brown-800/80 backdrop-blur-sm text-white py-2 text-center text-sm text-brown-300">
        &copy; <?= date('Y') ?> <?= e($profil['nama_buper'] ?? 'Buper Jepara') ?>. All rights reserved.
    </footer>
    <script>
        <?php if (isset($_GET['expired'])): ?>
        Swal.fire({
            icon: 'info',
            title: 'Sesi Berakhir',
            text: 'Sesi Anda telah berakhir karena tidak ada aktivitas selama 2 jam. Silakan login kembali.',
            confirmButtonColor: '#6B21A8'
        });
        <?php endif; ?>
        function togglePasswordVisibility() {
            const input = document.getElementById('password');
            const btn = document.getElementById('togglePassword');
            const show = input.type === 'password';
            input.type = show ? 'text' : 'password';
            document.getElementById('eyeIcon').classList.toggle('hidden', show);
            document.getElementById('eyeOffIcon').classList.toggle('hidden', !show);
            btn.setAttribute('aria-label', show ? 'Sembunyikan password' : 'Tampilkan password');
        }
        document.getElementById('loginForm').addEventListener('submit', function(e) {
            e.preventDefault();
            const form = this;
            const btn = form.querySelector('button[type="submit"]');
            const origText = btn.textContent;
            btn.disabled = true;
            btn.textContent = 'Memproses...';

            const formData = new FormData(form);

            fetch('proses_login.php', {
                method: 'POST',
                body: new URLSearchParams(formData),
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' }
            })
            .then(res => {
                if (!res.ok) throw new Error('Network error');
                return res.json();
            })
            .then(data => {
                if (data.success) {
                    Swal.fire({
                        icon: 'success',
                        title: 'Berhasil!',
                        text: data.message,
                        timer: 1500,
                        showConfirmButton: false
                    }).then(() => {
                        window.location.href = data.redirect || '../dashboard/';
                    });
                } else {
                    Swal.fire({
                        icon: 'error',
                        title: 'Gagal',
                        text: data.message,
                        confirmButtonColor: '#6B21A8'
                    });
                    btn.disabled = false;
                    btn.textContent = origText;
                }
            })
            .catch(err => {
                Swal.fire({
                    icon: 'error',
                    title: 'Error',
                    text: 'Terjadi kesalahan koneksi.',
                    confirmButtonColor: '#6B21A8'
                });
                btn.disabled = false;
                btn.textContent = origText;
            });
        });
    </script>
</body>
</html>


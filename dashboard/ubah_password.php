<?php
require_once __DIR__ . '/../config/koneksi.php';
if (!isLogin()) redirect('../auth/login.php');

$title = "Ubah Password";
include __DIR__ . '/header.php';
include __DIR__ . '/sidebar.php';
?>

<main class="flex-1 p-6 bg-gray-100">
    <div class="max-w-xl">
        <div class="mb-6">
            <h1 class="text-2xl font-semibold text-gray-800">Ubah Password</h1>
            <p class="text-sm text-gray-500">Gunakan password yang kuat dan tidak dipakai di layanan lain.</p>
        </div>

        <div class="bg-white rounded-lg shadow p-6 border border-gray-200">
            <form id="ubahPasswordForm">
                <input type="hidden" name="csrf_token" value="<?= e(generateCSRFToken()) ?>">
                <div class="mb-4">
                    <label class="block text-sm font-medium text-gray-700 mb-1">Password Saat Ini</label>
                    <input type="password" name="current_password" autocomplete="current-password" required class="w-full border border-gray-300 rounded-lg px-3 py-2 focus:ring-2 focus:ring-purple-500 focus:border-purple-500 outline-none">
                </div>
                <div class="mb-4">
                    <label class="block text-sm font-medium text-gray-700 mb-1">Password Baru</label>
                    <input type="password" name="new_password" minlength="8" autocomplete="new-password" required class="w-full border border-gray-300 rounded-lg px-3 py-2 focus:ring-2 focus:ring-purple-500 focus:border-purple-500 outline-none">
                    <p class="text-xs text-gray-400 mt-1">Minimal 8 karakter.</p>
                </div>
                <div class="mb-6">
                    <label class="block text-sm font-medium text-gray-700 mb-1">Konfirmasi Password Baru</label>
                    <input type="password" name="confirm_password" minlength="8" autocomplete="new-password" required class="w-full border border-gray-300 rounded-lg px-3 py-2 focus:ring-2 focus:ring-purple-500 focus:border-purple-500 outline-none">
                </div>
                <button type="submit" class="bg-emerald-600 text-white px-4 py-2 rounded-lg shadow hover:bg-emerald-700 transition-colors">Simpan Password</button>
            </form>
        </div>
    </div>
</main>

<script>
document.getElementById('ubahPasswordForm').addEventListener('submit', function (e) {
    e.preventDefault();
    const formData = new FormData(this);
    fetch('../proses/ubah_password.php', { method: 'POST', body: formData })
        .then(res => res.json())
        .then(data => {
            if (data.success) {
                Swal.fire({ icon: 'success', title: 'Berhasil!', text: data.message, confirmButtonColor: '#047857' })
                    .then(() => { location.href = 'index.php'; });
            } else {
                Swal.fire({ icon: 'error', title: 'Gagal', text: data.message, confirmButtonColor: '#047857' });
            }
        })
        .catch(() => Swal.fire({ icon: 'error', title: 'Error', text: 'Terjadi kesalahan koneksi.', confirmButtonColor: '#047857' }));
});
</script>

<?php include __DIR__ . '/footer.php'; ?>

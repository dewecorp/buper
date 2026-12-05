<?php
require_once __DIR__ . '/../config/koneksi.php';
cekSessionTimeout();
if (!isLogin()) jsonResponse(false, 'Silakan login terlebih dahulu.');
if ($_SERVER['REQUEST_METHOD'] !== 'POST') jsonResponse(false, 'Metode tidak diizinkan.');
requireCSRF();

$current = (string) ($_POST['current_password'] ?? '');
$new     = (string) ($_POST['new_password'] ?? '');
$confirm = (string) ($_POST['confirm_password'] ?? '');

if ($current === '' || $new === '' || $confirm === '') {
    jsonResponse(false, 'Semua kolom password wajib diisi.');
}
if (strlen($new) < 8) {
    jsonResponse(false, 'Password baru minimal 8 karakter.');
}
if ($new !== $confirm) {
    jsonResponse(false, 'Konfirmasi password tidak cocok.');
}
if ($new === $current) {
    jsonResponse(false, 'Password baru harus berbeda dari password lama.');
}

$id = (int) ($_SESSION['user_id'] ?? 0);
$stmt = mysqli_prepare($conn, "SELECT password FROM users WHERE id = ? LIMIT 1");
if (!$stmt) jsonResponse(false, 'Terjadi kesalahan sistem.');
mysqli_stmt_bind_param($stmt, 'i', $id);
mysqli_stmt_execute($stmt);
$row = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
mysqli_stmt_close($stmt);

if (!$row || !password_verify($current, $row['password'])) {
    jsonResponse(false, 'Password saat ini salah.');
}

$hash = password_hash($new, PASSWORD_DEFAULT);
$stmt = mysqli_prepare($conn, "UPDATE users SET password = ? WHERE id = ?");
if (!$stmt) jsonResponse(false, 'Terjadi kesalahan sistem.');
mysqli_stmt_bind_param($stmt, 'si', $hash, $id);
if (!mysqli_stmt_execute($stmt)) {
    error_log('ubah_password failed: ' . mysqli_stmt_error($stmt));
    mysqli_stmt_close($stmt);
    jsonResponse(false, 'Terjadi kesalahan sistem.');
}
mysqli_stmt_close($stmt);

unset($_SESSION['password_is_default']);
catatAktivitas($conn, 'Mengubah password akun sendiri', 'edit');
jsonResponse(true, 'Password berhasil diubah.');

<?php
require_once __DIR__ . '/../config/koneksi.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(false, 'Metode request tidak diizinkan.');
}

$csrfToken = $_POST['csrf_token'] ?? '';
$username  = trim((string) ($_POST['username'] ?? ''));
$password  = (string) ($_POST['password'] ?? '');

if (!verifyCSRFToken($csrfToken)) {
    jsonResponse(false, 'Token tidak valid. Refresh halaman.');
}
if ($username === '' || $password === '') {
    jsonResponse(false, 'Username dan password harus diisi.');
}
if (strlen($username) > 100 || strlen($password) > 255) {
    jsonResponse(false, 'Username atau password salah.');
}

// Rate limit berbasis IP + username, disimpan di DB (tidak bisa direset dengan hapus cookie).
$rateKey = 'login:' . clientIp() . ':' . strtolower($username);
$limit = rateLimitHit($conn, $rateKey, 5, 900);
if (!$limit['allowed']) {
    $menit = max(1, (int) ceil($limit['retry'] / 60));
    jsonResponse(false, "Terlalu banyak percobaan. Coba lagi dalam $menit menit.");
}

$query = "SELECT id, username, password, nama_lengkap, role, foto FROM users WHERE username = ? LIMIT 1";
$stmt  = mysqli_prepare($conn, $query);
if (!$stmt) jsonResponse(false, 'Terjadi kesalahan sistem.');
mysqli_stmt_bind_param($stmt, 's', $username);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$user   = mysqli_fetch_assoc($result);
mysqli_stmt_close($stmt);

if (!$user || !password_verify($password, $user['password'])) {
    // Pesan generik: jangan membocorkan username valid/tidak.
    jsonResponse(false, 'Username atau password salah.');
}

rateLimitClear($conn, $rateKey);

// Cegah session fixation: ID sesi baru pasca-login
session_regenerate_id(true);

$_SESSION['user_id']      = $user['id'];
$_SESSION['username']     = $user['username'];
$_SESSION['nama_lengkap'] = $user['nama_lengkap'];
$_SESSION['role']         = $user['role'];
$_SESSION['foto']         = $user['foto'] ?? '';
$_SESSION['login_at']     = time();

// Tandai jika masih memakai password default bawaan (harus segera diubah).
$defaultPasswords = ['admin' => 'admin123', 'pengelola' => 'pengelola123'];
$_SESSION['password_is_default'] = isset($defaultPasswords[$user['username']])
    && password_verify($defaultPasswords[$user['username']], $user['password']);

catatAktivitas($conn, "{$user['nama_lengkap']} login ke sistem.", 'login');

jsonResponse(true, 'Login berhasil.', ['redirect' => '../dashboard/']);

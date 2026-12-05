<?php
// Jangan tampilkan error PHP ke pengunjung; cukup catat ke log server.
ini_set('display_errors', '0');
ini_set('log_errors', '1');
error_reporting(E_ALL);

// Hardening cookie session: HttpOnly + SameSite=Lax (+ Secure bila HTTPS)
$isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
    || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
ini_set('session.use_strict_mode', '1');
session_set_cookie_params([
    'lifetime' => 0,
    'path' => '/',
    'httponly' => true,
    'secure' => $isHttps,
    'samesite' => 'Lax',
]);
session_start();
require_once __DIR__ . '/functions.php';

// Kredensial bisa diatur lewat environment variable di hosting.
// Fallback ke nilai lokal (jangan pakai root tanpa password di server produksi).
$host = getenv('DB_HOST') ?: "localhost";
$user = getenv('DB_USER') ?: "root";
$pass = getenv('DB_PASS') !== false ? getenv('DB_PASS') : "";
$db   = getenv('DB_NAME') ?: "buper_jepara";

mysqli_report(MYSQLI_REPORT_OFF);
$conn = @mysqli_connect($host, $user, $pass, $db);
if (!$conn) {
    http_response_code(500);
    die(json_encode(['status' => 'error', 'message' => 'Koneksi database gagal']));
}
mysqli_set_charset($conn, "utf8mb4");
mysqli_query($conn, "SET time_zone = '+07:00'");
date_default_timezone_set('Asia/Jakarta');

// Catat trafik halaman publik (fungsi internal menjaga agar dashboard/aset diabaikan).
catatPengunjung($conn);
?>

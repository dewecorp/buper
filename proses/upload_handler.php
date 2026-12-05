<?php
require_once __DIR__ . '/../config/koneksi.php';
cekSessionTimeout();
if (!isLogin()) jsonResponse(false, 'Sesi habis.');
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !isset($_FILES['file'])) {
    jsonResponse(false, 'Tidak ada file.');
}
requireCSRF();

$err = validateImage($_FILES['file']);
if ($err) jsonResponse(false, $err);

// Jangan pernah memakai folder dari klien sebagai path. Gunakan allowlist tetap.
$folder = $_POST['folder'] ?? 'general';
$allowedFolders = ['general', 'profil', 'pengelola', 'fasilitas', 'logo'];
if (!in_array($folder, $allowedFolders, true)) {
    $folder = 'general';
}

$path = saveUploadedImage($_FILES['file'], $folder);
if ($path) {
    jsonResponse(true, 'Upload berhasil.', ['path' => $path, 'url' => '../' . $path]);
} else {
    jsonResponse(false, 'Gagal menyimpan file.');
}

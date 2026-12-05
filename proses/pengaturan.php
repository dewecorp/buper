<?php
require_once __DIR__ . '/../config/koneksi.php';
cekSessionTimeout();
if (!isLogin()) redirect('../auth/login.php');
if (!isAdmin()) jsonResponse(false, 'Hanya admin yang dapat mengubah pengaturan.');
if ($_SERVER['REQUEST_METHOD'] !== 'POST') jsonResponse(false, 'Metode tidak diizinkan.');
requireCSRF();

$action = $_POST['action'] ?? '';

if ($action === 'edit') {
    $logoFields = [
        'logo_file'       => 'logo',
        'logo_pramuka_file' => 'logo_pramuka',
        'logo_wosm_file'    => 'logo_wosm',
    ];
    foreach ($logoFields as $inputName => $dbName) {
        if (!empty($_FILES[$inputName]['name']) && $_FILES[$inputName]['error'] === UPLOAD_ERR_OK) {
            $error = validateImage($_FILES[$inputName], 2 * 1024 * 1024);
            if ($error) jsonResponse(false, $error);
            $path = saveUploadedImage($_FILES[$inputName], $dbName);
            if ($path) {
                $stmt = mysqli_prepare($conn, "UPDATE pengaturan SET nilai=? WHERE nama_pengaturan=?");
                mysqli_stmt_bind_param($stmt, 'ss', $path, $dbName);
                mysqli_stmt_execute($stmt);
                mysqli_stmt_close($stmt);
            }
        }
    }

    $settings = $_POST['settings'] ?? [];
    if (empty($settings)) {
        catatAktivitas($conn, "Memperbarui pengaturan", "edit");
        jsonResponse(true, 'Logo berhasil diperbarui.');
    }

    // Hanya boleh memperbarui key pengaturan yang memang sudah ada (cegah mass-assignment).
    $allowedKeys = [];
    $qKeys = mysqli_query($conn, "SELECT nama_pengaturan FROM pengaturan");
    while ($qKeys && $rk = mysqli_fetch_assoc($qKeys)) {
        $allowedKeys[$rk['nama_pengaturan']] = true;
    }
    // Tambahan: teks halaman izin yang boleh diedit via form pengaturan.
    foreach (['izin_judul', 'izin_subjudul', 'izin_informasi'] as $izinKey) {
        $allowedKeys[$izinKey] = true;
    }

    $success = 0;
    foreach ($settings as $key => $value) {
        $nama = trim((string) $key);
        if (!isset($allowedKeys[$nama])) continue;
        $nilai = is_array($value) ? '' : trim((string) $value);
        if (strlen($nilai) > 5000) continue;
        // Jangan timpa API key hanya karena field dikosongkan.
        if ($nama === 'wa_api_key' && $nilai === '') continue;
        $stmt = mysqli_prepare($conn, "INSERT INTO pengaturan (nama_pengaturan, nilai) VALUES (?, ?) ON DUPLICATE KEY UPDATE nilai=VALUES(nilai)");
        if ($stmt) {
            mysqli_stmt_bind_param($stmt, 'ss', $nama, $nilai);
            if (mysqli_stmt_execute($stmt) && mysqli_affected_rows($conn) > 0) {
                $success++;
            }
            mysqli_stmt_close($stmt);
        }
    }

    if ($success > 0) {
        catatAktivitas($conn, "Memperbarui pengaturan", "edit");
        jsonResponse(true, "$success pengaturan berhasil diperbarui.");
    } else {
        catatAktivitas($conn, "Memperbarui pengaturan", "edit");
        jsonResponse(true, 'Pengaturan tersimpan.');
    }
} else {
    jsonResponse(false, 'Aksi tidak dikenal.');
}

<?php
require_once __DIR__ . '/../config/koneksi.php';
cekSessionTimeout();
if (!isLogin()) redirect('../auth/login.php');
if (!isAdmin() && !isPengelola()) jsonResponse(false, 'Akses ditolak.');
if ($_SERVER['REQUEST_METHOD'] !== 'POST') jsonResponse(false, 'Metode tidak diizinkan.');
requireCSRF();

$action = $_POST['action'] ?? '';

if ($action === 'add') {
    $nama    = mysqli_real_escape_string($conn, trim($_POST['nama'] ?? ''));
    $jabatan = mysqli_real_escape_string($conn, trim($_POST['jabatan'] ?? ''));
    $urutan  = (int) ($_POST['urutan'] ?? 0);
    $status  = mysqli_real_escape_string($conn, trim($_POST['status'] ?? 'aktif'));
    $foto    = '';

    if (empty($nama) || empty($jabatan)) jsonResponse(false, 'Nama dan jabatan harus diisi.');

    if (isset($_FILES['foto']) && $_FILES['foto']['error'] === UPLOAD_ERR_OK) {
        $err = validateImage($_FILES['foto']);
        if ($err) jsonResponse(false, $err);
        $foto = saveUploadedImage($_FILES['foto'], 'pengelola');
        if (!$foto) jsonResponse(false, 'Gagal menyimpan foto.');
    }

    $stmt = mysqli_prepare($conn, "INSERT INTO pengelola (nama, jabatan, foto, urutan, status) VALUES (?, ?, ?, ?, ?)");
    if (!$stmt) jsonResponse(false, 'Gagal menyiapkan query.');
    mysqli_stmt_bind_param($stmt, 'sssis', $nama, $jabatan, $foto, $urutan, $status);

    if (mysqli_stmt_execute($stmt)) {
        $insertedId = mysqli_insert_id($conn);
        mysqli_stmt_close($stmt);
        catatAktivitas($conn, "Menambahkan pengelola: {$nama}", "tambah");
        jsonResponse(true, 'Pengelola berhasil ditambahkan.', ['insert_id' => $insertedId]);
    } else {
        error_log('pengelola query failed: ' . mysqli_error($conn));
        mysqli_stmt_close($stmt);
        jsonResponse(false, 'Terjadi kesalahan sistem.');
    }
} elseif ($action === 'edit') {
    $id      = (int) ($_POST['id'] ?? 0);
    $nama    = mysqli_real_escape_string($conn, trim($_POST['nama'] ?? ''));
    $jabatan = mysqli_real_escape_string($conn, trim($_POST['jabatan'] ?? ''));
    $urutan  = (int) ($_POST['urutan'] ?? 0);
    $status  = mysqli_real_escape_string($conn, trim($_POST['status'] ?? 'aktif'));
    $foto_lama = mysqli_real_escape_string($conn, trim($_POST['foto_lama'] ?? ''));

    if ($id < 1 || empty($nama) || empty($jabatan)) jsonResponse(false, 'Data tidak lengkap.');

    $foto = $foto_lama;
    if (isset($_FILES['foto']) && $_FILES['foto']['error'] === UPLOAD_ERR_OK) {
        $err = validateImage($_FILES['foto']);
        if ($err) jsonResponse(false, $err);
        $foto = saveUploadedImage($_FILES['foto'], 'pengelola');
        if (!$foto) jsonResponse(false, 'Gagal menyimpan foto.');
        deleteUploadedFile($foto_lama);
    }

    $stmt = mysqli_prepare($conn, "UPDATE pengelola SET nama=?, jabatan=?, foto=?, urutan=?, status=? WHERE id=?");
    if (!$stmt) jsonResponse(false, 'Gagal menyiapkan query.');
    mysqli_stmt_bind_param($stmt, 'sssisi', $nama, $jabatan, $foto, $urutan, $status, $id);

    if (mysqli_stmt_execute($stmt)) {
        mysqli_stmt_close($stmt);
        catatAktivitas($conn, "Mengedit pengelola: {$nama}", "edit");
        jsonResponse(true, 'Pengelola berhasil diperbarui.');
    } else {
        error_log('pengelola query failed: ' . mysqli_error($conn));
        mysqli_stmt_close($stmt);
        jsonResponse(false, 'Terjadi kesalahan sistem.');
    }
} elseif ($action === 'delete') {
    $id = (int) ($_POST['id'] ?? 0);
    if ($id < 1) jsonResponse(false, 'ID tidak valid.');

    $q = mysqli_prepare($conn, "SELECT foto FROM pengelola WHERE id = ? LIMIT 1");
    mysqli_stmt_bind_param($q, 'i', $id);
    mysqli_stmt_execute($q);
    $res = mysqli_stmt_get_result($q);
    $row = mysqli_fetch_assoc($res);
    mysqli_stmt_close($q);

    $stmt = mysqli_prepare($conn, "DELETE FROM pengelola WHERE id = ?");
    if (!$stmt) jsonResponse(false, 'Gagal menyiapkan query.');
    mysqli_stmt_bind_param($stmt, 'i', $id);

    if (mysqli_stmt_execute($stmt)) {
        if ($row) deleteUploadedFile($row['foto'] ?? null);
        mysqli_stmt_close($stmt);
        catatAktivitas($conn, "Menghapus pengelola #{$id}", "hapus");
        jsonResponse(true, 'Pengelola berhasil dihapus.');
    } else {
        mysqli_stmt_close($stmt);
        error_log('pengelola query failed: ' . mysqli_error($conn));
        jsonResponse(false, 'Terjadi kesalahan sistem.');
    }
} elseif ($action === 'import') {
    $rowsJson = $_POST['rows'] ?? '';
    $rows = json_decode($rowsJson, true);
    if (!is_array($rows) || empty($rows)) jsonResponse(false, 'Tidak ada data yang bisa diimpor.');
    if (count($rows) > 500) jsonResponse(false, 'Maksimal 500 baris per impor.');

    $data = [];
    $invalid = [];
    foreach ($rows as $i => $r) {
        $nama    = trim((string) ($r['nama'] ?? ''));
        $jabatan = trim((string) ($r['jabatan'] ?? ''));
        $urutan  = (int) ($r['urutan'] ?? 0);
        $status  = strtolower(trim((string) ($r['status'] ?? 'aktif')));

        if ($nama === '' || $jabatan === '') {
            $invalid[] = 'Baris ' . ($i + 2);
            continue;
        }
        if (!in_array($status, ['aktif', 'nonaktif'], true)) $status = 'aktif';

        $data[] = [$nama, $jabatan, $urutan, $status];
    }

    if (!empty($invalid)) {
        jsonResponse(false, 'Nama dan jabatan wajib diisi pada: ' . implode(', ', array_slice($invalid, 0, 10)) . (count($invalid) > 10 ? ' dan lainnya' : '') . '.');
    }
    if (empty($data)) jsonResponse(false, 'Tidak ada data valid yang bisa diimpor.');

    $stmt = mysqli_prepare($conn, "INSERT INTO pengelola (nama, jabatan, urutan, status) VALUES (?, ?, ?, ?)");
    if (!$stmt) jsonResponse(false, 'Gagal menyiapkan query.');

    mysqli_begin_transaction($conn);
    $success = 0;
    try {
        foreach ($data as $row) {
            mysqli_stmt_bind_param($stmt, 'ssis', $row[0], $row[1], $row[2], $row[3]);
            if (!mysqli_stmt_execute($stmt)) {
                throw new Exception(mysqli_stmt_error($stmt));
            }
            $success++;
        }
        mysqli_commit($conn);
        mysqli_stmt_close($stmt);
        catatAktivitas($conn, "Mengimpor {$success} data pengelola", "tambah");
        jsonResponse(true, "Berhasil mengimpor {$success} data pengelola.", ['count' => $success]);
    } catch (Exception $e) {
        mysqli_rollback($conn);
        mysqli_stmt_close($stmt);
        error_log('pengelola import failed: ' . $e->getMessage());
        jsonResponse(false, 'Impor dibatalkan. Terjadi kesalahan sistem.');
    }
} else {
    jsonResponse(false, 'Aksi tidak dikenal.');
}

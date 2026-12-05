<?php
require_once __DIR__ . '/../config/koneksi.php';
cekSessionTimeout();
header('Content-Type: application/json; charset=utf-8');

// Endpoint internal: wajib login dan hanya untuk admin/pengelola.
if (!isLogin() || !in_array($_SESSION['role'] ?? '', ['admin', 'pengelola'], true)) {
    echo json_encode(['success' => false, 'message' => 'Akses ditolak.']);
    exit;
}

$action = $_GET['action'] ?? $_POST['action'] ?? '';

if ($action === 'list') {
    mysqli_query($conn, "DELETE FROM notifikasi WHERE created_at < DATE_SUB(NOW(), INTERVAL 24 HOUR)");
    $q = mysqli_query($conn, "SELECT id, id_izin, judul, pesan, dibaca, created_at FROM notifikasi ORDER BY created_at DESC LIMIT 20");
    $list = [];
    $unread = 0;
    while ($q && $r = mysqli_fetch_assoc($q)) {
        $list[] = $r;
        if (!$r['dibaca']) $unread++;
    }
    echo json_encode(['success' => true, 'unread' => $unread, 'data' => $list], JSON_UNESCAPED_UNICODE);
    exit;
}

if ($action === 'read' || $action === 'read_all') {
    requireCSRF();

    if ($action === 'read') {
        $id = (int) ($_POST['id'] ?? 0);
        if ($id < 1) {
            echo json_encode(['success' => false, 'message' => 'ID tidak valid.']);
            exit;
        }
        $stmt = mysqli_prepare($conn, "UPDATE notifikasi SET dibaca=1 WHERE id=? AND dibaca=0");
        if ($stmt) {
            mysqli_stmt_bind_param($stmt, 'i', $id);
            mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);
        }
    } else {
        mysqli_query($conn, "UPDATE notifikasi SET dibaca=1 WHERE dibaca=0");
    }

    echo json_encode(['success' => true]);
    exit;
}

echo json_encode(['success' => false, 'message' => 'Aksi tidak valid.']);

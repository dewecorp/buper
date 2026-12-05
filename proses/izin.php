<?php
require_once __DIR__ . '/../config/koneksi.php';
cekSessionTimeout();
if ($_SERVER['REQUEST_METHOD'] !== 'POST') jsonResponse(false, 'Metode tidak diizinkan.');

$action = $_POST['action'] ?? '';
$role   = $_SESSION['role'] ?? '';

// Public actions — no login required, but CSRF token IS required
$publicActions = ['add', 'add_public', 'edit_public'];
$isPublic = in_array($action, $publicActions);

// All actions require CSRF (public pages embed csrf token in forms)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireCSRF();
}

// Protected actions require login
if (!$isPublic) {
    if (!isLogin()) jsonResponse(false, 'Silakan login terlebih dahulu.');
}

// Role checks for protected actions
if ($action === 'delete') {
    if (!in_array($role, ['pengelola', 'admin'], true)) jsonResponse(false, 'Akses ditolak.');
}
if (($action === 'edit') && !$isPublic) {
    if (!in_array($role, ['pengelola', 'admin'], true)) jsonResponse(false, 'Akses ditolak.');
}
if (in_array($action, ['approve', 'reject', 'selesai', 'change_status'], true)) {
    if (!in_array($role, ['pengelola', 'admin'], true)) jsonResponse(false, 'Akses ditolak.');
}
// Aksi massal hanya untuk admin.
if (in_array($action, ['bulk_delete', 'reset_registrasi'], true) && !isAdmin()) {
    jsonResponse(false, 'Akses ditolak.');
}

if ($action === 'add' || $action === 'add_public') {
    // Batasi spam pengajuan publik per IP (maks 10 per jam).
    $rl = rateLimitHit($conn, 'izin-add:' . clientIp(), 10, 3600);
    if (!$rl['allowed']) {
        jsonResponse(false, 'Terlalu banyak pengajuan dari jaringan ini. Coba lagi nanti.');
    }

    $nama_peminjam     = mysqli_real_escape_string($conn, trim($_POST['nama_peminjam'] ?? ''));
    $organisasi        = mysqli_real_escape_string($conn, trim($_POST['organisasi'] ?? ''));
    $telepon           = mysqli_real_escape_string($conn, trim($_POST['telepon'] ?? ''));
    $nowa              = mysqli_real_escape_string($conn, trim($_POST['nowa'] ?? ''));
    $email             = mysqli_real_escape_string($conn, trim($_POST['email'] ?? ''));
    $nama_kegiatan     = mysqli_real_escape_string($conn, trim($_POST['nama_kegiatan'] ?? ''));
    $penanggung_jawab  = mysqli_real_escape_string($conn, trim($_POST['penanggung_jawab'] ?? ''));
    $bentuk_kegiatan   = mysqli_real_escape_string($conn, trim($_POST['bentuk_kegiatan'] ?? ''));
    $tanggal_mulai     = mysqli_real_escape_string($conn, trim($_POST['tanggal_mulai'] ?? ''));
    $tanggal_selesai   = mysqli_real_escape_string($conn, trim($_POST['tanggal_selesai'] ?? ''));
    $jumlah_peserta    = (int) ($_POST['jumlah_peserta'] ?? 0);
    $jumlah_pendamping = (int) ($_POST['jumlah_pendamping'] ?? 0);
    $keperluan         = mysqli_real_escape_string($conn, trim($_POST['keperluan'] ?? ''));
    $file_surat        = '';

    if (empty($nama_peminjam) || empty($nowa) || empty($nama_kegiatan) || empty($penanggung_jawab) || empty($bentuk_kegiatan) || empty($tanggal_mulai) || empty($tanggal_selesai) || $jumlah_peserta < 1) {
        jsonResponse(false, 'Data tidak lengkap.');
    }
    if (!in_array($bentuk_kegiatan, ['perkemahan','outbond','outdoor_project','lainnya'])) {
        jsonResponse(false, 'Bentuk kegiatan tidak valid.');
    }

    if (isset($_FILES['file_surat']) && $_FILES['file_surat']['error'] === UPLOAD_ERR_OK) {
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mime = finfo_file($finfo, $_FILES['file_surat']['tmp_name']);
        finfo_close($finfo);
        if ($mime !== 'application/pdf') {
            jsonResponse(false, 'File harus berupa PDF.');
        }
        if ($_FILES['file_surat']['size'] > 2097152) {
            jsonResponse(false, 'Ukuran file maksimal 2 MB.');
        }
        $clientExt = strtolower(pathinfo($_FILES['file_surat']['name'], PATHINFO_EXTENSION));
        if ($clientExt !== 'pdf') {
            jsonResponse(false, 'File harus berformat PDF.');
        }
        // Paksa ekstensi .pdf — jangan pernah memakai ekstensi dari nama file klien.
        $name = 'surat_' . bin2hex(random_bytes(8)) . '.pdf';
        $dest = __DIR__ . '/../uploads/' . $name;
        if (move_uploaded_file($_FILES['file_surat']['tmp_name'], $dest)) {
            $file_surat = 'uploads/' . $name;
        } else {
            jsonResponse(false, 'Gagal menyimpan file.');
        }
    } else {
        jsonResponse(false, 'File surat permohonan wajib diunggah.');
    }

    $status = 'pending';
    $stmt = mysqli_prepare($conn, "INSERT INTO izin_penggunaan (nama_peminjam, organisasi, telepon, nowa, email, nama_kegiatan, penanggung_jawab, bentuk_kegiatan, tanggal_mulai, tanggal_selesai, jumlah_peserta, jumlah_pendamping, keperluan, file_surat, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
    if (!$stmt) jsonResponse(false, 'Gagal menyiapkan query.');
    mysqli_stmt_bind_param($stmt, 'ssssssssssiisss', $nama_peminjam, $organisasi, $telepon, $nowa, $email, $nama_kegiatan, $penanggung_jawab, $bentuk_kegiatan, $tanggal_mulai, $tanggal_selesai, $jumlah_peserta, $jumlah_pendamping, $keperluan, $file_surat, $status);

    if (mysqli_stmt_execute($stmt)) {
        $insertedId = mysqli_insert_id($conn);
        mysqli_stmt_close($stmt);

        $no_reg = '2011' . date('y') . date('n') . str_pad($insertedId, 3, '0', STR_PAD_LEFT);
        mysqli_query($conn, "UPDATE izin_penggunaan SET nomor_registrasi='$no_reg' WHERE id=$insertedId");
        catatAktivitas($conn, "Menambahkan izin penggunaan: {$nama_peminjam}", "tambah");

        $notifPesan = "Nama: {$nama_peminjam}\nOrganisasi: {$organisasi}\nKegiatan: {$nama_kegiatan}\nTanggal: " . formatTanggal($tanggal_mulai) . " - " . formatTanggal($tanggal_selesai) . "\nPeserta: {$jumlah_peserta} orang";
        buatNotifikasi($conn, $insertedId, "Ajuan Baru dari {$nama_peminjam}", $notifPesan);

        // Notifikasi WhatsApp ke pengelola (silent, jangan blok)
        $extra = ['insert_id' => $insertedId];
        $waTarget = getPengaturan($conn, 'wa_pengelola');
        if (!empty($waTarget)) {
            $waMsg = "📋 *Notifikasi Pengajuan Izin Penggunaan Buper*\n\n"
                . "Nama: {$nama_peminjam}\n"
                . "Organisasi: {$organisasi}\n"
                . "Kegiatan: {$nama_kegiatan}\n"
                . "Tanggal: " . formatTanggal($tanggal_mulai) . " - " . formatTanggal($tanggal_selesai) . "\n"
                . "Peserta: {$jumlah_peserta} orang\n\n"
                . "Mohon peninjauan dan pemberian izin. Terima kasih.";
            @sendWhatsAppNotification($conn, $waTarget, $waMsg);
            $phone = preg_replace('/[^0-9]/', '', $waTarget);
            if (substr($phone, 0, 1) === '0') $phone = '62' . substr($phone, 1);
            if (substr($phone, 0, 2) !== '62') $phone = '62' . $phone;
            $extra['wa_url'] = 'https://wa.me/' . $phone . '?text=' . urlencode($waMsg);
        }

        jsonResponse(true, 'Izin berhasil diajukan.', $extra);
    } else {
        error_log('izin query failed: ' . mysqli_error($conn));
        mysqli_stmt_close($stmt);
        jsonResponse(false, 'Terjadi kesalahan sistem.');
    }
} elseif ($action === 'edit') {
    $id              = (int) ($_POST['id'] ?? 0);
    $nama_peminjam   = mysqli_real_escape_string($conn, trim($_POST['nama_peminjam'] ?? ''));
    $organisasi      = mysqli_real_escape_string($conn, trim($_POST['organisasi'] ?? ''));
    $telepon         = mysqli_real_escape_string($conn, trim($_POST['telepon'] ?? ''));
    $email           = mysqli_real_escape_string($conn, trim($_POST['email'] ?? ''));
    $tanggal_mulai   = mysqli_real_escape_string($conn, trim($_POST['tanggal_mulai'] ?? ''));
    $tanggal_selesai = mysqli_real_escape_string($conn, trim($_POST['tanggal_selesai'] ?? ''));
    $jumlah_peserta  = (int) ($_POST['jumlah_peserta'] ?? 0);
    $keperluan       = mysqli_real_escape_string($conn, trim($_POST['keperluan'] ?? ''));

    if ($id < 1 || empty($nama_peminjam)) jsonResponse(false, 'Data tidak lengkap.');

    $stmt = mysqli_prepare($conn, "UPDATE izin_penggunaan SET nama_peminjam=?, organisasi=?, telepon=?, email=?, tanggal_mulai=?, tanggal_selesai=?, jumlah_peserta=?, keperluan=? WHERE id=?");
    if (!$stmt) jsonResponse(false, 'Gagal menyiapkan query.');
    mysqli_stmt_bind_param($stmt, 'ssssssisi', $nama_peminjam, $organisasi, $telepon, $email, $tanggal_mulai, $tanggal_selesai, $jumlah_peserta, $keperluan, $id);

    if (mysqli_stmt_execute($stmt)) {
        mysqli_stmt_close($stmt);
        catatAktivitas($conn, "Mengedit izin penggunaan #{$id}", "edit");
        jsonResponse(true, 'Izin berhasil diperbarui.');
    } else {
        error_log('izin query failed: ' . mysqli_error($conn));
        mysqli_stmt_close($stmt);
        jsonResponse(false, 'Terjadi kesalahan sistem.');
    }
} elseif ($action === 'edit_public') {
    $rl = rateLimitHit($conn, 'izin-edit:' . clientIp(), 20, 3600);
    if (!$rl['allowed']) {
        jsonResponse(false, 'Terlalu banyak percobaan. Coba lagi nanti.');
    }

    $id                = (int) ($_POST['id'] ?? 0);
    $nama_peminjam     = mysqli_real_escape_string($conn, trim($_POST['nama_peminjam'] ?? ''));
    $organisasi        = mysqli_real_escape_string($conn, trim($_POST['organisasi'] ?? ''));
    $telepon           = mysqli_real_escape_string($conn, trim($_POST['telepon'] ?? ''));
    $nowa              = mysqli_real_escape_string($conn, trim($_POST['nowa'] ?? ''));
    $email             = mysqli_real_escape_string($conn, trim($_POST['email'] ?? ''));
    $nama_kegiatan     = mysqli_real_escape_string($conn, trim($_POST['nama_kegiatan'] ?? ''));
    $penanggung_jawab  = mysqli_real_escape_string($conn, trim($_POST['penanggung_jawab'] ?? ''));
    $bentuk_kegiatan   = mysqli_real_escape_string($conn, trim($_POST['bentuk_kegiatan'] ?? ''));
    $tanggal_mulai     = mysqli_real_escape_string($conn, trim($_POST['tanggal_mulai'] ?? ''));
    $tanggal_selesai   = mysqli_real_escape_string($conn, trim($_POST['tanggal_selesai'] ?? ''));
    $jumlah_peserta    = (int) ($_POST['jumlah_peserta'] ?? 0);
    $jumlah_pendamping = (int) ($_POST['jumlah_pendamping'] ?? 0);
    $keperluan         = mysqli_real_escape_string($conn, trim($_POST['keperluan'] ?? ''));

    if ($id < 1 || empty($nama_peminjam) || empty($nowa) || empty($nama_kegiatan) || empty($penanggung_jawab) || empty($bentuk_kegiatan) || empty($tanggal_mulai) || empty($tanggal_selesai) || $jumlah_peserta < 1) {
        jsonResponse(false, 'Data tidak lengkap.');
    }
    if (!in_array($bentuk_kegiatan, ['perkemahan','outbond','outdoor_project','lainnya'])) {
        jsonResponse(false, 'Bentuk kegiatan tidak valid.');
    }

    // Verifikasi kepemilikan: wajib cocokkan No. WA asli pemilik ajuan.
    // Mencegah IDOR — penyerang tidak bisa ubah ajuan orang lain hanya dengan tebak id.
    $verif = trim($_POST['verifikasi_nowa'] ?? '');
    $chk = mysqli_prepare($conn, "SELECT nowa, file_surat, status FROM izin_penggunaan WHERE id = ? LIMIT 1");
    if (!$chk) jsonResponse(false, 'Gagal menyiapkan query.');
    mysqli_stmt_bind_param($chk, 'i', $id);
    mysqli_stmt_execute($chk);
    $old = mysqli_fetch_assoc(mysqli_stmt_get_result($chk));
    mysqli_stmt_close($chk);
    if (!$old) jsonResponse(false, 'Data tidak ditemukan.');
    if (($old['status'] ?? '') !== 'pending') {
        jsonResponse(false, 'Ajuan yang sudah diproses tidak dapat diubah.');
    }
    if ($verif === '' || !hash_equals((string)($old['nowa'] ?? ''), $verif)) {
        jsonResponse(false, 'Verifikasi kepemilikan gagal. No. WA tidak cocok.');
    }
    $file_surat = $old['file_surat'] ?? '';

    if (isset($_FILES['file_surat']) && $_FILES['file_surat']['error'] === UPLOAD_ERR_OK) {
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mime = finfo_file($finfo, $_FILES['file_surat']['tmp_name']);
        finfo_close($finfo);
        if ($mime !== 'application/pdf') jsonResponse(false, 'File harus berupa PDF.');
        if ($_FILES['file_surat']['size'] > 2097152) jsonResponse(false, 'Ukuran file maksimal 2 MB.');
        $clientExt = strtolower(pathinfo($_FILES['file_surat']['name'], PATHINFO_EXTENSION));
        if ($clientExt !== 'pdf') jsonResponse(false, 'File harus berformat PDF.');
        // Paksa ekstensi .pdf — jangan pernah memakai ekstensi dari nama file klien.
        $name = 'surat_' . bin2hex(random_bytes(8)) . '.pdf';
        $dest = __DIR__ . '/../uploads/' . $name;
        if (move_uploaded_file($_FILES['file_surat']['tmp_name'], $dest)) {
            deleteUploadedFile($file_surat);
            $file_surat = 'uploads/' . $name;
        } else {
            jsonResponse(false, 'Gagal menyimpan file.');
        }
    }

    $stmt = mysqli_prepare($conn, "UPDATE izin_penggunaan SET nama_peminjam=?, organisasi=?, telepon=?, nowa=?, email=?, nama_kegiatan=?, penanggung_jawab=?, bentuk_kegiatan=?, tanggal_mulai=?, tanggal_selesai=?, jumlah_peserta=?, jumlah_pendamping=?, keperluan=?, file_surat=? WHERE id=?");
    if (!$stmt) jsonResponse(false, 'Gagal menyiapkan query.');
    mysqli_stmt_bind_param($stmt, 'ssssssssssiissi', $nama_peminjam, $organisasi, $telepon, $nowa, $email, $nama_kegiatan, $penanggung_jawab, $bentuk_kegiatan, $tanggal_mulai, $tanggal_selesai, $jumlah_peserta, $jumlah_pendamping, $keperluan, $file_surat, $id);

    if (mysqli_stmt_execute($stmt)) {
        mysqli_stmt_close($stmt);
        catatAktivitas($conn, "Mengedit ajuan publik #{$id}", "edit");
        jsonResponse(true, 'Ajuan berhasil diperbarui.');
    } else {
        error_log('izin query failed: ' . mysqli_error($conn));
        mysqli_stmt_close($stmt);
        jsonResponse(false, 'Terjadi kesalahan sistem.');
    }
} elseif ($action === 'delete') {
    $id = (int) ($_POST['id'] ?? 0);
    if ($id < 1) jsonResponse(false, 'ID tidak valid.');

    $stmt = mysqli_prepare($conn, "DELETE FROM izin_penggunaan WHERE id = ?");
    if (!$stmt) jsonResponse(false, 'Gagal menyiapkan query.');
    mysqli_stmt_bind_param($stmt, 'i', $id);

    if (mysqli_stmt_execute($stmt)) {
        mysqli_stmt_close($stmt);
        catatAktivitas($conn, "Menghapus izin penggunaan #{$id}", "hapus");
        jsonResponse(true, 'Izin berhasil dihapus.');
    } else {
        mysqli_stmt_close($stmt);
        error_log('izin query failed: ' . mysqli_error($conn));
        jsonResponse(false, 'Terjadi kesalahan sistem.');
    }
} elseif ($action === 'bulk_delete') {
    $ids = json_decode($_POST['ids'] ?? '[]', true);
    if (!is_array($ids) || empty($ids)) jsonResponse(false, 'Tidak ada data yang dipilih.');

    $ids = array_map('intval', $ids);
    $ids = array_filter($ids, fn($v) => $v > 0);
    if (empty($ids)) jsonResponse(false, 'ID tidak valid.');

    $placeholders = implode(',', array_fill(0, count($ids), '?'));
    $types = str_repeat('i', count($ids));
    $stmt = mysqli_prepare($conn, "DELETE FROM izin_penggunaan WHERE id IN ($placeholders)");
    if (!$stmt) jsonResponse(false, 'Gagal menyiapkan query.');
    $params = [$stmt, $types];
    foreach ($ids as $k => $v) $params[] = &$ids[$k];
    call_user_func_array('mysqli_stmt_bind_param', $params);

    if (mysqli_stmt_execute($stmt)) {
        $cnt = mysqli_stmt_affected_rows($stmt);
        mysqli_stmt_close($stmt);
        catatAktivitas($conn, "Menghapus {$cnt} izin penggunaan", "hapus");
        jsonResponse(true, "{$cnt} izin berhasil dihapus.");
    } else {
        mysqli_stmt_close($stmt);
        error_log('izin query failed: ' . mysqli_error($conn));
        jsonResponse(false, 'Terjadi kesalahan sistem.');
    }
} elseif ($action === 'reset_registrasi') {
    $q = mysqli_query($conn, "SELECT id, created_at FROM izin_penggunaan ORDER BY id ASC");
    $stmt = mysqli_prepare($conn, "UPDATE izin_penggunaan SET nomor_registrasi = ? WHERE id = ?");
    if (!$stmt) jsonResponse(false, 'Gagal menyiapkan query.');
    $no = 0;
    while ($row = mysqli_fetch_assoc($q)) {
        $thn = date('y', strtotime($row['created_at']));
        $bln = date('n', strtotime($row['created_at']));
        $no_reg = '2011' . $thn . $bln . str_pad($row['id'], 3, '0', STR_PAD_LEFT);
        mysqli_stmt_bind_param($stmt, 'si', $no_reg, $row['id']);
        mysqli_stmt_execute($stmt);
        $no++;
    }
    mysqli_stmt_close($stmt);
    catatAktivitas($conn, "Reset nomor registrasi ({$no} data)", "edit");
    jsonResponse(true, "{$no} nomor registrasi berhasil direset.");
} elseif ($action === 'approve') {
    $id = (int) ($_POST['id'] ?? 0);
    if ($id < 1) jsonResponse(false, 'ID tidak valid.');

    $catatan = mysqli_real_escape_string($conn, trim($_POST['catatan_admin'] ?? ''));
    $stmt = mysqli_prepare($conn, "UPDATE izin_penggunaan SET status='disetujui', catatan_admin=? WHERE id=?");
    if (!$stmt) jsonResponse(false, 'Gagal menyiapkan query.');
    mysqli_stmt_bind_param($stmt, 'si', $catatan, $id);

    if (mysqli_stmt_execute($stmt)) {
        mysqli_stmt_close($stmt);
        $q2 = mysqli_query($conn, "SELECT nama_peminjam FROM izin_penggunaan WHERE id=$id");
        $r2 = mysqli_fetch_assoc($q2);
        catatAktivitas($conn, "Menyetujui izin #{$id}: {$r2['nama_peminjam']}", "edit");

        $extra = [];
        $q = mysqli_query($conn, "SELECT nama_peminjam, nowa FROM izin_penggunaan WHERE id=$id");
        $r = mysqli_fetch_assoc($q);
        if ($r && !empty($r['nowa'])) {
            $msg = "✅ *Izin Penggunaan Buper Disetujui*\n\n"
                . "Assalamu'alaikum {$r['nama_peminjam']},\n\n"
                . "Izin penggunaan Bumi Perkemahan Kwarcab Jepara telah *DISETUJUI*.\n"
                . ($catatan ? "Catatan: {$catatan}\n\n" : "\n")
                . "Silakan hubungi pengelola untuk informasi lebih lanjut.\n"
                . "Terima kasih.";
            @sendWhatsAppNotification($conn, $r['nowa'], $msg);
            $phone = preg_replace('/[^0-9]/', '', $r['nowa']);
            if (substr($phone, 0, 1) === '0') $phone = '62' . substr($phone, 1);
            if (substr($phone, 0, 2) !== '62') $phone = '62' . $phone;
            $extra['wa_url'] = 'https://wa.me/' . $phone . '?text=' . urlencode($msg);
        }

        jsonResponse(true, 'Izin disetujui.', $extra);
    } else {
        error_log('izin query failed: ' . mysqli_error($conn));
        mysqli_stmt_close($stmt);
        jsonResponse(false, 'Terjadi kesalahan sistem.');
    }
} elseif ($action === 'reject') {
    $id = (int) ($_POST['id'] ?? 0);
    if ($id < 1) jsonResponse(false, 'ID tidak valid.');

    $catatan = mysqli_real_escape_string($conn, trim($_POST['catatan_admin'] ?? ''));
    $stmt = mysqli_prepare($conn, "UPDATE izin_penggunaan SET status='ditolak', catatan_admin=? WHERE id=?");
    if (!$stmt) jsonResponse(false, 'Gagal menyiapkan query.');
    mysqli_stmt_bind_param($stmt, 'si', $catatan, $id);

    if (mysqli_stmt_execute($stmt)) {
        mysqli_stmt_close($stmt);
        $q2 = mysqli_query($conn, "SELECT nama_peminjam FROM izin_penggunaan WHERE id=$id");
        $r2 = mysqli_fetch_assoc($q2);
        catatAktivitas($conn, "Menolak izin #{$id}: {$r2['nama_peminjam']}", "hapus");

        $extra = [];
        $q = mysqli_query($conn, "SELECT nama_peminjam, nowa FROM izin_penggunaan WHERE id=$id");
        $r = mysqli_fetch_assoc($q);
        if ($r && !empty($r['nowa'])) {
            $msg = "❌ *Izin Penggunaan Buper Ditolak*\n\n"
                . "Assalamu'alaikum {$r['nama_peminjam']},\n\n"
                . "Mohon maaf, izin penggunaan Bumi Perkemahan Kwarcab Jepara *DITOLAK*.\n"
                . ($catatan ? "Alasan: {$catatan}\n\n" : "\n")
                . "Silakan ajukan ulang atau hubungi pengelola untuk keterangan lebih lanjut.\n"
                . "Terima kasih.";
            @sendWhatsAppNotification($conn, $r['nowa'], $msg);
            $phone = preg_replace('/[^0-9]/', '', $r['nowa']);
            if (substr($phone, 0, 1) === '0') $phone = '62' . substr($phone, 1);
            if (substr($phone, 0, 2) !== '62') $phone = '62' . $phone;
            $extra['wa_url'] = 'https://wa.me/' . $phone . '?text=' . urlencode($msg);
        }

        jsonResponse(true, 'Izin ditolak.', $extra);
    } else {
        error_log('izin query failed: ' . mysqli_error($conn));
        mysqli_stmt_close($stmt);
        jsonResponse(false, 'Terjadi kesalahan sistem.');
    }
} elseif ($action === 'selesai') {
    $id = (int) ($_POST['id'] ?? 0);
    if ($id < 1) jsonResponse(false, 'ID tidak valid.');

    $catatan = mysqli_real_escape_string($conn, trim($_POST['catatan_admin'] ?? ''));
    $stmt = mysqli_prepare($conn, "UPDATE izin_penggunaan SET status='selesai', catatan_admin=? WHERE id=?");
    if (!$stmt) jsonResponse(false, 'Gagal menyiapkan query.');
    mysqli_stmt_bind_param($stmt, 'si', $catatan, $id);

    if (mysqli_stmt_execute($stmt)) {
        mysqli_stmt_close($stmt);
        $q2 = mysqli_query($conn, "SELECT nama_peminjam FROM izin_penggunaan WHERE id=$id");
        $r2 = mysqli_fetch_assoc($q2);
        catatAktivitas($conn, "Menyelesaikan izin #{$id}: {$r2['nama_peminjam']}", "edit");
        jsonResponse(true, 'Status diubah selesai.');
    } else {
        error_log('izin query failed: ' . mysqli_error($conn));
        mysqli_stmt_close($stmt);
        jsonResponse(false, 'Terjadi kesalahan sistem.');
    }
} elseif ($action === 'change_status') {
    $id      = (int) ($_POST['id'] ?? 0);
    $status  = mysqli_real_escape_string($conn, trim($_POST['status'] ?? ''));
    $catatan = mysqli_real_escape_string($conn, trim($_POST['catatan_admin'] ?? ''));

    if ($id < 1 || !in_array($status, ['pending', 'disetujui', 'ditolak', 'selesai'])) {
        jsonResponse(false, 'Status tidak valid.');
    }

    $stmt = mysqli_prepare($conn, "UPDATE izin_penggunaan SET status=?, catatan_admin=? WHERE id=?");
    if (!$stmt) jsonResponse(false, 'Gagal menyiapkan query.');
    mysqli_stmt_bind_param($stmt, 'ssi', $status, $catatan, $id);

    if (mysqli_stmt_execute($stmt)) {
        mysqli_stmt_close($stmt);
        catatAktivitas($conn, "Mengubah status izin #{$id} menjadi {$status}", "edit");
        jsonResponse(true, "Status izin berhasil diubah menjadi {$status}.");
    } else {
        error_log('izin query failed: ' . mysqli_error($conn));
        mysqli_stmt_close($stmt);
        jsonResponse(false, 'Terjadi kesalahan sistem.');
    }
} else {
    jsonResponse(false, 'Aksi tidak dikenal.');
}

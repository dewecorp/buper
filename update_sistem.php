<?php
require_once __DIR__ . '/config/koneksi.php';
require_once __DIR__ . '/config/update_lib.php';

cekSessionTimeout();
header('Content-Type: application/json; charset=utf-8');

if (!isLogin() || !isAdmin()) {
    echo json_encode(['success' => false, 'message' => 'Hanya admin yang dapat memperbarui sistem.']);
    exit;
}
requireCSRF();

$secret = updateGetSecret();
if (!$secret) {
    echo json_encode([
        'success' => false,
        'message' => 'Update terkunci: UPDATE_SECRET belum diset (minimal 32 karakter).',
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

// Rate limit: hanya 1 kali per jam per user
$lastUpdate = $_SESSION['last_update_sistem'] ?? 0;
if (time() - $lastUpdate < 3600) {
    $sisa = 3600 - (time() - $lastUpdate);
    $menit = ceil($sisa / 60);
    echo json_encode(['success' => false, 'message' => "Tunggu {$menit} menit lagi sebelum update berikutnya."]);
    exit;
}

$repoZip = 'https://github.com/dewecorp/buper/archive/refs/heads/main.zip';
$tmpDir = __DIR__ . '/tmp_update';
$zipFile = $tmpDir . '/repo.zip';

$fail = function (string $message, int $httpCode = 200) use (&$tmpDir): void {
    if (is_dir($tmpDir)) rrmdir($tmpDir);
    if ($httpCode !== 200) http_response_code($httpCode);
    echo json_encode(['success' => false, 'message' => $message], JSON_UNESCAPED_UNICODE);
    exit;
};

// Bersihkan tmp sebelumnya jika ada
if (is_dir($tmpDir)) rrmdir($tmpDir);
if (!mkdir($tmpDir, 0755, true)) {
    $fail('Gagal membuat direktori temporary.');
}

// Download ZIP
$ch = curl_init($repoZip);
$fp = fopen($zipFile, 'wb');
if (!$ch || !$fp) {
    if (is_resource($fp)) fclose($fp);
    $fail('Gagal menginisialisasi download.');
}
curl_setopt($ch, CURLOPT_FILE, $fp);
curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
curl_setopt($ch, CURLOPT_TIMEOUT, 120);
curl_setopt($ch, CURLOPT_PROTOCOLS, CURLPROTO_HTTPS);
curl_setopt($ch, CURLOPT_REDIR_PROTOCOLS, CURLPROTO_HTTPS);
curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);
curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 2);
curl_exec($ch);
$httpCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
$finalUrl = (string) curl_getinfo($ch, CURLINFO_EFFECTIVE_URL);
$contentType = (string) curl_getinfo($ch, CURLINFO_CONTENT_TYPE);
curl_close($ch);
fclose($fp);

clearstatcache(true, $zipFile);
if ($httpCode !== 200) {
    $fail('Gagal mengunduh pembaruan. HTTP code: ' . $httpCode);
}
if (!is_file($zipFile) || filesize($zipFile) > 100 * 1024 * 1024) {
    $fail('Ukuran file pembaruan tidak valid.');
}

// Verifikasi URL final berasal dari host GitHub yang tepat (cegah github.com.evil.tld)
$finalHost = strtolower((string) parse_url($finalUrl, PHP_URL_HOST));
$allowedHosts = ['github.com', 'www.github.com', 'codeload.github.com', 'objects.githubusercontent.com', 'github-releases.githubusercontent.com'];
if (!in_array($finalHost, $allowedHosts, true)) {
    $fail('Sumber file tidak valid.');
}

// Verifikasi content-type adalah ZIP
if (stripos($contentType, 'zip') === false && stripos($contentType, 'octet-stream') === false) {
    $fail('Format file tidak valid.');
}

if (!class_exists('ZipArchive')) {
    $fail('Ekstensi ZIP tidak tersedia di server.');
}

$zip = new ZipArchive;
if ($zip->open($zipFile) !== true) {
    $fail('Gagal membuka file ZIP.');
}

// Cari manifest di dalam ZIP (root prefix GitHub: buper-main/)
$manifestEntry = null;
for ($i = 0; $i < $zip->numFiles; $i++) {
    $name = str_replace('\\', '/', (string) $zip->getNameIndex($i));
    if (substr($name, -strlen('update_manifest.json')) === 'update_manifest.json') {
        $manifestEntry = $name;
        break;
    }
}
if ($manifestEntry === null) {
    $zip->close();
    $fail('Manifest update tidak ditemukan. Push ulang dengan manifest yang ditandatangani.');
}

$prefix = substr($manifestEntry, 0, -strlen('update_manifest.json'));
if (!preg_match('#^[^/]+/$#', $prefix)) {
    $zip->close();
    $fail('Struktur ZIP tidak valid.');
}

$manifestRaw = $zip->getFromName($manifestEntry);
$signatureRaw = trim((string) $zip->getFromName($prefix . 'update_manifest.sig'));
if ($manifestRaw === false || $signatureRaw === '') {
    $zip->close();
    $fail('Manifest atau signature tidak ditemukan.');
}

if (!updateVerifyManifest($manifestRaw, $signatureRaw, $secret)) {
    $zip->close();
    $fail('Signature update tidak valid. Update ditolak.');
}

$manifest = json_decode($manifestRaw, true);
if (!is_array($manifest) || (int) ($manifest['format'] ?? 0) !== 1 || empty($manifest['files']) || !is_array($manifest['files'])) {
    $zip->close();
    $fail('Isi manifest tidak valid.');
}
if (strlen($manifestRaw) > 5 * 1024 * 1024 || count($manifest['files']) > 5000) {
    $zip->close();
    $fail('Manifest terlalu besar.');
}
if (!hash_equals($manifestRaw, updateManifestJson($manifest))) {
    $zip->close();
    $fail('Manifest tidak kanonik.');
}

$createdTs = strtotime((string) ($manifest['created_at'] ?? ''));
if (!$createdTs) {
    $zip->close();
    $fail('Waktu manifest tidak valid.');
}
$lastCreated = getPengaturan($conn, 'update_manifest_created_at');
if ($lastCreated !== '') {
    $lastTs = strtotime($lastCreated);
    if ($lastTs !== false && $createdTs <= $lastTs) {
        $zip->close();
        $fail('Manifest lebih lama atau sama dengan update terakhir. Update ditolak.');
    }
}

// Verifikasi isi setiap file sebelum menyentuh webroot
$verifiedDir = $tmpDir . '/verified';
if (!mkdir($verifiedDir, 0755, true)) {
    $zip->close();
    $fail('Gagal membuat direktori verifikasi.');
}

$verifyError = null;
if (!updateVerifyZipFiles($zip, $prefix, $manifest, $verifiedDir, $verifyError)) {
    $zip->close();
    $fail($verifyError ?: 'Verifikasi file gagal.');
}
$zip->close();

// Backup di luar webroot (system temp) supaya bisa dipakai rollback manual
$backupBase = rtrim(sys_get_temp_dir(), '/\\');
$backupDir = $backupBase . '/buper_update_backup_' . gmdate('Ymd_His') . '_' . bin2hex(random_bytes(4));
if (!is_dir($backupBase) || !mkdir($backupDir, 0700, true)) {
    $fail('Gagal membuat backup. Update dibatalkan agar aman.');
}

// Hapus backup lama kita sendiri: simpan maksimal 10 terbaru dan maksimal 30 hari.
$oldBackups = (array) glob($backupBase . '/buper_update_backup_*', GLOB_ONLYDIR);
usort($oldBackups, function ($a, $b) {
    return (@filemtime($b) ?: 0) <=> (@filemtime($a) ?: 0);
});
foreach ($oldBackups as $idx => $oldDir) {
    $mtime = @filemtime($oldDir);
    if ($idx >= 10 || ($mtime !== false && $mtime < time() - 30 * 86400)) {
        rrmdir($oldDir);
    }
}

$createdFiles = [];
foreach ($manifest['files'] as $rel => $expectedHash) {
    $dst = __DIR__ . '/' . $rel;
    if (is_file($dst)) {
        $b = $backupDir . '/' . $rel;
        $bd = dirname($b);
        if (!is_dir($bd)) mkdir($bd, 0755, true);
        if (!copy($dst, $b)) {
            $fail('Gagal membuat backup: ' . $rel);
        }
    } else {
        $createdFiles[] = $rel;
    }
}

$rollback = function () use ($manifest, $backupDir, $createdFiles): void {
    foreach ($manifest['files'] as $rel => $expectedHash) {
        $dst = __DIR__ . '/' . $rel;
        $b = $backupDir . '/' . $rel;
        if (is_file($b)) {
            @copy($b, $dst);
        } elseif (in_array($rel, $createdFiles, true)) {
            @unlink($dst);
        }
    }
};

$copied = 0;
foreach ($manifest['files'] as $rel => $expectedHash) {
    $src = $verifiedDir . '/' . $rel;
    $dst = __DIR__ . '/' . $rel;
    $dstDir = dirname($dst);
    if (!is_dir($dstDir) && !mkdir($dstDir, 0755, true)) {
        $rollback();
        $fail('Gagal membuat direktori tujuan: ' . $rel);
    }
    if (!copy($src, $dst)) {
        $rollback();
        $fail('Gagal menyalin file: ' . $rel);
    }
    $copied++;
}

// Simpan status update
$versiLama = getPengaturan($conn, 'versi');
$parts = explode('.', $versiLama ?: '1.0');
$parts[count($parts) - 1] = (int) ($parts[count($parts) - 1]) + 1;
$versiBaru = implode('.', $parts);

$stmtVersi = mysqli_prepare($conn, "INSERT INTO pengaturan (nama_pengaturan, nilai) VALUES ('versi', ?) ON DUPLICATE KEY UPDATE nilai=VALUES(nilai)");
if ($stmtVersi) {
    mysqli_stmt_bind_param($stmtVersi, 's', $versiBaru);
    mysqli_stmt_execute($stmtVersi);
    mysqli_stmt_close($stmtVersi);
}

$stmtMeta = mysqli_prepare($conn, "INSERT INTO pengaturan (nama_pengaturan, nilai) VALUES ('update_manifest_created_at', ?) ON DUPLICATE KEY UPDATE nilai=VALUES(nilai)");
if ($stmtMeta) {
    $createdAt = (string) $manifest['created_at'];
    mysqli_stmt_bind_param($stmtMeta, 's', $createdAt);
    mysqli_stmt_execute($stmtMeta);
    mysqli_stmt_close($stmtMeta);
}

rrmdir($tmpDir);

// Segarkan cache agar file baru langsung dipakai.
if (function_exists('opcache_reset')) {
    @opcache_reset();
}
clearstatcache(true);

$ip = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
catatAktivitas($conn, "Memperbarui sistem dari server pusat (IP: {$ip}, manifest: {$manifest['created_at']}, backup: " . basename($backupDir) . ")", 'update');
$_SESSION['last_update_sistem'] = time();

echo json_encode([
    'success' => true,
    'message' => "Sistem berhasil diperbarui ke v{$versiBaru}! ({$copied} file diupdate). Backup: " . basename($backupDir),
], JSON_UNESCAPED_UNICODE);

// ============================================================
// Helper
// ============================================================
function rrmdir($dir): void
{
    if (!is_dir($dir)) return;
    $items = scandir($dir);
    if (!is_array($items)) return;
    foreach ($items as $item) {
        if ($item === '.' || $item === '..') continue;
        $path = $dir . '/' . $item;
        if (is_dir($path)) {
            rrmdir($path);
        } else {
            @unlink($path);
        }
    }
    @rmdir($dir);
}

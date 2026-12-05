<?php
// Library internal untuk manifest & verifikasi update.
// File ini tidak pernah ikut diupdate dan tidak boleh diakses langsung.

function updatePathIsAllowed(string $rel): bool
{
    $rel = str_replace('\\', '/', $rel);
    $rel = ltrim($rel, '/');
    if ($rel === '' || strpos($rel, '..') !== false || strpos($rel, "\0") !== false) return false;

    $blockedExact = [
        'update_sistem.php',
        'update_manifest.json',
        'update_manifest.sig',
        '.htaccess',
        'deploy.bat',
        'buper_backup.zip',
    ];
    if (in_array($rel, $blockedExact, true)) return false;

    $blockedPrefixes = [
        '.git/',
        'uploads/',
        'sql/',
        'tmp_update/',
        'tools/',
        'vendor/',
        'node_modules/',
        'config/koneksi.php',
        'config/update_lib.php',
        'config/update_secret.php',
    ];
    foreach ($blockedPrefixes as $prefix) {
        if ($rel === rtrim($prefix, '/') || strpos($rel, $prefix) === 0) return false;
    }

    $ext = strtolower(pathinfo($rel, PATHINFO_EXTENSION));
    return in_array($ext, [
        'php', 'js', 'css', 'json', 'html', 'htm', 'svg',
        'png', 'jpg', 'jpeg', 'gif', 'webp', 'ico',
        'woff', 'woff2', 'ttf', 'eot', 'map',
    ], true);
}

function updateContainsDangerousCode(string $code): bool
{
    $patterns = [
        '/\beval\s*\(/i',
        '/\b(exec|system|passthru|shell_exec|popen|proc_open)\s*\(/i',
        '/\bassert\s*\(/i',
        '/\bcreate_function\s*\(/i',
        '/\bphpinfo\s*\(/i',
        '/\b(basedir|open_basedir)\s*\(/i',
        '/\bpcntl_exec\s*\(/i',
    ];
    foreach ($patterns as $p) {
        if (preg_match($p, $code)) return true;
    }
    return false;
}

/**
 * Verifikasi isi ZIP terhadap manifest dan tulis ke folder tujuan.
 * Mengembalikan true hanya jika semua file lolos hash, allowlist, dan scan kode.
 */
function updateVerifyZipFiles(ZipArchive $zip, string $prefix, array $manifest, string $destDir, ?string &$error = null): bool
{
    $error = null;
    $totalSize = 0;
    $verifiedCount = 0;

    foreach ($manifest['files'] as $rel => $expectedHash) {
        if (!is_string($rel) || !is_string($expectedHash) || !preg_match('/^[a-f0-9]{64}$/', $expectedHash)) {
            $error = 'Entri manifest tidak valid.';
            return false;
        }
        if (!updatePathIsAllowed($rel)) {
            $error = 'File tidak diizinkan untuk diupdate: ' . $rel;
            return false;
        }

        $entry = $prefix . $rel;
        $stat = $zip->statName($entry);
        if (!$stat || $stat['size'] > 20 * 1024 * 1024) {
            $error = 'File hilang atau terlalu besar: ' . $rel;
            return false;
        }
        $totalSize += (int) $stat['size'];
        if ($totalSize > 150 * 1024 * 1024) {
            $error = 'Total ukuran update terlalu besar.';
            return false;
        }

        $content = $zip->getFromName($entry);
        if ($content === false || !hash_equals($expectedHash, hash('sha256', $content))) {
            $error = 'Hash file tidak cocok: ' . $rel;
            return false;
        }

        if (strtolower(pathinfo($rel, PATHINFO_EXTENSION)) === 'php' && updateContainsDangerousCode($content)) {
            $error = 'Kode mencurigakan terdeteksi di: ' . $rel;
            return false;
        }

        $dest = rtrim($destDir, '/\\') . '/' . $rel;
        $destDirPath = dirname($dest);
        if (!is_dir($destDirPath) && !mkdir($destDirPath, 0755, true)) {
            $error = 'Gagal membuat direktori: ' . $rel;
            return false;
        }
        if (file_put_contents($dest, $content) === false) {
            $error = 'Gagal menulis file verifikasi: ' . $rel;
            return false;
        }
        $verifiedCount++;
    }

    if ($verifiedCount === 0) {
        $error = 'Tidak ada file yang bisa diupdate.';
        return false;
    }
    return true;
}

function updateBuildManifest(string $root): array
{
    $root = rtrim(str_replace('\\', '/', $root), '/');
    $files = [];

    $it = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator($root, FilesystemIterator::SKIP_DOTS)
    );
    foreach ($it as $file) {
        if (!$file->isFile()) continue;
        $path = str_replace('\\', '/', $file->getPathname());
        if (strpos($path, $root . '/') !== 0) continue;
        $rel = substr($path, strlen($root) + 1);
        if (!updatePathIsAllowed($rel)) continue;
        $files[$rel] = hash_file('sha256', $file->getPathname());
    }

    ksort($files);
    return [
        'format' => 1,
        'created_at' => gmdate('c'),
        'files' => $files,
    ];
}

function updateManifestJson(array $manifest): string
{
    if (isset($manifest['files']) && is_array($manifest['files'])) {
        ksort($manifest['files']);
    }
    return json_encode([
        'format' => (int) ($manifest['format'] ?? 0),
        'created_at' => (string) ($manifest['created_at'] ?? ''),
        'files' => $manifest['files'] ?? [],
    ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
}

function updateGetSecret(): ?string
{
    $env = getenv('UPDATE_SECRET');
    if (is_string($env) && strlen(trim($env)) >= 32) {
        return trim($env);
    }

    // Prioritas: file di luar webroot (disarankan di hosting).
    $candidates = [
        dirname(__DIR__, 2) . '/update_secret.php',
        __DIR__ . '/update_secret.php',
    ];
    foreach ($candidates as $file) {
        if (!is_file($file)) continue;
        $value = include $file;
        if (is_string($value) && strlen(trim($value)) >= 32) {
            return trim($value);
        }
    }
    return null;
}

function updateSignManifest(string $json, string $secret): string
{
    return hash_hmac('sha256', $json, $secret);
}

function updateVerifyManifest(string $json, string $signature, string $secret): bool
{
    $signature = strtolower(trim($signature));
    if ($signature === '' || !preg_match('/^[a-f0-9]{64}$/', $signature)) return false;
    return hash_equals(hash_hmac('sha256', $json, $secret), $signature);
}

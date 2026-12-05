<?php
// Jalankan SEBELUM commit/push:
//   php tools/make_update_manifest.php
// Menghasilkan update_manifest.json + update_manifest.sig yang ikut di-push.
// Secret diambil dari env UPDATE_SECRET atau config/update_secret.php.

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('CLI only.');
}

require_once __DIR__ . '/../config/update_lib.php';

$root = dirname(__DIR__);
$secret = updateGetSecret();
if (!$secret) {
    fwrite(STDERR, "UPDATE_SECRET belum diset.\n");
    fwrite(STDERR, "Buat config/update_secret.php (jangan di-commit) atau set env UPDATE_SECRET minimal 32 karakter.\n");
    exit(1);
}

$manifest = updateBuildManifest($root);
$json = updateManifestJson($manifest);
$signature = updateSignManifest($json, $secret);

if (file_put_contents($root . '/update_manifest.json', $json) === false) {
    fwrite(STDERR, "Gagal menulis update_manifest.json\n");
    exit(1);
}
if (file_put_contents($root . '/update_manifest.sig', $signature) === false) {
    fwrite(STDERR, "Gagal menulis update_manifest.sig\n");
    exit(1);
}

echo "Manifest dibuat: " . count($manifest['files']) . " file.\n";
echo "created_at: " . $manifest['created_at'] . "\n";
echo "signature: " . $signature . "\n";

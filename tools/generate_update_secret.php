<?php
// Jalankan: php tools/generate_update_secret.php [--force]
// Membuat config/update_secret.php berisi secret acak 96 karakter hex.
// File secret TIDAK boleh di-commit dan TIDAK boleh diakses lewat web.

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('CLI only.');
}

$root = dirname(__DIR__);
$target = $root . '/config/update_secret.php';
$force = in_array('--force', $argv ?? [], true);

if (is_file($target) && !$force) {
    fwrite(STDERR, "Secret sudah ada: config/update_secret.php (pakai --force untuk menimpa).\n");
    exit(1);
}

$secret = bin2hex(random_bytes(48));
$content = "<?php\n// Jangan commit file ini. Secret untuk signature update.\nreturn '" . $secret . "';\n";

if (file_put_contents($target, $content) === false) {
    fwrite(STDERR, "Gagal menulis config/update_secret.php\n");
    exit(1);
}

echo "Secret dibuat di config/update_secret.php.\n";
echo "Panjang: " . strlen($secret) . " karakter.\n";
echo "Salin file yang SAMA ke hosting (atau set env UPDATE_SECRET dengan nilai ini).\n";
echo "Nilai secret: " . $secret . "\n";

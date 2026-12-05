<?php
// ============================================================
// FUNGSI UTILITAS - Buper Jepara
// ============================================================

/**
 * Sanitize input: mysqli_real_escape_string + htmlspecialchars
 */
function sanitize($conn, $data) {
    return htmlspecialchars(mysqli_real_escape_string($conn, trim($data)), ENT_QUOTES, 'UTF-8');
}

/**
 * Redirect ke URL tertentu
 */
function redirect($url) {
    header("Location: $url");
    exit();
}

/**
 * Cek apakah user sedang login
 */
function isLogin() {
    return isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
}

/**
 * Cek apakah user adalah admin
 */
function isAdmin() {
    return isset($_SESSION['role']) && $_SESSION['role'] === 'admin';
}

/**
 * Cek apakah user adalah pengelola
 */
function isPengelola() {
    return isset($_SESSION['role']) && $_SESSION['role'] === 'pengelola';
}

/**
 * Format angka ke Rupiah
 * Contoh: 1500000 => "Rp 1.500.000"
 */
function formatRupiah($angka) {
    return 'Rp ' . number_format($angka, 0, ',', '.');
}

/**
 * Format tanggal ke Bahasa Indonesia
 * Contoh: 2026-07-14 => "14 Juli 2026"
 */
function formatTanggal($tanggal) {
    $bulan = [
        1  => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
        'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'
    ];
    $t = new DateTime($tanggal);
    $d = $t->format('d');
    $m = (int) $t->format('m');
    $y = $t->format('Y');
    return "$d $bulan[$m] $y";
}

/**
 * Upload gambar dengan validasi
 * Hanya menerima: jpg, jpeg, png, gif, webp
 * Maksimal ukuran: 2MB
 * Mengembalikan nama file baru yang sudah di-rename aman
 */
function uploadImage($file, $folder) {
    $allowed = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
    $maxSize = 10 * 1024 * 1024; // 10MB

    if ($file['error'] !== UPLOAD_ERR_OK) {
        return ['success' => false, 'message' => 'Gagal mengupload file.'];
    }

    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    if (!in_array($ext, $allowed)) {
        return ['success' => false, 'message' => 'Format file tidak didukung. Hanya jpg, jpeg, png, gif, webp.'];
    }

    if ($file['size'] > $maxSize) {
        return ['success' => false, 'message' => 'Ukuran file terlalu besar. Maksimal 10MB.'];
    }

    $uploadDir = __DIR__ . '/../uploads/' . $folder;
    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0755, true);
    }

    $newName = uniqid('img_', true) . '.' . $ext;
    $destination = $uploadDir . '/' . $newName;

    if (!move_uploaded_file($file['tmp_name'], $destination)) {
        return ['success' => false, 'message' => 'Gagal memindahkan file ke server.'];
    }

    return ['success' => true, 'filename' => $newName];
}

/**
 * Set flash message ke session
 */
function setFlash($type, $message) {
    $_SESSION['flash'] = [
        'type'    => $type,
        'message' => $message
    ];
}

/**
 * Get flash message dari session lalu hapus
 */
function getFlash() {
    if (isset($_SESSION['flash'])) {
        $flash = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $flash;
    }
    return null;
}

/**
 * Escape output untuk XSS prevention
 */
function e($data) {
    return htmlspecialchars($data ?? '', ENT_QUOTES, 'UTF-8');
}

/**
 * HTML aman untuk konten rich-text admin (sejarah/visi/misi).
 * Strip tag berbahaya, sisakan format dasar saja.
 */
function safeHtml($html) {
    $html = (string) ($html ?? '');
    // Buang event handler, javascript:, dan tag script/style/iframe/object
    $html = preg_replace('/<(script|style|iframe|object|embed|form|input|button|link|meta)[^>]*>.*?<\/\1\s*>/is', '', $html);
    $html = preg_replace('/\s+on\w+\s*=\s*("[^"]*"|\'[^\']*\'|[^\s>]+)/i', '', $html);
    $html = preg_replace('/(href|src)\s*=\s*([\'"]?)\s*javascript:[^"\'>\s]*/i', '$1=$2#', $html);
    $allowed = '<p><br><b><strong><i><em><u><ul><ol><li><h1><h2><h3><h4><blockquote><a>';
    return strip_tags($html, $allowed);
}

/**
 * Get single pengaturan value by key
 */
function getPengaturan($conn, $key) {
    $key = mysqli_real_escape_string($conn, $key);
    $q = mysqli_query($conn, "SELECT nilai FROM pengaturan WHERE nama_pengaturan='$key' LIMIT 1");
    $r = mysqli_fetch_assoc($q);
    return $r['nilai'] ?? '';
}

/**
 * Pastikan baris pengaturan tertentu tersedia.
 * Dipakai untuk instalasi hasil update sistem (file saja, tanpa migrasi database),
 * supaya pengaturan baru seperti teks halaman izin tetap muncul & bisa diedit.
 *
 * @param array $rows Daftar baris: [nama, nilai, keterangan]
 */
function ensurePengaturanDefaults($conn, array $rows): void
{
    foreach ($rows as $row) {
        $nama = trim((string) ($row[0] ?? ''));
        if ($nama === '') continue;
        $nilai = (string) ($row[1] ?? '');
        $keterangan = (string) ($row[2] ?? '');
        $stmt = mysqli_prepare($conn, "INSERT IGNORE INTO pengaturan (nama_pengaturan, nilai, keterangan) VALUES (?, ?, ?)");
        if (!$stmt) continue;
        mysqli_stmt_bind_param($stmt, 'sss', $nama, $nilai, $keterangan);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);
    }
}

/**
 * Konfigurasi animasi section landing (nilai default jika belum diatur).
 */
function getLandingAnimasi($conn) {
    $aktif  = getPengaturan($conn, 'animasi_aktif');
    $tipe   = getPengaturan($conn, 'animasi_tipe');
    $durasi = (int) getPengaturan($conn, 'animasi_durasi');
    $delay  = (int) getPengaturan($conn, 'animasi_delay');
    $sekali = getPengaturan($conn, 'animasi_sekali');

    $daftarTipe = ['fade-up', 'fade-in', 'slide-left', 'slide-right', 'zoom-in'];

    if ($aktif === '') $aktif = '1';
    if (!in_array($tipe, $daftarTipe, true)) $tipe = 'fade-up';
    if ($durasi < 200 || $durasi > 3000) $durasi = 700;
    if ($delay < 0 || $delay > 1000) $delay = 100;
    if ($sekali === '') $sekali = '1';

    return [
        'aktif'     => $aktif === '1',
        'tipe'      => $tipe,
        'durasi'    => $durasi,
        'delay'     => $delay,
        'sekali'    => $sekali === '1',
        'tipe_list' => $daftarTipe,
    ];
}

/**
 * Atribut HTML untuk elemen yang dianimasikan.
 * $index dipakai untuk stagger delay antar elemen.
 */
function landingAnimAttr(array $cfg, int $index = 0): string {
    if (empty($cfg['aktif'])) return '';
    $delay = max(0, (int) $cfg['delay'] * $index);
    return ' data-animate="' . e($cfg['tipe']) . '" style="--anim-delay:' . $delay . 'ms"';
}

/**
 * CSS + JS animasi landing (IntersectionObserver).
 */
function landingAnimAssets(array $cfg): string {
    if (empty($cfg['aktif'])) return '';

    $durasi = (int) $cfg['durasi'];
    $sekali = !empty($cfg['sekali']) ? 'true' : 'false';

    $css = <<<CSS
<style>
html.anim-enabled [data-animate] {
    opacity: 0;
    transition-property: opacity, transform;
    transition-duration: {$durasi}ms;
    transition-timing-function: cubic-bezier(0.22, 1, 0.36, 1);
    transition-delay: var(--anim-delay, 0ms);
    will-change: opacity, transform;
}
html.anim-enabled [data-animate="fade-up"] { transform: translate3d(0, 32px, 0); }
html.anim-enabled [data-animate="fade-in"] { transform: none; }
html.anim-enabled [data-animate="slide-left"] { transform: translate3d(-48px, 0, 0); }
html.anim-enabled [data-animate="slide-right"] { transform: translate3d(48px, 0, 0); }
html.anim-enabled [data-animate="zoom-in"] { transform: scale(0.92); }
html.anim-enabled [data-animate].in-view { opacity: 1; transform: none; }
@media (prefers-reduced-motion: reduce) {
    html.anim-enabled [data-animate] {
        opacity: 1 !important;
        transform: none !important;
        transition: none !important;
    }
}
</style>
<noscript><style>html.anim-enabled [data-animate] { opacity: 1 !important; transform: none !important; transition: none !important; }</style></noscript>
CSS;

    $js = <<<JS
<script>
(function () {
    function init() {
        var els = document.querySelectorAll('[data-animate]');
        if (!els.length) return;
        if (!('IntersectionObserver' in window)) {
            Array.prototype.forEach.call(els, function (el) { el.classList.add('in-view'); });
            return;
        }
        var once = {$sekali};
        var observer = new IntersectionObserver(function (entries) {
            entries.forEach(function (entry) {
                if (entry.isIntersecting) {
                    entry.target.classList.add('in-view');
                    if (once) observer.unobserve(entry.target);
                } else if (!once) {
                    entry.target.classList.remove('in-view');
                }
            });
        }, { threshold: 0.15, rootMargin: '0px 0px -50px 0px' });
        Array.prototype.forEach.call(els, function (el) { observer.observe(el); });
    }
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }
})();
</script>
JS;

    return $css . "\n" . $js;
}

/**
 * Ambil teks halaman izin penggunaan dari tabel pengaturan.
 * Informasi (salam + pengantar + instruksi) diambil dari 1 field bernama 'izin_informasi'.
 * Nilai default dipakai bila admin belum mengisi.
 */
function getTeksIzin($conn): array
{
    $namaWeb = htmlspecialchars((getPengaturan($conn, 'nama_website') ?: 'Buper Jepara'), ENT_QUOTES, 'UTF-8');

    $informasi = (string) getPengaturan($conn, 'izin_informasi');
    if ($informasi === '') {
        $informasi = "<p><strong>Salam Pramuka,</strong></p>"
            . "<p>Apabila kakak-kakak berminat menggunakan <strong>{$namaWeb}</strong> untuk kegiatan kepramukaan atau kegiatan lainnya, silahkan mengajukan permohonan penggunaan Buper kepada Ketua Kwarcab Jepara. Dengan ketentuan sebagai berikut:</p>"
            . "<ol>"
            . "<li>Isi dengan lengkap form pengajuan di bawah.</li>"
            . "<li>Unduh template <a href=\"../Form-Ijin-Pemakaian-Buper.docx\" class=\"inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full bg-emerald-100 text-emerald-700 text-sm font-semibold hover:bg-emerald-200 transition\">Surat Permohonan Penggunaan Buper</a>.</li>"
            . "<li>Buat surat permohonan sesuai template.</li>"
            . "<li>Kirimkan surat permohonan dalam form ini.</li>"
            . "<li>Format surat dalam bentuk <strong>PDF</strong>. Ukuran maksimal <strong>2 MB</strong>.</li>"
            . "</ol>";
    }
    $informasi = str_replace('{nama_website}', $namaWeb, $informasi);

    return [
        'judul'     => getPengaturan($conn, 'izin_judul') ?: 'Ajukan Izin Penggunaan',
        'subjudul'  => getPengaturan($conn, 'izin_subjudul') ?: 'Lengkapi formulir permohonan penggunaan Buper Kwarcab Jepara.',
        'informasi' => $informasi,
    ];
}

/**
 * Generate CSRF token untuk session
 */
function generateCSRFToken(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * Verify CSRF token
 */
function verifyCSRFToken(?string $token): bool
{
    if (empty($token) || empty($_SESSION['csrf_token'])) {
        return false;
    }
    return hash_equals($_SESSION['csrf_token'], $token);
}

/**
 * Hidden input HTML untuk CSRF token
 */
function csrfInput(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(generateCSRFToken()) . '">';
}

/**
 * Cek dan hentikan jika CSRF token tidak valid (untuk aksi terautentikasi)
 */
function requireCSRF(): void
{
    $token = $_POST['csrf_token'] ?? '';
    if (!verifyCSRFToken($token)) {
        jsonResponse(false, 'Token keamanan tidak valid. Muat ulang halaman.');
    }
}

/**
 * Validasi ekstensi & ukuran file gambar
 */
function validateImage(array $file, int $maxSize = 10485760): ?string
{
    $allowed = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
    if (!isset($file['error']) || $file['error'] !== UPLOAD_ERR_OK) {
        return 'Terjadi kesalahan saat mengunggah file.';
    }
    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    if (!in_array($ext, $allowed, true)) {
        return 'Tipe file tidak diizinkan. Gunakan JPG, PNG, GIF, atau WEBP.';
    }
    if ($file['size'] > $maxSize) {
        return 'Ukuran file melebihi batas maksimal ' . ($maxSize / 1048576) . ' MB.';
    }
    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mime = finfo_file($finfo, $file['tmp_name']);
    finfo_close($finfo);
    if (!in_array($mime, ['image/jpeg', 'image/png', 'image/gif', 'image/webp'], true)) {
        return 'File bukan gambar yang valid.';
    }
    return null;
}

/**
 * Simpan file gambar ke direktori uploads
 */
function saveUploadedImage(array $file, string $prefix = 'img'): ?string
{
    $ext = strtolower(pathinfo((string) ($file['name'] ?? ''), PATHINFO_EXTENSION));
    if (!in_array($ext, ['jpg', 'jpeg', 'png', 'gif', 'webp'], true)) {
        return null;
    }
    // Prefix hanya boleh huruf/angka/underscore agar tidak bisa dipakai path traversal.
    $prefix = preg_replace('/[^a-z0-9_]/i', '', $prefix);
    if ($prefix === '') $prefix = 'img';
    $name = $prefix . '_' . bin2hex(random_bytes(8)) . '.' . $ext;
    $dest = __DIR__ . '/../uploads/' . $name;
    if (move_uploaded_file($file['tmp_name'], $dest)) {
        return 'uploads/' . $name;
    }
    return null;
}

/**
 * Hapus file upload dengan aman: hanya boleh di dalam folder uploads/.
 */
function deleteUploadedFile(?string $path): void
{
    if (empty($path)) return;
    $base = realpath(__DIR__ . '/../uploads');
    $real = realpath(__DIR__ . '/../' . $path);
    if ($base && $real && strpos($real, $base . DIRECTORY_SEPARATOR) === 0 && is_file($real)) {
        @unlink($real);
    }
}

/**
 * Ambil IP client (tanpa mempercayai header proxy yang bisa dipalsukan).
 */
function clientIp(): string
{
    return substr((string) ($_SERVER['REMOTE_ADDR'] ?? 'unknown'), 0, 45);
}

/**
 * Pastikan tabel pengunjung tersedia (dibuat otomatis jika belum ada).
 */
function ensurePengunjungTable($conn): bool
{
    static $ok = null;
    if ($ok !== null) return $ok;
    $ok = (bool) mysqli_query($conn, "CREATE TABLE IF NOT EXISTS pengunjung (
        id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
        ip VARCHAR(45) NOT NULL,
        halaman VARCHAR(255) NOT NULL,
        referrer VARCHAR(500) NULL,
        perangkat VARCHAR(20) NOT NULL DEFAULT 'Desktop',
        browser VARCHAR(40) NOT NULL DEFAULT 'Lainnya',
        os VARCHAR(40) NOT NULL DEFAULT 'Lainnya',
        is_bot TINYINT(1) NOT NULL DEFAULT 0,
        user_agent VARCHAR(500) NULL,
        session_id VARCHAR(64) NULL,
        created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        KEY idx_pengunjung_created (created_at),
        KEY idx_pengunjung_ip (ip),
        KEY idx_pengunjung_session (session_id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    return $ok;
}

/**
 * Bersihkan teks dari kontrol karakter dan potong panjangnya.
 */
function bersihkanTeksPengunjung(?string $value, int $max): string
{
    $value = preg_replace('/[\x00-\x1F\x7F]/', ' ', (string) $value);
    if ($value === null) $value = '';
    if (function_exists('iconv')) {
        $clean = @iconv('UTF-8', 'UTF-8//IGNORE', $value);
        if ($clean !== false) $value = $clean;
    }
    if (function_exists('mb_substr')) {
        return mb_substr($value, 0, $max, 'UTF-8');
    }
    return substr($value, 0, $max);
}

function deteksiPerangkatPengunjung(string $ua): string
{
    if ($ua === '') return 'Tidak diketahui';
    if (preg_match('/ipad|tablet|kindle|silk|playbook|nexus 7|nexus 9/i', $ua)) return 'Tablet';
    if (preg_match('/mobile|iphone|ipod|android.*mobile|windows phone|blackberry|opera mini|iemobile/i', $ua)) return 'Mobile';
    return 'Desktop';
}

function deteksiBrowserPengunjung(string $ua): string
{
    if ($ua === '') return 'Tidak diketahui';
    if (preg_match('/EdgA|EdgiOS|Edg\//i', $ua)) return 'Edge';
    if (preg_match('/OPR\/|Opera Mini|Opera Mobi/i', $ua)) return 'Opera';
    if (preg_match('/SamsungBrowser/i', $ua)) return 'Samsung Internet';
    if (preg_match('/CriOS|Chrome\//i', $ua)) return 'Chrome';
    if (preg_match('/FxiOS|Firefox\//i', $ua)) return 'Firefox';
    if (preg_match('/MSIE|Trident\//i', $ua)) return 'Internet Explorer';
    if (preg_match('/Safari\//i', $ua)) return 'Safari';
    return 'Lainnya';
}

function deteksiOsPengunjung(string $ua): string
{
    if ($ua === '') return 'Tidak diketahui';
    if (preg_match('/Windows NT/i', $ua)) return 'Windows';
    if (preg_match('/Android/i', $ua)) return 'Android';
    if (preg_match('/iPhone|iPad|iPod/i', $ua)) return 'iOS';
    if (preg_match('/Mac OS X/i', $ua)) return 'macOS';
    if (preg_match('/CrOS/i', $ua)) return 'ChromeOS';
    if (preg_match('/Linux/i', $ua)) return 'Linux';
    return 'Lainnya';
}

function uaAdalahBotPengunjung(string $ua): bool
{
    if ($ua === '') return false;
    return (bool) preg_match('/bot|crawl|spider|slurp|bingpreview|facebookexternalhit|embedly|quora link preview|pinterest|vkshare|w3c_validator|curl|wget|python|go-http-client|java\/|scrapy|headless|phantomjs|lighthouse|pagespeed|uptime|monitoring/i', $ua);
}

/**
 * Catat kunjungan halaman publik. Tidak pernah mengganggu render halaman.
 */
function catatPengunjung($conn): void
{
    if (PHP_SAPI === 'cli') return;
    if (strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET')) !== 'GET') return;
    if (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower((string) $_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest') return;

    $path = (string) (parse_url((string) ($_SERVER['REQUEST_URI'] ?? '/'), PHP_URL_PATH) ?: '/');
    if ($path === '') $path = '/';

    // Jangan hitung dashboard, proses, aset, dan endpoint internal.
    if (preg_match('#^/(dashboard|proses|ajax|auth|config|assets|uploads|sql|tools|vendor|node_modules|tmp_update)(/|$)#i', $path)) return;
    if (preg_match('#/(cetak_izin|preview_surat)(\.php)?$#i', $path)) return;

    // Hanya halaman HTML/PHP, bukan gambar, CSS, atau file statis.
    $ext = strtolower((string) pathinfo($path, PATHINFO_EXTENSION));
    if ($ext !== '' && $ext !== 'php') return;

    $ua = substr((string) ($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 1000);
    $isBot = uaAdalahBotPengunjung($ua) ? 1 : 0;

    $ip = clientIp();
    $halaman = bersihkanTeksPengunjung(rawurldecode($path), 255);
    $referrer = bersihkanTeksPengunjung($_SERVER['HTTP_REFERER'] ?? '', 500);
    $perangkat = deteksiPerangkatPengunjung($ua);
    $browser = deteksiBrowserPengunjung($ua);
    $os = deteksiOsPengunjung($ua);
    $uaSimpan = bersihkanTeksPengunjung($ua, 500);
    $sid = bersihkanTeksPengunjung(session_id(), 64);

    $sql = "INSERT INTO pengunjung (ip, halaman, referrer, perangkat, browser, os, is_bot, user_agent, session_id)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)";
    $stmt = mysqli_prepare($conn, $sql);
    if (!$stmt) {
        if (!ensurePengunjungTable($conn)) return;
        $stmt = mysqli_prepare($conn, $sql);
        if (!$stmt) return;
    }
    mysqli_stmt_bind_param($stmt, 'ssssssiss', $ip, $halaman, $referrer, $perangkat, $browser, $os, $isBot, $uaSimpan, $sid);
    $ok = mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);

    if (!$ok) {
        if (!ensurePengunjungTable($conn)) return;
        $stmt = mysqli_prepare($conn, $sql);
        if (!$stmt) return;
        mysqli_stmt_bind_param($stmt, 'ssssssiss', $ip, $halaman, $referrer, $perangkat, $browser, $os, $isBot, $uaSimpan, $sid);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);
    }

    // Bersihkan log lama sesekali saja agar tidak membebani tiap request.
    if (mt_rand(1, 50) === 1) {
        mysqli_query($conn, "DELETE FROM pengunjung WHERE created_at < DATE_SUB(NOW(), INTERVAL 24 HOUR) LIMIT 5000");
    }
}

/**
 * Pastikan tabel rate_limits tersedia (dibuat otomatis jika belum ada).
 */
function ensureRateLimitTable($conn): bool
{
    static $ok = null;
    if ($ok !== null) return $ok;
    $ok = (bool) mysqli_query($conn, "CREATE TABLE IF NOT EXISTS rate_limits (
        rate_key VARCHAR(64) NOT NULL PRIMARY KEY,
        hits INT UNSIGNED NOT NULL DEFAULT 0,
        expires_at DATETIME NOT NULL
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    return $ok;
}

/**
 * Cek & catat satu percobaan untuk sebuah kunci (mis. login:<ip>:<user>).
 * Mengembalikan ['allowed'=>bool, 'retry'=>detik].
 */
function rateLimitHit($conn, string $key, int $max = 5, int $windowSeconds = 900): array
{
    if (!ensureRateLimitTable($conn)) {
        return ['allowed' => true, 'retry' => 0];
    }
    $hash = hash('sha256', $key);

    $stmt = mysqli_prepare($conn, "SELECT hits, UNIX_TIMESTAMP(expires_at) AS exp FROM rate_limits WHERE rate_key=? LIMIT 1");
    if (!$stmt) return ['allowed' => true, 'retry' => 0];
    mysqli_stmt_bind_param($stmt, 's', $hash);
    mysqli_stmt_execute($stmt);
    $row = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    mysqli_stmt_close($stmt);

    if (!$row || (int) $row['exp'] <= time()) {
        $stmt = mysqli_prepare($conn, "INSERT INTO rate_limits (rate_key, hits, expires_at) VALUES (?, 1, DATE_ADD(NOW(), INTERVAL ? SECOND)) ON DUPLICATE KEY UPDATE hits=1, expires_at=VALUES(expires_at)");
        if ($stmt) {
            mysqli_stmt_bind_param($stmt, 'si', $hash, $windowSeconds);
            mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);
        }
        return ['allowed' => true, 'retry' => 0];
    }

    if ((int) $row['hits'] >= $max) {
        return ['allowed' => false, 'retry' => max(1, (int) $row['exp'] - time())];
    }

    $stmt = mysqli_prepare($conn, "UPDATE rate_limits SET hits=hits+1 WHERE rate_key=?");
    if ($stmt) {
        mysqli_stmt_bind_param($stmt, 's', $hash);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);
    }
    return ['allowed' => true, 'retry' => 0];
}

/**
 * Hapus kunci rate limit (mis. setelah login sukses).
 */
function rateLimitClear($conn, string $key): void
{
    if (!ensureRateLimitTable($conn)) return;
    $hash = hash('sha256', $key);
    $stmt = mysqli_prepare($conn, "DELETE FROM rate_limits WHERE rate_key=?");
    if ($stmt) {
        mysqli_stmt_bind_param($stmt, 's', $hash);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);
    }
}

/**
 * Cek session timeout (2 jam idle), kirim JSON jika expired
 */
function cekSessionTimeout() {
    $timeout = 7200;          // idle 2 jam
    $absoluteLifetime = 43200; // maksimal sesi 12 jam sejak login
    $expired = false;

    if (isset($_SESSION['last_activity']) && (time() - $_SESSION['last_activity'] > $timeout)) {
        $expired = true;
    }
    if (isset($_SESSION['login_at']) && (time() - (int) $_SESSION['login_at'] > $absoluteLifetime)) {
        $expired = true;
    }

    if ($expired) {
        session_unset();
        session_destroy();
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'message' => 'Sesi berakhir. Silakan login kembali.']);
        exit;
    }
    $_SESSION['last_activity'] = time();
}

/**
 * Catat aktivitas pengguna
 */
function catatAktivitas($conn, $aktivitas, $jenis = 'umum') {
    $id_user = $_SESSION['user_id'] ?? 0;
    $nama_user = $_SESSION['nama_lengkap'] ?? 'Sistem';
    $role_user = $_SESSION['role'] ?? 'sistem';
    $stmt = mysqli_prepare($conn, "INSERT INTO aktivitas (id_user, nama_user, role_user, aktivitas, jenis, created_at) VALUES (?, ?, ?, ?, ?, NOW())");
    if ($stmt) {
        mysqli_stmt_bind_param($stmt, 'issss', $id_user, $nama_user, $role_user, $aktivitas, $jenis);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);
    }
}

/**
 * Kirim notifikasi WhatsApp via Fonnte API
 */
function sendWhatsAppNotification($conn, $target, $message) {
    $apiKey = getPengaturan($conn, 'wa_api_key');
    if (empty($apiKey) || empty($target)) return false;
    $curl = curl_init();
    curl_setopt_array($curl, [
        CURLOPT_URL => 'https://api.fonnte.com/send',
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => http_build_query([
            'target' => $target,
            'message' => $message,
        ]),
        CURLOPT_HTTPHEADER => ['Authorization: ' . $apiKey],
    ]);
    $response = curl_exec($curl);
    curl_close($curl);
    return $response;
}

/**
 * Buat notifikasi untuk admin dan pengelola
 */
function buatNotifikasi($conn, $idIzin, $judul, $pesan) {
    $stmt = mysqli_prepare($conn, "INSERT INTO notifikasi (id_izin, judul, pesan, dibaca, created_at) VALUES (?, ?, ?, 0, NOW())");
    if ($stmt) {
        mysqli_stmt_bind_param($stmt, 'iss', $idIzin, $judul, $pesan);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);
    }
}

/**
 * Kirim respon JSON lalu hentikan eksekusi
 */
function jsonResponse(bool $success, string $message, array $extra = []): void
{
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(array_merge([
        'success' => $success,
        'message' => $message,
    ], $extra), JSON_UNESCAPED_UNICODE);
    exit;
}

?>


<?php
require_once __DIR__ . '/config/koneksi.php';

// Fetch profil data
$q = mysqli_query($conn, "SELECT * FROM profil WHERE id = 1");
$profil = mysqli_fetch_assoc($q);

// Fetch pengaturan untuk tentangSingkat
$q_set = mysqli_query($conn, "SELECT nilai FROM pengaturan WHERE nama_pengaturan='tentangSingkat'");
$r_set = mysqli_fetch_assoc($q_set);
$tentangSingkat = $r_set['nilai'] ?? 'Bumi Perkemahan Kwartir Cabang Jepara menyediakan fasilitas perkemahan terbaik.';
$namaWebsiteLanding = getPengaturan($conn, 'nama_website') ?: 'Buper Jepara';
$logoPramukaHero = getPengaturan($conn, 'logo_pramuka');
$logoWosmLanding = getPengaturan($conn, 'logo_wosm');

// Fetch fasilitas
$q_fasilitas = mysqli_query($conn, "SELECT * FROM fasilitas ORDER BY nama_fasilitas ASC LIMIT 4");
$fasilitas_list = [];
while ($row = mysqli_fetch_assoc($q_fasilitas)) $fasilitas_list[] = $row;

// Fetch pengelola
$q_pengelola = mysqli_query($conn, "SELECT * FROM pengelola WHERE status='aktif' ORDER BY urutan ASC LIMIT 4");
$pengelola_list = [];
while ($row = mysqli_fetch_assoc($q_pengelola)) $pengelola_list[] = $row;

// Fetch biaya (top 4)
$q_biaya = mysqli_query($conn, "SELECT * FROM biaya ORDER BY id ASC LIMIT 4");
$biaya_list = [];
while ($row = mysqli_fetch_assoc($q_biaya)) $biaya_list[] = $row;

$base = '/';

// Konfigurasi animasi section (diatur dari Dashboard > Pengaturan)
$animasi = getLandingAnimasi($conn);
?>
<!DOCTYPE html>
<html lang="id" class="<?= $animasi['aktif'] ? 'anim-enabled' : '' ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($namaWebsiteLanding) ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        brown: { 50:'#efebe9',100:'#d7ccc8',200:'#bcaaa4',300:'#a1887f',400:'#8d6e63',500:'#795548',600:'#5d4037',700:'#4e342e',800:'#3e2723',900:'#2c1a12' },
                        emerald: { 50:'#ecfdf5',100:'#d1fae5',200:'#a7f3d0',300:'#6ee7b7',400:'#34d399',500:'#10b981',600:'#059669',700:'#047857',800:'#065f46',900:'#064e3b' },
                        purple: { 50:'#faf5ff',100:'#f3e8ff',200:'#e9d5ff',300:'#d8b4fe',400:'#c084fc',500:'#a855f7',600:'#9333ea',700:'#7c3aed',800:'#6b21a8',900:'#581c87' }
                    }
                }
            }
        }
    </script>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:ital,wght@0,200..800;1,200..800&display=swap" rel="stylesheet">
    <?php $logoLanding = getPengaturan($conn, 'logo'); ?>
    <?php if (!empty($logoLanding)): ?>
    <link rel="icon" href="<?= e($logoLanding) ?>">
    <?php endif; ?>
    <style>
        html { scroll-behavior: smooth; }
        body { font-family: 'Plus Jakarta Sans', sans-serif; }
        .btn-anim {
            position: relative;
            overflow: hidden;
            transition: transform 0.25s ease, box-shadow 0.25s ease, background-color 0.25s ease;
            will-change: transform;
        }
        .btn-anim::after {
            content: "";
            position: absolute;
            top: 0;
            left: -120%;
            width: 60%;
            height: 100%;
            background: linear-gradient(120deg, transparent, rgba(255, 255, 255, 0.45), transparent);
            transform: skewX(-20deg);
            transition: left 0.6s ease;
            pointer-events: none;
        }
        .btn-anim:hover {
            transform: translateY(-3px) scale(1.02);
            box-shadow: 0 10px 22px -8px rgba(0, 0, 0, 0.45);
        }
        .btn-anim:hover::after { left: 130%; }
        .btn-anim:active { transform: translateY(-1px) scale(0.99); }
        .pengelola-card {
            transition: translate 0.35s cubic-bezier(0.22, 1, 0.36, 1), box-shadow 0.35s ease, border-color 0.35s ease;
        }
        .pengelola-card:hover {
            translate: 0 -8px;
            box-shadow: 0 28px 50px -26px rgba(62, 39, 35, 0.5);
            border-color: #d8b4fe;
        }
        .pengelola-foto img { transition: transform 0.6s cubic-bezier(0.22, 1, 0.36, 1); }
        .pengelola-card:hover .pengelola-foto img { transform: scale(1.06); }
        .pengelola-overlay { transition: opacity 0.35s ease; }
        .pengelola-card:hover .pengelola-overlay { opacity: 1; }
        .pengelola-shine {
            background: linear-gradient(120deg, transparent 20%, rgba(255, 255, 255, 0.35) 45%, transparent 70%);
            transform: translateX(-120%);
            transition: transform 0.8s ease;
        }
        .pengelola-card:hover .pengelola-shine { transform: translateX(120%); }
        details.menu-group > summary { list-style: none; cursor: pointer; }
        details.menu-group > summary::-webkit-details-marker { display: none; }
        details.menu-group[open] .menu-chevron { transform: rotate(180deg); }
        .menu-chevron { transition: transform 0.2s ease; }
        @media (hover: hover) {
            section [class~="rounded-2xl"][class~="shadow-md"],
            section [class~="rounded-2xl"][class~="shadow-lg"],
            section [class~="rounded-2xl"][class~="border"],
            section [class~="rounded-2xl"][class~="bg-gradient-to-r"],
            section [class~="rounded-3xl"][class~="shadow-lg"],
            section [class~="rounded-3xl"][class~="border"] {
                transition: translate 0.3s ease, box-shadow 0.3s ease, border-color 0.3s ease;
            }
            section [class~="rounded-2xl"][class~="shadow-md"]:hover,
            section [class~="rounded-2xl"][class~="shadow-lg"]:hover,
            section [class~="rounded-2xl"][class~="border"]:hover,
            section [class~="rounded-2xl"][class~="bg-gradient-to-r"]:hover,
            section [class~="rounded-3xl"][class~="shadow-lg"]:hover,
            section [class~="rounded-3xl"][class~="border"]:hover {
                translate: 0 -6px;
                box-shadow: 0 18px 32px -12px rgba(62, 39, 35, 0.3);
                border-color: #c4b5fd;
            }
        }
        @media (prefers-reduced-motion: reduce) {
            section [class~="rounded-2xl"]:hover,
            section [class~="rounded-3xl"]:hover { translate: none !important; }
        }
        @media (prefers-reduced-motion: reduce) {
            .btn-anim, .btn-anim::after { transition: none !important; }
            .btn-anim:hover, .btn-anim:active { transform: none !important; }
            .pengelola-card, .pengelola-foto img, .pengelola-overlay, .pengelola-shine { transition: none !important; }
            .pengelola-card:hover { translate: none !important; }
            .pengelola-card:hover .pengelola-foto img { transform: none !important; }
            .pengelola-card:hover .pengelola-shine { transform: none !important; }
        }
    </style>
    <?= landingAnimAssets($animasi) ?>
</head>
<body class="bg-gray-50 text-gray-900">

<!-- Navbar -->
<nav class="sticky top-0 z-50 bg-purple-50/80 backdrop-blur-md shadow-sm border border-purple-200/50">
    <div class="w-full px-4 sm:px-6 lg:px-8">
        <div class="flex justify-between items-center h-16">
            <div class="flex items-center gap-2">
                <a href="index.php" class="flex items-center gap-2">
                    <?php if (!empty($logoLanding)): ?>
                        <img src="<?= e($logoLanding) ?>" alt="Logo" class="w-10 h-10 object-contain">
                    <?php else: ?>
                        <div class="w-10 h-10 bg-purple-700 rounded-lg flex items-center justify-center text-white font-bold text-sm shadow-md">BU</div>
                    <?php endif; ?>
                    <span class="text-lg font-bold text-purple-800"><?= e($namaWebsiteLanding) ?></span>
                </a>
            </div>
            <div class="hidden md:flex items-center space-x-1 text-sm font-medium">
                <a href="index.php" class="px-3 py-2 rounded-lg bg-purple-100 text-purple-800 shadow-sm transition">Beranda</a>
                <a href="landing/profil.php" class="px-3 py-2 rounded-lg text-brown-700 hover:bg-brown-100 transition">Profil</a>
                <a href="landing/pengelola.php" class="px-3 py-2 rounded-lg text-brown-700 hover:bg-brown-100 transition">Pengelola</a>
                <a href="landing/fasilitas.php" class="px-3 py-2 rounded-lg text-brown-700 hover:bg-brown-100 transition">Fasilitas</a>
                <div class="relative group">
                    <a href="landing/penggunaan.php" class="flex items-center gap-1 px-3 py-2 rounded-lg text-brown-700 hover:bg-purple-100 transition">
                        Penggunaan
                        <i class="bi bi-chevron-down text-[10px] transition-transform duration-200 group-hover:rotate-180"></i>
                    </a>
                    <div class="absolute left-0 top-full hidden group-hover:block pt-2" style="min-width:200px">
                        <div class="bg-white/90 backdrop-blur-md border border-purple-200/50 rounded-lg shadow-lg py-1">
                            <a href="landing/biaya.php" class="block px-4 py-2 text-sm text-brown-700 hover:bg-purple-100">Biaya Penggunaan</a>
                            <a href="landing/izin.php" class="block px-4 py-2 text-sm text-brown-700 hover:bg-purple-100">Izin Penggunaan</a>
                            <a href="landing/data_ajuan.php" class="block px-4 py-2 text-sm text-brown-700 hover:bg-purple-100">Data Ajuan</a>
                        </div>
                    </div>
                </div>
                <a href="landing/peta.php" class="px-3 py-2 rounded-lg text-brown-700 hover:bg-brown-100 transition">Peta Lokasi</a>
                <a href="auth/login.php" target="_blank" class="btn-anim px-4 py-2 bg-purple-700 text-white rounded-lg hover:bg-purple-600 transition shadow-md ml-2">Login</a>
            </div>
            <button class="md:hidden p-2" onclick="document.getElementById('mobileMenu').classList.toggle('hidden')">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/></svg>
            </button>
        </div>
    </div>
    <div id="mobileMenu" class="hidden md:hidden border-t border-purple-200 bg-purple-50/80 pb-4">
        <a href="index.php" class="block px-4 py-2 bg-purple-100 text-purple-800 font-medium">Beranda</a>
        <a href="landing/profil.php" class="block px-4 py-2 text-brown-700 hover:bg-purple-100">Profil</a>
        <a href="landing/pengelola.php" class="block px-4 py-2 text-brown-700 hover:bg-purple-100">Pengelola</a>
        <a href="landing/fasilitas.php" class="block px-4 py-2 text-brown-700 hover:bg-purple-100">Fasilitas</a>
        <details class="menu-group">
            <summary class="flex items-center justify-between px-4 py-2 text-brown-700 hover:bg-purple-100">
                <span>Penggunaan</span>
                <i class="bi bi-chevron-down menu-chevron text-xs"></i>
            </summary>
            <div class="bg-white/60 border-y border-purple-100">
                <a href="landing/penggunaan.php" class="block px-8 py-2 text-sm text-brown-700 hover:bg-purple-100">Ringkasan Penggunaan</a>
                <a href="landing/biaya.php" class="block px-8 py-2 text-sm text-brown-700 hover:bg-purple-100">Biaya Penggunaan</a>
                <a href="landing/izin.php" class="block px-8 py-2 text-sm text-brown-700 hover:bg-purple-100">Izin Penggunaan</a>
                <a href="landing/data_ajuan.php" class="block px-8 py-2 text-sm text-brown-700 hover:bg-purple-100">Data Ajuan</a>
            </div>
        </details>
        <a href="landing/peta.php" class="block px-4 py-2 text-brown-700 hover:bg-purple-100">Peta Lokasi</a>
        <a href="auth/login.php" target="_blank" class="btn-anim block mx-4 mt-2 py-2 bg-purple-700 text-white text-center rounded-lg">Login</a>
    </div>
</nav>

<!-- Hero Section -->
<section class="relative bg-brown-800 text-white overflow-hidden">
    <?php if (!empty($profil['foto'])): ?>
    <div class="absolute inset-0">
        <img src="<?= e($profil['foto']) ?>" alt="Hero" class="w-full h-full object-cover">
        <div class="absolute inset-0 bg-gradient-to-r from-brown-900/80 to-brown-800/70"></div>
    </div>
    <?php endif; ?>
    <?php if (!empty($logoPramukaHero)): ?>
    <div class="pointer-events-none absolute left-1/2 top-1/2 h-[240%] w-[160%] opacity-[0.1]"
         style="background-image:url('<?= e($logoPramukaHero) ?>'); background-repeat:repeat; background-size:120px 120px; background-position:center; transform:translate(-50%, -50%) rotate(-8deg);"></div>
    <?php endif; ?>
    <div class="relative w-full px-4 sm:px-6 lg:px-8 min-h-screen flex flex-col justify-center text-center">
        <h1 class="text-4xl md:text-5xl font-bold mb-6 leading-tight drop-shadow-lg"<?= landingAnimAttr($animasi, 0) ?>>
            <?= e($profil['nama_buper'] ?? 'Bumi Perkemahan Kwartir Cabang Jepara') ?>
        </h1>
        <p class="text-lg text-white max-w-3xl mx-auto mb-8 leading-relaxed drop-shadow"<?= landingAnimAttr($animasi, 1) ?>>
            <?= e(strip_tags($profil['deskripsi'] ?? 'Tempat perkemahan terbaik di Jepara untuk kegiatan Pramuka dan rekreasi alam.')) ?>
        </p>
        <div class="flex flex-wrap justify-center gap-4"<?= landingAnimAttr($animasi, 2) ?>>
            <a href="landing/fasilitas.php" class="btn-anim px-8 py-3 bg-emerald-600 hover:bg-emerald-500 text-white font-semibold rounded-lg shadow-lg transition-colors">Lihat Fasilitas</a>
            <a href="landing/izin.php" class="btn-anim px-8 py-3 bg-purple-700 hover:bg-purple-600 text-white font-semibold rounded-lg shadow-lg transition-colors">Ajukan Izin</a>
        </div>
    </div>
</section>

<!-- Profil Section -->
<section id="profil" class="py-16 bg-white">
    <div class="w-full px-4 sm:px-6 lg:px-8">
        <div class="text-center mb-12"<?= landingAnimAttr($animasi, 0) ?>>
            <h2 class="text-3xl font-bold text-brown-800 mb-2">Tentang Kami</h2>
            <div class="w-20 h-1 bg-gradient-to-r from-brown-700 to-emerald-500 mx-auto rounded"></div>
        </div>
        <div class="space-y-6">
            <div class="bg-gray-100 rounded-2xl p-8"<?= landingAnimAttr($animasi, 1) ?>>
                <h3 class="text-xl font-bold text-brown-700 mb-4">Sejarah</h3>
                <div class="text-gray-600 leading-relaxed text-justify [&_p]:text-justify prose max-w-none"><?= safeHtml($profil['sejarah'] ?? '') ?></div>
            </div>
            <div class="bg-gray-100 rounded-2xl p-8"<?= landingAnimAttr($animasi, 2) ?>>
                <h3 class="text-xl font-bold text-emerald-700 mb-3">Visi</h3>
                <div class="text-gray-600 leading-relaxed text-justify [&_p]:text-justify prose max-w-none"><?= safeHtml($profil['visi'] ?? '') ?></div>
            </div>
            <div class="bg-gray-100 rounded-2xl p-8"<?= landingAnimAttr($animasi, 3) ?>>
                <h3 class="text-xl font-bold text-purple-700 mb-3">Misi</h3>
                <div class="text-gray-600 leading-relaxed text-justify [&_p]:text-justify prose max-w-none"><?= safeHtml($profil['misi'] ?? '') ?></div>
            </div>
        </div>
    </div>
</section>

<!-- Pengelola Section -->
<section id="pengelola" class="py-16 bg-gray-50">
    <div class="w-full px-4 sm:px-6 lg:px-8">
        <div class="text-center mb-12"<?= landingAnimAttr($animasi, 0) ?>>
            <h2 class="text-3xl font-bold text-brown-800 mb-2">Susunan Pengelola</h2>
            <div class="w-20 h-1 bg-gradient-to-r from-brown-700 to-emerald-500 mx-auto rounded"></div>
        </div>
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5 lg:gap-6">
            <?php $i = 1; foreach ($pengelola_list as $p): $nomor = $i; ?>
            <div class="pengelola-card group relative overflow-hidden bg-white rounded-[28px] border border-brown-100/70 p-4 sm:p-5 shadow-[0_12px_32px_-24px_rgba(62,39,35,0.45)]"<?= landingAnimAttr($animasi, $i++) ?>>
                <span class="pointer-events-none absolute -right-10 -top-10 h-32 w-32 rounded-full bg-gradient-to-br from-emerald-100 to-purple-100 opacity-80 blur-2xl"></span>

                <div class="pengelola-foto relative aspect-square w-full overflow-hidden rounded-[20px] bg-gradient-to-br from-purple-600 to-purple-900 text-white">
                    <?php
                    $namaPengelola = $p['nama'] ?? '';
                    if (!empty($p['foto'])): ?>
                        <img src="<?= e($p['foto']) ?>" alt="<?= e($namaPengelola) ?>" class="w-full h-full object-cover" loading="lazy">
                    <?php else:
                        $kataNama = preg_split('/\s+/', trim($namaPengelola));
                        $inisial = strtoupper(substr($kataNama[0] ?? '', 0, 1) . substr($kataNama[1] ?? '', 0, 1));
                        if ($inisial === '') $inisial = 'P';
                    ?>
                        <div class="w-full h-full flex items-center justify-center bg-gradient-to-br from-purple-500 via-purple-600 to-purple-800">
                            <span class="text-6xl font-black tracking-tight text-white/90 drop-shadow-sm"><?= e($inisial) ?></span>
                        </div>
                    <?php endif; ?>

                    <div class="pengelola-overlay pointer-events-none absolute inset-0 opacity-0 bg-gradient-to-t from-purple-950/60 via-transparent to-transparent"></div>
                    <div class="pengelola-shine pointer-events-none absolute inset-y-0 -left-1/2 w-1/2 skew-x-[-18deg]"></div>

                    <span class="absolute left-3 top-3 inline-flex h-7 min-w-7 items-center justify-center rounded-full bg-white/90 px-2 text-[11px] font-bold text-brown-800 shadow-sm backdrop-blur">
                        <?= str_pad((string) $nomor, 2, '0', STR_PAD_LEFT) ?>
                    </span>
                </div>

                <div class="relative px-1 pt-5 pb-1">
                    <h3 class="text-lg font-bold tracking-tight text-brown-900 transition-colors group-hover:text-purple-800">
                        <?= e($p['nama']) ?>
                    </h3>
                    <div class="mt-2 flex items-center gap-2">
                        <span class="h-px w-6 bg-gradient-to-r from-emerald-500 to-purple-400"></span>
                        <p class="text-sm font-semibold text-emerald-700"><?= e($p['jabatan']) ?></p>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
            <?php if (empty($pengelola_list)): ?>
            <div class="col-span-full text-center py-12 text-gray-400">
                <i class="bi bi-people text-4xl block mb-2"></i>
                Belum ada data pengelola.
            </div>
            <?php endif; ?>
        </div>
        <div class="text-center mt-10"<?= landingAnimAttr($animasi, 4) ?>>
            <a href="landing/pengelola.php" class="btn-anim inline-block px-7 py-3 bg-brown-700 hover:bg-brown-600 text-white font-semibold rounded-lg shadow-lg transition-colors">Lihat Semua Pengelola</a>
        </div>
    </div>
</section>

<!-- Fasilitas Section -->
<section id="fasilitas" class="py-16 bg-white">
    <div class="w-full px-4 sm:px-6 lg:px-8">
        <div class="text-center mb-12"<?= landingAnimAttr($animasi, 0) ?>>
            <h2 class="text-3xl font-bold text-brown-800 mb-2">Fasilitas Kami</h2>
            <div class="w-20 h-1 bg-gradient-to-r from-brown-700 to-emerald-500 mx-auto rounded"></div>
        </div>
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5 lg:gap-6">
            <?php $i = 1; foreach ($fasilitas_list as $f): ?>
            <div class="bg-white rounded-2xl shadow-md border border-gray-200 overflow-hidden hover:shadow-lg transition-shadow"<?= landingAnimAttr($animasi, $i++) ?>>
                <?php if (!empty($f['gambar'])): ?>
                <div class="h-48 overflow-hidden bg-emerald-50">
                    <img src="<?= e($f['gambar']) ?>" alt="Gambar" class="w-full h-full object-cover">
                </div>
                <?php endif; ?>
                <div class="p-6">
                <h3 class="text-lg font-bold text-brown-800 mb-2"><?= e($f['nama_fasilitas']) ?></h3>
                <p class="text-gray-600 text-sm leading-relaxed text-justify mb-3"><?= e($f['deskripsi']) ?></p>
                <span class="px-2 py-1 text-xs font-semibold rounded-full <?= e($f['status'] === 'tersedia' ? 'bg-emerald-100 text-emerald-700' : 'bg-red-100 text-red-700') ?>"><?= e(ucfirst(str_replace('_', ' ', $f['status'] ?? 'tersedia'))) ?></span>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
        <div class="text-center mt-10"<?= landingAnimAttr($animasi, 4) ?>>
            <a href="landing/fasilitas.php" class="btn-anim inline-block px-7 py-3 bg-emerald-600 hover:bg-emerald-500 text-white font-semibold rounded-lg shadow-lg transition-colors">Lihat Semua Fasilitas</a>
        </div>
    </div>
</section>

<!-- Biaya Ringkas -->
<section class="bg-brown-800 text-white">
    <div class="w-full px-4 sm:px-6 lg:px-8">
        <div class="text-center mb-12"<?= landingAnimAttr($animasi, 0) ?>>
            <h2 class="text-3xl font-bold mb-2">Biaya Penggunaan</h2>
            <div class="w-20 h-1 bg-white/50 mx-auto rounded"></div>
        </div>
        <div class="grid md:grid-cols-4 gap-6">
            <?php $i = 1; foreach ($biaya_list as $b): ?>
            <div class="bg-white/10 backdrop-blur-sm rounded-2xl p-6 border border-white/20 hover:bg-white/20 transition"<?= landingAnimAttr($animasi, $i++) ?>>
                <h3 class="text-lg font-bold mb-2"><?= e($b['nama_biaya']) ?></h3>
                <p class="text-2xl font-bold text-emerald-300 mb-1"><?= formatRupiah($b['harga_dasar'] ?? $b['harga']) ?></p>
                <p class="text-sm text-white/80 mb-1"><?= e($b['satuan']) ?></p>
                <p class="text-xs text-white/60"><?= e($b['deskripsi']) ?></p>
            </div>
            <?php endforeach; ?>
        </div>
        <div class="text-center mt-8"<?= landingAnimAttr($animasi, 5) ?>>
            <a href="landing/biaya.php" class="btn-anim px-6 py-3 bg-white text-brown-800 font-semibold rounded-lg hover:bg-gray-100 transition shadow-lg">Lihat Semua Biaya</a>
        </div>
    </div>
</section>

<!-- Peta Lokasi -->
<section id="peta" class="py-16 bg-gray-50">
    <div class="w-full px-4 sm:px-6 lg:px-8">
        <div class="text-center mb-12"<?= landingAnimAttr($animasi, 0) ?>>
            <h2 class="text-3xl font-bold text-brown-800 mb-2">Peta Lokasi</h2>
            <div class="w-20 h-1 bg-gradient-to-r from-brown-700 to-emerald-500 mx-auto rounded"></div>
            <p class="text-gray-600 mt-4"><?= e($profil['alamat'] ?? '') ?></p>
        </div>
        <div class="rounded-2xl overflow-hidden shadow-lg border border-gray-200 h-96"<?= landingAnimAttr($animasi, 1) ?>>
            <?php
            $lat = $profil['latitude'] ?? '-6.5453';
            $lng = $profil['longitude'] ?? '110.9543';
            ?>
            <iframe
                width="100%"
                height="100%"
                style="border:0"
                loading="lazy"
                referrerpolicy="no-referrer-when-downgrade"
                src="https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d3965.123456789!2d<?= e($lng) ?>!3d<?= e($lat) ?>!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x0%3A0x0!2zNsKwMzInNDMuMSJTIDExMMKwNTcnMTUuNSJF!5e0!3m2!1sid!2sid!4v1234567890!5m2!1sid!2sid">
            </iframe>
        </div>
    </div>
</section>

<!-- Footer -->
<footer class="relative overflow-hidden bg-gradient-to-br from-purple-950 via-purple-900 to-purple-800 text-white py-12 border-t border-purple-700/40">
    <?php if (!empty($logoWosmLanding)): ?>
    <div class="pointer-events-none absolute inset-0 opacity-[0.1]"
         style="background-image:url('<?= e($logoWosmLanding) ?>'); background-repeat:repeat; background-size:64px 64px; background-position:0 0;"></div>
    <?php endif; ?>
    <div class="relative w-full px-4 sm:px-6 lg:px-8">
        <div class="grid md:grid-cols-3 gap-8">
            <div>
                <h3 class="text-xl font-bold mb-4"><?= e($profil['nama_buper'] ?? 'Buper Jepara') ?></h3>
                <p class="text-purple-200 text-sm leading-relaxed">
                    <?= e($tentangSingkat) ?>
                </p>
            </div>
            <div>
                <h4 class="font-bold mb-4">Menu Cepat</h4>
                <ul class="space-y-2 text-sm text-purple-200">
                    <li><a href="landing/profil.php" class="hover:text-white transition">Profil</a></li>
                    <li><a href="landing/pengelola.php" class="hover:text-white transition">Pengelola</a></li>
                    <li><a href="landing/fasilitas.php" class="hover:text-white transition">Fasilitas</a></li>
                    <li><a href="landing/biaya.php" class="hover:text-white transition">Biaya Penggunaan</a></li>
                </ul>
            </div>
            <div>
                <h4 class="font-bold mb-4">Kontak</h4>
                <ul class="space-y-2 text-sm text-purple-200">
                    <li><i class="bi bi-telephone mr-2"></i><?= e($profil['telepon'] ?? '') ?></li>
                    <li><i class="bi bi-envelope mr-2"></i><?= e($profil['email'] ?? '') ?></li>
                    <li><i class="bi bi-geo-alt mr-2"></i><?= e($profil['alamat'] ?? '') ?></li>
                </ul>
            </div>
        </div>
        <div class="border-t border-purple-700 mt-8 pt-8 text-center text-sm text-purple-300">
            &copy; <?= date('Y') ?> <?= e($profil['nama_buper'] ?? 'Buper Jepara') ?>. All rights reserved.
        </div>
    </div>
</footer>

<?php include __DIR__ . '/landing/whatsapp_float.php'; ?>

<!-- Back to Top -->
<button onclick="window.scrollTo({top:0,behavior:'smooth'})" id="backToTop" class="btn-anim fixed bottom-6 right-6 z-50 w-10 h-10 rounded-full bg-purple-700 text-white shadow-lg hover:bg-purple-600 transition-opacity opacity-0 invisible flex items-center justify-center" style="transition: opacity 0.3s, visibility 0.3s, transform 0.25s, box-shadow 0.25s">
    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 10l7-7m0 0l7 7m-7-7v18"/></svg>
</button>
<script>
window.addEventListener('scroll', function() {
    var btn = document.getElementById('backToTop');
    if (window.scrollY > 300) {
        btn.classList.remove('opacity-0', 'invisible');
    } else {
        btn.classList.add('opacity-0', 'invisible');
    }
});
</script>
</body>
</html>

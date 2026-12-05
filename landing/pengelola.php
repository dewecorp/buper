<?php
require_once __DIR__ . '/../config/koneksi.php';

$q = mysqli_query($conn, "SELECT * FROM profil WHERE id = 1");
$profil = mysqli_fetch_assoc($q);

$q_pengelola = mysqli_query($conn, "SELECT * FROM pengelola WHERE status='aktif' ORDER BY urutan ASC");
$pengelola_list = [];
while ($row = mysqli_fetch_assoc($q_pengelola)) $pengelola_list[] = $row;
$logoPengelola = getPengaturan($conn, 'logo');
$namaWebPengelola = getPengaturan($conn, 'nama_website') ?: 'Buper Jepara';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($namaWebPengelola) ?> | Pengelola</title>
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
    <?php if (!empty($logoPengelola)): ?>
    <link rel="icon" href="../<?= e($logoPengelola) ?>">
    <?php endif; ?>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet">
    <style>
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
        @media (prefers-reduced-motion: reduce) {
            .pengelola-card, .pengelola-foto img, .pengelola-overlay, .pengelola-shine { transition: none !important; }
            .pengelola-card:hover { translate: none !important; }
            .pengelola-card:hover .pengelola-foto img { transform: none !important; }
            .pengelola-card:hover .pengelola-shine { transform: none !important; }
        }
    </style>
</head>
<body class="bg-gray-50">
<?php include __DIR__ . '/navbar.php'; ?>

<?php
$pageTitle = 'Susunan Pengelola';
$pageSubtitle = 'Seluruh pengelola Bumi Perkemahan Kwartir Cabang Jepara.';
$pageIcon = 'bi-people-fill';
include __DIR__ . '/page_header.php';
?>

<section class="py-16">
    <div class="w-full px-4 sm:px-6 lg:px-8">
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5 lg:gap-6">
            <?php foreach ($pengelola_list as $i => $p): ?>
            <div class="pengelola-card group relative overflow-hidden bg-white rounded-[28px] border border-brown-100/70 p-4 sm:p-5 shadow-[0_12px_32px_-24px_rgba(62,39,35,0.45)]">
                <span class="pointer-events-none absolute -right-10 -top-10 h-32 w-32 rounded-full bg-gradient-to-br from-emerald-100 to-purple-100 opacity-80 blur-2xl"></span>

                <div class="pengelola-foto relative aspect-square w-full overflow-hidden rounded-[20px] bg-gradient-to-br from-purple-600 to-purple-900 text-white">
                    <?php
                    $namaPengelola = $p['nama'] ?? '';
                    if (!empty($p['foto'])): ?>
                        <img src="../<?= e($p['foto']) ?>" alt="<?= e($namaPengelola) ?>" class="w-full h-full object-cover" loading="lazy">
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
                        <?= str_pad((string) ($i + 1), 2, '0', STR_PAD_LEFT) ?>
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
    </div>
</section>

<?php include __DIR__ . '/footer.php'; ?>
<!-- Back to Top -->
<button onclick="window.scrollTo({top:0,behavior:'smooth'})" id="backToTop" class="fixed bottom-6 right-6 z-50 w-10 h-10 rounded-full bg-purple-700 text-white shadow-lg hover:bg-purple-600 transition-opacity opacity-0 invisible flex items-center justify-center" style="transition: opacity 0.3s, visibility 0.3s">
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

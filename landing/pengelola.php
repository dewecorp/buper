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
            transition: translate 0.3s ease, box-shadow 0.3s ease, border-color 0.3s ease;
        }
        .pengelola-card:hover {
            translate: 0 -6px;
            box-shadow: 0 18px 32px -12px rgba(62, 39, 35, 0.3);
            border-color: #bcaaa4;
        }
        .pengelola-foto img { transition: transform 0.5s ease; }
        .pengelola-card:hover .pengelola-foto img { transform: scale(1.07); }
        @media (prefers-reduced-motion: reduce) {
            .pengelola-card, .pengelola-foto img { transition: none !important; }
            .pengelola-card:hover { translate: none !important; }
            .pengelola-card:hover .pengelola-foto img { transform: none !important; }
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
        <div class="grid md:grid-cols-3 gap-8">
            <?php foreach ($pengelola_list as $p): ?>
            <div class="pengelola-card bg-white rounded-2xl shadow-md border border-gray-200 p-5 min-h-[400px] flex flex-col text-center">
                <div class="pengelola-foto w-full aspect-square rounded-xl bg-brown-700 flex items-center justify-center text-white overflow-hidden shadow-sm">
                    <?php if (!empty($p['foto'])): ?>
                        <img src="../<?= e($p['foto']) ?>" alt="<?= e($p['nama']) ?>" class="w-full h-full object-cover">
                    <?php else: ?>
                        <i class="bi bi-person-fill text-7xl"></i>
                    <?php endif; ?>
                </div>
                <div class="pt-5 pb-1 flex-1 flex flex-col items-center justify-center">
                    <h3 class="text-lg font-bold text-brown-800"><?= e($p['nama']) ?></h3>
                    <p class="text-emerald-600 font-medium text-sm"><?= e($p['jabatan']) ?></p>
                </div>
            </div>
            <?php endforeach; ?>
            <?php if (empty($pengelola_list)): ?>
            <div class="col-span-3 text-center py-12 text-gray-400">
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

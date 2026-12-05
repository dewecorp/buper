<?php
require_once __DIR__ . '/../config/koneksi.php';

$q = mysqli_query($conn, "SELECT * FROM profil WHERE id = 1");
$profil = mysqli_fetch_assoc($q);

$q_fasilitas = mysqli_query($conn, "SELECT * FROM fasilitas ORDER BY nama_fasilitas ASC");
$fasilitas_list = [];
while ($row = mysqli_fetch_assoc($q_fasilitas)) $fasilitas_list[] = $row;

$logoFasilitas = getPengaturan($conn, 'logo');
$namaWebFasilitas = getPengaturan($conn, 'nama_website') ?: 'Buper Jepara';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($namaWebFasilitas) ?> | Fasilitas</title>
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
    <?php if (!empty($logoFasilitas)): ?>
    <link rel="icon" href="../<?= e($logoFasilitas) ?>">
    <?php endif; ?>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        .fasilitas-card {
            transition: translate 0.3s ease, box-shadow 0.3s ease, border-color 0.3s ease;
        }
        .fasilitas-card:hover {
            translate: 0 -6px;
            box-shadow: 0 18px 32px -12px rgba(62, 39, 35, 0.3);
            border-color: #bcaaa4;
        }
        .fasilitas-foto img,
        .fasilitas-foto i { transition: transform 0.5s ease; }
        .fasilitas-card:hover .fasilitas-foto img,
        .fasilitas-card:hover .fasilitas-foto i { transform: scale(1.07); }
        @media (prefers-reduced-motion: reduce) {
            .fasilitas-card, .fasilitas-foto img, .fasilitas-foto i { transition: none !important; }
            .fasilitas-card:hover { translate: none !important; }
            .fasilitas-card:hover .fasilitas-foto img,
            .fasilitas-card:hover .fasilitas-foto i { transform: none !important; }
        }
    </style>
</head>
<body class="bg-gray-50">
<?php include __DIR__ . '/navbar.php'; ?>

<?php
$pageTitle = 'Fasilitas Buper';
$pageSubtitle = 'Berikut adalah fasilitas yang tersedia di Bumi Perkemahan.';
$pageIcon = 'bi-building';
include __DIR__ . '/page_header.php';
?>

<section class="py-16">
    <div class="w-full px-4 sm:px-6 lg:px-8">
        <?php if (empty($fasilitas_list)): ?>
        <div class="text-center py-12 text-gray-400">
            <i class="bi bi-building text-4xl block mb-2"></i>
            Belum ada data fasilitas.
        </div>
        <?php else: ?>
        <div class="grid md:grid-cols-3 gap-6">
            <?php foreach ($fasilitas_list as $f): ?>
            <?php $status = $f['status'] ?? 'tersedia'; ?>
            <div class="fasilitas-card bg-white rounded-2xl shadow-md border border-gray-200 overflow-hidden">
                <?php if (!empty($f['gambar'])): ?>
                <div class="fasilitas-foto h-56 overflow-hidden bg-emerald-50">
                    <img src="../<?= e($f['gambar']) ?>" alt="<?= e($f['nama_fasilitas']) ?>" class="w-full h-full object-cover" loading="lazy">
                </div>
                <?php else: ?>
                <div class="fasilitas-foto h-56 bg-emerald-50 flex items-center justify-center text-emerald-300">
                    <i class="bi <?= e($f['icon'] ?? 'bi-building') ?> text-6xl"></i>
                </div>
                <?php endif; ?>
                <div class="p-6">
                    <h2 class="text-lg font-bold text-brown-800 mb-2"><?= e($f['nama_fasilitas']) ?></h2>
                    <p class="text-gray-600 text-sm leading-relaxed text-justify mb-3"><?= e($f['deskripsi']) ?></p>
                    <span class="px-2 py-1 text-xs font-semibold rounded-full <?= e($status === 'tersedia' ? 'bg-emerald-100 text-emerald-700' : 'bg-red-100 text-red-700') ?>"><?= e(ucfirst(str_replace('_', ' ', $status))) ?></span>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>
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

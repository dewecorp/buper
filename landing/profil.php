<?php
require_once __DIR__ . '/../config/koneksi.php';

$profil = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM profil WHERE id = 1"));
$logoProfil = getPengaturan($conn, 'logo');
$namaWebProfil = getPengaturan($conn, 'nama_website') ?: 'Buper Jepara';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($namaWebProfil) ?> | Profil</title>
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
    <?php if (!empty($logoProfil)): ?>
    <link rel="icon" href="../<?= e($logoProfil) ?>">
    <?php endif; ?>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet">
</head>
<body class="bg-gray-50">
<?php include __DIR__ . '/navbar.php'; ?>

<?php
$pageTitle = 'Profil Buper';
$pageSubtitle = 'Mengenal sejarah, visi, dan misi Bumi Perkemahan Kwartir Cabang Jepara.';
$pageIcon = 'bi-book-half';
include __DIR__ . '/page_header.php';
?>

<section class="py-16">
    <div class="w-full px-4 sm:px-6 lg:px-8">
        <div class="bg-white rounded-3xl shadow-lg border border-gray-200 overflow-hidden mb-8">
            <div class="grid md:grid-cols-5">
                <?php if (!empty($profil['foto'])): ?>
                <div class="md:col-span-2 h-64 md:h-auto bg-brown-100">
                    <img src="../<?= e($profil['foto']) ?>" alt="<?= e($profil['nama_buper'] ?? 'Buper') ?>" class="w-full h-full object-cover">
                </div>
                <?php endif; ?>
                <div class="<?= !empty($profil['foto']) ? 'md:col-span-3' : 'md:col-span-5' ?> p-8 md:p-10 flex flex-col justify-center">
                    <span class="inline-flex items-center gap-2 self-start px-3 py-1 rounded-full bg-emerald-50 text-emerald-700 text-xs font-semibold mb-4">
                        <i class="bi bi-geo-alt-fill"></i> Jepara, Jawa Tengah
                    </span>
                    <h2 class="text-2xl md:text-3xl font-bold text-brown-800 mb-3"><?= e($profil['nama_buper'] ?? 'Buper Jepara') ?></h2>
                    <p class="text-gray-600 leading-relaxed text-justify">
                        <?= e(strip_tags($profil['deskripsi'] ?? '')) ?>
                    </p>
                </div>
            </div>
        </div>

        <div class="space-y-6">
            <div class="bg-white rounded-2xl shadow-md border border-gray-200 p-8">
                <div class="flex items-center gap-3 mb-4">
                    <div class="w-11 h-11 rounded-xl bg-brown-100 text-brown-700 flex items-center justify-center">
                        <i class="bi bi-clock-history text-xl"></i>
                    </div>
                    <h3 class="text-xl font-bold text-brown-800">Sejarah</h3>
                </div>
                <div class="text-gray-600 leading-relaxed text-justify [&_p]:text-justify prose max-w-none"><?= safeHtml($profil['sejarah'] ?? '') ?></div>
            </div>

            <div class="grid md:grid-cols-2 gap-6">
                <div class="bg-white rounded-2xl shadow-md border border-gray-200 p-8">
                    <div class="flex items-center gap-3 mb-4">
                        <div class="w-11 h-11 rounded-xl bg-emerald-100 text-emerald-600 flex items-center justify-center">
                            <i class="bi bi-eye-fill text-xl"></i>
                        </div>
                        <h3 class="text-xl font-bold text-emerald-700">Visi</h3>
                    </div>
                    <div class="text-gray-600 leading-relaxed text-justify [&_p]:text-justify prose max-w-none"><?= safeHtml($profil['visi'] ?? '') ?></div>
                </div>

                <div class="bg-white rounded-2xl shadow-md border border-gray-200 p-8">
                    <div class="flex items-center gap-3 mb-4">
                        <div class="w-11 h-11 rounded-xl bg-purple-100 text-purple-600 flex items-center justify-center">
                            <i class="bi bi-bullseye text-xl"></i>
                        </div>
                        <h3 class="text-xl font-bold text-purple-700">Misi</h3>
                    </div>
                    <div class="text-gray-600 leading-relaxed text-justify [&_p]:text-justify prose max-w-none"><?= safeHtml($profil['misi'] ?? '') ?></div>
                </div>
            </div>
        </div>
    </div>
</section>

<?php include __DIR__ . '/footer.php'; ?>
</body>
</html>

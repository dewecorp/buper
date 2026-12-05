<?php
require_once __DIR__ . '/../config/koneksi.php';

$profil = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM profil WHERE id = 1"));
$logoPenggunaan = getPengaturan($conn, 'logo');
$namaWebPenggunaan = getPengaturan($conn, 'nama_website') ?: 'Buper Jepara';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($namaWebPenggunaan) ?> | Penggunaan</title>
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
    <?php if (!empty($logoPenggunaan)): ?>
    <link rel="icon" href="../<?= e($logoPenggunaan) ?>">
    <?php endif; ?>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet">
</head>
<body class="bg-gray-50">
<?php include __DIR__ . '/navbar.php'; ?>

<?php
$pageTitle = 'Penggunaan Buper';
$pageSubtitle = 'Informasi biaya, alur pengajuan izin, dan status ajuan penggunaan Bumi Perkemahan.';
$pageIcon = 'bi-clipboard-check';
include __DIR__ . '/page_header.php';
?>

<section class="py-16">
    <div class="w-full px-4 sm:px-6 lg:px-8">
        <div class="grid md:grid-cols-3 gap-6">
            <a href="biaya.php" class="group bg-white rounded-2xl shadow-md border border-gray-200 p-7 hover:shadow-xl hover:-translate-y-1 transition-all">
                <div class="w-12 h-12 rounded-xl bg-emerald-100 text-emerald-600 flex items-center justify-center mb-5 group-hover:bg-emerald-600 group-hover:text-white transition-colors">
                    <i class="bi bi-cash-coin text-xl"></i>
                </div>
                <h2 class="text-lg font-bold text-brown-800 mb-2">Biaya Penggunaan</h2>
                <p class="text-gray-600 text-sm leading-relaxed mb-5">Daftar biaya sewa fasilitas, kegiatan, dan layanan Buper.</p>
                <span class="inline-flex items-center gap-1 text-sm font-semibold text-emerald-700">Lihat biaya <i class="bi bi-arrow-right group-hover:translate-x-1 transition-transform"></i></span>
            </a>

            <a href="izin.php" class="group bg-white rounded-2xl shadow-md border border-gray-200 p-7 hover:shadow-xl hover:-translate-y-1 transition-all">
                <div class="w-12 h-12 rounded-xl bg-purple-100 text-purple-600 flex items-center justify-center mb-5 group-hover:bg-purple-600 group-hover:text-white transition-colors">
                    <i class="bi bi-file-earmark-text text-xl"></i>
                </div>
                <h2 class="text-lg font-bold text-brown-800 mb-2">Izin Penggunaan</h2>
                <p class="text-gray-600 text-sm leading-relaxed mb-5">Ajukan permohonan izin penggunaan Buper secara online.</p>
                <span class="inline-flex items-center gap-1 text-sm font-semibold text-purple-700">Ajukan izin <i class="bi bi-arrow-right group-hover:translate-x-1 transition-transform"></i></span>
            </a>

            <a href="data_ajuan.php" class="group bg-white rounded-2xl shadow-md border border-gray-200 p-7 hover:shadow-xl hover:-translate-y-1 transition-all">
                <div class="w-12 h-12 rounded-xl bg-brown-100 text-brown-700 flex items-center justify-center mb-5 group-hover:bg-brown-700 group-hover:text-white transition-colors">
                    <i class="bi bi-search text-xl"></i>
                </div>
                <h2 class="text-lg font-bold text-brown-800 mb-2">Data Ajuan</h2>
                <p class="text-gray-600 text-sm leading-relaxed mb-5">Cek status dan cetak bukti ajuan izin penggunaan.</p>
                <span class="inline-flex items-center gap-1 text-sm font-semibold text-brown-700">Cek status <i class="bi bi-arrow-right group-hover:translate-x-1 transition-transform"></i></span>
            </a>
        </div>

        <div class="mt-10 bg-gradient-to-r from-brown-800 to-purple-900 rounded-2xl p-8 text-white">
            <div class="flex flex-col md:flex-row md:items-center justify-between gap-6">
                <div>
                    <h2 class="text-xl font-bold mb-2">Butuh bantuan?</h2>
                    <p class="text-white/70 text-sm">Hubungi pengelola Buper untuk informasi ketersediaan dan jadwal.</p>
                </div>
                <a href="peta.php" class="inline-flex items-center gap-2 px-5 py-2.5 rounded-lg bg-white text-brown-800 font-semibold text-sm hover:bg-gray-100 transition shrink-0">
                    <i class="bi bi-geo-alt-fill"></i> Lihat Lokasi
                </a>
            </div>
        </div>
    </div>
</section>

<?php include __DIR__ . '/footer.php'; ?>
</body>
</html>

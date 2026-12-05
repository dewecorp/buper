<?php
require_once __DIR__ . '/../config/koneksi.php';
$profil = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM profil WHERE id = 1"));
$logoAjuan = getPengaturan($conn, 'logo');
$namaWebAjuan = getPengaturan($conn, 'nama_website') ?: 'Buper Jepara';

$search = trim((string) ($_GET['cari'] ?? ''));
$izin_list = [];
$terlaluPendek = false;

// Halaman publik tidak boleh membuang seluruh data pemohon. Wajib cari (min. 3 karakter)
// dan hanya kolom non-sensitif yang diambil/ditampilkan.
if ($search !== '') {
    $searchLen = function_exists('mb_strlen') ? mb_strlen($search) : strlen($search);
    if ($searchLen < 3) {
        $terlaluPendek = true;
    } else {
        $like = '%' . $search . '%';
        $stmt = mysqli_prepare($conn, "SELECT id, nama_peminjam, organisasi, nama_kegiatan, bentuk_kegiatan, tanggal_mulai, tanggal_selesai, jumlah_peserta, status, created_at FROM izin_penggunaan WHERE nama_peminjam LIKE ? OR organisasi LIKE ? OR nama_kegiatan LIKE ? ORDER BY created_at DESC LIMIT 50");
        if ($stmt) {
            mysqli_stmt_bind_param($stmt, 'sss', $like, $like, $like);
            mysqli_stmt_execute($stmt);
            $q = mysqli_stmt_get_result($stmt);
            while ($row = mysqli_fetch_assoc($q)) $izin_list[] = $row;
            mysqli_stmt_close($stmt);
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($namaWebAjuan) ?> | Data Ajuan</title>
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
    <?php if (!empty($logoAjuan)): ?>
    <link rel="icon" href="../<?= e($logoAjuan) ?>">
    <?php endif; ?>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:ital,wght@0,200..800;1,200..800&display=swap" rel="stylesheet">
    <style>
        html { scroll-behavior: smooth; }
        body { font-family: 'Plus Jakarta Sans', sans-serif; }
    </style>
</head>
<body class="bg-gray-50">
<?php include __DIR__ . '/navbar.php'; ?>

<?php
$pageTitle = 'Data Ajuan Penggunaan';
$pageSubtitle = 'Cari status pengajuan izin penggunaan Buper Anda.';
$pageIcon = 'bi-file-earmark-search';
include __DIR__ . '/page_header.php';
?>

<section class="py-16">
    <div class="w-full px-4 sm:px-6 lg:px-8">
        <div class="max-w-xl mx-auto mb-6">
            <form method="GET" class="flex gap-2">
                <input type="text" name="cari" value="<?= e($search) ?>" minlength="3" required placeholder="Cari nama, organisasi, atau nama kegiatan..." class="flex-1 border border-gray-300 rounded-lg px-4 py-2.5 focus:ring-2 focus:ring-purple-500 focus:border-purple-500 outline-none text-sm">
                <button type="submit" class="px-5 py-2.5 bg-purple-700 text-white rounded-lg hover:bg-purple-600 transition shadow-md font-medium text-sm"><i class="bi bi-search mr-1"></i>Cari</button>
            </form>
            <p class="text-xs text-gray-500 mt-2">Masukkan minimal 3 karakter. Data kontak tidak ditampilkan untuk melindungi privasi pemohon.</p>
        </div>

        <?php if ($terlaluPendek): ?>
            <div class="text-center py-12 text-gray-500">
                <i class="bi bi-info-circle text-4xl block mb-3"></i>
                <p>Kata kunci minimal 3 karakter.</p>
            </div>
        <?php elseif ($search === ''): ?>
            <div class="text-center py-12 text-gray-500">
                <i class="bi bi-search text-5xl block mb-3"></i>
                <p>Silakan cari data ajuan berdasarkan nama, organisasi, atau nama kegiatan.</p>
            </div>
        <?php elseif (empty($izin_list)): ?>
            <div class="text-center py-12 text-gray-500">
                <i class="bi bi-inbox text-5xl block mb-3"></i>
                <p>Tidak ditemukan data untuk pencarian "<strong><?= e($search) ?></strong>".</p>
            </div>
        <?php else: ?>
            <div class="mb-2 text-sm text-gray-500">Menampilkan <?= count($izin_list) ?> data</div>
            <div class="bg-white rounded-2xl shadow-md border border-gray-200">
                <div class="overflow-x-auto">
                    <table class="w-full table-auto">
                        <thead>
                            <tr class="bg-gray-100 text-gray-600 text-sm leading-normal">
                                <th class="py-3 px-4 text-left w-10">No</th>
                                <th class="py-3 px-4 text-left w-48">Nama</th>
                                <th class="py-3 px-4 text-left w-44">Nama Kegiatan</th>
                                <th class="py-3 px-4 text-left w-28">Bentuk Kegiatan</th>
                                <th class="py-3 px-4 text-left w-36">Organisasi</th>
                                <th class="py-3 px-4 text-left w-52">Tanggal</th>
                                <th class="py-3 px-4 text-center w-16">Peserta</th>
                                <th class="py-3 px-4 text-center w-24">Status</th>
                            </tr>
                        </thead>
                        <tbody class="text-gray-700">
                            <?php foreach ($izin_list as $i => $row): ?>
                            <?php
                                $sc = 'bg-gray-100 text-gray-700';
                                if ($row['status'] === 'pending') $sc = 'bg-yellow-100 text-yellow-700';
                                elseif ($row['status'] === 'disetujui') $sc = 'bg-emerald-100 text-emerald-700';
                                elseif ($row['status'] === 'ditolak') $sc = 'bg-red-100 text-red-700';
                                elseif ($row['status'] === 'selesai') $sc = 'bg-blue-100 text-blue-700';
                                $bk = $row['bentuk_kegiatan'] ?? '';
                                if ($bk === 'perkemahan') $bk = 'Perkemahan';
                                elseif ($bk === 'outbond') $bk = 'Out Bond';
                                elseif ($bk === 'outdoor_project') $bk = 'Outdoor Project';
                                elseif ($bk === 'lainnya') $bk = 'Lainnya';
                            ?>
                            <tr class="border-b border-gray-100 hover:bg-gray-50">
                                <td class="py-3 px-4 font-medium"><?= $i + 1 ?></td>
                                <td class="py-3 px-4 font-medium whitespace-nowrap"><?= e($row['nama_peminjam']) ?></td>
                                <td class="py-3 px-4"><?= e($row['nama_kegiatan'] ?? '-') ?></td>
                                <td class="py-3 px-4"><?= e($bk) ?></td>
                                <td class="py-3 px-4"><?= e($row['organisasi'] ?? '-') ?></td>
                                <td class="py-3 px-4 text-sm whitespace-nowrap"><?= e(formatTanggal($row['tanggal_mulai'])) ?> - <?= e(formatTanggal($row['tanggal_selesai'])) ?></td>
                                <td class="py-3 px-4 text-center"><?= e($row['jumlah_peserta']) ?></td>
                                <td class="py-3 px-4 text-center"><span class="px-2 py-1 text-xs font-semibold rounded-full <?= $sc ?>"><?= e(ucfirst($row['status'])) ?></span></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
            <div class="mt-4 text-sm text-gray-500">
                <i class="bi bi-info-circle mr-1"></i>Untuk mengubah data, mengganti surat, atau mencetak bukti, hubungi pengelola Buper.
            </div>
        <?php endif; ?>
    </div>
</section>

<?php include __DIR__ . '/footer.php'; ?>
</body>
</html>

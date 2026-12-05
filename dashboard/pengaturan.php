<?php
require_once __DIR__ . '/../config/koneksi.php';
if (!isLogin()) redirect('../auth/login.php');
if (!isAdmin()) { redirect('../dashboard/'); }

$title = "Data Pengaturan";
include __DIR__ . '/header.php';
include __DIR__ . '/sidebar.php';

// Pengaturan teks halaman izin mungkin belum ada di database hosting,
// karena update sistem hanya menyalin file (tanpa migrasi SQL). Buat otomatis.
$izinDefault = getTeksIzin($conn);
$izinRows = [
    ['izin_judul', $izinDefault['judul'], 'Judul halaman izin penggunaan'],
    ['izin_subjudul', $izinDefault['subjudul'], 'Subjudul halaman izin penggunaan'],
    ['izin_informasi', $izinDefault['informasi'], 'Informasi izin penggunaan (salam, pengantar, instruksi)'],
];
ensurePengaturanDefaults($conn, $izinRows);

$q = mysqli_query($conn, "SELECT * FROM pengaturan ORDER BY id ASC");
$settings = [];
while ($row = mysqli_fetch_assoc($q)) $settings[] = $row;

// Fallback: pastikan field izin tetap tampil walau baris DB gagal dibuat.
$existingKeys = array_column($settings, 'nama_pengaturan');
foreach ($izinRows as $row) {
    if (!in_array($row[0], $existingKeys, true)) {
        $settings[] = ['nama_pengaturan' => $row[0], 'nilai' => $row[1], 'keterangan' => $row[2]];
    }
}

// Cari nilai pengaturan
$logoVal = $logoPramukaVal = $logoWosmVal = '';
foreach ($settings as $s) {
    if ($s['nama_pengaturan'] === 'logo') $logoVal = $s['nilai'];
    if ($s['nama_pengaturan'] === 'logo_pramuka') $logoPramukaVal = $s['nilai'];
    if ($s['nama_pengaturan'] === 'logo_wosm') $logoWosmVal = $s['nilai'];
}

// Nilai animasi landing (default bila belum ada di database)
$anim = [
    'animasi_aktif'  => '1',
    'animasi_tipe'   => 'fade-up',
    'animasi_durasi' => '700',
    'animasi_delay'  => '100',
    'animasi_sekali' => '1',
];
foreach ($settings as $s) {
    if (array_key_exists($s['nama_pengaturan'], $anim)) {
        $anim[$s['nama_pengaturan']] = $s['nilai'];
    }
}
$animKeys = array_keys($anim);
$tipeAnimasi = [
    'fade-up'     => 'Fade Up (naik + memudar)',
    'fade-in'     => 'Fade In (memudar saja)',
    'slide-left'  => 'Slide Left (dari kiri)',
    'slide-right' => 'Slide Right (dari kanan)',
    'zoom-in'     => 'Zoom In (membesar)',
];
if (!isset($tipeAnimasi[$anim['animasi_tipe']])) $anim['animasi_tipe'] = 'fade-up';
?>

<main class="flex-1 p-6 bg-gray-100">
    <div class="flex justify-between items-center mb-6">
        <div>
            <h1 class="text-2xl font-semibold text-gray-800">Data Pengaturan</h1>
            <p class="text-sm text-gray-500">Kelola pengaturan website Buper.</p>
        </div>
        <button onclick="saveSettings()" class="bg-emerald-600 text-white px-4 py-2 rounded-lg shadow hover:bg-emerald-700 transition-colors">
            Simpan Semua
        </button>
    </div>

    <form id="pengaturanForm" enctype="multipart/form-data">
        <input type="hidden" name="action" value="edit">
        <input type="hidden" name="csrf_token" value="<?= e(generateCSRFToken()) ?>">

        <!-- Section: Logo Website -->
        <div class="bg-white rounded-lg shadow p-6 border border-gray-200 mb-6">
            <h3 class="text-sm font-semibold text-gray-800 mb-1">Logo Website</h3>
            <p class="text-xs text-gray-500 mb-4">Upload logo utama website, logo gerakan pramuka, dan logo WOSM.</p>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <!-- Upload Logo Website -->
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Logo Website</label>
                    <div class="flex items-center gap-6">
                        <div id="logoPreview" class="w-20 h-20 rounded-xl border-2 border-dashed border-gray-300 flex items-center justify-center overflow-hidden bg-gray-50">
                            <?php if (!empty($logoVal) && file_exists(__DIR__ . '/../' . $logoVal)): ?>
                                <img src="../<?= e($logoVal) ?>" alt="Logo" class="w-full h-full object-contain">
                            <?php else: ?>
                                <span class="text-xs text-gray-400">No Logo</span>
                            <?php endif; ?>
                        </div>
                        <div>
                            <input type="file" name="logo_file" accept="image/png,image/jpeg,image/gif,image/webp" id="logoInput" class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-purple-500 focus:border-purple-500 outline-none">
                            <p class="text-xs text-gray-400 mt-1">Format: PNG, JPG, GIF, WEBP. Maks 2MB.</p>
                        </div>
                    </div>
                </div>

                <!-- Upload Logo Pramuka -->
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Logo Pramuka (Gerakan Pramuka)</label>
                    <div class="flex items-center gap-6">
                        <div id="logoPramukaPreview" class="w-20 h-20 rounded-xl border-2 border-dashed border-gray-300 flex items-center justify-center overflow-hidden bg-gray-50">
                            <?php if (!empty($logoPramukaVal) && file_exists(__DIR__ . '/../' . $logoPramukaVal)): ?>
                                <img src="../<?= e($logoPramukaVal) ?>" alt="Logo Pramuka" class="w-full h-full object-contain">
                            <?php else: ?>
                                <span class="text-xs text-gray-400">No Logo</span>
                            <?php endif; ?>
                        </div>
                        <div>
                            <input type="file" name="logo_pramuka_file" accept="image/png,image/jpeg,image/gif,image/webp" id="logoPramukaInput" class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-purple-500 focus:border-purple-500 outline-none">
                            <p class="text-xs text-gray-400 mt-1">Format: PNG, JPG, GIF, WEBP. Maks 2MB.</p>
                        </div>
                    </div>
                </div>

                <!-- Upload Logo WOSM -->
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Logo WOSM</label>
                    <div class="flex items-center gap-6">
                        <div id="logoWosmPreview" class="w-20 h-20 rounded-xl border-2 border-dashed border-gray-300 flex items-center justify-center overflow-hidden bg-gray-50">
                            <?php if (!empty($logoWosmVal) && file_exists(__DIR__ . '/../' . $logoWosmVal)): ?>
                                <img src="../<?= e($logoWosmVal) ?>" alt="Logo WOSM" class="w-full h-full object-contain">
                            <?php else: ?>
                                <span class="text-xs text-gray-400">No Logo</span>
                            <?php endif; ?>
                        </div>
                        <div>
                            <input type="file" name="logo_wosm_file" accept="image/png,image/jpeg,image/gif,image/webp" id="logoWosmInput" class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-purple-500 focus:border-purple-500 outline-none">
                            <p class="text-xs text-gray-400 mt-1">Format: PNG, JPG, GIF, WEBP. Maks 2MB.</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <?php
        $sectionTeks = [
            'Pengaturan Umum' => ['nama_website', 'tagline', 'jam_buka', 'kapasitas_max', 'email_admin', 'telepon_admin', 'alamat_buper', 'tentangSingkat', 'wa_api_key'],
            'Informasi & Kontak Kwarcab' => ['ketua_kwarcab', 'alamat_kwarcab', 'telp_kwarcab', 'website_kwarcab', 'email_kwarcab', 'wa_pengelola'],
            'Lokasi' => ['lokasi_map'],
            'Teks Halaman Izin' => ['izin_judul', 'izin_subjudul', 'izin_informasi'],
        ];
        ?>
        <?php foreach ($sectionTeks as $sectionNama => $sectionKeys): ?>
            <?php $sectionRows = array_values(array_filter($settings, fn($s) => in_array($s['nama_pengaturan'], $sectionKeys, true))); ?>
            <?php if (empty($sectionRows)) continue; ?>
            <div class="bg-white rounded-lg shadow p-6 border border-gray-200 mb-6">
                <h3 class="text-sm font-semibold text-gray-800 mb-1"><?= e($sectionNama) ?></h3>
                <p class="text-xs text-gray-500 mb-4">Atur data pada kategori ini.</p>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <?php foreach ($sectionRows as $s): ?>
                        <div class="<?= in_array($s['nama_pengaturan'], ['lokasi_map', 'izin_informasi'], true) ? 'md:col-span-2' : '' ?>">
                            <label class="block text-sm font-medium text-gray-700 mb-1"><?= e($s['keterangan'] ?? $s['nama_pengaturan']) ?></label>
                            <?php if ($s['nama_pengaturan'] === 'lokasi_map'): ?>
                                <textarea name="settings[<?= e($s['nama_pengaturan']) ?>]" rows="4" class="w-full border border-gray-300 rounded-lg px-3 py-2 focus:ring-2 focus:ring-purple-500 focus:border-purple-500 outline-none font-mono text-xs"><?= e($s['nilai']) ?></textarea>
                            <?php elseif ($s['nama_pengaturan'] === 'izin_informasi'): ?>
                                <textarea id="editor_izin_informasi" name="settings[izin_informasi]" rows="12" class="w-full border border-gray-300 rounded-lg px-3 py-2 focus:ring-2 focus:ring-purple-500 focus:border-purple-500 outline-none"><?= safeHtml($s['nilai']) ?></textarea>
                            <?php elseif (in_array($s['nama_pengaturan'], ['alamat_buper', 'alamat_kwarcab', 'tentangSingkat', 'izin_subjudul'], true)): ?>
                                <textarea name="settings[<?= e($s['nama_pengaturan']) ?>]" rows="<?= $s['nama_pengaturan'] === 'tentangSingkat' ? '3' : '2' ?>" class="w-full border border-gray-300 rounded-lg px-3 py-2 focus:ring-2 focus:ring-purple-500 focus:border-purple-500 outline-none"><?= e($s['nilai']) ?></textarea>
                            <?php else: ?>
                                <?php $isSecret = $s['nama_pengaturan'] === 'wa_api_key'; ?>
                                <input type="<?= $isSecret ? 'password' : 'text' ?>" name="settings[<?= e($s['nama_pengaturan']) ?>]" value="<?= $isSecret ? '' : e($s['nilai']) ?>" placeholder="<?= $isSecret && $s['nilai'] !== '' ? 'Tersimpan — kosongkan untuk mempertahankan' : '' ?>" autocomplete="off" class="w-full border border-gray-300 rounded-lg px-3 py-2 focus:ring-2 focus:ring-purple-500 focus:border-purple-500 outline-none">
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endforeach; ?>

        <!-- Section: Animasi Landing -->
        <div class="bg-white rounded-lg shadow p-6 border border-gray-200 mb-6">
            <h3 class="text-sm font-semibold text-gray-800 mb-1">Animasi Landing</h3>
            <p class="text-xs text-gray-500 mb-4">Atur efek animasi pada setiap section di halaman utama website.</p>
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Status Animasi</label>
                    <select name="settings[animasi_aktif]" class="w-full border border-gray-300 rounded-lg px-3 py-2 focus:ring-2 focus:ring-purple-500 focus:border-purple-500 outline-none">
                        <option value="1" <?= $anim['animasi_aktif'] === '1' ? 'selected' : '' ?>>Aktif</option>
                        <option value="0" <?= $anim['animasi_aktif'] === '0' ? 'selected' : '' ?>>Nonaktif</option>
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Tipe Animasi</label>
                    <select name="settings[animasi_tipe]" class="w-full border border-gray-300 rounded-lg px-3 py-2 focus:ring-2 focus:ring-purple-500 focus:border-purple-500 outline-none">
                        <?php foreach ($tipeAnimasi as $val => $label): ?>
                        <option value="<?= e($val) ?>" <?= $anim['animasi_tipe'] === $val ? 'selected' : '' ?>><?= e($label) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Durasi (ms)</label>
                    <input type="number" min="200" max="3000" step="50" name="settings[animasi_durasi]" value="<?= e($anim['animasi_durasi']) ?>" class="w-full border border-gray-300 rounded-lg px-3 py-2 focus:ring-2 focus:ring-purple-500 focus:border-purple-500 outline-none">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Jeda Antar Elemen (ms)</label>
                    <input type="number" min="0" max="1000" step="50" name="settings[animasi_delay]" value="<?= e($anim['animasi_delay']) ?>" class="w-full border border-gray-300 rounded-lg px-3 py-2 focus:ring-2 focus:ring-purple-500 focus:border-purple-500 outline-none">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Putar Ulang Saat Scroll</label>
                    <select name="settings[animasi_sekali]" class="w-full border border-gray-300 rounded-lg px-3 py-2 focus:ring-2 focus:ring-purple-500 focus:border-purple-500 outline-none">
                        <option value="1" <?= $anim['animasi_sekali'] === '1' ? 'selected' : '' ?>>Tidak (animasi sekali)</option>
                        <option value="0" <?= $anim['animasi_sekali'] === '0' ? 'selected' : '' ?>>Ya (setiap masuk layar)</option>
                    </select>
                </div>
            </div>
            <p class="text-xs text-gray-400 mt-2">Animasi otomatis dinonaktifkan untuk pengunjung yang mengaktifkan pengaturan "kurangi gerakan" di perangkatnya.</p>
        </div>
    </form>
</main>

<script>
function previewLogo(inputId, previewId) {
    document.getElementById(inputId)?.addEventListener('change', function(e) {
        const file = e.target.files[0];
        if (!file) return;
        const reader = new FileReader();
        reader.onload = function(ev) {
            const preview = document.getElementById(previewId);
            preview.innerHTML = '<img src="' + ev.target.result + '" alt="Logo" class="w-full h-full object-contain">';
        };
        reader.readAsDataURL(file);
    });
}
previewLogo('logoInput', 'logoPreview');
previewLogo('logoPramukaInput', 'logoPramukaPreview');
previewLogo('logoWosmInput', 'logoWosmPreview');

function saveSettings() {
    const form = document.getElementById('pengaturanForm');
    if (typeof CKEDITOR !== 'undefined') {
        for (let instance in CKEDITOR.instances) {
            CKEDITOR.instances[instance].updateElement();
        }
    }
    const formData = new FormData(form);

    fetch('../proses/pengaturan.php', { method: 'POST', body: formData })
    .then(res => res.json())
    .then(data => {
        if (data.success) {
            Swal.fire({ icon: 'success', title: 'Berhasil!', text: data.message, showConfirmButton: false, timer: 1500 });
        } else {
            Swal.fire({ icon: 'error', title: 'Gagal', text: data.message, confirmButtonColor: '#047857' });
        }
    })
    .catch(() => Swal.fire({ icon: 'error', title: 'Error', text: 'Terjadi kesalahan koneksi.', confirmButtonColor: '#047857' }));
}
</script>

<style>
.cke_notification_warning { display: none !important; }
</style>
<script src="https://cdn.ckeditor.com/4.22.1/full/ckeditor.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function() {
    if (typeof CKEDITOR !== 'undefined') {
        CKEDITOR.config.versionCheck = false;
        CKEDITOR.config.allowedContent = true;
        CKEDITOR.replace('editor_izin_informasi', {
            height: 220,
            allowedContent: { $self: { elements: CKEDITOR.dtd, attributes: true, styles: true, classes: true } },
            removePlugins: 'elementspath',
            resize_enabled: true,
            versionCheck: false
        });
    }
});
</script>

<?php include __DIR__ . '/footer.php'; ?>

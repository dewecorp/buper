<?php
require_once __DIR__ . '/../config/koneksi.php';
if (!isLogin()) redirect('../auth/login.php');

$title = "Data Izin Penggunaan";
$role = $_SESSION['role'] ?? '';
include __DIR__ . '/header.php';
include __DIR__ . '/sidebar.php';

$q = mysqli_query($conn, "SELECT * FROM izin_penggunaan ORDER BY created_at DESC");
$daftar = [];
while ($row = mysqli_fetch_assoc($q)) $daftar[] = $row;
?>

<main class="flex-1 p-6 bg-gray-100 min-w-0 max-w-full">
    <div class="flex justify-between items-center mb-6">
        <div>
            <h1 class="text-2xl font-semibold text-gray-800">Data Izin Penggunaan</h1>
            <p class="text-sm text-gray-500">Kelola izin penggunaan Buper.</p>
        </div>
        <?php if ($role === 'pengelola'): ?>
        <button onclick="openAddModal()" class="bg-emerald-600 text-white px-4 py-2 rounded-lg shadow hover:bg-emerald-700 transition-colors">
            + Tambah Izin
        </button>
        <?php endif; ?>
    </div>

    <div class="bg-white rounded-lg shadow p-6 border border-gray-200 min-w-0">
        <?php if ($role === 'admin'): ?>
        <div class="flex flex-wrap items-center gap-3 mb-4">
            <button id="bulkDeleteBtn" onclick="bulkDelete()" class="px-4 py-2 bg-red-600 text-white text-sm font-medium rounded-lg hover:bg-red-700 transition disabled:opacity-50 disabled:cursor-not-allowed" disabled>
                <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4 inline -mt-0.5 mr-1" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                Hapus Terpilih (<span id="selectedCount">0</span>)
            </button>
            <button onclick="resetRegistrasi()" class="px-4 py-2 bg-amber-600 text-white text-sm font-medium rounded-lg hover:bg-amber-700 transition">
                <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4 inline -mt-0.5 mr-1" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
                Reset Nomor Registrasi
            </button>
            <a href="export_izin.php?type=excel" target="_blank" class="px-4 py-2 bg-emerald-600 text-white text-sm font-medium rounded-lg hover:bg-emerald-700 transition inline-flex items-center">
                <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4 mr-1" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                Export Excel
            </a>
            <a href="export_izin.php?type=pdf" target="_blank" class="px-4 py-2 bg-red-600 text-white text-sm font-medium rounded-lg hover:bg-red-700 transition inline-flex items-center">
                <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4 mr-1" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z"/></svg>
                Export PDF
            </a>
        </div>
        <?php endif; ?>
        <div class="w-full max-h-[620px] overflow-y-auto border border-gray-100 rounded-lg scroll-thin">
            <table class="w-full table-fixed">
                <thead class="sticky top-0 z-10 bg-gray-100">
                    <tr class="text-gray-600 text-sm leading-normal">
                        <?php if ($role === 'admin'): ?>
                        <th class="py-3 px-3 text-center" style="width:4%">
                            <input type="checkbox" id="selectAll" onchange="toggleSelectAll(this)" class="rounded border-gray-300 text-emerald-600 focus:ring-emerald-500 cursor-pointer">
                        </th>
                        <?php endif; ?>
                        <th class="py-3 px-3 text-left" style="width:5%">No</th>
                        <th class="py-3 px-3 text-left" style="width:40%">Peminjam</th>
                        <th class="py-3 px-3 text-left" style="width:22%">Tanggal</th>
                        <th class="py-3 px-3 text-center" style="width:18%">Status</th>
                        <th class="py-3 px-3" style="width:9%"></th>
                    </tr>
                </thead>
                <tbody class="text-gray-700">
                    <?php foreach ($daftar as $i => $row): ?>
                    <?php
                        $bk = $row['bentuk_kegiatan'] ?? '';
                        if ($bk === 'perkemahan') $bk = 'Perkemahan';
                        elseif ($bk === 'outbond') $bk = 'Out Bond';
                        elseif ($bk === 'outdoor_project') $bk = 'Outdoor Project';
                        elseif ($bk === 'lainnya') $bk = 'Lainnya';

                        $statusClass = 'bg-gray-100 text-gray-700';
                        if ($row['status'] === 'pending') $statusClass = 'bg-yellow-100 text-yellow-700';
                        elseif ($row['status'] === 'disetujui') $statusClass = 'bg-emerald-100 text-emerald-700';
                        elseif ($row['status'] === 'ditolak') $statusClass = 'bg-red-100 text-red-700';
                        elseif ($row['status'] === 'selesai') $statusClass = 'bg-blue-100 text-blue-700';
                        $colspan = $role === 'admin' ? 6 : 5;
                    ?>
                    <tr class="border-b border-gray-100 hover:bg-gray-50 align-top">
                        <?php if ($role === 'admin'): ?>
                        <td class="py-3 px-3 text-center"><input type="checkbox" class="row-checkbox rounded border-gray-300 text-emerald-600 focus:ring-emerald-500 cursor-pointer" value="<?= e($row['id']) ?>"></td>
                        <?php endif; ?>
                        <td class="py-3 px-3 font-medium text-gray-500"><?= e($i + 1) ?></td>
                        <td class="py-3 px-3">
                            <span class="block truncate font-semibold text-gray-800" title="<?= e($row['nama_peminjam']) ?>"><?= e($row['nama_peminjam']) ?></span>
                            <span class="block truncate font-mono text-[11px] text-gray-400" title="<?= e($row['nomor_registrasi'] ?? '-') ?>"><?= e($row['nomor_registrasi'] ?? '-') ?></span>
                        </td>
                        <td class="py-3 px-3 text-xs text-gray-600"><span class="block truncate" title="<?= e(formatTanggal($row['tanggal_mulai'])) ?> - <?= e(formatTanggal($row['tanggal_selesai'])) ?>"><?= e(formatTanggal($row['tanggal_mulai'])) ?> - <?= e(formatTanggal($row['tanggal_selesai'])) ?></span></td>
                        <td class="py-3 px-3 text-center">
                            <button data-id="<?= (int) $row['id'] ?>" data-status="<?= e($row['status']) ?>" data-catatan="<?= e($row['catatan_admin'] ?? '') ?>" onclick="editStatus(this.dataset.id, this.dataset.status, this.dataset.catatan)" class="px-2.5 py-1 text-[11px] font-semibold rounded-full <?= $statusClass ?> hover:opacity-80 transition inline-flex items-center gap-1 cursor-pointer" title="Ubah status">
                                <span><?= e(ucfirst($row['status'])) ?></span>
                                <svg xmlns="http://www.w3.org/2000/svg" class="h-3 w-3 opacity-60" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z"/></svg>
                            </button>
                        </td>
                        <td class="py-3 px-3 text-right">
                            <button type="button" onclick="toggleDetail(this)" class="inline-flex h-7 w-7 items-center justify-center rounded-md border border-gray-200 text-gray-500 hover:bg-gray-100 transition" aria-label="Tampilkan detail">
                                <svg xmlns="http://www.w3.org/2000/svg" class="h-3.5 w-3.5 transition-transform duration-200" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16M4 12h16"/></svg>
                            </button>
                        </td>
                    </tr>
                    <tr class="hidden">
                        <td colspan="<?= $colspan ?>" class="bg-gray-50/70 px-4 py-4 border-b border-gray-100">
                            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-x-6 gap-y-3 text-xs mb-4">
                                <div><span class="block text-[10px] font-semibold uppercase tracking-wide text-gray-400">No. Registrasi</span><span class="block break-all text-gray-700 font-mono"><?= e($row['nomor_registrasi'] ?? '-') ?></span></div>
                                <div><span class="block text-[10px] font-semibold uppercase tracking-wide text-gray-400">No. WA</span><span class="block break-all text-gray-700"><?= e($row['nowa'] ?? '-') ?></span></div>
                                <div class="sm:col-span-2"><span class="block text-[10px] font-semibold uppercase tracking-wide text-gray-400">Nama Kegiatan</span><span class="block break-words text-gray-700"><?= e($row['nama_kegiatan'] ?? '-') ?></span></div>
                                <div><span class="block text-[10px] font-semibold uppercase tracking-wide text-gray-400">Penanggung Jawab</span><span class="block break-words text-gray-700"><?= e($row['penanggung_jawab'] ?? '-') ?></span></div>
                                <div><span class="block text-[10px] font-semibold uppercase tracking-wide text-gray-400">Organisasi</span><span class="block break-words text-gray-700"><?= e($row['organisasi'] ?? '-') ?></span></div>
                                <div><span class="block text-[10px] font-semibold uppercase tracking-wide text-gray-400">Bentuk Kegiatan</span><span class="block break-words text-gray-700"><?= e($bk ?: '-') ?></span></div>
                                <div><span class="block text-[10px] font-semibold uppercase tracking-wide text-gray-400">Peserta / Pendamping</span><span class="block text-gray-700"><?= e($row['jumlah_peserta']) ?> / <?= e($row['jumlah_pendamping'] ?? '0') ?></span></div>
                                <div class="sm:col-span-2 lg:col-span-4"><span class="block text-[10px] font-semibold uppercase tracking-wide text-gray-400">Catatan Admin</span><span class="block break-words text-gray-700"><?= e($row['catatan_admin'] ?? '-') ?></span></div>
                            </div>
                            <div class="flex flex-wrap items-center gap-2">
                                <?php if (!empty($row['file_surat'])): ?>
                                <button onclick="previewSurat(<?= e($row['id']) ?>)" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-purple-50 text-purple-700 text-xs font-semibold hover:bg-purple-100 transition">
                                    <svg xmlns="http://www.w3.org/2000/svg" class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z"/></svg>
                                    Preview Surat
                                </button>
                                <?php endif; ?>
                                <button data-id="<?= (int) $row['id'] ?>" data-status="<?= e($row['status']) ?>" data-catatan="<?= e($row['catatan_admin'] ?? '') ?>" onclick="editStatus(this.dataset.id, this.dataset.status, this.dataset.catatan)" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-amber-50 text-amber-700 text-xs font-semibold hover:bg-amber-100 transition">
                                    <svg xmlns="http://www.w3.org/2000/svg" class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z"/></svg>
                                    Ubah Status
                                </button>
                                <?php if ($row['status'] === 'pending'): ?>
                                    <button onclick="approveIzin(<?= e($row['id']) ?>)" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-emerald-50 text-emerald-700 text-xs font-semibold hover:bg-emerald-100 transition">
                                        <svg xmlns="http://www.w3.org/2000/svg" class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                                        Setujui
                                    </button>
                                    <button onclick="rejectIzin(<?= e($row['id']) ?>)" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-red-50 text-red-700 text-xs font-semibold hover:bg-red-100 transition">
                                        <svg xmlns="http://www.w3.org/2000/svg" class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                                        Tolak
                                    </button>
                                <?php endif; ?>
                                <?php if ($row['status'] === 'disetujui'): ?>
                                    <button onclick="selesaiIzin(<?= e($row['id']) ?>)" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-blue-50 text-blue-700 text-xs font-semibold hover:bg-blue-100 transition">
                                        <svg xmlns="http://www.w3.org/2000/svg" class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                        Selesai
                                    </button>
                                <?php endif; ?>
                                <a href="cetak_izin.php?id=<?= e($row['id']) ?>" target="_blank" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-purple-50 text-purple-700 text-xs font-semibold hover:bg-purple-100 transition">
                                    <svg xmlns="http://www.w3.org/2000/svg" class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/></svg>
                                    Cetak
                                </a>
                                <button onclick="deleteIzin(<?= e($row['id']) ?>)" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-red-50 text-red-700 text-xs font-semibold hover:bg-red-100 transition">
                                    <svg xmlns="http://www.w3.org/2000/svg" class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                    Hapus
                                </button>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                    <?php if (empty($daftar)): ?>
                    <tr><td colspan="<?= $role === 'admin' ? 6 : 5 ?>" class="py-8 text-center text-gray-500">Belum ada data izin.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Modal Tambah/Edit Izin -->
    <div id="izinModal" class="modal-dashboard modal-dashboard-lg hidden">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="flex justify-between items-center mb-6">
                    <h3 id="modalTitle" class="text-xl font-bold text-gray-900">Tambah Izin</h3>
                    <button onclick="closeModal('izinModal')" class="text-gray-500 hover:text-gray-800 text-2xl leading-none">&times;</button>
                </div>
                <form id="izinForm">
                    <input type="hidden" name="action" value="add">
                    <input type="hidden" name="csrf_token" value="<?= e(generateCSRFToken()) ?>">
                    <input type="hidden" name="id" id="izin_id">

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-4">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Nama Peminjam <span class="text-red-500">*</span></label>
                            <input type="text" name="nama_peminjam" id="izin_nama" class="w-full border border-gray-300 rounded-lg px-3 py-2 focus:ring-2 focus:ring-purple-500 focus:border-purple-500 outline-none" required>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Organisasi</label>
                            <input type="text" name="organisasi" id="izin_organisasi" class="w-full border border-gray-300 rounded-lg px-3 py-2 focus:ring-2 focus:ring-purple-500 focus:border-purple-500 outline-none">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Telepon</label>
                            <input type="text" name="telepon" id="izin_telepon" class="w-full border border-gray-300 rounded-lg px-3 py-2 focus:ring-2 focus:ring-purple-500 focus:border-purple-500 outline-none">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Email</label>
                            <input type="email" name="email" id="izin_email" class="w-full border border-gray-300 rounded-lg px-3 py-2 focus:ring-2 focus:ring-purple-500 focus:border-purple-500 outline-none">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Tanggal Mulai <span class="text-red-500">*</span></label>
                            <input type="date" name="tanggal_mulai" id="izin_tgl_mulai" class="w-full border border-gray-300 rounded-lg px-3 py-2 focus:ring-2 focus:ring-purple-500 focus:border-purple-500 outline-none" required>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Tanggal Selesai <span class="text-red-500">*</span></label>
                            <input type="date" name="tanggal_selesai" id="izin_tgl_selesai" class="w-full border border-gray-300 rounded-lg px-3 py-2 focus:ring-2 focus:ring-purple-500 focus:border-purple-500 outline-none" required>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Jumlah Peserta <span class="text-red-500">*</span></label>
                            <input type="number" name="jumlah_peserta" id="izin_jumlah" class="w-full border border-gray-300 rounded-lg px-3 py-2 focus:ring-2 focus:ring-purple-500 focus:border-purple-500 outline-none" required>
                        </div>
                    </div>
                    <div class="mb-4">
                        <label class="block text-sm font-medium text-gray-700 mb-1">Keperluan</label>
                        <textarea name="keperluan" id="izin_keperluan" rows="3" class="w-full border border-gray-300 rounded-lg px-3 py-2 focus:ring-2 focus:ring-purple-500 focus:border-purple-500 outline-none"></textarea>
                    </div>

                    <div class="flex justify-end space-x-3 mt-6">
                        <button type="button" onclick="closeModal('izinModal')" class="px-4 py-2 bg-gray-200 text-gray-700 rounded-lg hover:bg-gray-300 transition-colors">Batal</button>
                        <button type="submit" class="px-4 py-2 bg-emerald-600 text-white rounded-lg shadow hover:bg-emerald-700 transition-colors">Simpan</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</main>

<script>
function openModal(id) { document.getElementById(id).classList.remove('hidden'); }
function closeModal(id) { document.getElementById(id).classList.add('hidden'); }

function editStatus(id, currentStatus, currentCatatan) {
    const escCatatan = (currentCatatan || '').replace(/"/g, '&quot;');
    Swal.fire({
        title: 'Ubah Status Izin',
        html: `
            <div class="text-left mb-3">
                <label class="block text-xs font-semibold text-gray-600 mb-1">Status Izin</label>
                <select id="swalStatus" class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-purple-500 outline-none">
                    <option value="pending" ${currentStatus === 'pending' ? 'selected' : ''}>Pending</option>
                    <option value="disetujui" ${currentStatus === 'disetujui' ? 'selected' : ''}>Disetujui</option>
                    <option value="ditolak" ${currentStatus === 'ditolak' ? 'selected' : ''}>Ditolak</option>
                    <option value="selesai" ${currentStatus === 'selesai' ? 'selected' : ''}>Selesai</option>
                </select>
            </div>
            <div class="text-left">
                <label class="block text-xs font-semibold text-gray-600 mb-1">Catatan Admin (opsional)</label>
                <textarea id="swalCatatan" rows="3" class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-purple-500 outline-none" placeholder="Masukkan catatan...">${escCatatan}</textarea>
            </div>
        `,
        icon: 'question',
        showCancelButton: true,
        confirmButtonColor: '#7c3aed',
        confirmButtonText: 'Simpan Status',
        cancelButtonText: 'Batal',
        preConfirm: () => {
            return {
                status: document.getElementById('swalStatus').value,
                catatan: document.getElementById('swalCatatan').value
            };
        }
    }).then((result) => {
        if (result.isConfirmed) {
            const formData = new FormData();
            formData.append('action', 'change_status');
            formData.append('id', id);
            formData.append('status', result.value.status);
            formData.append('catatan_admin', result.value.catatan);
            formData.append('csrf_token', '<?= e(generateCSRFToken()) ?>');

            fetch('../proses/izin.php', { method: 'POST', body: formData })
            .then(res => res.json())
            .then(data => {
                if (data.success) {
                    Swal.fire({ icon: 'success', title: 'Berhasil!', text: data.message, showConfirmButton: false, timer: 1500 })
                    .then(() => location.reload());
                } else {
                    Swal.fire({ icon: 'error', title: 'Gagal', text: data.message });
                }
            })
            .catch(() => Swal.fire({ icon: 'error', title: 'Error', text: 'Kesalahan koneksi.' }));
        }
    });
}

function openAddModal() {
    document.getElementById('modalTitle').textContent = 'Tambah Izin';
    document.getElementById('izinForm').reset();
    document.querySelector('input[name="action"]').value = 'add';
    openModal('izinModal');
}

function openEditModal(data) {
    document.getElementById('modalTitle').textContent = 'Edit Izin';
    document.querySelector('input[name="action"]').value = 'edit';
    document.getElementById('izin_id').value = data.id;
    document.getElementById('izin_nama').value = data.nama_peminjam;
    document.getElementById('izin_organisasi').value = data.organisasi || '';
    document.getElementById('izin_telepon').value = data.telepon || '';
    document.getElementById('izin_email').value = data.email || '';
    document.getElementById('izin_tgl_mulai').value = data.tanggal_mulai;
    document.getElementById('izin_tgl_selesai').value = data.tanggal_selesai;
    document.getElementById('izin_jumlah').value = data.jumlah_peserta;
    document.getElementById('izin_keperluan').value = data.keperluan || '';
    openModal('izinModal');
}

function approveIzin(id) {
    Swal.fire({
        title: 'Setujui Izin?',
        input: 'text',
        inputLabel: 'Catatan (opsional)',
        inputPlaceholder: 'Masukkan catatan...',
        icon: 'question',
        showCancelButton: true,
        confirmButtonColor: '#059669',
        confirmButtonText: 'Ya, Setujui!'
    }).then((result) => {
        if (result.isConfirmed) {
            const formData = new FormData();
            formData.append('action', 'approve');
            formData.append('id', id);
            formData.append('catatan_admin', result.value || '');
            formData.append('csrf_token', '<?= e(generateCSRFToken()) ?>');

            fetch('../proses/izin.php', { method: 'POST', body: formData })
            .then(res => res.json())
            .then(data => {
                if (data.success) {
                    if (data.wa_url) {
                        Swal.fire({
                            icon: 'success',
                            title: 'Berhasil!',
                            text: data.message,
                            showCancelButton: true,
                            confirmButtonColor: '#25D366',
                            confirmButtonText: 'Notifikasi Pemohon',
                            cancelButtonText: 'Tutup'
                        }).then((r) => {
                            if (r.isConfirmed) window.open(data.wa_url, '_blank');
                            location.reload();
                        });
                    } else {
                        Swal.fire({ icon: 'success', title: 'Berhasil!', text: data.message, showConfirmButton: false, timer: 1500 })
                        .then(() => location.reload());
                    }
                } else {
                    Swal.fire({ icon: 'error', title: 'Gagal', text: data.message });
                }
            })
            .catch(() => Swal.fire({ icon: 'error', title: 'Error', text: 'Kesalahan koneksi.' }));
        }
    });
}

function rejectIzin(id) {
    Swal.fire({
        title: 'Tolak Izin?',
        input: 'text',
        inputLabel: 'Alasan penolakan',
        inputPlaceholder: 'Masukkan alasan...',
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#dc2626',
        confirmButtonText: 'Ya, Tolak!'
    }).then((result) => {
        if (result.isConfirmed) {
            const formData = new FormData();
            formData.append('action', 'reject');
            formData.append('id', id);
            formData.append('catatan_admin', result.value || '');
            formData.append('csrf_token', '<?= e(generateCSRFToken()) ?>');

            fetch('../proses/izin.php', { method: 'POST', body: formData })
            .then(res => res.json())
            .then(data => {
                if (data.success) {
                    if (data.wa_url) {
                        Swal.fire({
                            icon: 'success',
                            title: 'Berhasil!',
                            text: data.message,
                            showCancelButton: true,
                            confirmButtonColor: '#25D366',
                            confirmButtonText: 'Notifikasi Pemohon',
                            cancelButtonText: 'Tutup'
                        }).then((r) => {
                            if (r.isConfirmed) window.open(data.wa_url, '_blank');
                            location.reload();
                        });
                    } else {
                        Swal.fire({ icon: 'success', title: 'Berhasil!', text: data.message, showConfirmButton: false, timer: 1500 })
                        .then(() => location.reload());
                    }
                } else {
                    Swal.fire({ icon: 'error', title: 'Gagal', text: data.message });
                }
            })
            .catch(() => Swal.fire({ icon: 'error', title: 'Error', text: 'Kesalahan koneksi.' }));
        }
    });
}

function selesaiIzin(id) {
    Swal.fire({
        title: 'Tandai Selesai?',
        text: 'Izin akan ditandai selesai.',
        icon: 'question',
        showCancelButton: true,
        confirmButtonColor: '#3b82f6',
        confirmButtonText: 'Ya, Selesai!'
    }).then((result) => {
        if (result.isConfirmed) {
            const formData = new FormData();
            formData.append('action', 'selesai');
            formData.append('id', id);
            formData.append('csrf_token', '<?= e(generateCSRFToken()) ?>');

            fetch('../proses/izin.php', { method: 'POST', body: formData })
            .then(res => res.json())
            .then(data => {
                if (data.success) {
                    Swal.fire({ icon: 'success', title: 'Berhasil!', text: data.message, showConfirmButton: false, timer: 1500 })
                    .then(() => location.reload());
                } else {
                    Swal.fire({ icon: 'error', title: 'Gagal', text: data.message });
                }
            })
            .catch(() => Swal.fire({ icon: 'error', title: 'Error', text: 'Kesalahan koneksi.' }));
        }
    });
}

function deleteIzin(id) {
    Swal.fire({
        title: 'Hapus Izin?',
        text: 'Data yang dihapus tidak dapat dikembalikan.',
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#dc2626',
        confirmButtonText: 'Ya, Hapus!'
    }).then((result) => {
        if (result.isConfirmed) {
            const formData = new FormData();
            formData.append('action', 'delete');
            formData.append('id', id);
            formData.append('csrf_token', '<?= e(generateCSRFToken()) ?>');

            fetch('../proses/izin.php', { method: 'POST', body: formData })
            .then(res => res.json())
            .then(data => {
                if (data.success) {
                    Swal.fire({ icon: 'success', title: 'Berhasil!', text: data.message, showConfirmButton: false, timer: 1500 })
                    .then(() => location.reload());
                } else {
                    Swal.fire({ icon: 'error', title: 'Gagal', text: data.message });
                }
            })
            .catch(() => Swal.fire({ icon: 'error', title: 'Error', text: 'Kesalahan koneksi.' }));
        }
    });
}

function previewSurat(id) {
    document.getElementById('previewIframe').src = '';
    document.getElementById('previewModal').classList.remove('hidden');
    document.getElementById('previewModal').querySelector('h3').textContent = 'Memuat...';
    const url = '../preview_surat.php?id=' + id + '&t=' + Date.now();
    fetch(url)
        .then(r => r.arrayBuffer())
        .then(buf => {
            const blob = new Blob([buf], { type: 'application/pdf' });
            document.getElementById('previewIframe').src = URL.createObjectURL(blob);
            document.getElementById('previewModal').querySelector('h3').textContent = 'Preview Surat';
        })
        .catch(() => window.open(url, '_blank'));
}
function closePreviewModal() {
    document.getElementById('previewModal').classList.add('hidden');
    document.getElementById('previewIframe').src = '';
}

document.getElementById('izinForm').addEventListener('submit', function(e) {
    e.preventDefault();
    const formData = new FormData(this);
    fetch('../proses/izin.php', { method: 'POST', body: formData })
    .then(res => res.json())
    .then(data => {
        if (data.success) {
            Swal.fire({ icon: 'success', title: 'Berhasil!', text: data.message, showConfirmButton: false, timer: 1500 })
            .then(() => location.reload());
        } else {
            Swal.fire({ icon: 'error', title: 'Gagal', text: data.message, confirmButtonColor: '#047857' });
        }
    })
    .catch(() => Swal.fire({ icon: 'error', title: 'Error', text: 'Terjadi kesalahan koneksi.', confirmButtonColor: '#047857' }));
});

function toggleSelectAll(source) {
    document.querySelectorAll('.row-checkbox').forEach(cb => cb.checked = source.checked);
    updateSelectedCount();
}

function updateSelectedCount() {
    const selected = document.querySelectorAll('.row-checkbox:checked').length;
    const btn = document.getElementById('bulkDeleteBtn');
    document.getElementById('selectedCount').textContent = selected;
    btn.disabled = selected === 0;
}

document.querySelectorAll('.row-checkbox').forEach(cb => {
    cb.addEventListener('change', function() {
        const all = document.querySelectorAll('.row-checkbox');
        const checked = document.querySelectorAll('.row-checkbox:checked');
        document.getElementById('selectAll').checked = all.length === checked.length;
        updateSelectedCount();
    });
});

function bulkDelete() {
    const selected = [...document.querySelectorAll('.row-checkbox:checked')].map(cb => cb.value);
    if (selected.length === 0) return;
    Swal.fire({
        title: 'Hapus ' + selected.length + ' Data?',
        text: 'Data yang dihapus tidak dapat dikembalikan.',
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#dc2626',
        confirmButtonText: 'Ya, Hapus Semua!'
    }).then((result) => {
        if (result.isConfirmed) {
            const formData = new FormData();
            formData.append('action', 'bulk_delete');
            formData.append('ids', JSON.stringify(selected));
            formData.append('csrf_token', '<?= e(generateCSRFToken()) ?>');

            fetch('../proses/izin.php', { method: 'POST', body: formData })
            .then(res => res.json())
            .then(data => {
                if (data.success) {
                    Swal.fire({ icon: 'success', title: 'Berhasil!', text: data.message, showConfirmButton: false, timer: 1500 })
                    .then(() => location.reload());
                } else {
                    Swal.fire({ icon: 'error', title: 'Gagal', text: data.message });
                }
            })
            .catch(() => Swal.fire({ icon: 'error', title: 'Error', text: 'Kesalahan koneksi.' }));
        }
    });
}

function resetRegistrasi() {
    Swal.fire({
        title: 'Reset Nomor Registrasi?',
        text: 'Semua nomor registrasi tahun ' + new Date().getFullYear() + ' akan diurutkan ulang dari 001.',
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#d97706',
        confirmButtonText: 'Ya, Reset!'
    }).then((result) => {
        if (result.isConfirmed) {
            const formData = new FormData();
            formData.append('action', 'reset_registrasi');
            formData.append('csrf_token', '<?= e(generateCSRFToken()) ?>');

            fetch('../proses/izin.php', { method: 'POST', body: formData })
            .then(res => res.json())
            .then(data => {
                if (data.success) {
                    Swal.fire({ icon: 'success', title: 'Berhasil!', text: data.message, showConfirmButton: false, timer: 1500 })
                    .then(() => location.reload());
                } else {
                    Swal.fire({ icon: 'error', title: 'Gagal', text: data.message });
                }
            })
            .catch(() => Swal.fire({ icon: 'error', title: 'Error', text: 'Kesalahan koneksi.' }));
        }
    });
}

function toggleDetail(btn) {
    const row = btn.closest('tr').nextElementSibling;
    if (!row) return;
    const isHidden = row.classList.contains('hidden');
    row.classList.toggle('hidden');
    const icon = btn.querySelector('svg');
    if (icon) icon.classList.toggle('rotate-45', isHidden);
    btn.setAttribute('aria-label', isHidden ? 'Sembunyikan detail' : 'Tampilkan detail');
}
</script>

<!-- Modal Preview Surat -->
<div id="previewModal" class="fixed inset-0 z-50 hidden bg-black/60 flex items-center justify-center p-4">
    <div class="bg-white rounded-xl shadow-2xl w-full max-w-4xl max-h-[90vh] flex flex-col">
        <div class="flex items-center justify-between px-6 py-3 border-b border-gray-200">
            <h3 class="text-lg font-semibold text-gray-800">Preview Surat</h3>
            <button onclick="closePreviewModal()" class="text-gray-400 hover:text-gray-600 transition-colors text-2xl leading-none">&times;</button>
        </div>
        <div class="flex-1 min-h-0 p-2">
            <iframe id="previewIframe" src="" class="w-full h-[80vh] rounded border-0"></iframe>
        </div>
    </div>
</div>

<?php include __DIR__ . '/footer.php'; ?>

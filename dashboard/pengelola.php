<?php
require_once __DIR__ . '/../config/koneksi.php';
if (!isLogin()) redirect('../auth/login.php');

$title = "Data Pengelola";
include __DIR__ . '/header.php';
include __DIR__ . '/sidebar.php';

$q = mysqli_query($conn, "SELECT * FROM pengelola ORDER BY urutan ASC, nama ASC");
$daftar = [];
while ($row = mysqli_fetch_assoc($q)) $daftar[] = $row;
?>

<main class="flex-1 p-6 bg-gray-100">
    <div class="flex justify-between items-center mb-6">
        <div>
            <h1 class="text-2xl font-semibold text-gray-800">Data Pengelola</h1>
            <p class="text-sm text-gray-500">Kelola data pengelola Buper.</p>
        </div>
        <div class="flex items-center gap-2">
            <button onclick="openImportModal()" class="bg-purple-700 text-white px-4 py-2 rounded-lg shadow hover:bg-purple-800 transition-colors flex items-center gap-2">
                <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12"/></svg>
                Impor Excel
            </button>
            <button onclick="openAddModal()" class="bg-emerald-600 text-white px-4 py-2 rounded-lg shadow hover:bg-emerald-700 transition-colors">
                + Tambah Pengelola
            </button>
        </div>
    </div>

    <div class="bg-white rounded-lg shadow p-6 border border-gray-200">
        <div class="overflow-x-auto">
            <table class="min-w-full table-auto">
                <thead>
                    <tr class="bg-gray-100 text-gray-600 text-sm leading-normal">
                        <th class="py-3 px-4 text-left">No</th>
                        <th class="py-3 px-4 text-left">Foto</th>
                        <th class="py-3 px-4 text-left">Nama</th>
                        <th class="py-3 px-4 text-left">Jabatan</th>
                        <th class="py-3 px-4 text-center">Status</th>
                        <th class="py-3 px-4 text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody class="text-gray-700">
                    <?php foreach ($daftar as $i => $row): ?>
                    <tr class="border-b border-gray-100 hover:bg-gray-50">
                        <td class="py-3 px-4 font-medium"><?= e($i + 1) ?></td>
                        <td class="py-3 px-4">
                            <div class="w-10 h-10 rounded-full overflow-hidden bg-gray-200 flex items-center justify-center">
                                <?php if (!empty($row['foto'])): ?>
                                    <img src="../<?= e($row['foto']) ?>" alt="Foto" class="w-full h-full object-cover">
                                <?php else: ?>
                                    <span class="text-xs font-bold text-purple-600"><?= e(strtoupper(substr($row['nama'], 0, 2))) ?></span>
                                <?php endif; ?>
                            </div>
                        </td>
                        <td class="py-3 px-4 font-medium"><?= e($row['nama']) ?></td>
                        <td class="py-3 px-4"><?= e($row['jabatan']) ?></td>
                        <td class="py-3 px-4 text-center">
                            <?php if ($row['status'] === 'aktif'): ?>
                                <span class="px-2 py-1 text-xs font-semibold rounded-full bg-emerald-100 text-emerald-700">Aktif</span>
                            <?php else: ?>
                                <span class="px-2 py-1 text-xs font-semibold rounded-full bg-red-100 text-red-700">Nonaktif</span>
                            <?php endif; ?>
                        </td>
                        <td class="py-3 px-4 text-center">
                            <div class="flex items-center justify-center gap-1">
                                <button onclick='openEditModal(<?= e(json_encode($row, JSON_HEX_TAG|JSON_HEX_APOS|JSON_HEX_QUOT|JSON_HEX_AMP)) ?>)' class="inline-flex items-center justify-center w-8 h-8 rounded-lg bg-purple-50 text-purple-600 hover:bg-purple-100 transition" title="Edit">
                                    <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                                </button>
                                <button onclick="deletePengelola(<?= e($row['id']) ?>)" class="inline-flex items-center justify-center w-8 h-8 rounded-lg bg-red-50 text-red-600 hover:bg-red-100 transition" title="Hapus">
                                    <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                </button>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                    <?php if (empty($daftar)): ?>
                    <tr><td colspan="6" class="py-8 text-center text-gray-500">Belum ada data pengelola.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Modal Tambah/Edit Pengelola -->
    <div id="pengelolaModal" class="modal-dashboard modal-dashboard-lg hidden">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="flex justify-between items-center mb-6">
                    <h3 id="modalTitle" class="text-xl font-bold text-gray-900">Tambah Pengelola</h3>
                    <button onclick="closeModal('pengelolaModal')" class="text-gray-500 hover:text-gray-800 text-2xl leading-none">&times;</button>
                </div>
                <form id="pengelolaForm" enctype="multipart/form-data">
                    <input type="hidden" name="action" value="add">
                    <input type="hidden" name="csrf_token" value="<?= e(generateCSRFToken()) ?>">
                    <input type="hidden" name="id" id="pengelola_id">
                    <input type="hidden" name="foto_lama" id="pengelola_foto_lama" value="">

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-4">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Nama <span class="text-red-500">*</span></label>
                            <input type="text" name="nama" id="pengelola_nama" class="w-full border border-gray-300 rounded-lg px-3 py-2 focus:ring-2 focus:ring-purple-500 focus:border-purple-500 outline-none" required>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Jabatan <span class="text-red-500">*</span></label>
                            <input type="text" name="jabatan" id="pengelola_jabatan" class="w-full border border-gray-300 rounded-lg px-3 py-2 focus:ring-2 focus:ring-purple-500 focus:border-purple-500 outline-none" required>
                        </div>
                    </div>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-4">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Urutan</label>
                            <input type="number" name="urutan" id="pengelola_urutan" class="w-full border border-gray-300 rounded-lg px-3 py-2 focus:ring-2 focus:ring-purple-500 focus:border-purple-500 outline-none">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Status</label>
                            <select name="status" id="pengelola_status" class="w-full border border-gray-300 rounded-lg px-3 py-2 focus:ring-2 focus:ring-purple-500 focus:border-purple-500 outline-none">
                                <option value="aktif">Aktif</option>
                                <option value="nonaktif">Nonaktif</option>
                            </select>
                        </div>
                    </div>
                    <div class="mb-4">
                        <label class="block text-sm font-medium text-gray-700 mb-1">Foto</label>
                        <input type="file" name="foto" accept="image/*" id="pengelola_foto_file" class="w-full border border-gray-300 rounded-lg px-3 py-2 focus:ring-2 focus:ring-purple-500 focus:border-purple-500 outline-none">
                    </div>

                    <div class="flex justify-end space-x-3 mt-6">
                        <button type="button" onclick="closeModal('pengelolaModal')" class="px-4 py-2 bg-gray-200 text-gray-700 rounded-lg hover:bg-gray-300 transition-colors">Batal</button>
                        <button type="submit" class="px-4 py-2 bg-emerald-600 text-white rounded-lg shadow hover:bg-emerald-700 transition-colors">Simpan</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Modal Impor Excel -->
    <div id="importModal" class="modal-dashboard modal-dashboard-lg hidden">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="flex justify-between items-center mb-6">
                    <div>
                        <h3 class="text-xl font-bold text-gray-900">Impor Data Pengelola</h3>
                        <p class="text-xs text-gray-500 mt-1">Unggah file Excel sesuai template.</p>
                    </div>
                    <button type="button" onclick="closeImportModal()" class="text-gray-500 hover:text-gray-800 text-2xl leading-none">&times;</button>
                </div>

                <div class="bg-purple-50 border border-purple-200 rounded-xl p-4 mb-5">
                    <div class="flex items-start gap-3">
                        <div class="w-10 h-10 rounded-lg bg-purple-100 text-purple-700 flex items-center justify-center flex-shrink-0">
                            <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                        </div>
                        <div class="flex-1">
                            <p class="text-sm font-semibold text-purple-800">Template Excel</p>
                            <p class="text-xs text-gray-600 mt-1">Kolom: <strong>Nama</strong>, <strong>Jabatan</strong>, <strong>Urutan</strong>, <strong>Status</strong> (aktif/nonaktif).</p>
                            <button type="button" onclick="downloadTemplatePengelola()" class="mt-3 inline-flex items-center gap-2 px-3 py-2 rounded-lg bg-white border border-purple-200 text-purple-700 text-xs font-semibold hover:bg-purple-100 transition">
                                <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1M12 4v12m0 0l-4-4m4 4l4-4"/></svg>
                                Unduh Template
                            </button>
                        </div>
                    </div>
                </div>

                <form id="importForm">
                    <input type="hidden" name="csrf_token" id="import_csrf" value="<?= e(generateCSRFToken()) ?>">
                    <div class="mb-4">
                        <label class="block text-sm font-medium text-gray-700 mb-1">File Excel <span class="text-red-500">*</span></label>
                        <input type="file" name="file" id="importFile" accept=".xlsx,.xls,.csv" required class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-purple-500 focus:border-purple-500 outline-none">
                        <p class="text-xs text-gray-400 mt-1">Format: XLSX, XLS, atau CSV. Maksimal 500 baris.</p>
                    </div>

                    <div id="importProgressWrap" class="hidden mb-4">
                        <div class="flex items-center justify-between text-xs text-gray-500 mb-1">
                            <span id="importProgressLabel">Memproses...</span>
                            <span id="importProgressText">0%</span>
                        </div>
                        <div class="w-full bg-gray-200 rounded-full h-2.5 overflow-hidden">
                            <div id="importProgressBar" class="bg-emerald-600 h-2.5 rounded-full transition-all duration-200" style="width:0%"></div>
                        </div>
                    </div>

                    <div class="flex justify-end space-x-3 mt-6">
                        <button type="button" onclick="closeImportModal()" class="px-4 py-2 bg-gray-200 text-gray-700 rounded-lg hover:bg-gray-300 transition-colors">Batal</button>
                        <button type="submit" id="importSubmitBtn" class="px-4 py-2 bg-emerald-600 text-white rounded-lg shadow hover:bg-emerald-700 transition-colors disabled:opacity-60 disabled:cursor-not-allowed">Impor</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

</main>

<script src="https://cdn.jsdelivr.net/npm/xlsx@0.18.5/dist/xlsx.full.min.js"></script>
<script>
function openModal(id) { document.getElementById(id).classList.remove('hidden'); }
function closeModal(id) { document.getElementById(id).classList.add('hidden'); }

function openAddModal() {
    document.getElementById('modalTitle').textContent = 'Tambah Pengelola';
    document.getElementById('pengelolaForm').reset();
    document.querySelector('input[name="action"]').value = 'add';
    openModal('pengelolaModal');
}

function openEditModal(data) {
    document.getElementById('modalTitle').textContent = 'Edit Pengelola';
    document.querySelector('input[name="action"]').value = 'edit';
    document.getElementById('pengelola_id').value = data.id;
    document.getElementById('pengelola_foto_lama').value = data.foto || '';
    document.getElementById('pengelola_nama').value = data.nama;
    document.getElementById('pengelola_jabatan').value = data.jabatan;
    document.getElementById('pengelola_urutan').value = data.urutan;
    document.getElementById('pengelola_status').value = data.status;
    openModal('pengelolaModal');
}

function deletePengelola(id) {
    Swal.fire({
        title: 'Hapus Pengelola?',
        text: 'Data yang dihapus tidak dapat dikembalikan.',
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#dc2626',
        cancelButtonColor: '#6b7280',
        confirmButtonText: 'Ya, Hapus!'
    }).then((result) => {
        if (result.isConfirmed) {
            const formData = new FormData();
            formData.append('action', 'delete');
            formData.append('id', id);
            formData.append('csrf_token', '<?= e(generateCSRFToken()) ?>');

            fetch('../proses/pengelola.php', { method: 'POST', body: formData })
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
        }
    });
}

document.getElementById('pengelolaForm').addEventListener('submit', function(e) {
    e.preventDefault();
    const formData = new FormData(this);
    fetch('../proses/pengelola.php', { method: 'POST', body: formData })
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

// ===== Impor Excel =====
var importProgressTimer = null;

function setImportProgress(pct, label) {
    document.getElementById('importProgressBar').style.width = pct + '%';
    document.getElementById('importProgressText').textContent = pct + '%';
    if (label !== undefined) {
        document.getElementById('importProgressLabel').textContent = label;
    }
}

function openImportModal() {
    document.getElementById('importForm').reset();
    document.getElementById('importProgressWrap').classList.add('hidden');
    document.getElementById('importSubmitBtn').disabled = false;
    setImportProgress(0, 'Memproses...');
    openModal('importModal');
}

function closeImportModal() {
    if (importProgressTimer) {
        clearInterval(importProgressTimer);
        importProgressTimer = null;
    }
    document.getElementById('importSubmitBtn').disabled = false;
    closeModal('importModal');
}

function finishImportError(message) {
    if (importProgressTimer) {
        clearInterval(importProgressTimer);
        importProgressTimer = null;
    }
    setImportProgress(100, 'Gagal');
    document.getElementById('importSubmitBtn').disabled = false;
    Swal.fire({ icon: 'error', title: 'Gagal', text: message, confirmButtonColor: '#047857' });
}

function downloadTemplatePengelola() {
    if (typeof XLSX === 'undefined') {
        Swal.fire({ icon: 'error', title: 'Gagal', text: 'Library Excel tidak dapat dimuat. Periksa koneksi internet.', confirmButtonColor: '#047857' });
        return;
    }
    var data = [
        ['Nama', 'Jabatan', 'Urutan', 'Status'],
        ['Contoh Nama', 'Kepala Pengelola', 1, 'aktif']
    ];
    var ws = XLSX.utils.aoa_to_sheet(data);
    ws['!cols'] = [{ wch: 32 }, { wch: 32 }, { wch: 10 }, { wch: 16 }];
    var wb = XLSX.utils.book_new();
    XLSX.utils.book_append_sheet(wb, ws, 'Pengelola');
    XLSX.writeFile(wb, 'template-import-pengelola.xlsx');
}

function sendImportRows(rows) {
    var formData = new FormData();
    formData.append('action', 'import');
    formData.append('csrf_token', document.getElementById('import_csrf').value);
    formData.append('rows', JSON.stringify(rows));

    var pct = 35;
    importProgressTimer = setInterval(function () {
        pct = Math.min(90, pct + 4);
        setImportProgress(Math.round(pct), 'Mengimpor data...');
    }, 300);

    var xhr = new XMLHttpRequest();
    xhr.open('POST', '../proses/pengelola.php', true);
    xhr.onload = function () {
        if (importProgressTimer) {
            clearInterval(importProgressTimer);
            importProgressTimer = null;
        }
        var data = null;
        try {
            data = JSON.parse(xhr.responseText);
        } catch (err) {
            setImportProgress(100, 'Gagal membaca respons');
            finishImportError('Respons server tidak valid.');
            return;
        }
        setImportProgress(100, 'Selesai');
        setTimeout(function () {
            document.getElementById('importSubmitBtn').disabled = false;
            if (data.success) {
                Swal.fire({
                    icon: 'success',
                    title: 'Berhasil!',
                    text: data.message,
                    confirmButtonColor: '#047857'
                }).then(function () { location.reload(); });
            } else {
                Swal.fire({
                    icon: 'error',
                    title: 'Gagal',
                    text: data.message,
                    confirmButtonColor: '#047857'
                });
            }
        }, 350);
    };
    xhr.onerror = function () {
        if (importProgressTimer) {
            clearInterval(importProgressTimer);
            importProgressTimer = null;
        }
        setImportProgress(100, 'Koneksi gagal');
        finishImportError('Terjadi kesalahan koneksi saat mengimpor.');
    };
    xhr.send(formData);
}

document.getElementById('importForm').addEventListener('submit', function (e) {
    e.preventDefault();
    var file = document.getElementById('importFile').files[0];
    if (!file) {
        Swal.fire({ icon: 'warning', title: 'File belum dipilih', text: 'Pilih file Excel terlebih dahulu.', confirmButtonColor: '#047857' });
        return;
    }
    if (typeof XLSX === 'undefined') {
        Swal.fire({ icon: 'error', title: 'Gagal', text: 'Library Excel tidak dapat dimuat. Periksa koneksi internet.', confirmButtonColor: '#047857' });
        return;
    }

    document.getElementById('importProgressWrap').classList.remove('hidden');
    document.getElementById('importSubmitBtn').disabled = true;
    setImportProgress(5, 'Membaca file...');

    var reader = new FileReader();
    reader.onerror = function () {
        finishImportError('Gagal membaca file.');
    };
    reader.onload = function (ev) {
        try {
            var wb = XLSX.read(new Uint8Array(ev.target.result), { type: 'array' });
            var ws = wb.Sheets[wb.SheetNames[0]];
            if (!ws) throw new Error('Sheet tidak ditemukan pada file.');

            var aoa = XLSX.utils.sheet_to_json(ws, { header: 1, defval: '', blankrows: false });
            if (aoa.length < 2) throw new Error('File tidak memiliki data. Gunakan template yang tersedia.');

            var headers = aoa[0].map(function (h) { return String(h || '').trim().toLowerCase(); });
            var idx = {
                nama: headers.indexOf('nama'),
                jabatan: headers.indexOf('jabatan'),
                urutan: headers.indexOf('urutan'),
                status: headers.indexOf('status')
            };
            if (idx.nama < 0 || idx.jabatan < 0) {
                throw new Error('Kolom Nama dan Jabatan wajib ada. Gunakan template yang tersedia.');
            }

            var rows = aoa.slice(1).map(function (r) {
                return {
                    nama: String(r[idx.nama] || '').trim(),
                    jabatan: String(r[idx.jabatan] || '').trim(),
                    urutan: idx.urutan >= 0 ? String(r[idx.urutan] || '').trim() : '',
                    status: idx.status >= 0 ? String(r[idx.status] || '').trim().toLowerCase() : 'aktif'
                };
            }).filter(function (r) { return r.nama !== '' || r.jabatan !== ''; });

            if (!rows.length) throw new Error('Tidak ada baris data yang bisa diimpor.');
            if (rows.length > 500) throw new Error('Maksimal 500 baris per impor. File berisi ' + rows.length + ' baris.');

            setImportProgress(35, 'Mengimpor data...');
            sendImportRows(rows);
        } catch (err) {
            finishImportError(err.message || 'File Excel tidak valid.');
        }
    };
    reader.readAsArrayBuffer(file);
});
</script>

<?php include __DIR__ . '/footer.php'; ?>

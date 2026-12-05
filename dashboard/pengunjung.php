<?php
require_once __DIR__ . '/../config/koneksi.php';
if (!isLogin()) redirect('../auth/login.php');
if (!isAdmin()) {
    setFlash('error', 'Halaman data pengunjung hanya untuk admin.');
    redirect('index.php');
}

$title = "Data Pengunjung";
$tableReady = ensurePengunjungTable($conn);

$qRaw = $_GET['q'] ?? '';
$q = is_string($qRaw) ? trim($qRaw) : '';
$statusRaw = $_GET['status'] ?? 'semua';
$status = is_string($statusRaw) ? $statusRaw : 'semua';
if (!in_array($status, ['semua', 'manusia', 'bot'], true)) $status = 'semua';

$perPage = 50;
$page = max(1, (int) ($_GET['page'] ?? 1));

$where = "1=1";
$types = '';
$params = [];
if ($q !== '') {
    $like = '%' . $q . '%';
    $where .= " AND (ip LIKE ? OR halaman LIKE ? OR referrer LIKE ?)";
    $types .= 'sss';
    array_push($params, $like, $like, $like);
}
if ($status === 'bot') {
    $where .= " AND is_bot = 1";
} elseif ($status === 'manusia') {
    $where .= " AND is_bot = 0";
}

$totalRows = 0;
$stmt = mysqli_prepare($conn, "SELECT COUNT(*) AS total FROM pengunjung WHERE $where");
if ($stmt) {
    if ($types !== '') mysqli_stmt_bind_param($stmt, $types, ...$params);
    mysqli_stmt_execute($stmt);
    $row = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    $totalRows = (int) ($row['total'] ?? 0);
    mysqli_stmt_close($stmt);
}
$totalPages = max(1, (int) ceil($totalRows / $perPage));
if ($page > $totalPages) $page = $totalPages;
$offset = ($page - 1) * $perPage;

$logList = [];
$sqlList = "SELECT ip, halaman, referrer, perangkat, browser, os, is_bot, user_agent, created_at
    FROM pengunjung WHERE $where ORDER BY id DESC LIMIT ? OFFSET ?";
$stmt = mysqli_prepare($conn, $sqlList);
if ($stmt) {
    $listTypes = $types . 'ii';
    $listParams = $params;
    $listParams[] = $perPage;
    $listParams[] = $offset;
    mysqli_stmt_bind_param($stmt, $listTypes, ...$listParams);
    mysqli_stmt_execute($stmt);
    $res = mysqli_stmt_get_result($stmt);
    if ($res) {
        while ($row = mysqli_fetch_assoc($res)) $logList[] = $row;
    }
    mysqli_stmt_close($stmt);
}

$onlineList = [];
$latestList = [];
$stat = [
    'online' => 0,
    'hits_hari_ini' => 0, 'ip_hari_ini' => 0,
    'total_hits' => 0, 'total_bot' => 0,
];
$trafficLabels = [];
$trafficHits = [];
$trafficUnik = [];

if ($tableReady) {
    $qOnlineCount = mysqli_query($conn, "SELECT COUNT(DISTINCT ip) AS total FROM pengunjung WHERE is_bot = 0 AND created_at >= DATE_SUB(NOW(), INTERVAL 5 MINUTE)");
    if ($qOnlineCount) {
        $r = mysqli_fetch_assoc($qOnlineCount);
        $stat['online'] = (int) ($r['total'] ?? 0);
    }

    $qOnline = mysqli_query($conn, "SELECT p.ip, p.halaman, p.perangkat, p.browser, p.os, p.created_at, t.hits
        FROM pengunjung p
        INNER JOIN (
            SELECT ip, MAX(id) AS max_id, COUNT(*) AS hits
            FROM pengunjung
            WHERE is_bot = 0 AND created_at >= DATE_SUB(NOW(), INTERVAL 5 MINUTE)
            GROUP BY ip
        ) t ON p.id = t.max_id
        ORDER BY p.created_at DESC
        LIMIT 20");
    if ($qOnline) {
        while ($row = mysqli_fetch_assoc($qOnline)) $onlineList[] = $row;
    }

    $qLatest = mysqli_query($conn, "SELECT ip, halaman, referrer, perangkat, browser, os, is_bot, created_at
        FROM pengunjung ORDER BY id DESC LIMIT 25");
    if ($qLatest) {
        while ($row = mysqli_fetch_assoc($qLatest)) $latestList[] = $row;
    }

    $qStat = mysqli_query($conn, "SELECT
        COUNT(CASE WHEN is_bot = 0 AND created_at >= DATE_SUB(NOW(), INTERVAL 24 HOUR) THEN 1 END) AS hits_hari_ini,
        COUNT(DISTINCT CASE WHEN is_bot = 0 AND created_at >= DATE_SUB(NOW(), INTERVAL 24 HOUR) THEN ip END) AS ip_hari_ini,
        COUNT(CASE WHEN is_bot = 0 THEN 1 END) AS total_hits,
        COUNT(CASE WHEN is_bot = 1 THEN 1 END) AS total_bot
        FROM pengunjung");
    if ($qStat) {
        $r = mysqli_fetch_assoc($qStat);
        foreach (['hits_hari_ini', 'ip_hari_ini', 'total_hits', 'total_bot'] as $k) {
            $stat[$k] = (int) ($r[$k] ?? 0);
        }
    }

    $qTraffic = mysqli_query($conn, "SELECT DATE_FORMAT(created_at, '%Y-%m-%d %H') AS jam, COUNT(*) AS hits, COUNT(DISTINCT ip) AS unik
        FROM pengunjung
        WHERE is_bot = 0 AND created_at >= DATE_SUB(NOW(), INTERVAL 24 HOUR)
        GROUP BY jam
        ORDER BY jam ASC");
    $trafficMap = [];
    if ($qTraffic) {
        while ($row = mysqli_fetch_assoc($qTraffic)) $trafficMap[$row['jam']] = $row;
    }
    for ($h = 23; $h >= 0; $h--) {
        $ts = strtotime("-{$h} hours");
        $key = date('Y-m-d H', $ts);
        $trafficLabels[] = date('H:00', $ts);
        $trafficHits[] = (int) ($trafficMap[$key]['hits'] ?? 0);
        $trafficUnik[] = (int) ($trafficMap[$key]['unik'] ?? 0);
    }

    if (mt_rand(1, 20) === 1) {
        mysqli_query($conn, "DELETE FROM pengunjung WHERE created_at < DATE_SUB(NOW(), INTERVAL 24 HOUR) LIMIT 5000");
    }
}

$pageUrl = function (int $n) use ($q, $status): string {
    $params = ['page' => $n];
    if ($q !== '') $params['q'] = $q;
    if ($status !== 'semua') $params['status'] = $status;
    return 'pengunjung.php?' . http_build_query($params);
};

include __DIR__ . '/header.php';
include __DIR__ . '/sidebar.php';
?>

<main class="flex-1 min-w-0 p-6 bg-gray-100 font-jakarta">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 mb-6">
        <div>
            <h1 class="text-2xl font-bold text-gray-900">Data Pengunjung</h1>
            <p class="text-sm text-gray-500">Pantau trafik, pengunjung online, dan aktivitas mencurigakan di halaman publik.</p>
        </div>
        <button onclick="location.reload()" class="inline-flex items-center gap-1.5 px-3 py-2 rounded-lg bg-white border border-gray-200 text-xs font-semibold text-gray-600 hover:bg-gray-50 transition-colors shadow-sm">
            <svg xmlns="http://www.w3.org/2000/svg" class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
            Refresh
        </button>
    </div>

    <?php if (!$tableReady): ?>
        <div class="mb-6 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800">
            Tabel <code class="font-mono">pengunjung</code> belum bisa dibuat. Pastikan user database punya izin CREATE, atau impor definisi tabel dari <code class="font-mono">sql/buper.sql</code>.
        </div>
    <?php endif; ?>

    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
        <div class="bg-purple-50 border border-purple-200 rounded-xl shadow-sm p-4">
            <div class="flex items-center justify-between">
                <p class="text-xs font-semibold text-purple-900">Online Sekarang</p>
                <span class="relative flex h-2.5 w-2.5">
                    <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-emerald-400 opacity-75"></span>
                    <span class="relative inline-flex rounded-full h-2.5 w-2.5 bg-emerald-500"></span>
                </span>
            </div>
            <p class="text-2xl font-bold text-purple-700 mt-2"><?= e($stat['online']) ?></p>
            <p class="text-[11px] text-purple-500 mt-0.5">5 menit terakhir</p>
        </div>
        <div class="bg-white border border-gray-200 rounded-xl shadow-sm p-4">
            <p class="text-xs font-semibold text-gray-500">24 Jam Terakhir</p>
            <p class="text-2xl font-bold text-gray-900 mt-2"><?= e($stat['hits_hari_ini']) ?></p>
            <p class="text-[11px] text-gray-400 mt-0.5"><?= e($stat['ip_hari_ini']) ?> IP unik</p>
        </div>
        <div class="bg-white border border-gray-200 rounded-xl shadow-sm p-4">
            <p class="text-xs font-semibold text-gray-500">Total Manusia</p>
            <p class="text-2xl font-bold text-gray-900 mt-2"><?= e($stat['total_hits']) ?></p>
            <p class="text-[11px] text-gray-400 mt-0.5">tersimpan (maks 24 jam)</p>
        </div>
        <div class="bg-white border border-gray-200 rounded-xl shadow-sm p-4">
            <p class="text-xs font-semibold text-gray-500">Total Bot</p>
            <p class="text-2xl font-bold text-gray-900 mt-2"><?= e($stat['total_bot']) ?></p>
            <p class="text-[11px] text-gray-400 mt-0.5">terdeteksi 24 jam</p>
        </div>
    </div>

    <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-5 mb-6">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 mb-3 pb-2.5 border-b border-gray-100">
            <div>
                <h2 class="text-base font-bold text-gray-900 leading-tight">Trafik 24 Jam</h2>
                <p class="text-xs text-gray-400">Kunjungan dan IP unik per jam (bot dikecualikan)</p>
            </div>
            <span class="text-[11px] text-gray-400">Total <?= e($stat['total_hits']) ?> kunjungan &middot; <?= e($stat['total_bot']) ?> bot tercatat</span>
        </div>
        <div class="relative w-full h-[230px]">
            <canvas id="trafficChart"></canvas>
        </div>
    </div>

    <div class="bg-white rounded-xl shadow-sm border border-gray-200 overflow-hidden mb-6">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 p-5 pb-3 border-b border-gray-100">
            <div class="flex items-center gap-2">
                <div class="p-1.5 rounded-lg bg-emerald-50 text-emerald-600">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M3 12h4l2 6 4-14 2 8h6"/></svg>
                </div>
                <div>
                    <h2 class="text-base font-bold text-gray-900 leading-tight">Pengunjung Online</h2>
                    <p class="text-xs text-gray-400">Aktif dalam 5 menit terakhir</p>
                </div>
            </div>
            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 text-[11px] font-semibold bg-emerald-50 text-emerald-700 rounded-full border border-emerald-200">
                <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                <?= e($stat['online']) ?> online
            </span>
        </div>
        <?php if (empty($onlineList)): ?>
            <div class="flex flex-col items-center justify-center py-10 text-gray-400">
                <svg xmlns="http://www.w3.org/2000/svg" class="h-8 w-8 text-gray-300 mb-1.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5"><path stroke-linecap="round" stroke-linejoin="round" d="M3 12h4l2 6 4-14 2 8h6"/></svg>
                <p class="text-xs font-medium">Belum ada pengunjung online</p>
            </div>
        <?php else: ?>
            <div class="max-h-[360px] overflow-y-auto">
                <table class="w-full table-fixed text-sm">
                    <thead class="sticky top-0 z-10 bg-gray-50">
                        <tr class="text-[11px] uppercase tracking-wider text-gray-400 bg-gray-50">
                            <th class="text-left font-semibold px-5 py-2.5" style="width:13%">Terakhir Aktif</th>
                            <th class="text-left font-semibold px-3 py-2.5" style="width:13%">IP</th>
                            <th class="text-left font-semibold px-3 py-2.5" style="width:27%">Halaman</th>
                            <th class="text-left font-semibold px-3 py-2.5" style="width:30%">Perangkat</th>
                            <th class="text-left font-semibold px-3 py-2.5" style="width:9%">Hits</th>
                            <th class="px-3 py-2.5" style="width:8%"></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        <?php foreach ($onlineList as $p): $hits = (int) $p['hits']; $dev = trim($p['perangkat'] . ' · ' . $p['browser'] . ' · ' . $p['os'], ' ·'); ?>
                        <tr class="<?= $hits >= 30 ? 'bg-red-50/60' : 'hover:bg-gray-50' ?>">
                            <td class="px-5 py-2.5 text-xs text-gray-500"><span class="block truncate"><?= e(date('H:i:s', strtotime($p['created_at']))) ?></span></td>
                            <td class="px-3 py-2.5 text-xs font-mono text-gray-700"><span class="block truncate" title="<?= e($p['ip']) ?>"><?= e($p['ip']) ?></span></td>
                            <td class="px-3 py-2.5"><span class="block truncate rounded bg-gray-100 px-2 py-0.5 text-[11px] font-mono text-gray-600" title="<?= e($p['halaman']) ?>"><?= e($p['halaman']) ?></span></td>
                            <td class="px-3 py-2.5 text-xs text-gray-600"><span class="block truncate" title="<?= e($dev) ?>"><?= e($dev) ?></span></td>
                            <td class="px-3 py-2.5">
                                <?php if ($hits >= 30): ?>
                                    <span class="inline-flex items-center rounded-full bg-red-100 px-2 py-0.5 text-[11px] font-bold text-red-700" title="Aktivitas tinggi, waspada"><?= e($hits) ?></span>
                                <?php else: ?>
                                    <span class="text-xs font-semibold text-gray-700"><?= e($hits) ?></span>
                                <?php endif; ?>
                            </td>
                            <td class="px-3 py-2.5 text-right">
                                <button type="button" onclick="toggleDetail(this)" class="inline-flex h-6 w-6 items-center justify-center rounded-md border border-gray-200 text-gray-500 hover:bg-gray-100 transition" aria-label="Tampilkan detail">
                                    <svg xmlns="http://www.w3.org/2000/svg" class="h-3.5 w-3.5 transition-transform duration-200" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16M4 12h16"/></svg>
                                </button>
                            </td>
                        </tr>
                        <tr class="hidden">
                            <td colspan="6" class="bg-gray-50/70 px-5 py-3">
                                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-x-6 gap-y-2 text-xs">
                                    <div><span class="block text-[10px] font-semibold uppercase tracking-wide text-gray-400">Perangkat</span><span class="block break-words text-gray-700"><?= e($p['perangkat']) ?></span></div>
                                    <div><span class="block text-[10px] font-semibold uppercase tracking-wide text-gray-400">Browser</span><span class="block break-words text-gray-700"><?= e($p['browser']) ?></span></div>
                                    <div><span class="block text-[10px] font-semibold uppercase tracking-wide text-gray-400">OS</span><span class="block break-words text-gray-700"><?= e($p['os']) ?></span></div>
                                    <div><span class="block text-[10px] font-semibold uppercase tracking-wide text-gray-400">Hits (5 menit)</span><span class="block text-gray-700"><?= e($hits) ?><?= $hits >= 30 ? ' — Waspada' : '' ?></span></div>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>

    <div class="bg-white rounded-xl shadow-sm border border-gray-200 overflow-hidden mb-6">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 p-5 pb-3 border-b border-gray-100">
            <div class="flex items-center gap-2">
                <div class="p-1.5 rounded-lg bg-blue-50 text-blue-600">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16"/></svg>
                </div>
                <div>
                    <h2 class="text-base font-bold text-gray-900 leading-tight">Pengunjung Terbaru</h2>
                    <p class="text-xs text-gray-400">25 kunjungan terakhir, termasuk bot</p>
                </div>
            </div>
            <span class="px-2.5 py-1 text-[11px] font-semibold bg-blue-50 text-blue-700 rounded-full border border-blue-200"><?= e(count($latestList)) ?> terakhir</span>
        </div>
        <?php if (empty($latestList)): ?>
            <div class="flex flex-col items-center justify-center py-10 text-gray-400">
                <svg xmlns="http://www.w3.org/2000/svg" class="h-8 w-8 text-gray-300 mb-1.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5"><path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16"/></svg>
                <p class="text-xs font-medium">Belum ada data pengunjung</p>
            </div>
        <?php else: ?>
            <div class="max-h-[460px] overflow-y-auto">
                <table class="w-full table-fixed text-sm">
                    <thead class="sticky top-0 z-10 bg-gray-50">
                        <tr class="text-[11px] uppercase tracking-wider text-gray-400 bg-gray-50">
                            <th class="text-left font-semibold px-5 py-2.5" style="width:14%">Waktu</th>
                            <th class="text-left font-semibold px-3 py-2.5" style="width:12%">IP</th>
                            <th class="text-left font-semibold px-3 py-2.5" style="width:26%">Halaman</th>
                            <th class="text-left font-semibold px-3 py-2.5" style="width:28%">Perangkat</th>
                            <th class="text-left font-semibold px-3 py-2.5" style="width:12%">Status</th>
                            <th class="px-3 py-2.5" style="width:8%"></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        <?php foreach ($latestList as $p): $bot = (int) $p['is_bot'] === 1; $dev = trim($p['perangkat'] . ' · ' . $p['browser'] . ' · ' . $p['os'], ' ·'); ?>
                        <tr class="<?= $bot ? 'bg-red-50/50' : 'hover:bg-gray-50' ?>">
                            <td class="px-5 py-2.5 text-xs text-gray-500"><span class="block truncate"><?= e(date('d/m H:i', strtotime($p['created_at']))) ?></span></td>
                            <td class="px-3 py-2.5 text-xs font-mono text-gray-700"><span class="block truncate" title="<?= e($p['ip']) ?>"><?= e($p['ip']) ?></span></td>
                            <td class="px-3 py-2.5"><span class="block truncate rounded bg-gray-100 px-2 py-0.5 text-[11px] font-mono text-gray-600" title="<?= e($p['halaman']) ?>"><?= e($p['halaman']) ?></span></td>
                            <td class="px-3 py-2.5 text-xs text-gray-600"><span class="block truncate" title="<?= e($dev) ?>"><?= e($dev) ?></span></td>
                            <td class="px-3 py-2.5">
                                <?php if ($bot): ?>
                                    <span class="inline-flex items-center rounded-full bg-red-100 px-2 py-0.5 text-[11px] font-bold text-red-700">Bot</span>
                                <?php else: ?>
                                    <span class="inline-flex items-center rounded-full bg-emerald-100 px-2 py-0.5 text-[11px] font-bold text-emerald-700">Manusia</span>
                                <?php endif; ?>
                            </td>
                            <td class="px-3 py-2.5 text-right">
                                <button type="button" onclick="toggleDetail(this)" class="inline-flex h-6 w-6 items-center justify-center rounded-md border border-gray-200 text-gray-500 hover:bg-gray-100 transition" aria-label="Tampilkan detail">
                                    <svg xmlns="http://www.w3.org/2000/svg" class="h-3.5 w-3.5 transition-transform duration-200" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16M4 12h16"/></svg>
                                </button>
                            </td>
                        </tr>
                        <tr class="hidden">
                            <td colspan="6" class="bg-gray-50/70 px-5 py-3">
                                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-x-6 gap-y-2 text-xs">
                                    <div><span class="block text-[10px] font-semibold uppercase tracking-wide text-gray-400">Referrer</span><span class="block break-all text-gray-700"><?= e($p['referrer'] !== '' ? $p['referrer'] : '-') ?></span></div>
                                    <div><span class="block text-[10px] font-semibold uppercase tracking-wide text-gray-400">Browser / OS</span><span class="block break-words text-gray-700"><?= e($p['browser']) ?> / <?= e($p['os']) ?></span></div>
                                    <div><span class="block text-[10px] font-semibold uppercase tracking-wide text-gray-400">Perangkat</span><span class="block break-words text-gray-700"><?= e($p['perangkat']) ?></span></div>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>

    <div class="bg-white rounded-xl shadow-sm border border-gray-200 overflow-hidden">
        <div class="p-5 pb-3 border-b border-gray-100">
            <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-3">
                <div>
                    <h2 class="text-base font-bold text-gray-900 leading-tight">Log Kunjungan</h2>
                    <p class="text-xs text-gray-400">Kunjungan tersimpan 24 jam. Baris merah menandai bot.</p>
                </div>
                <form method="get" class="flex flex-col sm:flex-row gap-2">
                    <input type="text" name="q" value="<?= e($q) ?>" placeholder="Cari IP, halaman, referrer..." class="w-full sm:w-64 rounded-lg border border-gray-300 px-3 py-2 text-xs focus:ring-2 focus:ring-purple-500 focus:border-purple-500 outline-none">
                    <select name="status" class="rounded-lg border border-gray-300 px-3 py-2 text-xs focus:ring-2 focus:ring-purple-500 focus:border-purple-500 outline-none">
                        <option value="semua" <?= $status === 'semua' ? 'selected' : '' ?>>Semua</option>
                        <option value="manusia" <?= $status === 'manusia' ? 'selected' : '' ?>>Manusia</option>
                        <option value="bot" <?= $status === 'bot' ? 'selected' : '' ?>>Bot</option>
                    </select>
                    <button type="submit" class="rounded-lg bg-purple-700 px-4 py-2 text-xs font-semibold text-white hover:bg-purple-800 transition-colors">Filter</button>
                    <?php if ($q !== '' || $status !== 'semua'): ?>
                        <a href="pengunjung.php" class="rounded-lg border border-gray-300 px-4 py-2 text-xs font-semibold text-gray-600 hover:bg-gray-50 transition-colors text-center">Reset</a>
                    <?php endif; ?>
                </form>
            </div>
            <p class="text-[11px] text-gray-400 mt-2">Menampilkan <?= e(count($logList)) ?> dari <?= e($totalRows) ?> kunjungan.</p>
        </div>
        <?php if (empty($logList)): ?>
            <div class="flex flex-col items-center justify-center py-12 text-gray-400">
                <svg xmlns="http://www.w3.org/2000/svg" class="h-8 w-8 text-gray-300 mb-1.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5"><path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16"/></svg>
                <p class="text-xs font-medium">Tidak ada data yang cocok</p>
            </div>
        <?php else: ?>
            <div class="max-h-[600px] overflow-y-auto">
                <table class="w-full table-fixed text-sm">
                    <thead class="sticky top-0 z-10 bg-gray-50">
                        <tr class="text-[11px] uppercase tracking-wider text-gray-400 bg-gray-50">
                            <th class="text-left font-semibold px-5 py-2.5" style="width:13%">Waktu</th>
                            <th class="text-left font-semibold px-3 py-2.5" style="width:13%">IP</th>
                            <th class="text-left font-semibold px-3 py-2.5" style="width:23%">Halaman</th>
                            <th class="text-left font-semibold px-3 py-2.5" style="width:27%">Perangkat</th>
                            <th class="text-left font-semibold px-3 py-2.5" style="width:14%">Status</th>
                            <th class="px-3 py-2.5" style="width:10%"></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        <?php foreach ($logList as $p): $bot = (int) $p['is_bot'] === 1; $dev = trim($p['perangkat'] . ' · ' . $p['browser'] . ' · ' . $p['os'], ' ·'); ?>
                        <tr class="<?= $bot ? 'bg-red-50/50' : 'hover:bg-gray-50' ?>">
                            <td class="px-5 py-2.5 text-xs text-gray-500"><span class="block truncate"><?= e(date('d/m H:i:s', strtotime($p['created_at']))) ?></span></td>
                            <td class="px-3 py-2.5 text-xs font-mono text-gray-700"><span class="block truncate" title="<?= e($p['ip']) ?>"><?= e($p['ip']) ?></span></td>
                            <td class="px-3 py-2.5"><span class="block truncate rounded bg-gray-100 px-2 py-0.5 text-[11px] font-mono text-gray-600" title="<?= e($p['halaman']) ?>"><?= e($p['halaman']) ?></span></td>
                            <td class="px-3 py-2.5 text-xs text-gray-600"><span class="block truncate" title="<?= e($dev) ?>"><?= e($dev) ?></span></td>
                            <td class="px-3 py-2.5">
                                <?php if ($bot): ?>
                                    <span class="inline-flex items-center rounded-full bg-red-100 px-2 py-0.5 text-[11px] font-bold text-red-700">Bot</span>
                                <?php else: ?>
                                    <span class="inline-flex items-center rounded-full bg-emerald-100 px-2 py-0.5 text-[11px] font-bold text-emerald-700">Manusia</span>
                                <?php endif; ?>
                            </td>
                            <td class="px-3 py-2.5 text-right">
                                <button type="button" onclick="toggleDetail(this)" class="inline-flex h-6 w-6 items-center justify-center rounded-md border border-gray-200 text-gray-500 hover:bg-gray-100 transition" aria-label="Tampilkan detail">
                                    <svg xmlns="http://www.w3.org/2000/svg" class="h-3.5 w-3.5 transition-transform duration-200" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16M4 12h16"/></svg>
                                </button>
                            </td>
                        </tr>
                        <tr class="hidden">
                            <td colspan="6" class="bg-gray-50/70 px-5 py-3">
                                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-x-6 gap-y-2 text-xs">
                                    <div><span class="block text-[10px] font-semibold uppercase tracking-wide text-gray-400">Referrer</span><span class="block break-all text-gray-700"><?= e($p['referrer'] !== '' ? $p['referrer'] : '-') ?></span></div>
                                    <div><span class="block text-[10px] font-semibold uppercase tracking-wide text-gray-400">Browser / OS</span><span class="block break-words text-gray-700"><?= e($p['browser']) ?> / <?= e($p['os']) ?></span></div>
                                    <div><span class="block text-[10px] font-semibold uppercase tracking-wide text-gray-400">Perangkat</span><span class="block break-words text-gray-700"><?= e($p['perangkat']) ?></span></div>
                                    <div class="sm:col-span-2 lg:col-span-1"><span class="block text-[10px] font-semibold uppercase tracking-wide text-gray-400">User Agent</span><span class="block break-all text-gray-500"><?= e($p['user_agent'] !== '' ? $p['user_agent'] : '-') ?></span></div>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <?php if ($totalPages > 1): ?>
            <div class="flex flex-col sm:flex-row items-center justify-between gap-2 px-5 py-3 border-t border-gray-100">
                <p class="text-[11px] text-gray-400">Halaman <?= e($page) ?> dari <?= e($totalPages) ?></p>
                <div class="flex items-center gap-1">
                    <?php if ($page > 1): ?>
                        <a href="<?= e($pageUrl(1)) ?>" class="px-2.5 py-1.5 rounded-lg border border-gray-200 text-xs text-gray-600 hover:bg-gray-50">&laquo;</a>
                        <a href="<?= e($pageUrl($page - 1)) ?>" class="px-2.5 py-1.5 rounded-lg border border-gray-200 text-xs text-gray-600 hover:bg-gray-50">Prev</a>
                    <?php endif; ?>
                    <?php for ($n = max(1, $page - 2); $n <= min($totalPages, $page + 2); $n++): ?>
                        <a href="<?= e($pageUrl($n)) ?>" class="px-2.5 py-1.5 rounded-lg border text-xs <?= $n === $page ? 'bg-purple-700 border-purple-700 text-white' : 'border-gray-200 text-gray-600 hover:bg-gray-50' ?>"><?= e($n) ?></a>
                    <?php endfor; ?>
                    <?php if ($page < $totalPages): ?>
                        <a href="<?= e($pageUrl($page + 1)) ?>" class="px-2.5 py-1.5 rounded-lg border border-gray-200 text-xs text-gray-600 hover:bg-gray-50">Next</a>
                        <a href="<?= e($pageUrl($totalPages)) ?>" class="px-2.5 py-1.5 rounded-lg border border-gray-200 text-xs text-gray-600 hover:bg-gray-50">&raquo;</a>
                    <?php endif; ?>
                </div>
            </div>
            <?php endif; ?>
        <?php endif; ?>
    </div>

</main>

<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.7/dist/chart.umd.min.js"></script>
<script>
const trafficCanvas = document.getElementById('trafficChart');
if (trafficCanvas) {
    new Chart(trafficCanvas.getContext('2d'), {
        type: 'bar',
        data: {
            labels: <?= json_encode($trafficLabels) ?>,
            datasets: [
                {
                    label: 'Kunjungan',
                    data: <?= json_encode($trafficHits) ?>,
                    backgroundColor: '#a855f7',
                    borderColor: '#9333ea',
                    borderWidth: 1,
                    borderRadius: 5,
                    maxBarThickness: 28
                },
                {
                    label: 'IP Unik',
                    data: <?= json_encode($trafficUnik) ?>,
                    type: 'line',
                    borderColor: '#059669',
                    backgroundColor: '#059669',
                    borderWidth: 2,
                    tension: 0.3,
                    pointRadius: 2,
                    pointHoverRadius: 4
                }
            ]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: { position: 'bottom', labels: { boxWidth: 10, font: { size: 10 } } }
            },
            scales: {
                y: { beginAtZero: true, ticks: { precision: 0, font: { size: 10 } } },
                x: { grid: { display: false }, ticks: { font: { size: 10 } } }
            }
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

<?php include __DIR__ . '/footer.php'; ?>

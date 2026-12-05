<?php
// Komponen header halaman landing.
// Set $pageTitle, $pageSubtitle, $pageIcon sebelum include.
$pageTitle    = $pageTitle ?? 'Buper Jepara';
$pageSubtitle = $pageSubtitle ?? '';
$pageIcon     = $pageIcon ?? 'bi-stars';
$pageKicker   = $pageKicker ?? 'Bumi Perkemahan Kwarcab Jepara';
$namaHeader   = getPengaturan($conn, 'nama_website') ?: 'Buper Jepara';
$logoPramukaHeader = getPengaturan($conn, 'logo_pramuka');
?>
<section class="relative overflow-hidden bg-gradient-to-br from-brown-900 via-brown-800 to-purple-900 text-white">
    <div class="pointer-events-none absolute -top-28 -right-20 h-80 w-80 rounded-full bg-emerald-400/20 blur-3xl"></div>
    <div class="pointer-events-none absolute -bottom-36 -left-24 h-96 w-96 rounded-full bg-purple-400/20 blur-3xl"></div>
    <div class="pointer-events-none absolute inset-0 opacity-20" style="background-image: radial-gradient(rgba(255,255,255,.35) 1px, transparent 1px); background-size: 28px 28px;"></div>
    <?php if (!empty($logoPramukaHeader)): ?>
    <div class="pointer-events-none absolute left-1/2 top-1/2 h-[240%] w-[160%] opacity-[0.1]"
         style="background-image:url('../<?= e($logoPramukaHeader) ?>'); background-repeat:repeat; background-size:120px 120px; background-position:center; transform:translate(-50%, -50%) rotate(-8deg);"></div>
    <?php endif; ?>

    <div class="relative w-full px-4 sm:px-6 lg:px-8 py-14 md:py-20">
        <nav class="flex items-center gap-2 text-xs text-white/60 mb-6">
            <a href="../index.php" class="hover:text-emerald-300 transition">Beranda</a>
            <i class="bi bi-chevron-right text-[10px]"></i>
            <span class="text-white/90"><?= e($pageTitle) ?></span>
        </nav>

        <div class="max-w-3xl">
            <div class="inline-flex items-center gap-2 px-3 py-1.5 rounded-full bg-white/10 border border-white/15 text-emerald-200 text-[11px] font-semibold uppercase tracking-widest mb-5">
                <i class="bi <?= e($pageIcon) ?>"></i>
                <?= e($pageKicker) ?>
            </div>
            <h1 class="text-3xl md:text-5xl font-bold tracking-tight leading-tight mb-4">
                <?= e($pageTitle) ?>
            </h1>
            <?php if ($pageSubtitle !== ''): ?>
            <p class="text-white/70 text-sm md:text-base leading-relaxed max-w-2xl">
                <?= e($pageSubtitle) ?>
            </p>
            <?php endif; ?>
        </div>
    </div>
</section>

<?php
$logoWosmFooter = getPengaturan($conn, 'logo_wosm');
$namaFooter = $profil['nama_buper'] ?? (getPengaturan($conn, 'nama_website') ?: 'Buper Jepara');
?>
<style>
    @media (hover: hover) {
        section [class~="rounded-2xl"][class~="shadow-md"],
        section [class~="rounded-2xl"][class~="shadow-lg"],
        section [class~="rounded-2xl"][class~="border"],
        section [class~="rounded-2xl"][class~="bg-gradient-to-r"],
        section [class~="rounded-3xl"][class~="shadow-lg"],
        section [class~="rounded-3xl"][class~="border"] {
            transition: translate 0.3s ease, box-shadow 0.3s ease, border-color 0.3s ease;
        }
        section [class~="rounded-2xl"][class~="shadow-md"]:hover,
        section [class~="rounded-2xl"][class~="shadow-lg"]:hover,
        section [class~="rounded-2xl"][class~="border"]:hover,
        section [class~="rounded-2xl"][class~="bg-gradient-to-r"]:hover,
        section [class~="rounded-3xl"][class~="shadow-lg"]:hover,
        section [class~="rounded-3xl"][class~="border"]:hover {
            translate: 0 -6px;
            box-shadow: 0 18px 32px -12px rgba(62, 39, 35, 0.3);
            border-color: #c4b5fd;
        }
    }
    @media (prefers-reduced-motion: reduce) {
        section [class~="rounded-2xl"]:hover,
        section [class~="rounded-3xl"]:hover { translate: none !important; }
    }
</style>
<footer class="relative overflow-hidden bg-gradient-to-br from-purple-950 via-purple-900 to-purple-800 text-white py-8 text-center text-sm border-t border-purple-700/40">
    <?php if (!empty($logoWosmFooter)): ?>
    <div class="pointer-events-none absolute inset-0 opacity-[0.1]"
         style="background-image:url('../<?= e($logoWosmFooter) ?>'); background-repeat:repeat; background-size:64px 64px; background-position:0 0;"></div>
    <?php endif; ?>
    <div class="relative">
        &copy; <?= date('Y') ?> <?= e($namaFooter) ?>. All rights reserved.
    </div>
</footer>

<?php include __DIR__ . '/whatsapp_float.php'; ?>

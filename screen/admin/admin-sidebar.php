<?php
$adminMenu = $adminMenu ?? [
    ['key' => 'beranda', 'label' => 'Beranda', 'href' => url('screen/admin/beranda-screen.php')],
    ['key' => 'petugas', 'label' => 'CRUD Petugas', 'href' => url('screen/admin/petugas-screen.php')],
    ['key' => 'pengangkutan', 'label' => 'Request Pengangkutan', 'href' => url('screen/admin/pengangkutan-screen.php')],
    ['key' => 'laporan', 'label' => 'To Do Pengangkutan', 'href' => url('screen/admin/laporan-screen.php')],
];

$adminIcons = [
    'beranda' => '<path stroke-linecap="round" stroke-linejoin="round" d="M3 10.5 12 3l9 7.5V20a1 1 0 0 1-1 1h-5v-6H9v6H4a1 1 0 0 1-1-1z"/>',
    'petugas' => '<path stroke-linecap="round" stroke-linejoin="round" d="M15 19.128a9.38 9.38 0 0 0 2.625.372 9.337 9.337 0 0 0 4.121-.952 4.125 4.125 0 0 0-7.533-2.493M15 19.128v-.003c0-1.113-.285-2.16-.786-3.07M15 19.128v.106A12.318 12.318 0 0 1 8.624 21c-2.331 0-4.512-.645-6.374-1.766l-.001-.109a6.375 6.375 0 0 1 11.964-3.07M12 6.375a3.375 3.375 0 1 1-6.75 0 3.375 3.375 0 0 1 6.75 0Zm8.25 2.25a2.625 2.625 0 1 1-5.25 0 2.625 2.625 0 0 1 5.25 0Z"/>',
    'pengangkutan' => '<path stroke-linecap="round" stroke-linejoin="round" d="M8.25 18.75a1.5 1.5 0 0 1-3 0m3 0a1.5 1.5 0 0 0-3 0m3 0h6m-9 0H3.375a1.125 1.125 0 0 1-1.125-1.125V14.25m17.25 4.5a1.5 1.5 0 0 1-3 0m3 0a1.5 1.5 0 0 0-3 0m3 0h1.125c.621 0 1.129-.504 1.09-1.124a17.902 17.902 0 0 0-3.213-9.193 2.056 2.056 0 0 0-1.58-.86H14.25M16.5 18.75h-2.25m0-11.177v-.958c0-.568-.422-1.048-.987-1.106a48.554 48.554 0 0 0-10.026 0 1.106 1.106 0 0 0-.987 1.106v7.635m12-6.677v6.677m0 4.5v-4.5m0 0h-12"/>',
    'laporan' => '<path stroke-linecap="round" stroke-linejoin="round" d="M3 13.125C3 12.504 3.504 12 4.125 12h2.25c.621 0 1.125.504 1.125 1.125v6.75C7.5 20.496 6.996 21 6.375 21h-2.25A1.125 1.125 0 0 1 3 19.875v-6.75ZM9.75 8.625c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125v11.25c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 0 1-1.125-1.125V8.625ZM16.5 4.125c0-.621.504-1.125 1.125-1.125h2.25C20.496 3 21 3.504 21 4.125v15.75c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 0 1-1.125-1.125V4.125Z"/>',
];

$adminActive = $adminActive ?? '';
?>
<aside class="sticky top-0 flex h-screen w-64 shrink-0 flex-col overflow-y-auto bg-[#a8c4d8] text-white">
    <a href="<?= htmlspecialchars(url('screen/admin/beranda-screen.php')) ?>" class="flex items-center gap-3 px-5 py-6">
        <img src="<?= htmlspecialchars(asset('src/img/logo-reclaim.png')) ?>" alt=""
             class="h-11 w-11 shrink-0 object-contain brightness-0 invert">
        <span class="leading-tight">
            <span class="block text-lg font-bold tracking-tight">reClaim</span>
            <span class="block text-sm font-medium text-white/90">Dasbor Satuan Umum</span>
        </span>
    </a>

    <nav class="mt-2 flex flex-col" aria-label="Menu admin">
        <?php foreach ($adminMenu as $menu): ?>
            <?php $isActive = $menu['key'] === $adminActive; ?>
            <a href="<?= htmlspecialchars($menu['href']) ?>"
               class="flex items-center gap-4 px-5 py-4 text-sm font-semibold transition <?= $isActive ? 'bg-[#7e9cb5] text-white' : 'text-white/95 hover:bg-white/15' ?>"
               <?= $isActive ? 'aria-current="page"' : '' ?>>
                <svg class="h-6 w-6 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                    <?= $adminIcons[$menu['key']] ?? '' ?>
                </svg>
                <span><?= htmlspecialchars($menu['label']) ?></span>
            </a>
        <?php endforeach; ?>
    </nav>
</aside>

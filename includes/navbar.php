<?php
// Ganti isi header lama kamu dengan file ini.

// Deteksi menu aktif otomatis dari alamat halaman (bisa ditimpa: $activePage = 'katalog';)
$path = $_SERVER['SCRIPT_NAME'];

// Jumlah notifikasi belum dibaca (badge di menu Barang Ku)
$navNotificationCount = 0;
if (is_logged_in()) {
    try {
        if (!isset($db)) {
            require_once __DIR__ . '/../routes/conect.php';
        }
        if (isset($db)) {
            require_once __DIR__ . '/../routes/proses_claim.php';
            $navNotificationCount = unread_notification_count($db, (int) current_user()['id']);
        }
    } catch (Throwable $e) {
        $navNotificationCount = 0;
    }
}
$navNotificationBadge = $navNotificationCount > 0
    ? '<span class="ml-1 inline-flex min-w-5 items-center justify-center rounded-full bg-rose-600 px-1.5 py-0.5 text-[10px] font-bold text-white">' . $navNotificationCount . '</span>'
    : '';
$activePage = $activePage ?? match (true) {
    ($_GET['intent'] ?? '') === 'mine' => 'barangku',
    str_contains($path, '/catalog/')   => 'katalog',
    str_contains($path, '/about/')     => 'tentang',   // sesuaikan dengan folder halaman Tentang
    basename($path) === 'index.php'    => 'home',
    default                            => '',
};

$navLink = fn(string $key): string => 'text-sm transition ' . ($activePage === $key
    ? 'font-semibold text-neutral-900'
    : 'font-medium text-neutral-400 hover:text-neutral-900');

$katalogUrl = htmlspecialchars(url('screen/catalog/catalog-screen.php'));

// [label, nilai ?category=, emoji]
$menuKategori = [
    ['Furniture',  'furniture',  '🪑'],
    ['Elektronik', 'elektronik', '💻'],
    ['Peralatan',  'peralatan',  '🛠️'],
    ['Lainnya',    'lainnya',    '📦'],
];
?>
<header class="fixed top-0 z-50 w-full bg-neutral-200 text-neutral-900 shadow-sm">

    <nav class="mx-auto flex h-20 max-w-6xl items-center gap-4 px-5 sm:px-6 md:gap-8">

        <!-- LOGO -->
        <a href="<?= htmlspecialchars(url('index.php')) ?>"
           class="flex shrink-0 items-center text-2xl font-bold leading-none tracking-tight text-blue-600" aria-label="reclaim">
            <span aria-hidden="true">re</span>
            <img src="<?= htmlspecialchars(url('src/img/logo-reclaim.png')) ?>" alt="" class="mx-px h-[1.1em] w-auto"
                 onerror="this.replaceWith(document.createTextNode('c'))">
            <span aria-hidden="true">laim</span>
        </a>


        <!-- SEARCH (desktop) -->
        <form action="<?= $katalogUrl ?>" method="get" class="hidden max-w-md flex-1 md:block">
            <label class="flex h-11 items-center gap-3 rounded-lg bg-neutral-100 px-4 focus-within:ring-2 focus-within:ring-[#277784]">
                <svg class="h-5 w-5 shrink-0 text-neutral-400" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path stroke-linecap="round" d="m20 20-3.5-3.5"/></svg>
                <input type="search" name="q" placeholder="Search" aria-label="Cari barang"
                       class="min-w-0 flex-1 appearance-none rounded-none border-0! bg-transparent p-0! text-sm shadow-none! outline-none ring-0! placeholder:text-neutral-400 focus:ring-0!">
            </label>
        </form>


        <!-- MENU (desktop) -->
        <div class="hidden items-center gap-8 md:flex">

            <a href="<?= htmlspecialchars(url('index.php')) ?>" class="<?= $navLink('home') ?>">Home</a>

            <a href="#" class="<?= $navLink('tentang') ?>">Tentang</a> <!-- ganti href ke halaman Tentang -->

            <!-- KATALOG (dropdown kategori) -->
            <details class="group relative">
                <summary class="<?= $navLink('katalog') ?> flex cursor-pointer list-none items-center gap-1.5 [&::-webkit-details-marker]:hidden">
                    Katalog
                    <svg class="h-4 w-4 transition duration-200 group-open:rotate-180" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="m6 9 6 6 6-6"/>
                    </svg>
                </summary>

                <div class="absolute left-0 top-full z-50 mt-5 w-60 rounded-xl border border-neutral-200 bg-white p-2 shadow-xl">
                    <p class="px-3 py-2 text-xs font-semibold uppercase tracking-wider text-neutral-400">Kategori Barang</p>

                    <?php foreach ($menuKategori as [$label, $value, $emoji]): ?>
                        <a href="<?= $katalogUrl ?>?category=<?= urlencode($value) ?>"
                           class="flex items-center gap-3 rounded-lg px-3 py-3 text-sm text-neutral-600 transition hover:bg-neutral-100 hover:text-[#277784]">
                            <span aria-hidden="true"><?= $emoji ?></span>
                            <?= htmlspecialchars($label) ?>
                        </a>
                    <?php endforeach; ?>

                    <div class="my-2 border-t border-neutral-200"></div>

                    <a href="<?= $katalogUrl ?>"
                       class="block rounded-lg px-3 py-3 text-sm font-semibold text-[#277784] transition hover:bg-neutral-100">
                        Lihat Semua Barang &rarr;
                    </a>
                </div>
            </details>

            <a href="<?= htmlspecialchars(url('index.php?intent=mine')) ?>" class="<?= $navLink('barangku') ?>">Barang Ku<?= $navNotificationBadge ?></a>
        </div>


        <!-- KANAN: ikon + akun -->
        <div class="ml-auto flex items-center gap-4 md:ml-0 md:gap-5">
        
        <?php if (is_logged_in()): ?>

            <a href="#" aria-label="Favorit" class="hidden sm:block"> <!-- ganti href -->
                <svg class="h-6 w-6" fill="none" stroke="currentColor" stroke-width="1.7" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M20.8 8.8c0 4.2-8.8 10-8.8 10s-8.8-5.8-8.8-10A4.8 4.8 0 0 1 12 6.5a4.8 4.8 0 0 1 8.8 2.3Z"/></svg>
            </a>

            <a href="#" aria-label="Keranjang" class="hidden sm:block"> <!-- ganti href, atau hapus jika tidak dipakai -->
                <svg class="h-6 w-6" fill="none" stroke="currentColor" stroke-width="1.7" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 4h2l2.4 10.2a1 1 0 0 0 1 .8h8.4a1 1 0 0 0 1-.8L20 8H6.2"/><circle cx="9.5" cy="19" r="1.3"/><circle cx="16.5" cy="19" r="1.3"/></svg>
            </a>
        
        <?php endif; ?>

            <?php if (is_logged_in()): ?>

                <a href="<?= htmlspecialchars(url('screen/account/account-screen.php')) ?>" aria-label="Account"
                   class="flex h-10 w-10 items-center justify-center rounded-full transition hover:bg-[#277784] hover:text-white">
                    <svg class="h-6 w-6" fill="none" stroke="currentColor" stroke-width="1.7" viewBox="0 0 24 24"><circle cx="12" cy="8" r="3.5"/><path stroke-linecap="round" d="M5 20c0-3.5 3-6 7-6s7 2.5 7 6"/></svg>
                </a>

            <?php else: ?>

                <a href="<?= htmlspecialchars(url('screen/auth/login-screen.php')) ?>"
                   class="rounded-lg px-2 py-2 text-sm font-semibold text-neutral-900 transition hover:text-[#277784]">
                    Masuk
                </a>

                <a href="<?= htmlspecialchars(url('screen/auth/signin-screen.php')) ?>"
                   class="rounded-lg bg-[#277784] px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-[#1d5d68]">
                    Daftar
                </a>

            <?php endif; ?>


            <!-- MENU HP -->
            <details class="group relative md:hidden">

                <summary class="flex h-11 w-11 cursor-pointer list-none items-center justify-center rounded-xl bg-neutral-100 [&::-webkit-details-marker]:hidden" aria-label="Menu">
                    <svg class="h-6 w-6 group-open:hidden" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 7h16M4 12h16M4 17h16"/></svg>
                    <svg class="hidden h-6 w-6 group-open:block" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="m6 6 12 12M18 6 6 18"/></svg>
                </summary>

                <div class="absolute right-0 top-full mt-4 w-64 rounded-xl border border-neutral-200 bg-white p-3 shadow-xl">

                    <form action="<?= $katalogUrl ?>" method="get" class="mb-2">
                        <input type="search" name="q" placeholder="Search" aria-label="Cari barang"
                               class="h-11 w-full rounded-lg border-0! bg-neutral-100 px-4! text-sm shadow-none! outline-none focus:ring-2! focus:ring-[#277784]!">
                    </form>

                    <a href="<?= htmlspecialchars(url('index.php')) ?>" class="block rounded-lg px-4 py-3 text-sm font-semibold hover:bg-neutral-100">Home</a>
                    <a href="#" class="block rounded-lg px-4 py-3 text-sm font-semibold hover:bg-neutral-100">Tentang</a>

                    <details class="group">
                        <summary class="flex cursor-pointer list-none items-center justify-between rounded-lg px-4 py-3 text-sm font-semibold hover:bg-neutral-100 [&::-webkit-details-marker]:hidden">
                            Katalog
                            <svg class="h-4 w-4 transition group-open:rotate-180" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="m6 9 6 6 6-6"/></svg>
                        </summary>
                        <div class="ml-3 border-l border-neutral-200 pl-3">
                            <?php foreach ($menuKategori as [$label, $value, $emoji]): ?>
                                <a href="<?= $katalogUrl ?>?category=<?= urlencode($value) ?>"
                                   class="block rounded-lg px-3 py-2 text-sm text-neutral-500 hover:text-[#277784]">
                                    <?= htmlspecialchars($label) ?>
                                </a>
                            <?php endforeach; ?>
                            <a href="<?= $katalogUrl ?>" class="block rounded-lg px-3 py-2 text-sm font-semibold text-[#277784]">Lihat Semua</a>
                        </div>
                    </details>

                    <a href="<?= htmlspecialchars(url('index.php?intent=mine')) ?>" class="block rounded-lg px-4 py-3 text-sm font-semibold hover:bg-neutral-100">Barang Ku<?= $navNotificationBadge ?></a>

                    <div class="my-2 border-t border-neutral-200"></div>

                    <?php if (is_logged_in()): ?>
                        <a href="<?= htmlspecialchars(url('screen/account/account-screen.php')) ?>" class="block rounded-lg px-4 py-3 text-sm font-semibold text-[#277784] hover:bg-neutral-100">Account</a>
                        <a href="<?= htmlspecialchars(url('screen/auth/logout.php')) ?>" class="block rounded-lg px-4 py-3 text-sm font-semibold text-rose-600 hover:bg-neutral-100">Keluar</a>
                    <?php else: ?>
                        <a href="<?= htmlspecialchars(url('screen/auth/login-screen.php')) ?>" class="block rounded-lg px-4 py-3 text-sm font-semibold text-[#277784] hover:bg-neutral-100">Masuk</a>
                        <a href="<?= htmlspecialchars(url('screen/auth/signin-screen.php')) ?>" class="block rounded-lg px-4 py-3 text-sm font-semibold hover:bg-neutral-100">Daftar</a>
                    <?php endif; ?>
                </div>
            </details>
        </div>

    </nav>
</header>

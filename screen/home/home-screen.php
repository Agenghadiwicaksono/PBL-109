<?php

require_once __DIR__ . '/../../routes/conect.php';
require_once __DIR__ . '/../../routes/proses_item.php';

$products = [];
if (isset($db)) {
    try {
        $products = list_items($db);
    } catch (Throwable $e) {
        error_log($e->getMessage());
    }
}
$recent = array_slice($products, 0, 4);   // 4 produk untuk "Recently Added"

// [label, nilai ?category=, emoji] -> sesuaikan dengan kategori di database kamu
$categories = [
    ['Semua',      '',           '🗂️'],
    ['Furniture',  'furniture',  '🪑'],
    ['Elektronik', 'elektronik', '💻'],
    ['Peralatan',  'peralatan',  '🛠️'],
    ['Buku',       'buku',       '📚'],
    ['Lainnya',    'lainnya',    '📦'],
];

/**
 * Kartu produk (dipakai di "Recently Added" dan di daftar produk).
 * Ubah desain kartu cukup di sini.
 */
if (!function_exists('product_card')) {
    function product_card(array $product, bool $favorite = false): void
    {
        $name   = htmlspecialchars($product['name']);
        $descText = ($product['description'] ?? '') !== ''
            ? $product['description']
            : 'Barang ini masih dalam kondisi bagus dan dapat dijadikan barang refurbish';
        $desc   = htmlspecialchars($descText);
        $detail = htmlspecialchars(url('screen/catalog/detail-screen.php?id=' . $product['id']));
        $claim  = htmlspecialchars(url('index.php?intent=claim&id=' . $product['id']));
        $img    = htmlspecialchars(item_image($product['picture'] ?? null));
        ?>
        <article class="group relative flex flex-col rounded-lg bg-neutral-100 shadow-sm transition duration-300 hover:-translate-y-1 hover:shadow-lg">

            <?php if ($favorite): ?>
                <button type="button" aria-label="Tambahkan ke favorit" aria-pressed="false"
                        class="absolute right-4 top-4 z-10 text-neutral-900 transition hover:text-rose-500">
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.7" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M20.8 8.8c0 4.2-8.8 10-8.8 10s-8.8-5.8-8.8-10A4.8 4.8 0 0 1 12 6.5a4.8 4.8 0 0 1 8.8 2.3Z"/></svg>
                </button>
            <?php endif; ?>

            <a href="<?= $detail ?>" class="flex h-48 items-center justify-center overflow-hidden p-6">
                <img src="<?= $img ?>" alt="<?= $name ?>" loading="lazy"
                     class="h-full w-full object-contain transition duration-300 group-hover:scale-105">
            </a>

            <div class="flex flex-1 flex-col items-center px-5 pb-6 text-center">
                <h3 class="text-lg font-bold text-neutral-900"><?= $name ?></h3>
                <p class="mt-1 line-clamp-2 text-[0.65rem] leading-4 text-neutral-500"><?= $desc ?></p>
                <a href="<?= $claim ?>"
                   class="mt-auto flex h-10 w-full max-w-[10rem] items-center justify-center rounded-md bg-black pt-0 text-xs font-medium text-white transition hover:bg-neutral-700">
                    Claim Now
                </a>
            </div>
        </article>
        <?php
    }
}
?>


<!-- HEADER -->
<section class="bg-[#277784]">
    <div class="mx-auto grid max-w-6xl items-center gap-10 px-6 py-14 md:min-h-[530px] md:grid-cols-2 md:py-10">

        <div class="text-white">
            <p class="text-xl font-semibold md:text-2xl">Selamat Datang di</p>

            <p class="my-2 flex items-center text-6xl font-bold leading-none tracking-tight text-blue-600 md:text-7xl" aria-label="reclaim">
                <span aria-hidden="true">re</span>
                <img src="<?= htmlspecialchars(url('src/img/logo-reclaim.png')) ?>" alt="" class="mx-0.5 h-[1.1em] w-auto"
                     onerror="this.replaceWith(document.createTextNode('c'))">
                <span aria-hidden="true">laim</span>
            </p>

            <p class="text-sm">Share atau Klaim barang bekas anda.</p>

            <div class="mt-6 flex flex-wrap gap-4">
                <a href="#produk"
                   class="rounded border border-white px-8 py-3 text-sm transition hover:bg-white hover:text-[#277784]">
                    Search Now
                </a>
                <a href="<?= htmlspecialchars(url('index.php?intent=share')) ?>"
                   class="rounded border border-white px-8 py-3 text-sm transition hover:bg-white hover:text-[#277784]">
                    Share Now
                </a>
            </div>
        </div>

        <img src="<?= htmlspecialchars(url('src/img/rafiki.png')) ?>" alt="Ilustrasi dua orang membawa tumpukan kardus barang bekas"
             class="mx-auto h-auto w-full max-w-lg object-contain md:max-w-none">
    </div>
</section>


<!-- RECENTLY ADDED -->
<section class="px-4 py-10 sm:px-6">
    <div class="mx-auto max-w-6xl rounded-[2rem] bg-neutral-100 p-5 shadow-lg sm:p-8">

        <div class="mb-5 flex items-center justify-between">
            <h2 class="rounded-md bg-neutral-100 px-3 py-1 text-base font-bold text-neutral-900 shadow-sm">Recently Added</h2>
            <a href="<?= htmlspecialchars(url('screen/catalog/catalog-screen.php')) ?>"
               class="text-sm font-medium text-blue-600 hover:underline">View All &rarr;</a>
        </div>

        <div class="grid grid-cols-1 gap-5 sm:grid-cols-2 lg:grid-cols-4">
            <?php if ($recent === []): ?>
                <p class="col-span-full rounded-lg bg-white px-4 py-8 text-center text-sm text-neutral-500">
                    Belum ada barang yang dibagikan.
                </p>
            <?php endif; ?>
            <?php foreach ($recent as $product): ?>
                <?php product_card($product); ?>
            <?php endforeach; ?>
        </div>
    </div>
</section>


<!-- KATEGORI -->
<section id="kategori" class="bg-neutral-50 px-6 py-10">
    <div class="mx-auto max-w-6xl">
        <h2 class="mb-6 text-center text-xl font-semibold text-neutral-900">Cari berdasarkan Kategori</h2>

        <div class="grid grid-cols-3 gap-4 sm:grid-cols-6">
            <?php foreach ($categories as [$label, $value, $emoji]): ?>
                <?php $href = url('screen/catalog/catalog-screen.php') . ($value !== '' ? '?category=' . urlencode($value) : ''); ?>
                <a href="<?= htmlspecialchars($href) ?>"
                   class="flex h-28 flex-col items-center justify-center gap-1 rounded-xl bg-[#d9d9d9] text-sm font-semibold text-neutral-800 transition hover:bg-[#277784] hover:text-white">
                    <span class="text-2xl" aria-hidden="true"><?= $emoji ?></span>
                    <?= htmlspecialchars($label) ?>
                </a>
            <?php endforeach; ?>
        </div>
    </div>
</section>


<!-- DAFTAR PRODUK -->
<section id="produk" class="px-6 py-14">
    <div class="mx-auto grid max-w-6xl grid-cols-1 gap-6 sm:grid-cols-2 lg:grid-cols-4">
        <?php if ($products === []): ?>
            <p class="col-span-full rounded-lg bg-neutral-100 px-4 py-8 text-center text-sm text-neutral-500">
                Belum ada barang yang dibagikan.
            </p>
        <?php endif; ?>
        <?php foreach ($products as $product): ?>
            <?php product_card($product, true); ?>
        <?php endforeach; ?>
    </div>
</section>
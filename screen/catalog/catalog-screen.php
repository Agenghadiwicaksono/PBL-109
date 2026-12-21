<?php

require __DIR__ . '/../../includes/bootstrap.php';
require __DIR__ . '/../../includes/products.php';

// Ambil parameter URL (hanya menerima string)
$param = static fn (string $key): string => is_string($_GET[$key] ?? null) ? $_GET[$key] : '';

$category = $param('category');
$filter = $param('filter');
$action = $param('action');
$search = trim($param('q'));
$id = (int) $param('id');
$isMine = $filter === 'mine';

if ($isMine) {
    require_login('mine');
}

if ($action === 'claim') {
    require_login('claim', $id);
}

// Proses klaim
$notice = '';

if ($action === 'claim') {
    $selected = $id > 0 ? find_product($id) : null;

    if ($selected) {
        $_SESSION['claims'][$selected['id']] = $selected['name'];
        $notice = 'Klaim untuk "' . $selected['name'] . '" sudah tercatat.';
    } else {
        $notice = 'Barang yang dipilih tidak ditemukan.';
    }
}

$labels = [
    'furniture' => 'Furniture',
    'elektronik' => 'Elektronik',
    'peralatan' => 'Peralatan',
    'lainnya' => 'Lainnya',
];

// Ambil dan saring barang
$items = $isMine ? ($_SESSION['shared_items'] ?? []) : catalog_products();

if (!$isMine && isset($labels[$category])) {
    $items = array_filter($items, static fn (array $item): bool => $item['category'] === $category);
}

if ($search !== '') {
    $items = array_filter($items, static fn (array $item): bool => stripos($item['name'], $search) !== false);
}

$items = array_values($items);

// Parameter yang dipertahankan saat pindah kategori atau mencari
$baseQuery = array_filter($_GET, 'is_string');
unset($baseQuery['action'], $baseQuery['id'], $baseQuery['intent']);

$categoryUrl = static function (string $key) use ($baseQuery): string {
    $query = $baseQuery;
    unset($query['category']);

    if ($key !== '') {
        $query['category'] = $key;
    }

    return '?' . http_build_query($query);
};

$heart = '<svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20.8 4.6a5.5 5.5 0 0 0-7.8 0L12 5.7l-1-1.1a5.5 5.5 0 0 0-7.8 7.8l1 1.1L12 21l7.8-7.5 1-1.1a5.5 5.5 0 0 0 0-7.8z"/></svg>';

?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $isMine ? 'Barang ku' : 'Katalog' ?> - reClaim</title>
    <link href="<?= htmlspecialchars(asset('src/output.css')) ?>" rel="stylesheet">
</head>
<body class="bg-white text-slate-900">
    <?php include __DIR__ . '/../../includes/navbar.php'; ?>

    <main class="mx-auto max-w-6xl px-4 pb-16 pt-28 sm:px-6">
        <h1 class="text-3xl font-black text-[#075d65]"><?= $isMine ? 'Barang ku' : 'Katalog' ?></h1>
        <p class="mt-2 text-sm text-slate-600">
            <?= $isMine
                ? 'Barang yang sudah kamu bagikan di sesi ini.'
                : 'Lihat barang layak pakai. Klaim hanya bisa dilakukan setelah masuk.' ?>
        </p>

        <?php if ($notice !== ''): ?>
            <p role="status" class="mt-6 rounded-xl bg-teal-50 px-4 py-3 text-sm text-teal-800"><?= htmlspecialchars($notice) ?></p>
        <?php endif; ?>

        <form method="get" class="mt-6 max-w-sm">
            <?php foreach ($baseQuery as $key => $value): ?>
                <?php if ($key !== 'q'): ?>
                    <input type="hidden" name="<?= htmlspecialchars((string) $key) ?>" value="<?= htmlspecialchars($value) ?>">
                <?php endif; ?>
            <?php endforeach; ?>
            <input type="search" name="q" value="<?= htmlspecialchars($search) ?>" placeholder="Cari barang" aria-label="Cari barang"
                   class="w-full rounded-lg bg-slate-100 px-4 py-2 text-sm outline-none focus:ring-2 focus:ring-teal-600">
        </form>

        <?php if (!$isMine): ?>
            <h2 class="mt-8 text-center text-sm font-semibold">Cari berdasarkan kategori</h2>
            <nav aria-label="Kategori" class="mt-4 flex gap-3 overflow-x-auto pb-2 sm:grid sm:grid-cols-5">
                <?php foreach (['' => 'Semua'] + $labels as $key => $label): ?>
                    <?php $active = $key === '' ? !isset($labels[$category]) : $category === $key; ?>
                    <a href="<?= htmlspecialchars($categoryUrl($key)) ?>"
                       <?= $active ? 'aria-current="page"' : '' ?>
                       class="flex h-16 w-24 shrink-0 items-center justify-center rounded-lg text-xs font-medium sm:h-20 sm:w-auto <?= $active ? 'bg-[#075d65] text-white' : 'bg-slate-200 hover:bg-slate-300' ?>">
                        <?= htmlspecialchars($label) ?>
                    </a>
                <?php endforeach; ?>
            </nav>
        <?php endif; ?>

        <?php if ($items === []): ?>
            <p class="mt-8 rounded-2xl border border-dashed border-slate-300 px-6 py-12 text-center text-sm text-slate-500">
                <?php if ($search !== ''): ?>
                    Tidak ada barang yang cocok dengan pencarianmu.
                <?php elseif ($isMine): ?>
                    Kamu belum membagikan barang.
                <?php else: ?>
                    Tidak ada barang di kategori ini.
                <?php endif; ?>
            </p>
        <?php else: ?>
            <div class="mt-6 grid grid-cols-2 gap-3 sm:grid-cols-3 sm:gap-4 lg:grid-cols-4">
                <?php foreach ($items as $item): ?>
                    <?php
                    $name = $item['name'];
                    $description = $item['description'] ?? '';
                    $itemId = (int) ($item['id'] ?? 0);
                    ?>
                    <article class="relative flex flex-col rounded-xl border border-slate-200 bg-white p-3 shadow-sm">
                        <button type="button" aria-label="Favorit" aria-pressed="false"
                                class="favorite absolute right-2 top-2 rounded-full bg-white p-1 text-slate-400 hover:text-red-500">
                            <?= $heart ?>
                        </button>
                        <img src="<?= htmlspecialchars(asset('public/assets/images/meja-kayu-jati.svg')) ?>"
                             alt="<?= htmlspecialchars($name) ?>"
                             class="aspect-square w-full rounded-lg bg-slate-50 object-contain">
                        <h3 class="mt-2 text-xs font-bold sm:text-sm"><?= htmlspecialchars($name) ?></h3>
                        <?php if ($description !== ''): ?>
                            <p class="mt-1 line-clamp-2 text-xs text-slate-500"><?= htmlspecialchars($description) ?></p>
                        <?php endif; ?>
                        <?php if ($itemId > 0 && !$isMine): ?>
                            <div class="mt-auto pt-3">
                                <a href="<?= htmlspecialchars(url('index.php?intent=claim&id=' . $itemId)) ?>"
                                   class="flex min-h-10 items-center justify-center rounded-lg bg-[#075d65] text-xs font-bold text-white hover:bg-[#0b7b83]">
                                    Claim Now
                                </a>
                            </div>
                        <?php endif; ?>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </main>

    <?php include __DIR__ . '/../../includes/footer.php'; ?>

    <script>
        // Tombol favorit (tampilan saja, belum disimpan)
        document.querySelectorAll('.favorite').forEach((button) => {
            button.addEventListener('click', () => {
                const active = button.getAttribute('aria-pressed') !== 'true';
                button.setAttribute('aria-pressed', String(active));
                button.style.color = active ? '#ef4444' : '';
                button.querySelector('svg').setAttribute('fill', active ? 'currentColor' : 'none');
            });
        });
    </script>
</body>
</html>
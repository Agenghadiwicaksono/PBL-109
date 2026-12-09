<?php

require __DIR__ . '/../../includes/bootstrap.php';
require __DIR__ . '/../../includes/products.php';

$category = $_GET['category'] ?? '';
$filter = $_GET['filter'] ?? '';
$action = $_GET['action'] ?? '';
$id = (int) ($_GET['id'] ?? 0);

if ($filter === 'mine') {
    require_login('mine');
}

if ($action === 'claim') {
    require_login('claim', $id);
}

$notice = '';
$selected = $id > 0 ? find_product($id) : null;

if ($action === 'claim' && $selected) {
    $_SESSION['claims'][$selected['id']] = $selected['name'];
    $notice = 'Klaim untuk "' . $selected['name'] . '" sudah tercatat.';
} elseif ($action === 'claim') {
    $notice = 'Barang yang dipilih tidak ditemukan.';
}

$labels = [
    'furniture' => 'Furniture',
    'elektronik' => 'Elektronik',
    'peralatan' => 'Peralatan',
    'lainnya' => 'Lainnya',
];

if ($filter === 'mine') {
    $items = $_SESSION['shared_items'] ?? [];
} else {
    $items = catalog_products();
    if (isset($labels[$category])) {
        $items = array_values(array_filter(
            $items,
            static fn (array $product): bool => $product['category'] === $category
        ));
    }
}

?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Catalog - reClaim</title>
    <link href="<?= htmlspecialchars(asset('src/output.css')) ?>" rel="stylesheet">
</head>
<body class="bg-white text-slate-900">
    <?php include __DIR__ . '/../../includes/navbar.php'; ?>

    <main class="mx-auto max-w-7xl px-5 pb-16 pt-28 sm:px-8">
        <h1 class="text-3xl font-black text-[#075d65]">
            <?= $filter === 'mine' ? 'Barang ku' : 'Catalog' ?>
        </h1>
        <p class="mt-2 text-sm text-slate-600">
            <?= $filter === 'mine'
                ? 'Barang yang sudah kamu bagikan di sesi ini.'
                : 'Lihat barang layak pakai. Klaim hanya bisa dilakukan setelah masuk.' ?>
        </p>

        <?php if ($notice): ?>
            <p role="status" class="mt-6 rounded-xl bg-teal-50 px-4 py-3 text-sm text-teal-800"><?= htmlspecialchars($notice) ?></p>
        <?php endif; ?>

        <?php if ($items === []): ?>
            <p class="mt-10 rounded-2xl border border-dashed border-slate-300 px-6 py-12 text-center text-sm text-slate-500">
                <?= $filter === 'mine' ? 'Kamu belum membagikan barang.' : 'Tidak ada barang di kategori ini.' ?>
            </p>
        <?php else: ?>
            <div class="mt-8 grid grid-cols-1 gap-6 sm:grid-cols-2 lg:grid-cols-4">
                <?php foreach ($items as $item): ?>
                    <?php
                    $name = $item['name'];
                    $itemId = (int) ($item['id'] ?? 0);
                    ?>
                    <article class="rounded-2xl border border-slate-100 bg-white p-5 text-center shadow-sm">
                        <div class="flex h-40 items-center justify-center rounded-xl bg-slate-50">
                            <img src="<?= htmlspecialchars(asset('public/assets/images/meja-kayu-jati.svg')) ?>" alt="<?= htmlspecialchars($name) ?>" class="h-full w-full object-contain">
                        </div>
                        <h2 class="mt-4 text-sm font-bold"><?= htmlspecialchars($name) ?></h2>
                        <?php if ($itemId > 0 && $filter !== 'mine'): ?>
                            <a href="<?= htmlspecialchars(url('index.php?intent=claim&id=' . $itemId)) ?>"
                               class="mt-4 flex min-h-10 items-center justify-center rounded-lg bg-[#075d65] text-xs font-bold text-white hover:bg-[#0b7b83]">
                                Claim Now
                            </a>
                        <?php endif; ?>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </main>

    <?php include __DIR__ . '/../../includes/footer.php'; ?>
</body>
</html>

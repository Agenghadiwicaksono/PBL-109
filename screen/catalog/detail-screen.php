<?php

require __DIR__ . '/../../includes/bootstrap.php';
require_once __DIR__ . '/../../routes/conect.php';
require_once __DIR__ . '/../../routes/proses_item.php';

$id = (int) ($_GET['id'] ?? 0);

$item = null;
$pictures = [];
if ($id > 0 && isset($db)) {
    try {
        $item = find_item($db, $id);
        if ($item) {
            $pictures = item_pictures($db, $id);
        }
    } catch (Throwable $e) {
        error_log($e->getMessage());
    }
}

if (!$item) {
    header('Location: ' . url('screen/catalog/catalog-screen.php'));
    exit;
}

$catalogUrl = url('screen/catalog/catalog-screen.php');

if ($pictures === []) {
    $pictures = [null];
}
$pictures = array_slice($pictures, 0, 4);
$mainImage = item_image($pictures[0]);

$statusMap = [
    'available' => ['Tersedia', 'bg-emerald-100 text-emerald-700'],
    'claimed'   => ['Sedang Diklaim', 'bg-amber-100 text-amber-700'],
    'reserved'  => ['Direservasi', 'bg-sky-100 text-sky-700'],
    'taken'     => ['Sudah Diambil', 'bg-neutral-200 text-neutral-600'],
];
[$statusLabel, $statusClass] = $statusMap[$item['status']] ?? [$item['status'], 'bg-neutral-200 text-neutral-600'];

$num = static fn ($value): string => (string) (float) $value;

$sizeLabel = item_is_big($item) ? 'Barang besar' : 'Barang kecil';
$hasDimensions = $item['width'] !== null && $item['height'] !== null && $item['length'] !== null;
$claimed = ($_GET['claimed'] ?? '') === '1';

$sizeText = $hasDimensions
    ? $num($item['length']) . ' x ' . $num($item['width']) . ' x ' . $num($item['height']) . ' cm'
    : '-';
$weightText = $item['weight'] !== null ? $num($item['weight']) . ' kg' : '-';
$ownerName = ($item['owner_name'] ?? '') !== '' ? $item['owner_name'] : '-';
$isAvailable = $item['status'] === 'available';

$heart = '<svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20.8 4.6a5.5 5.5 0 0 0-7.8 0L12 5.7l-1-1.1a5.5 5.5 0 0 0-7.8 7.8l1 1.1L12 21l7.8-7.5 1-1.1a5.5 5.5 0 0 0 0-7.8z"/></svg>';

?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($item['name']) ?> - reClaim</title>
    <link href="<?= htmlspecialchars(asset('src/output.css')) ?>" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&family=Playfair+Display:wght@700;800&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Poppins', system-ui, sans-serif; }
        .font-serif { font-family: 'Playfair Display', Georgia, serif; }
    </style>
</head>
<body class="bg-white text-neutral-900">
    <?php include __DIR__ . '/../../includes/navbar.php'; ?>

    <main class="mx-auto max-w-6xl px-5 pb-16 pt-28 sm:px-6">

        <!-- Kembali + breadcrumb -->
        <div class="flex flex-wrap items-center gap-4">
            <a href="<?= htmlspecialchars($catalogUrl) ?>"
               onclick="if (document.referrer && history.length > 1) { history.back(); return false; }"
               class="flex items-center gap-2 rounded-lg border border-neutral-300 px-4 py-2 text-sm font-semibold text-neutral-800 transition hover:bg-neutral-100">
                <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="m15 19-7-7 7-7"/></svg>
                Kembali
            </a>
            <nav aria-label="Breadcrumb" class="text-xs text-neutral-500 sm:text-sm">
                <a href="<?= htmlspecialchars($catalogUrl) ?>" class="hover:underline">Barang</a>
                <span class="mx-1">/</span>
                <a href="<?= htmlspecialchars($catalogUrl . '?category=' . urlencode(strtolower($item['category_name']))) ?>" class="hover:underline"><?= htmlspecialchars($item['category_name']) ?></a>
                <span class="mx-1">/</span>
                <span class="font-semibold text-neutral-900"><?= htmlspecialchars($item['name']) ?></span>
            </nav>
        </div>

        <?php if ($claimed): ?>
            <p role="status" class="mt-6 rounded-xl bg-teal-50 px-4 py-3 text-sm text-teal-800">
                Klaim berhasil dicatat. Tunggu konfirmasi dari pemilik barang.
            </p>
        <?php endif; ?>

        <div class="mt-8 grid grid-cols-1 gap-10 lg:grid-cols-2 lg:gap-14">

            <!-- Galeri foto -->
            <section>
                <div class="relative aspect-[4/3] overflow-hidden rounded-3xl bg-neutral-100">
                    <img id="main-photo" src="<?= htmlspecialchars($mainImage) ?>"
                         alt="<?= htmlspecialchars($item['name']) ?>"
                         class="h-full w-full object-cover">
                    <button type="button" id="btn-favorit" aria-label="Tambahkan ke favorit" aria-pressed="false"
                            class="absolute right-4 top-4 rounded-full bg-white p-2.5 text-neutral-900 shadow transition hover:text-rose-500">
                        <?= $heart ?>
                    </button>
                </div>

                <div class="mt-4 grid grid-cols-4 gap-3">
                    <?php foreach ($pictures as $i => $photo): ?>
                        <button type="button"
                                class="thumb aspect-[4/3] overflow-hidden rounded-xl bg-neutral-200 ring-offset-2 transition <?= $i === 0 ? 'ring-2 ring-neutral-900' : 'hover:opacity-80' ?>"
                                data-src="<?= htmlspecialchars(item_image($photo)) ?>"
                                aria-label="Foto <?= $i + 1 ?>">
                            <img src="<?= htmlspecialchars(item_image($photo)) ?>" alt=""
                                 class="h-full w-full object-cover">
                        </button>
                    <?php endforeach; ?>
                    <?php for ($i = count($pictures); $i < 4; $i++): ?>
                        <div class="aspect-[4/3] rounded-xl bg-neutral-200" aria-hidden="true"></div>
                    <?php endfor; ?>
                </div>
            </section>

            <!-- Info barang -->
            <section class="flex flex-col">
                <div class="flex flex-wrap items-center gap-2">
                    <span class="rounded-full border border-neutral-400 px-3 py-1 text-xs font-medium text-neutral-800">
                        <?= htmlspecialchars($item['category_name']) ?>
                    </span>
                    <span class="rounded-full px-3 py-1 text-xs font-semibold <?= $statusClass ?>">
                        <?= htmlspecialchars($statusLabel) ?>
                    </span>
                    <span class="rounded-full border border-neutral-400 px-3 py-1 text-xs font-medium text-neutral-800">
                        <?= htmlspecialchars($sizeLabel) ?>
                    </span>
                </div>

                <h1 class="font-serif mt-4 text-3xl font-extrabold leading-tight text-neutral-900 sm:text-4xl">
                    <?= htmlspecialchars($item['name']) ?>
                </h1>

                <p class="mt-4 text-sm leading-relaxed text-neutral-600">
                    <?= nl2br(htmlspecialchars($item['description'])) ?>
                </p>

                <h2 class="mt-8 text-sm font-bold text-neutral-900">Detil Barang</h2>

                <dl class="mt-4 grid grid-cols-1 gap-x-8 sm:grid-cols-2">
                    <div class="border-b border-neutral-200 py-3">
                        <dt class="text-xs text-neutral-500">Kondisi</dt>
                        <dd class="mt-0.5 text-sm font-bold text-neutral-900"><?= htmlspecialchars($item['item_condition']) ?></dd>
                    </div>
                    <div class="border-b border-neutral-200 py-3">
                        <dt class="text-xs text-neutral-500">Tipe Barang</dt>
                        <dd class="mt-0.5 text-sm font-bold text-neutral-900"><?= htmlspecialchars($item['category_name']) ?></dd>
                    </div>
                    <div class="border-b border-neutral-200 py-3">
                        <dt class="text-xs text-neutral-500">Ukuran (P x L x T)</dt>
                        <dd class="mt-0.5 text-sm font-bold text-neutral-900"><?= htmlspecialchars($sizeText) ?></dd>
                    </div>
                    <div class="border-b border-neutral-200 py-3">
                        <dt class="text-xs text-neutral-500">Berat</dt>
                        <dd class="mt-0.5 text-sm font-bold text-neutral-900"><?= htmlspecialchars($weightText) ?></dd>
                    </div>
                    <div class="border-b border-neutral-200 py-3">
                        <dt class="text-xs text-neutral-500">Lokasi Barang</dt>
                        <dd class="mt-0.5 text-sm font-bold text-neutral-900"><?= htmlspecialchars($item['location']) ?></dd>
                    </div>
                    <div class="border-b border-neutral-200 py-3">
                        <dt class="text-xs text-neutral-500">Pemilik Barang</dt>
                        <dd class="mt-0.5 text-sm font-bold text-neutral-900"><?= htmlspecialchars($ownerName) ?></dd>
                    </div>
                </dl>

                <div class="mt-8 flex items-center gap-3">
                    <?php if ($isAvailable): ?>
                        <a href="<?= htmlspecialchars(url('screen/catalog/claim-screen.php?id=' . (int) $item['id'])) ?>"
                           class="flex h-12 flex-1 items-center justify-center rounded-lg bg-neutral-900 text-sm font-semibold text-white transition hover:bg-neutral-700">
                            Claim now
                        </a>
                    <?php else: ?>
                        <span class="flex h-12 flex-1 cursor-not-allowed items-center justify-center rounded-lg bg-neutral-300 text-sm font-semibold text-neutral-600">
                            <?= htmlspecialchars($statusLabel) ?>
                        </span>
                    <?php endif; ?>
                    <button type="button" id="btn-favorit-2" aria-label="Tambahkan ke favorit" aria-pressed="false"
                            class="flex h-12 w-12 items-center justify-center rounded-lg border border-neutral-300 text-neutral-900 transition hover:text-rose-500">
                        <?= $heart ?>
                    </button>
                </div>
            </section>
        </div>
    </main>

    <?php include __DIR__ . '/../../includes/footer.php'; ?>

    <script>
        (function () {
            const main = document.getElementById('main-photo');
            document.querySelectorAll('.thumb').forEach((button) => {
                button.addEventListener('click', () => {
                    main.src = button.dataset.src;
                    document.querySelectorAll('.thumb').forEach((b) => {
                        b.classList.remove('ring-2', 'ring-neutral-900');
                        b.classList.add('hover:opacity-80');
                    });
                    button.classList.add('ring-2', 'ring-neutral-900');
                    button.classList.remove('hover:opacity-80');
                });
            });

            document.querySelectorAll('#btn-favorit, #btn-favorit-2').forEach((button) => {
                button.addEventListener('click', () => {
                    const active = button.getAttribute('aria-pressed') !== 'true';
                    document.querySelectorAll('#btn-favorit, #btn-favorit-2').forEach((b) => {
                        b.setAttribute('aria-pressed', String(active));
                        b.style.color = active ? '#ef4444' : '';
                        b.querySelector('svg').setAttribute('fill', active ? 'currentColor' : 'none');
                    });
                });
            });
        })();
    </script>
</body>
</html>

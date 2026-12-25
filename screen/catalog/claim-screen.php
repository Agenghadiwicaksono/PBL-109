<?php

require __DIR__ . '/../../includes/bootstrap.php';
require_once __DIR__ . '/../../routes/conect.php';
require_once __DIR__ . '/../../routes/proses_item.php';
require_once __DIR__ . '/../../routes/proses_claim.php';

$id = (int) ($_GET['id'] ?? 0);
require_login('claim', $id);

$item = null;
if (isset($db) && $id > 0) {
    try {
        $item = find_item($db, $id);
    } catch (Throwable $e) {
        error_log($e->getMessage());
    }
}
if (!$item) {
    header('Location: ' . url('screen/catalog/catalog-screen.php'));
    exit;
}

$sessionUser = current_user();
$detailUrl = url('screen/catalog/detail-screen.php?id=' . (int) $item['id']);

$blockReason = '';
if ((int) $item['user_id'] === (int) $sessionUser['id']) {
    $blockReason = 'Ini barangmu sendiri, kamu tidak bisa mengklaimnya.';
} elseif ($item['status'] !== 'available') {
    $blockReason = 'Barang ini sudah tidak tersedia untuk diklaim.';
}

$big = item_is_big($item);

$error = '';
$claimerName    = (string) ($_POST['claimer_name'] ?? ($sessionUser['nama'] ?? ''));
$claimerContact = (string) ($_POST['claimer_contact'] ?? ($sessionUser['telepon'] ?? ''));
$date           = (string) ($_POST['date_transaction'] ?? '');
$time           = (string) ($_POST['time_transaction'] ?? '');
$reason         = (string) ($_POST['reason'] ?? '');
$delivery       = (string) ($_POST['delivery_support'] ?? '1');

if ($blockReason === '' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $error = create_claim($db, (int) $item['id'], (int) $sessionUser['id'], $_POST);

    if ($error === '') {
        header('Location: ' . $detailUrl . '&claimed=1');
        exit;
    }
}

$num = static fn ($value): string => (string) (float) $value;
$ownerName    = ($item['owner_name'] ?? '') !== '' ? $item['owner_name'] : '-';
$ownerContact = ($item['owner_contact'] ?? '') !== '' ? $item['owner_contact'] : '-';

$summaryFields = [
    ['Pemilik Barang', $ownerName],
    ['No Whatsapp', $ownerContact],
    ['Tipe Barang', $item['category_name']],
    ['Lokasi Barang', $item['location']],
    ['Lebar', $item['width'] !== null ? $num($item['width']) . ' cm' : '-'],
    ['Panjang', $item['length'] !== null ? $num($item['length']) . ' cm' : '-'],
    ['Tinggi', $item['height'] !== null ? $num($item['height']) . ' cm' : '-'],
    ['Berat', $item['weight'] !== null ? $num($item['weight']) . ' kg' : '-'],
];

?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Klaim Barang - reClaim</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <link href="<?= htmlspecialchars(asset('src/output.css')) ?>" rel="stylesheet">
    <style>
        body { font-family: 'Poppins', system-ui, sans-serif; }
    </style>
</head>
<body class="min-h-screen bg-neutral-300/70 text-neutral-900 antialiased">
    <main class="mx-auto flex min-h-screen max-w-3xl items-start justify-center px-4 py-8 sm:py-12">
        <div class="w-full rounded-2xl bg-white p-6 shadow-2xl sm:p-10">

            <?php if ($blockReason !== ''): ?>
                <h1 class="text-2xl font-bold">Klaim barang</h1>
                <p class="mt-3 rounded-xl bg-red-50 px-4 py-3 text-sm text-red-700"><?= htmlspecialchars($blockReason) ?></p>
                <div class="mt-8 flex justify-end">
                    <a href="<?= htmlspecialchars($detailUrl) ?>"
                       class="rounded-xl border border-neutral-400 px-6 py-2.5 text-sm font-semibold text-neutral-900 transition hover:bg-neutral-100">
                        Kembali
                    </a>
                </div>
            <?php else: ?>

                <h1 class="text-2xl font-bold sm:text-[28px]">
                    <?= $big ? 'Pilih Petugas' : 'Klaim barang' ?>
                </h1>
                <p class="mt-1 text-sm text-neutral-600">
                    <?= $big
                        ? 'Pilih orang yang akan membantu mengangkat barang ini.'
                        : 'Cek data barang yang diajukan, lalu isi data klaim kamu.' ?>
                </p>

                <!-- Ringkasan barang -->
                <section class="mt-6 rounded-2xl bg-[#f2f2f2] p-4 sm:p-5">
                    <div class="flex flex-col gap-4 sm:flex-row">
                        <div class="flex h-28 w-28 shrink-0 items-center justify-center overflow-hidden rounded-xl bg-white text-[11px] text-neutral-400">
                            <?php if (!empty($item['picture'])): ?>
                                <img src="<?= htmlspecialchars(item_image($item['picture'])) ?>" alt="Foto barang"
                                     class="h-full w-full object-cover">
                            <?php else: ?>
                                Foto barang
                            <?php endif; ?>
                        </div>

                        <div class="min-w-0 flex-1">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <h2 class="text-lg font-bold sm:text-xl"><?= htmlspecialchars($item['name']) ?></h2>
                                <?php if ($big): ?>
                                    <div class="flex flex-wrap gap-2">
                                        <span class="rounded-full bg-[#7d2f2b] px-3 py-1 text-[11px] font-semibold text-white">Barang besar</span>
                                        <span class="rounded-full bg-amber-100 px-3 py-1 text-[11px] font-semibold text-amber-800">Menunggu diklaim</span>
                                    </div>
                                <?php endif; ?>
                            </div>

                            <dl class="mt-3 grid grid-cols-2 gap-x-4 gap-y-2 sm:grid-cols-4">
                                <?php foreach ($summaryFields as [$label, $value]): ?>
                                    <div>
                                        <dt class="text-[11px] text-neutral-500"><?= htmlspecialchars($label) ?></dt>
                                        <dd class="break-words text-xs font-bold text-neutral-900"><?= htmlspecialchars($value) ?></dd>
                                    </div>
                                <?php endforeach; ?>
                                <div class="col-span-2 sm:col-span-4">
                                    <dt class="text-[11px] text-neutral-500">Deskripsi</dt>
                                    <dd class="break-words text-xs font-bold text-neutral-900"><?= htmlspecialchars($item['description']) ?></dd>
                                </div>
                            </dl>
                        </div>
                    </div>
                </section>

                <?php if ($error !== ''): ?>
                    <p role="alert" class="mt-6 rounded-xl bg-red-50 px-4 py-3 text-sm text-red-700"><?= htmlspecialchars($error) ?></p>
                <?php endif; ?>

                <form method="post" class="mt-6 space-y-5">
                    <div>
                        <h2 class="text-base font-bold">Data pengklaim</h2>
                        <p class="mt-1 text-xs text-neutral-500">
                            <?= $big
                                ? 'Isi data dirimu, lalu tentukan sendiri tanggal dan waktu pengambilan barang.'
                                : 'Isi data dirimu dan alasan kamu membutuhkan barang ini.' ?>
                        </p>

                        <div class="mt-3 grid grid-cols-1 gap-3 <?= $big ? 'sm:grid-cols-2' : '' ?>">
                            <label class="flex items-center gap-3 rounded-xl bg-[#ececec] px-4 py-3 focus-within:ring-2 focus-within:ring-[#7d2f2b]">
                                <i class="fa-regular fa-user w-4 text-center text-neutral-700"></i>
                                <input type="text" name="claimer_name" required maxlength="100" placeholder="Nama Pengklaim"
                                       value="<?= htmlspecialchars($claimerName) ?>"
                                       class="w-full bg-transparent text-sm text-neutral-800 placeholder:text-neutral-500 focus:outline-none">
                            </label>

                            <label class="flex items-center gap-3 rounded-xl bg-[#ececec] px-4 py-3 focus-within:ring-2 focus-within:ring-[#7d2f2b]">
                                <i class="fa-solid fa-mobile-screen-button w-4 text-center text-neutral-700"></i>
                                <input type="tel" name="claimer_contact" required maxlength="20" placeholder="No Whatsapp"
                                       value="<?= htmlspecialchars($claimerContact) ?>"
                                       class="w-full bg-transparent text-sm text-neutral-800 placeholder:text-neutral-500 focus:outline-none">
                            </label>

                            <?php if ($big): ?>
                            <div>
                                <span class="mb-1 block text-xs font-semibold text-neutral-700">Tanggal pengambilan</span>
                                <label class="flex items-center gap-3 rounded-xl bg-[#ececec] px-4 py-3 focus-within:ring-2 focus-within:ring-[#7d2f2b]">
                                    <i class="fa-regular fa-calendar w-4 text-center text-neutral-700"></i>
                                    <input type="date" name="date_transaction" required min="<?= date('Y-m-d') ?>"
                                           value="<?= htmlspecialchars($date) ?>" aria-label="Tanggal pengambilan"
                                           class="w-full bg-transparent text-sm text-neutral-800 focus:outline-none">
                                </label>
                            </div>

                            <div>
                                <span class="mb-1 block text-xs font-semibold text-neutral-700">Waktu pengambilan</span>
                                <label class="flex items-center gap-3 rounded-xl bg-[#ececec] px-4 py-3 focus-within:ring-2 focus-within:ring-[#7d2f2b]">
                                    <i class="fa-regular fa-clock w-4 text-center text-neutral-700"></i>
                                    <input type="time" name="time_transaction" required
                                           value="<?= htmlspecialchars($time) ?>" aria-label="Waktu pengambilan"
                                           class="w-full bg-transparent text-sm text-neutral-800 focus:outline-none">
                                </label>
                            </div>
                            <?php endif; ?>

                            <label class="block <?= $big ? 'sm:col-span-2' : '' ?>">
                                <span class="mb-1 block text-xs font-semibold text-neutral-700">Alasan Membutuhkan Barang</span>
                                <textarea name="reason" rows="3" required maxlength="1000"
                                          placeholder="Ceritakan kenapa kamu membutuhkan barang ini"
                                          class="w-full resize-none rounded-xl bg-[#ececec] px-4 py-3 text-sm text-neutral-800 placeholder:text-neutral-500 focus:outline-none focus:ring-2 focus:ring-[#7d2f2b]"><?= htmlspecialchars($reason) ?></textarea>
                            </label>
                        </div>
                    </div>

                    <?php if ($big): ?>
                        <div class="rounded-2xl bg-[#f2f2f2] p-5">
                            <h2 class="text-base font-bold">Bantuan Pengangkutan</h2>
                            <p class="mt-1 text-sm text-neutral-600">Apakah kamu butuh bantuan petugas umum untuk mengangkat barang ini?</p>

                            <div class="mt-4 grid grid-cols-1 gap-3 sm:grid-cols-2">
                                <label class="flex cursor-pointer items-center gap-3 rounded-xl border-2 border-neutral-200 bg-white px-4 py-3 text-sm font-medium transition has-[:checked]:border-[#7d2f2b] has-[:checked]:bg-[#faeceb] has-[:checked]:text-[#7d2f2b]">
                                    <input type="radio" name="delivery_support" value="1" required <?= $delivery === '1' ? 'checked' : '' ?>
                                           class="h-5 w-5 accent-[#7d2f2b]">
                                    Ya, butuh bantuan
                                </label>
                                <label class="flex cursor-pointer items-center gap-3 rounded-xl border-2 border-neutral-200 bg-white px-4 py-3 text-sm font-medium transition has-[:checked]:border-[#7d2f2b] has-[:checked]:bg-[#faeceb] has-[:checked]:text-[#7d2f2b]">
                                    <input type="radio" name="delivery_support" value="0" <?= $delivery === '0' ? 'checked' : '' ?>
                                           class="h-5 w-5 accent-[#7d2f2b]">
                                    Tidak, bisa sendiri
                                </label>
                            </div>
                        </div>
                    <?php else: ?>
                        <div class="rounded-2xl bg-[#f2f2f2] p-5">
                            <h2 class="text-base font-bold">Bantuan Pengantaran</h2>
                            <p class="mt-1 text-sm text-neutral-600">Pengajuan ini tidak membutuhkan bantuan Satuan Umum. Setelah klaim disetujui, kamu dan pemilik mengatur jadwal serah terima secara mandiri.</p>
                            <div class="mt-4 flex items-center gap-3 rounded-xl border-2 border-[#7d2f2b] bg-[#faeceb] px-4 py-3 text-sm font-medium text-[#7d2f2b]">
                                <input type="radio" checked disabled class="h-5 w-5 accent-[#7d2f2b]">
                                Tidak membutuhkan bantuan Satuan Umum
                            </div>
                        </div>
                    <?php endif; ?>

                    <label class="flex items-start gap-3 text-xs font-medium text-neutral-900 sm:text-sm">
                        <input type="checkbox" name="agree" required class="mt-0.5 h-4 w-4 shrink-0 rounded border-neutral-400 accent-[#7d2f2b]">
                        <span>Saya sudah memeriksa data barang di atas dan bersedia mengambil barang sesuai jadwal</span>
                    </label>

                    <div class="flex justify-end gap-3 pt-2">
                        <a href="<?= htmlspecialchars($detailUrl) ?>"
                           class="rounded-xl border border-neutral-400 bg-white px-7 py-2.5 text-sm font-semibold text-neutral-900 transition hover:bg-neutral-100">
                            Batal
                        </a>
                        <button type="submit"
                                class="rounded-xl bg-[#7d2f2b] px-7 py-2.5 text-sm font-semibold text-white transition hover:bg-[#64241f]">
                            Klaim Barang
                        </button>
                    </div>
                </form>
            <?php endif; ?>

        </div>
    </main>
</body>
</html>

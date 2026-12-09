<?php

require __DIR__ . '/../../includes/bootstrap.php';
require_login('share');

$success = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $category = trim($_POST['category'] ?? '');
    $note = trim($_POST['note'] ?? '');

    if ($name === '' || $category === '') {
        $error = 'Nama barang dan kategori wajib diisi.';
    } else {
        $_SESSION['shared_items'][] = [
            'name' => $name,
            'category' => $category,
            'note' => $note,
            'owner' => current_user()['email'] ?? '',
        ];
        $success = 'Barang berhasil dibagikan.';
    }
}

?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Share Barang - reClaim</title>
    <link href="<?= htmlspecialchars(asset('src/output.css')) ?>" rel="stylesheet">
</head>
<body class="bg-slate-50 text-slate-900">
    <?php include __DIR__ . '/../../includes/navbar.php'; ?>

    <main class="mx-auto max-w-xl px-5 pb-16 pt-28">
        <h1 class="text-3xl font-black text-[#075d65]">Share barang</h1>
        <p class="mt-2 text-sm text-slate-600">Bagikan barang layak pakai supaya bisa diklaim orang lain.</p>

        <?php if ($error): ?>
            <p role="alert" class="mt-6 rounded-xl bg-red-50 px-4 py-3 text-sm text-red-700"><?= htmlspecialchars($error) ?></p>
        <?php endif; ?>
        <?php if ($success): ?>
            <p role="status" class="mt-6 rounded-xl bg-teal-50 px-4 py-3 text-sm text-teal-800"><?= htmlspecialchars($success) ?></p>
        <?php endif; ?>

        <form method="post" class="mt-8 space-y-4 rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
            <label class="block text-sm font-semibold">
                Nama barang
                <input name="name" required class="mt-2 w-full rounded-xl bg-slate-100 px-4 py-3 text-sm outline-none focus:ring-2 focus:ring-[#0b7b83]">
            </label>
            <label class="block text-sm font-semibold">
                Kategori
                <select name="category" required class="mt-2 w-full rounded-xl bg-slate-100 px-4 py-3 text-sm outline-none focus:ring-2 focus:ring-[#0b7b83]">
                    <option value="">Pilih kategori</option>
                    <option value="furniture">Furniture</option>
                    <option value="elektronik">Elektronik</option>
                    <option value="peralatan">Peralatan</option>
                    <option value="lainnya">Lainnya</option>
                </select>
            </label>
            <label class="block text-sm font-semibold">
                Catatan
                <textarea name="note" rows="4" class="mt-2 w-full rounded-xl bg-slate-100 px-4 py-3 text-sm outline-none focus:ring-2 focus:ring-[#0b7b83]"></textarea>
            </label>
            <button type="submit" class="w-full rounded-xl bg-[#075d65] py-3 text-sm font-bold text-white hover:bg-[#0b7b83]">
                Bagikan
            </button>
        </form>
    </main>

    <?php include __DIR__ . '/../../includes/footer.php'; ?>
</body>
</html>

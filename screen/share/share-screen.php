<?php

require __DIR__ . '/../../includes/bootstrap.php';
require_once __DIR__ . '/../../routes/conect.php';
require_once __DIR__ . '/../../routes/proses_item.php';
require_login('share');

$editId = (int) ($_GET['edit'] ?? 0);
if ($editId <= 0) {
    header('Location: ' . url('screen/mine/mine-screen.php?tab=share'));
    exit;
}

$categories = $db->query('SELECT id, name FROM category ORDER BY name')->fetchAll(PDO::FETCH_ASSOC);
$conditions = ['Baru', 'Baik', 'Layak pakai', 'Rusak ringan'];

$editing = find_owned_item($db, $editId, (int) current_user()['id']);
if (!$editing) {
    header('Location: ' . url('screen/mine/mine-screen.php'));
    exit;
}
if ($editing['status'] !== 'available' || item_has_active_claim($db, $editId) || item_has_completed_claim($db, $editId)) {
    $_SESSION['item_notice'] = 'Barang yang sudah diklaim tidak dapat diedit.';
    $_SESSION['item_notice_is_error'] = true;
    header('Location: ' . url('screen/mine/mine-screen.php'));
    exit;
}

$form = [
    'name'           => $editing['name'],
    'category_id'    => (int) $editing['category_id'],
    'item_condition' => $editing['item_condition'],
    'location'       => $editing['location'],
    'description'    => $editing['description'],
    'width'          => $editing['width'] !== null ? (string) (float) $editing['width'] : '',
    'height'         => $editing['height'] !== null ? (string) (float) $editing['height'] : '',
    'length'         => $editing['length'] !== null ? (string) (float) $editing['length'] : '',
    'weight'         => $editing['weight'] !== null ? (string) (float) $editing['weight'] : '',
];
$formError = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach (array_keys($form) as $key) {
        $form[$key] = trim($_POST[$key] ?? '');
    }
    $form['category_id'] = (int) $form['category_id'];

    $formError = update_item($db, $editId, (int) current_user()['id'], $form, $_FILES['photo'] ?? null);
    if ($formError === '') {
        $success = 'Perubahan berhasil disimpan.';
        $editing = find_owned_item($db, $editId, (int) current_user()['id']);
    }
}

?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Barang - reClaim</title>
    <link href="<?= htmlspecialchars(asset('src/output.css')) ?>" rel="stylesheet">
</head>
<body class="bg-slate-50 text-slate-900">
    <?php $activePage = 'barangku'; include __DIR__ . '/../../includes/navbar.php'; ?>

    <main class="mx-auto max-w-xl px-5 pb-16 pt-28">
        <h1 class="text-3xl font-black text-[#075d65]">Edit barang</h1>
        <p class="mt-2 text-sm text-slate-600">Perbarui informasi barang yang sudah kamu bagikan.</p>

        <?php if ($success !== ''): ?>
            <p role="status" class="mt-6 rounded-xl bg-teal-50 px-4 py-3 text-sm text-teal-800">
                <?= htmlspecialchars($success) ?>
                <a href="<?= htmlspecialchars(url('screen/mine/mine-screen.php')) ?>" class="ml-1 font-semibold underline">Lihat barangku</a>
            </p>
        <?php endif; ?>

        <?php
        $formAction = null;
        $submitLabel = 'Simpan perubahan';
        $editingPictures = item_pictures($db, $editId);
        $cancelUrl = url('screen/mine/mine-screen.php');
        include __DIR__ . '/item-form.php';
        ?>
    </main>

    <?php include __DIR__ . '/../../includes/footer.php'; ?>
</body>
</html>

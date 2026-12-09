<?php

require __DIR__ . '/../../includes/bootstrap.php';
require_login('account');

$user = current_user();
$claims = $_SESSION['claims'] ?? [];

?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Akun - reClaim</title>
    <link href="<?= htmlspecialchars(asset('src/output.css')) ?>" rel="stylesheet">
</head>
<body class="bg-slate-50 text-slate-900">
    <?php include __DIR__ . '/../../includes/navbar.php'; ?>

    <main class="mx-auto max-w-xl px-5 pb-16 pt-28">
        <h1 class="text-3xl font-black text-[#075d65]">Akun</h1>
        <p class="mt-2 text-sm text-slate-600"><?= htmlspecialchars($user['email'] ?? '') ?></p>

        <dl class="mt-8 space-y-3 rounded-2xl border border-slate-200 bg-white p-6 text-sm shadow-sm">
            <?php
            $profesiLabels = [
                'mahasiswa' => 'Mahasiswa',
                'pekerja' => 'Pekerja / Karyawan',
                'wirausaha' => 'Wirausaha',
                'lainnya' => 'Lainnya',
            ];

            $rows = [
                'Nama' => $user['nama'] ?? '',
                'Umur' => $user['umur'] ?? '',
                'Profesi' => $profesiLabels[$user['profesi'] ?? ''] ?? ($user['profesi'] ?? ''),
                'Telepon' => $user['telepon'] ?? '',
                'Alamat KTP' => $user['alamat_ktp'] ?? '',
                'Domisili' => $user['alamat_domisili'] ?? '',
            ];
            foreach ($rows as $label => $value):
            ?>
                <div class="flex justify-between gap-4 border-b border-slate-100 pb-3">
                    <dt class="text-slate-500"><?= htmlspecialchars($label) ?></dt>
                    <dd class="text-right font-semibold"><?= htmlspecialchars($value !== '' ? $value : '-') ?></dd>
                </div>
            <?php endforeach; ?>
        </dl>

        <p class="mt-6 text-sm text-slate-600">Klaim tercatat: <?= count($claims) ?></p>

        <a href="<?= htmlspecialchars(url('screen/auth/logout.php')) ?>"
           class="mt-6 inline-flex rounded-xl bg-[#075d65] px-5 py-3 text-sm font-bold text-white hover:bg-[#0b7b83]">
            Keluar
        </a>
    </main>

    <?php include __DIR__ . '/../../includes/footer.php'; ?>
</body>
</html>

<?php

require __DIR__ . '/../../includes/bootstrap.php';
require_once __DIR__ . '/../../routes/conect.php';
require_once __DIR__ . '/../../routes/proses_item.php';
require_once __DIR__ . '/../../routes/proses_claim.php';
require_login('mine');

$userId = (int) current_user()['id'];
$tabs = ['saya' => 'Barang Saya', 'klaim' => 'Klaim Saya'];
$requestedTab = is_string($_GET['tab'] ?? null) ? $_GET['tab'] : '';
$tab = isset($tabs[$requestedTab]) ? $requestedTab : 'saya';
$openShare = $requestedTab === 'share';

$tabUrl = static fn (string $key): string => url('screen/mine/mine-screen.php' . ($key === 'saya' ? '' : '?tab=' . $key));

$categories = $db->query('SELECT id, name FROM category ORDER BY name')->fetchAll(PDO::FETCH_ASSOC);
$conditions = ['Baru', 'Baik', 'Layak pakai', 'Rusak ringan'];

$form = [
    'name' => '', 'category_id' => 0, 'item_condition' => '', 'location' => '',
    'description' => '', 'width' => '', 'height' => '', 'length' => '', 'weight' => '',
];
$formError = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'delete') {
    $deleteError = delete_item($db, (int) ($_POST['id'] ?? 0), $userId);
    $_SESSION['item_notice'] = $deleteError === '' ? 'Barang berhasil dihapus.' : $deleteError;
    $_SESSION['item_notice_is_error'] = $deleteError !== '';
    header('Location: ' . url('screen/mine/mine-screen.php'));
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'create') {
    $openShare = true;
    foreach (array_keys($form) as $key) {
        $form[$key] = trim($_POST[$key] ?? '');
    }
    $form['category_id'] = (int) $form['category_id'];

    $formError = create_item($db, $userId, $form, $_FILES['photo'] ?? null);
    if ($formError === '') {
        $_SESSION['item_notice'] = 'Barang berhasil dibagikan.';
        $_SESSION['item_notice_is_error'] = false;
        header('Location: ' . url('screen/mine/mine-screen.php'));
        exit;
    }
}

$claimActions = ['approve', 'reject', 'cancel', 'schedule', 'confirm_picked_up', 'submit_proof', 'review_accept', 'review_revise', 'mark_read'];
if ($_SERVER['REQUEST_METHOD'] === 'POST' && in_array($_POST['action'] ?? '', $claimActions, true)) {
    $action = (string) $_POST['action'];
    $claimId = (int) ($_POST['claim_id'] ?? 0);
    $redirectTab = in_array($_POST['redirect_tab'] ?? '', ['saya', 'klaim'], true) ? (string) $_POST['redirect_tab'] : 'saya';

    $result = '';
    switch ($action) {
        case 'approve':
            $result = approve_claim($db, $claimId, $userId);
            break;
        case 'reject':
            $result = reject_claim($db, $claimId, $userId);
            break;
        case 'cancel':
            $result = cancel_claim($db, $claimId, $userId);
            break;
        case 'schedule':
            $result = schedule_handover($db, $claimId, $userId, $_POST);
            break;
        case 'confirm_picked_up':
            $result = confirm_picked_up($db, $claimId, $userId);
            break;
        case 'submit_proof':
            $result = submit_proof($db, $claimId, $userId, $_POST, $_FILES['proof'] ?? null);
            break;
        case 'review_accept':
            $result = review_proof($db, $claimId, $userId, 'accept');
            break;
        case 'review_revise':
            $result = review_proof($db, $claimId, $userId, 'revise', (string) ($_POST['revision_note'] ?? ''));
            break;
        case 'mark_read':
            try {
                mark_notifications_read($db, $userId);
            } catch (Throwable $e) {
                error_log($e->getMessage());
            }
            header('Location: ' . $tabUrl($redirectTab));
            exit;
    }

    $_SESSION['item_notice'] = $result === '' ? 'Berhasil diproses.' : $result;
    $_SESSION['item_notice_is_error'] = $result !== '';
    header('Location: ' . $tabUrl($redirectTab));
    exit;
}

$notice = '';
$noticeIsError = false;
if (($_SESSION['item_notice'] ?? '') !== '') {
    $notice = $_SESSION['item_notice'];
    $noticeIsError = (bool) ($_SESSION['item_notice_is_error'] ?? false);
    unset($_SESSION['item_notice'], $_SESSION['item_notice_is_error']);
}

$notifications = [];
$myItems = [];
$myClaims = [];
try {
    $notifications = user_notifications($db, $userId);
    if ($tab === 'saya') {
        $myItems = user_items_with_claims($db, $userId);
    } elseif ($tab === 'klaim') {
        $myClaims = user_claims($db, $userId);
    }
} catch (PDOException $e) {
    error_log($e->getMessage());
}
$unreadNotifications = array_values(array_filter($notifications, static fn (array $n): bool => (int) $n['is_read'] === 0));

$itemStatusMap = [
    'available' => ['Tersedia', 'bg-emerald-100 text-emerald-800'],
    'claimed'   => ['Sedang Diklaim', 'bg-amber-100 text-amber-800'],
    'reserved'  => ['Direservasi', 'bg-sky-100 text-sky-800'],
    'taken'     => ['Sudah Diambil', 'bg-slate-200 text-slate-600'],
];
$claimStatusMap = [
    'pending'         => ['Menunggu keputusan', 'bg-amber-100 text-amber-800'],
    'approved'        => ['Disetujui', 'bg-teal-100 text-teal-800'],
    'rejected'        => ['Ditolak', 'bg-rose-100 text-rose-800'],
    'scheduled'       => ['Terjadwal', 'bg-sky-100 text-sky-800'],
    'picked_up'       => ['Barang sudah diterima', 'bg-indigo-100 text-indigo-800'],
    'proof_submitted' => ['Bukti perlu diperiksa', 'bg-violet-100 text-violet-800'],
    'proof_revision'  => ['Perlu revisi bukti', 'bg-amber-100 text-amber-800'],
    'completed'       => ['Selesai', 'bg-emerald-100 text-emerald-800'],
    'cancelled'       => ['Dibatalkan', 'bg-slate-200 text-slate-600'],
];

$bulan = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
$formatTanggal = static function (?string $date) use ($bulan): string {
    if (!$date) {
        return '-';
    }
    $ts = strtotime($date);
    return $ts ? date('d', $ts) . ' ' . $bulan[(int) date('n', $ts) - 1] . ' ' . date('Y', $ts) : $date;
};
$formatWaktu = static fn (?string $time): string => $time ? substr($time, 0, 5) : '-';

$proofHtml = static function (?string $path): string {
    if (!$path || !is_file(dirname(__DIR__, 2) . '/' . $path)) {
        return '';
    }
    $url = htmlspecialchars(asset($path));
    if (proof_kind($path) === 'video') {
        return '<video controls class="mt-2 max-h-56 w-full rounded-lg bg-black"><source src="' . $url . '"></video>';
    }

    return '<img src="' . $url . '" alt="Bukti penggunaan" class="mt-2 max-h-56 w-full rounded-lg bg-slate-100 object-contain">';
};

$scheduleForm = static function (int $claimId, string $redirectTab, ?string $date, ?string $time, ?string $location, string $title, string $button): string {
    ob_start(); ?>
    <form method="post" class="mt-3 space-y-2 rounded-lg border border-slate-200 bg-white p-3">
        <input type="hidden" name="action" value="schedule">
        <input type="hidden" name="claim_id" value="<?= $claimId ?>">
        <input type="hidden" name="redirect_tab" value="<?= htmlspecialchars($redirectTab) ?>">
        <p class="text-xs font-semibold text-slate-700"><?= htmlspecialchars($title) ?></p>
        <div class="grid grid-cols-2 gap-2">
            <label class="text-[11px] text-slate-500">Tanggal
                <input type="date" name="date_transaction" required min="<?= date('Y-m-d') ?>" value="<?= htmlspecialchars((string) $date) ?>"
                       class="mt-1 w-full rounded-lg bg-slate-100 px-3 py-2 text-xs text-slate-800 outline-none focus:ring-2 focus:ring-[#075d65]">
            </label>
            <label class="text-[11px] text-slate-500">Waktu
                <input type="time" name="time_transaction" required value="<?= htmlspecialchars($time ? substr($time, 0, 5) : '') ?>"
                       class="mt-1 w-full rounded-lg bg-slate-100 px-3 py-2 text-xs text-slate-800 outline-none focus:ring-2 focus:ring-[#075d65]">
            </label>
        </div>
        <label class="block text-[11px] text-slate-500">Lokasi serah terima
            <input type="text" name="handover_location" required maxlength="255" value="<?= htmlspecialchars((string) $location) ?>"
                   placeholder="Contoh: Gedung TA lantai 1"
                   class="mt-1 w-full rounded-lg bg-slate-100 px-3 py-2 text-xs text-slate-800 outline-none focus:ring-2 focus:ring-[#075d65]">
        </label>
        <button type="submit" class="min-h-9 w-full rounded-lg bg-[#075d65] text-xs font-bold text-white hover:bg-[#0b7b83]"><?= htmlspecialchars($button) ?></button>
    </form>
    <?php return (string) ob_get_clean();
};
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Barang ku - reClaim</title>
    <link href="<?= htmlspecialchars(asset('src/output.css')) ?>" rel="stylesheet">
</head>
<body class="flex min-h-screen flex-col bg-slate-50 text-slate-900">
    <?php $activePage = 'barangku'; include __DIR__ . '/../../includes/navbar.php'; ?>

    <main class="mx-auto w-full max-w-6xl flex-1 px-4 pb-16 pt-28 sm:px-6">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <h1 class="text-3xl font-black text-[#075d65]">Barang ku</h1>
                <p class="mt-2 text-sm text-slate-600">Kelola barang yang kamu bagikan dan barang yang kamu klaim.</p>
            </div>
            <button type="button" data-open-share
                    class="inline-flex min-h-11 items-center justify-center rounded-xl bg-[#075d65] px-5 text-sm font-bold text-white hover:bg-[#0b7b83]">
                + Share Barang
            </button>
        </div>

        <?php if ($notice !== ''): ?>
            <p role="status" class="mt-6 rounded-xl px-4 py-3 text-sm <?= $noticeIsError ? 'bg-red-50 text-red-700' : 'bg-teal-50 text-teal-800' ?>"><?= htmlspecialchars($notice) ?></p>
        <?php endif; ?>

        <?php if ($unreadNotifications !== []): ?>
            <section class="mt-6 rounded-2xl border border-amber-200 bg-amber-50 p-4">
                <div class="flex items-center justify-between gap-3">
                    <h2 class="text-sm font-bold text-amber-900">Notifikasi (<?= count($unreadNotifications) ?>)</h2>
                    <form method="post">
                        <input type="hidden" name="action" value="mark_read">
                        <input type="hidden" name="redirect_tab" value="<?= htmlspecialchars($tab) ?>">
                        <button type="submit" class="text-xs font-semibold text-amber-900 underline">Tandai sudah dibaca</button>
                    </form>
                </div>
                <ul class="mt-3 space-y-2">
                    <?php foreach ($unreadNotifications as $notification): ?>
                        <li class="rounded-xl bg-white px-3 py-2 text-xs">
                            <p class="font-bold text-slate-800"><?= htmlspecialchars($notification['title']) ?></p>
                            <p class="mt-0.5 text-slate-600"><?= htmlspecialchars($notification['message']) ?></p>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </section>
        <?php endif; ?>

        <nav aria-label="Menu barang ku" class="mt-6 flex gap-2 overflow-x-auto border-b border-slate-200">
            <?php foreach ($tabs as $key => $label): ?>
                <a href="<?= htmlspecialchars($tabUrl($key)) ?>"
                   <?= $key === $tab ? 'aria-current="page"' : '' ?>
                   class="-mb-px shrink-0 border-b-2 px-4 py-3 text-sm font-semibold transition <?= $key === $tab
                       ? 'border-[#075d65] text-[#075d65]'
                       : 'border-transparent text-slate-500 hover:text-slate-800' ?>">
                    <?= htmlspecialchars($label) ?>
                </a>
            <?php endforeach; ?>
        </nav>

        <?php if ($tab === 'saya'): ?>
            <?php if ($myItems === []): ?>
                <div class="mt-8 rounded-2xl border border-dashed border-slate-300 bg-white px-6 py-12 text-center">
                    <p class="text-sm text-slate-500">Kamu belum membagikan barang.</p>
                    <button type="button" data-open-share
                            class="mt-4 inline-flex min-h-10 items-center rounded-lg bg-[#075d65] px-5 text-sm font-semibold text-white hover:bg-[#0b7b83]">
                        Share Barang Pertamamu
                    </button>
                </div>
            <?php else: ?>
                <div class="mt-6 grid grid-cols-1 gap-4 md:grid-cols-2">
                    <?php foreach ($myItems as $item): ?>
                        <?php
                        $itemId = (int) $item['id'];
                        [$statusLabel, $statusClass] = $itemStatusMap[$item['status']] ?? [$item['status'], 'bg-slate-200 text-slate-600'];
                        $hasClaim = $item['claim_id'] !== null;
                        $claimStatus = $hasClaim ? (string) $item['claim_status'] : '';
                        [$cLabel, $cClass] = $claimStatusMap[$claimStatus] ?? [$claimStatus, 'bg-slate-200 text-slate-600'];
                        $claimId = $hasClaim ? (int) $item['claim_id'] : 0;
                        $claimedBy = $hasClaim && $item['claimer_name'] !== '' ? $item['claimer_name'] : '-';
                        $claimContact = $hasClaim && $item['claimer_contact'] !== '' ? $item['claimer_contact'] : '-';
                        ?>
                        <article class="flex flex-col rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
                            <div class="flex gap-4">
                                <a href="<?= htmlspecialchars(url('screen/catalog/detail-screen.php?id=' . $itemId)) ?>" class="shrink-0">
                                    <img src="<?= htmlspecialchars(item_image($item['picture'] ?? null)) ?>"
                                         alt="<?= htmlspecialchars($item['name']) ?>"
                                         class="h-24 w-24 rounded-xl bg-slate-50 object-contain">
                                </a>
                                <div class="min-w-0 flex-1">
                                    <div class="flex items-start justify-between gap-2">
                                        <h2 class="text-base font-bold leading-snug"><?= htmlspecialchars($item['name']) ?></h2>
                                        <span class="shrink-0 rounded-full px-2.5 py-0.5 text-[11px] font-semibold <?= $statusClass ?>"><?= htmlspecialchars($statusLabel) ?></span>
                                    </div>
                                    <p class="mt-0.5 text-xs text-slate-500"><?= htmlspecialchars($item['category_name']) ?> &middot; <?= htmlspecialchars($item['item_condition']) ?></p>
                                    <p class="mt-1 line-clamp-2 text-xs text-slate-500"><?= htmlspecialchars($item['description']) ?></p>
                                    <p class="mt-1 text-xs text-slate-400">Lokasi: <?= htmlspecialchars($item['location']) ?></p>
                                </div>
                            </div>

                            <?php if ($hasClaim): ?>
                                <div class="mt-4 rounded-xl bg-slate-50 p-3 text-xs">
                                    <div class="flex items-center justify-between gap-2">
                                        <p class="font-semibold text-[#075d65]">Pengajuan klaim</p>
                                        <span class="rounded-full px-2.5 py-0.5 text-[11px] font-semibold <?= $cClass ?>"><?= htmlspecialchars($cLabel) ?></span>
                                    </div>
                                    <dl class="mt-2 grid grid-cols-2 gap-x-3 gap-y-1.5">
                                        <div>
                                            <dt class="text-slate-500">Pengklaim</dt>
                                            <dd class="font-semibold"><?= htmlspecialchars($claimedBy) ?></dd>
                                        </div>
                                        <div>
                                            <dt class="text-slate-500">No WhatsApp</dt>
                                            <dd class="font-semibold"><?= htmlspecialchars($claimContact) ?></dd>
                                        </div>
                                        <?php if (($item['reason'] ?? '') !== ''): ?>
                                            <div class="col-span-2">
                                                <dt class="text-slate-500">Alasan Membutuhkan Barang</dt>
                                                <dd class="font-semibold"><?= htmlspecialchars($item['reason']) ?></dd>
                                            </div>
                                        <?php endif; ?>
                                        <?php if ($item['date_transaction']): ?>
                                            <div>
                                                <dt class="text-slate-500">Tanggal serah terima</dt>
                                                <dd class="font-semibold"><?= htmlspecialchars($formatTanggal($item['date_transaction'])) ?></dd>
                                            </div>
                                            <div>
                                                <dt class="text-slate-500">Waktu serah terima</dt>
                                                <dd class="font-semibold"><?= htmlspecialchars($formatWaktu($item['time_transaction'])) ?></dd>
                                            </div>
                                        <?php endif; ?>
                                        <?php if (($item['handover_location'] ?? '') !== ''): ?>
                                            <div class="col-span-2">
                                                <dt class="text-slate-500">Lokasi serah terima</dt>
                                                <dd class="font-semibold"><?= htmlspecialchars($item['handover_location']) ?></dd>
                                            </div>
                                        <?php endif; ?>
                                        <?php if ($hasClaim && (int) $item['delivery_support'] === 1): ?>
                                            <div class="col-span-2">
                                                <dt class="text-slate-500">Pengangkutan</dt>
                                                <dd class="font-semibold">
                                                    Bantuan Satuan Umum<?= $item['helper_name'] ? ' — ' . htmlspecialchars($item['helper_name']) . ' (' . htmlspecialchars((string) $item['helper_contact']) . ')' : ' (petugas belum tersedia)' ?>
                                                </dd>
                                            </div>
                                        <?php endif; ?>
                                    </dl>

                                    <?php if (in_array($claimStatus, ['proof_submitted', 'completed', 'proof_revision'], true) && $item['proof_path']): ?>
                                        <div class="mt-3">
                                            <p class="font-semibold text-slate-700">Bukti penggunaan</p>
                                            <?= $proofHtml($item['proof_path']) ?>
                                            <?php if ((int) $item['proof_declaration'] === 1): ?>
                                                <p class="mt-1 text-[11px] text-slate-500">Pengklaim menyatakan barang tidak akan dijual kembali.</p>
                                            <?php endif; ?>
                                        </div>
                                    <?php endif; ?>

                                    <?php if ($claimStatus === 'pending'): ?>
                                        <div class="mt-3 flex gap-2">
                                            <form method="post" class="flex-1" onsubmit="return confirm('Setujui pengajuan klaim ini?')">
                                                <input type="hidden" name="action" value="approve">
                                                <input type="hidden" name="claim_id" value="<?= $claimId ?>">
                                                <input type="hidden" name="redirect_tab" value="saya">
                                                <button type="submit" class="min-h-9 w-full rounded-lg bg-[#075d65] text-xs font-bold text-white hover:bg-[#0b7b83]">Terima Klaim</button>
                                            </form>
                                            <form method="post" class="flex-1" onsubmit="return confirm('Tolak pengajuan klaim ini?')">
                                                <input type="hidden" name="action" value="reject">
                                                <input type="hidden" name="claim_id" value="<?= $claimId ?>">
                                                <input type="hidden" name="redirect_tab" value="saya">
                                                <button type="submit" class="min-h-9 w-full rounded-lg bg-rose-600 text-xs font-bold text-white hover:bg-rose-700">Tolak Klaim</button>
                                            </form>
                                        </div>
                                    <?php elseif ($claimStatus === 'approved'): ?>
                                        <?= $scheduleForm($claimId, 'saya', null, null, null, 'Atur jadwal serah terima', 'Tetapkan Jadwal') ?>
                                    <?php elseif ($claimStatus === 'scheduled'): ?>
                                        <p class="mt-3 text-[11px] text-slate-600">Jadwal sudah ditetapkan. Menunggu pengklaim mengonfirmasi bahwa barang sudah diterima.</p>
                                        <details class="mt-2">
                                            <summary class="cursor-pointer text-[11px] font-semibold text-[#075d65]">Ubah jadwal</summary>
                                            <?= $scheduleForm($claimId, 'saya', $item['date_transaction'], $item['time_transaction'], $item['handover_location'], 'Ubah jadwal serah terima', 'Simpan Jadwal') ?>
                                        </details>
                                    <?php elseif ($claimStatus === 'picked_up'): ?>
                                        <p class="mt-3 text-[11px] text-slate-600">Barang sudah dikonfirmasi diterima pengklaim. Menunggu bukti penggunaan.</p>
                                    <?php elseif ($claimStatus === 'proof_submitted'): ?>
                                        <form method="post" class="mt-3" onsubmit="return confirm('Terima bukti penggunaan dan selesaikan klaim?')">
                                            <input type="hidden" name="action" value="review_accept">
                                            <input type="hidden" name="claim_id" value="<?= $claimId ?>">
                                            <input type="hidden" name="redirect_tab" value="saya">
                                            <button type="submit" class="min-h-9 w-full rounded-lg bg-[#075d65] text-xs font-bold text-white hover:bg-[#0b7b83]">Terima Bukti &amp; Selesaikan</button>
                                        </form>
                                        <form method="post" class="mt-2 space-y-2">
                                            <input type="hidden" name="action" value="review_revise">
                                            <input type="hidden" name="claim_id" value="<?= $claimId ?>">
                                            <input type="hidden" name="redirect_tab" value="saya">
                                            <textarea name="revision_note" rows="2" required maxlength="500" placeholder="Tulis catatan revisi untuk pengklaim"
                                                      class="w-full rounded-lg bg-white px-3 py-2 text-xs outline-none focus:ring-2 focus:ring-rose-400"></textarea>
                                            <button type="submit" class="min-h-9 w-full rounded-lg border border-rose-500 bg-white text-xs font-bold text-rose-600 hover:bg-rose-50">Minta Revisi</button>
                                        </form>
                                    <?php elseif ($claimStatus === 'proof_revision'): ?>
                                        <p class="mt-3 text-[11px] text-slate-600">Menunggu pengklaim mengunggah ulang bukti.</p>
                                        <?php if (($item['revision_note'] ?? '') !== ''): ?>
                                            <p class="mt-1 text-[11px] text-slate-600">Catatan revisi: <span class="font-semibold"><?= htmlspecialchars($item['revision_note']) ?></span></p>
                                        <?php endif; ?>
                                    <?php elseif ($claimStatus === 'completed'): ?>
                                        <p class="mt-3 text-[11px] font-semibold text-emerald-700">Klaim selesai. Terima kasih sudah berbagi!</p>
                                    <?php elseif ($claimStatus === 'rejected'): ?>
                                        <p class="mt-3 text-[11px] text-slate-600">Pengajuan ditolak. Barang kembali tersedia untuk diklaim.</p>
                                    <?php elseif ($claimStatus === 'cancelled'): ?>
                                        <p class="mt-3 text-[11px] text-slate-600">Pengajuan dibatalkan.</p>
                                    <?php endif; ?>
                                </div>
                            <?php endif; ?>

                            <?php if ($item['status'] === 'available' && !item_has_active_claim($db, $itemId) && !item_has_completed_claim($db, $itemId)): ?>
                                <div class="mt-4 flex gap-2">
                                    <a href="<?= htmlspecialchars(url('screen/share/share-screen.php?edit=' . $itemId)) ?>"
                                       class="flex min-h-10 flex-1 items-center justify-center rounded-lg bg-[#075d65] text-xs font-bold text-white hover:bg-[#0b7b83]">
                                        Edit
                                    </a>
                                    <form method="post" class="flex-1" onsubmit="return confirm('Hapus barang ini?')">
                                        <input type="hidden" name="action" value="delete">
                                        <input type="hidden" name="id" value="<?= $itemId ?>">
                                        <button type="submit" class="min-h-10 w-full rounded-lg bg-red-600 text-xs font-bold text-white hover:bg-red-700">
                                            Hapus
                                        </button>
                                    </form>
                                </div>
                            <?php else: ?>
                                <p class="mt-4 rounded-lg bg-slate-100 px-3 py-2 text-[11px] text-slate-500">
                                    Barang sudah diklaim, sehingga tidak dapat diedit atau dihapus.
                                </p>
                            <?php endif; ?>
                        </article>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

        <?php elseif ($tab === 'klaim'): ?>
            <?php if ($myClaims === []): ?>
                <div class="mt-8 rounded-2xl border border-dashed border-slate-300 bg-white px-6 py-12 text-center">
                    <p class="text-sm text-slate-500">Kamu belum mengklaim barang apa pun.</p>
                    <a href="<?= htmlspecialchars(url('screen/catalog/catalog-screen.php')) ?>"
                       class="mt-4 inline-flex min-h-10 items-center rounded-lg bg-[#075d65] px-5 text-sm font-semibold text-white hover:bg-[#0b7b83]">
                        Lihat Katalog
                    </a>
                </div>
            <?php else: ?>
                <div class="mt-6 grid grid-cols-1 gap-4 md:grid-cols-2">
                    <?php foreach ($myClaims as $claim): ?>
                        <?php
                        $claimId = (int) $claim['claim_id'];
                        $claimStatus = (string) $claim['claim_status'];
                        [$statusLabel, $statusClass] = $claimStatusMap[$claimStatus] ?? [$claimStatus, 'bg-slate-200 text-slate-600'];
                        ?>
                        <article class="flex flex-col rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
                            <div class="flex gap-4">
                                <a href="<?= htmlspecialchars(url('screen/catalog/detail-screen.php?id=' . (int) $claim['item_id'])) ?>" class="shrink-0">
                                    <img src="<?= htmlspecialchars(item_image($claim['picture'] ?? null)) ?>"
                                         alt="<?= htmlspecialchars($claim['item_name']) ?>"
                                         class="h-24 w-24 rounded-xl bg-slate-50 object-contain">
                                </a>
                                <div class="min-w-0 flex-1">
                                    <div class="flex items-start justify-between gap-2">
                                        <h2 class="text-base font-bold leading-snug"><?= htmlspecialchars($claim['item_name']) ?></h2>
                                        <span class="shrink-0 rounded-full px-2.5 py-0.5 text-[11px] font-semibold <?= $statusClass ?>"><?= htmlspecialchars($statusLabel) ?></span>
                                    </div>
                                    <p class="mt-0.5 text-xs text-slate-500"><?= htmlspecialchars($claim['category_name']) ?> &middot; <?= htmlspecialchars($claim['location']) ?></p>
                                    <p class="mt-1 text-xs text-slate-500">Pemilik: <span class="font-semibold text-slate-700"><?= htmlspecialchars($claim['owner_name']) ?></span></p>
                                </div>
                            </div>

                            <div class="mt-4 rounded-xl bg-slate-50 p-3 text-xs">
                                <dl class="grid grid-cols-2 gap-x-3 gap-y-1.5">
                                    <div>
                                        <dt class="text-slate-500">No WhatsApp pemilik</dt>
                                        <dd class="font-semibold"><?= htmlspecialchars($claim['owner_contact'] !== '' ? $claim['owner_contact'] : '-') ?></dd>
                                    </div>
                                    <div>
                                        <dt class="text-slate-500">Nama pengklaim</dt>
                                        <dd class="font-semibold"><?= htmlspecialchars($claim['claimer_name']) ?></dd>
                                    </div>
                                    <?php if (($claim['reason'] ?? '') !== ''): ?>
                                        <div class="col-span-2">
                                            <dt class="text-slate-500">Alasan Membutuhkan Barang</dt>
                                            <dd class="font-semibold"><?= htmlspecialchars($claim['reason']) ?></dd>
                                        </div>
                                    <?php endif; ?>
                                    <?php if ($claim['date_transaction']): ?>
                                        <div>
                                            <dt class="text-slate-500">Tanggal serah terima</dt>
                                            <dd class="font-semibold"><?= htmlspecialchars($formatTanggal($claim['date_transaction'])) ?></dd>
                                        </div>
                                        <div>
                                            <dt class="text-slate-500">Waktu serah terima</dt>
                                            <dd class="font-semibold"><?= htmlspecialchars($formatWaktu($claim['time_transaction'])) ?></dd>
                                        </div>
                                    <?php endif; ?>
                                    <?php if (($claim['handover_location'] ?? '') !== ''): ?>
                                        <div class="col-span-2">
                                            <dt class="text-slate-500">Lokasi serah terima</dt>
                                            <dd class="font-semibold"><?= htmlspecialchars($claim['handover_location']) ?></dd>
                                        </div>
                                    <?php endif; ?>
                                    <?php if ((int) $claim['delivery_support'] === 1): ?>
                                        <div class="col-span-2">
                                            <dt class="text-slate-500">Pengangkutan</dt>
                                            <dd class="font-semibold">
                                                Bantuan Satuan Umum<?= $claim['helper_name'] ? ' — ' . htmlspecialchars($claim['helper_name']) . ' (' . htmlspecialchars((string) $claim['helper_contact']) . ')' : ' (petugas belum tersedia)' ?>
                                            </dd>
                                        </div>
                                    <?php endif; ?>
                                </dl>

                                <?php if (in_array($claimStatus, ['proof_submitted', 'completed', 'proof_revision'], true) && $claim['proof_path']): ?>
                                    <div class="mt-3">
                                        <p class="font-semibold text-slate-700">Bukti penggunaan</p>
                                        <?= $proofHtml($claim['proof_path']) ?>
                                    </div>
                                <?php endif; ?>

                                <?php if ($claimStatus === 'pending'): ?>
                                    <p class="mt-3 text-[11px] text-slate-600">Menunggu keputusan pemilik.</p>
                                    <form method="post" class="mt-2" onsubmit="return confirm('Batalkan klaim ini?')">
                                        <input type="hidden" name="action" value="cancel">
                                        <input type="hidden" name="claim_id" value="<?= $claimId ?>">
                                        <input type="hidden" name="redirect_tab" value="klaim">
                                        <button type="submit" class="min-h-9 w-full rounded-lg border border-slate-300 bg-white text-xs font-bold text-slate-600 hover:bg-slate-100">Batalkan Klaim</button>
                                    </form>
                                <?php elseif ($claimStatus === 'approved'): ?>
                                    <p class="mt-3 text-[11px] text-slate-600">Klaim disetujui! Koordinasikan serah terima dengan pemilik, lalu tetapkan jadwalnya.</p>
                                    <?= $scheduleForm($claimId, 'klaim', null, null, null, 'Atur jadwal serah terima', 'Tetapkan Jadwal') ?>
                                <?php elseif ($claimStatus === 'scheduled'): ?>
                                    <p class="mt-3 text-[11px] text-slate-600">Temui pemilik sesuai jadwal, lalu konfirmasi barang sudah kamu terima.</p>
                                    <details class="mt-2">
                                        <summary class="cursor-pointer text-[11px] font-semibold text-[#075d65]">Ubah jadwal</summary>
                                        <?= $scheduleForm($claimId, 'klaim', $claim['date_transaction'], $claim['time_transaction'], $claim['handover_location'], 'Ubah jadwal serah terima', 'Simpan Jadwal') ?>
                                    </details>
                                    <form method="post" class="mt-2" onsubmit="return confirm('Konfirmasi bahwa barang sudah kamu terima?')">
                                        <input type="hidden" name="action" value="confirm_picked_up">
                                        <input type="hidden" name="claim_id" value="<?= $claimId ?>">
                                        <input type="hidden" name="redirect_tab" value="klaim">
                                        <button type="submit" class="min-h-9 w-full rounded-lg bg-[#075d65] text-xs font-bold text-white hover:bg-[#0b7b83]">Barang Sudah Saya Terima</button>
                                    </form>
                                <?php elseif ($claimStatus === 'picked_up' || $claimStatus === 'proof_revision'): ?>
                                    <?php if ($claimStatus === 'proof_revision' && ($claim['revision_note'] ?? '') !== ''): ?>
                                        <p class="mt-3 rounded-lg bg-amber-50 px-3 py-2 text-[11px] text-amber-800">Catatan revisi: <span class="font-semibold"><?= htmlspecialchars($claim['revision_note']) ?></span></p>
                                    <?php endif; ?>
                                    <form method="post" enctype="multipart/form-data" class="mt-3 space-y-2 rounded-lg border border-slate-200 bg-white p-3">
                                        <input type="hidden" name="action" value="submit_proof">
                                        <input type="hidden" name="claim_id" value="<?= $claimId ?>">
                                        <input type="hidden" name="redirect_tab" value="klaim">
                                        <p class="text-xs font-semibold text-slate-700">Unggah bukti penggunaan</p>
                                        <input type="file" name="proof" required accept="image/jpeg,image/png,image/webp,video/mp4,video/webm,video/quicktime"
                                               class="w-full rounded-lg bg-slate-100 px-3 py-2 text-xs file:mr-2 file:rounded-md file:border-0 file:bg-[#075d65] file:px-2 file:py-1 file:text-[11px] file:font-semibold file:text-white">
                                        <p class="text-[11px] text-slate-500">Foto atau video, maksimal 15 MB.</p>
                                        <label class="flex items-start gap-2 text-[11px] text-slate-700">
                                            <input type="checkbox" name="declaration" value="1" required class="mt-0.5 h-4 w-4 accent-[#075d65]">
                                            <span>Saya menyatakan barang ini tidak akan dijual kembali.</span>
                                        </label>
                                        <button type="submit" class="min-h-9 w-full rounded-lg bg-[#075d65] text-xs font-bold text-white hover:bg-[#0b7b83]">Kirim Bukti Penggunaan</button>
                                    </form>
                                <?php elseif ($claimStatus === 'proof_submitted'): ?>
                                    <p class="mt-3 text-[11px] text-slate-600">Bukti sudah dikirim. Menunggu verifikasi pemilik.</p>
                                <?php elseif ($claimStatus === 'completed'): ?>
                                    <p class="mt-3 text-[11px] font-semibold text-emerald-700">Klaim selesai. Terima kasih sudah menggunakan kembali barang ini!</p>
                                <?php elseif ($claimStatus === 'rejected'): ?>
                                    <p class="mt-3 text-[11px] text-slate-600">Pengajuan ditolak oleh pemilik.</p>
                                <?php elseif ($claimStatus === 'cancelled'): ?>
                                    <p class="mt-3 text-[11px] text-slate-600">Klaim dibatalkan.</p>
                                <?php endif; ?>
                            </div>
                        </article>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        <?php endif; ?>
    </main>

    <div id="share-modal" class="<?= $openShare ? 'flex' : 'hidden' ?> fixed inset-0 z-[60] items-start justify-center overflow-y-auto bg-neutral-900/50 p-4 py-10 sm:items-center">
        <div class="w-full max-w-2xl rounded-2xl bg-white p-5 shadow-2xl sm:p-6">
            <div class="flex items-start justify-between gap-4">
                <div>
                    <h2 class="text-2xl font-black text-[#075d65]">Share barang</h2>
                    <p class="mt-1 text-sm text-slate-600">Bagikan barang layak pakai supaya bisa diklaim orang lain.</p>
                </div>
                <button type="button" data-close-share aria-label="Tutup form"
                        class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-slate-100 text-lg font-bold text-slate-600 hover:bg-slate-200">&times;</button>
            </div>
            <?php
            $formAction = 'create';
            $submitLabel = 'Bagikan';
            $editingPictures = [];
            $cancelUrl = null;
            include __DIR__ . '/../share/item-form.php';
            ?>
        </div>
    </div>

    <?php include __DIR__ . '/../../includes/footer.php'; ?>

    <script>
        (function () {
            const modal = document.getElementById('share-modal');
            if (!modal) return;

            const open = () => { modal.classList.remove('hidden'); modal.classList.add('flex'); document.body.style.overflow = 'hidden'; };
            const close = () => { modal.classList.add('hidden'); modal.classList.remove('flex'); document.body.style.overflow = ''; };

            document.querySelectorAll('[data-open-share]').forEach((btn) => btn.addEventListener('click', open));
            document.querySelectorAll('[data-close-share]').forEach((btn) => btn.addEventListener('click', close));
            modal.addEventListener('click', (e) => { if (e.target === modal) close(); });
            document.addEventListener('keydown', (e) => { if (e.key === 'Escape' && !modal.classList.contains('hidden')) close(); });

            if (!modal.classList.contains('hidden')) document.body.style.overflow = 'hidden';
        })();
    </script>
</body>
</html>

<?php
require __DIR__ . '/../../includes/bootstrap.php';
require_once __DIR__ . '/../../routes/conect.php';
require_once __DIR__ . '/../../routes/proses_claim.php';

// // Halaman ini memuat data pribadi dan bisa mengubah data, jadi hanya untuk admin.
// if (!is_logged_in()) {
//     header('Location: ' . url('screen/auth/login-screen.php'));
//     exit;
// }
// if ((current_user()['role'] ?? '') !== 'admin') {
//     http_response_code(403);
//     exit('Halaman ini hanya untuk admin.');
// }

date_default_timezone_set('Asia/Jakarta');
$adminActive = 'laporan';
$_SESSION['csrf_pengangkutan'] ??= bin2hex(random_bytes(16));
$csrf = $_SESSION['csrf_pengangkutan'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $claimId  = (int) ($_POST['claim_id'] ?? 0);
    $decision = ['terima' => 'accepted', 'tolak' => 'rejected'][$_POST['action'] ?? ''] ?? null;
    $result   = 'Aksi tidak valid, muat ulang halaman lalu coba lagi.';

    if ($decision !== null && hash_equals($csrf, (string) ($_POST['csrf'] ?? ''))) {
        try {
            $db->beginTransaction();
            $claim = lock_claim($db, $claimId);
            $stmt = $db->prepare('SELECT delivery_support, delivery_status, helper_id FROM `transaction` WHERE id = ?');
            $stmt->execute([$claimId]);
            $delivery = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$claim || (int) $delivery['delivery_support'] !== 1 || $delivery['delivery_status'] !== 'pending'
                || !in_array($claim['status'], ['approved', 'scheduled'], true)) {
                $db->rollBack();
                $result = 'Request ini sudah diproses atau tidak tersedia.';
            } else {
                $helperId = $delivery['helper_id'];
                if ($decision === 'rejected') {
                    $helperId = null;
                } elseif ($helperId === null) {
                    // Petugas pertama yang tersedia (status = 1). Jika tidak ada, tetap diterima tanpa petugas.
                    $found = $db->query('SELECT id FROM helper WHERE status = 1 AND deleted_at IS NULL ORDER BY id LIMIT 1')->fetchColumn();
                    $helperId = $found === false ? null : (int) $found;
                }
                $db->prepare('UPDATE `transaction` SET delivery_status = ?, helper_id = ?, updated_at = NOW() WHERE id = ?')
                   ->execute([$decision, $helperId, $claimId]);
                notify(
                    $db,
                    (int) $claim['user_id'],
                    $claimId,
                    $decision === 'accepted' ? 'Pengangkutan diterima' : 'Pengangkutan ditolak',
                    'Request pengangkutan "' . $claim['item_name'] . '" '
                        . ($decision === 'accepted' ? 'diterima Satuan Umum.' : 'ditolak Satuan Umum. Atur pengambilan barang secara mandiri.')
                );
                $db->commit();
                $result = '';
            }
        } catch (Throwable $e) {
            if ($db->inTransaction()) {
                $db->rollBack();
            }
            error_log($e->getMessage());
            $result = 'Gagal memproses request, coba lagi.';
        }
    }

    $_SESSION['pengangkutan_notice'] = [$result === '' ? 'Request berhasil diproses.' : $result, $result !== ''];
    header('Location: ' . url('screen/admin/laporan-screen.php?page=' . max(1, (int) ($_GET['page'] ?? 1))));
    exit;
}

[$notice, $noticeIsError] = $_SESSION['pengangkutan_notice'] ?? ['', false];
unset($_SESSION['pengangkutan_notice']);

$perPage = 10;
$page = max(1, (int) ($_GET['page'] ?? 1));
$requests = [];
$total = $offset = $selesaiHariIni = $totalSelesai = 0;
$loadError = false;

try {
    // To do = minta diantar, klaim sudah disetujui pemilik, belum ditolak, barang belum diterima.
    $from = 'FROM `transaction` t
             JOIN items i         ON i.id = t.item_id
             LEFT JOIN category c ON c.id = i.category_id
             LEFT JOIN helper h   ON h.id = t.helper_id
             WHERE t.delivery_support = 1
               AND t.delivery_status <> \'rejected\'
               AND t.status IN (\'approved\', \'scheduled\')
               AND t.deleted_at IS NULL
               AND i.deleted_at IS NULL';

    $total  = (int) $db->query("SELECT COUNT(*) $from")->fetchColumn();
    $page   = min($page, max(1, (int) ceil($total / $perPage)));
    $offset = ($page - 1) * $perPage;

    $stmt = $db->prepare(
        "SELECT t.id, t.delivery_status, t.date_transaction, t.time_transaction, t.handover_location,
                i.name AS item_name, i.location, c.name AS category_name,
                h.name AS helper_name, h.contact AS helper_contact,
                (SELECT p.path FROM picture p WHERE p.item_id = i.id ORDER BY p.id LIMIT 1) AS picture
         $from
         ORDER BY t.date_transaction, t.time_transaction, t.id
         LIMIT :limit OFFSET :offset"
    );
    $stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
    $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
    $stmt->execute();
    $requests = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Terselesaikan = pengangkutan diterima dan barang sudah sampai ke pengklaim.
    $stmt = $db->prepare(
        "SELECT COUNT(*) AS total, COALESCE(SUM(date_transaction = ?), 0) AS hari_ini
         FROM `transaction`
         WHERE delivery_support = 1 AND delivery_status = 'accepted' AND deleted_at IS NULL
           AND status IN ('picked_up', 'proof_submitted', 'proof_revision', 'completed')"
    );
    $stmt->execute([date('Y-m-d')]);
    $count = $stmt->fetch(PDO::FETCH_ASSOC);
    $totalSelesai = (int) $count['total'];
    $selesaiHariIni = (int) $count['hari_ini'];
} catch (PDOException $e) {
    error_log($e->getMessage());
    $loadError = true;
}

$totalPages = max(1, (int) ceil($total / $perPage));
$from = $total === 0 ? 0 : $offset + 1;
$to = $offset + count($requests);

function e($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

$namaHari = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Request To Do Pengangkutan - reClaim</title>
    <link href="<?= e(asset('src/output.css')) ?>" rel="stylesheet">
</head>
<body class="min-h-screen bg-[#f1f1f1] text-sm text-neutral-900">
<div class="flex min-h-screen">
    <?php include __DIR__ . '/admin-sidebar.php'; ?>

    <div class="min-w-0 flex-1">
        <header class="flex h-20 items-center border-b border-neutral-200 bg-white px-8">
            <h1 class="text-lg font-semibold">Request To Do Pengangkutan</h1>
        </header>

        <main class="p-6">
            <?php if ($notice !== ''): ?>
                <p role="status" class="mb-4 rounded-lg px-4 py-3 <?= $noticeIsError ? 'bg-red-50 text-red-700' : 'bg-teal-50 text-teal-800' ?>"><?= e($notice) ?></p>
            <?php endif; ?>
            <?php if ($loadError): ?>
                <p role="alert" class="mb-4 rounded-lg bg-red-50 px-4 py-3 text-red-700">Gagal membaca database. Pastikan migrasi-pengangkutan.sql sudah dijalankan.</p>
            <?php endif; ?>

            <div class="grid gap-4 sm:grid-cols-2 lg:max-w-2xl">
                <?php foreach ([['Request hari ini terselesaikan', $selesaiHariIni, '&#128101;'], ['Total request terselesaikan', $totalSelesai, '&#10003;']] as [$label, $value, $icon]): ?>
                    <div class="flex items-center gap-4 rounded-xl border border-neutral-200 bg-white p-4">
                        <span class="flex h-14 w-14 shrink-0 items-center justify-center rounded-lg bg-[#7e9cb5] text-2xl text-white" aria-hidden="true"><?= $icon ?></span>
                        <div>
                            <p class="text-xs text-neutral-500"><?= $label ?></p>
                            <p class="text-2xl font-bold text-[#5b7f9b]"><?= $value ?></p>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>

            <div class="mt-6 flex justify-end">
                <nav class="flex items-center gap-3 rounded-lg border border-neutral-300 bg-white px-3 py-1.5 text-xs" aria-label="Halaman">
                    <span><?= $from ?> - <?= $to ?> dari <?= $total ?> Reservasi</span>
                    <?php if ($page > 1): ?>
                        <a href="?page=<?= $page - 1 ?>" class="text-lg font-bold text-[#27757f]" aria-label="Sebelumnya">&#8249;</a>
                    <?php else: ?>
                        <span class="text-lg font-bold text-neutral-300">&#8249;</span>
                    <?php endif; ?>
                    <?php if ($page < $totalPages): ?>
                        <a href="?page=<?= $page + 1 ?>" class="text-lg font-bold text-[#27757f]" aria-label="Berikutnya">&#8250;</a>
                    <?php else: ?>
                        <span class="text-lg font-bold text-neutral-300">&#8250;</span>
                    <?php endif; ?>
                </nav>
            </div>

            <!-- min-h memberi ruang untuk menu Aksi di baris terbawah -->
            <div class="mt-3 min-h-64 overflow-x-auto rounded-xl border border-neutral-200 bg-white">
                <table class="w-full min-w-3xl text-center text-xs">
                    <thead class="bg-neutral-100">
                        <tr>
                            <?php foreach (['No', 'Nama Barang', 'Foto Barang', 'Asal - Tujuan', 'Petugas', 'Hari', 'Jam', 'Aksi'] as $judul): ?>
                                <th scope="col" class="px-3 py-3 font-medium"><?= $judul ?></th>
                            <?php endforeach; ?>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($requests === []): ?>
                            <tr><td colspan="8" class="px-3 py-10 text-neutral-500">Belum ada request pengangkutan.</td></tr>
                        <?php endif; ?>

                        <?php foreach ($requests as $i => $row): ?>
                            <?php
                            $date = $row['date_transaction'] ? strtotime($row['date_transaction']) : false;
                            $time = $row['time_transaction'] ? strtotime($row['time_transaction']) : false;
                            ?>
                            <tr class="even:bg-neutral-100">
                                <td class="px-3 py-2"><?= $offset + $i + 1 ?></td>
                                <td class="px-3 py-2"><?= e($row['item_name']) ?><br>(<?= e($row['category_name']) ?>)</td>
                                <td class="px-3 py-2">
                                    <?php if ($row['picture']): ?>
                                        <a href="<?= e(asset($row['picture'])) ?>" target="_blank" rel="noopener" class="text-blue-700 underline"><?= e(basename($row['picture'])) ?></a>
                                    <?php else: ?>
                                        -
                                    <?php endif; ?>
                                </td>
                                <td class="px-3 py-2"><?= e($row['location']) ?> - <?= e($row['handover_location'] ?: 'belum ditentukan') ?></td>
                                <td class="px-3 py-2">
                                    <?php if ($row['helper_name']): ?>
                                        <?= e($row['helper_name']) ?><br>(<?= e($row['helper_contact']) ?>)
                                    <?php else: ?>
                                        Belum ada petugas
                                    <?php endif; ?>
                                </td>
                                <td class="px-3 py-2">
                                    <?php if ($date): ?><?= $namaHari[(int) date('w', $date)] ?><br><?= date('d/m/Y', $date) ?><?php else: ?>-<?php endif; ?>
                                </td>
                                <td class="px-3 py-2"><?= $time ? date('H.i', $time) . ' - ' . date('H.i', $time + 3600) : '-' ?></td>
                                <td class="px-3 py-2">
                                    <?php if ($row['delivery_status'] === 'pending'): ?>
                                        <details name="aksi" class="inline-block w-24">
                                            <summary class="cursor-pointer list-none rounded-md bg-[#27757f] py-2 text-white">Aksi &#9662;</summary>
                                            <form method="post" action="?page=<?= $page ?>" class="mt-1 space-y-1">
                                                <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
                                                <input type="hidden" name="claim_id" value="<?= (int) $row['id'] ?>">
                                                <button name="action" value="terima" class="w-full rounded-md bg-green-600 py-2 text-white">&#10003; Terima</button>
                                                <button name="action" value="tolak" onclick="return confirm('Tolak request pengangkutan ini?')" class="w-full rounded-md bg-red-600 py-2 text-white">&#10005; Tolak</button>
                                            </form>
                                        </details>
                                    <?php else: ?>
                                        <span class="rounded-full bg-green-100 px-3 py-1 font-semibold text-green-700">Diterima</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </main>
    </div>
</div>
</body>
</html>

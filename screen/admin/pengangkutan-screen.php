<?php
require __DIR__ . '/../../includes/bootstrap.php';

$adminActive = 'pengangkutan';

$perPage = 12;
$page    = max(1, (int) ($_GET['page'] ?? 1));

$requests = [];
$total    = 0;
$offset   = 0;
$pesan    = '';

try {
    // Pakai koneksi dari bootstrap.php jika ada, jika tidak pakai setelan bawaan XAMPP
    $db = (isset($pdo) && $pdo instanceof PDO)
        ? $pdo
        : new PDO('mysql:host=127.0.0.1;dbname=reclaim;charset=utf8mb4', 'root', '');
    $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // Request pengangkutan = minta diantar, belum punya petugas, belum dihapus
    // Pemberi = pemilik barang (items.user_id), Penerima = claimer di transaction
    $from_sql = 'FROM `transaction` t
                 JOIN items i         ON i.id = t.item_id
                 LEFT JOIN category c ON c.id = i.category_id
                 LEFT JOIN users u    ON u.id = i.user_id
                 WHERE t.delivery_support = 1
                   AND t.helper_id IS NULL
                   AND t.deleted_at IS NULL
                   AND i.deleted_at IS NULL';

    $total  = (int) $db->query("SELECT COUNT(*) $from_sql")->fetchColumn();
    $page   = min($page, max(1, (int) ceil($total / $perPage)));
    $offset = ($page - 1) * $perPage;

    // foto_barang menunggu struktur tabel picture
    $stmt = $db->prepare(
        "SELECT t.id,
                NULL AS foto_barang,
                i.name AS nama_barang,
                c.name AS kategori,
                u.name AS nama_pemberi,
                u.contact AS hp_pemberi,
                t.claimer_name AS nama_penerima,
                t.claimer_contact AS hp_penerima,
                i.location AS asal,
                t.handover_location AS tujuan,
                t.date_transaction AS tanggal_pengambilan
         $from_sql
         ORDER BY t.date_transaction, t.time_transaction, t.id
         LIMIT :limit OFFSET :offset"
    );
    $stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
    $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
    $stmt->execute();
    $requests = $stmt->fetchAll(PDO::FETCH_ASSOC);

    if ($total === 0) {
        $pesan = 'Data contoh: tabel transaction belum berisi request pengangkutan.';
    }
} catch (PDOException $ex) {
    error_log($ex->getMessage());
    $pesan = 'Data contoh: database gagal dibaca (' . $ex->getMessage() . ')';
    $total = 0;
}

// Data contoh hanya muncul kalau belum ada data asli
if ($total === 0) {
    $total  = 50;
    $page   = min($page, (int) ceil($total / $perPage));
    $offset = ($page - 1) * $perPage;
    $requests = array_fill(0, min($perPage, $total - $offset), [
        'id' => 0,
        'foto_barang' => 'KTP.png',
        'nama_barang' => 'Meja',
        'kategori' => 'Furniture',
        'nama_pemberi' => 'Mas Ganteng',
        'hp_pemberi' => '08342198860',
        'nama_penerima' => 'Mba Cantik',
        'hp_penerima' => '08342198860',
        'asal' => 'TA 12',
        'tujuan' => 'London',
        'tanggal_pengambilan' => '2008-01-27',
    ]);
}

$totalPages = max(1, (int) ceil($total / $perPage));
$from = $offset + 1;
$to   = $offset + count($requests);

function e($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function tanggalIndo(?string $date): string
{
    if (!$date) {
        return '-';
    }
    $bulan = [1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
              'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
    $time = strtotime($date);
    return date('j', $time) . ' ' . $bulan[(int) date('n', $time)] . ' ' . date('Y', $time);
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Request Pengangkutan - reClaim</title>
<link href="<?= htmlspecialchars(asset('src/output.css')) ?>" rel="stylesheet">
</head>
<body class="min-h-screen bg-slate-50 text-slate-900">
<?php include __DIR__ . '/admin-sidebar.php'; ?>

<!-- style inline: posisi tetap benar walaupun output.css belum di-build ulang (16rem = lebar sidebar) -->
<main class="bg-slate-50 px-8 py-8" style="position:fixed; top:0; right:0; bottom:0; left:16rem; overflow-y:auto;">
    <h1 class="text-xl font-semibold">Request Pengangkutan</h1>

    <?php if ($pesan !== ''): ?>
        <p class="mt-3 text-sm text-amber-700"><?= e($pesan) ?></p>
    <?php endif; ?>

    <!-- Pagination -->
    <div class="mt-8 flex justify-end">
        <nav class="flex items-center gap-3 rounded-xl border border-slate-300 bg-white px-3 py-1.5 text-sm" aria-label="Halaman">
            <span class="mr-3"><?= $from ?> - <?= $to ?> dari <?= $total ?> laporan</span>

            <?php if ($page > 1): ?>
                <a href="?page=<?= $page - 1 ?>" class="px-1 font-bold text-red-600 hover:text-red-800" aria-label="Sebelumnya">&#8249;</a>
            <?php else: ?>
                <span class="px-1 font-bold text-slate-300">&#8249;</span>
            <?php endif; ?>

            <?php if ($page < $totalPages): ?>
                <a href="?page=<?= $page + 1 ?>" class="px-1 font-bold text-red-600 hover:text-red-800" aria-label="Berikutnya">&#8250;</a>
            <?php else: ?>
                <span class="px-1 font-bold text-slate-300">&#8250;</span>
            <?php endif; ?>
        </nav>
    </div>

    <!-- Tabel -->
    <div class="mt-4 overflow-x-auto rounded-xl border border-slate-300 bg-white">
        <table class="w-full text-center text-sm" style="width:100%; min-width:900px;">
            <thead class="bg-slate-100">
                <tr>
                    <?php foreach (['No', 'Foto Barang', 'Nama Barang', 'Pemberi', 'Penerima', 'Asal - Tujuan', 'Tanggal Pengambilan', 'Aksi'] as $judul): ?>
                        <th scope="col" class="px-3 py-3 font-medium"><?= $judul ?></th>
                    <?php endforeach; ?>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($requests)): ?>
                    <tr>
                        <td colspan="8" class="px-3 py-10 text-slate-500">Belum ada request pengangkutan.</td>
                    </tr>
                <?php endif; ?>

                <?php foreach ($requests as $i => $row): ?>
                    <tr class="even:bg-slate-100">
                        <td class="px-3 py-2"><?= $offset + $i + 1 ?></td>
                        <td class="px-3 py-2">
                            <?php if (!empty($row['foto_barang'])): ?>
                                <a href="<?= e(asset('uploads/barang/' . rawurlencode($row['foto_barang']))) ?>"
                                   target="_blank" rel="noopener"
                                   class="text-blue-700 underline"><?= e($row['foto_barang']) ?></a>
                            <?php else: ?>
                                -
                            <?php endif; ?>
                        </td>
                        <td class="px-3 py-2"><?= e(implode(' - ', array_filter([$row['nama_barang'], $row['kategori']]))) ?></td>
                        <td class="px-3 py-2 leading-tight">
                            <?= e($row['nama_pemberi'] ?: '-') ?>
                            <?php if (!empty($row['hp_pemberi'])): ?><br>(<?= e($row['hp_pemberi']) ?>)<?php endif; ?>
                        </td>
                        <td class="px-3 py-2 leading-tight">
                            <?= e($row['nama_penerima'] ?: '-') ?>
                            <?php if (!empty($row['hp_penerima'])): ?><br>(<?= e($row['hp_penerima']) ?>)<?php endif; ?>
                        </td>
                        <td class="px-3 py-2"><?= e($row['asal'] ?: '-') ?> - <?= e($row['tujuan'] ?: '-') ?></td>
                        <td class="px-3 py-2"><?= e(tanggalIndo($row['tanggal_pengambilan'])) ?></td>
                        <td class="px-3 py-2">
                            <a href="pilih-petugas.php?id=<?= (int) $row['id'] ?>"
                               class="inline-block whitespace-nowrap rounded-md bg-cyan-800 px-3 py-2 text-xs font-medium text-white hover:bg-cyan-900"
                               style="display:inline-block; white-space:nowrap; background:#277580; color:#fff; padding:8px 12px; border-radius:6px;">
                                Pilih Petugas
                            </a>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</main>
</body>
</html>
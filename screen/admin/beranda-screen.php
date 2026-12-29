<?php
//-- cuma php ecek ecek ini nanti ganti aja sama yang bagus --

require __DIR__ . '/../../includes/bootstrap.php';

date_default_timezone_set('Asia/Jakarta');

// --- Data ringkasan (ganti dengan data dari database) ---
$namaAdmin        = 'Satuan Umum';
$requestHariIni   = 67;
$selesaiHariIni   = 69;
$totalMasuk       = 479;
$totalSelesai     = 3431;

// --- Data grafik: 7 angka terakhir (urut dari hari terlama ke hari ini) ---
// 'labels' boleh dikosongkan [] -> otomatis memakai tanggal 7 hari terakhir
$dataGrafik = [
    'labels' => [],
    'values' => [6, 9, 6, 7, 0, 6, 7],
];

// --- Tanggal bahasa Indonesia ---
$bulanPanjang = ['Januari','Februari','Maret','April','Mei','Juni','Juli','Agustus','September','Oktober','November','Desember'];
$bulanPendek  = ['Jan','Feb','Mar','Apr','Mei','Jun','Jul','Agu','Sep','Okt','Nov','Des'];

$hariIni = new DateTime('today');
$tanggalHariIni = $hariIni->format('j') . ' ' . $bulanPanjang[(int) $hariIni->format('n') - 1] . ' ' . $hariIni->format('Y');

$values = array_map('floatval', $dataGrafik['values']);
$jumlah = count($values);

$labels = $dataGrafik['labels'];
if (count($labels) !== $jumlah) {
    $labels = [];
    for ($i = 0; $i < $jumlah; $i++) {
        $d = (clone $hariIni)->modify('-' . ($jumlah - 1 - $i) . ' days');
        $labels[] = $d->format('j') . ' ' . $bulanPendek[(int) $d->format('n') - 1];
    }
}

// --- Perhitungan grafik (SVG dibuat di bagian HTML di bawah) ---
$W = 700; $H = 300;
$mKiri = 40; $mKanan = 20; $mAtas = 15; $mBawah = 35;
$lebar  = $W - $mKiri - $mKanan;
$tinggi = $H - $mAtas - $mBawah;

$maks = max(12, (int) (ceil(($jumlah ? max($values) : 0) / 3) * 3));   // kelipatan 3, minimal 12

$px = fn(int $i): float => $mKiri + ($jumlah > 1 ? $i / ($jumlah - 1) * $lebar : $lebar / 2);
$py = fn(float $v): float => $mAtas + $tinggi - ($v / $maks) * $tinggi;

$titikGaris = [];
foreach ($values as $i => $v) {
    $titikGaris[] = round($px($i), 1) . ',' . round($py($v), 1);
}


$adminActive = 'beranda';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Beranda - Dasbor Satuan Umum</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">

    <link href="<?= htmlspecialchars(url('src/output.css')) ?>" rel="stylesheet">
</head>
<body class="bg-[#f0f0f0] font-poppins text-neutral-900">

<div class="flex min-h-screen">
    <?php include __DIR__ . '/admin-sidebar.php'; ?>


    <!-- ========== KONTEN UTAMA ========== -->
    <div class="flex min-w-0 flex-1 flex-col">

        <header class="flex h-14 items-center gap-3 border-b border-neutral-300 bg-white px-5 md:px-8">
            <h1 class="text-sm font-medium">Beranda</h1>
        </header>

        <main class="flex-1 px-5 py-6 md:px-8">

            <h2 class="text-lg font-semibold">Selamat datang, <?= htmlspecialchars($namaAdmin) ?>!</h2>
            <p class="mt-1 text-xs text-neutral-500">Ringkasan aktivitas untuk hari ini: <?= htmlspecialchars($tanggalHariIni) ?></p>

            <!-- Kartu ringkasan -->
            <section class="mt-5 grid grid-cols-1 gap-3 sm:grid-cols-2 xl:grid-cols-4" aria-label="Ringkasan">

                <div class="flex items-center gap-3 rounded-lg bg-white p-3 shadow-sm">
                    <div class="flex h-12 w-12 shrink-0 items-center justify-center rounded-lg bg-[#7ea3b5] text-white">
                        <svg class="h-6 w-6 fill-current" viewBox="0 0 24 24" aria-hidden="true"><path d="M4 3h16a2 2 0 0 1 2 2v11a2 2 0 0 1-2 2H9l-5 4v-4a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2zm3 5v2h10V8zm0 4v2h7v-2z"/></svg>
                    </div>
                    <div>
                        <p class="text-[0.65rem] leading-tight text-neutral-600">Request hari ini</p>
                        <p class="text-3xl font-bold leading-tight text-[#7ea3b5]"><?= (int) $requestHariIni ?></p>
                    </div>
                </div>

                <div class="flex items-center gap-3 rounded-lg bg-white p-3 shadow-sm">
                    <div class="flex h-12 w-12 shrink-0 items-center justify-center rounded-lg bg-[#7ea3b5] text-white">
                        <svg class="h-6 w-6 fill-current" viewBox="0 0 24 24" aria-hidden="true"><path d="m14 3 5 5-2 2-1-1-4 4 1 1-2 2-5-5 2-2 1 1 4-4-1-1zM3 20h9v2H3z"/></svg>
                    </div>
                    <div>
                        <p class="text-[0.65rem] leading-tight text-neutral-600">Request Selesai hari ini</p>
                        <p class="text-3xl font-bold leading-tight text-[#7ea3b5]"><?= (int) $selesaiHariIni ?></p>
                    </div>
                </div>

                <div class="flex items-center gap-3 rounded-lg bg-white p-3 shadow-sm">
                    <div class="flex h-12 w-12 shrink-0 items-center justify-center rounded-lg bg-[#7ea3b5] text-white">
                        <svg class="h-6 w-6 fill-current" viewBox="0 0 24 24" aria-hidden="true"><circle cx="8" cy="7" r="3"/><circle cx="16" cy="7" r="3"/><path d="M2 20v-3c0-2 2-4 6-4s6 2 6 4v3zm12 0v-3c0-1.2-.5-2.200-1.300-3 .9-.3 1.900-.5 3.300-.5 4 0 6 2 6 4v2.500z"/></svg>
                    </div>
                    <div>
                        <p class="text-[0.65rem] leading-tight text-neutral-600">Total Request Masuk</p>
                        <p class="text-3xl font-bold leading-tight text-[#7ea3b5]"><?= (int) $totalMasuk ?></p>
                    </div>
                </div>

                <div class="flex items-center gap-3 rounded-lg bg-white p-3 shadow-sm">
                    <div class="flex h-12 w-12 shrink-0 items-center justify-center rounded-lg bg-[#7ea3b5] text-white">
                        <svg class="h-6 w-6 fill-current" viewBox="0 0 24 24" aria-hidden="true"><path d="M5 3h14a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2zm1 3v12h6V6zm8 2v2h4V8zm0 4v2h4v-2z"/></svg>
                    </div>
                    <div>
                        <p class="text-[0.65rem] leading-tight text-neutral-600">Total Request Selesai</p>
                        <p class="text-3xl font-bold leading-tight text-[#7ea3b5]"><?= (int) $totalSelesai ?></p>
                    </div>
                </div>
            </section>

            
            <!-- Grafik (SVG dibuat oleh PHP) -->
            <section class="mt-5 rounded-xl border border-neutral-300 bg-white p-5 md:p-6" aria-labelledby="judul-grafik">
                <h3 id="judul-grafik" class="text-2xl font-semibold">Statistik Pengangkutan</h3>
                <p class="text-sm font-medium text-neutral-400">Jumlah pengangkutan dalam <?= (int) $jumlah ?> hari terakhir</p>

                <svg viewBox="0 0 <?= $W ?> <?= $H ?>" class="mt-4 h-auto w-full" xmlns="http://www.w3.org/2000/svg"
                     role="img" aria-label="Grafik garis jumlah pengangkutan <?= (int) $jumlah ?> hari terakhir">

                    <!-- Garis bantu + angka sumbu Y -->
                    <?php for ($v = 0; $v <= $maks; $v += 3): ?>
                        <line x1="<?= $mKiri ?>" y1="<?= round($py($v), 1) ?>" x2="<?= $W - $mKanan ?>" y2="<?= round($py($v), 1) ?>" stroke="#e5e5e5" stroke-width="1"/>
                        <text x="<?= $mKiri - 8 ?>" y="<?= round($py($v) + 4, 1) ?>" text-anchor="end" font-size="11" fill="#444"><?= $v ?></text>
                    <?php endfor; ?>

                    <!-- Sumbu -->
                    <line x1="<?= $mKiri ?>" y1="<?= round($py(0), 1) ?>" x2="<?= $W - $mKanan ?>" y2="<?= round($py(0), 1) ?>" stroke="#222" stroke-width="1"/>
                    <line x1="<?= $mKiri ?>" y1="<?= $mAtas ?>" x2="<?= $mKiri ?>" y2="<?= round($py(0), 1) ?>" stroke="#222" stroke-width="1"/>

                    <!-- Label sumbu X -->
                    <?php foreach ($labels as $i => $teks): ?>
                        <line x1="<?= round($px($i), 1) ?>" y1="<?= round($py(0), 1) ?>" x2="<?= round($px($i), 1) ?>" y2="<?= round($py(0) + 5, 1) ?>" stroke="#222"/>
                        <text x="<?= round($px($i), 1) ?>" y="<?= round($py(0) + 20, 1) ?>" text-anchor="middle" font-size="11" fill="#444"><?= htmlspecialchars($teks) ?></text>
                    <?php endforeach; ?>

                    <!-- Garis data -->
                    <polyline points="<?= implode(' ', $titikGaris) ?>" fill="none" stroke="#7ea3b5" stroke-width="4" stroke-linejoin="round" stroke-linecap="round"/>

                    <!-- Titik data (arahkan kursor untuk melihat angka) -->
                    <?php foreach ($values as $i => $v): ?>
                        <circle cx="<?= round($px($i), 1) ?>" cy="<?= round($py($v), 1) ?>" r="5" fill="#7ea3b5">
                            <title><?= htmlspecialchars($labels[$i]) ?>: <?= (int) $v ?> pengangkutan</title>
                        </circle>
                    <?php endforeach; ?>
                </svg>
            </section>
        </main>
    </div>
</div>

</body>
</html>
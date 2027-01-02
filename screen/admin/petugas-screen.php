<?php
require __DIR__ . '/../../includes/bootstrap.php';
require __DIR__ . '/../../routes/proses_tambah_petugas.php';


$adminActive = 'petugas';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola Petugas - reClaim</title>
    <link href="<?= htmlspecialchars(asset('src/output.css')) ?>" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
</head>
<body class="min-h-screen bg-[#f1f1f1] text-sm text-neutral-900">
    <div id="gelap" class="fixed inset-0 z-30 hidden bg-black/40"></div>

    <div class="flex min-h-screen">
        <div id="samping" class="max-md:fixed max-md:inset-y-0 max-md:left-0 max-md:z-40 max-md:overflow-y-auto max-md:-translate-x-full max-md:invisible">
            <?php include __DIR__ . '/admin-sidebar.php'; ?>
        </div>

        <div class="min-w-0 flex-1 font-['Plus_Jakarta_Sans']">
            <header class="flex h-16 items-center gap-3 border-b bg-white px-4 md:h-20 md:px-8">
                <button type="button" id="menu" class="text-xl md:hidden" aria-label="Buka menu">☰</button>
                <h1 class="text-lg font-semibold">CRUD Petugas</h1>
            </header>

            <main class="p-3 md:p-6">
                <?php if ($pesan !== ''): ?>
                    <div class="mb-4 rounded-lg border bg-white p-3 font-semibold"><?= htmlspecialchars($pesan) ?></div>
                <?php endif; ?>

                <section class="rounded-xl bg-white p-4 md:px-7 md:pb-9">
                    <h2 id="judul" class="text-lg font-bold">Tambah Petugas</h2>
                    <p class="mb-6 text-xs">Isi data petugas yang siap mengangkut barang</p>

                    <form id="form" method="post" class="grid gap-4 lg:grid-cols-[1fr_1fr_auto] lg:items-end lg:gap-8">
                        <input type="hidden" name="csrf" value="<?= htmlspecialchars($_SESSION['csrf']) ?>">
                        <input type="hidden" name="aksi" value="simpan">
                        <input type="hidden" name="id" id="idPetugas" value="">
                        <label class="text-xs font-semibold">Nama Petugas
                            <span class="relative mt-1 block">
                                <svg viewBox="0 0 24 24" fill="currentColor" class="absolute left-5 top-1/2 h-5 w-5 -translate-y-1/2"><circle cx="12" cy="7" r="5"/><path d="M2 22c0-5 4.5-8 10-8s10 3 10 8z"/></svg>
                                <input id="nama" name="nama" required placeholder="Nama petugas" class="h-12 w-full rounded-lg bg-neutral-100 pl-14 pr-4 text-sm font-normal">
                            </span>
                        </label>
                        <label class="text-xs font-semibold">Nomor Telepon
                            <span class="relative mt-1 block">
                                <svg viewBox="0 0 24 24" fill="currentColor" class="absolute left-5 top-1/2 h-5 w-5 -translate-y-1/2"><path d="M6.6 10.8a15 15 0 0 0 6.6 6.6l2.2-2.2c.3-.3.7-.4 1-.2 1.1.4 2.3.6 3.6.6.6 0 1 .4 1 1V20c0 .6-.4 1-1 1A17 17 0 0 1 3 4c0-.6.4-1 1-1h3.5c.6 0 1 .4 1 1 0 1.3.2 2.5.6 3.6.1.3 0 .7-.2 1z"/></svg>
                                <input id="telepon" name="telepon" type="tel" required pattern="[0-9]{9,14}" title="Isi 9 sampai 14 angka" placeholder="Nomor telepon" class="h-12 w-full rounded-lg bg-neutral-100 pl-14 pr-4 text-sm font-normal">
                            </span>
                        </label>
                        <button class="h-12 rounded-lg bg-[#27757f] px-4 text-base font-medium text-white">Simpan Petugas</button>
                    </form>

                    <form id="formHapus" method="post" class="hidden">
                        <input type="hidden" name="csrf" value="<?= htmlspecialchars($_SESSION['csrf']) ?>">
                        <input type="hidden" name="aksi" value="hapus">
                        <input type="hidden" name="id" id="idHapus">
                    </form>
                </section>

                <div class="my-5 flex flex-wrap items-center justify-between gap-3">
                    <input id="cari" type="search" placeholder="Cari nama atau nomor telepon" class="h-12 w-full rounded-lg bg-white px-4 sm:w-96">
                    <div class="flex items-center gap-3 rounded-lg border bg-white px-3 py-1 text-xs font-semibold">
                        <span id="info"></span>
                        <button id="sebelum" class="text-xl text-[#27757f] disabled:opacity-30">‹</button>
                        <button id="sesudah" class="text-xl text-[#27757f] disabled:opacity-30">›</button>
                    </div>
                </div>

                <div class="rounded-lg border bg-white">
                    <table class="w-full text-center max-md:block max-md:text-left">
                        <thead class="bg-neutral-100 max-md:hidden">
                            <tr>
                                <th class="p-3">No</th>
                                <th class="p-3">Nama Petugas</th>
                                <th class="p-3">No Telepon</th>
                                <th class="p-3">Status</th>
                                <th class="p-3">Aksi</th>
                            </tr>
                        </thead>
                        <tbody id="isiTabel" class="max-md:block"></tbody>
                    </table>
                </div>
            </main>
        </div>
    </div>

<script>
// Mengambil data petugas dari database melalui PHP
let petugas = <?= json_encode(
    $dataPetugas,
    JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT
) ?>;

let halaman = 1;
let idEdit = null;
const perHalaman = 6;

const form = document.getElementById('form');
const nama = document.getElementById('nama');
const telepon = document.getElementById('telepon');
const cari = document.getElementById('cari');
const judul = document.getElementById('judul');
const isiTabel = document.getElementById('isiTabel');
const info = document.getElementById('info');
const sebelum = document.getElementById('sebelum');
const sesudah = document.getElementById('sesudah');
const samping = document.getElementById('samping');
const gelap = document.getElementById('gelap');

// Supaya teks yang diketik tidak dibaca sebagai kode HTML
function aman(teks) {
    return teks.replaceAll('&', '&amp;').replaceAll('<', '&lt;');
}

function tampilkan() {
    const kata = cari.value.toLowerCase();
    const hasil = petugas.filter(function (p) {
        return p.nama.toLowerCase().includes(kata) || p.telepon.includes(kata);
    });

    const jumlahHalaman = Math.max(1, Math.ceil(hasil.length / perHalaman));
    if (halaman > jumlahHalaman) {
        halaman = jumlahHalaman;
    }

    const awal = (halaman - 1) * perHalaman;
    const daftar = hasil.slice(awal, awal + perHalaman);
    const kolom = 'px-3 py-2 max-md:block';
    let baris = '';

    daftar.forEach(function (p, i) {
        let status = '<span class="rounded-full bg-green-100 px-3 py-1 text-xs font-semibold text-green-700">Tersedia</span>';
        if (p.bertugas) {
            status = '<span class="rounded-full bg-orange-100 px-3 py-1 text-xs font-semibold text-orange-700">Sedang bertugas</span>';
        }

        baris += `
            <tr class="even:bg-neutral-100 max-md:block max-md:border-b max-md:py-2">
                <td class="${kolom} max-md:hidden">${awal + i + 1}</td>
                <td class="${kolom} font-medium">${aman(p.nama)}</td>
                <td class="${kolom}">${aman(p.telepon)}</td>
                <td class="${kolom}">${status}</td>
                <td class="${kolom}">
                    <details name="aksi" class="relative inline-block text-xs text-white">
                        <summary class="w-24 cursor-pointer list-none rounded-md bg-[#27757f] py-2 text-center">Aksi ▾</summary>
                        <div class="absolute right-0 z-10 w-24 space-y-1 rounded-md bg-white p-1 shadow-lg max-md:left-0">
                            <button onclick="ubah(${p.id})" class="w-full rounded bg-green-600 py-1.5">✓ Edit</button>
                            <button onclick="hapus(${p.id})" class="w-full rounded bg-red-600 py-1.5">🗑 Hapus</button>
                        </div>
                    </details>
                </td>
            </tr>`;
    });

    if (daftar.length === 0) {
        baris = '<tr class="max-md:block"><td colspan="5" class="p-6 max-md:block">Petugas tidak ditemukan.</td></tr>';
    }

    isiTabel.innerHTML = baris;
    info.textContent = `${daftar.length ? awal + 1 : 0} - ${awal + daftar.length} dari ${hasil.length} petugas`;
    sebelum.disabled = halaman === 1;
    sesudah.disabled = halaman === jumlahHalaman;
}

function kosongkanForm() {
    idEdit = null;
    document.getElementById('idPetugas').value = '';
    form.reset();
    judul.textContent = 'Tambah Petugas';
}

function ubah(id) {
    const p = petugas.find(function (item) {
        return item.id === id;
    });

    if (!p) return;

    idEdit = id;
    document.getElementById('idPetugas').value = id;

    nama.value = p.nama;
    telepon.value = p.telepon;

    judul.textContent = 'Edit Petugas';
    nama.focus();
}

function hapus(id) {
    if (!confirm('Hapus petugas ini?')) return;

    document.getElementById('idHapus').value = id;

    document.getElementById('formHapus').submit();
}

cari.oninput = function () { halaman = 1; tampilkan(); };
sebelum.onclick = function () { halaman--; tampilkan(); };
sesudah.onclick = function () { halaman++; tampilkan(); };

// Menu di HP
function aturMenu(buka) {
    samping.classList.toggle('max-md:-translate-x-full', !buka);
    samping.classList.toggle('max-md:invisible', !buka);
    gelap.classList.toggle('hidden', !buka);
}
document.getElementById('menu').onclick = function () { aturMenu(true); };
gelap.onclick = function () { aturMenu(false); };

tampilkan();
</script>
</body>
</html>
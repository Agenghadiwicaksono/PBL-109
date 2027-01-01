<?php
require __DIR__ . '/../../includes/bootstrap.php';
$adminActive = 'pengangkutan';

$requestTemplate = [
    'photo' => 'KTP.png',
    'name' => 'Meja - Furniture',
    'owner_name' => 'Mas Ganteng',
    'owner_phone' => '(08342198860)',
    'owner' => 'Mas Ganteng (08342198860)',
    'recipient_name' => 'Mba Cantik',
    'recipient_phone' => '(08342198860)',
    'recipient' => 'Mba Cantik (08342198860)',
    'route' => 'TA 12 - London',
    'date' => '27 January 2008',
    'pickup' => 'Senin, 27 January 2008, 12.00 WIB',
];
$requests = [];
for ($i = 1; $i <= 12; $i++) {
    $requests[] = ['no' => $i] + $requestTemplate;
}

$helpers = [
    ['id' => 1, 'name' => 'Budi Santoso', 'phone' => '0812 6077 1234', 'initials' => 'BS', 'ready' => true],
    ['id' => 2, 'name' => 'Siti Aminah', 'phone' => '0813 2211 8899', 'initials' => 'SA', 'ready' => false],
    ['id' => 3, 'name' => 'Andi Pratama', 'phone' => '0857 1122 3344', 'initials' => 'AP', 'ready' => true],
];

$first = $requests[0];
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Request Pengangkutan - reClaim</title>
    <link href="<?= htmlspecialchars(asset('src/output.css')) ?>" rel="stylesheet">
</head>
<body class="min-h-screen bg-[#f2f2f2] text-slate-900">
<div class="flex min-h-screen">
    <?php include __DIR__ . '/admin-sidebar.php'; ?>

    <main class="min-w-0 flex-1 px-5 py-8 sm:px-10 sm:py-10">
        <h1 class="text-2xl font-semibold tracking-tight text-slate-900">Request Pengangkutan</h1>

        <div class="mt-9 flex justify-end">
            <div class="inline-flex items-center gap-2 rounded-lg border border-slate-400/70 bg-white px-4 py-2 text-sm text-slate-900">
                <span>1 - <?= count($requests) ?> dari 50 laporan</span>
                <button type="button" aria-label="Halaman sebelumnya"
                        class="flex h-7 w-7 items-center justify-center rounded-md text-[#b03a3a] transition hover:bg-rose-50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#075d65]">
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7"/></svg>
                </button>
                <button type="button" aria-label="Halaman berikutnya"
                        class="flex h-7 w-7 items-center justify-center rounded-md text-[#b03a3a] transition hover:bg-rose-50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#075d65]">
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/></svg>
                </button>
            </div>
        </div>

        <div class="mt-5 overflow-hidden rounded-xl border border-slate-300 bg-white shadow-sm">
            <div class="overflow-x-auto">
                <table class="w-full min-w-[1080px] text-left text-sm text-slate-900">
                    <thead class="border-b border-slate-200 bg-[#f7f7f7]">
                        <tr>
                            <th scope="col" class="px-5 py-4 text-center font-semibold">No</th>
                            <th scope="col" class="px-4 py-4 font-semibold">Foto Barang</th>
                            <th scope="col" class="px-4 py-4 font-semibold">Nama Barang</th>
                            <th scope="col" class="px-4 py-4 text-center font-semibold">Pemberi</th>
                            <th scope="col" class="px-4 py-4 text-center font-semibold">Penerima</th>
                            <th scope="col" class="px-4 py-4 font-semibold">Asal - Tujuan</th>
                            <th scope="col" class="px-4 py-4 font-semibold">Tanggal Pengambilan</th>
                            <th scope="col" class="px-4 py-4 text-center font-semibold">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($requests as $req): ?>
                            <tr class="<?= $req['no'] % 2 === 0 ? 'bg-[#f5f5f5]' : 'bg-white' ?>">
                                <td class="px-5 py-5 text-center"><?= (int) $req['no'] ?></td>
                                <td class="px-4 py-5">
                                    <a href="#" class="font-medium text-blue-600 underline hover:text-blue-800"><?= htmlspecialchars($req['photo']) ?></a>
                                </td>
                                <td class="whitespace-nowrap px-4 py-5"><?= htmlspecialchars($req['name']) ?></td>
                                <td class="px-4 py-5 text-center leading-tight">
                                    <span class="block"><?= htmlspecialchars($req['owner_name']) ?></span>
                                    <span class="block"><?= htmlspecialchars($req['owner_phone']) ?></span>
                                </td>
                                <td class="px-4 py-5 text-center leading-tight">
                                    <span class="block"><?= htmlspecialchars($req['recipient_name']) ?></span>
                                    <span class="block"><?= htmlspecialchars($req['recipient_phone']) ?></span>
                                </td>
                                <td class="whitespace-nowrap px-4 py-5"><?= htmlspecialchars($req['route']) ?></td>
                                <td class="whitespace-nowrap px-4 py-5"><?= htmlspecialchars($req['date']) ?></td>
                                <td class="px-4 py-5 text-center">
                                    <button type="button"
                                            class="js-pick-helper min-h-10 rounded-lg bg-[#2f6f78] px-4 py-2 text-sm font-bold text-white transition hover:bg-[#075d65] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#075d65] focus-visible:ring-offset-2"
                                            data-name="<?= htmlspecialchars($req['name']) ?>"
                                            data-route="<?= htmlspecialchars($req['route']) ?>"
                                            data-pickup="<?= htmlspecialchars($req['pickup']) ?>"
                                            data-owner="<?= htmlspecialchars($req['owner']) ?>"
                                            data-recipient="<?= htmlspecialchars($req['recipient']) ?>">
                                        Pilih Petugas
                                    </button>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </main>
</div>

<div id="helper-modal" class="fixed inset-0 z-50 hidden">
    <div class="absolute inset-0 bg-slate-900/45" data-modal-backdrop></div>
    <div class="relative flex min-h-full items-center justify-center p-4">
        <div role="dialog" aria-modal="true" aria-labelledby="helper-modal-title"
             class="relative flex max-h-[92vh] w-full max-w-2xl flex-col overflow-hidden rounded-2xl bg-white shadow-2xl">
            <div class="flex items-start justify-between gap-4 px-6 pt-6 sm:px-8">
                <div>
                    <h2 id="helper-modal-title" class="text-lg font-bold text-slate-900">Pilih Petugas</h2>
                    <p class="mt-2 text-sm text-slate-500">Pilih orang yang akan membantu mengangkat barang ini.</p>
                </div>
                <button type="button" data-modal-close aria-label="Tutup popup"
                        class="-mr-2 -mt-2 flex h-11 w-11 shrink-0 items-center justify-center rounded-full text-slate-500 transition hover:bg-slate-100 hover:text-slate-700 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#075d65]">
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>

            <form id="assign-form" class="flex min-h-0 flex-1 flex-col" novalidate>
                <div class="min-h-0 flex-1 overflow-y-auto px-6 pb-5 pt-5 sm:px-8">
                    <div class="flex flex-col gap-4 rounded-xl bg-slate-200/80 p-4 sm:flex-row sm:p-5">
                        <div class="flex h-24 w-full shrink-0 flex-col items-center justify-center rounded-lg bg-white text-xs font-medium text-slate-400 shadow-sm sm:w-28">
                            <svg class="mb-1 h-6 w-6" fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                            <span class="text-center leading-tight">Foto<br>barang</span>
                        </div>
                        <div class="min-w-0 text-sm text-slate-700">
                            <p class="text-base font-bold text-slate-900" data-summary="name"><?= htmlspecialchars($first['name']) ?></p>
                            <p class="mt-2"><span class="text-slate-500">Asal - Tujuan:</span> <span class="font-medium text-slate-800" data-summary="route"><?= htmlspecialchars($first['route']) ?></span></p>
                            <p class="mt-1"><span class="text-slate-500">Pengambilan:</span> <span class="font-medium text-slate-800" data-summary="pickup"><?= htmlspecialchars($first['pickup']) ?></span></p>
                            <p class="mt-1"><span class="text-slate-500">Pemilik Barang:</span> <span class="font-medium text-slate-800" data-summary="owner"><?= htmlspecialchars($first['owner']) ?></span></p>
                            <p class="mt-1"><span class="text-slate-500">Penerima Barang:</span> <span class="font-medium text-slate-800" data-summary="recipient"><?= htmlspecialchars($first['recipient']) ?></span></p>
                        </div>
                    </div>

                    <label for="helper-search" class="mt-6 block text-sm font-semibold text-slate-800">Petugas pengangkut</label>
                    <div class="relative mt-2">
                        <svg class="pointer-events-none absolute left-4 top-1/2 h-5 w-5 -translate-y-1/2 text-slate-400" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-4.35-4.35M17 10.5a6.5 6.5 0 11-13 0 6.5 6.5 0 0113 0z"/></svg>
                        <input id="helper-search" type="search" placeholder="Cari nama atau nomor HP" autocomplete="off"
                               class="h-12 w-full rounded-xl border border-slate-200 bg-slate-50 pl-12 pr-4 text-sm text-slate-900 outline-none placeholder:text-slate-400 focus:border-[#075d65] focus:ring-2 focus:ring-[#075d65]/20">
                    </div>

                    <div id="helper-list" class="mt-3 space-y-2">
                        <?php foreach ($helpers as $i => $helper): ?>
                            <label data-helper-row
                                   data-name="<?= htmlspecialchars(strtolower($helper['name'])) ?>"
                                   data-phone="<?= htmlspecialchars(strtolower($helper['phone'])) ?>"
                                   class="helper-option flex cursor-pointer items-center gap-4 rounded-xl border-2 border-transparent px-3 py-3 transition hover:bg-slate-50 <?= $i === 0 ? 'border-[#075d65] bg-[#fef3ef]' : '' ?>">
                                <input type="radio" name="helper_id" value="<?= (int) $helper['id'] ?>" <?= $i === 0 ? 'checked' : '' ?>
                                       class="h-5 w-5 shrink-0 accent-[#075d65] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#075d65] focus-visible:ring-offset-2">
                                <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-full bg-slate-300 text-sm font-semibold text-slate-700"><?= htmlspecialchars($helper['initials']) ?></span>
                                <span class="min-w-0">
                                    <span class="block truncate text-sm font-semibold text-slate-900"><?= htmlspecialchars($helper['name']) ?></span>
                                    <span class="block text-sm text-slate-500"><?= htmlspecialchars($helper['phone']) ?></span>
                                </span>
                                <?php if ($helper['ready']): ?>
                                    <span class="ml-auto shrink-0 rounded-full bg-emerald-50 px-3 py-1 text-xs font-semibold text-emerald-700">Tersedia</span>
                                <?php else: ?>
                                    <span class="ml-auto shrink-0 rounded-full bg-amber-100 px-3 py-1 text-xs font-semibold text-amber-800">Sedang bertugas</span>
                                <?php endif; ?>
                            </label>
                        <?php endforeach; ?>
                    </div>
                    <p id="helper-empty" class="hidden rounded-xl bg-slate-50 px-4 py-4 text-sm text-slate-500">Petugas tidak ditemukan.</p>

                    <button type="button" id="manual-toggle"
                            class="mt-3 inline-flex min-h-11 items-center text-sm font-medium text-[#075d65] hover:underline focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#075d65] focus-visible:ring-offset-2">
                        + Petugas tidak ada di daftar? Isi manual
                    </button>
                    <div id="manual-panel" class="mt-2 hidden grid grid-cols-1 gap-3 sm:grid-cols-2">
                        <label class="block text-sm font-semibold text-slate-700">
                            Nama petugas
                            <input type="text" name="manual_name" maxlength="30" placeholder="Nama petugas"
                                   class="mt-2 h-12 w-full rounded-xl border border-slate-200 bg-slate-50 px-4 text-sm font-normal text-slate-900 outline-none placeholder:text-slate-400 focus:border-[#075d65] focus:ring-2 focus:ring-[#075d65]/20">
                        </label>
                        <label class="block text-sm font-semibold text-slate-700">
                            Nomor HP
                            <input type="tel" name="manual_phone" maxlength="20" placeholder="08xx xxxx xxxx"
                                   class="mt-2 h-12 w-full rounded-xl border border-slate-200 bg-slate-50 px-4 text-sm font-normal text-slate-900 outline-none placeholder:text-slate-400 focus:border-[#075d65] focus:ring-2 focus:ring-[#075d65]/20">
                        </label>
                    </div>
                </div>

                <div class="flex items-center justify-end gap-3 border-t border-slate-200 px-6 py-5 sm:px-8">
                    <button type="button" data-modal-close
                            class="min-h-12 rounded-xl border border-slate-300 bg-white px-6 text-sm font-semibold text-slate-700 transition hover:bg-slate-50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#075d65] focus-visible:ring-offset-2">
                        Batal
                    </button>
                    <button type="submit"
                            class="min-h-12 rounded-xl bg-[#075d65] px-6 text-sm font-bold text-white transition hover:bg-[#0b7b83] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#075d65] focus-visible:ring-offset-2">
                        Tugaskan
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
(() => {
    const modal = document.getElementById('helper-modal');
    const search = document.getElementById('helper-search');
    const helperRows = Array.from(document.querySelectorAll('[data-helper-row]'));
    const helperEmpty = document.getElementById('helper-empty');
    const manualToggle = document.getElementById('manual-toggle');
    const manualPanel = document.getElementById('manual-panel');
    const manualInputs = manualPanel.querySelectorAll('input');
    const form = document.getElementById('assign-form');
    let lastTrigger = null;

    const closeModal = () => {
        modal.classList.add('hidden');
        document.body.classList.remove('overflow-hidden');
        if (lastTrigger) lastTrigger.focus();
    };

    const setSelected = (selectedRow) => {
        helperRows.forEach((row) => {
            const checked = row === selectedRow;
            row.classList.toggle('border-[#075d65]', checked);
            row.classList.toggle('bg-[#fef3ef]', checked);
            row.classList.toggle('border-transparent', !checked);
        });
    };

    const openModal = (trigger) => {
        lastTrigger = trigger;
        ['name', 'route', 'pickup', 'owner', 'recipient'].forEach((key) => {
            const target = modal.querySelector(`[data-summary="${key}"]`);
            if (target) target.textContent = trigger.dataset[key] || '';
        });
        search.value = '';
        helperRows.forEach((row) => { row.classList.remove('hidden'); });
        helperEmpty.classList.add('hidden');
        manualPanel.classList.add('hidden');
        manualToggle.setAttribute('aria-expanded', 'false');
        modal.classList.remove('hidden');
        document.body.classList.add('overflow-hidden');
        search.focus();
    };

    document.querySelectorAll('.js-pick-helper').forEach((button) => {
        button.addEventListener('click', () => openModal(button));
    });

    modal.querySelectorAll('[data-modal-close], [data-modal-backdrop]').forEach((el) => {
        el.addEventListener('click', closeModal);
    });

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && !modal.classList.contains('hidden')) closeModal();
    });

    search.addEventListener('input', () => {
        const query = search.value.trim().toLowerCase();
        let visible = 0;
        helperRows.forEach((row) => {
            const match = row.dataset.name.includes(query) || row.dataset.phone.includes(query);
            row.classList.toggle('hidden', !match);
            if (match) visible += 1;
        });
        helperEmpty.classList.toggle('hidden', visible > 0);
    });

    helperRows.forEach((row) => {
        const radio = row.querySelector('input[type="radio"]');
        radio.addEventListener('change', () => {
            setSelected(row);
            manualInputs.forEach((input) => { input.value = ''; });
        });
    });

    manualToggle.addEventListener('click', () => {
        const willShow = manualPanel.classList.contains('hidden');
        manualPanel.classList.toggle('hidden', !willShow);
        manualToggle.setAttribute('aria-expanded', String(willShow));
        if (willShow) manualInputs[0].focus();
    });

    manualInputs.forEach((input) => {
        input.addEventListener('input', () => {
            const hasValue = Array.from(manualInputs).some((el) => el.value.trim() !== '');
            if (hasValue) {
                helperRows.forEach((row) => {
                    const radio = row.querySelector('input[type="radio"]');
                    radio.checked = false;
                    row.classList.remove('border-[#075d65]', 'bg-[#fef3ef]');
                    row.classList.add('border-transparent');
                });
            }
        });
    });

    form.addEventListener('submit', (event) => {
        event.preventDefault();
        closeModal();
    });
})();
</script>
</body>
</html>

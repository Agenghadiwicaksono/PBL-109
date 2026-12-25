<?php
/**
 * Partial form barang.
 * Variabel: $categories, $conditions, $form, $formError, $submitLabel, $editingPictures, $cancelUrl
 */
$form = $form ?? [];
$value = static fn (string $key): string => (string) ($form[$key] ?? '');
$formError = $formError ?? '';
$formAction = $formAction ?? null;
$submitLabel = $submitLabel ?? 'Bagikan';
$editingPictures = $editingPictures ?? [];
$cancelUrl = $cancelUrl ?? null;
?>
<?php if ($formError !== ''): ?>
    <p role="alert" class="mt-6 rounded-xl bg-red-50 px-4 py-3 text-sm text-red-700"><?= htmlspecialchars($formError) ?></p>
<?php endif; ?>

<form method="post" enctype="multipart/form-data" class="mt-6 space-y-4 rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
    <?php if ($formAction !== null): ?>
        <input type="hidden" name="action" value="<?= htmlspecialchars($formAction) ?>">
    <?php endif; ?>
    <label class="block text-sm font-semibold">
        Nama barang
        <input name="name" required maxlength="100" value="<?= htmlspecialchars($value('name')) ?>"
               class="mt-2 w-full rounded-xl bg-slate-100 px-4 py-3 text-sm outline-none focus:ring-2 focus:ring-[#0b7b83]">
    </label>
    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
        <label class="block text-sm font-semibold">
            Kategori
            <select name="category_id" required class="mt-2 w-full rounded-xl bg-slate-100 px-4 py-3 text-sm outline-none focus:ring-2 focus:ring-[#0b7b83]">
                <option value="">Pilih kategori</option>
                <?php foreach ($categories as $cat): ?>
                    <option value="<?= (int) $cat['id'] ?>" <?= (int) $cat['id'] === (int) $value('category_id') ? 'selected' : '' ?>>
                        <?= htmlspecialchars($cat['name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </label>
        <label class="block text-sm font-semibold">
            Kondisi barang
            <select name="item_condition" required class="mt-2 w-full rounded-xl bg-slate-100 px-4 py-3 text-sm outline-none focus:ring-2 focus:ring-[#0b7b83]">
                <option value="">Pilih kondisi</option>
                <?php foreach ($conditions as $item): ?>
                    <option value="<?= htmlspecialchars($item) ?>" <?= $item === $value('item_condition') ? 'selected' : '' ?>>
                        <?= htmlspecialchars($item) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </label>
    </div>
    <label class="block text-sm font-semibold">
        Lokasi
        <input name="location" required value="<?= htmlspecialchars($value('location')) ?>"
               class="mt-2 w-full rounded-xl bg-slate-100 px-4 py-3 text-sm outline-none focus:ring-2 focus:ring-[#0b7b83]">
    </label>
    <label class="block text-sm font-semibold">
        Deskripsi
        <textarea name="description" rows="4" required
                  class="mt-2 w-full rounded-xl bg-slate-100 px-4 py-3 text-sm outline-none focus:ring-2 focus:ring-[#0b7b83]"><?= htmlspecialchars($value('description')) ?></textarea>
    </label>
    <fieldset>
        <legend class="text-sm font-semibold">Dimensi &amp; berat <span class="font-normal text-slate-500">(opsional)</span></legend>
        <div class="mt-2 grid grid-cols-2 gap-3 sm:grid-cols-4">
            <label class="block text-xs font-semibold text-slate-600">
                Lebar (cm)
                <input type="number" name="width" min="0.01" step="any" inputmode="decimal" value="<?= htmlspecialchars($value('width')) ?>"
                       class="mt-1 w-full rounded-xl bg-slate-100 px-4 py-3 text-sm font-normal text-slate-900 outline-none focus:ring-2 focus:ring-[#0b7b83]">
            </label>
            <label class="block text-xs font-semibold text-slate-600">
                Tinggi (cm)
                <input type="number" name="height" min="0.01" step="any" inputmode="decimal" value="<?= htmlspecialchars($value('height')) ?>"
                       class="mt-1 w-full rounded-xl bg-slate-100 px-4 py-3 text-sm font-normal text-slate-900 outline-none focus:ring-2 focus:ring-[#0b7b83]">
            </label>
            <label class="block text-xs font-semibold text-slate-600">
                Panjang (cm)
                <input type="number" name="length" min="0.01" step="any" inputmode="decimal" value="<?= htmlspecialchars($value('length')) ?>"
                       class="mt-1 w-full rounded-xl bg-slate-100 px-4 py-3 text-sm font-normal text-slate-900 outline-none focus:ring-2 focus:ring-[#0b7b83]">
            </label>
            <label class="block text-xs font-semibold text-slate-600">
                Berat (kg)
                <input type="number" name="weight" min="0.01" step="any" inputmode="decimal" value="<?= htmlspecialchars($value('weight')) ?>"
                       class="mt-1 w-full rounded-xl bg-slate-100 px-4 py-3 text-sm font-normal text-slate-900 outline-none focus:ring-2 focus:ring-[#0b7b83]">
            </label>
        </div>
    </fieldset>
    <label class="block text-sm font-semibold">
        <?= $editingPictures !== [] ? 'Tambah foto' : 'Foto' ?> <span class="font-normal text-slate-500">(opsional, maks 4 foto, 2 MB per foto)</span>
        <?php if ($editingPictures !== []): ?>
            <div class="mt-2 flex flex-wrap gap-2">
                <?php foreach ($editingPictures as $pic): ?>
                    <img src="<?= htmlspecialchars(item_image($pic)) ?>" alt="Foto saat ini"
                         class="h-24 w-24 rounded-xl bg-slate-100 object-cover">
                <?php endforeach; ?>
            </div>
            <p class="mt-1 text-xs font-normal text-slate-500">
                <?= count($editingPictures) >= MAX_ITEM_PHOTOS
                    ? 'Jumlah foto sudah maksimal (' . MAX_ITEM_PHOTOS . ').'
                    : 'Sisa slot foto: ' . (MAX_ITEM_PHOTOS - count($editingPictures)) . '. Foto baru akan ditambahkan ke foto yang sudah ada.' ?>
            </p>
        <?php endif; ?>
        <input type="file" name="photo[]" multiple accept="image/jpeg,image/png,image/webp"
               class="mt-2 w-full rounded-xl bg-slate-100 px-4 py-3 text-sm outline-none file:mr-3 file:rounded-lg file:border-0 file:bg-[#075d65] file:px-3 file:py-1.5 file:text-xs file:font-semibold file:text-white focus:ring-2 focus:ring-[#0b7b83]">
    </label>
    <div class="flex gap-3">
        <button type="submit" class="w-full rounded-xl bg-[#075d65] py-3 text-sm font-bold text-white hover:bg-[#0b7b83]">
            <?= htmlspecialchars($submitLabel) ?>
        </button>
        <?php if ($cancelUrl !== null): ?>
            <a href="<?= htmlspecialchars($cancelUrl) ?>"
               class="flex w-full items-center justify-center rounded-xl bg-slate-200 py-3 text-sm font-bold text-slate-700 hover:bg-slate-300">
                Batal
            </a>
        <?php endif; ?>
    </div>
</form>

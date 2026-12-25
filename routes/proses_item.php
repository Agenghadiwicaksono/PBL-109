<?php

/** Status transaksi yang dianggap klaim aktif. */
const ACTIVE_CLAIM_STATUSES = ['pending', 'approved', 'scheduled', 'picked_up', 'proof_submitted', 'proof_revision'];

/** Validasi input barang. Return [error, data]. */
function item_input(array $input): array
{
    $name        = trim((string) ($input['name'] ?? ''));
    $categoryId  = (int) ($input['category_id'] ?? 0);
    $condition   = trim((string) ($input['item_condition'] ?? ''));
    $location    = trim((string) ($input['location'] ?? ''));
    $description = trim((string) ($input['description'] ?? ''));

    if ($name === '' || $condition === '' || $location === '' || $description === '') {
        return ['Semua kolom wajib diisi.', []];
    }
    if (mb_strlen($name) > 100) {
        return ['Nama barang maksimal 100 karakter.', []];
    }
    if (mb_strlen($condition) > 30) {
        return ['Kondisi barang maksimal 30 karakter.', []];
    }

    $dimensions = [];
    foreach (['width' => 'Lebar', 'height' => 'Tinggi', 'length' => 'Panjang', 'weight' => 'Berat'] as $field => $label) {
        $raw = trim((string) ($input[$field] ?? ''));
        if ($raw === '') {
            $dimensions[$field] = null;
        } elseif (!is_numeric($raw) || (float) $raw <= 0) {
            return [$label . ' harus berupa angka lebih dari 0.', []];
        } else {
            $dimensions[$field] = (float) $raw;
        }
    }

    return ['', [
        'name'           => $name,
        'category_id'    => $categoryId,
        'item_condition' => $condition,
        'location'       => $location,
        'description'    => $description,
        'width'          => $dimensions['width'],
        'height'         => $dimensions['height'],
        'length'         => $dimensions['length'],
        'weight'         => $dimensions['weight'],
    ]];
}

/** Validasi foto opsional. Return [error, ekstensi|null]. */
function item_photo_ext(?array $photo): array
{
    if ($photo === null || ($photo['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        return ['', null];
    }
    if ($photo['error'] !== UPLOAD_ERR_OK) {
        return ['Gagal mengunggah foto, coba lagi.', null];
    }
    if ($photo['size'] > 2 * 1024 * 1024) {
        return ['Ukuran foto maksimal 2 MB.', null];
    }

    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($photo['tmp_name']);
    $ext = match ($mime) {
        'image/jpeg' => 'jpg',
        'image/png'  => 'png',
        'image/webp' => 'webp',
        default      => null,
    };
    if ($ext === null) {
        return ['Format foto harus JPG, PNG, atau WEBP.', null];
    }

    return ['', $ext];
}

/** Maksimal foto per barang. */
const MAX_ITEM_PHOTOS = 4;

/** Normalisasi upload foto (satu file atau banyak photo[]). Return list file. */
function item_photo_list(?array $upload): array
{
    if ($upload === null || !is_array($upload['name'] ?? null)) {
        return ($upload === null || ($upload['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) ? [] : [$upload];
    }

    $files = [];
    foreach (array_keys($upload['name']) as $i) {
        $file = [
            'name'     => $upload['name'][$i],
            'type'     => $upload['type'][$i] ?? '',
            'tmp_name' => $upload['tmp_name'][$i] ?? '',
            'error'    => $upload['error'][$i] ?? UPLOAD_ERR_NO_FILE,
            'size'     => $upload['size'][$i] ?? 0,
        ];
        if ($file['error'] !== UPLOAD_ERR_NO_FILE) {
            $files[] = $file;
        }
    }

    return $files;
}

/** Validasi daftar foto. Return [error, list ['file'=>array,'ext'=>string]]. */
function item_photos_ext(array $files, int $maxCount): array
{
    if ($files === []) {
        return ['', []];
    }

    $allowed = max(0, $maxCount);
    if (count($files) > $allowed) {
        if ($allowed === 0) {
            return ['Jumlah foto sudah maksimal (' . MAX_ITEM_PHOTOS . ').', []];
        }
        if ($allowed < MAX_ITEM_PHOTOS) {
            return ['Hanya ' . $allowed . ' foto tambahan yang diperbolehkan (maksimal ' . MAX_ITEM_PHOTOS . ' foto per barang).', []];
        }

        return ['Maksimal ' . MAX_ITEM_PHOTOS . ' foto per barang.', []];
    }

    $photos = [];
    foreach ($files as $file) {
        [$error, $ext] = item_photo_ext($file);
        if ($error !== '') {
            return [$error, []];
        }
        $photos[] = ['file' => $file, 'ext' => $ext];
    }

    return ['', $photos];
}

/** Simpan file foto ke folder upload. Return path relatif; throw RuntimeException jika gagal. */
function store_item_photo(array $photo, string $ext): string
{
    $dir = dirname(__DIR__) . '/public/uploads/items';
    if (!is_dir($dir) && !mkdir($dir, 0775, true) && !is_dir($dir)) {
        throw new RuntimeException('Gagal membuat folder upload.');
    }

    $filePath = 'public/uploads/items/' . bin2hex(random_bytes(8)) . '.' . $ext;
    if (!move_uploaded_file($photo['tmp_name'], dirname(__DIR__) . '/' . $filePath)) {
        throw new RuntimeException('Gagal memindahkan file upload.');
    }

    return $filePath;
}

/** Hapus file foto barang hanya jika berada di dalam public/uploads/items/. */
function delete_item_photo_file(string $relativePath): void
{
    if ($relativePath === '' || str_contains($relativePath, '..')) {
        return;
    }

    $base = realpath(dirname(__DIR__) . '/public/uploads/items');
    $abs = realpath(dirname(__DIR__) . '/' . ltrim($relativePath, '/\\'));
    if ($base === false || $abs === false || !is_file($abs)) {
        return;
    }

    if (!str_starts_with($abs, rtrim($base, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR)) {
        return;
    }

    @unlink($abs);
}

/** Simpan barang baru ke database. Return '' = sukses. */
function create_item(PDO $db, int $userId, array $input, ?array $photo = null): string
{
    [$error, $data] = item_input($input);
    if ($error !== '') {
        return $error;
    }

    $stmt = $db->prepare('SELECT id FROM category WHERE id = ? LIMIT 1');
    $stmt->execute([$data['category_id']]);
    if ($stmt->fetchColumn() === false) {
        return 'Kategori tidak valid.';
    }

    [$photoError, $photos] = item_photos_ext(item_photo_list($photo), MAX_ITEM_PHOTOS);
    if ($photoError !== '') {
        return $photoError;
    }

    $uploadedAbs = [];

    try {
        $db->beginTransaction();

        $db->prepare(
            'INSERT INTO items (category_id, user_id, name, item_condition, width, height, length, weight, location, description)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
        )->execute([
            $data['category_id'], $userId, $data['name'], $data['item_condition'],
            $data['width'], $data['height'], $data['length'], $data['weight'],
            $data['location'], $data['description'],
        ]);

        $itemId = (int) $db->lastInsertId();

        foreach ($photos as $photoItem) {
            $filePath = store_item_photo($photoItem['file'], $photoItem['ext']);
            $uploadedAbs[] = dirname(__DIR__) . '/' . $filePath;

            $db->prepare('INSERT INTO picture (item_id, path) VALUES (?, ?)')
               ->execute([$itemId, $filePath]);
        }

        $db->commit();
    } catch (RuntimeException $e) {
        if ($db->inTransaction()) {
            $db->rollBack();
        }
        foreach ($uploadedAbs as $abs) {
            if (is_file($abs)) {
                unlink($abs);
            }
        }
        error_log($e->getMessage());
        return 'Gagal mengunggah foto, coba lagi.';
    } catch (Throwable $e) {
        if ($db->inTransaction()) {
            $db->rollBack();
        }
        foreach ($uploadedAbs as $abs) {
            if (is_file($abs)) {
                unlink($abs);
            }
        }
        error_log($e->getMessage());
        return 'Gagal menyimpan barang, coba lagi.';
    }

    return '';
}

/** Cari barang milik user tertentu. */
function find_owned_item(PDO $db, int $itemId, int $userId): ?array
{
    $stmt = $db->prepare(
        'SELECT i.id, i.category_id, i.name, i.item_condition, i.width, i.height, i.length, i.weight,
                i.location, i.description, i.status,
                (SELECT p.path FROM picture p WHERE p.item_id = i.id ORDER BY p.id LIMIT 1) AS picture
         FROM items i
         WHERE i.id = ? AND i.user_id = ? AND i.deleted_at IS NULL LIMIT 1'
    );
    $stmt->execute([$itemId, $userId]);
    $item = $stmt->fetch(PDO::FETCH_ASSOC);

    return $item ?: null;
}

/** True jika barang punya klaim aktif (belum selesai/ditolak/dibatalkan). */
function item_has_active_claim(PDO $db, int $itemId): bool
{
    $placeholders = implode(',', array_fill(0, count(ACTIVE_CLAIM_STATUSES), '?'));
    $stmt = $db->prepare(
        "SELECT COUNT(*) FROM transaction
         WHERE item_id = ? AND deleted_at IS NULL AND status IN ($placeholders)"
    );
    $stmt->execute(array_merge([$itemId], ACTIVE_CLAIM_STATUSES));

    return (int) $stmt->fetchColumn() > 0;
}

/** True jika barang punya riwayat transaksi selesai (completed). */
function item_has_completed_claim(PDO $db, int $itemId): bool
{
    $stmt = $db->prepare(
        "SELECT COUNT(*) FROM transaction
         WHERE item_id = ? AND deleted_at IS NULL AND status = 'completed'"
    );
    $stmt->execute([$itemId]);

    return (int) $stmt->fetchColumn() > 0;
}

/** Update barang milik user. Return '' = sukses. */
function update_item(PDO $db, int $itemId, int $userId, array $input, ?array $photo = null): string
{
    $uploadedAbs = [];

    try {
        $db->beginTransaction();

        $lock = $db->prepare('SELECT id, user_id, status FROM items WHERE id = ? AND deleted_at IS NULL FOR UPDATE');
        $lock->execute([$itemId]);
        $item = $lock->fetch(PDO::FETCH_ASSOC);

        if (!$item || (int) $item['user_id'] !== $userId) {
            $db->rollBack();
            return 'Barang tidak ditemukan.';
        }
        if ($item['status'] !== 'available' || item_has_active_claim($db, $itemId) || item_has_completed_claim($db, $itemId)) {
            $db->rollBack();
            return 'Barang yang sudah diklaim tidak dapat diedit.';
        }

        [$error, $data] = item_input($input);
        if ($error !== '') {
            $db->rollBack();
            return $error;
        }

        $categoryStmt = $db->prepare('SELECT id FROM category WHERE id = ? LIMIT 1');
        $categoryStmt->execute([$data['category_id']]);
        if ($categoryStmt->fetchColumn() === false) {
            $db->rollBack();
            return 'Kategori tidak valid.';
        }

        $picturesStmt = $db->prepare('SELECT COUNT(*) FROM picture WHERE item_id = ?');
        $picturesStmt->execute([$itemId]);
        $remainingSlots = MAX_ITEM_PHOTOS - (int) $picturesStmt->fetchColumn();

        [$photoError, $photos] = item_photos_ext(item_photo_list($photo), $remainingSlots);
        if ($photoError !== '') {
            $db->rollBack();
            return $photoError;
        }

        $update = $db->prepare(
            "UPDATE items
             SET category_id = ?, name = ?, item_condition = ?, width = ?, height = ?, length = ?, weight = ?,
                 location = ?, description = ?
             WHERE id = ? AND user_id = ? AND deleted_at IS NULL AND status = 'available'"
        );
        $update->execute([
            $data['category_id'], $data['name'], $data['item_condition'],
            $data['width'], $data['height'], $data['length'], $data['weight'],
            $data['location'], $data['description'],
            $itemId, $userId,
        ]);

        if ($update->rowCount() === 0) {
            $verify = $db->prepare(
                "SELECT COUNT(*) FROM items WHERE id = ? AND user_id = ? AND deleted_at IS NULL AND status = 'available'"
            );
            $verify->execute([$itemId, $userId]);
            if ((int) $verify->fetchColumn() === 0) {
                $db->rollBack();
                return 'Barang yang sudah diklaim tidak dapat diedit.';
            }
        }

        foreach ($photos as $photoItem) {
            $filePath = store_item_photo($photoItem['file'], $photoItem['ext']);
            $uploadedAbs[] = dirname(__DIR__) . '/' . $filePath;

            $db->prepare('INSERT INTO picture (item_id, path) VALUES (?, ?)')
               ->execute([$itemId, $filePath]);
        }

        $db->commit();
    } catch (RuntimeException $e) {
        if ($db->inTransaction()) {
            $db->rollBack();
        }
        foreach ($uploadedAbs as $abs) {
            if (is_file($abs)) {
                unlink($abs);
            }
        }
        error_log($e->getMessage());
        return 'Gagal mengunggah foto, coba lagi.';
    } catch (Throwable $e) {
        if ($db->inTransaction()) {
            $db->rollBack();
        }
        foreach ($uploadedAbs as $abs) {
            if (is_file($abs)) {
                unlink($abs);
            }
        }
        error_log($e->getMessage());
        return 'Gagal menyimpan perubahan, coba lagi.';
    }

    return '';
}

/** Hapus barang milik user (soft delete + hapus foto terkait). Return '' = sukses. */
function delete_item(PDO $db, int $itemId, int $userId): string
{
    $files = [];

    try {
        $db->beginTransaction();

        $lock = $db->prepare('SELECT id, user_id, status FROM items WHERE id = ? AND deleted_at IS NULL FOR UPDATE');
        $lock->execute([$itemId]);
        $item = $lock->fetch(PDO::FETCH_ASSOC);

        if (!$item || (int) $item['user_id'] !== $userId) {
            $db->rollBack();
            return 'Barang tidak ditemukan.';
        }
        if ($item['status'] !== 'available' || item_has_active_claim($db, $itemId) || item_has_completed_claim($db, $itemId)) {
            $db->rollBack();
            return 'Barang yang sudah diklaim tidak dapat dihapus.';
        }

        $update = $db->prepare(
            "UPDATE items SET deleted_at = NOW()
             WHERE id = ? AND user_id = ? AND deleted_at IS NULL AND status = 'available'"
        );
        $update->execute([$itemId, $userId]);
        if ($update->rowCount() === 0) {
            $db->rollBack();
            return 'Barang yang sudah diklaim tidak dapat dihapus.';
        }

        $pictures = $db->prepare('SELECT path FROM picture WHERE item_id = ?');
        $pictures->execute([$itemId]);
        $files = $pictures->fetchAll(PDO::FETCH_COLUMN);

        $db->prepare('DELETE FROM picture WHERE item_id = ?')->execute([$itemId]);

        $db->commit();
    } catch (Throwable $e) {
        if ($db->inTransaction()) {
            $db->rollBack();
        }
        error_log($e->getMessage());
        return 'Gagal menghapus barang, coba lagi.';
    }

    foreach ($files as $path) {
        delete_item_photo_file((string) $path);
    }

    return '';
}

/** Ambil barang dari database. Filter: user_id, category (slug), q, limit. */
function list_items(PDO $db, array $filters = []): array
{
    $where  = ['i.deleted_at IS NULL'];
    $params = [];

    if (isset($filters['user_id'])) {
        $where[]  = 'i.user_id = ?';
        $params[] = (int) $filters['user_id'];
    } else {
        $where[] = "i.status = 'available'";
    }

    if (($filters['category'] ?? '') !== '') {
        $where[]  = 'LOWER(c.name) = ?';
        $params[] = strtolower((string) $filters['category']);
    }

    if (($filters['q'] ?? '') !== '') {
        $where[]  = 'i.name LIKE ?';
        $params[] = '%' . $filters['q'] . '%';
    }

    $sql = 'SELECT i.id, i.name, i.item_condition, i.width, i.height, i.length, i.weight,
                   i.location, i.description, i.status, i.created_at,
                   LOWER(c.name) AS category,
                   (SELECT p.path FROM picture p WHERE p.item_id = i.id ORDER BY p.id LIMIT 1) AS picture
            FROM items i
            JOIN category c ON c.id = i.category_id
            WHERE ' . implode(' AND ', $where) . '
            ORDER BY i.created_at DESC, i.id DESC';

    if (!empty($filters['limit'])) {
        $sql .= ' LIMIT ' . (int) $filters['limit'];
    }

    $stmt = $db->prepare($sql);
    $stmt->execute($params);

    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

/** Ambil semua barang milik user. */
function user_items(PDO $db, int $userId): array
{
    return list_items($db, ['user_id' => $userId]);
}

/** Cari satu barang berdasarkan id. */
function find_item(PDO $db, int $id): ?array
{
    $stmt = $db->prepare(
        'SELECT i.id, i.user_id, i.category_id, i.name, i.item_condition, i.width, i.height, i.length, i.weight,
                i.location, i.description, i.status, i.created_at,
                c.name AS category_name,
                COALESCE(NULLIF(u.name, \'\'), u.email) AS owner_name,
                u.contact AS owner_contact,
                (SELECT p.path FROM picture p WHERE p.item_id = i.id ORDER BY p.id LIMIT 1) AS picture
         FROM items i
         JOIN category c ON c.id = i.category_id
         JOIN users u ON u.id = i.user_id
         WHERE i.id = ? AND i.deleted_at IS NULL LIMIT 1'
    );
    $stmt->execute([$id]);
    $item = $stmt->fetch(PDO::FETCH_ASSOC);

    return $item ?: null;
}

/** Ambil semua foto barang. */
function item_pictures(PDO $db, int $itemId): array
{
    $stmt = $db->prepare('SELECT path FROM picture WHERE item_id = ? ORDER BY id');
    $stmt->execute([$itemId]);

    return $stmt->fetchAll(PDO::FETCH_COLUMN);
}

/** Barang besar jika P >= 50 cm, L >= 50 cm, T >= 80 cm, atau berat >= 20 kg. */
function item_is_big(array $item): bool
{
    if (($item['weight'] ?? null) !== null && (float) $item['weight'] >= 20) {
        return true;
    }
    if (($item['length'] ?? null) !== null && ($item['width'] ?? null) !== null && ($item['height'] ?? null) !== null) {
        return (float) $item['length'] >= 50
            && (float) $item['width'] >= 50
            && (float) $item['height'] >= 80;
    }

    return false;
}

/** URL foto barang; fallback ke gambar default kalau tidak ada. */
function item_image(?string $path): string
{
    if ($path !== null && $path !== '' && is_file(dirname(__DIR__) . '/' . $path)) {
        return asset($path);
    }

    return asset('public/assets/images/meja-kayu-jati.svg');
}

<?php

require_once __DIR__ . '/proses_item.php';

/** Kirim notifikasi ke user. Dipanggil di dalam transaksi DB pemanggil. */
function notify(PDO $db, int $userId, ?int $claimId, string $title, string $message): void
{
    $db->prepare('INSERT INTO notifications (user_id, claim_id, title, message) VALUES (?, ?, ?, ?)')
       ->execute([$userId, $claimId, $title, $message]);
}

/** Ambil klaim (join item + pemilik + claimer). */
function find_claim(PDO $db, int $claimId): ?array
{
    $stmt = $db->prepare(
        'SELECT t.*, i.user_id AS owner_id, i.name AS item_name, i.status AS item_status,
                c.name AS category_name,
                COALESCE(NULLIF(u.name, \'\'), u.email) AS owner_name,
                COALESCE(NULLIF(t.claimer_name, \'\'), cu.name) AS display_claimer_name
         FROM transaction t
         JOIN items i ON i.id = t.item_id
         JOIN category c ON c.id = i.category_id
         JOIN users u ON u.id = i.user_id
         LEFT JOIN users cu ON cu.id = t.user_id
         WHERE t.id = ? AND t.deleted_at IS NULL LIMIT 1'
    );
    $stmt->execute([$claimId]);
    $claim = $stmt->fetch(PDO::FETCH_ASSOC);

    return $claim ?: null;
}

/** Simpan klaim barang ke tabel transaction. Return '' = sukses. */
function create_claim(PDO $db, int $itemId, int $userId, array $input): string
{
    $item = find_item($db, $itemId);
    if (!$item) {
        return 'Barang tidak ditemukan.';
    }
    if ((int) $item['user_id'] === $userId) {
        return 'Ini barangmu sendiri, kamu tidak bisa mengklaimnya.';
    }
    if ($item['status'] !== 'available') {
        return 'Barang ini sudah tidak tersedia untuk diklaim.';
    }

    $isBig   = item_is_big($item);
    $name    = trim((string) ($input['claimer_name'] ?? ''));
    $contact = trim((string) ($input['claimer_contact'] ?? ''));
    $reason  = trim((string) ($input['reason'] ?? ''));
    $date    = trim((string) ($input['date_transaction'] ?? ''));
    $time    = trim((string) ($input['time_transaction'] ?? ''));

    if ($name === '' || $contact === '') {
        return 'Data pengklaim wajib diisi lengkap.';
    }
    if (mb_strlen($name) > 100) {
        return 'Nama pengklaim maksimal 100 karakter.';
    }
    if (!preg_match('/^[0-9+\- ]{8,20}$/', $contact)) {
        return 'Nomor WhatsApp tidak valid.';
    }
    if ($reason === '') {
        return 'Alasan membutuhkan barang wajib diisi.';
    }
    if (mb_strlen($reason) > 1000) {
        return 'Alasan maksimal 1000 karakter.';
    }

    $delivery = 0;
    if ($isBig) {
        $raw = (string) ($input['delivery_support'] ?? '');
        if ($raw !== '0' && $raw !== '1') {
            return 'Pilih apakah kamu butuh bantuan pengangkutan.';
        }
        $delivery = (int) $raw;

        if ($date === '' || $time === '') {
            return 'Tanggal dan waktu pengambilan wajib diisi.';
        }
        $dateObj = DateTime::createFromFormat('!Y-m-d', $date);
        if (!$dateObj || $dateObj->format('Y-m-d') !== $date) {
            return 'Tanggal pengambilan tidak valid.';
        }
        if ($date < date('Y-m-d')) {
            return 'Tanggal pengambilan tidak boleh di masa lalu.';
        }
        if (!preg_match('/^([01]\d|2[0-3]):[0-5]\d(:[0-5]\d)?$/', $time)) {
            return 'Jam pengambilan tidak valid.';
        }
        if (strlen($time) === 5) {
            $time .= ':00';
        }
    } else {
        // Barang bukan tipe besar: tanpa bantuan Satuan Umum, jadwal ditentukan saat serah terima.
        $date = null;
        $time = null;
    }

    try {
        $db->beginTransaction();

        $stmt = $db->prepare('SELECT status FROM items WHERE id = ? AND deleted_at IS NULL FOR UPDATE');
        $stmt->execute([$itemId]);
        $status = $stmt->fetchColumn();
        if ($status !== 'available') {
            $db->rollBack();
            return 'Barang ini sudah tidak tersedia untuk diklaim.';
        }

        $activePlaceholders = implode(',', array_fill(0, count(ACTIVE_CLAIM_STATUSES), '?'));
        $active = $db->prepare(
            "SELECT COUNT(*) FROM transaction
             WHERE item_id = ? AND deleted_at IS NULL AND status IN ($activePlaceholders)"
        );
        $active->execute(array_merge([$itemId], ACTIVE_CLAIM_STATUSES));
        if ((int) $active->fetchColumn() > 0) {
            $db->rollBack();
            return 'Barang ini sudah memiliki klaim aktif.';
        }

        $helperId = null;
        if ($delivery === 1) {
            $helper = $db->query("SELECT id FROM helper WHERE status = 'ready' AND deleted_at IS NULL ORDER BY id LIMIT 1")->fetchColumn();
            $helperId = $helper === false ? null : (int) $helper;
        }

        $db->prepare(
            'INSERT INTO transaction (item_id, user_id, helper_id, claimer_name, claimer_contact, reason,
                                      date_transaction, time_transaction, delivery_support, status)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
        )->execute([$itemId, $userId, $helperId, $name, $contact, $reason, $date, $time, $delivery, 'pending']);

        $claimId = (int) $db->lastInsertId();

        $db->prepare("UPDATE items SET status = 'claimed' WHERE id = ?")->execute([$itemId]);

        notify(
            $db,
            (int) $item['user_id'],
            $claimId,
            'Pengajuan klaim baru',
            trim($name) . ' mengajukan klaim untuk barang "' . $item['name'] . '". Periksa pengajuan di halaman Barang ku.'
        );

        $db->commit();
    } catch (Throwable $e) {
        if ($db->inTransaction()) {
            $db->rollBack();
        }
        error_log($e->getMessage());
        return 'Gagal menyimpan klaim, coba lagi.';
    }

    return '';
}

/** Setujui pengajuan klaim (hanya pemilik). Status: pending -> approved, item -> reserved. */
function approve_claim(PDO $db, int $claimId, int $ownerId): string
{
    return transition_owner_claim(
        $db,
        $claimId,
        $ownerId,
        'pending',
        'approved',
        'reserved',
        'Klaim disetujui',
        static fn (array $claim): string => 'Klaim kamu untuk "' . $claim['item_name'] . '" disetujui pemilik. Koordinasikan serah terima sekarang.'
    );
}

/** Tolak pengajuan klaim (hanya pemilik). Status: pending -> rejected, item -> available. Riwayat tetap disimpan. */
function reject_claim(PDO $db, int $claimId, int $ownerId): string
{
    return transition_owner_claim(
        $db,
        $claimId,
        $ownerId,
        'pending',
        'rejected',
        'available',
        'Klaim ditolak',
        static fn (array $claim): string => 'Klaim kamu untuk "' . $claim['item_name'] . '" ditolak pemilik.'
    );
}

/** Ubah status klaim oleh pemilik + status item terkait. */
function transition_owner_claim(
    PDO $db,
    int $claimId,
    int $ownerId,
    string $fromStatus,
    string $toStatus,
    string $itemStatus,
    string $notifyTitle,
    callable $notifyMessage
): string {
    try {
        $db->beginTransaction();

        $claim = lock_claim($db, $claimId);
        if (!$claim) {
            $db->rollBack();
            return 'Pengajuan klaim tidak ditemukan.';
        }
        if ((int) $claim['owner_id'] !== $ownerId) {
            $db->rollBack();
            return 'Kamu bukan pemilik barang ini.';
        }
        if ($claim['status'] !== $fromStatus) {
            $db->rollBack();
            return 'Pengajuan ini sudah diproses sebelumnya.';
        }

        $db->prepare('UPDATE transaction SET status = ?, updated_at = NOW() WHERE id = ?')
           ->execute([$toStatus, $claimId]);

        $db->prepare('UPDATE items SET status = ? WHERE id = ?')
           ->execute([$itemStatus, (int) $claim['item_id']]);

        notify($db, (int) $claim['user_id'], $claimId, $notifyTitle, $notifyMessage($claim));

        $db->commit();
    } catch (Throwable $e) {
        if ($db->inTransaction()) {
            $db->rollBack();
        }
        error_log($e->getMessage());
        return 'Gagal memproses pengajuan, coba lagi.';
    }

    return '';
}

/** Batalkan klaim (pemilik atau claimer) selama masih pending. item -> available. */
function cancel_claim(PDO $db, int $claimId, int $userId): string
{
    try {
        $db->beginTransaction();

        $claim = lock_claim($db, $claimId);
        if (!$claim) {
            $db->rollBack();
            return 'Pengajuan klaim tidak ditemukan.';
        }
        if ((int) $claim['owner_id'] !== $userId && (int) $claim['user_id'] !== $userId) {
            $db->rollBack();
            return 'Kamu tidak berhak membatalkan klaim ini.';
        }
        if ($claim['status'] !== 'pending') {
            $db->rollBack();
            return 'Klaim hanya bisa dibatalkan saat masih menunggu keputusan.';
        }

        $db->prepare("UPDATE transaction SET status = 'cancelled', updated_at = NOW() WHERE id = ?")
           ->execute([$claimId]);
        $db->prepare("UPDATE items SET status = 'available' WHERE id = ? AND status = 'claimed'")
           ->execute([(int) $claim['item_id']]);

        $isOwner = (int) $claim['owner_id'] === $userId;
        $targetUser = $isOwner ? (int) $claim['user_id'] : (int) $claim['owner_id'];
        notify(
            $db,
            $targetUser,
            $claimId,
            'Klaim dibatalkan',
            ($isOwner ? 'Pemilik' : $claim['claimer_name']) . ' membatalkan klaim untuk "' . $claim['item_name'] . '".'
        );

        $db->commit();
    } catch (Throwable $e) {
        if ($db->inTransaction()) {
            $db->rollBack();
        }
        error_log($e->getMessage());
        return 'Gagal membatalkan klaim, coba lagi.';
    }

    return '';
}

/** Tentukan/ubah jadwal & lokasi serah terima (pemilik atau claimer). Status: approved/scheduled -> scheduled. */
function schedule_handover(PDO $db, int $claimId, int $userId, array $input): string
{
    $date     = trim((string) ($input['date_transaction'] ?? ''));
    $time     = trim((string) ($input['time_transaction'] ?? ''));
    $location = trim((string) ($input['handover_location'] ?? ''));

    if ($date === '' || $time === '' || $location === '') {
        return 'Tanggal, waktu, dan lokasi serah terima wajib diisi.';
    }
    $dateObj = DateTime::createFromFormat('!Y-m-d', $date);
    if (!$dateObj || $dateObj->format('Y-m-d') !== $date) {
        return 'Tanggal serah terima tidak valid.';
    }
    if ($date < date('Y-m-d')) {
        return 'Tanggal serah terima tidak boleh di masa lalu.';
    }
    if (!preg_match('/^([01]\d|2[0-3]):[0-5]\d(:[0-5]\d)?$/', $time)) {
        return 'Waktu serah terima tidak valid.';
    }
    if (strlen($time) === 5) {
        $time .= ':00';
    }
    if (mb_strlen($location) > 255) {
        return 'Lokasi serah terima maksimal 255 karakter.';
    }

    try {
        $db->beginTransaction();

        $claim = lock_claim($db, $claimId);
        if (!$claim) {
            $db->rollBack();
            return 'Pengajuan klaim tidak ditemukan.';
        }
        $isOwner = (int) $claim['owner_id'] === $userId;
        $isClaimer = (int) $claim['user_id'] === $userId;
        if (!$isOwner && !$isClaimer) {
            $db->rollBack();
            return 'Kamu tidak berhak mengatur jadwal klaim ini.';
        }
        if (!in_array($claim['status'], ['approved', 'scheduled'], true)) {
            $db->rollBack();
            return 'Jadwal hanya bisa diatur setelah klaim disetujui.';
        }

        $db->prepare(
            'UPDATE transaction
             SET date_transaction = ?, time_transaction = ?, handover_location = ?, status = ?, updated_at = NOW()
             WHERE id = ?'
        )->execute([$date, $time, $location, 'scheduled', $claimId]);

        notify(
            $db,
            $isOwner ? (int) $claim['user_id'] : (int) $claim['owner_id'],
            $claimId,
            'Jadwal serah terima',
            'Jadwal serah terima "' . $claim['item_name'] . '" ditetapkan: ' . $date . ' ' . substr($time, 0, 5) . ' di ' . $location . '.'
        );

        $db->commit();
    } catch (Throwable $e) {
        if ($db->inTransaction()) {
            $db->rollBack();
        }
        error_log($e->getMessage());
        return 'Gagal menyimpan jadwal serah terima, coba lagi.';
    }

    return '';
}

/** Claimer konfirmasi barang sudah diterima. Status: scheduled -> picked_up, item -> taken. */
function confirm_picked_up(PDO $db, int $claimId, int $claimerId): string
{
    try {
        $db->beginTransaction();

        $claim = lock_claim($db, $claimId);
        if (!$claim) {
            $db->rollBack();
            return 'Pengajuan klaim tidak ditemukan.';
        }
        if ((int) $claim['user_id'] !== $claimerId) {
            $db->rollBack();
            return 'Hanya pengklaim yang bisa mengonfirmasi penerimaan barang.';
        }
        if ($claim['status'] !== 'scheduled') {
            $db->rollBack();
            return 'Konfirmasi hanya bisa dilakukan setelah jadwal serah terima ditetapkan.';
        }

        $db->prepare("UPDATE transaction SET status = 'picked_up', updated_at = NOW() WHERE id = ?")
           ->execute([$claimId]);
        $db->prepare("UPDATE items SET status = 'taken' WHERE id = ?")
           ->execute([(int) $claim['item_id']]);

        notify(
            $db,
            (int) $claim['owner_id'],
            $claimId,
            'Barang sudah diterima',
            $claim['claimer_name'] . ' mengonfirmasi barang "' . $claim['item_name'] . '" sudah diterima. Menunggu bukti penggunaan.'
        );

        $db->commit();
    } catch (Throwable $e) {
        if ($db->inTransaction()) {
            $db->rollBack();
        }
        error_log($e->getMessage());
        return 'Gagal mengonfirmasi penerimaan, coba lagi.';
    }

    return '';
}

/** Validasi file bukti (foto/video). Return [error, ext|null, kind|null]. */
function proof_file_ext(?array $file): array
{
    if ($file === null || ($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        return ['Bukti penggunaan wajib diunggah.', null, null];
    }
    if ($file['error'] !== UPLOAD_ERR_OK) {
        return ['Gagal mengunggah bukti, coba lagi.', null, null];
    }
    if ($file['size'] > 15 * 1024 * 1024) {
        return ['Ukuran bukti maksimal 15 MB.', null, null];
    }

    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
    $map = [
        'image/jpeg' => ['jpg', 'photo'],
        'image/png'  => ['png', 'photo'],
        'image/webp' => ['webp', 'photo'],
        'video/mp4'  => ['mp4', 'video'],
        'video/webm' => ['webm', 'video'],
        'video/quicktime' => ['mov', 'video'],
    ];
    if (!isset($map[$mime])) {
        return ['Format bukti harus JPG, PNG, WEBP, MP4, WEBM, atau MOV.', null, null];
    }

    return ['', $map[$mime][0], $map[$mime][1]];
}

/** Simpan file bukti ke folder upload. Return path relatif. */
function store_proof_file(array $file, string $ext): string
{
    $dir = dirname(__DIR__) . '/public/uploads/proofs';
    if (!is_dir($dir) && !mkdir($dir, 0777, true) && !is_dir($dir)) {
        throw new RuntimeException('Gagal membuat folder bukti.');
    }

    $filePath = 'public/uploads/proofs/' . bin2hex(random_bytes(8)) . '.' . $ext;
    if (!move_uploaded_file($file['tmp_name'], dirname(__DIR__) . '/' . $filePath)) {
        throw new RuntimeException('Gagal memindahkan file bukti.');
    }

    return $filePath;
}

/** Jenis bukti berdasarkan ekstensi path. */
function proof_kind(?string $path): string
{
    $ext = strtolower(pathinfo((string) $path, PATHINFO_EXTENSION));

    return in_array($ext, ['mp4', 'webm', 'mov'], true) ? 'video' : 'photo';
}

/** Claimer unggah bukti penggunaan. Status: picked_up/proof_revision -> proof_submitted. */
function submit_proof(PDO $db, int $claimId, int $claimerId, array $input, ?array $file): string
{
    if (($input['declaration'] ?? '') !== '1') {
        return 'Kamu harus menyetujui deklarasi bahwa barang tidak akan dijual kembali.';
    }

    [$fileError, $ext, ] = proof_file_ext($file);
    if ($fileError !== '') {
        return $fileError;
    }

    $claim = find_claim($db, $claimId);
    if (!$claim) {
        return 'Pengajuan klaim tidak ditemukan.';
    }
    if ((int) $claim['user_id'] !== $claimerId) {
        return 'Hanya pengklaim yang bisa mengunggah bukti penggunaan.';
    }
    if (!in_array($claim['status'], ['picked_up', 'proof_revision'], true)) {
        return 'Bukti penggunaan hanya bisa diunggah setelah barang diterima.';
    }

    $newAbs = null;
    $oldProof = $claim['proof_path'] ?? null;

    try {
        $db->beginTransaction();

        $locked = lock_claim($db, $claimId);
        if (!$locked || !in_array($locked['status'], ['picked_up', 'proof_revision'], true)) {
            $db->rollBack();
            return 'Bukti penggunaan hanya bisa diunggah setelah barang diterima.';
        }

        $filePath = store_proof_file($file, (string) $ext);
        $newAbs = dirname(__DIR__) . '/' . $filePath;

        $db->prepare(
            'UPDATE transaction
             SET proof_path = ?, proof_status = ?, proof_declaration = 1, revision_note = NULL,
                 status = ?, updated_at = NOW()
             WHERE id = ?'
        )->execute([$filePath, 'submitted', 'proof_submitted', $claimId]);

        notify(
            $db,
            (int) $locked['owner_id'],
            $claimId,
            'Bukti penggunaan dikirim',
            $locked['claimer_name'] . ' mengirim bukti penggunaan untuk "' . $locked['item_name'] . '". Periksa dan beri keputusan.'
        );

        $db->commit();
    } catch (Throwable $e) {
        if ($db->inTransaction()) {
            $db->rollBack();
        }
        if ($newAbs !== null && is_file($newAbs)) {
            unlink($newAbs);
        }
        error_log($e->getMessage());
        return 'Gagal mengunggah bukti, coba lagi.';
    }

    if ($oldProof !== null && str_starts_with($oldProof, 'public/uploads/proofs/') && is_file(dirname(__DIR__) . '/' . $oldProof)) {
        @unlink(dirname(__DIR__) . '/' . $oldProof);
    }

    return '';
}

/** Pemilik periksa bukti: accept -> completed, revise -> proof_revision + catatan revisi. */
function review_proof(PDO $db, int $claimId, int $ownerId, string $decision, string $note = ''): string
{
    $note = trim($note);
    if (!in_array($decision, ['accept', 'revise'], true)) {
        return 'Keputusan verifikasi bukti tidak valid.';
    }
    if ($decision === 'revise' && $note === '') {
        return 'Catatan revisi wajib diisi.';
    }
    if (mb_strlen($note) > 500) {
        return 'Catatan revisi maksimal 500 karakter.';
    }

    try {
        $db->beginTransaction();

        $claim = lock_claim($db, $claimId);
        if (!$claim) {
            $db->rollBack();
            return 'Pengajuan klaim tidak ditemukan.';
        }
        if ((int) $claim['owner_id'] !== $ownerId) {
            $db->rollBack();
            return 'Kamu bukan pemilik barang ini.';
        }
        if ($claim['status'] !== 'proof_submitted') {
            $db->rollBack();
            return 'Tidak ada bukti penggunaan yang perlu diverifikasi.';
        }

        if ($decision === 'accept') {
            $db->prepare("UPDATE transaction SET status = 'completed', proof_status = 'accepted', revision_note = NULL, updated_at = NOW() WHERE id = ?")
               ->execute([$claimId]);
            notify($db, (int) $claim['user_id'], $claimId, 'Bukti diterima', 'Bukti penggunaan "' . $claim['item_name'] . '" diterima. Klaim selesai.');
        } else {
            $db->prepare("UPDATE transaction SET status = 'proof_revision', proof_status = 'revision', revision_note = ?, updated_at = NOW() WHERE id = ?")
               ->execute([$note, $claimId]);
            notify($db, (int) $claim['user_id'], $claimId, 'Perlu revisi bukti', 'Bukti penggunaan "' . $claim['item_name'] . '" perlu diperbaiki: ' . $note);
        }

        $db->commit();
    } catch (Throwable $e) {
        if ($db->inTransaction()) {
            $db->rollBack();
        }
        error_log($e->getMessage());
        return 'Gagal memverifikasi bukti, coba lagi.';
    }

    return '';
}

/** Lock baris transaksi + item untuk mencegah race condition. */
function lock_claim(PDO $db, int $claimId): ?array
{
    $stmt = $db->prepare(
        'SELECT t.id, t.item_id, t.user_id, t.claimer_name, t.status, t.proof_path,
                i.user_id AS owner_id, i.name AS item_name
         FROM transaction t
         JOIN items i ON i.id = t.item_id
         WHERE t.id = ? AND t.deleted_at IS NULL
         FOR UPDATE'
    );
    $stmt->execute([$claimId]);
    $claim = $stmt->fetch(PDO::FETCH_ASSOC);

    return $claim ?: null;
}

/** Ambil klaim yang dibuat user (barang yang user klaim). */
function user_claims(PDO $db, int $userId): array
{
    $stmt = $db->prepare(
        "SELECT t.id AS claim_id, t.item_id, t.claimer_name, t.claimer_contact, t.reason,
                t.date_transaction, t.time_transaction, t.handover_location, t.delivery_support,
                t.proof_path, t.proof_status, t.proof_declaration, t.revision_note,
                t.status AS claim_status, t.created_at AS claimed_at,
                i.name AS item_name, i.location, i.status AS item_status,
                c.name AS category_name,
                COALESCE(NULLIF(o.name, ''), o.email) AS owner_name, o.contact AS owner_contact,
                h.name AS helper_name, h.contact AS helper_contact,
                (SELECT p.path FROM picture p WHERE p.item_id = i.id ORDER BY p.id LIMIT 1) AS picture
         FROM transaction t
         JOIN items i ON i.id = t.item_id
         JOIN category c ON c.id = i.category_id
         JOIN users o ON o.id = i.user_id
         LEFT JOIN helper h ON h.id = t.helper_id
         WHERE t.user_id = ? AND t.deleted_at IS NULL
         ORDER BY t.created_at DESC, t.id DESC"
    );
    $stmt->execute([$userId]);

    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

/** Ambil barang milik user beserta data klaim terakhir (jika ada). */
function user_items_with_claims(PDO $db, int $userId): array
{
    $stmt = $db->prepare(
        "SELECT i.id, i.name, i.item_condition, i.width, i.height, i.length, i.weight,
                i.location, i.description, i.status, i.created_at,
                c.name AS category_name,
                (SELECT p.path FROM picture p WHERE p.item_id = i.id ORDER BY p.id LIMIT 1) AS picture,
                t.id AS claim_id, t.user_id AS claimer_id, t.claimer_name, t.claimer_contact, t.reason,
                t.date_transaction, t.time_transaction, t.handover_location, t.delivery_support,
                t.proof_path, t.proof_status, t.proof_declaration, t.revision_note,
                t.status AS claim_status,
                h.name AS helper_name, h.contact AS helper_contact
         FROM items i
         JOIN category c ON c.id = i.category_id
         LEFT JOIN transaction t ON t.id = (
             SELECT t2.id FROM transaction t2
             WHERE t2.item_id = i.id AND t2.deleted_at IS NULL
             ORDER BY t2.id DESC LIMIT 1
         )
         LEFT JOIN helper h ON h.id = t.helper_id
         WHERE i.user_id = ? AND i.deleted_at IS NULL
         ORDER BY i.created_at DESC, i.id DESC"
    );
    $stmt->execute([$userId]);

    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

/** Ambil notifikasi terbaru user. */
function user_notifications(PDO $db, int $userId, int $limit = 20): array
{
    $stmt = $db->prepare(
        'SELECT id, claim_id, title, message, is_read, created_at
         FROM notifications
         WHERE user_id = ?
         ORDER BY id DESC
         LIMIT ' . max(1, $limit)
    );
    $stmt->execute([$userId]);

    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

/** Jumlah notifikasi belum dibaca. */
function unread_notification_count(PDO $db, int $userId): int
{
    $stmt = $db->prepare('SELECT COUNT(*) FROM notifications WHERE user_id = ? AND is_read = 0');
    $stmt->execute([$userId]);

    return (int) $stmt->fetchColumn();
}

/** Tandai semua notifikasi user sudah dibaca. */
function mark_notifications_read(PDO $db, int $userId): void
{
    $db->prepare('UPDATE notifications SET is_read = 1 WHERE user_id = ? AND is_read = 0')->execute([$userId]);
}

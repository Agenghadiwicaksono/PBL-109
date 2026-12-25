<?php

/** Update profil user. Return '' = sukses. */
function update_profile(PDO $db, int $userId, array $input): string
{
    $name    = trim((string) ($input['name'] ?? ''));
    $ageRaw  = trim((string) ($input['age'] ?? ''));
    $contact = trim((string) ($input['contact'] ?? ''));
    $address = trim((string) ($input['address'] ?? ''));

    if ($name === '' || $ageRaw === '' || $contact === '' || $address === '') {
        return 'Semua kolom wajib diisi.';
    }
    if (mb_strlen($name) > 30) {
        return 'Nama maksimal 30 karakter.';
    }
    if (!ctype_digit($ageRaw) || (int) $ageRaw < 1 || (int) $ageRaw > 120) {
        return 'Umur tidak valid.';
    }
    if (!preg_match('/^[0-9+\- ]{8,20}$/', $contact)) {
        return 'Nomor telepon tidak valid.';
    }

    try {
        $db->prepare('UPDATE users SET name = ?, age = ?, contact = ?, address = ? WHERE id = ?')
           ->execute([$name, (int) $ageRaw, $contact, $address, $userId]);
    } catch (PDOException $e) {
        error_log($e->getMessage());
        return 'Gagal menyimpan profil, coba lagi.';
    }

    return '';
}

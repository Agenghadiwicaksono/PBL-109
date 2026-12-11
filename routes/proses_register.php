<?php
function register_user(PDO $db, string $email, string $password): string
{
    $stmt = $db->prepare('SELECT id, email_verified_at FROM users WHERE email = ? LIMIT 1');
    $stmt->execute([$email]);
    $existing = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($existing && $existing['email_verified_at'] !== null) {
        return 'Email sudah dipakai, silakan gunakan yang lain.';
    }

    $hash = password_hash($password, PASSWORD_DEFAULT);

    try {
        if ($existing) {
            $db->prepare('UPDATE users SET password_hash = ? WHERE id = ?')
               ->execute([$hash, $existing['id']]);
        } else {
            $db->prepare('INSERT INTO users (email, password_hash) VALUES (?, ?)')
               ->execute([$email, $hash]);
        }
    } catch (PDOException $e) {
        error_log($e->getMessage());
        return 'Pendaftaran gagal, coba lagi.';
    }

    return '';
}
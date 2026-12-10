<?php
// File ini hanya berisi fungsi. Tidak ada session_start, redirect, atau logika POST.

function register_user(PDO $db, string $email, string $password): string
{
    // Cek email sudah terdaftar atau belum
    $stmt = $db->prepare('SELECT id FROM users WHERE email = ? LIMIT 1');
    $stmt->execute([$email]);
    if ($stmt->fetch()) {
        return 'Email sudah dipakai, silakan gunakan yang lain.';
    }

    try {
        $stmt = $db->prepare('INSERT INTO users (email, password_hash) VALUES (?, ?)');
        $stmt->execute([$email, password_hash($password, PASSWORD_DEFAULT)]);
    } catch (PDOException $e) {
        error_log($e->getMessage()); // detail error masuk log, bukan ke pengguna
        return 'Pendaftaran gagal, coba lagi.';
    }

    return ''; // kosong = sukses
}
<?php
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception as MailException;

require_once __DIR__ . '/../vendor/autoload.php';
require_once __DIR__ . '/mail_config.php';

const VERIFY_CODE_LENGTH     = 6;
const VERIFY_TTL_MINUTES     = 10;
const VERIFY_RESEND_COOLDOWN = 60;
const VERIFY_MAX_ATTEMPTS    = 5;

/** Buat kode baru, simpan hash-nya, kirim ke email. Return '' = sukses. */
function issue_verification_code(PDO $db, string $email): string
{
    $stmt = $db->prepare(
        'SELECT TIMESTAMPDIFF(SECOND, verify_sent_at, NOW()) AS elapsed
         FROM users WHERE email = ? AND email_verified_at IS NULL LIMIT 1'
    );
    $stmt->execute([$email]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$row) {
        return 'Akun tidak ditemukan atau sudah terverifikasi.';
    }
    if ($row['elapsed'] !== null && (int) $row['elapsed'] < VERIFY_RESEND_COOLDOWN) {
        return 'Tunggu ' . (VERIFY_RESEND_COOLDOWN - (int) $row['elapsed']) . ' detik sebelum meminta kode baru.';
    }

    $code = str_pad((string) random_int(0, 999999), VERIFY_CODE_LENGTH, '0', STR_PAD_LEFT);

    try {
        $stmt = $db->prepare(
            'UPDATE users
             SET verify_code_hash = ?,
                 verify_expires_at = DATE_ADD(NOW(), INTERVAL ' . VERIFY_TTL_MINUTES . ' MINUTE),
                 verify_sent_at = NOW(),
                 verify_attempts = 0
             WHERE email = ?'
        );
        $stmt->execute([hash('sha256', $code), $email]);
    } catch (PDOException $e) {
        error_log($e->getMessage());
        return 'Gagal membuat kode verifikasi, coba lagi.';
    }

    return send_verification_email($email, $code);
}

function send_verification_email(string $email, string $code): string
{
    $mail = new PHPMailer(true);
    try {
        $mail->isSMTP();
        $mail->Host       = 'smtp.gmail.com';
        $mail->SMTPAuth   = true;
        $mail->Username   = MAIL_USERNAME;
        $mail->Password   = MAIL_APP_PASS;
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port       = 587;
        $mail->CharSet    = 'UTF-8';

        $mail->setFrom(MAIL_USERNAME, MAIL_FROM_NAME);
        $mail->addAddress($email);

        $mail->isHTML(true);
        $mail->Subject = 'Kode verifikasi Reclaim';
        $mail->Body    = '<p>Kode verifikasi kamu:</p>'
                       . '<p style="font-size:28px;font-weight:bold;letter-spacing:6px">' . $code . '</p>'
                       . '<p>Berlaku ' . VERIFY_TTL_MINUTES . ' menit. Jangan bagikan kode ini ke siapa pun.</p>';
        $mail->AltBody = 'Kode verifikasi kamu: ' . $code . ' (berlaku ' . VERIFY_TTL_MINUTES . ' menit)';

        $mail->send();
        return '';
    } catch (MailException $e) {
        error_log('Mail error: ' . $mail->ErrorInfo);
        return 'Gagal mengirim email verifikasi, coba lagi.';
    }
}

/** Cek kode yang dimasukkan user. Return '' = sukses. */
function verify_email_code(PDO $db, string $email, string $code): string
{
    $stmt = $db->prepare(
        'SELECT verify_code_hash, verify_attempts, (verify_expires_at < NOW()) AS expired
         FROM users WHERE email = ? AND email_verified_at IS NULL LIMIT 1'
    );
    $stmt->execute([$email]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$row || $row['verify_code_hash'] === null) {
        return 'Kode tidak ditemukan, silakan kirim ulang kode.';
    }
    if ((int) $row['verify_attempts'] >= VERIFY_MAX_ATTEMPTS) {
        return 'Terlalu banyak percobaan. Silakan kirim ulang kode.';
    }
    if ((int) $row['expired'] === 1) {
        return 'Kode sudah kedaluwarsa. Silakan kirim ulang kode.';
    }

    if (!hash_equals($row['verify_code_hash'], hash('sha256', $code))) {
        $db->prepare('UPDATE users SET verify_attempts = verify_attempts + 1 WHERE email = ?')
           ->execute([$email]);
        return 'Kode tidak cocok. Periksa email kamu dan coba lagi.';
    }

    $db->prepare(
        'UPDATE users
         SET email_verified_at = NOW(), verify_code_hash = NULL,
             verify_expires_at = NULL, verify_attempts = 0
         WHERE email = ?'
    )->execute([$email]);

    return '';
}

/** Sisa detik sebelum boleh kirim ulang (untuk tombol countdown). */
function resend_seconds_left(PDO $db, string $email): int
{
    $stmt = $db->prepare('SELECT TIMESTAMPDIFF(SECOND, verify_sent_at, NOW()) FROM users WHERE email = ? LIMIT 1');
    $stmt->execute([$email]);
    $elapsed = $stmt->fetchColumn();
    if ($elapsed === false || $elapsed === null) {
        return 0;
    }
    return max(0, VERIFY_RESEND_COOLDOWN - (int) $elapsed);
}
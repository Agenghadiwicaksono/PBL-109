<?php

require __DIR__ . '/../../includes/bootstrap.php';
require_once __DIR__ . '/../../routes/conect.php';
require_once __DIR__ . '/../../routes/verification.php';

if (isset($_GET['next'])) {
    set_auth_intent($_GET['next'], (int) ($_GET['id'] ?? 0));
}

// Stub login Google (masih dummy, lihat catatan di bawah)
if (($_GET['provider'] ?? '') === 'google' && !is_logged_in()) {
    $_SESSION['pending_email'] = 'google.user@gmail.com';
    header('Location: ' . url('screen/auth/complete-profile.php'));
    exit;
}

if (is_logged_in()) {
    header('Location: ' . auth_destination());
    exit;
}

$error = '';

$intentHint = match ($_SESSION['auth_intent'] ?? '') {
    'claim'   => 'Masuk dulu untuk mengklaim barang ini.',
    'share'   => 'Masuk dulu untuk mulai membagikan barang.',
    'mine'    => 'Masuk dulu untuk melihat barangmu.',
    'account' => 'Masuk dulu untuk membuka akunmu.',
    default   => '',
};

const LOGIN_MAX_FAILS   = 5;
const LOGIN_LOCK_SECOND = 60;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email    = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    // Pembatasan percobaan login (per sesi browser)
    $fails = $_SESSION['login_fails'] ?? 0;
    $lastFail = $_SESSION['login_last_fail'] ?? 0;
    if ($fails >= LOGIN_MAX_FAILS && (time() - $lastFail) < LOGIN_LOCK_SECOND) {
        $error = 'Terlalu banyak percobaan. Coba lagi dalam ' . (LOGIN_LOCK_SECOND - (time() - $lastFail)) . ' detik.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Masukkan email yang valid.';
    } elseif ($password === '') {
        $error = 'Masukkan password.';
    } else {
        try {
            $stmt = $db->prepare('SELECT * FROM users WHERE email = ? AND deleted_at IS NULL LIMIT 1');
            $stmt->execute([$email]);
            $data = $stmt->fetch(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log($e->getMessage());
            $data = false;
            $error = 'Terjadi kesalahan, silakan coba lagi.';
        }

        if ($error === '') {
            // Tetap jalankan password_verify walau user tidak ada,
            // supaya waktu respons tidak membocorkan email mana yang terdaftar
            $hash = $data['password_hash'] ?? '$2y$10$usesomesillystringforsalt.invalidhashinvalidhashinvalidhash';
            $ok = password_verify($password, $hash) && $data;

            if (!$ok) {
                $_SESSION['login_fails'] = $fails + 1;
                $_SESSION['login_last_fail'] = time();
                $error = 'Email atau password salah.';
            } elseif ($data['email_verified_at'] === null) {
                // Akun belum diverifikasi: kirim kode baru lalu arahkan ke halaman verifikasi
                unset($_SESSION['login_fails'], $_SESSION['login_last_fail']);
                issue_verification_code($db, $email); // kalau kena cooldown, halaman verifikasi tetap tampil
                $_SESSION['verify_email'] = $email;
                header('Location: ' . url('screen/auth/verification-screen.php'));
                exit;
            } elseif ($data['name'] === null || $data['name'] === '') {
                // Sudah verifikasi tapi profil belum dilengkapi
                unset($_SESSION['login_fails'], $_SESSION['login_last_fail']);
                $_SESSION['pending_email'] = $email;
                header('Location: ' . url('screen/auth/complete-profile.php'));
                exit;
            } else {
                // Login berhasil
                if (password_needs_rehash($data['password_hash'], PASSWORD_DEFAULT)) {
                    $db->prepare('UPDATE users SET password_hash = ? WHERE id = ?')
                       ->execute([password_hash($password, PASSWORD_DEFAULT), $data['id']]);
                }

                session_regenerate_id(true);
                unset($_SESSION['login_fails'], $_SESSION['login_last_fail']);

                $_SESSION['user'] = [
                    'id'      => (int) $data['id'],
                    'email'   => $data['email'],
                    'role'    => $data['role'],
                    'nama'    => $data['name'],
                    'umur'    => $data['age'],
                    'telepon' => $data['contact'],
                    'alamat'  => $data['address'],
                ];

                header('Location: ' . auth_destination());
                exit;
            }
        }
    }
}

?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Masuk - Reclaim</title>

  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <link href="<?= htmlspecialchars(asset('src/output.css')) ?>" rel="stylesheet">

  <style>
    body { font-family: 'Poppins', system-ui, sans-serif; }
  </style>
</head>

<body class="min-h-screen bg-[#B9D5E4] text-neutral-900 lg:bg-white">
  <main class="flex min-h-screen flex-col lg:grid lg:grid-cols-2">

    <section class="flex items-center justify-center rounded-t-[2rem] bg-white px-6 py-8 lg:rounded-none lg:p-6">
      <div class="w-full max-w-[420px]">
        <?php if ($intentHint !== ''): ?>
        <p class="mb-3 rounded-md bg-[#EAF2F9] p-2.5 text-center text-xs font-medium text-[#1F639C]"><?= htmlspecialchars($intentHint) ?></p>
        <?php endif; ?>

        <h1 class="mb-9 hidden text-center text-5xl font-extrabold lg:block">Masuk</h1>

        <form id="form-login" method="post" novalidate>
          <?php if ($error): ?>
          <p role="alert" class="mb-3 rounded-md bg-red-50 p-2.5 text-center text-xs text-red-600"><?= htmlspecialchars($error) ?></p>
          <?php endif; ?>

          <div class="relative mb-3">
            <svg class="absolute left-4 top-1/2 h-4 w-4 -translate-y-1/2 fill-current text-black" viewBox="0 0 24 24" aria-hidden="true"><path d="M20 4H4a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2V6a2 2 0 0 0-2-2zm0 4-8 5-8-5V6l8 5 8-5z"/></svg>
            <input type="email" id="email" name="email" placeholder="Akun Email kamu" autocomplete="email" aria-label="Email" required
                   class="block w-full h-12 lg:h-10 pl-11 pr-4 text-sm lg:text-xs bg-[#EDEDED] border-0 rounded-lg placeholder:text-gray-500 focus:ring-2 focus:ring-[#2776B6]">
          </div>

          <div class="relative mb-3">
            <svg class="absolute left-4 top-1/2 h-4 w-4 -translate-y-1/2 fill-current text-black" viewBox="0 0 24 24" aria-hidden="true"><path d="M18 8h-1V6a5 5 0 0 0-10 0v2H6a2 2 0 0 0-2 2v10a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V10a2 2 0 0 0-2-2zm-6 9a2 2 0 1 1 0-4 2 2 0 0 1 0 4zm3.1-9H8.9V6a3.1 3.1 0 0 1 6.2 0z"/></svg>
            <input type="password" id="password" name="password" placeholder="Password" autocomplete="current-password" aria-label="Password" required
                   class="block w-full h-12 lg:h-10 pl-11 pr-11 text-sm lg:text-xs bg-[#EDEDED] border-0 rounded-lg placeholder:text-gray-500 focus:ring-2 focus:ring-[#2776B6]">
            <button type="button" id="btn-mata" aria-label="Tampilkan password"
                    class="absolute right-4 top-1/2 flex -translate-y-1/2 rounded p-1">
              <svg class="h-4 w-4 fill-current text-black" viewBox="0 0 24 24" aria-hidden="true"><path d="M12 5C7 5 2.7 8.1 1 12.5 2.7 16.9 7 20 12 20s9.3-3.1 11-7.5C21.3 8.1 17 5 12 5zm0 12.5a5 5 0 1 1 0-10 5 5 0 0 1 0 10zm0-8a3 3 0 1 0 0 6 3 3 0 0 0 0-6z"/></svg>
            </button>
          </div>

          <button type="submit" id="btn-masuk"
                  class="block w-full h-12 lg:h-10 mt-8 text-sm font-semibold text-white bg-[#2776B6] hover:bg-[#1F639C] rounded-lg">
            Masuk
          </button>
        </form>

        <div class="my-5 flex items-center gap-3 text-xs text-neutral-500 before:h-px before:flex-1 before:bg-neutral-300 after:h-px after:flex-1 after:bg-neutral-300">
          atau
        </div>

        <button type="button" id="btn-google" onclick="location.href='<?= htmlspecialchars(url('screen/auth/login-screen.php?provider=google')) ?>'"
                class="flex h-12 lg:h-10 w-full items-center justify-center gap-2.5 rounded-lg border border-neutral-300 bg-white text-sm lg:text-xs font-semibold hover:bg-neutral-100">
          <svg class="h-[18px] w-[18px]" viewBox="0 0 48 48" aria-hidden="true"><path fill="#EA4335" d="M24 9.5c3.5 0 6.6 1.2 9.1 3.6l6.8-6.8C35.8 2.4 30.3 0 24 0 14.6 0 6.5 5.4 2.6 13.2l7.9 6.1C12.4 13.6 17.7 9.5 24 9.5z"/><path fill="#4285F4" d="M46.5 24.5c0-1.6-.1-3.1-.4-4.5H24v9h12.7c-.6 3-2.3 5.5-4.8 7.2l7.6 5.9c4.4-4.1 7-10.1 7-17.6z"/><path fill="#FBBC05" d="M10.5 28.7a14.5 14.5 0 0 1 0-9.4l-7.9-6.1a24 24 0 0 0 0 21.6z"/><path fill="#34A853" d="M24 48c6.5 0 11.9-2.1 15.9-5.8l-7.6-5.9c-2.1 1.4-4.9 2.3-8.3 2.3-6.3 0-11.6-4.1-13.5-9.8l-7.9 6.1C6.5 42.6 14.6 48 24 48z"/></svg>
          Masuk dengan Google
        </button>

        <p class="mt-4 text-center text-xs">
          Belum memiliki akun?
          <a href="./signin-screen.php" class="text-[#2776B6] hover:underline">Daftar sekarang</a>
        </p>
      </div>
    </section>

    <section class="order-first flex flex-1 flex-col items-center gap-2 px-6 pb-6 pt-6 text-center lg:order-none lg:justify-center lg:gap-5 lg:bg-[#B9D5E4] lg:p-10">

      <h2 class="text-xl font-bold text-[#2776B6] lg:hidden">Masuk</h2>
      <p class="text-xs text-gray-800 lg:hidden">
        Lanjut dengan Email dan Password<br>atau masuk menggunakan Google
      </p>

      <img src="<?= htmlspecialchars(url('src/img/rafiki.png')) ?>"
           alt="Ilustrasi sambutan"
           class="mt-4 h-auto w-full max-w-xs object-contain lg:mt-0 lg:w-[380px] lg:max-w-full">

      <div class="hidden lg:flex lg:flex-col lg:items-center lg:gap-1">
        <p class="text-lg font-medium">Selamat Datang di</p>
        <p class="my-1 mb-2 flex items-center justify-center
          text-[2.4rem] font-bold leading-[1.1]
          tracking-tight text-[#2776B6] md:text-[3.2rem]"
          aria-label="reclaim">
          <span aria-hidden="true">re</span>
          <img
              src="<?= htmlspecialchars(url('src/img/logo-reclaim.png')) ?>"
                alt=""
                class="mx-0.5 h-[0.8em] w-auto object-contain"
                aria-hidden="true">
              <span aria-hidden="true">laim</span>

        </p>
        <p class="mt-1 max-w-[340px] text-[0.8rem] text-neutral-800">Lanjut dengan Email dan Password atau masuk menggunakan Google</p>
      </div>

    </section>

  </main>

  <script>
    (function () {
      const password = document.getElementById('password');
      const toggle = document.getElementById('btn-mata');
      toggle.addEventListener('click', function () {
        const show = password.type === 'password';
        password.type = show ? 'text' : 'password';
        toggle.setAttribute('aria-label', show ? 'Sembunyikan password' : 'Tampilkan password');
      });
    })();
  </script>
</body>
</html>

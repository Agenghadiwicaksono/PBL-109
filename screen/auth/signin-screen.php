<?php

require __DIR__ . '/../../includes/bootstrap.php';
require_once __DIR__ . '/../../routes/conect.php';
require_once __DIR__ . '/../../routes/proses_register.php';
require_once __DIR__ . '/../../routes/verification.php';
if (is_logged_in()) {
    header('Location: ' . auth_destination());
    exit;
}

$error = '';

$intentHint = match ($_SESSION['auth_intent'] ?? '') {
    'claim' => 'Daftar dulu untuk mengklaim barang ini.',
    'share' => 'Daftar dulu untuk mulai membagikan barang.',
    'mine' => 'Daftar dulu untuk melihat barangmu.',
    'account' => 'Daftar dulu untuk membuka akunmu.',
    default => '',
};

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm = $_POST['password_confirm'] ?? '';

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Masukkan email yang valid.';
    } elseif (strlen($password) < 6) {
        $error = 'Password minimal 6 karakter.';
    } elseif ($password !== $confirm) {
        $error = 'Konfirmasi password tidak sama.';
        } else {
        $error = register_user($db, $email, $password);

        if ($error === '') {
            $error = issue_verification_code($db, $email);
        }

        if ($error === '') {
            $_SESSION['verify_email'] = $email;
            header('Location: ' . url('screen/auth/verification-screen.php'));
            exit;
        }
    }
}

?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <title>Daftar - Reclaim</title>

  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css" rel="stylesheet" />
  <link href="<?= htmlspecialchars(asset('src/output.css')) ?>" rel="stylesheet">

  <style>
    body { font-family: 'Poppins', system-ui, sans-serif; }
  </style>
</head>

<body class="min-h-screen flex flex-col lg:grid lg:grid-cols-2 bg-[#B9D5E4] lg:bg-white">

  <section class="flex-1 flex flex-col items-center gap-2 px-6 pt-6 pb-6 text-center
                  lg:bg-[#B9D5E4] lg:justify-center lg:gap-5 lg:p-10">

    <a href="./login-screen.php"
       class="lg:hidden self-start mb-3 text-sm font-medium text-[#2776B6]">
      <span aria-hidden="true" class="mr-1">&lsaquo;</span> Kembali
    </a>

    <h2 class="order-1 lg:order-2 text-xl lg:text-3xl font-bold lg:font-extrabold text-[#2776B6] lg:uppercase">
      Daftarkan akun
    </h2>
    <p class="order-2 lg:order-3 text-xs lg:text-sm text-gray-800">
      Masukkan akun Email dan Password untuk<br />mendaftarkan diri anda
    </p>
    <img src="<?= htmlspecialchars(url('src/img/rafiki.png')) ?>" alt="Ilustrasi"
         class="order-3 lg:order-1 w-full max-w-xs lg:max-w-md mt-4 lg:mt-0" />
  </section>

  <section class="bg-white rounded-t-[2rem] lg:rounded-none px-6 py-8 lg:p-6
                  flex items-center justify-center">
    <form class="w-full max-w-md lg:max-w-sm" method="post">
      <?php if ($intentHint !== ''): ?>
      <p class="mb-3 rounded-md bg-[#EAF2F9] p-2.5 text-center text-xs font-medium text-[#1F639C]"><?= htmlspecialchars($intentHint) ?></p>
      <?php endif; ?>

      <?php if ($error): ?>
      <p role="alert" class="mb-3 rounded-md bg-red-50 p-2.5 text-center text-xs text-red-600"><?= htmlspecialchars($error) ?></p>
      <?php endif; ?>

      <h1 class="hidden lg:block mb-12 text-5xl font-extrabold text-center text-black">Daftar</h1>

      <div class="relative mb-3">
        <i class="fa-solid fa-envelope absolute left-4 top-1/2 -translate-y-1/2 text-sm text-black"></i>
        <input type="email" name="email" required placeholder="Akun Email kamu"
          class="block w-full h-12 lg:h-10 pl-11 pr-4 text-sm lg:text-xs bg-[#EDEDED] border-0 rounded-lg placeholder:text-gray-500 focus:ring-2 focus:ring-[#2776B6]" />
      </div>

      <div class="relative mb-3">
        <i class="fa-solid fa-lock absolute left-4 top-1/2 -translate-y-1/2 text-sm text-black"></i>
        <input id="pw" type="password" name="password" required placeholder="Password"
          class="block w-full h-12 lg:h-10 pl-11 pr-11 text-sm lg:text-xs bg-[#EDEDED] border-0 rounded-lg placeholder:text-gray-500 focus:ring-2 focus:ring-[#2776B6]" />
        <i onclick="toggle('pw', this)"
          class="fa-solid fa-eye absolute right-4 top-1/2 -translate-y-1/2 text-sm text-black cursor-pointer"></i>
      </div>

      <div class="relative mb-3">
        <i class="fa-solid fa-lock absolute left-4 top-1/2 -translate-y-1/2 text-sm text-black"></i>
        <input id="pw2" type="password" name="password_confirm" required placeholder="Konfirmasi password"
          class="block w-full h-12 lg:h-10 pl-11 pr-11 text-sm lg:text-xs bg-[#EDEDED] border-0 rounded-lg placeholder:text-gray-500 focus:ring-2 focus:ring-[#2776B6]" />
        <i onclick="toggle('pw2', this)"
          class="fa-solid fa-eye absolute right-4 top-1/2 -translate-y-1/2 text-sm text-black cursor-pointer"></i>
      </div>

      <button type="submit"
        class="block w-full h-12 lg:h-10 mt-8 text-sm font-semibold text-white bg-[#2776B6] hover:bg-[#1F639C] rounded-lg">
        Daftar
      </button>

      <p class="mt-4 text-xs text-center text-black">
        Sudah memiliki akun?
        <a href="./login-screen.php" class="text-[#2776B6] hover:underline">Login sekarang</a>
      </p>
    </form>
  </section>

  <script>
    function toggle(id, icon) {
      const input = document.getElementById(id);
      const show = input.type === 'password';
      input.type = show ? 'text' : 'password';
      icon.classList.toggle('fa-eye', !show);
      icon.classList.toggle('fa-eye-slash', show);
    }
  </script>
</body>
</html>

<?php

require __DIR__ . '/../../includes/bootstrap.php';
require_once __DIR__ . '/../../routes/conect.php';
require_once __DIR__ . '/../../routes/proses_profile.php';
require_login('account');

$sessionUser = current_user();

$stmt = $db->prepare('SELECT id, name, email, role, contact, age, address FROM users WHERE id = ? AND deleted_at IS NULL LIMIT 1');
$stmt->execute([(int) $sessionUser['id']]);
$profile = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$profile) {
    header('Location: ' . url('screen/auth/logout.php'));
    exit;
}

$success = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $error = update_profile($db, (int) $profile['id'], $_POST);

    if ($error === '') {
        $profile['name']    = trim($_POST['name'] ?? '');
        $profile['age']     = (int) ($_POST['age'] ?? 0);
        $profile['contact'] = trim($_POST['contact'] ?? '');
        $profile['address'] = trim($_POST['address'] ?? '');

        $_SESSION['user']['nama']    = $profile['name'];
        $_SESSION['user']['umur']    = $profile['age'];
        $_SESSION['user']['telepon'] = $profile['contact'];
        $_SESSION['user']['alamat']  = $profile['address'];

        $success = 'Profil berhasil diperbarui.';
    } else {
        $profile['name']    = trim($_POST['name'] ?? '');
        $profile['age']     = trim($_POST['age'] ?? '');
        $profile['contact'] = trim($_POST['contact'] ?? '');
        $profile['address'] = trim($_POST['address'] ?? '');
    }
}

$displayName = ($profile['name'] ?? '') !== '' ? $profile['name'] : $profile['email'];
$initial = mb_strtoupper(mb_substr($displayName, 0, 1));

?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Akun - reClaim</title>
    <link href="<?= htmlspecialchars(asset('src/output.css')) ?>" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
</head>
<body class="bg-slate-50 text-slate-900">
    <?php include __DIR__ . '/../../includes/navbar.php'; ?>

    <main class="min-h-screen bg-[#ececec] pt-20">

        <!-- Pengaturan akun -->
        <div>
      <!-- Frame -->
      <div class="flex min-h-[calc(100vh-5rem)] w-full flex-col md:flex-row">

        <!-- Sidebar kiri -->
        <aside class="flex w-full shrink-0 flex-col border-b border-gray-200 bg-[#f7f7f7] md:w-72 md:border-b-0 md:border-r">
          <div class="flex flex-col items-center justify-center p-6">
            <div class="flex h-24 w-24 items-center justify-center rounded-full bg-[#075d65] text-3xl font-bold text-white shadow-sm"
                 aria-hidden="true"><?= htmlspecialchars($initial) ?></div>
            <h2 class="mt-3 text-base font-semibold text-gray-700"><?= htmlspecialchars($displayName) ?></h2>
            <p class="text-xs text-gray-500"><?= htmlspecialchars($profile['email']) ?></p>
          </div>

          <nav class="flex divide-x divide-gray-200 overflow-x-auto border-t border-gray-200 text-sm text-gray-600 md:flex-col md:divide-x-0 md:divide-y md:overflow-visible">
            <button type="button" class="relative flex-1 whitespace-nowrap bg-white px-5 py-3.5 text-center font-medium text-gray-800 transition hover:bg-gray-50 md:flex-none">
              <span class="absolute inset-x-0 bottom-0 h-1 bg-[#075d65] md:inset-y-0 md:left-0 md:right-auto md:h-auto md:w-1.5"></span>
              Account Settings
            </button>
            <button type="button" class="flex-1 whitespace-nowrap px-5 py-3.5 text-center transition hover:bg-white/70 md:flex-none">Password</button>
            <button type="button" class="flex-1 whitespace-nowrap px-5 py-3.5 text-center transition hover:bg-white/70 md:flex-none">Security &amp; Privacy</button>
            <a href="<?= htmlspecialchars(url('screen/auth/logout.php')) ?>" class="flex-1 whitespace-nowrap px-5 py-3.5 text-center font-semibold text-red-600 transition hover:bg-white/70 md:flex-none">Keluar</a>
          </nav>
        </aside>

        <!-- Konten kanan -->
        <section class="flex flex-1 flex-col p-6 sm:p-10 md:px-16 md:py-12">

          <div class="w-full max-w-3xl">
            <h1 class="mb-8 text-center text-3xl font-bold leading-tight text-gray-900 sm:text-[34px] md:text-left">
              Account<br>Setting
            </h1>

            <?php if ($error !== ''): ?>
              <p role="alert" class="mb-4 rounded-xl bg-red-50 px-4 py-3 text-sm text-red-700"><?= htmlspecialchars($error) ?></p>
            <?php endif; ?>
            <?php if ($success !== ''): ?>
              <p role="status" class="mb-4 rounded-xl bg-teal-50 px-4 py-3 text-sm text-teal-800"><?= htmlspecialchars($success) ?></p>
            <?php endif; ?>

            <form action="" method="POST" class="space-y-4">
              <div class="grid grid-cols-1 gap-4 md:grid-cols-2">

                <label class="flex items-center rounded-xl border border-white/70 bg-[#f6f6f6] px-4 py-3 shadow-sm focus-within:ring-2 focus-within:ring-[#075d65]">
                  <i class="fa-regular fa-user mr-3 w-5 text-center text-gray-800"></i>
                  <span class="mr-3 h-6 w-px bg-gray-300"></span>
                  <input type="text" name="name" maxlength="30" required value="<?= htmlspecialchars((string) $profile['name']) ?>" placeholder="Nama lengkap" class="w-full bg-transparent text-sm text-gray-700 focus:outline-none">
                </label>

                <label class="flex items-center rounded-xl border border-white/70 bg-[#f6f6f6] px-4 py-3 shadow-sm">
                  <i class="fa-regular fa-envelope mr-3 w-5 text-center text-gray-800"></i>
                  <span class="mr-3 h-6 w-px bg-gray-300"></span>
                  <input type="email" value="<?= htmlspecialchars($profile['email']) ?>" placeholder="Email" readonly title="Email tidak dapat diubah" class="w-full cursor-not-allowed bg-transparent text-sm text-gray-500 focus:outline-none">
                </label>

                <label class="flex items-center rounded-xl border border-white/70 bg-[#f6f6f6] px-4 py-3 shadow-sm focus-within:ring-2 focus-within:ring-[#075d65]">
                  <i class="fa-solid fa-calendar-days mr-3 w-5 text-center text-gray-800"></i>
                  <span class="mr-3 h-6 w-px bg-gray-300"></span>
                  <input type="number" name="age" min="1" max="120" required value="<?= htmlspecialchars((string) $profile['age']) ?>" placeholder="Umur" class="w-full bg-transparent text-sm text-gray-700 focus:outline-none">
                </label>

                <label class="flex items-center rounded-xl border border-white/70 bg-[#f6f6f6] px-4 py-3 shadow-sm focus-within:ring-2 focus-within:ring-[#075d65]">
                  <i class="fa-solid fa-mobile-screen-button mr-3 w-5 text-center text-gray-800"></i>
                  <span class="mr-3 h-6 w-px bg-gray-300"></span>
                  <input type="tel" name="contact" maxlength="20" required value="<?= htmlspecialchars((string) $profile['contact']) ?>" placeholder="Nomor telepon" class="w-full bg-transparent text-sm text-gray-700 focus:outline-none">
                </label>

                <label class="flex items-center rounded-xl border border-white/70 bg-[#f6f6f6] px-4 py-3 shadow-sm focus-within:ring-2 focus-within:ring-[#075d65] md:col-span-2">
                  <i class="fa-solid fa-location-dot mr-3 w-5 text-center text-gray-800"></i>
                  <span class="mr-3 h-6 w-px bg-gray-300"></span>
                  <input type="text" name="address" required value="<?= htmlspecialchars((string) $profile['address']) ?>" placeholder="Alamat" class="w-full bg-transparent text-sm text-gray-700 focus:outline-none">
                </label>
              </div>

              <div class="flex flex-wrap items-center justify-between gap-3 pt-3">
                <a href="<?= htmlspecialchars(url('index.php')) ?>" class="rounded-lg bg-[#075d65] px-5 py-2 text-xs font-semibold text-white shadow-sm transition hover:bg-[#0b7b83]">Back</a>
                <div class="flex items-center gap-3">
                  <button type="reset" class="rounded-lg bg-[#d6d6d6] px-5 py-2 text-xs font-semibold text-gray-700 transition hover:bg-[#c8c8c8]">Cancel</button>
                  <button type="submit" class="rounded-lg bg-[#075d65] px-5 py-2 text-xs font-semibold text-white shadow-sm transition hover:bg-[#0b7b83]">Confirm</button>
                </div>
              </div>
            </form>
          </div>
        </section>
      </div>
        </div>
    </main>

    <?php include __DIR__ . '/../../includes/footer.php'; ?>
</body>
</html>

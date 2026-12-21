<?php

require __DIR__ . '/../../includes/bootstrap.php';
require_login('account');

$user = current_user();
$claims = $_SESSION['claims'] ?? [];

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


        <!-- Pengaturan akun (frontend saja) -->
        <div>
      <!-- Frame -->
      <div class="flex min-h-[calc(100vh-5rem)] w-full flex-col md:flex-row">

        <!-- Sidebar kiri -->
        <aside class="flex w-full shrink-0 flex-col border-b border-gray-200 bg-[#f7f7f7] md:w-72 md:border-b-0 md:border-r">
          <div class="flex flex-col items-center justify-center p-6">
            <img src="https://images.unsplash.com/photo-1507003211169-0a1dd7228f2d?q=80&w=300&auto=format&fit=crop"
                 alt="Asep Kuli" class="h-24 w-24 rounded-full object-cover shadow-sm">
            <h2 class="mt-3 text-base font-semibold text-gray-700">Asep Kuli</h2>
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

            <form action="#" method="POST" class="space-y-4">
              <div class="grid grid-cols-1 gap-4 md:grid-cols-2">

                <label class="flex items-center rounded-xl border border-white/70 bg-[#f6f6f6] px-4 py-3 shadow-sm focus-within:ring-2 focus-within:ring-[#075d65]">
                  <i class="fa-regular fa-user mr-3 w-5 text-center text-gray-800"></i>
                  <span class="mr-3 h-6 w-px bg-gray-300"></span>
                  <input type="text" value="Asep" placeholder="First name" class="w-full bg-transparent text-sm text-gray-700 focus:outline-none">
                </label>

                <label class="flex items-center rounded-xl border border-white/70 bg-[#f6f6f6] px-4 py-3 shadow-sm focus-within:ring-2 focus-within:ring-[#075d65]">
                  <input type="text" value="Kuli" placeholder="Last name" class="w-full bg-transparent text-sm text-gray-700 focus:outline-none">
                </label>

                <label class="flex items-center rounded-xl border border-white/70 bg-[#f6f6f6] px-4 py-3 shadow-sm focus-within:ring-2 focus-within:ring-[#075d65]">
                  <i class="fa-regular fa-envelope mr-3 w-5 text-center text-gray-800"></i>
                  <span class="mr-3 h-6 w-px bg-gray-300"></span>
                  <input type="email" value="khasatinggi170cm@gmail.com" placeholder="Email" class="w-full bg-transparent text-sm text-gray-700 focus:outline-none">
                </label>

                <label class="flex items-center rounded-xl border border-white/70 bg-[#f6f6f6] px-4 py-3 shadow-sm focus-within:ring-2 focus-within:ring-[#075d65]">
                  <i class="fa-solid fa-graduation-cap mr-3 w-5 text-center text-gray-800"></i>
                  <span class="mr-3 h-6 w-px bg-gray-300"></span>
                  <input type="text" placeholder="Pendidikan / Education" class="w-full bg-transparent text-sm text-gray-700 focus:outline-none">
                </label>

                <label class="flex items-center rounded-xl border border-white/70 bg-[#f6f6f6] px-4 py-3 shadow-sm focus-within:ring-2 focus-within:ring-[#075d65]">
                  <i class="fa-solid fa-mobile-screen-button mr-3 w-5 text-center text-gray-800"></i>
                  <span class="mr-3 h-6 w-px bg-gray-300"></span>
                  <input type="tel" value="+62 867-6767-6767" placeholder="Nomor telepon" class="w-full bg-transparent text-sm text-gray-700 focus:outline-none">
                </label>

                <div class="flex items-center rounded-xl border border-white/70 bg-[#f6f6f6] px-4 py-3 shadow-sm focus-within:ring-2 focus-within:ring-[#075d65]">
                  <i class="fa-solid fa-location-dot mr-3 w-5 text-center text-gray-800"></i>
                  <span class="mr-3 h-6 w-px bg-gray-300"></span>
                  <input type="text" placeholder="Location" class="w-full bg-transparent text-sm font-medium text-gray-700 placeholder:text-gray-600 focus:outline-none">
                  <button type="button" class="ml-2 shrink-0 rounded-md bg-gray-200 px-3 py-1 text-[11px] font-semibold text-gray-800 transition hover:bg-gray-300">Change</button>
                </div>
              </div>

              <div class="pt-1">
                <label for="bio" class="mb-1.5 ml-1 block text-xs font-medium text-gray-600">Bio</label>
                <textarea id="bio" rows="5"
                  class="w-full resize-none rounded-2xl border border-white/70 bg-[#f6f6f6] p-4 text-sm leading-relaxed text-gray-800 shadow-sm focus:outline-none focus:ring-2 focus:ring-[#075d65]">Gula, gula apa yang bukan gula? Gula aren’t yahahaha hayuk</textarea>
              </div>

              <div class="flex flex-wrap items-center justify-between gap-3 pt-3">
                <button type="button" class="rounded-lg bg-[#075d65] px-5 py-2 text-xs font-semibold text-white shadow-sm transition hover:bg-[#0b7b83]">Back</button>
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
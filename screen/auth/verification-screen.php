<?php

require __DIR__ . '/../../includes/bootstrap.php';

const CODE_LENGTH     = 6;
const RESEND_COOLDOWN = 60;

$email = $_SESSION['verify_email'] ?? 'nama@email.com';

$expectedCode = $_SESSION['verify_code'] ?? '123456';

if (!isset($_SESSION['verify_sent_at'])) {
    $_SESSION['verify_sent_at'] = time();
}


function maskEmail(string $email): string
{
    [$name, $domain] = array_pad(explode('@', $email, 2), 2, '');
    if ($domain === '') {
        return $email;
    }
    return substr($name, 0, 2) . str_repeat('*', max(strlen($name) - 2, 3)) . '@' . $domain;
}

$error   = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $action = $_POST['action'] ?? 'verify';

    if ($action === 'resend') {

        $elapsed = time() - $_SESSION['verify_sent_at'];

        if ($elapsed < RESEND_COOLDOWN) {
            $error = 'Tunggu ' . (RESEND_COOLDOWN - $elapsed) . ' detik sebelum meminta kode baru.';
        } else {

            $_SESSION['verify_sent_at'] = time();
            $success = 'Kode baru sudah dikirim ke ' . maskEmail($email) . '.';
        }

    } else {

        $code = preg_replace('/\D/', '', $_POST['code'] ?? '');

        if (strlen($code) !== CODE_LENGTH) {
            $error = 'Masukkan ' . CODE_LENGTH . ' digit kode verifikasi.';
        } elseif (!hash_equals($expectedCode, $code)) {
            $error = 'Kode tidak cocok. Periksa email kamu dan coba lagi.';
        } else {
            $_SESSION['email_verified'] = true;
            unset($_SESSION['verify_code'], $_SESSION['verify_sent_at']);
            $_SESSION['pending_email'] = $email;
            header('Location: ' . url('screen/auth/complete-profile.php'));
            exit;
        }
    }
}

$secondsLeft = max(0, RESEND_COOLDOWN - (time() - $_SESSION['verify_sent_at']));

?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <title>Verifikasi Email - Reclaim</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <link href="<?= htmlspecialchars(asset('src/output.css')) ?>" rel="stylesheet">

    <style>
        body { font-family: 'Poppins', system-ui, sans-serif; }
    </style>
</head>

<body class="min-h-screen flex flex-col lg:grid lg:grid-cols-2 bg-[#B9D5E4] lg:bg-white text-neutral-900">

    <section class="flex-1 flex flex-col items-center gap-2 px-6 pt-6 pb-6 text-center
                    lg:bg-[#B9D5E4] lg:justify-center lg:gap-5 lg:p-10">

        <a href="./signin-screen.php"
           class="lg:hidden self-start mb-3 text-sm font-medium text-[#2776B6]">
            &lsaquo; Kembali
        </a>

        <h2 class="order-1 lg:order-2 text-xl lg:text-3xl font-bold lg:font-extrabold text-[#2776B6] lg:uppercase">
            Verifikasi email
        </h2>
        <p class="order-2 lg:order-3 text-xs lg:text-sm text-gray-800">
            Masukkan kode yang kami kirim ke email<br>untuk mengaktifkan akun anda
        </p>
        <img src="<?= htmlspecialchars(url('src/img/rafiki.png')) ?>" alt="Ilustrasi verifikasi"
             onerror="this.style.display='none'"
             class="order-3 lg:order-1 w-full max-w-xs lg:max-w-md mt-4 lg:mt-0">
    </section>

    <section class="bg-white rounded-t-[2rem] lg:rounded-none px-6 py-8 lg:p-6
                    flex items-center justify-center">

        <div class="w-full max-w-md lg:max-w-sm">

            <h1 class="hidden lg:block mb-6 text-5xl font-extrabold text-center text-black">Verifikasi</h1>

            <p class="mb-6 text-sm text-center text-gray-600">
                Kode <?= CODE_LENGTH ?> digit dikirim ke
                <span class="font-semibold text-black"><?= htmlspecialchars(maskEmail($email)) ?></span>
            </p>

            <?php if ($error): ?>
                <div role="alert" class="mb-4 rounded-md bg-red-50 p-2.5 text-center text-[0.8rem] text-red-600">
                    <?= htmlspecialchars($error) ?>
                </div>
            <?php endif; ?>

            <?php if ($success): ?>
                <div role="status" class="mb-4 rounded-md bg-green-50 p-2.5 text-center text-[0.8rem] text-green-700">
                    <?= htmlspecialchars($success) ?>
                </div>
            <?php endif; ?>

            <form id="verify-form" method="POST" novalidate>

                <input type="hidden" name="action" value="verify">
                <input type="hidden" name="code" id="code-value">

                <div id="otp-group" class="flex justify-between gap-2">
                    <?php for ($i = 0; $i < CODE_LENGTH; $i++): ?>
                        <input
                            id="otp-<?= $i ?>"
                            type="text"
                            inputmode="numeric"
                            autocomplete="<?= $i === 0 ? 'one-time-code' : 'off' ?>"
                            maxlength="1"
                            aria-label="Digit <?= $i + 1 ?> dari <?= CODE_LENGTH ?>"
                            class="block h-14 w-full min-w-0 rounded-lg border-0 bg-[#EDEDED] text-center text-xl font-semibold text-black outline-none focus:bg-white focus:ring-2 focus:ring-[#2776B6]"
                        >
                    <?php endfor; ?>
                </div>

                <button type="submit"
                        class="block w-full h-12 lg:h-10 mt-8 text-sm font-semibold text-white bg-[#2776B6] hover:bg-[#1F639C] rounded-lg">
                    Verifikasi
                </button>

            </form>

            <form method="POST" class="mt-4 text-center text-xs text-black">

                <input type="hidden" name="action" value="resend">

                Belum menerima kode?
                <button type="submit" id="resend-btn"
                        class="text-[#2776B6] hover:underline disabled:cursor-not-allowed disabled:text-gray-400 disabled:no-underline"
                        data-seconds="<?= $secondsLeft ?>">
                    Kirim ulang kode
                </button>

            </form>

            <p class="mt-2 text-xs text-center text-black">
                Salah email?
                <a href="./signin-screen.php" class="text-[#2776B6] hover:underline">Daftar ulang</a>
            </p>

        </div>
    </section>

    <script>
        (function () {
            const LENGTH = <?= CODE_LENGTH ?>;
            const inputs = Array.from(document.querySelectorAll('#otp-group input'));
            const hidden = document.getElementById('code-value');
            const form = document.getElementById('verify-form');

            function sync() {
                hidden.value = inputs.map(function (i) { return i.value; }).join('');
            }

            inputs.forEach(function (input, index) {

                input.addEventListener('input', function () {
                    input.value = input.value.replace(/\D/g, '').slice(0, 1);
                    sync();
                    if (input.value && index < LENGTH - 1) {
                        inputs[index + 1].focus();
                    }
                });

                input.addEventListener('keydown', function (e) {
                    if (e.key === 'Backspace' && !input.value && index > 0) {
                        inputs[index - 1].focus();
                    }
                    if (e.key === 'ArrowLeft' && index > 0) {
                        inputs[index - 1].focus();
                    }
                    if (e.key === 'ArrowRight' && index < LENGTH - 1) {
                        inputs[index + 1].focus();
                    }
                });

                input.addEventListener('focus', function () { input.select(); });

                input.addEventListener('paste', function (e) {
                    e.preventDefault();
                    const digits = (e.clipboardData.getData('text') || '').replace(/\D/g, '').slice(0, LENGTH);
                    digits.split('').forEach(function (d, i) { inputs[i].value = d; });
                    sync();
                    inputs[Math.min(digits.length, LENGTH - 1)].focus();
                });
            });

            form.addEventListener('submit', function (e) {
                sync();
                if (hidden.value.length !== LENGTH) {
                    e.preventDefault();
                    const empty = inputs.find(function (i) { return !i.value; });
                    if (empty) { empty.focus(); }
                }
            });

            inputs[0].focus();

            const resend = document.getElementById('resend-btn');
            let left = parseInt(resend.dataset.seconds, 10) || 0;
            const label = 'Kirim ulang kode';

            function tick() {
                if (left > 0) {
                    resend.disabled = true;
                    resend.textContent = label + ' (' + left + ' dtk)';
                    left--;
                    setTimeout(tick, 1000);
                } else {
                    resend.disabled = false;
                    resend.textContent = label;
                }
            }
            tick();
        })();
    </script>

</body>

</html>

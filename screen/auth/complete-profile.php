<?php

require __DIR__ . '/../../includes/bootstrap.php';
require_once __DIR__ . '/../../routes/conect.php';

$email = $_SESSION['pending_email'] ?? '';

// Hanya boleh masuk kalau email sudah terverifikasi di database
$user = null;
if ($email !== '') {
    $stmt = $db->prepare('SELECT id, role FROM users WHERE email = ? AND email_verified_at IS NOT NULL LIMIT 1');
    $stmt->execute([$email]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
}
if (!$user) {
    header('Location: ' . url('screen/auth/signin-screen.php'));
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama    = trim($_POST['nama'] ?? '');
    $umur    = filter_var($_POST['umur'] ?? '', FILTER_VALIDATE_INT);
    $telepon = trim($_POST['telepon'] ?? '');
    $alamat  = trim($_POST['alamat'] ?? '');

    if ($nama === '' || $umur === false || $telepon === '' || $alamat === '') {
        $error = 'Semua kolom wajib diisi.';
    } elseif (mb_strlen($nama) > 30) {
        $error = 'Nama maksimal 30 karakter.';
    } elseif ($umur < 1 || $umur > 120) {
        $error = 'Umur tidak valid.';
    } elseif (!preg_match('/^[0-9+\- ]{8,20}$/', $telepon)) {
        $error = 'Nomor telepon tidak valid.';
    } else {
        try {
            $stmt = $db->prepare('UPDATE users SET name = ?, age = ?, contact = ?, address = ? WHERE id = ?');
            $stmt->execute([$nama, $umur, $telepon, $alamat, $user['id']]);
        } catch (PDOException $e) {
            error_log($e->getMessage());
            $error = 'Gagal menyimpan profil, coba lagi.';
        }

        if ($error === '') {
            session_regenerate_id(true);
            $_SESSION['user'] = [
                'id'      => (int) $user['id'],
                'email'   => $email,
                'role'    => $user['role'],
                'nama'    => $nama,
                'umur'    => $umur,
                'telepon' => $telepon,
                'alamat'  => $alamat,
            ];
            unset($_SESSION['pending_email']);
            header('Location: ' . auth_destination());
            exit;
        }
    }
}

?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Lengkapi Profil - Reclaim</title>

  <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet" />
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" />
  <link href="<?= htmlspecialchars(asset('src/output.css')) ?>" rel="stylesheet">

  <style>
    body { font-family: 'Poppins', sans-serif; }
  </style>
</head>
<body class="bg-white min-h-screen">

  <div class="w-full min-h-screen flex flex-col md:flex-row">

    <div class="hidden md:flex md:w-1/2 bg-[#b9d6e5] p-8 md:p-12 flex-col items-center justify-between text-center min-h-screen">
      <div class="w-full flex-1 flex items-center justify-center mb-6">
        <img
          src="<?= htmlspecialchars(url('src/img/rafiki.png')) ?>"
          alt="Ilustrasi Profil"
          class="max-w-[75%] md:max-w-[80%] h-auto object-contain"
        />
      </div>

      <div class="space-y-2 mb-4">
        <h1 class="text-3xl md:text-4xl font-bold text-[#2b7bb9]">Lengkapi Profil</h1>
        <p class="text-gray-600 text-sm md:text-base max-w-sm mx-auto">
          Masukkan Email dan Password anda untuk Mendaftarkan diri anda
        </p>
      </div>
    </div>

    <div class="w-full md:w-1/2 min-h-screen p-6 sm:p-8 md:p-14 flex flex-col justify-center bg-white">
      <div class="max-w-md w-full mx-auto">
        <div class="text-center mb-6 md:mb-8">
          <h2 class="text-2xl md:text-3xl font-bold text-[#2b7bb9] mb-1">Lengkapi profil</h2>
          <p class="text-gray-500 text-xs md:text-sm">
            Lengkapi profilmu untuk bisa melanjutkan ke layanan aplikasi
          </p>
        </div>

        <?php if ($error): ?>
        <p role="alert" class="mb-4 rounded-xl bg-red-50 px-4 py-3 text-center text-xs text-red-600"><?= htmlspecialchars($error) ?></p>
        <?php endif; ?>

        <form class="space-y-4" method="post">

          <div class="relative">
            <span class="absolute inset-y-0 left-0 flex items-center pl-4 text-gray-700">
              <i class="fa-solid fa-user text-base"></i>
            </span>
            <input
              type="text"
              name="nama"
              maxlength="30"
              placeholder="Nama lengkap"
              class="w-full pl-12 pr-4 py-3.5 bg-gray-100 rounded-xl text-sm placeholder-gray-400 focus:outline-none focus:ring-2 focus:ring-[#2b7bb9] transition"
              required
            />
          </div>

          <div class="relative">
            <span class="absolute inset-y-0 left-0 flex items-center pl-4 text-gray-700">
              <i class="fa-solid fa-calendar-days text-base"></i>
            </span>
            <input
              type="number"
              name="umur"
              min="1"
              max="120"
              placeholder="Umur"
              class="w-full pl-12 pr-4 py-3.5 bg-gray-100 rounded-xl text-sm placeholder-gray-400 focus:outline-none focus:ring-2 focus:ring-[#2b7bb9] transition"
              required
            />
          </div>

          <div class="relative">
            <span class="absolute inset-y-0 left-0 flex items-center pl-4 text-gray-700">
              <i class="fa-solid fa-briefcase text-base"></i>
            </span>
            <select
              name="profesi"
              class="w-full pl-12 pr-10 py-3.5 bg-gray-100 rounded-xl text-sm text-gray-400 appearance-none focus:outline-none focus:ring-2 focus:ring-[#2b7bb9] transition cursor-pointer"
              required
            >
              <option value="" disabled selected hidden>Profesi</option>
              <option value="dosen" class="text-gray-700">Dosen</option>
              <option value="mahasiswa" class="text-gray-700">Mahasiswa</option>
              <option value="pekerja" class="text-gray-700">Pekerja / Karyawan</option>
            </select>
            <span class="absolute inset-y-0 right-0 flex items-center pr-4 pointer-events-none text-gray-700">
              <i class="fa-solid fa-chevron-down text-sm"></i>
            </span>
          </div>

          <div class="relative">
            <span class="absolute inset-y-0 left-0 flex items-center pl-4 text-gray-700">
              <i class="fa-solid fa-phone text-base"></i>
            </span>
            <input
              type="tel"
              name="telepon"
              maxlength="20"
              placeholder="Nomor telepon"
              class="w-full pl-12 pr-4 py-3.5 bg-gray-100 rounded-xl text-sm placeholder-gray-400 focus:outline-none focus:ring-2 focus:ring-[#2b7bb9] transition"
              required
            />
          </div>

          <div class="relative">
            <span class="absolute inset-y-0 left-0 flex items-center pl-4 text-gray-700">
              <i class="fa-solid fa-location-dot text-base"></i>
            </span>
            <input
              type="text"
              name="alamat"
              placeholder="Alamat Lengkap"
              class="w-full pl-12 pr-4 py-3.5 bg-gray-100 rounded-xl text-sm placeholder-gray-400 focus:outline-none focus:ring-2 focus:ring-[#2b7bb9] transition"
              required
            />
          </div>
          <button
            type="submit"
            class="w-full mt-4 bg-[#2b7bb9] hover:bg-[#236497] text-white font-semibold py-3.5 rounded-xl shadow-md transition duration-200 text-sm"
          >
            Lanjut
          </button>

        </form>

        <p class="text-center text-[11px] text-gray-500 mt-6 leading-relaxed">
          Kamu akan masuk aplikasi menggunakan<br />
          akun <span class="underline text-gray-600"><?= htmlspecialchars($email !== '' ? $email : 'example@mail.com') ?></span>
        </p>
      </div>
    </div>

  </div>

</body>
</html>

<?php
    require_once __DIR__ . '/conect.php';

    // Proses tambah, edit, hapus
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        if (!hash_equals($_SESSION['csrf'], $_POST['csrf'] ?? '')) {
            http_response_code(403);
            exit('Permintaan tidak valid. Muat ulang halaman.');
        }

        $aksi = $_POST['aksi'] ?? '';
        $id = (int) ($_POST['id'] ?? 0);

        if ($aksi === 'hapus' && $id > 0) {
            // Soft delete: data tidak benar-benar dihapus
            $stmt = $db->prepare('UPDATE helper SET deleted_at = NOW() WHERE id = ? AND deleted_at IS NULL');
            $stmt->execute([$id]);
            $_SESSION['pesan'] = 'Petugas berhasil dihapus.';
        } elseif ($aksi === 'simpan') {
            $nama = trim($_POST['nama'] ?? '');
            $telepon = trim($_POST['telepon'] ?? '');

            if ($nama === '' || !preg_match('/^[0-9]{9,14}$/', $telepon)) {
                $_SESSION['pesan'] = 'Gagal: nama wajib diisi dan nomor telepon 9-14 angka.';
            } elseif ($id > 0) {
                $stmt = $db->prepare('UPDATE helper SET name = ?, contact = ?, updated_at = NOW() WHERE id = ? AND deleted_at IS NULL');
                $stmt->execute([$nama, $telepon, $id]);
                $_SESSION['pesan'] = 'Data petugas berhasil diubah.';
            } else {
                $stmt = $db->prepare("INSERT INTO helper (name, contact, status, created_at, updated_at) VALUES (?, ?, 'tersedia', NOW(), NOW())");
                $stmt->execute([$nama, $telepon]);
                $_SESSION['pesan'] = 'Petugas berhasil ditambahkan.';
            }
        }

        // Redirect supaya refresh tidak mengirim form dua kali
        header('Location: ' . $_SERVER['REQUEST_URI']);
        exit;
    }

    if (session_status() === PHP_SESSION_NONE) {
    session_start();
    }

    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }

    $pesan = $_SESSION['pesan'] ?? '';
    unset($_SESSION['pesan']);

    $rows = $db->query('SELECT id, name, contact, status FROM helper WHERE deleted_at IS NULL ORDER BY id DESC')
        ->fetchAll(PDO::FETCH_ASSOC);

    $dataPetugas = array_map(function ($r) {
        return [
            'id' => (int) $r['id'],
            'nama' => (string) $r['name'],
            'telepon' => (string) $r['contact'],
            'bertugas' => $r['status'] === 'bertugas',
        ];
    }, $rows);
?>
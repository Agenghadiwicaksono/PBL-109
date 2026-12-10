<?php
    include "conect.php";

    if (isset($_SESSION['is_login'])) {
        header("Location: home-screen.php");
        exit;
    }

    $login_message = "";

    if (isset($_POST['login'])) {
        $email    = $_POST["email"];
        $password = $_POST["password_hash"];
        

        try {
            $stmt = $db->prepare("SELECT * FROM users WHERE email = ?");
            $stmt->execute([$email]);
            $data = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($data && password_verify($password, $data['password_hash'])) {
                $_SESSION['is_login'] = true;
                $_SESSION['users_id']  = $data['id'];
                $_SESSION['name'] = $data['name'];

                header("Location: index.php");
                exit;
            } else {
                $login_message = "Email atau password salah";
            }
        } catch (PDOException $e) {
            $login_message = "Terjadi kesalahan, silakan coba lagi";
        }
    }
?>
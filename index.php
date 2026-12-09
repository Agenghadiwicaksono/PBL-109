<?php

require __DIR__ . '/includes/bootstrap.php';

$intent = $_GET['intent'] ?? '';

if ($intent !== '') {
    $id = (int) ($_GET['id'] ?? 0);
    $target = intent_url($intent, $id);

    if ($target === null) {
        header('Location: ' . url('index.php'));
        exit;
    }

    if (!is_logged_in()) {
        set_auth_intent($intent, $id);
        header('Location: ' . url('screen/auth/login-screen.php'));
        exit;
    }

    header('Location: ' . $target);
    exit;
}

?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>reClaim</title>

    <link href="<?= htmlspecialchars(asset('src/output.css')) ?>" rel="stylesheet">
</head>

<body>

    <?php include __DIR__ . '/includes/navbar.php'; ?>

    <?php include __DIR__ . '/screen/home/home-screen.php'; ?>

    <?php include __DIR__ . '/includes/footer.php'; ?>

</body>

</html>

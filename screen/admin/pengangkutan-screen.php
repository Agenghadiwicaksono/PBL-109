<?php
require __DIR__ . '/../../includes/bootstrap.php';

$adminActive = 'pengangkutan';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Request Pengangkutan - reClaim</title>
    <link href="<?= htmlspecialchars(asset('src/output.css')) ?>" rel="stylesheet">
</head>
<body class="min-h-screen bg-slate-50 text-slate-900">
    <?php include __DIR__ . '/admin-sidebar.php'; ?>
</body>
</html>

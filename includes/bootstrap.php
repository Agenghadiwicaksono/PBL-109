<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function base_url(): string
{
    static $base = null;

    if ($base !== null) {
        return $base;
    }

    $doc = realpath($_SERVER['DOCUMENT_ROOT'] ?? '');
    $app = realpath(dirname(__DIR__));

    if ($doc && $app && str_starts_with($app, $doc)) {
        $base = str_replace('\\', '/', substr($app, strlen($doc)));
    } else {
        $base = '/pbl-109';
    }

    return $base === '' ? '' : $base;
}

function url(string $path = ''): string
{
    $base = rtrim(base_url(), '/');
    $path = ltrim($path, '/');

    return $path === '' ? $base . '/' : $base . '/' . $path;
}

function asset(string $path): string
{
    $path = ltrim($path, '/');
    $file = dirname(__DIR__) . '/' . $path;
    $version = is_file($file) ? '?v=' . filemtime($file) : '';

    return url($path) . $version;
}

function current_user(): ?array
{
    $user = $_SESSION['user'] ?? null;

    return is_array($user) ? $user : null;
}

function is_logged_in(): bool
{
    return current_user() !== null;
}

function intent_url(string $intent, int $id = 0): ?string
{
    return match ($intent) {
        'share' => url('screen/share/share-screen.php'),
        'claim' => url('screen/catalog/catalog-screen.php?action=claim' . ($id > 0 ? '&id=' . $id : '')),
        'account' => url('screen/account/account-screen.php'),
        'mine' => url('screen/catalog/catalog-screen.php?filter=mine'),
        'home', '' => url('index.php'),
        default => null,
    };
}

function set_auth_intent(string $intent, int $id = 0): void
{
    if (intent_url($intent, $id) === null) {
        $intent = 'home';
        $id = 0;
    }

    $_SESSION['auth_intent'] = $intent;
    $_SESSION['auth_id'] = $id;
}

function auth_destination(): string
{
    $intent = $_SESSION['auth_intent'] ?? 'home';
    $id = (int) ($_SESSION['auth_id'] ?? 0);
    unset($_SESSION['auth_intent'], $_SESSION['auth_id']);

    return intent_url($intent, $id) ?? url('index.php');
}

function require_login(string $intent, int $id = 0): void
{
    if (is_logged_in()) {
        return;
    }

    set_auth_intent($intent, $id);
    header('Location: ' . url('screen/auth/login-screen.php'));
    exit;
}

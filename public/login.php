<?php

require_once __DIR__ . '/../bootstrap.php';

use App\Services\Auth;

$auth = new Auth();

if ($auth->isLoggedIn()) {
    header('Location: ' . $auth->redirectUrl());
    exit;
}

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = $_POST['csrf_token'] ?? '';
    $email = $_POST['email'] ?? '';
    $password = $_POST['password'] ?? '';

    if (!hash_equals($_SESSION['csrf_token'], is_string($token) ? $token : '')) {
        $error = 'Ongeldige sessie. Probeer het opnieuw.';
    } elseif (!is_string($email) || !is_string($password)) {
        $error = 'Ongeldige invoer.';
    } else {
        try {
            if ($auth->login($email, $password)) {
                header('Location: ' . $auth->redirectUrl());
                exit;
            }

            $error = 'E-mailadres of wachtwoord is ongeldig.';
        } catch (\Throwable $exception) {
            error_log('Login failed: ' . $exception->getMessage());
            $error = 'Inloggen is tijdelijk niet mogelijk.';
        }
    }
}

?>
<!doctype html>
<html lang="nl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Inloggen</title>
</head>
<body>
    <h1>Inloggen</h1>
    <?php if ($error !== ''): ?>
        <p role="alert"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></p>
    <?php endif; ?>
    <form method="post">
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>">
        <label for="email">E-mail</label>
        <input id="email" name="email" type="email" autocomplete="username" required value="<?= htmlspecialchars(is_string($_POST['email'] ?? null) ? $_POST['email'] : '', ENT_QUOTES, 'UTF-8') ?>">

        <label for="password">Wachtwoord</label>
        <input id="password" name="password" type="password" autocomplete="current-password" required>

        <button type="submit">Inloggen</button>
    </form>
</body>
</html>

<?php

use App\Services\Auth;

require __DIR__ . '/vendor/autoload.php';

$error = '';

if (Auth::isLoggedIn()) {
    Auth::redirectToDashboard();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrfToken = $_POST['csrf_token'] ?? '';
    $email = $_POST['email'] ?? '';
    $password = $_POST['password'] ?? '';

    if (!is_string($csrfToken) || !Auth::isCsrfTokenValid($csrfToken)) {
        $error = 'Je sessie is verlopen. Vernieuw de pagina en probeer opnieuw.';
    } elseif (!is_string($email) || !is_string($password)) {
        $error = 'E-mailadres of wachtwoord is onjuist.';
    } else {
        try {
            if (Auth::login($email, $password, 'customer')) {
                Auth::redirectToDashboard();
            }

            $error = 'E-mailadres of wachtwoord is onjuist.';
        } catch (\PDOException | \RuntimeException $exception) {
            error_log($exception->getMessage());
            $error = 'Inloggen is momenteel niet mogelijk. Probeer het later opnieuw.';
        }
    }
}

$csrfToken = Auth::getCsrfToken();

$pageTitle = 'Inloggen';
$navItems = ['login.php' => 'Inloggen', 'signup.php' => 'Registreren'];
$activePage = 'login.php';
$pageClass = 'page--narrow';

require __DIR__ . '/includes/header.php';
?>
        <h1>Inloggen</h1>
        <p>Snel geholpen bij pech – live via GitHub Actions 🚀 (Versie 1.1)</p>

        <?php require __DIR__ . '/includes/alert.php'; ?>

        <form class="form" method="post" action="login.php">
            <input
                type="hidden"
                name="csrf_token"
                value="<?= htmlspecialchars($csrfToken, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>"
            >

            <label for="email">E-mailadres</label>
            <input id="email" name="email" type="email" autocomplete="username" required>

            <label for="password">Wachtwoord</label>
            <input id="password" name="password" type="password" autocomplete="current-password" required>

            <button class="btn" type="submit">Inloggen</button>
        </form>

        <p>Wil je klant worden? <a href="signup.php">Registreer je hier</a>.</p>

<?php require __DIR__ . '/includes/footer.php'; ?>

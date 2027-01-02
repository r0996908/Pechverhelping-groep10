<?php

use App\Services\Auth;
use App\Services\Csrf;
use App\Services\Validator;

require __DIR__ . '/vendor/autoload.php';

$error = '';
$validator = new Validator();

if (Auth::isLoggedIn()) {
    Auth::redirectToDashboard();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $validator = new Validator($_POST);
    $validator->checkEmail('email');
    if ($validator->getPassword('password') === '') {
        $validator->addError('password', 'Vul dit veld in.');
    }

    if (!Csrf::isValid($_POST['csrf_token'] ?? '')) {
        $error = 'Je sessie is verlopen. Vernieuw de pagina en probeer opnieuw.';
    } elseif (!$validator->isValid()) {
        $error = Validator::ERROR_SUMMARY;
    } else {
        try {
            if (Auth::login($validator->getValue('email'), $validator->getPassword('password'))) {
                Auth::redirectToDashboard();
            }

            $error = 'E-mailadres of wachtwoord is onjuist.';
        } catch (\PDOException | \RuntimeException $exception) {
            error_log($exception->getMessage());
            $error = 'Inloggen is momenteel niet mogelijk. Probeer het later opnieuw.';
        }
    }
}

$csrfToken = Csrf::getToken();

$pageTitle = 'Inloggen';
$activePage = 'login.php';
$pageClass = 'page--narrow page--login';
$pageScript = 'js/form.js';

require __DIR__ . '/includes/header.php';
?>
        <h1>Inloggen</h1>
        <p>Log in om pechhulp te vragen of je lidmaatschap te bekijken.</p>

        <?php require __DIR__ . '/includes/alert.php'; ?>

        <form class="form" method="post" action="login.php">
            <input
                type="hidden"
                name="csrf_token"
                value="<?= htmlspecialchars($csrfToken, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>"
            >

            <?php foreach ([
                ['name' => 'email', 'label' => 'E-mailadres', 'type' => 'email', 'maxlength' => 100, 'autocomplete' => 'username'],
                ['name' => 'password', 'label' => 'Wachtwoord', 'type' => 'password', 'autocomplete' => 'current-password'],
            ] as $field): ?>
                <?php require __DIR__ . '/includes/field.php'; ?>
            <?php endforeach; ?>

            <button class="btn btn--primary" type="submit">Inloggen</button>
        </form>

        <p>Wil je klant worden? <a href="signup.php">Registreer je hier</a>.</p>

<?php require __DIR__ . '/includes/footer.php'; ?>

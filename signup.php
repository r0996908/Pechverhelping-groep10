<?php

use App\Models\User;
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
    $validator->checkText('username', 50);
    $validator->checkEmail('email');
    $validator->checkText('first_name', 50);
    $validator->checkText('last_name', 50);
    $validator->checkPhone('phone');
    $validator->checkPassword('password', 'password_confirmation');

    if (!Csrf::isValid($_POST['csrf_token'] ?? '')) {
        $error = 'Je sessie is verlopen. Vernieuw de pagina en probeer opnieuw.';
    } else {
        try {
            if (!$validator->hasError('username') && !$validator->hasError('email')) {
                foreach (User::findTakenFields($validator->getValue('username'), $validator->getValue('email')) as $field) {
                    $validator->addError($field, 'Dit is al in gebruik. Kies iets anders.');
                }
            }

            if ($validator->isValid()) {
                $email = $validator->getValue('email');
                $password = $validator->getPassword('password');

                User::createCustomer(
                    $validator->getValue('username'),
                    $email,
                    password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]),
                    $validator->getValue('first_name'),
                    $validator->getValue('last_name'),
                    $validator->getValue('phone')
                );
                if (Auth::login($email, $password, 'customer')) {
                    header('Location: billing-address.php', true, 303);
                    exit;
                }

                $error = 'Je account is aangemaakt, maar automatisch inloggen is niet gelukt. Log in via de loginpagina.';
            } else {
                $error = Validator::ERROR_SUMMARY;
            }
        } catch (\PDOException | \RuntimeException $exception) {
            error_log($exception->getMessage());
            $error = 'Registreren is momenteel niet mogelijk. Probeer het later opnieuw.';
        }
    }
}

$csrfToken = Csrf::getToken();

$pageTitle = 'Klant registreren';
$activePage = 'signup.php';
$pageClass = 'page--narrow page--signup';
$pageScript = 'js/form.js';

require __DIR__ . '/includes/header.php';
?>
        <h1>Klant worden</h1>

        <?php require __DIR__ . '/includes/alert.php'; ?>

        <form class="form" method="post" action="signup.php">
            <input
                type="hidden"
                name="csrf_token"
                value="<?= htmlspecialchars($csrfToken, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>"
            >

            <?php foreach ([
                ['name' => 'username', 'label' => 'Gebruikersnaam', 'maxlength' => 50, 'autocomplete' => 'username'],
                ['name' => 'email', 'label' => 'E-mailadres', 'type' => 'email', 'maxlength' => 100, 'autocomplete' => 'email'],
                ['name' => 'password', 'label' => 'Wachtwoord (minimaal 8 tekens)', 'type' => 'password', 'minlength' => 8, 'autocomplete' => 'new-password'],
            ] as $field): ?>
                <?php require __DIR__ . '/includes/field.php'; ?>
            <?php endforeach; ?>

            <div class="form__row">
                <?php foreach ([
                    ['name' => 'first_name', 'label' => 'Voornaam', 'maxlength' => 50, 'autocomplete' => 'given-name'],
                    ['name' => 'last_name', 'label' => 'Achternaam', 'maxlength' => 50, 'autocomplete' => 'family-name'],
                ] as $field): ?>
                    <?php require __DIR__ . '/includes/field.php'; ?>
                <?php endforeach; ?>
            </div>

            <?php foreach ([
                ['name' => 'phone', 'label' => 'Telefoonnummer', 'type' => 'tel', 'maxlength' => 20, 'autocomplete' => 'tel'],
                ['name' => 'password_confirmation', 'label' => 'Herhaal wachtwoord', 'type' => 'password', 'minlength' => 8, 'autocomplete' => 'new-password'],
            ] as $field): ?>
                <?php require __DIR__ . '/includes/field.php'; ?>
            <?php endforeach; ?>

            <button class="btn btn--primary" type="submit">Account aanmaken</button>
        </form>

        <p>Heb je al een account? <a href="login.php">Log in</a>.</p>

<?php require __DIR__ . '/includes/footer.php'; ?>

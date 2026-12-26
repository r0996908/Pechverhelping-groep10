<?php

use App\Models\User;
use App\Services\Auth;

require __DIR__ . '/vendor/autoload.php';

$error = '';

if (Auth::isLoggedIn()) {
    Auth::redirectToDashboard();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrfToken = $_POST['csrf_token'] ?? '';
    $username = $_POST['username'] ?? '';
    $email = $_POST['email'] ?? '';
    $password = $_POST['password'] ?? '';
    $firstName = $_POST['first_name'] ?? '';
    $lastName = $_POST['last_name'] ?? '';
    $phone = $_POST['phone'] ?? '';
    $passwordConfirmation = $_POST['password_confirmation'] ?? '';

    if (!is_string($csrfToken) || !Auth::isCsrfTokenValid($csrfToken)) {
        $error = 'Je sessie is verlopen. Vernieuw de pagina en probeer opnieuw.';
    } elseif (
        !is_string($username)
        || !is_string($email)
        || !is_string($password)
        || !is_string($firstName)
        || !is_string($lastName)
        || !is_string($phone)
        || !is_string($passwordConfirmation)
    ) {
        $error = 'Vul alle velden geldig in.';
    } else {
        $username = trim($username);
        $firstName = trim($firstName);
        $lastName = trim($lastName);
        $email = strtolower(trim($email));
        $phone = trim($phone);

        if (
            $username === ''
            || $firstName === ''
            || $lastName === ''
            || $phone === ''
            || !filter_var($email, FILTER_VALIDATE_EMAIL)
        ) {
            $error = 'Vul alle gegevens in met een geldig e-mailadres.';
        } elseif (strlen($password) < 8) {
            $error = 'Kies een wachtwoord van minimaal 8 tekens.';
        } elseif (strlen($password) > 72) {
            $error = 'Het wachtwoord mag maximaal 72 bytes lang zijn.';
        } elseif (!hash_equals($password, $passwordConfirmation)) {
            $error = 'De wachtwoorden komen niet overeen.';
        } else {
            try {
                if (User::accountExists($username, $email)) {
                    $error = 'Deze gebruikersnaam of dit e-mailadres is al in gebruik.';
                } else {
                    $options = ['cost' => 12];
                    $passwordHash = password_hash($password, PASSWORD_BCRYPT, $options);
                    if ($passwordHash === false) {
                        throw new RuntimeException('The password could not be hashed.');
                    }

                    User::createCustomer($username, $email, $passwordHash, $firstName, $lastName, $phone);
                    if (Auth::login($email, $password, 'customer')) {
                        header('Location: billing-address.php', true, 303);
                        exit;
                    }

                    $error = 'Je account is aangemaakt, maar automatisch inloggen is niet gelukt. Log in via de loginpagina.';
                }
            } catch (\PDOException | \RuntimeException $exception) {
                error_log($exception->getMessage());
                $error = 'Registreren is momenteel niet mogelijk. Probeer het later opnieuw.';
            }
        }
    }
}

$csrfToken = Auth::getCsrfToken();

$pageTitle = 'Klant registreren';
$activePage = 'signup.php';
$pageClass = 'page--narrow page--signup';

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

            <label for="username">Gebruikersnaam</label>
            <input id="username" name="username" autocomplete="username" required>

            <label for="email">E-mailadres</label>
            <input id="email" name="email" type="email" autocomplete="email" required>

            <label for="password">Wachtwoord (minimaal 8 tekens)</label>
            <input id="password" name="password" type="password" autocomplete="new-password" minlength="8" required>

            <div class="form__row">
                <div>
                    <label for="first_name">Voornaam</label>
                    <input id="first_name" name="first_name" autocomplete="given-name" required>
                </div>
                <div>
                    <label for="last_name">Achternaam</label>
                    <input id="last_name" name="last_name" autocomplete="family-name" required>
                </div>
            </div>

            <label for="phone">Telefoonnummer</label>
            <input id="phone" name="phone" type="tel" autocomplete="tel" required>

            <label for="password_confirmation">Herhaal wachtwoord</label>
            <input
                id="password_confirmation"
                name="password_confirmation"
                type="password"
                autocomplete="new-password"
                minlength="8"
                required
            >

            <button class="btn btn--primary" type="submit">Account aanmaken</button>
        </form>

        <p>Heb je al een account? <a href="login.php">Log in</a>.</p>

<?php require __DIR__ . '/includes/footer.php'; ?>

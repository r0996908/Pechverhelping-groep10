<?php

use App\Models\Customer;
use App\Services\Auth;

require dirname(__DIR__) . '/vendor/autoload.php';

Auth::requireRole('customer');
$userId = Auth::getUserId();
$error = '';

$profile = Customer::findById($userId);
if ($profile === null) {
    Auth::redirectToDashboard();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrfToken = $_POST['csrf_token'] ?? '';

    if (!is_string($csrfToken) || !Auth::isCsrfTokenValid($csrfToken)) {
        $error = 'Je sessie is verlopen. Vernieuw de pagina en probeer opnieuw.';
    } else {
        $profile = [
            'username' => $_POST['username'] ?? '',
            'email' => $_POST['email'] ?? '',
            'first_name' => $_POST['first_name'] ?? '',
            'last_name' => $_POST['last_name'] ?? '',
            'phone' => $_POST['phone'] ?? '',
            'billing_street' => $_POST['billing_street'] ?? '',
            'billing_number' => $_POST['billing_number'] ?? '',
            'billing_postal_code' => $_POST['billing_postal_code'] ?? '',
            'billing_city' => $_POST['billing_city'] ?? '',
            'billing_country' => $_POST['billing_country'] ?? '',
        ];

        foreach ($profile as $key => $value) {
            if (!is_string($value)) {
                $error = 'Vul alle profielvelden geldig in.';
                break;
            }
            $profile[$key] = trim($value);
        }

        if ($error === '') {
            try {
                Customer::update($userId, $profile);
                header('Location: index.php', true, 303);
                exit;
            } catch (\InvalidArgumentException $exception) {
                $error = $exception->getMessage();
            } catch (\PDOException | \RuntimeException $exception) {
                error_log($exception->getMessage());
                $error = 'Het profiel kon niet worden opgeslagen. Probeer het opnieuw.';
            }
        }
    }
}

$csrfToken = Auth::getCsrfToken();

$value = static function (string $key) use ($profile): string {
    return htmlspecialchars((string) ($profile[$key] ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
};
?>
<!DOCTYPE html>
<html lang="nl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mijn profiel</title>
</head>
<body>
    <main>
        <h1>Mijn profiel</h1>
        <p><a href="index.php">Terug naar klantenpagina</a></p>

        <?php if ($error !== ''): ?>
            <p role="alert"><?= htmlspecialchars($error, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></p>
        <?php endif; ?>

        <form method="post" action="profile.php">
            <input
                type="hidden"
                name="csrf_token"
                value="<?= htmlspecialchars($csrfToken, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>"
            >

            <label for="username">Gebruikersnaam</label>
            <input id="username" name="username" required maxlength="50" value="<?= $value('username') ?>">

            <label for="email">E-mailadres</label>
            <input id="email" name="email" type="email" required maxlength="100" value="<?= $value('email') ?>">

            <label for="first_name">Voornaam</label>
            <input id="first_name" name="first_name" required maxlength="50" value="<?= $value('first_name') ?>">

            <label for="last_name">Achternaam</label>
            <input id="last_name" name="last_name" required maxlength="50" value="<?= $value('last_name') ?>">

            <label for="phone">Telefoon</label>
            <input id="phone" name="phone" type="tel" required maxlength="20" value="<?= $value('phone') ?>">

            <h2>Facturatieadres</h2>

            <label for="billing_street">Straat</label>
            <input id="billing_street" name="billing_street" autocomplete="address-line1" required maxlength="100" value="<?= $value('billing_street') ?>">

            <label for="billing_number">Huisnummer</label>
            <input id="billing_number" name="billing_number" required maxlength="10" value="<?= $value('billing_number') ?>">

            <label for="billing_postal_code">Postcode</label>
            <input id="billing_postal_code" name="billing_postal_code" autocomplete="postal-code" required maxlength="10" value="<?= $value('billing_postal_code') ?>">

            <label for="billing_city">Plaats</label>
            <input id="billing_city" name="billing_city" autocomplete="address-level2" required maxlength="60" value="<?= $value('billing_city') ?>">

            <label for="billing_country">Land</label>
            <input id="billing_country" name="billing_country" autocomplete="country-name" required maxlength="60" value="<?= $value('billing_country') ?>">

            <button type="submit">Profiel opslaan</button>
        </form>
    </main>
</body>
</html>

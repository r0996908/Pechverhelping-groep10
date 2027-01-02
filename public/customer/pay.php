<?php

use App\Models\Payment;
use App\Services\Auth;
use App\Services\Csrf;

require dirname(dirname(__DIR__)) . '/vendor/autoload.php';

Auth::requireRole('customer');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../../customer/memberships.php', true, 303);
    exit;
}

if (!Csrf::isValid($_POST['csrf_token'] ?? null)) {
    Auth::startSession();
    $_SESSION['membership_payment_error'] = 'Je sessie is verlopen. Vernieuw de pagina en probeer opnieuw.';
    header('Location: ../../customer/memberships.php', true, 303);
    exit;
}

$membershipId = filter_var($_POST['membership_id'] ?? null, FILTER_VALIDATE_INT, [
    'options' => ['min_range' => 1],
]);

if ($membershipId === false) {
    Auth::startSession();
    $_SESSION['membership_payment_error'] = 'Het lidmaatschap kon niet worden gevonden.';
    header('Location: ../../customer/memberships.php', true, 303);
    exit;
}

try {
    $result = Payment::payMembership(Auth::getUserId(), (int) $membershipId);
    Auth::startSession();

    if ($result['success']) {
        $_SESSION['membership_payment_success'] = 'De betaling is geslaagd. Je lidmaatschap is nu actief.';
    } elseif ($result['reason'] === 'forbidden') {
        $_SESSION['membership_payment_error'] = 'Je kunt alleen je eigen lidmaatschap betalen.';
    } elseif ($result['reason'] === 'already_paid') {
        $_SESSION['membership_payment_error'] = 'Dit lidmaatschap is al betaald.';
    } elseif ($result['reason'] === 'not_found') {
        $_SESSION['membership_payment_error'] = 'Het lidmaatschap kon niet worden gevonden.';
    } else {
        $_SESSION['membership_payment_error'] = 'De betaling kon niet worden verwerkt.';
    }
} catch (\PDOException | \RuntimeException $exception) {
    error_log($exception->getMessage());
    Auth::startSession();
    $_SESSION['membership_payment_error'] = 'De betaling kon niet worden verwerkt. Probeer het later opnieuw.';
}

header('Location: ../../customer/memberships.php', true, 303);
exit;

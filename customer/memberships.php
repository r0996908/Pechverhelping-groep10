<?php

use App\Models\Membership;
use App\Models\Customer;
use App\Services\Auth;

require dirname(__DIR__) . '/vendor/autoload.php';

Auth::requireRole('customer');
$userId = Auth::getUserId();

if (!Customer::hasBillingAddress($userId)) {
    header('Location: ../billing-address.php', true, 303);
    exit;
}

$memberships = [];
$error = '';

try {
    Membership::expireOutdated();
    $memberships = Membership::findByCustomer($userId);
} catch (\PDOException | \RuntimeException $exception) {
    error_log($exception->getMessage());
    $error = 'De lidmaatschappen konden niet worden geladen. Probeer het later opnieuw.';
}

$csrfToken = Auth::getCsrfToken();
?>
<!DOCTYPE html>
<html lang="nl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mijn lidmaatschappen</title>
</head>
<body>
    <main>
        <h1>Mijn lidmaatschappen</h1>
        <p><a href="index.php">Terug naar het klantenpaneel</a></p>

        <?php if ($error !== ''): ?>
            <p role="alert"><?= htmlspecialchars($error, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></p>
        <?php elseif ($memberships === []): ?>
            <p>Je hebt nog geen lidmaatschap.</p>
        <?php else: ?>
            <ul>
                <?php foreach ($memberships as $membership): ?>
                    <?php
                    $usedCalls = Membership::usedCalls((int) $membership['id']);
                    $freeCalls = (int) $membership['free_calls'];
                    $status = (string) $membership['status'];
                    ?>
                    <li>
                        <strong>
                            <?= htmlspecialchars((string) $membership['license_plate'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>
                            -
                            <?= htmlspecialchars((string) $membership['brand'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>
                            <?= htmlspecialchars((string) $membership['model'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>
                        </strong><br>
                        Status: <?= htmlspecialchars($status, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?><br>
                        Einddatum: <?= htmlspecialchars((string) $membership['end_date'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?><br>
                        <?= $usedCalls ?> van <?= $freeCalls ?> oproepen gebruikt
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>

        <form method="post" action="../logout.php">
            <input
                type="hidden"
                name="csrf_token"
                value="<?= htmlspecialchars($csrfToken, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>"
            >
            <button type="submit">Uitloggen</button>
        </form>
    </main>
</body>
</html>

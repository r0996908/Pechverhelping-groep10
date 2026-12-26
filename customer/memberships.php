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

$pageTitle = 'Mijn lidmaatschappen';
$basePath = '../';
$navItems = ['customer/index.php' => 'Overzicht', 'customer/memberships.php' => 'Mijn lidmaatschappen'];
$activePage = 'customer/memberships.php';
$showLogout = true;

require dirname(__DIR__) . '/includes/header.php';
?>
        <h1>Mijn lidmaatschappen</h1>
        <p><a href="index.php">Terug naar het klantenpaneel</a></p>

        <?php if ($error !== ''): ?>
            <?php require dirname(__DIR__) . '/includes/alert.php'; ?>
        <?php elseif ($memberships === []): ?>
            <p>Je hebt nog geen lidmaatschap.</p>
        <?php else: ?>
            <ul class="card-list">
                <?php foreach ($memberships as $membership): ?>
                    <?php
                    $usedCalls = Membership::usedCalls((int) $membership['id']);
                    $freeCalls = (int) $membership['free_calls'];
                    $status = (string) $membership['status'];
                    ?>
                    <li class="card">
                        <div class="card__header">
                            <span class="plate"><?= htmlspecialchars((string) $membership['license_plate'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></span>
                            <span class="badge badge--<?= htmlspecialchars($status, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>"><?= htmlspecialchars($status, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></span>
                        </div>
                        <strong class="card__title">
                            <?= htmlspecialchars((string) $membership['brand'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>
                            <?= htmlspecialchars((string) $membership['model'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>
                        </strong>
                        Einddatum: <?= htmlspecialchars((string) $membership['end_date'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?><br>
                        <?= $usedCalls ?> van <?= $freeCalls ?> oproepen gebruikt
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>

<?php require dirname(__DIR__) . '/includes/footer.php'; ?>

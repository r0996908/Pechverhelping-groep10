<?php

use App\Models\BreakdownCall;
use App\Models\Customer;
use App\Services\Auth;

require dirname(__DIR__) . '/vendor/autoload.php';

Auth::requireRole('customer');
if (!Customer::hasBillingAddress(Auth::getUserId())) {
    header('Location: ../billing-address.php', true, 303);
    exit;
}

$calls = [];
$error = '';

try {
    $calls = BreakdownCall::findCurrentByCustomer(Auth::getUserId());
} catch (\PDOException | \RuntimeException $exception) {
    error_log($exception->getMessage());
    $error = 'Je oproepen konden niet worden geladen. Probeer het later opnieuw.';
}

$csrfToken = Auth::getCsrfToken();

$pageTitle = 'Klant';
$basePath = '../';
$navItems = ['customer/index.php' => 'Overzicht', 'customer/memberships.php' => 'Mijn lidmaatschappen'];
$activePage = 'customer/index.php';
$showLogout = true;

require dirname(__DIR__) . '/includes/header.php';
?>
        <div class="page__head">
            <h1>Klantenpagina</h1>
            <p>Alles over je voertuigen en oproepen.</p>
        </div>

        <?php require dirname(__DIR__) . '/includes/alert.php'; ?>

        <?php if ($calls !== []): ?>
            <div class="stack stack--spaced">
                <?php foreach ($calls as $call): ?>
                    <section class="panel">
                        <div class="card__header">
                            <h2 class="panel__label">Jouw oproep</h2>
                            <span class="badge badge--<?= htmlspecialchars($call->getStatus(), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>"><?= htmlspecialchars($call->getStatusLabel(), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></span>
                        </div>
                        <p class="panel__title"><?= htmlspecialchars($call->getProblem() . ', ' . $call->getAddress(), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></p>
                        <p><?= htmlspecialchars($call->getDossierNumber() . ', ' . $call->getVehicleName() . ', ' . $call->getLicensePlate(), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></p>
                    </section>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <ul class="tiles">
            <li>
                <a class="tile" href="memberships.php">
                    <svg class="icon" aria-hidden="true"><use href="../images/icons.svg#battery"></use></svg>
                    <svg class="icon icon--arrow" aria-hidden="true"><use href="../images/icons.svg#arrow"></use></svg>
                    <span class="tile__name">Mijn lidmaatschappen</span>
                    <span class="tile__hint">Je voertuigen, einddatum en oproepen</span>
                </a>
            </li>
        </ul>

<?php require dirname(__DIR__) . '/includes/footer.php'; ?>

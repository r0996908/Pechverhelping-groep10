<?php

use App\Models\BreakdownCall;
use App\Models\Customer;
use App\Services\Auth;
use App\Services\Csrf;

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

$csrfToken = Csrf::getToken();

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
                    <section class="card">
                        <div class="card__header">
                            <h2 class="card__title"><?= $call->isClosed() ? 'Laatste oproep' : 'Lopende oproep' ?></h2>
                            <span class="badge badge--<?= htmlspecialchars($call->getStatus(), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>"><?= htmlspecialchars($call->getStatusLabel(), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></span>
                        </div>
                        <p class="card__row">Dossier <strong><?= htmlspecialchars($call->getDossierNumber(), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></strong></p>
                        <p class="card__row">Voertuig <strong><?= htmlspecialchars($call->getVehicleName() . ', ' . $call->getLicensePlate(), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></strong></p>
                        <p class="card__row">Pechverhelper <strong><?= htmlspecialchars($call->getTechnicianName() ?? 'Nog niet toegewezen', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></strong></p>
                        <a class="btn card__action" href="call.php?id=<?= $call->getId() ?>">Volg je oproep</a>
                    </section>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <ul class="tiles">
            <li>
                <a class="tile" href="../public/customer/new-call.php">
                    <svg class="icon" aria-hidden="true"><use href="../images/icons.svg#tyre"></use></svg>
                    <svg class="icon icon--arrow" aria-hidden="true"><use href="../images/icons.svg#arrow"></use></svg>
                    <span class="tile__name">Pechhulp aanvragen</span>
                    <span class="tile__hint">Meld je pech en kies je voertuig</span>
                </a>
            </li>
            <li>
                <a class="tile" href="memberships.php">
                    <svg class="icon" aria-hidden="true"><use href="../images/icons.svg#battery"></use></svg>
                    <svg class="icon icon--arrow" aria-hidden="true"><use href="../images/icons.svg#arrow"></use></svg>
                    <span class="tile__name">Mijn lidmaatschappen</span>
                    <span class="tile__hint">Je voertuigen, einddatum en oproepen</span>
                </a>
            </li>
            <li>
                <a class="tile" href="calls.php">
                    <svg class="icon" aria-hidden="true"><use href="../images/icons.svg#tow"></use></svg>
                    <svg class="icon icon--arrow" aria-hidden="true"><use href="../images/icons.svg#arrow"></use></svg>
                    <span class="tile__name">Mijn oproepen</span>
                    <span class="tile__hint">Al je oproepen en hun status</span>
                </a>
            </li>
        </ul>

<?php require dirname(__DIR__) . '/includes/footer.php'; ?>

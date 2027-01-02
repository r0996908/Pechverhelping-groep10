<?php

use App\Models\Membership;
use App\Models\Customer;
use App\Services\Auth;
use App\Services\Csrf;
use App\Services\MembershipPricing;

require dirname(__DIR__) . '/vendor/autoload.php';

Auth::requireRole('customer');
$userId = Auth::getUserId();

if (!Customer::hasBillingAddress($userId)) {
    header('Location: ../billing-address.php', true, 303);
    exit;
}

$memberships = [];
$error = '';

$success = '';
Auth::startSession();
if (isset($_SESSION['membership_payment_success']) && is_string($_SESSION['membership_payment_success'])) {
    $success = $_SESSION['membership_payment_success'];
    unset($_SESSION['membership_payment_success']);
}
if (isset($_SESSION['membership_payment_error']) && is_string($_SESSION['membership_payment_error'])) {
    $error = $_SESSION['membership_payment_error'];
    unset($_SESSION['membership_payment_error']);
}

try {
    Membership::expireOutdated();
    $memberships = Membership::findByCustomer($userId);
} catch (\PDOException | \RuntimeException $exception) {
    error_log($exception->getMessage());
    $error = 'De lidmaatschappen konden niet worden geladen. Probeer het later opnieuw.';
}

// Nederlandse tekst voor de statussen en maanden uit de databank
$statusLabels = ['pending' => 'In behandeling', 'active' => 'Actief', 'expired' => 'Vervallen', 'cancelled' => 'Geannuleerd'];
$months = [1 => 'januari', 'februari', 'maart', 'april', 'mei', 'juni', 'juli', 'augustus', 'september', 'oktober', 'november', 'december'];

$csrfToken = Csrf::getToken();

$pageTitle = 'Mijn lidmaatschappen';
$basePath = '../';
$navItems = ['customer/index.php' => 'Overzicht', 'customer/memberships.php' => 'Mijn lidmaatschappen'];
$activePage = 'customer/memberships.php';
$showLogout = true;

require dirname(__DIR__) . '/includes/header.php';
?>
        <div class="page__head">
            <h1>Mijn lidmaatschappen</h1>
        </div>

        <div class="stack">
            <?php if ($success !== ''): ?>
                <p class="alert alert--success" role="status"><?= htmlspecialchars($success, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></p>
            <?php endif; ?>
            <?php require dirname(__DIR__) . '/includes/alert.php'; ?>

            <?php if ($memberships !== []): ?>
                <ul class="card-list">
                    <?php foreach ($memberships as $membership): ?>
                        <?php
                        $usedCalls = Membership::usedCalls((int) $membership['id']);
                        $freeCalls = (int) $membership['free_calls'];
                        $status = (string) $membership['status'];
                        $endDate = new DateTimeImmutable((string) $membership['end_date']);
                        ?>
                        <li class="card">
                            <div class="card__header">
                                <span class="plate"><?= htmlspecialchars((string) $membership['license_plate'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></span>
                                <span class="badge badge--<?= htmlspecialchars($status, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>"><?= htmlspecialchars($statusLabels[$status] ?? $status, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></span>
                            </div>
                            <strong class="card__title">
                                <?= htmlspecialchars((string) $membership['brand'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>
                                <?= htmlspecialchars((string) $membership['model'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>
                            </strong>
                            <div class="usage" aria-hidden="true">
                                <?php for ($call = 1; $call <= $freeCalls; $call++): ?>
                                    <span <?= $call <= $usedCalls ? 'class="is-used"' : '' ?>></span>
                                <?php endfor; ?>
                            </div>
                            <p><?= $usedCalls ?> van <?= $freeCalls ?> oproepen gebruikt</p>
                            <p class="card__row">
                                Einddatum
                                <strong><?= $endDate->format('j') . ' ' . $months[(int) $endDate->format('n')] . ' ' . $endDate->format('Y') ?></strong>
                            </p>
                            <?php if ($status === 'pending'): ?>
                                <?php
                                $pricing = MembershipPricing::calculate(
                                    (float) $membership['base_price_excl_vat'],
                                    (float) $membership['discount_percent'],
                                    (float) $membership['vat_percent']
                                );
                                ?>
                                <p class="card__row">
                                    Te betalen
                                    <strong>&euro; <?= number_format($pricing['amount_incl_vat'], 2, ',', '.') ?> incl. btw</strong>
                                </p>
                                <form method="post" action="../public/customer/pay.php">
                                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">
                                    <input type="hidden" name="membership_id" value="<?= (int) $membership['id'] ?>">
                                    <button class="btn card__action" type="submit">Betalen</button>
                                </form>
                            <?php endif; ?>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php elseif ($error === ''): ?>
                <p>Je hebt nog geen lidmaatschap.</p>
            <?php endif; ?>
        </div>

<?php require dirname(__DIR__) . '/includes/footer.php'; ?>

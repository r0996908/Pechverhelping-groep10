<?php

use App\Models\Customer;
use App\Models\Membership;
use App\Services\Auth;
use App\Services\Csrf;

require dirname(__DIR__) . '/vendor/autoload.php';

Auth::requireRole('admin');
$csrfToken = Csrf::getToken();

$customers = [];
$error = '';

try {
    Membership::expireOutdated();
    $customers = Customer::findAllWithStats();
} catch (\PDOException | \RuntimeException $exception) {
    error_log($exception->getMessage());
    $error = 'De klanten konden niet worden geladen. Probeer het later opnieuw.';
}

// Nederlandse tekst voor de statussen uit de databank
$statusLabels = ['pending' => 'In behandeling', 'active' => 'Actief', 'expired' => 'Vervallen', 'cancelled' => 'Geannuleerd'];

$pageTitle = 'Klanten';
$basePath = '../';
$navItems = require dirname(__DIR__) . '/includes/admin-nav.php';
$showLogout = true;

require dirname(__DIR__) . '/includes/header.php';
?>
        <div class="page__head">
            <h1>Klanten</h1>
        </div>

        <?php if ($error !== ''): ?>
            <?php require dirname(__DIR__) . '/includes/alert.php'; ?>
        <?php elseif ($customers === []): ?>
            <p>Er zijn nog geen klanten.</p>
        <?php else: ?>
            <div class="card">
                <table class="table" aria-label="Klanten">
                    <thead>
                        <tr>
                            <th scope="col">Naam</th>
                            <th scope="col">E-mail</th>
                            <th scope="col">Voertuigen en lidmaatschap</th>
                            <th scope="col">Oproepen</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($customers as $customer): ?>
                            <tr>
                                <td data-label="Naam"><?= htmlspecialchars($customer->getFullName(), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></td>
                                <td data-label="E-mail"><?= htmlspecialchars($customer->getEmail(), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></td>
                                <td data-label="Voertuigen">
                                    <?php if ($customer->getVehicles() === []): ?>
                                        Geen voertuigen
                                    <?php else: ?>
                                        <ul class="vehicle-list">
                                            <?php foreach ($customer->getVehicles() as $vehicle): ?>
                                                <?php $status = $vehicle['membership_status']; ?>
                                                <li>
                                                    <span class="plate"><?= htmlspecialchars($vehicle['license_plate'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></span>
                                                    <?= htmlspecialchars($vehicle['brand'] . ' ' . $vehicle['model'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>
                                                    <?php if ($status === null): ?>
                                                        <span class="badge">Geen lidmaatschap</span>
                                                    <?php else: ?>
                                                        <span class="badge badge--<?= htmlspecialchars($status, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>"><?= htmlspecialchars($statusLabels[$status] ?? $status, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></span>
                                                    <?php endif; ?>
                                                </li>
                                            <?php endforeach; ?>
                                        </ul>
                                    <?php endif; ?>
                                </td>
                                <td data-label="Oproepen"><?= $customer->getCallCount() ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>

<?php require dirname(__DIR__) . '/includes/footer.php'; ?>

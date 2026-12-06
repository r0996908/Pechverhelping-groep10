<?php

use App\Models\Customer;
use App\Models\Vehicle;
use App\Services\Auth;

require dirname(__DIR__) . '/vendor/autoload.php';

Auth::requireRole('customer');
$customerId = Auth::getUserId();

if (!Customer::hasBillingAddress($customerId)) {
    header('Location: ../billing-address.php', true, 303);
    exit;
}

$vehicles = Vehicle::findByCustomer($customerId);
$csrfToken = Auth::getCsrfToken();
?>
<!DOCTYPE html>
<html lang="nl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mijn voertuigen</title>
</head>
<body>
    <main>
        <h1>Mijn voertuigen</h1>
        <p><a href="vehicle-form.php">Voertuig toevoegen</a></p>
        <p><a href="index.php">Terug naar klantdashboard</a></p>

        <p id="vehicle-message" role="alert" aria-live="polite"></p>

        <?php if ($vehicles === []): ?>
            <p>Je hebt nog geen voertuigen toegevoegd.</p>
        <?php else: ?>
            <table>
                <thead>
                    <tr>
                        <th>Nummerplaat</th>
                        <th>Merk</th>
                        <th>Model</th>
                        <th>Bouwjaar</th>
                        <th>Kleur</th>
                        <th>Acties</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($vehicles as $vehicle): ?>
                        <tr data-vehicle-id="<?= (int) $vehicle['id'] ?>">
                            <td><?= htmlspecialchars((string) $vehicle['license_plate'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></td>
                            <td><?= htmlspecialchars((string) $vehicle['brand'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></td>
                            <td><?= htmlspecialchars((string) $vehicle['model'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></td>
                            <td><?= $vehicle['build_year'] !== null ? (int) $vehicle['build_year'] : '-' ?></td>
                            <td><?= htmlspecialchars((string) ($vehicle['color'] ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?: '-' ?></td>
                            <td>
                                <a href="vehicle-form.php?id=<?= (int) $vehicle['id'] ?>">Bewerken</a>
                                <button type="button" class="delete-vehicle">Verwijderen</button>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </main>

    <script src="js/vehicles.js" defer></script>
    <script>
        window.vehicleDeleteConfig = {
            csrfToken: <?= json_encode($csrfToken, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>
        };
    </script>
</body>
</html>

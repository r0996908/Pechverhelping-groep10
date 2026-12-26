<?php

use App\Models\Membership;
use App\Models\Vehicle;
use App\Services\Auth;
use App\Services\MembershipPricing;

require dirname(__DIR__, 2) . '/vendor/autoload.php';

Auth::requireRole('customer');
$customerId = Auth::getUserId();
$error = '';
$plate = isset($_GET['plate']) && is_string($_GET['plate']) ? trim($_GET['plate']) : '';

$returnTo = 'new-call.php';
if (isset($_GET['return_to']) && is_string($_GET['return_to'])) {
    $requestedReturn = trim($_GET['return_to']);
    if ($requestedReturn === 'customer/new-call.php') {
        $returnTo = 'new-call.php';
    }
}

$vehicle = $plate === '' ? null : Vehicle::findByLicensePlateForCustomer($customerId, $plate);
$vehicles = Vehicle::findByCustomer($customerId);

$membershipNumber = Membership::countForCustomer($customerId) + 1;
$pricing = MembershipPricing::calculate($membershipNumber);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrfToken = $_POST['csrf_token'] ?? '';
    $postedVehicleId = $_POST['vehicle_id'] ?? '';

    if (!is_string($csrfToken) || !Auth::isCsrfTokenValid($csrfToken)) {
        $error = 'Je sessie is verlopen. Vernieuw de pagina en probeer opnieuw.';
    } elseif (!is_string($postedVehicleId) || !preg_match('/^[1-9]\d{0,10}$/', $postedVehicleId)) {
        $error = 'Selecteer een geldig voertuig.';
    } else {
        $selectedVehicleId = (int) $postedVehicleId;
        $vehicle = null;
        foreach ($vehicles as $ownedVehicle) {
            if ((int) $ownedVehicle['id'] === $selectedVehicleId) {
                $vehicle = $ownedVehicle;
                break;
            }
        }

        if ($vehicle === null) {
            $error = 'Dit voertuig hoort niet bij jouw account.';
        } else {
            try {
                Membership::create($customerId, (int) $vehicle['id']);
                $redirectUrl = $returnTo
                    . '?plate=' . rawurlencode((string) $vehicle['license_plate'])
                    . '&membership=active';
                header('Location: ' . $redirectUrl, true, 303);
                exit;
            } catch (\InvalidArgumentException $exception) {
                $error = $exception->getMessage();
            } catch (\PDOException | \RuntimeException $exception) {
                error_log($exception->getMessage());
                $error = 'Het lidmaatschap kon niet worden aangemaakt. Probeer het opnieuw.';
            }
        }
    }
}

$csrfToken = Auth::getCsrfToken();
?>
<!DOCTYPE html>
<html lang="nl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Lid worden</title>
</head>
<body>
    <main>
        <h1>Lid worden</h1>

        <?php if ($error !== ''): ?>
            <p role="alert"><?= htmlspecialchars($error, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></p>
        <?php endif; ?>

        <?php if ($vehicles === []): ?>
            <p>Je hebt nog geen voertuigen in jouw account.</p>
        <?php else: ?>
            <p>
                Prijs voor dit lidmaatschap:
                €<?= number_format($pricing['price_excl_vat_cents'] / 100, 2, ',', '.') ?> exclusief btw
                <?php if ($pricing['discount_percent'] > 0): ?>
                    (<?= number_format($pricing['discount_percent'], 0) ?>% korting)
                <?php endif; ?>
            </p>

            <form method="post" action="become-member.php?return_to=customer/new-call.php">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">
                <label for="vehicle_id">Voertuig</label>
                <select id="vehicle_id" name="vehicle_id" required>
                    <option value="">Kies een voertuig</option>
                    <?php foreach ($vehicles as $ownedVehicle): ?>
                        <?php
                        $hasActiveMembership = Membership::hasActive(
                            $customerId,
                            (int) $ownedVehicle['id']
                        );
                        ?>
                        <option
                            value="<?= (int) $ownedVehicle['id'] ?>"
                            <?= $plate !== '' && strcasecmp($plate, (string) $ownedVehicle['license_plate']) === 0 ? 'selected' : '' ?>
                            <?= $hasActiveMembership ? 'disabled' : '' ?>
                        >
                            <?= htmlspecialchars((string) $ownedVehicle['license_plate'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>
                            - <?= htmlspecialchars((string) $ownedVehicle['brand'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>
                            <?= htmlspecialchars((string) $ownedVehicle['model'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>
                            <?= $hasActiveMembership ? '(al actief lidmaatschap)' : '' ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <button type="submit">Lidmaatschap aanmaken</button>
            </form>
        <?php endif; ?>
    </main>
</body>
</html>

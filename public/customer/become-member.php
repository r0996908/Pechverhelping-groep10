<?php

use App\Models\Membership;
use App\Models\Vehicle;
use App\Services\Auth;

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

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrfToken = $_POST['csrf_token'] ?? '';
    $postedPlate = $_POST['plate'] ?? '';

    if (!is_string($csrfToken) || !Auth::isCsrfTokenValid($csrfToken)) {
        $error = 'Je sessie is verlopen. Vernieuw de pagina en probeer opnieuw.';
    } elseif (!is_string($postedPlate)) {
        $error = 'Vul een geldige nummerplaat in.';
    } else {
        $vehicle = Vehicle::findByLicensePlateForCustomer($customerId, $postedPlate);
        if ($vehicle === null) {
            $error = 'Dit voertuig hoort niet bij jouw account.';
        } else {
            try {
                $membership = Membership::createForVehicle($customerId, (int) $vehicle['id']);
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

        <?php if ($vehicle === null): ?>
            <p>Dit voertuig werd niet gevonden in jouw account.</p>
            <p><a href="<?= htmlspecialchars($returnTo, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">Terug naar de oproep</a></p>
        <?php else: ?>
            <p>
                <?= htmlspecialchars((string) $vehicle['license_plate'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>
                -
                <?= htmlspecialchars((string) $vehicle['brand'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>
                <?= htmlspecialchars((string) $vehicle['model'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>
            </p>
            <p>Een lidmaatschap kost €200 exclusief btw voor het eerste voertuig. Voor een extra voertuig krijg je 15% korting.</p>

            <form method="post" action="become-member.php?plate=<?= rawurlencode($plate) ?>&return_to=customer/new-call.php">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">
                <input type="hidden" name="plate" value="<?= htmlspecialchars((string) $vehicle['license_plate'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">
                <button type="submit">Lidmaatschap aanmaken</button>
            </form>
        <?php endif; ?>
    </main>
</body>
</html>

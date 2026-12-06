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

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$vehicle = null;
if ($id !== false && $id !== null) {
    $vehicle = Vehicle::findByIdAndCustomer((int) $id, $customerId);
    if ($vehicle === null) {
        http_response_code(404);
        exit('Voertuig niet gevonden.');
    }
}

$error = '';
$licensePlate = $vehicle['license_plate'] ?? '';
$brand = $vehicle['brand'] ?? '';
$model = $vehicle['model'] ?? '';
$buildYear = $vehicle['build_year'] ?? '';
$color = $vehicle['color'] ?? '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrfToken = $_POST['csrf_token'] ?? '';
    $licensePlate = $_POST['license_plate'] ?? '';
    $brand = $_POST['brand'] ?? '';
    $model = $_POST['model'] ?? '';
    $buildYear = $_POST['build_year'] ?? '';
    $color = $_POST['color'] ?? '';

    if (!is_string($csrfToken) || !Auth::isCsrfTokenValid($csrfToken)) {
        $error = 'Je sessie is verlopen. Vernieuw de pagina en probeer opnieuw.';
    } elseif (
        !is_string($licensePlate)
        || !is_string($brand)
        || !is_string($model)
        || !is_string($buildYear)
        || !is_string($color)
    ) {
        $error = 'Vul alle voertuiggegevens geldig in.';
    } else {
        $licensePlate = trim($licensePlate);
        $brand = trim($brand);
        $model = trim($model);
        $buildYear = trim($buildYear);
        $color = trim($color);
        $buildYearValue = $buildYear === '' ? null : filter_var($buildYear, FILTER_VALIDATE_INT);

        if ($licensePlate === '' || $brand === '' || $model === '') {
            $error = 'Nummerplaat, merk en model zijn verplicht.';
        } elseif ($buildYearValue === false) {
            $error = 'Het bouwjaar is ongeldig.';
        } elseif ($buildYearValue !== null && ($buildYearValue < 1886 || $buildYearValue > (int) date('Y') + 1)) {
            $error = 'Het bouwjaar is ongeldig.';
        } else {
            try {
                if ($vehicle !== null) {
                    $saved = Vehicle::update(
                        (int) $vehicle['id'],
                        $customerId,
                        $licensePlate,
                        $brand,
                        $model,
                        $buildYearValue,
                        $color === '' ? null : $color
                    );
                    if (!$saved) {
                        $error = 'Dit voertuig behoort niet tot jouw account.';
                    } else {
                        header('Location: vehicles.php', true, 303);
                        exit;
                    }
                } else {
                    Vehicle::create(
                        $customerId,
                        $licensePlate,
                        $brand,
                        $model,
                        $buildYearValue,
                        $color === '' ? null : $color
                    );
                    header('Location: vehicles.php', true, 303);
                    exit;
                }
            } catch (\PDOException $exception) {
                if (Vehicle::isUniqueViolation($exception)) {
                    $error = 'Deze nummerplaat bestaat al.';
                } else {
                    error_log($exception->getMessage());
                    $error = 'Het voertuig kon niet worden opgeslagen. Probeer het opnieuw.';
                }
            }
        }
    }
}

$csrfToken = Auth::getCsrfToken();
$pageTitle = $vehicle === null ? 'Voertuig toevoegen' : 'Voertuig bewerken';
?>
<!DOCTYPE html>
<html lang="nl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($pageTitle, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></title>
</head>
<body>
    <main>
        <h1><?= htmlspecialchars($pageTitle, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></h1>

        <?php if ($error !== ''): ?>
            <p role="alert"><?= htmlspecialchars($error, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></p>
        <?php endif; ?>

        <form method="post" action="vehicle-form.php<?= $vehicle !== null ? '?id=' . (int) $vehicle['id'] : '' ?>">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">

            <label for="license_plate">Nummerplaat</label>
            <input id="license_plate" name="license_plate" maxlength="15" value="<?= htmlspecialchars((string) $licensePlate, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>" required>

            <label for="brand">Merk</label>
            <input id="brand" name="brand" maxlength="50" value="<?= htmlspecialchars((string) $brand, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>" required>

            <label for="model">Model</label>
            <input id="model" name="model" maxlength="50" value="<?= htmlspecialchars((string) $model, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>" required>

            <label for="build_year">Bouwjaar</label>
            <input id="build_year" name="build_year" type="number" min="1886" max="<?= (int) date('Y') + 1 ?>" value="<?= htmlspecialchars((string) $buildYear, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">

            <label for="color">Kleur</label>
            <input id="color" name="color" maxlength="30" value="<?= htmlspecialchars((string) $color, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">

            <button type="submit">Opslaan</button>
            <a href="vehicles.php">Annuleren</a>
        </form>
    </main>
</body>
</html>

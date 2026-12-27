<?php

use App\Models\Region;
use App\Services\Auth;
use App\Services\Csrf;
use App\Services\Validator;

require dirname(__DIR__) . '/vendor/autoload.php';

Auth::requireRole('admin');

const ERROR_MESSAGES = [
    'session' => 'Je sessie was verlopen. Probeer het opnieuw.',
    'used' => 'Deze regio heeft nog pechverhelpers of oproepen en kan niet worden verwijderd.',
    'failed' => 'De regio kon niet worden verwijderd. Probeer het later opnieuw.',
];

// Zonder id: een nieuwe regio. Met id: een bestaande regio bewerken.
$isNew = !isset($_GET['id']);
$regionId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$region = null;
$regions = [];
$errorCode = $_GET['error'] ?? '';
$error = is_string($errorCode) ? (ERROR_MESSAGES[$errorCode] ?? '') : '';

try {
    $regions = Region::findAll();
    $region = is_int($regionId) ? Region::findById($regionId) : null;

    if (!$isNew && $region === null) {
        http_response_code(404);
        $error = 'Deze regio bestaat niet.';
    }
    $canEdit = $isNew || $region !== null;
} catch (\PDOException | \RuntimeException $exception) {
    error_log($exception->getMessage());
    http_response_code(500);
    $error = 'De regio kon niet worden geladen. Probeer het later opnieuw.';
    $canEdit = false;
}

$validator = new Validator([
    'name' => $region === null ? '' : $region->getName(),
    'postal_codes' => $region === null ? '' : implode(', ', $region->getPostalCodes()),
]);

if ($canEdit && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $validator = new Validator($_POST);
    $validator->checkText('name', 50);
    $name = $validator->getValue('name');

    // Eén tekstveld met alle postcodes: splits op spaties, komma's en nieuwe regels
    $postalCodes = array_unique(preg_split('/[\s,;]+/', $validator->getValue('postal_codes'), -1, PREG_SPLIT_NO_EMPTY));
    $invalidCodes = array_filter(
        $postalCodes,
        static fn (string $postalCode): bool => !Validator::isBelgianPostalCode($postalCode)
    );

    if ($postalCodes === []) {
        $validator->addError('postal_codes', 'Vul minstens één postcode in.');
    } elseif ($invalidCodes !== []) {
        $validator->addError(
            'postal_codes',
            'Een postcode heeft 4 cijfers. Controleer: ' . implode(', ', $invalidCodes) . '.'
        );
    }

    // Een naam en een postcode mogen maar bij één regio horen
    foreach ($regions as $otherRegion) {
        if ($region !== null && $otherRegion->getId() === $region->getId()) {
            continue;
        }

        $takenCodes = array_intersect($postalCodes, $otherRegion->getPostalCodes());
        if ($takenCodes !== []) {
            $validator->addError(
                'postal_codes',
                'Deze postcodes horen al bij ' . $otherRegion->getName() . ': ' . implode(', ', $takenCodes) . '.'
            );
        }
        if (strcasecmp($name, $otherRegion->getName()) === 0) {
            $validator->addError('name', 'Er bestaat al een regio met deze naam.');
        }
    }

    if (!Csrf::isValid($_POST['csrf_token'] ?? '')) {
        $error = 'Je sessie is verlopen. Vernieuw de pagina en probeer opnieuw.';
    } elseif (!$validator->isValid()) {
        $error = Validator::ERROR_SUMMARY;
    } else {
        try {
            if ($region === null) {
                Region::create($name, $postalCodes);
            } else {
                Region::update($region->getId(), $name, $postalCodes);
            }

            header('Location: regions.php?success=saved', true, 303);
            exit;
        } catch (\PDOException | \RuntimeException $exception) {
            error_log($exception->getMessage());
            $error = 'De regio kon niet worden bewaard. Controleer of de naam en de postcodes nog vrij zijn.';
        }
    }
}

$csrfToken = Csrf::getToken();

$pageTitle = $isNew ? 'Regio toevoegen' : 'Regio bewerken';
$basePath = '../';
$navItems = require dirname(__DIR__) . '/includes/admin-nav.php';
$showLogout = true;
$pageScript = 'js/form.js';

require dirname(__DIR__) . '/includes/header.php';
?>
        <div class="page__head">
            <h1><?= $pageTitle ?></h1>
        </div>

        <div class="stack">
            <?php require dirname(__DIR__) . '/includes/alert.php'; ?>

            <?php if ($canEdit): ?>
                <form class="card form" method="post" action="region-form.php<?= $region === null ? '' : '?id=' . $region->getId() ?>">
                    <input
                        type="hidden"
                        name="csrf_token"
                        value="<?= htmlspecialchars($csrfToken, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>"
                    >

                    <?php
                    $field = ['name' => 'name', 'label' => 'Naam', 'maxlength' => 50];
                    require dirname(__DIR__) . '/includes/field.php';
                    ?>

                    <div class="form__field">
                        <label for="postal_codes">Postcodes, met een komma ertussen</label>
                        <textarea id="postal_codes" name="postal_codes" rows="4" aria-describedby="postal_codes-error" <?= $validator->hasError('postal_codes') ? 'aria-invalid="true"' : '' ?> required><?= htmlspecialchars($validator->getValue('postal_codes'), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></textarea>
                        <?php
                        $fieldName = 'postal_codes';
                        require dirname(__DIR__) . '/includes/field-error.php';
                        ?>
                    </div>

                    <button class="btn btn--primary" type="submit">Regio bewaren</button>
                </form>
            <?php endif; ?>

            <?php if ($region !== null): ?>
                <details class="confirm">
                    <summary class="btn btn--outline">Regio verwijderen</summary>
                    <form method="post" action="region-delete.php">
                        <p>Weet je het zeker? De regio en haar postcodes verdwijnen. Je kunt dit niet ongedaan maken.</p>
                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">
                        <input type="hidden" name="region_id" value="<?= $region->getId() ?>">
                        <button class="btn btn--primary" type="submit">Ja, verwijder <?= htmlspecialchars($region->getName(), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></button>
                    </form>
                </details>
            <?php endif; ?>

            <p><a href="regions.php">Terug naar alle regio's</a></p>
        </div>

<?php require dirname(__DIR__) . '/includes/footer.php'; ?>

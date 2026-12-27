<?php

use App\Models\Region;
use App\Services\Auth;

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

$name = $region === null ? '' : $region->getName();
$postalCodesText = $region === null ? '' : implode(', ', $region->getPostalCodes());

if ($canEdit && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrfToken = $_POST['csrf_token'] ?? '';
    $postedName = $_POST['name'] ?? '';
    $postedCodes = $_POST['postal_codes'] ?? '';
    $name = is_string($postedName) ? trim($postedName) : '';
    $postalCodesText = is_string($postedCodes) ? trim($postedCodes) : '';

    // Eén tekstveld met alle postcodes: splits op spaties, komma's en nieuwe regels
    $postalCodes = array_unique(preg_split('/[\s,;]+/', $postalCodesText, -1, PREG_SPLIT_NO_EMPTY));
    $invalidCodes = array_filter(
        $postalCodes,
        static fn (string $postalCode): bool => preg_match('/^[1-9][0-9]{3}$/D', $postalCode) !== 1
    );

    if (!is_string($csrfToken) || !Auth::isCsrfTokenValid($csrfToken)) {
        $error = 'Je sessie is verlopen. Vernieuw de pagina en probeer opnieuw.';
    } elseif (preg_match('/^.{1,50}$/u', $name) !== 1) {
        $error = 'Vul een naam in van maximaal 50 tekens.';
    } elseif ($postalCodes === []) {
        $error = 'Vul minstens één postcode in.';
    } elseif ($invalidCodes !== []) {
        $error = 'Een postcode heeft 4 cijfers. Controleer: ' . implode(', ', $invalidCodes) . '.';
    } else {
        // Een naam en een postcode mogen maar bij één regio horen
        $error = '';
        foreach ($regions as $otherRegion) {
            if ($region !== null && $otherRegion->getId() === $region->getId()) {
                continue;
            }

            $takenCodes = array_intersect($postalCodes, $otherRegion->getPostalCodes());
            if ($takenCodes !== []) {
                $error = 'Deze postcodes horen al bij ' . $otherRegion->getName() . ': ' . implode(', ', $takenCodes) . '.';
                break;
            }
            if (strcasecmp($name, $otherRegion->getName()) === 0) {
                $error = 'Er bestaat al een regio met deze naam.';
                break;
            }
        }
    }

    if ($error === '') {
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

$csrfToken = Auth::getCsrfToken();

$pageTitle = $isNew ? 'Regio toevoegen' : 'Regio bewerken';
$basePath = '../';
$navItems = ['admin/index.php' => 'Overzicht', 'admin/technicians.php' => 'Pechverhelpers'];
$showLogout = true;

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

                    <label for="name">Naam</label>
                    <input id="name" name="name" value="<?= htmlspecialchars($name, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>" maxlength="50" autocomplete="off" required>

                    <label for="postal_codes">Postcodes, met een komma ertussen</label>
                    <textarea id="postal_codes" name="postal_codes" rows="4" required><?= htmlspecialchars($postalCodesText, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></textarea>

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

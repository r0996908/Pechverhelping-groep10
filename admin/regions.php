<?php

use App\Models\Region;
use App\Services\Auth;

require dirname(__DIR__) . '/vendor/autoload.php';

Auth::requireRole('admin');
$csrfToken = Auth::getCsrfToken();

const SUCCESS_MESSAGES = [
    'saved' => 'De regio is bewaard.',
    'deleted' => 'De regio is verwijderd.',
];

$regions = [];
$error = '';
$successCode = $_GET['success'] ?? '';
$success = is_string($successCode) ? (SUCCESS_MESSAGES[$successCode] ?? '') : '';

try {
    $regions = Region::findAll();
} catch (\PDOException | \RuntimeException $exception) {
    error_log($exception->getMessage());
    $error = 'De regio\'s konden niet worden geladen. Probeer het later opnieuw.';
}

$pageTitle = 'Regio\'s';
$basePath = '../';
$navItems = ['admin/index.php' => 'Overzicht', 'admin/technicians.php' => 'Pechverhelpers'];
$showLogout = true;

require dirname(__DIR__) . '/includes/header.php';
?>
        <div class="page__head">
            <h1>Regio's</h1>
            <p>De postcodes bepalen welke pechverhelpers een oproep zien.</p>
        </div>

        <div class="stack">
            <?php if ($success !== ''): ?>
                <p class="alert alert--success" role="status"><?= htmlspecialchars($success, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></p>
            <?php endif; ?>

            <?php require dirname(__DIR__) . '/includes/alert.php'; ?>

            <?php if ($error === ''): ?>
                <section class="card">
                    <div class="card__header">
                        <h2 class="card__title">Regio's</h2>
                        <a class="btn" href="region-form.php">Regio toevoegen</a>
                    </div>

                    <?php if ($regions === []): ?>
                        <p>Er zijn nog geen regio's.</p>
                    <?php else: ?>
                        <table class="table" aria-label="Regio's">
                            <thead>
                                <tr>
                                    <th scope="col">Regio</th>
                                    <th scope="col">Postcodes</th>
                                    <th scope="col">Pechverhelpers</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($regions as $region): ?>
                                    <tr>
                                        <td data-label="Regio"><a href="region-form.php?id=<?= $region->getId() ?>"><?= htmlspecialchars($region->getName(), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></a></td>
                                        <td data-label="Postcodes"><?= htmlspecialchars(implode(', ', $region->getPostalCodes()), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></td>
                                        <td data-label="Pechverhelpers"><?= $region->getTechnicianCount() ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    <?php endif; ?>
                </section>
            <?php endif; ?>
        </div>

<?php require dirname(__DIR__) . '/includes/footer.php'; ?>

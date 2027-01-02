<?php

use App\Models\Technician;
use App\Services\Auth;
use App\Services\Csrf;
use App\Services\Money;

require dirname(__DIR__) . '/vendor/autoload.php';

Auth::requireRole('admin');
$csrfToken = Csrf::getToken();

$technicians = [];
$error = '';
$isCreated = isset($_GET['created']);

try {
    $technicians = Technician::findAllWithStats();
} catch (\PDOException | \RuntimeException $exception) {
    error_log($exception->getMessage());
    $error = 'De pechverhelpers konden niet worden geladen. Probeer het later opnieuw.';
}

$pageTitle = 'Pechverhelpers';
$basePath = '../';
$navItems = require dirname(__DIR__) . '/includes/admin-nav.php';
$activePage = 'admin/technicians.php';
$showLogout = true;

require dirname(__DIR__) . '/includes/header.php';
?>
        <div class="page__head">
            <h1>Pechverhelpers</h1>
        </div>

        <div class="stack">
            <?php if ($isCreated): ?>
                <p class="alert alert--success" role="status">De pechverhelper is toegevoegd en kan nu inloggen.</p>
            <?php endif; ?>

            <?php require dirname(__DIR__) . '/includes/alert.php'; ?>

            <?php if ($error === ''): ?>
                <section class="card">
                    <div class="card__header">
                        <h2 class="card__title">Pechverhelpers</h2>
                        <a class="btn" href="technician-new.php">Pechverhelper toevoegen</a>
                    </div>

                    <?php if ($technicians === []): ?>
                        <p>Er zijn nog geen pechverhelpers.</p>
                    <?php else: ?>
                        <table class="table" aria-label="Pechverhelpers">
                            <thead>
                                <tr>
                                    <th scope="col">Naam</th>
                                    <th scope="col">Regio</th>
                                    <th scope="col">Beschikbaar</th>
                                    <th scope="col">Afgehandeld</th>
                                    <th scope="col">Uitbetaald</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($technicians as $technician): ?>
                                    <tr>
                                        <td data-label="Naam"><?= htmlspecialchars($technician->getFullName(), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></td>
                                        <td data-label="Regio"><?= htmlspecialchars($technician->getRegionName(), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></td>
                                        <td data-label="Beschikbaar"><span class="badge badge--<?= htmlspecialchars($technician->getAvailability(), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>"><?= htmlspecialchars($technician->getAvailabilityLabel(), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></span></td>
                                        <td data-label="Afgehandeld"><?= $technician->getCompletedCalls() ?></td>
                                        <td data-label="Uitbetaald"><?= Money::format($technician->getTotalPayout()) ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    <?php endif; ?>
                </section>
            <?php endif; ?>
        </div>

<?php require dirname(__DIR__) . '/includes/footer.php'; ?>

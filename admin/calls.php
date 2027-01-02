<?php

use App\Models\BreakdownCall;
use App\Services\Auth;
use App\Services\Csrf;

require dirname(__DIR__) . '/vendor/autoload.php';

Auth::requireRole('admin');
$csrfToken = Csrf::getToken();

$calls = [];
$error = '';

try {
    $calls = BreakdownCall::findAll();
} catch (\PDOException | \RuntimeException $exception) {
    error_log($exception->getMessage());
    $error = 'De oproepen konden niet worden geladen. Probeer het later opnieuw.';
}

$pageTitle = 'Alle oproepen';
$basePath = '../';
$navItems = require dirname(__DIR__) . '/includes/admin-nav.php';
$showLogout = true;

require dirname(__DIR__) . '/includes/header.php';
?>
        <div class="page__head">
            <h1>Alle oproepen</h1>
            <p>Klik op een dossier om alle details te zien.</p>
        </div>

        <?php if ($error !== ''): ?>
            <?php require dirname(__DIR__) . '/includes/alert.php'; ?>
        <?php elseif ($calls === []): ?>
            <p>Er zijn nog geen oproepen.</p>
        <?php else: ?>
            <div class="card">
                <table class="table" aria-label="Alle oproepen">
                    <thead>
                        <tr>
                            <th scope="col">Dossier</th>
                            <th scope="col">Datum</th>
                            <th scope="col">Klant</th>
                            <th scope="col">Regio</th>
                            <th scope="col">Pechverhelper</th>
                            <th scope="col">Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($calls as $call): ?>
                            <tr>
                                <td data-label="Dossier"><a href="call.php?id=<?= $call->getId() ?>"><?= htmlspecialchars($call->getDossierNumber(), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></a></td>
                                <td data-label="Datum"><?= $call->getCreatedAt()->format('d/m/Y') ?></td>
                                <td data-label="Klant"><?= htmlspecialchars($call->getCustomerName(), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></td>
                                <td data-label="Regio"><?= htmlspecialchars($call->getRegionName(), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></td>
                                <td data-label="Pechverhelper"><?= htmlspecialchars($call->getTechnicianName() ?? 'Nog niemand', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></td>
                                <td data-label="Status"><span class="badge badge--<?= htmlspecialchars($call->getStatus(), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>"><?= htmlspecialchars($call->getStatusLabel(), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></span></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>

<?php require dirname(__DIR__) . '/includes/footer.php'; ?>

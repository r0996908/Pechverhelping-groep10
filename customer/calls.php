<?php

use App\Models\BreakdownCall;
use App\Services\Auth;
use App\Services\Csrf;

require dirname(__DIR__) . '/vendor/autoload.php';

Auth::requireRole('customer');
$csrfToken = Csrf::getToken();

$calls = [];
$error = '';

try {
    $calls = BreakdownCall::findAllByCustomer(Auth::getUserId());
} catch (\PDOException | \RuntimeException $exception) {
    error_log($exception->getMessage());
    $error = 'Je oproepen konden niet worden geladen. Probeer het later opnieuw.';
}

$pageTitle = 'Mijn oproepen';
$basePath = '../';
$navItems = ['customer/index.php' => 'Overzicht', 'customer/memberships.php' => 'Mijn lidmaatschappen'];
$showLogout = true;

require dirname(__DIR__) . '/includes/header.php';
?>
        <div class="page__head">
            <h1>Mijn oproepen</h1>
            <p>Klik op een dossier om het verloop te zien.</p>
        </div>

        <?php if ($error !== ''): ?>
            <?php require dirname(__DIR__) . '/includes/alert.php'; ?>
        <?php elseif ($calls === []): ?>
            <p>Je hebt nog geen oproepen.</p>
        <?php else: ?>
            <div class="card">
                <table class="table" aria-label="Mijn oproepen">
                    <thead>
                        <tr>
                            <th scope="col">Dossier</th>
                            <th scope="col">Datum</th>
                            <th scope="col">Voertuig</th>
                            <th scope="col">Probleem</th>
                            <th scope="col">Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($calls as $call): ?>
                            <tr>
                                <td data-label="Dossier"><a href="call.php?id=<?= $call->getId() ?>"><?= htmlspecialchars($call->getDossierNumber(), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></a></td>
                                <td data-label="Datum"><?= $call->getCreatedAt()->format('d/m/Y') ?></td>
                                <td data-label="Voertuig"><?= htmlspecialchars($call->getVehicleName() . ', ' . $call->getLicensePlate(), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></td>
                                <td data-label="Probleem"><?= htmlspecialchars($call->getProblem(), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></td>
                                <td data-label="Status"><span class="badge badge--<?= htmlspecialchars($call->getStatus(), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>"><?= htmlspecialchars($call->getStatusLabel(), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></span></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>

<?php require dirname(__DIR__) . '/includes/footer.php'; ?>

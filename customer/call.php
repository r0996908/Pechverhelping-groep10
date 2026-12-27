<?php

use App\Models\BreakdownCall;
use App\Services\Auth;

require dirname(__DIR__) . '/vendor/autoload.php';

Auth::requireRole('customer');
$csrfToken = Auth::getCsrfToken();

$call = null;
$error = '';
$callId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);

try {
    $call = is_int($callId) ? BreakdownCall::findByIdForCustomer($callId, Auth::getUserId()) : null;

    if ($call === null) {
        http_response_code(404);
        $error = 'Deze oproep bestaat niet of is niet van jou.';
    }
} catch (\PDOException | \RuntimeException $exception) {
    error_log($exception->getMessage());
    http_response_code(500);
    $error = 'De oproep kon niet worden geladen. Probeer het later opnieuw.';
}

$isLive = $call !== null && !$call->isClosed();

$pageTitle = $call === null ? 'Oproep' : 'Oproep ' . $call->getDossierNumber();
$basePath = '../';
$navItems = ['customer/index.php' => 'Overzicht', 'customer/memberships.php' => 'Mijn lidmaatschappen'];
$showLogout = true;
$pageScript = $isLive ? 'js/call-status.js' : '';

require dirname(__DIR__) . '/includes/header.php';
?>
        <div class="page__head">
            <h1><?= htmlspecialchars($pageTitle, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></h1>
            <?php if ($isLive): ?>
                <p id="refresh-info">Deze pagina ververst vanzelf.</p>
            <?php endif; ?>
        </div>

        <?php if ($call === null): ?>
            <?php require dirname(__DIR__) . '/includes/alert.php'; ?>
        <?php else: ?>
            <div class="columns" id="call-status" data-call-id="<?= $call->getId() ?>">
                <section class="card">
                    <div class="card__header">
                        <h2 class="card__title">Status</h2>
                        <span class="badge badge--<?= htmlspecialchars($call->getStatus(), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>" id="status-badge"><?= htmlspecialchars($call->getStatusLabel(), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></span>
                    </div>

                    <?php
                    $timeline = $call->getTimeline();
                    require dirname(__DIR__) . '/includes/timeline.php';
                    ?>
                </section>

                <section class="panel">
                    <div role="status">
                        <h2 class="panel__label" id="status-message"><?= htmlspecialchars($call->getCustomerMessage(), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></h2>
                    </div>
                    <p>Regio <?= htmlspecialchars($call->getRegionName(), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></p>
                    <p class="card__row">Voertuig <strong><?= htmlspecialchars($call->getLicensePlate(), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></strong></p>
                    <p class="card__row">Probleem <strong><?= htmlspecialchars($call->getProblem(), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></strong></p>
                    <p class="card__row">Plaats <strong><?= htmlspecialchars($call->getAddress(), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></strong></p>
                </section>
            </div>
        <?php endif; ?>

<?php require dirname(__DIR__) . '/includes/footer.php'; ?>

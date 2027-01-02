<?php

use App\Models\BreakdownCall;
use App\Services\Auth;
use App\Services\Csrf;
use App\Services\Money;

require dirname(__DIR__) . '/vendor/autoload.php';

Auth::requireRole('customer');
$csrfToken = Csrf::getToken();

const ERROR_MESSAGES = [
    'session' => 'Je sessie was verlopen. Probeer het opnieuw.',
    'late' => 'Annuleren kan niet meer. Kijk hieronder hoe ver je oproep staat.',
    'failed' => 'Je oproep kon niet worden geannuleerd. Probeer het opnieuw.',
];

$call = null;
$errorCode = $_GET['error'] ?? '';
$error = is_string($errorCode) ? (ERROR_MESSAGES[$errorCode] ?? '') : '';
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

        <div class="stack">
            <?php require dirname(__DIR__) . '/includes/alert.php'; ?>

            <?php if ($call !== null): ?>
            <?php endif; ?>
        </div>

        <div class="stack">
            <?php require dirname(__DIR__) . '/includes/alert.php'; ?>

            <?php if ($call !== null): ?>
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
                    <p class="card__row">Kosten <strong><?= $call->getCustomerFee() > 0 ? Money::format($call->getCustomerFee()) . ' excl. btw' : 'Inbegrepen' ?></strong></p>
                    <?php // js/call-status.js vult deze twee aan zodra ze bekend zijn. ?>
                    <p class="card__row" <?= $call->getTechnicianName() === null ? 'hidden' : '' ?>>Pechverhelper <strong data-detail="technicianName"><?= htmlspecialchars((string) $call->getTechnicianName(), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></strong></p>
                    <p class="card__row" <?= $call->getNotes() === null ? 'hidden' : '' ?>>Uitgevoerd <strong class="pre-line" data-detail="notes"><?= htmlspecialchars((string) $call->getNotes(), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></strong></p>

                    <?php if ($call->canBeCancelled()): ?>
                        <details class="confirm panel__action" id="cancel-call">
                            <summary class="btn btn--outline">Oproep annuleren</summary>
                            <form method="post" action="cancel-call.php">
                                <p>Weet je het zeker? Je kunt dit niet ongedaan maken.</p>
                                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">
                                <input type="hidden" name="call_id" value="<?= $call->getId() ?>">
                                <button class="btn btn--primary" type="submit">Ja, annuleer mijn oproep</button>
                            </form>
                        </details>
                    <?php endif; ?>
                </section>
            </div>
            <?php endif; ?>
        </div>

<?php require dirname(__DIR__) . '/includes/footer.php'; ?>

<?php

use App\Models\BreakdownCall;
use App\Services\Auth;

require dirname(__DIR__) . '/vendor/autoload.php';

Auth::requireRole('technician');
$csrfToken = Auth::getCsrfToken();

const ERROR_MESSAGES = [
    'session' => 'Je sessie was verlopen. Probeer het opnieuw.',
    'notes' => 'Schrijf wat je gedaan hebt, in maximaal 2000 tekens.',
    'order' => 'De status is niet gewijzigd. Kijk hieronder wat de volgende stap is.',
    'failed' => 'De status kon niet worden opgeslagen. Probeer het opnieuw.',
];

$call = null;
$errorCode = $_GET['error'] ?? '';
$error = is_string($errorCode) ? (ERROR_MESSAGES[$errorCode] ?? '') : '';
$callId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);

try {
    $call = is_int($callId) ? BreakdownCall::findByIdForTechnician($callId, Auth::getUserId()) : null;

    if ($call === null) {
        http_response_code(404);
        $error = 'Deze oproep bestaat niet of hoort niet bij jou.';
    }
} catch (\PDOException | \RuntimeException $exception) {
    error_log($exception->getMessage());
    http_response_code(500);
    $error = 'De oproep kon niet worden geladen. Probeer het later opnieuw.';
}

$pageTitle = $call === null ? 'Oproep' : 'Oproep ' . $call->getDossierNumber();
$basePath = '../';
$navItems = ['mechanic/index.php' => 'Overzicht'];
$showLogout = true;

require dirname(__DIR__) . '/includes/header.php';
?>
        <div class="page__head">
            <h1><?= htmlspecialchars($pageTitle, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></h1>
        </div>

        <div class="stack">
            <?php require dirname(__DIR__) . '/includes/alert.php'; ?>

            <?php if ($call !== null): ?>
                <div class="columns">
                    <section class="panel">
                        <h2 class="panel__label"><?= $call->getNextStatus() === null ? 'Verloop' : 'Status bijwerken' ?></h2>

                        <ol class="timeline">
                            <?php foreach ($call->getTimeline() as $step): ?>
                                <?php
                                $time = $step['time'];
                                $isCurrent = $step['status'] === $call->getStatus() && $call->getNextStatus() !== null;
                                ?>
                                <li <?= $isCurrent ? 'aria-current="step"' : ($time !== null ? 'class="is-done"' : '') ?>>
                                    <?= htmlspecialchars($step['label'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>
                                    <?php if ($time !== null): ?>
                                        <time datetime="<?= $time->format('Y-m-d\TH:i') ?>"><?= $time->format($time->format('Y-m-d') === date('Y-m-d') ? 'H:i' : 'd/m H:i') ?></time>
                                    <?php endif; ?>
                                </li>
                            <?php endforeach; ?>
                        </ol>

                        <?php if ($call->getNextStatus() !== null): ?>
                            <form class="form panel__action" method="post" action="update-status.php">
                                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">
                                <input type="hidden" name="call_id" value="<?= $call->getId() ?>">

                                <?php if ($call->getNextStatus() === 'completed'): ?>
                                    <label>
                                        Wat heb je gedaan?
                                        <textarea name="notes" rows="1" maxlength="2000" placeholder="Reservewiel gemonteerd." required></textarea>
                                    </label>
                                    <button class="btn btn--primary" type="submit" name="status" value="completed">Dossier afsluiten</button>
                                <?php elseif ($call->getNextStatus() === 'arrived'): ?>
                                    <button class="btn btn--primary" type="submit" name="status" value="arrived">Ik ben aangekomen</button>
                                <?php else: ?>
                                    <button class="btn btn--primary" type="submit" name="status" value="en_route">Ik ben onderweg</button>
                                <?php endif; ?>
                            </form>
                        <?php endif; ?>
                    </section>

                    <section class="panel panel--outline">
                        <h2 class="panel__label">Gegevens</h2>
                        <p class="card__row">Klant <strong><?= htmlspecialchars($call->getCustomerName(), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></strong></p>
                        <p class="card__row">Telefoon <strong><a href="tel:<?= preg_replace('/[^\d+]/', '', $call->getPhone()) ?>"><?= htmlspecialchars($call->getPhone(), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></a></strong></p>
                        <p class="card__row">Voertuig <strong><?= htmlspecialchars($call->getVehicleName(), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></strong></p>
                        <p class="card__row">Nummerplaat <strong><?= htmlspecialchars($call->getLicensePlate(), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></strong></p>
                        <p class="card__row">Probleem <strong><?= htmlspecialchars($call->getProblem(), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></strong></p>
                        <p class="card__row">Plaats <strong><?= htmlspecialchars($call->getAddress(), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></strong></p>
                        <?php if ($call->getStatus() === 'completed'): ?>
                            <p class="card__row">Uitgevoerd <strong><?= nl2br(htmlspecialchars((string) $call->getNotes(), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')) ?></strong></p>
                            <p class="card__row">Uitbetaling <strong>€ <?= number_format((float) $call->getPayout(), 2, ',', '.') ?></strong></p>
                        <?php endif; ?>
                    </section>
                </div>
            <?php endif; ?>
        </div>

<?php require dirname(__DIR__) . '/includes/footer.php'; ?>

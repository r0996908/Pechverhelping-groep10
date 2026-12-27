<?php

use App\Models\BreakdownCall;
use App\Services\Auth;
use App\Services\Csrf;
use App\Services\FormDraft;
use App\Services\Money;
use App\Services\Validator;

require dirname(__DIR__) . '/vendor/autoload.php';

Auth::requireRole('technician');
$csrfToken = Csrf::getToken();

const ERROR_MESSAGES = [
    'session' => 'Je sessie was verlopen. Probeer het opnieuw.',
    'notes' => Validator::ERROR_SUMMARY,
    'order' => 'De status is niet gewijzigd. Kijk hieronder hoe ver de oproep staat.',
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

// Lukte afsluiten niet, dan staat de tekst van de dépanneur er nog
$validator = new Validator(['notes' => $call === null ? '' : FormDraft::take('notes-' . $call->getId())]);
if ($errorCode === 'notes') {
    $validator->checkText('notes', 2000, true);
}

$pageTitle = $call === null ? 'Oproep' : 'Oproep ' . $call->getDossierNumber();
$basePath = '../';
$navItems = ['mechanic/index.php' => 'Overzicht'];
$showLogout = true;
$pageScript = 'js/form.js';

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

                        <?php
                        // De dépanneur begint bij aanvaarden, niet bij het versturen door de klant.
                        $timeline = array_slice($call->getTimeline(), 1);
                        require dirname(__DIR__) . '/includes/timeline.php';
                        ?>

                        <?php if ($call->getNextStatus() !== null): ?>
                            <form class="form panel__action" method="post" action="update-status.php">
                                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">
                                <input type="hidden" name="call_id" value="<?= $call->getId() ?>">

                                <?php if ($call->getNextStatus() === 'completed'): ?>
                                    <div class="form__field">
                                        <label for="notes">Wat heb je gedaan?</label>
                                        <textarea id="notes" name="notes" rows="1" maxlength="2000" placeholder="Reservewiel gemonteerd." aria-describedby="notes-error" <?= $validator->hasError('notes') ? 'aria-invalid="true"' : '' ?> required><?= htmlspecialchars($validator->getValue('notes'), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></textarea>
                                        <?php
                                        $fieldName = 'notes';
                                        require dirname(__DIR__) . '/includes/field-error.php';
                                        ?>
                                    </div>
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
                        <p class="card__row">Regio <strong><?= htmlspecialchars($call->getRegionName(), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></strong></p>
                        <?php if ($call->getStatus() === 'completed'): ?>
                            <p class="card__row">Uitgevoerd <strong class="pre-line"><?= htmlspecialchars((string) $call->getNotes(), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></strong></p>
                            <p class="card__row">Uitbetaling <strong><?= Money::format((float) $call->getPayout()) ?></strong></p>
                        <?php endif; ?>
                    </section>
                </div>
            <?php endif; ?>
        </div>

<?php require dirname(__DIR__) . '/includes/footer.php'; ?>

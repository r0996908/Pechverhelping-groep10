<?php

use App\Models\BreakdownCall;
use App\Models\CallStatusHistory;
use App\Services\Auth;
use App\Services\Csrf;
use App\Services\Money;

require dirname(__DIR__) . '/vendor/autoload.php';

Auth::requireRole('admin');
$csrfToken = Csrf::getToken();

$call = null;
$timeline = [];
$error = '';
$callId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);

try {
    $call = is_int($callId) ? BreakdownCall::findById($callId) : null;

    if ($call === null) {
        http_response_code(404);
        $error = 'Deze oproep bestaat niet.';
    } else {
        $names = CallStatusHistory::findNamesByCall($call->getId());

        foreach ($call->getTimeline() as $step) {
            // De admin ziet ook wie de status wijzigde
            if ($step['time'] !== null && isset($names[$step['status']])) {
                $step['label'] .= ', door ' . $names[$step['status']];
            }
            $timeline[] = $step;
        }
    }
} catch (\PDOException | \RuntimeException $exception) {
    error_log($exception->getMessage());
    http_response_code(500);
    $call = null;
    $error = 'De oproep kon niet worden geladen. Probeer het later opnieuw.';
}

$pageTitle = $call === null ? 'Oproep' : 'Oproep ' . $call->getDossierNumber();
$basePath = '../';
$navItems = require dirname(__DIR__) . '/includes/admin-nav.php';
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
                    <section class="card">
                        <div class="card__header">
                            <h2 class="card__title">Verloop</h2>
                            <span class="badge badge--<?= htmlspecialchars($call->getStatus(), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>"><?= htmlspecialchars($call->getStatusLabel(), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></span>
                        </div>

                        <?php require dirname(__DIR__) . '/includes/timeline.php'; ?>

                        <?php if ($call->getNotes() !== null): ?>
                            <p class="card__row">Uitgevoerd <strong class="pre-line"><?= htmlspecialchars($call->getNotes(), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></strong></p>
                        <?php endif; ?>
                        <p class="card__row">Extra kosten klant <strong><?= Money::format($call->getCustomerFee()) ?> excl. btw</strong></p>
                        <?php if ($call->getStatus() === 'completed'): ?>
                            <p class="card__row">Uitbetaling <strong><?= Money::format((float) $call->getPayout()) ?></strong></p>
                        <?php endif; ?>
                    </section>

                    <section class="panel panel--outline">
                        <h2 class="panel__label">Gegevens</h2>
                        <p class="card__row">Klant <strong><?= htmlspecialchars($call->getCustomerName(), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></strong></p>
                        <p class="card__row">Telefoon <strong><a href="tel:<?= preg_replace('/[^\d+]/', '', $call->getPhone()) ?>"><?= htmlspecialchars($call->getPhone(), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></a></strong></p>
                        <p class="card__row">E-mail <strong><?= htmlspecialchars($call->getEmail(), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></strong></p>
                        <p class="card__row">Voertuig <strong><?= htmlspecialchars($call->getVehicleName() . ', ' . $call->getLicensePlate(), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></strong></p>
                        <p class="card__row">Probleem <strong><?= htmlspecialchars($call->getProblem(), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></strong></p>
                        <p class="card__row">Plaats <strong><?= htmlspecialchars($call->getAddress(), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></strong></p>
                        <p class="card__row">Regio <strong><?= htmlspecialchars($call->getRegionName(), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></strong></p>
                        <p class="card__row">Pechverhelper <strong><?= htmlspecialchars($call->getTechnicianName() ?? 'Nog niemand', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></strong></p>
                    </section>
                </div>
            <?php endif; ?>

            <p><a href="calls.php">Terug naar alle oproepen</a></p>
        </div>

<?php require dirname(__DIR__) . '/includes/footer.php'; ?>

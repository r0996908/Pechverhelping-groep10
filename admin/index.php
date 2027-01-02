<?php

use App\Models\BreakdownCall;
use App\Models\Technician;
use App\Services\Auth;
use App\Services\Csrf;

require dirname(__DIR__) . '/vendor/autoload.php';

Auth::requireRole('admin');
$csrfToken = Csrf::getToken();

$openCalls = [];
$technicians = [];
$error = '';

try {
    $openCalls = BreakdownCall::findAllOpen();
    $technicians = Technician::findAvailable();
} catch (\PDOException | \RuntimeException $exception) {
    error_log($exception->getMessage());
    $error = 'De open oproepen konden niet worden geladen. Probeer het later opnieuw.';
}

$pageTitle = 'Admin';
$basePath = '../';
$navItems = require dirname(__DIR__) . '/includes/admin-nav.php';
$activePage = 'admin/index.php';
$showLogout = true;
$pageScript = 'js/admin-calls.js';

require dirname(__DIR__) . '/includes/header.php';
?>
        <div class="page__head">
            <h1>Admin-dashboard</h1>
        </div>

        <div class="stack stack--spaced">
            <?php require dirname(__DIR__) . '/includes/alert.php'; ?>

            <div id="assign-message" role="status"></div>

            <?php if ($error === ''): ?>
                <section class="card" aria-labelledby="open-calls-title">
                    <div class="card__header">
                        <h2 class="card__title" id="open-calls-title" tabindex="-1">Open oproepen</h2>
                    </div>

                    <p class="card__row" id="open-calls-empty" <?= $openCalls === [] ? '' : 'hidden' ?>>Er zijn nu geen open oproepen.</p>

                    <?php if ($openCalls !== []): ?>
                        <?php // js/admin-calls.js verstuurt het formulier en haalt de rij weg. ?>
                        <table class="table" id="open-calls" aria-labelledby="open-calls-title">
                            <thead>
                                <tr>
                                    <th scope="col">Dossier</th>
                                    <th scope="col">Regio</th>
                                    <th scope="col">Probleem</th>
                                    <th scope="col">Sinds</th>
                                    <th scope="col">Status</th>
                                    <th scope="col">Pechverhelper</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($openCalls as $call): ?>
                                    <?php
                                    // Wie in de regio van de oproep werkt, staat bovenaan
                                    $isInRegion = static fn (Technician $technician): bool => $technician->getRegionName() === $call->getRegionName();
                                    $groups = [
                                        'In ' . $call->getRegionName() => array_filter($technicians, $isInRegion),
                                        'Andere regio\'s' => array_filter($technicians, static fn (Technician $technician): bool => !$isInRegion($technician)),
                                    ];
                                    ?>
                                    <tr>
                                        <td data-label="Dossier"><a href="call.php?id=<?= $call->getId() ?>"><?= htmlspecialchars($call->getDossierNumber(), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></a></td>
                                        <td data-label="Regio"><?= htmlspecialchars($call->getRegionName(), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></td>
                                        <td data-label="Probleem"><?= htmlspecialchars($call->getProblem(), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></td>
                                        <td data-label="Sinds"><?= $call->getCreatedAt()->format('d/m H:i') ?></td>
                                        <td data-label="Status"><span class="badge badge--open"><?= htmlspecialchars($call->getStatusLabel(), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></span></td>
                                        <td class="table__action">
                                            <form class="table__form" method="post" action="assign-technician.php">
                                                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">
                                                <input type="hidden" name="call_id" value="<?= $call->getId() ?>">
                                                <select name="technician_id" aria-label="Pechverhelper voor <?= htmlspecialchars($call->getDossierNumber(), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>" required>
                                                    <option value="">Kies</option>
                                                    <?php foreach ($groups as $label => $group): ?>
                                                        <?php if ($group !== []): ?>
                                                            <optgroup label="<?= htmlspecialchars($label, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">
                                                                <?php foreach ($group as $technician): ?>
                                                                    <option value="<?= $technician->getUserId() ?>"><?= htmlspecialchars($technician->getFullName(), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></option>
                                                                <?php endforeach; ?>
                                                            </optgroup>
                                                        <?php endif; ?>
                                                    <?php endforeach; ?>
                                                </select>
                                                <button class="btn" type="submit" aria-label="Toewijzen: <?= htmlspecialchars($call->getDossierNumber(), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">Toewijzen</button>
                                            </form>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    <?php endif; ?>
                </section>
            <?php endif; ?>
        </div>

        <ul class="tiles">
            <li>
                <a class="tile" href="calls.php">
                    <svg class="icon" aria-hidden="true"><use href="../images/icons.svg#key"></use></svg>
                    <svg class="icon icon--arrow" aria-hidden="true"><use href="../images/icons.svg#arrow"></use></svg>
                    <span class="tile__name">Alle oproepen</span>
                    <span class="tile__hint">Elk dossier met zijn verloop</span>
                </a>
            </li>
            <li>
                <a class="tile" href="customers.php">
                    <svg class="icon" aria-hidden="true"><use href="../images/icons.svg#user"></use></svg>
                    <svg class="icon icon--arrow" aria-hidden="true"><use href="../images/icons.svg#arrow"></use></svg>
                    <span class="tile__name">Klanten</span>
                    <span class="tile__hint">Hun voertuigen, lidmaatschappen en oproepen</span>
                </a>
            </li>
            <li>
                <a class="tile" href="technicians.php">
                    <svg class="icon" aria-hidden="true"><use href="../images/icons.svg#tow"></use></svg>
                    <svg class="icon icon--arrow" aria-hidden="true"><use href="../images/icons.svg#arrow"></use></svg>
                    <span class="tile__name">Pechverhelpers</span>
                    <span class="tile__hint">Hun regio, oproepen en uitbetaling</span>
                </a>
            </li>
            <li>
                <a class="tile" href="regions.php">
                    <svg class="icon" aria-hidden="true"><use href="../images/icons.svg#pin"></use></svg>
                    <svg class="icon icon--arrow" aria-hidden="true"><use href="../images/icons.svg#arrow"></use></svg>
                    <span class="tile__name">Regio's</span>
                    <span class="tile__hint">De postcodes per regio</span>
                </a>
            </li>
        </ul>

<?php require dirname(__DIR__) . '/includes/footer.php'; ?>

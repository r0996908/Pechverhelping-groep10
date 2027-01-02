<?php

use App\Models\Technician;
use App\Services\Auth;
use App\Services\Csrf;

require dirname(__DIR__) . '/vendor/autoload.php';

Auth::requireRole('technician');
$csrfToken = Csrf::getToken();

$technician = null;
$error = '';

try {
    $technician = Technician::findByUserId(Auth::getUserId());

    if ($technician === null) {
        $error = 'Je account heeft nog geen regio. Vraag de beheerder om er een in te stellen.';
    }
} catch (\PDOException | \RuntimeException $exception) {
    error_log($exception->getMessage());
    $error = 'Het dashboard kon niet worden geladen. Probeer het later opnieuw.';
}

$pageTitle = 'Pechverhelper';
$basePath = '../';
$navItems = ['mechanic/index.php' => 'Overzicht'];
$activePage = 'mechanic/index.php';
$showLogout = true;
$pageScript = $technician !== null ? 'js/mechanic-dashboard.js' : '';

require dirname(__DIR__) . '/includes/header.php';
?>
        <div class="page__head">
            <h1>Pechverhelper-dashboard</h1>
            <p>Nieuwe oproepen in jouw regio verschijnen hier vanzelf.</p>
        </div>

        <?php if ($technician === null): ?>
            <?php require dirname(__DIR__) . '/includes/alert.php'; ?>
        <?php else: ?>
            <?php // js/mechanic-dashboard.js vult de lijsten met de gegevens uit open-calls.php. ?>
            <div
                class="stack"
                id="mechanic-dashboard"
                data-csrf-token="<?= htmlspecialchars($csrfToken, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>"
            >
                <div id="dashboard-message" role="status"></div>

                <div class="stack" id="my-calls" hidden></div>

                <section class="card" aria-labelledby="open-calls-title">
                    <div class="card__header">
                        <h2 class="card__title" id="open-calls-title" tabindex="-1">Open oproepen in <?= htmlspecialchars($technician->getRegionName(), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></h2>
                    </div>

                    <p class="card__row" id="open-calls-empty">De oproepen worden geladen.</p>

                    <table class="table" id="open-calls-table" aria-labelledby="open-calls-title" hidden>
                        <thead>
                            <tr>
                                <th scope="col">Dossier</th>
                                <th scope="col">Klant</th>
                                <th scope="col">Nummerplaat</th>
                                <th scope="col">Plaats</th>
                                <th scope="col">Telefoon</th>
                                <td></td>
                            </tr>
                        </thead>
                        <tbody id="open-calls"></tbody>
                    </table>
                </section>
            </div>

            <noscript><p class="alert alert--error">Zet JavaScript aan om de oproepen te zien.</p></noscript>

            <template id="open-call-template">
                <tr>
                    <td data-label="Dossier" data-field="dossierNumber"></td>
                    <td data-label="Klant" data-field="customerName"></td>
                    <td data-label="Nummerplaat" data-field="licensePlate"></td>
                    <td data-label="Plaats" data-field="address"></td>
                    <td data-label="Telefoon"><a data-field="phone"></a></td>
                    <td class="table__action"><button class="btn" type="button">Aanvaarden</button></td>
                </tr>
            </template>

            <template id="my-call-template">
                <section class="panel">
                    <div class="card__header">
                        <h2 class="panel__label">Jouw oproep</h2>
                        <span class="badge" data-field="statusLabel"></span>
                    </div>
                    <p class="panel__title"><span data-field="problem"></span>, <span data-field="address"></span></p>
                    <p>
                        <a class="no-wrap" data-call-link data-field="dossierNumber"></a>, <span data-field="customerName"></span>,
                        <span class="no-wrap" data-field="licensePlate"></span>, <a class="no-wrap" data-field="phone"></a>
                    </p>
                    <form class="panel__action" method="post" action="update-status.php">
                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">
                        <input type="hidden" name="call_id">
                        <button class="btn btn--primary" type="submit" name="status" value="en_route">Ik ben onderweg</button>
                    </form>
                    <a class="btn btn--primary panel__action" data-call-link>Status bijwerken</a>
                </section>
            </template>
        <?php endif; ?>

<?php require dirname(__DIR__) . '/includes/footer.php'; ?>

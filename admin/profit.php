<?php

use App\Models\ProfitReport;
use App\Services\Auth;
use App\Services\Csrf;

require dirname(__DIR__) . '/vendor/autoload.php';

Auth::requireRole('admin');
$csrfToken = Csrf::getToken();

$years = [];
$report = null;
$error = '';

try {
    $years = ProfitReport::findYears();
    $year = filter_input(INPUT_GET, 'year', FILTER_VALIDATE_INT);
    // Een onbekend jaar in de URL toont het nieuwste jaar
    $report = ProfitReport::forYear(in_array($year, $years, true) ? $year : $years[0]);
} catch (\PDOException | \RuntimeException $exception) {
    error_log($exception->getMessage());
    $error = 'De winst kon niet worden berekend. Probeer het later opnieuw.';
}

$pageTitle = 'Winst';
$basePath = '../';
$navItems = require dirname(__DIR__) . '/includes/admin-nav.php';
$activePage = 'admin/profit.php';
$showLogout = true;
$pageScript = 'js/profit.js';

require dirname(__DIR__) . '/includes/header.php';
?>
        <div class="page__head">
            <h1>Winst</h1>
            <p>Omzet min uitbetalingen aan pechverhelpers.</p>
        </div>

        <?php require dirname(__DIR__) . '/includes/alert.php'; ?>

        <?php if ($report !== null): ?>
            <?php // js/profit.js laadt een ander jaar zonder de pagina te herladen. Zonder JavaScript zijn het gewone links. ?>
            <nav class="filter" id="year-filter" aria-label="Jaar">
                <?php foreach ($years as $year): ?>
                    <a
                        class="btn btn--outline"
                        href="profit.php?year=<?= $year ?>"
                        data-year="<?= $year ?>"
                        <?= $year === $report->getYear() ? 'aria-current="true"' : '' ?>
                    ><?= $year ?></a>
                <?php endforeach; ?>
            </nav>

            <div id="profit-message" role="status"></div>

            <div id="profit-report">
                <?php require dirname(__DIR__) . '/includes/profit-report.php'; ?>
            </div>
        <?php endif; ?>

<?php require dirname(__DIR__) . '/includes/footer.php'; ?>

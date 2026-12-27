<?php

use App\Services\Auth;

require dirname(__DIR__) . '/vendor/autoload.php';

Auth::requireRole('admin');
$csrfToken = Auth::getCsrfToken();

$pageTitle = 'Admin';
$basePath = '../';
$navItems = ['admin/index.php' => 'Overzicht', 'admin/technicians.php' => 'Pechverhelpers'];
$activePage = 'admin/index.php';
$showLogout = true;

require dirname(__DIR__) . '/includes/header.php';
?>
        <div class="page__head">
            <h1>Admin-dashboard</h1>
        </div>

        <ul class="tiles">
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

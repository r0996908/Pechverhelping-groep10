<?php

use App\Models\Customer;
use App\Services\Auth;

require dirname(__DIR__) . '/vendor/autoload.php';

Auth::requireRole('customer');
if (!Customer::hasBillingAddress(Auth::getUserId())) {
    header('Location: ../billing-address.php', true, 303);
    exit;
}

$csrfToken = Auth::getCsrfToken();

$pageTitle = 'Klant';
$basePath = '../';
$navItems = ['customer/index.php' => 'Overzicht', 'customer/memberships.php' => 'Mijn lidmaatschappen'];
$activePage = 'customer/index.php';
$showLogout = true;

require dirname(__DIR__) . '/includes/header.php';
?>
        <div class="page__head">
            <h1>Klantenpagina</h1>
            <p>Alles over je voertuigen en oproepen.</p>
        </div>

        <ul class="tiles">
            <li>
                <a class="tile" href="memberships.php">
                    <svg class="icon" aria-hidden="true"><use href="../images/icons.svg#battery"></use></svg>
                    <svg class="icon icon--arrow" aria-hidden="true"><use href="../images/icons.svg#arrow"></use></svg>
                    <span class="tile__name">Mijn lidmaatschappen</span>
                    <span class="tile__hint">Je voertuigen, einddatum en oproepen</span>
                </a>
            </li>
        </ul>

<?php require dirname(__DIR__) . '/includes/footer.php'; ?>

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
        <h1>Klantenpagina</h1>
        <p><a class="btn" href="memberships.php">Mijn lidmaatschappen</a></p>

<?php require dirname(__DIR__) . '/includes/footer.php'; ?>

<?php

use App\Services\Auth;

require dirname(__DIR__) . '/vendor/autoload.php';

Auth::requireRole('technician');
$csrfToken = Auth::getCsrfToken();

$pageTitle = 'Pechverhelper';
$basePath = '../';
$navItems = ['mechanic/index.php' => 'Overzicht'];
$activePage = 'mechanic/index.php';
$showLogout = true;

require dirname(__DIR__) . '/includes/header.php';
?>
        <div class="page__head">
            <h1>Pechverhelper-dashboard</h1>
        </div>

<?php require dirname(__DIR__) . '/includes/footer.php'; ?>

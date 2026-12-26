<?php

use App\Services\Auth;

require dirname(__DIR__) . '/vendor/autoload.php';

Auth::requireRole('admin');
$csrfToken = Auth::getCsrfToken();

$pageTitle = 'Admin';
$basePath = '../';
$navItems = ['admin/index.php' => 'Overzicht'];
$activePage = 'admin/index.php';
$showLogout = true;

require dirname(__DIR__) . '/includes/header.php';
?>
        <h1>Admin-dashboard</h1>

<?php require dirname(__DIR__) . '/includes/footer.php'; ?>

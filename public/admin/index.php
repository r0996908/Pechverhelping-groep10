<?php

require_once __DIR__ . '/../../bootstrap.php';

use App\Services\Auth;

$auth = new Auth();
$auth->requireRole('admin');

header('Cache-Control: no-store, no-cache, must-revalidate');

?>
<!doctype html>
<html lang="nl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Admin-dashboard</title>
</head>
<body>
    <h1>Admin-dashboard</h1>
    <p>Je bent ingelogd als administrator.</p>
    <a href="../logout.php">Uitloggen</a>
</body>
</html>

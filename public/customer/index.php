<?php

require_once __DIR__ . '/../../bootstrap.php';

use App\Services\Auth;

$auth = new Auth();
$auth->requireRole('klant');

header('Cache-Control: no-store, no-cache, must-revalidate');

?>
<!doctype html>
<html lang="nl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Klantenpagina</title>
</head>
<body>
    <h1>Klantenpagina</h1>
    <p>Je bent ingelogd als klant.</p>
    <a href="../logout.php">Uitloggen</a>
</body>
</html>

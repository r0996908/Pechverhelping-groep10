<?php

use App\Services\Auth;

require dirname(__DIR__, 2) . '/vendor/autoload.php';

Auth::requireRole('customer');
$plate = isset($_GET['plate']) && is_string($_GET['plate']) ? trim($_GET['plate']) : '';
$membershipCreated = isset($_GET['membership']) && $_GET['membership'] === 'active';
$csrfToken = Auth::getCsrfToken();
?>
<!DOCTYPE html>
<html lang="nl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Nieuwe oproep</title>
</head>
<body>
    <main>
        <h1>Nieuwe oproep</h1>

        <?php if ($membershipCreated): ?>
            <p role="status">Het lidmaatschap is aangemaakt en actief.</p>
        <?php endif; ?>

        <form method="post" action="#">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">

            <label for="license_plate">Nummerplaat</label>
            <input
                id="license_plate"
                name="license_plate"
                type="text"
                required
                maxlength="15"
                autocomplete="off"
                value="<?= htmlspecialchars($plate, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>"
            >
            <p id="plate_status" role="status" aria-live="polite"></p>

            <button id="continue_call" type="submit" disabled>Doorgaan met de oproep</button>
        </form>
    </main>
    <script src="../js/call-plate.js"></script>
</body>
</html>

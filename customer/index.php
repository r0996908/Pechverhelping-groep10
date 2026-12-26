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
?>
<!DOCTYPE html>
<html lang="nl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Klant</title>
</head>
<body>
    <main>
        <h1>Klantenpagina</h1>
        <p><a href="memberships.php">Mijn lidmaatschappen</a></p>
        <p><a href="../public/customer/become-member.php">Lid worden voor een voertuig</a></p>
        <p><a href="profile.php">Mijn profiel</a></p>
        <form method="post" action="../logout.php">
            <input
                type="hidden"
                name="csrf_token"
                value="<?= htmlspecialchars($csrfToken, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>"
            >
            <button type="submit">Uitloggen</button>
        </form>
    </main>
</body>
</html>

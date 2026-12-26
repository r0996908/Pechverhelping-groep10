<?php

$pageTitle = 'Pechverhelping';
$navItems = ['login.php' => 'Inloggen', 'signup.php' => 'Registreren'];
$activePage = 'index.php';

require __DIR__ . '/includes/header.php';
?>
        <h1>Snel geholpen bij pech</h1>
        <p>Word lid, plaats een oproep en volg je pechverhelper tot je weer kunt rijden.</p>
        <div class="btn-group">
            <a class="btn" href="login.php">Inloggen</a>
            <a class="btn btn--secondary" href="signup.php">Klant worden</a>
        </div>

<?php require __DIR__ . '/includes/footer.php'; ?>

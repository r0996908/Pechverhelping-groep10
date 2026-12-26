<?php

$pageTitle = 'Pechverhelping';
$navItems = ['login.php' => 'Inloggen', 'signup.php' => 'Registreren'];
$activePage = 'index.php';

require __DIR__ . '/includes/header.php';
?>
        <div class="hero">
            <h1>Snel geholpen bij pech</h1>
            <p>Word lid, plaats een oproep en volg je pechverhelper tot je weer kunt rijden.</p>
            <div class="btn-group">
                <a class="btn" href="login.php">Inloggen</a>
                <a class="btn btn--secondary" href="signup.php">Klant worden</a>
            </div>
        </div>

        <section class="section">
            <h2>Zo werkt het</h2>
            <ol class="steps">
                <li><strong>Word lid</strong> Eén jaar per voertuig, met 3 oproepen inbegrepen.</li>
                <li><strong>Plaats een oproep</strong> Geef door waar je staat en wat er mis is.</li>
                <li><strong>Volg de status</strong> Zie wanneer je pechverhelper onderweg is.</li>
            </ol>
        </section>

<?php require __DIR__ . '/includes/footer.php'; ?>

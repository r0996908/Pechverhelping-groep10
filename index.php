<?php

$pageTitle = 'Pechverhelping: hulp bij autopech';
$activePage = 'index.php';
$pageClass = 'page--home';
$hasHero = true;

require __DIR__ . '/includes/header.php';
?>
        <section class="hero on-dark">
            <picture>
                <source media="(min-width: 48rem)" srcset="images/mirror-wide.jpg">
                <img class="hero__photo" src="images/mirror.jpg" alt="In de buitenspiegel van een auto nadert bij zonsondergang een andere auto met brandende koplampen">
            </picture>
            <div class="hero__content grid">
                <div class="hero__text">
                    <h1>Hulp bij autopech, op de plek waar je stilstaat</h1>
                    <p>Meld online waar je bent. Een pechverhelper uit jouw regio komt naar je toe.</p>
                </div>
                <a class="hero__help" href="<?= $assistanceUrl ?>">
                    Vraag pechhulp
                    <svg class="icon icon--arrow" aria-hidden="true"><use href="images/icons.svg#arrow"></use></svg>
                </a>
            </div>
        </section>

        <section class="breakdown" id="pechhulp">
            <h2>Wat is er aan de hand?</h2>
            <ul class="situations grid">
                <li class="situation situation--tyre on-dark">
                    <a href="<?= $assistanceUrl ?>">
                        <svg class="icon" aria-hidden="true"><use href="images/icons.svg#tyre"></use></svg>
                        <svg class="icon icon--arrow" aria-hidden="true"><use href="images/icons.svg#arrow"></use></svg>
                        <span class="situation__name">Lekke band</span>
                        <span class="situation__hint">De band is plat of beschadigd</span>
                    </a>
                </li>
                <li class="situation situation--battery">
                    <a href="<?= $assistanceUrl ?>">
                        <svg class="icon" aria-hidden="true"><use href="images/icons.svg#battery"></use></svg>
                        <svg class="icon icon--arrow" aria-hidden="true"><use href="images/icons.svg#arrow"></use></svg>
                        <span class="situation__name">Platte batterij</span>
                        <span class="situation__hint">De auto start niet meer</span>
                    </a>
                </li>
                <li class="situation situation--engine">
                    <a href="<?= $assistanceUrl ?>">
                        <svg class="icon" aria-hidden="true"><use href="images/icons.svg#engine"></use></svg>
                        <svg class="icon icon--arrow" aria-hidden="true"><use href="images/icons.svg#arrow"></use></svg>
                        <span class="situation__name">Motorpech</span>
                        <span class="situation__hint">De motor valt uit of rookt</span>
                    </a>
                </li>
                <li class="situation situation--key">
                    <a href="<?= $assistanceUrl ?>">
                        <svg class="icon" aria-hidden="true"><use href="images/icons.svg#key"></use></svg>
                        <svg class="icon icon--arrow" aria-hidden="true"><use href="images/icons.svg#arrow"></use></svg>
                        <span class="situation__name">Sleutels kwijt</span>
                        <span class="situation__hint">Je raakt de auto niet meer in</span>
                    </a>
                </li>
                <li class="situation situation--tow on-dark">
                    <a href="<?= $assistanceUrl ?>">
                        <svg class="icon" aria-hidden="true"><use href="images/icons.svg#tow"></use></svg>
                        <svg class="icon icon--arrow" aria-hidden="true"><use href="images/icons.svg#arrow"></use></svg>
                        <span class="situation__name">Takelen</span>
                        <span class="situation__hint">Je kunt niet meer verder rijden</span>
                    </a>
                </li>
            </ul>
        </section>

        <section class="emergency on-dark" id="noodgeval">
            <h2>Gewonden of direct gevaar?</h2>
            <a class="emergency__call" href="tel:112">Bel 112</a>
        </section>

        <section class="process grid">
            <img class="process__car" src="images/car.webp" width="1080" height="600" loading="lazy" alt="">
            <div class="process__text">
                <h2>Van melding tot weer onderweg</h2>
                <ol class="steps">
                    <li>
                        <h3>Meld je pech</h3>
                        <p>Log in, kies je voertuig en geef door waar je staat.</p>
                    </li>
                    <li>
                        <h3>Volg je pechverhelper</h3>
                        <p>Je ziet wanneer je oproep is aangenomen en wanneer er iemand onderweg is.</p>
                    </li>
                    <li>
                        <h3>Rijd verder</h3>
                        <p>De pechverhelper lost het probleem op en sluit je dossier af.</p>
                    </li>
                </ol>
            </div>
        </section>

        <section class="safety on-dark">
            <img class="safety__photo" src="images/mountain-road.jpg" width="1400" height="1051" loading="lazy" alt="">
            <div class="safety__text">
                <h2>Veilig wachten</h2>
                <ul>
                    <li>Zet je vier richtingaanwijzers aan.</li>
                    <li>Trek een fluohesje aan voor je uitstapt.</li>
                    <li>Wacht achter de vangrail, weg van het verkeer.</li>
                </ul>
            </div>
        </section>

        <section class="coverage" id="dekking">
            <h2>Eén lidmaatschap per voertuig</h2>
            <p class="price"><span class="price__amount">€ 200</span> per jaar, excl. btw</p>
            <dl class="terms">
                <div>
                    <dt>Inbegrepen</dt>
                    <dd>3 oproepen per jaar</dd>
                </div>
                <div>
                    <dt>Vanaf de vierde oproep</dt>
                    <dd>€ 80 per oproep</dd>
                </div>
                <div>
                    <dt>Elk extra voertuig</dt>
                    <dd>€ 170 per jaar, excl. btw</dd>
                </div>
            </dl>
            <a class="btn" href="signup.php">Word lid</a>
        </section>

        <section class="faq" id="faq">
            <h2>Veelgestelde vragen</h2>
            <div class="grid">
                <div class="faq__lead">
                    <h3>Wie kan pechhulp vragen?</h3>
                    <p>Iedereen met een actief lidmaatschap voor het voertuig in panne. We controleren dat aan de hand van je nummerplaat.</p>
                </div>
                <div class="faq__more">
                    <h3>Hoeveel oproepen mag ik doen?</h3>
                    <p>Drie per lidmaatschapsjaar. Vanaf de vierde betaal je € 80 per oproep. We waarschuwen je voor je bevestigt.</p>
                    <h3>Ik heb twee auto's. Wat nu?</h3>
                    <p>Een lidmaatschap geldt voor één voertuig. Op elk extra voertuig krijg je 15% korting.</p>
                    <h3>Hoe weet ik of er iemand onderweg is?</h3>
                    <p>In je account zie je of je oproep is aangenomen en of je pechverhelper onderweg of aangekomen is.</p>
                </div>
            </div>
        </section>

<?php require __DIR__ . '/includes/footer.php'; ?>

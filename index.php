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
            <div class="hero__text">
                <h1>Hulp bij autopech, op de plek waar je stilstaat</h1>
                <p>Meld online waar je bent. Een pechverhelper uit jouw regio komt naar je toe.</p>
                <a class="btn btn--urgent" href="<?= $assistanceUrl ?>">Vraag pechhulp</a>
            </div>
        </section>

        <section class="section grid" id="pechhulp">
            <h2 class="situations-title">Wat is er aan de hand?</h2>
            <ul class="situations">
                <li>
                    <a href="<?= $assistanceUrl ?>">
                        <svg class="icon" aria-hidden="true"><use href="images/icons.svg#tyre"></use></svg>
                        <span class="situations__name">Lekke band</span>
                        <span class="situations__hint">De band is plat of beschadigd</span>
                        <svg class="icon icon--arrow" aria-hidden="true"><use href="images/icons.svg#arrow"></use></svg>
                    </a>
                </li>
                <li>
                    <a href="<?= $assistanceUrl ?>">
                        <svg class="icon" aria-hidden="true"><use href="images/icons.svg#battery"></use></svg>
                        <span class="situations__name">Platte batterij</span>
                        <span class="situations__hint">De auto start niet meer</span>
                        <svg class="icon icon--arrow" aria-hidden="true"><use href="images/icons.svg#arrow"></use></svg>
                    </a>
                </li>
                <li>
                    <a href="<?= $assistanceUrl ?>">
                        <svg class="icon" aria-hidden="true"><use href="images/icons.svg#engine"></use></svg>
                        <span class="situations__name">Motorpech</span>
                        <span class="situations__hint">De motor valt uit of rookt</span>
                        <svg class="icon icon--arrow" aria-hidden="true"><use href="images/icons.svg#arrow"></use></svg>
                    </a>
                </li>
                <li>
                    <a href="<?= $assistanceUrl ?>">
                        <svg class="icon" aria-hidden="true"><use href="images/icons.svg#key"></use></svg>
                        <span class="situations__name">Sleutels kwijt</span>
                        <span class="situations__hint">Je raakt de auto niet meer in</span>
                        <svg class="icon icon--arrow" aria-hidden="true"><use href="images/icons.svg#arrow"></use></svg>
                    </a>
                </li>
                <li>
                    <a href="<?= $assistanceUrl ?>">
                        <svg class="icon" aria-hidden="true"><use href="images/icons.svg#tow"></use></svg>
                        <span class="situations__name">Takelen</span>
                        <span class="situations__hint">Je kunt niet meer verder rijden</span>
                        <svg class="icon icon--arrow" aria-hidden="true"><use href="images/icons.svg#arrow"></use></svg>
                    </a>
                </li>
            </ul>
        </section>

        <section class="process">
            <img class="process__photo" src="images/roadside.jpg" width="1500" height="997" loading="lazy" alt="Een auto staat stil naast een verlaten weg door de heide">
            <div class="process__title">
                <h2>Van melding tot weer onderweg</h2>
            </div>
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
        </section>

        <section class="section grid" id="dekking">
            <div class="coverage__main">
                <h2>Eén lidmaatschap per voertuig</h2>
                <p>Je bent een jaar lang gedekt, met drie oproepen inbegrepen.</p>
                <p class="price"><span class="price__amount">€ 200</span> per jaar, excl. btw</p>
                <a class="btn btn--secondary" href="signup.php">Word lid</a>
            </div>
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
        </section>

        <section class="section section--white grid" id="faq">
            <h2 class="questions-title">Veelgestelde vragen</h2>
            <div class="questions">
                <div>
                    <h3>Wie kan pechhulp vragen?</h3>
                    <p>Iedereen met een actief lidmaatschap voor het voertuig in panne. We controleren dat aan de hand van je nummerplaat.</p>
                </div>
                <div>
                    <h3>Hoeveel oproepen mag ik doen?</h3>
                    <p>Drie per lidmaatschapsjaar. Vanaf de vierde betaal je € 80 per oproep. We waarschuwen je voor je bevestigt.</p>
                </div>
                <div>
                    <h3>Ik heb twee auto's. Wat nu?</h3>
                    <p>Een lidmaatschap geldt voor één voertuig. Op elk extra voertuig krijg je 15% korting.</p>
                </div>
                <div>
                    <h3>Hoe weet ik of er iemand onderweg is?</h3>
                    <p>In je account zie je of je oproep is aangenomen en of je pechverhelper onderweg of aangekomen is.</p>
                </div>
            </div>
        </section>

        <section class="emergency on-dark" id="noodgeval">
            <img class="emergency__photo" src="images/mountain-road.jpg" width="1400" height="1051" loading="lazy" alt="">
            <div class="emergency__text">
                <div>
                    <h2>Gewonden of direct gevaar?</h2>
                    <a class="emergency__call" href="tel:112">Bel 112</a>
                </div>
                <div>
                    <h3>Veilig wachten</h3>
                    <ul>
                        <li>Zet je vier richtingaanwijzers aan.</li>
                        <li>Trek een fluohesje aan voor je uitstapt.</li>
                        <li>Wacht achter de vangrail, weg van het verkeer.</li>
                    </ul>
                </div>
                <div class="emergency__help">
                    <div>
                        <h3>Iedereen veilig?</h3>
                        <p>Meld je pech, dan sturen we iemand naar je toe.</p>
                    </div>
                    <a class="btn btn--urgent" href="<?= $assistanceUrl ?>">Vraag pechhulp</a>
                </div>
            </div>
        </section>

<?php require __DIR__ . '/includes/footer.php'; ?>

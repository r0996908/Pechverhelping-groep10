<?php

$pageTitle = 'Pechverhelping: hulp bij autopech';
$activePage = 'index.php';
$pageClass = 'page--home';

require __DIR__ . '/includes/header.php';
?>
        <section class="hero on-dark">
            <div class="hero__text">
                <h1>Autopech?<br>We sturen hulp naar waar je staat.</h1>
                <p>Meld je pech online. Een pechverhelper uit jouw regio komt naar je toe.</p>
                <div class="btn-group">
                    <a class="btn btn--urgent" href="<?= $assistanceUrl ?>">Vraag pechhulp</a>
                    <a class="btn btn--urgent btn--secondary" href="#dekking">Bekijk de dekking</a>
                </div>
            </div>
            <img class="hero__photo" src="images/road-rain.jpg" width="1024" height="768" alt="Een auto met brandende achterlichten op een natte weg in de mist">
        </section>

        <section class="section" id="pechhulp">
            <h2>Wat is er aan de hand?</h2>
            <p class="section__intro">Kies wat het best past. Weet je het niet zeker? Kies dan gewoon wat er het dichtst bij komt.</p>
            <ul class="situations">
                <li>
                    <a href="<?= $assistanceUrl ?>">
                        <svg class="icon" aria-hidden="true"><use href="images/icons.svg#tyre"></use></svg>
                        <strong>Lekke band</strong>
                        <span>De band is plat of beschadigd</span>
                    </a>
                </li>
                <li>
                    <a href="<?= $assistanceUrl ?>">
                        <svg class="icon" aria-hidden="true"><use href="images/icons.svg#battery"></use></svg>
                        <strong>Platte batterij</strong>
                        <span>De auto start niet meer</span>
                    </a>
                </li>
                <li>
                    <a href="<?= $assistanceUrl ?>">
                        <svg class="icon" aria-hidden="true"><use href="images/icons.svg#engine"></use></svg>
                        <strong>Motorpech</strong>
                        <span>De motor valt uit of rookt</span>
                    </a>
                </li>
                <li>
                    <a href="<?= $assistanceUrl ?>">
                        <svg class="icon" aria-hidden="true"><use href="images/icons.svg#key"></use></svg>
                        <strong>Sleutels kwijt</strong>
                        <span>Je raakt de auto niet meer in</span>
                    </a>
                </li>
                <li>
                    <a href="<?= $assistanceUrl ?>">
                        <svg class="icon" aria-hidden="true"><use href="images/icons.svg#tow"></use></svg>
                        <strong>Takelen</strong>
                        <span>Je kunt niet meer verder rijden</span>
                    </a>
                </li>
            </ul>
        </section>

        <section class="section section--grey">
            <div class="split">
                <img class="steps__photo" src="images/engine-help.jpg" width="980" height="600" loading="lazy" alt="Een hulpverlener met veiligheidsvest werkt aan de motor onder een open motorkap">
                <div>
                    <h2>Zo helpen we je</h2>
                    <ol class="steps">
                        <li>
                            <h3>Meld je pech</h3>
                            <p>Log in, kies je voertuig en geef door waar je staat.</p>
                        </li>
                        <li>
                            <h3>Een pechverhelper komt naar je toe</h3>
                            <p>Je ziet wanneer je oproep is aangenomen en wanneer je pechverhelper onderweg is.</p>
                        </li>
                        <li>
                            <h3>Je kunt weer verder</h3>
                            <p>De pechverhelper lost het probleem op en sluit je dossier af.</p>
                        </li>
                    </ol>
                </div>
            </div>
        </section>

        <section class="section section--purple on-dark" id="dekking">
            <div class="split">
                <div>
                    <h2>Eén lidmaatschap, een jaar lang hulp</h2>
                    <p>Je sluit een lidmaatschap af per voertuig. Drie oproepen per jaar zijn inbegrepen.</p>
                    <a class="btn btn--secondary" href="signup.php">Word lid</a>
                </div>
                <dl class="prices">
                    <div>
                        <dt>Eerste voertuig</dt>
                        <dd><strong>€ 200</strong> per jaar, excl. btw</dd>
                    </div>
                    <div>
                        <dt>Elk extra voertuig</dt>
                        <dd><strong>€ 170</strong> per jaar, excl. btw</dd>
                    </div>
                    <div>
                        <dt>Vanaf de vierde oproep</dt>
                        <dd><strong>€ 80</strong> per oproep</dd>
                    </div>
                </dl>
            </div>
        </section>

        <section class="section faq" id="faq">
            <div class="split">
                <h2>Veelgestelde vragen</h2>
                <div>
                    <details>
                        <summary>Wie kan pechhulp vragen?</summary>
                        <p>Iedereen met een actief lidmaatschap voor het voertuig dat in panne staat. We controleren dat aan de hand van je nummerplaat.</p>
                    </details>
                    <details>
                        <summary>Hoeveel oproepen mag ik doen?</summary>
                        <p>Drie per lidmaatschapsjaar. Vanaf de vierde oproep betaal je € 80 per oproep. We waarschuwen je voor je die oproep bevestigt.</p>
                    </details>
                    <details>
                        <summary>Ik heb twee auto's. Heb ik dan twee lidmaatschappen nodig?</summary>
                        <p>Ja, een lidmaatschap geldt voor één voertuig. Op elk extra voertuig krijg je 15% korting.</p>
                    </details>
                    <details>
                        <summary>Hoe weet ik of er iemand onderweg is?</summary>
                        <p>In je account zie je de status van je oproep: aangenomen, onderweg of aangekomen.</p>
                    </details>
                </div>
            </div>
        </section>

        <section class="section section--navy on-dark emergency" id="noodgeval">
            <div class="split split--reverse">
                <div>
                    <h2>Gewonden of direct gevaar?</h2>
                    <a class="emergency__call" href="tel:112">Bel 112</a>
                    <p>Het noodnummer is gratis en dag en nacht bereikbaar.</p>
                </div>
                <div>
                    <h3>Veilig wachten op hulp</h3>
                    <ul>
                        <li>Zet je vier richtingaanwijzers aan.</li>
                        <li>Trek een fluohesje aan voor je uitstapt.</li>
                        <li>Wacht achter de vangrail, weg van het verkeer.</li>
                    </ul>
                    <a class="btn btn--urgent" href="<?= $assistanceUrl ?>">Vraag pechhulp</a>
                </div>
            </div>
        </section>

<?php require __DIR__ . '/includes/footer.php'; ?>

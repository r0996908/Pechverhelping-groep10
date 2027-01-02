# Pechverhelping

Een webapplicatie waarmee klanten pechverhelping kunnen aanvragen wanneer ze met hun voertuig in panne staan. De aanvraag wordt van begin tot einde opgevolgd in een dossier, van het plaatsen van de oproep tot het afsluiten door de dépanneur.

## Team

| Voornaam | Github |

|---|---|
| Sarah | r1040604 |
| Salma | r0996908 |
| miya | miyaosma |
| Annabel | annabelxoxo |

## Functies

- **Klanten** worden voor een jaar lid per voertuig (€200 excl. btw, 15% korting voor een extra voertuig), plaatsen een oproep en volgen de status ervan.
- **Dépanneurs** zien de open oproepen in hun eigen regio, aanvaarden er één en sluiten het dossier af zodra de pech verholpen is. Hun account wordt aangemaakt door het bedrijf.
- **Admins** (het bedrijf) beheren klanten, dépanneurs en regio's en zien de winstgevendheid.

## Regels

- Elk lidmaatschap bevat 3 oproepen per lidmaatschapsjaar.
- Vanaf de 4de oproep betaalt de klant €80 extra, na een waarschuwing.
- Elke afgehandelde oproep kost het bedrijf €100 aan de dépanneur.
- Betalingen worden gesimuleerd (Stripe-stijl), er wordt niet echt betaald.

## Technisch

- Database: MariaDB (10 tabellen: users, customers, technicians, regions, region_postal_codes, vehicles, memberships, breakdown_calls, payments, call_status_history)
- Ontwikkeld in VS Code

## Database-instellingen (.env en Combell)

De app leest de databasegegevens in deze volgorde: eerst de **omgevingsvariabelen van de server**, daarna het **lokale `.env`-bestand**. Zo gebruikt Combell zijn eigen instellingen en werkt iedereen lokaal op zijn eigen database.

> Programmeer nooit tegen de live database van Combell. Gebruik lokaal altijd je eigen XAMPP-database.

### Lokaal (elke ontwikkelaar)

1. Start Apache en MySQL in XAMPP.
2. Maak in phpMyAdmin (http://localhost/phpmyadmin) een database `pechverhelping` en importeer `database/pechverhelping.sql`.
3. Kopieer `.env.example` naar `.env` in de hoofdmap van het project.
4. Pas `.env` aan naar je eigen localhost (standaard XAMPP: gebruiker `root`, geen wachtwoord).
5. Test met `php test-db.php` → "Databaseverbinding geslaagd."

`.env` staat in `.gitignore`: commit hem nooit.

### Combell (live)

Het Combell-beheerpaneel heeft voor PHP-webhosting geen scherm "Environment variables" (enkel voor Node.js). Daarom maakt de deploy (`.github/workflows/deploy.yml`) bij elke push naar `main` een `.env` op de server met deze waarden:

| Naam | Waarde |
|---|---|
| `DB_HOST` | `ID497918_eindproject.db.webhosting.be` |
| `DB_PORT` | `3306` |
| `DB_NAME` | `ID497918_eindproject` |
| `DB_USER` | `ID497918_eindproject` |
| `DB_PASS` | uit het GitHub-secret `DB_PASS` (staat niet in git) |

`.htaccess` blokkeert alle bestanden die met een punt beginnen, dus die `.env` is niet via de browser op te vragen. Een lokale `.env` wordt nooit mee geüpload: de deploy maakt er zelf een.

## Veiligheid

Regels voor elke nieuwe pagina en elk nieuw endpoint:

- **SQL** staat enkel in `src/Models`, altijd met `prepare()` en `:parameters`. Zet nooit een variabele in de SQL-tekst.
- **Modellen** zoals `User`, `Customer`, `Membership` en `Vehicle` zijn objecten met private eigenschappen. Gebruik op de pagina's de getters, bv. `$membership->getVehicle()->getName()`, en geen array-sleutels.
- **Uitvoer** van gebruikersdata gaat door `htmlspecialchars($waarde, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')`. In JavaScript: `textContent`, geen `innerHTML`.
- **Formulieren** sturen `Csrf::getToken()` mee in een verborgen veld `csrf_token`. De pagina die de POST verwerkt controleert het met `Csrf::isValid()`.
- **Invoer**: controleer elk formulier met `App\Services\Validator` (bv. `$validator->checkEmail('email')`) en toon de fouten met `includes/field.php`. Zet ook `$pageScript = 'js/form.js'`: dat toont dezelfde fouten al vóór het versturen.
- **Oproep aanvragen**: `public/customer/new-call.php` stuurt het formulier naar `public/ajax/create_call.php`. `BreakdownCall::create()` maakt één oproep tegelijk aan, zodat dossiernummers uniek blijven en het aantal gratis oproepen klopt.
- **Rollen**: begin een pagina met `Auth::requireRole('admin')` (of `customer`, `technician`) en een AJAX-endpoint met `JsonResponse::requireRole(...)`.
- **Eigen gegevens**: haal de gebruiker uit `Auth::getUserId()`, nooit uit het formulier of de URL.
- **Wachtwoorden** en `.env` komen nooit in git. Het testwachtwoord uit `database/README.md` is openbaar: gebruik het nooit op de live site.

## Opmaak (CSS)

Alle opmaak staat in één bestand: `css/style.css`. Kleuren, lettertypes en afstanden staan bovenaan als variabelen in `:root`. Elke kleur heeft een taak:

| Variabele | Gebruik |
|---|---|
| `--color-carbon` | achtergrond van elke pagina, tekst op licht |
| `--color-navy` | donkerblauwe kaarten, knoppen op een lichte kaart |
| `--color-offwhite` | tekst op donker, lichte kaarten, invoervelden |
| `--color-concrete` | tweede tekstkleur op donker, lijnen op licht |
| `--color-graphite` | fijne randen op donker, tweede tekstkleur op licht |
| `--color-amber` | hoofdknoppen, cijfers en waarschuwingen, nooit als tekst op een lichte achtergrond |

Het ontwerp staat in [Figma](https://www.figma.com/design/gYNRKasZvNCLtjO09xqhwS), met een versie voor computer, tablet en gsm. De overgangen in de CSS zijn 768 px (tablet) en 1024 px (computer). Het lettertype Manrope staat in `fonts/`, de foto's en iconen in `images/`. Gebruik geen inline `style="..."` en maak geen tweede stylesheet.

Elke pagina gebruikt de gedeelde bestanden in `includes/`:

- `header.php`: de head met de link naar `style.css` en de navigatie. Zonder `$showLogout` toont hij de links voor bezoekers uit `public-nav.php`, met `$showLogout` de links uit `$navItems` en de knop Uitloggen
- `alert.php`: toont `$error` als foutmelding
- `footer.php`: sluit de pagina af
- `field.php`: één invoerveld met label, ingevulde waarde en foutmelding (verwacht `$validator` en `$field`)
- `field-error.php`: enkel de foutmelding onder een veld, voor een `<select>` of `<textarea>`
- `admin-nav.php`: de links voor `$navItems` op elke adminpagina
- `profit-report.php`: de cijfers van één jaar, voor de winstpagina en haar AJAX-bestand

Een nieuwe pagina in `admin/`, `customer/` of `mechanic/` begint na de PHP-logica zo:

```php
$pageTitle = 'Mijn pagina';
$basePath = '../'; // weglaten voor een pagina in de hoofdmap
$navItems = ['customer/index.php' => 'Overzicht'];
$activePage = 'customer/index.php';
$showLogout = true; // heeft $csrfToken nodig

require dirname(__DIR__) . '/includes/header.php';
```

Op een gsm staat de navigatie van een ingelogde gebruiker onderaan het scherm. Hou het daarom bij hooguit vier korte links.

De pagina eindigt met `<?php require dirname(__DIR__) . '/includes/footer.php'; ?>`.

Heeft één pagina een eigen script nodig, zet dan `$pageScript = 'js/bestand.js';` vóór de header. Een PHP-bestand voor AJAX begint met `JsonResponse::requireRole('rol')` en antwoordt met `JsonResponse::send()` of `JsonResponse::sendError()`.

Alle knoppen "Vraag pechhulp" gaan naar `$assistanceUrl` in `header.php` (nu de loginpagina). Pas het daar aan zodra het oproepformulier bestaat.

| Onderdeel | Klassen |
|---|---|
| Titel van de pagina | `page__head` rond de `<h1>` en een korte zin |
| Knop | `btn` (op een lichte kaart), `btn btn--primary` (hoofdknop, amber), `btn btn--outline` (navigatie) |
| Formulier | `form` op het `<form>`, met een `<label>` per veld; `form__row` zet twee velden naast elkaar; `card form` voor een formulier op een lichte kaart |
| Lichte kaart | `card`, in een lijst `card-list`; `card__header`, `card__title` en `card__row` voor de inhoud, `card__action` voor de knop |
| Donkerblauwe kaart | `panel`, met `panel__label` en `panel__title` voor de tekst en `panel__action` voor de knop; `panel panel--outline` zonder vulling |
| Kaarten over de volle breedte onder elkaar | `stack` |
| Twee kolommen op een groot scherm | `columns` |
| Cijfer op een dashboard | `panel stat` met het cijfer in `<strong>`, samen in `stats` |
| Knop met bevestiging | `<details class="confirm">` met een `<summary class="btn btn--outline">` en het formulier |
| Rij filterknoppen | `filter` rond `btn btn--outline`, met `aria-current="true"` op de gekozen knop |
| Tegel met link | `tile`, samen in `tiles` |
| Tabel | `<table class="table">` in een `card`, met `data-label="kolomnaam"` op elke `<td>` voor de gsm en `table__action` op de cel met een knop; `table__form` op een formulier met een keuzelijst in die cel |
| Verloop van een oproep | zet `$timeline = $call->getTimeline();` en laad `includes/timeline.php` |
| Melding | `alert alert--error`, `alert alert--success` |
| Status | `badge badge--open`, met de statusnaam of beschikbaarheid uit de database |
| Nummerplaat | `plate` |

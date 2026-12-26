<?php

/**
 * Gedeelde head en navigatie. Zet deze variabelen vóór de include:
 *
 * $pageTitle  titel in het browsertabblad
 * $basePath   pad naar de hoofdmap: '' in de hoofdmap, '../' in admin/, customer/ en mechanic/
 * $navItems   links in de navigatie: [bestand vanaf de hoofdmap => tekst].
 *             Zonder $showLogout toont de header de navigatie voor bezoekers.
 * $activePage bestand van de huidige pagina, vanaf de hoofdmap
 * $showLogout true toont de knop Uitloggen (de pagina moet dan $csrfToken hebben)
 * $assistanceUrl waar "Vraag pechhulp" naartoe gaat (standaard: inloggen)
 * $hasHero   true voor een pagina met een hero: de header toont "Pechhulp" pas voorbij de hero
 * $pageClass  extra klasse voor <main>, bv. 'page--narrow' voor formulieren
 */

$pageTitle = $pageTitle ?? 'Pechverhelping';
$basePath = $basePath ?? '';
$navItems = $navItems ?? [];
$activePage = $activePage ?? '';
$showLogout = $showLogout ?? false;
$pageClass = $pageClass ?? '';
$assistanceUrl = $assistanceUrl ?? $basePath . 'login.php';
$hasHero = $hasHero ?? false;
$hasAppNav = $showLogout && $navItems !== [];
?>
<!DOCTYPE html>
<html lang="nl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($pageTitle, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></title>
    <link rel="stylesheet" href="<?= $basePath ?>css/style.css">
    <script src="<?= $basePath ?>js/menu.js" defer></script>
    <meta name="theme-color" content="#202124">
</head>
<body class="<?= $hasAppNav ? 'has-app-nav' : '' ?><?= $hasHero ? 'has-hero' : '' ?>">
    <a class="skip-link" href="#inhoud">Naar de inhoud</a>

    <header class="site-header">
        <div class="site-header__inner">
            <a class="site-header__brand" href="<?= $basePath ?>index.php">
                Pechverhelping
            </a>

            <?php if ($showLogout): ?>
                <nav class="site-nav <?= $hasAppNav ? 'site-nav--app' : '' ?>" aria-label="Hoofdnavigatie">
                    <?php foreach ($navItems as $file => $label): ?>
                        <a
                            class="site-nav__link"
                            href="<?= $basePath . $file ?>"
                            <?= $file === $activePage ? 'aria-current="page"' : '' ?>
                        ><?= htmlspecialchars($label, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></a>
                    <?php endforeach; ?>

                    <form class="site-nav__logout" method="post" action="<?= $basePath ?>logout.php">
                        <input
                            type="hidden"
                            name="csrf_token"
                            value="<?= htmlspecialchars($csrfToken, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>"
                        >
                        <button class="btn btn--text" type="submit">Uitloggen</button>
                    </form>
                </nav>
            <?php else: ?>
                <nav class="site-nav site-nav--desktop" aria-label="Hoofdnavigatie">
                    <?php require __DIR__ . '/public-nav.php'; ?>
                </nav>

                <div class="site-header__actions">
                    <a class="btn btn--urgent site-header__help" href="<?= $assistanceUrl ?>">Pechhulp</a>

                    <details class="site-menu">
                        <summary>Menu</summary>
                        <nav class="site-nav" aria-label="Menu">
                            <?php require __DIR__ . '/public-nav.php'; ?>
                        </nav>
                    </details>
                </div>
            <?php endif; ?>
        </div>
    </header>

    <main id="inhoud" class="page <?= $pageClass ?>">

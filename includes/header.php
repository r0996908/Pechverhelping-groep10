<?php

/**
 * Gedeelde head en navigatie. Zet deze variabelen vóór de include:
 *
 * $pageTitle  titel in het browsertabblad
 * $basePath   pad naar de hoofdmap: '' in de hoofdmap, '../' in admin/, customer/ en mechanic/
 * $navItems   links in de navigatie: [bestand vanaf de hoofdmap => tekst]
 * $activePage bestand van de huidige pagina, vanaf de hoofdmap
 * $showLogout true toont de knop Uitloggen (de pagina moet dan $csrfToken hebben)
 * $pageClass  extra klasse voor <main>, bv. 'page--narrow' voor formulieren
 */

$pageTitle = $pageTitle ?? 'Pechverhelping';
$basePath = $basePath ?? '';
$navItems = $navItems ?? [];
$activePage = $activePage ?? '';
$showLogout = $showLogout ?? false;
$pageClass = $pageClass ?? '';
$hasAppNav = $showLogout && $navItems !== [];
?>
<!DOCTYPE html>
<html lang="nl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($pageTitle, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></title>
    <link rel="stylesheet" href="<?= $basePath ?>css/style.css">
    <meta name="theme-color" content="#12173f">
</head>
<body class="<?= $hasAppNav ? 'has-app-nav' : '' ?>">
    <header class="site-header">
        <div class="site-header__inner">
            <a class="site-header__brand" href="<?= $basePath ?>index.php">Pechverhelping</a>

            <nav class="site-nav <?= $hasAppNav ? 'site-nav--app' : '' ?>" aria-label="Hoofdnavigatie">
                <?php foreach ($navItems as $file => $label): ?>
                    <a
                        class="site-nav__link"
                        href="<?= $basePath . $file ?>"
                        <?= $file === $activePage ? 'aria-current="page"' : '' ?>
                    ><?= htmlspecialchars($label, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></a>
                <?php endforeach; ?>

                <?php if ($showLogout): ?>
                    <form class="site-nav__logout" method="post" action="<?= $basePath ?>logout.php">
                        <input
                            type="hidden"
                            name="csrf_token"
                            value="<?= htmlspecialchars($csrfToken, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>"
                        >
                        <button class="btn btn--on-dark" type="submit">Uitloggen</button>
                    </form>
                <?php endif; ?>
            </nav>
        </div>
    </header>

    <main class="page <?= $pageClass ?>">

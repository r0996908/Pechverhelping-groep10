<?php

/**
 * Links voor bezoekers. header.php toont ze twee keer: op een groot scherm en in het menu op een gsm.
 */
?>
<a class="site-nav__link" href="<?= $basePath ?>index.php#pechhulp">Pechhulp</a>
<a class="site-nav__link" href="<?= $basePath ?>index.php#dekking">Dekking</a>
<a class="site-nav__link" href="<?= $basePath ?>index.php#faq">FAQ</a>
<a class="site-nav__link" href="<?= $basePath ?>login.php" <?= $activePage === 'login.php' ? 'aria-current="page"' : '' ?>>Mijn account</a>
<a class="btn btn--outline" href="<?= $assistanceUrl ?>">Vraag pechhulp</a>

<?php

/**
 * Gedeelde foutmelding: toont $error als die niet leeg is.
 */

if (($error ?? '') !== ''): ?>
    <p class="alert alert--error" role="alert"><?= htmlspecialchars($error, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></p>
<?php endif; ?>

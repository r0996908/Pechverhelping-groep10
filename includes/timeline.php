<?php

/**
 * Gedeeld verloop van een oproep. Zet $timeline vóór de include (zie BreakdownCall::getTimeline()).
 */
?>
<ol class="timeline">
    <?php foreach ($timeline as $step): ?>
        <li
            data-status="<?= htmlspecialchars($step['status'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>"
            <?= $step['state'] === 'done' ? 'class="is-done"' : '' ?>
            <?= $step['state'] === 'current' ? 'aria-current="step"' : '' ?>
        >
            <?= htmlspecialchars($step['label'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>
            <time <?= $step['dateTime'] === null ? '' : 'datetime="' . $step['dateTime'] . '"' ?>><?= $step['time'] ?? '' ?></time>
        </li>
    <?php endforeach; ?>
</ol>

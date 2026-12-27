<?php

use App\Services\Money;

/**
 * De cijfers van één jaar. Zet $report (App\Models\ProfitReport) vóór de include.
 * Gebruikt door admin/profit.php en, na een andere jaarkeuze, door admin/profit-report.php.
 */
?>
<div class="stats">
    <p class="panel stat"><strong><?= Money::format($report->getRevenue()) ?></strong> omzet, excl. btw</p>
    <p class="panel stat"><strong><?= Money::format($report->getCosts()) ?></strong> kosten, <?= $report->getCompletedCalls() ?> <?= $report->getCompletedCalls() === 1 ? 'oproep' : 'oproepen' ?></p>
    <p class="panel stat"><strong><?= Money::format($report->getProfit()) ?></strong> winst</p>
</div>

<div class="stack">
    <section class="card">
        <div class="card__header">
            <h2 class="card__title">Omzet</h2>
        </div>
        <?php if ($report->getRevenueLines() === []): ?>
            <p>Geen betalingen in <?= $report->getYear() ?>.</p>
        <?php else: ?>
            <table class="table" aria-label="Omzet">
                <thead>
                    <tr>
                        <th scope="col">Soort</th>
                        <th scope="col">Aantal</th>
                        <th scope="col">Prijs</th>
                        <th scope="col">Totaal</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($report->getRevenueLines() as $line): ?>
                        <tr>
                            <td data-label="Soort"><?= $line['label'] ?></td>
                            <td data-label="Aantal"><?= $line['quantity'] ?></td>
                            <td data-label="Prijs"><?= Money::format($line['price']) ?></td>
                            <td data-label="Totaal"><?= Money::format($line['total']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </section>

    <section class="card">
        <div class="card__header">
            <h2 class="card__title">Per klant</h2>
        </div>
        <?php if ($report->getCustomers() === []): ?>
            <p>Geen klanten met omzet of kosten in <?= $report->getYear() ?>.</p>
        <?php else: ?>
            <table class="table" aria-label="Winst per klant">
                <thead>
                    <tr>
                        <th scope="col">Klant</th>
                        <th scope="col">Omzet</th>
                        <th scope="col">Kosten</th>
                        <th scope="col">Winst</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($report->getCustomers() as $customer): ?>
                        <tr>
                            <td data-label="Klant"><?= htmlspecialchars($customer['name'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></td>
                            <td data-label="Omzet"><?= Money::format($customer['revenue']) ?></td>
                            <td data-label="Kosten"><?= Money::format($customer['costs']) ?></td>
                            <td data-label="Winst"><?= Money::format($customer['profit']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </section>

    <section class="card">
        <div class="card__header">
            <h2 class="card__title">Per pechverhelper</h2>
        </div>
        <?php if ($report->getTechnicians() === []): ?>
            <p>Geen afgeronde oproepen in <?= $report->getYear() ?>.</p>
        <?php else: ?>
            <table class="table" aria-label="Kosten per pechverhelper">
                <thead>
                    <tr>
                        <th scope="col">Pechverhelper</th>
                        <th scope="col">Afgehandeld</th>
                        <th scope="col">Kosten</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($report->getTechnicians() as $technician): ?>
                        <tr>
                            <td data-label="Pechverhelper"><?= htmlspecialchars($technician['name'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></td>
                            <td data-label="Afgehandeld"><?= $technician['completedCalls'] ?></td>
                            <td data-label="Kosten"><?= Money::format($technician['costs']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </section>
</div>

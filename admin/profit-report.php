<?php

// AJAX: de cijfers van één jaar als stukje HTML, met dezelfde include als de pagina zelf.

use App\Models\ProfitReport;
use App\Services\JsonResponse;

require dirname(__DIR__) . '/vendor/autoload.php';

JsonResponse::requireRole('admin');

$year = filter_input(INPUT_GET, 'year', FILTER_VALIDATE_INT, ['options' => ['min_range' => 2000, 'max_range' => 2100]]);
if (!is_int($year)) {
    JsonResponse::sendError('Kies een geldig jaar.', 422);
}

try {
    $report = ProfitReport::forYear($year);
} catch (\PDOException | \RuntimeException $exception) {
    error_log($exception->getMessage());
    JsonResponse::sendError('De winst kon niet worden berekend. Probeer het opnieuw.', 500);
}

header('Content-Type: text/html; charset=utf-8');
header('Cache-Control: no-store');
require dirname(__DIR__) . '/includes/profit-report.php';

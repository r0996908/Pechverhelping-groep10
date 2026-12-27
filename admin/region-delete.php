<?php

use App\Models\Region;
use App\Services\Auth;

require dirname(__DIR__) . '/vendor/autoload.php';

Auth::requireRole('admin');

$regionId = filter_input(INPUT_POST, 'region_id', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST' || !is_int($regionId)) {
    header('Location: regions.php', true, 303);
    exit;
}

$csrfToken = $_POST['csrf_token'] ?? '';
$errorCode = '';

if (!is_string($csrfToken) || !Auth::isCsrfTokenValid($csrfToken)) {
    $errorCode = 'session';
} else {
    try {
        $errorCode = Region::delete($regionId) ? '' : 'used';
    } catch (\PDOException | \RuntimeException $exception) {
        error_log($exception->getMessage());
        $errorCode = 'failed';
    }
}

// Redirect na POST: de pagina vernieuwen verstuurt het formulier niet opnieuw.
$location = $errorCode === ''
    ? 'regions.php?success=deleted'
    : 'region-form.php?' . http_build_query(['id' => $regionId, 'error' => $errorCode]);
header('Location: ' . $location, true, 303);
exit;

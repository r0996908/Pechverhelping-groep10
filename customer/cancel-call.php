<?php

use App\Models\BreakdownCall;
use App\Services\Auth;

require dirname(__DIR__) . '/vendor/autoload.php';

Auth::requireRole('customer');

$callId = filter_input(INPUT_POST, 'call_id', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST' || !is_int($callId)) {
    header('Location: calls.php', true, 303);
    exit;
}

$csrfToken = $_POST['csrf_token'] ?? '';
$errorCode = '';

if (!is_string($csrfToken) || !Auth::isCsrfTokenValid($csrfToken)) {
    $errorCode = 'session';
} else {
    try {
        $errorCode = BreakdownCall::cancel($callId, Auth::getUserId()) ? '' : 'late';
    } catch (\PDOException | \RuntimeException $exception) {
        error_log($exception->getMessage());
        $errorCode = 'failed';
    }
}

// Redirect na POST: de pagina vernieuwen verstuurt het formulier niet opnieuw.
$query = http_build_query(['id' => $callId] + ($errorCode === '' ? [] : ['error' => $errorCode]));
header('Location: call.php?' . $query, true, 303);
exit;

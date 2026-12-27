<?php

use App\Models\BreakdownCall;
use App\Services\Auth;

require dirname(__DIR__) . '/vendor/autoload.php';

const MAX_NOTES_LENGTH = 2000;

Auth::requireRole('technician');

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    header('Location: index.php', true, 303);
    exit;
}

$callId = filter_input(INPUT_POST, 'call_id', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$csrfToken = $_POST['csrf_token'] ?? '';
$status = $_POST['status'] ?? '';
$notes = $_POST['notes'] ?? '';

if (!is_int($callId)) {
    header('Location: index.php', true, 303);
    exit;
}

$notes = is_string($notes) ? trim($notes) : '';
$errorCode = '';

if (!is_string($csrfToken) || !Auth::isCsrfTokenValid($csrfToken)) {
    $errorCode = 'session';
} elseif ($status === 'completed' && !preg_match('/^.{1,' . MAX_NOTES_LENGTH . '}$/su', $notes)) {
    $errorCode = 'notes';
} else {
    try {
        $technicianId = Auth::getUserId();
        $isChanged = $status === 'completed'
            ? BreakdownCall::complete($callId, $technicianId, $notes)
            : is_string($status) && BreakdownCall::updateStatus($callId, $technicianId, $status);
        $errorCode = $isChanged ? '' : 'order';
    } catch (\PDOException | \RuntimeException $exception) {
        error_log($exception->getMessage());
        $errorCode = 'failed';
    }
}

// Redirect na POST: de pagina vernieuwen verstuurt het formulier niet opnieuw.
$query = http_build_query(['id' => $callId] + ($errorCode === '' ? [] : ['error' => $errorCode]));
header('Location: call.php?' . $query, true, 303);
exit;

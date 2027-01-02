<?php

use App\Models\BreakdownCall;
use App\Services\Auth;
use App\Services\Csrf;
use App\Services\FormDraft;
use App\Services\Validator;

require dirname(__DIR__) . '/vendor/autoload.php';

Auth::requireRole('technician');

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    header('Location: index.php', true, 303);
    exit;
}

$callId = filter_input(INPUT_POST, 'call_id', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$status = $_POST['status'] ?? '';

if (!is_int($callId)) {
    header('Location: index.php', true, 303);
    exit;
}

$validator = new Validator($_POST);
if ($status === 'completed') {
    $validator->checkText('notes', 2000, true);
}
$notes = $validator->getValue('notes');
$errorCode = '';

if (!Csrf::isValid($_POST['csrf_token'] ?? '')) {
    $errorCode = 'session';
} elseif (!$validator->isValid()) {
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

if ($errorCode !== '' && $status === 'completed') {
    FormDraft::save('notes-' . $callId, $notes);
}

// Redirect na POST: de pagina vernieuwen verstuurt het formulier niet opnieuw.
$query = http_build_query(['id' => $callId] + ($errorCode === '' ? [] : ['error' => $errorCode]));
header('Location: call.php?' . $query, true, 303);
exit;

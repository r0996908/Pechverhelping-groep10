<?php

use App\Models\BreakdownCall;
use App\Services\Auth;
use App\Services\JsonResponse;

require dirname(__DIR__) . '/vendor/autoload.php';

JsonResponse::requireRole('customer');

$callId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$call = null;

try {
    // De klant komt uit de sessie: de oproep van iemand anders geeft hier null.
    $call = is_int($callId) ? BreakdownCall::findByIdForCustomer($callId, Auth::getUserId()) : null;
} catch (\PDOException | \RuntimeException $exception) {
    error_log($exception->getMessage());
    JsonResponse::sendError('De status kon niet worden geladen.', 500);
}

if ($call === null) {
    JsonResponse::sendError('Deze oproep bestaat niet of is niet van jou.', 404);
}

JsonResponse::send([
    'status' => $call->getStatus(),
    'statusLabel' => $call->getStatusLabel(),
    'message' => $call->getCustomerMessage(),
    'canBeCancelled' => $call->canBeCancelled(),
    'isClosed' => $call->isClosed(),
    'technicianName' => $call->getTechnicianName(),
    'notes' => $call->getNotes(),
    'timeline' => $call->getTimeline(),
]);

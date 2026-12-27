<?php

use App\Models\BreakdownCall;
use App\Models\Technician;
use App\Services\Auth;
use App\Services\JsonResponse;

require dirname(__DIR__) . '/vendor/autoload.php';

JsonResponse::requireRole('technician');

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    header('Allow: POST');
    JsonResponse::sendError('Deze actie kan enkel met POST.', 405);
}

$csrfToken = $_POST['csrf_token'] ?? '';
if (!is_string($csrfToken) || !Auth::isCsrfTokenValid($csrfToken)) {
    JsonResponse::sendError('Je sessie is verlopen. Vernieuw de pagina en probeer het opnieuw.', 403);
}

$callId = filter_input(INPUT_POST, 'call_id', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
if (!is_int($callId)) {
    JsonResponse::sendError('Deze oproep bestaat niet.', 422);
}

$isAccepted = false;

try {
    // De regio komt uit de database en nooit uit de browser.
    $technician = Technician::findByUserId(Auth::getUserId());
    $isAccepted = $technician !== null
        && BreakdownCall::accept($callId, $technician->getUserId(), $technician->getRegionId());
} catch (\PDOException | \RuntimeException $exception) {
    error_log($exception->getMessage());
    JsonResponse::sendError('De oproep kon niet worden aanvaard. Probeer het opnieuw.', 500);
}

if (!$isAccepted) {
    JsonResponse::sendError('Deze oproep is al aangenomen of niet meer open.', 409);
}

JsonResponse::send(['message' => 'Je hebt de oproep aanvaard.']);

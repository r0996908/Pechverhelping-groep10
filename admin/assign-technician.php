<?php

use App\Models\BreakdownCall;
use App\Models\Technician;
use App\Services\Auth;
use App\Services\JsonResponse;

require dirname(__DIR__) . '/vendor/autoload.php';

JsonResponse::requireRole('admin');

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    header('Allow: POST');
    JsonResponse::sendError('Deze actie kan enkel met POST.', 405);
}

$csrfToken = $_POST['csrf_token'] ?? '';
if (!is_string($csrfToken) || !Auth::isCsrfTokenValid($csrfToken)) {
    JsonResponse::sendError('Je sessie is verlopen. Vernieuw de pagina en probeer het opnieuw.', 403);
}

$idOptions = ['options' => ['min_range' => 1]];
$callId = filter_input(INPUT_POST, 'call_id', FILTER_VALIDATE_INT, $idOptions);
$technicianId = filter_input(INPUT_POST, 'technician_id', FILTER_VALIDATE_INT, $idOptions);
if (!is_int($callId) || !is_int($technicianId)) {
    JsonResponse::sendError('Kies een pechverhelper.', 422);
}

$technician = null;
$isAssigned = false;

try {
    // Enkel wie nu actief en beschikbaar is, ook als de keuzelijst in de browser verouderd is
    foreach (Technician::findAvailable() as $availableTechnician) {
        if ($availableTechnician->getUserId() === $technicianId) {
            $technician = $availableTechnician;
        }
    }

    $isAssigned = $technician !== null
        && BreakdownCall::assignTechnician($callId, $technicianId, Auth::getUserId());
} catch (\PDOException | \RuntimeException $exception) {
    error_log($exception->getMessage());
    JsonResponse::sendError('De pechverhelper kon niet worden toegewezen. Probeer het opnieuw.', 500);
}

if ($technician === null) {
    JsonResponse::sendError('Deze pechverhelper is niet meer beschikbaar. Kies iemand anders.', 422);
}

if (!$isAssigned) {
    JsonResponse::sendError('Deze oproep is al toegewezen of staat niet meer open.', 409);
}

JsonResponse::send([
    'success' => true,
    'message' => 'De oproep is toegewezen aan ' . $technician->getFullName() . '.',
]);

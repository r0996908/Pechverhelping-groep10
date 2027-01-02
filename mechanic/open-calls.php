<?php

use App\Models\BreakdownCall;
use App\Models\Technician;
use App\Services\Auth;
use App\Services\JsonResponse;

require dirname(__DIR__) . '/vendor/autoload.php';

JsonResponse::requireRole('technician');

$openCalls = [];
$myCalls = [];

try {
    $technician = Technician::findByUserId(Auth::getUserId());

    if ($technician !== null) {
        $openCalls = BreakdownCall::findOpenByRegion($technician->getRegionId());
        $myCalls = BreakdownCall::findActiveByTechnician($technician->getUserId());
    }
} catch (\PDOException | \RuntimeException $exception) {
    error_log($exception->getMessage());
    JsonResponse::sendError('De oproepen konden niet worden geladen.', 500);
}

$toArray = static fn (BreakdownCall $call): array => $call->toArray();

JsonResponse::send([
    'openCalls' => array_map($toArray, $openCalls),
    'myCalls' => array_map($toArray, $myCalls),
]);

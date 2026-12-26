<?php

use App\Models\Membership;
use App\Models\Vehicle;
use App\Services\Auth;

require dirname(__DIR__, 2) . '/vendor/autoload.php';

header('Content-Type: application/json; charset=UTF-8');

if (!Auth::hasRole('customer')) {
    http_response_code(401);
    echo json_encode(['found' => false, 'hasActiveMembership' => false], JSON_UNESCAPED_UNICODE);
    exit;
}

$licensePlate = $_GET['plate'] ?? '';
if (!is_string($licensePlate)) {
    http_response_code(400);
    echo json_encode(['found' => false, 'hasActiveMembership' => false], JSON_UNESCAPED_UNICODE);
    exit;
}

$licensePlate = trim($licensePlate);
if ($licensePlate === '' || strlen($licensePlate) > 15) {
    http_response_code(400);
    echo json_encode(['found' => false, 'hasActiveMembership' => false], JSON_UNESCAPED_UNICODE);
    exit;
}

try {
    $customerId = Auth::getUserId();
    $vehicle = Vehicle::findByLicensePlateForCustomer($customerId, $licensePlate);

    if ($vehicle === null) {
        echo json_encode(['found' => false, 'hasActiveMembership' => false], JSON_UNESCAPED_UNICODE);
        exit;
    }

    $hasActiveMembership = Membership::hasActive($customerId, (int) $vehicle['id']);
    echo json_encode([
        'found' => true,
        'hasActiveMembership' => $hasActiveMembership,
    ], JSON_UNESCAPED_UNICODE);
} catch (\PDOException | \RuntimeException $exception) {
    error_log($exception->getMessage());
    http_response_code(500);
    echo json_encode(['found' => false, 'hasActiveMembership' => false], JSON_UNESCAPED_UNICODE);
}

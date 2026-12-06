<?php

use App\Models\Customer;
use App\Models\Vehicle;
use App\Services\Auth;

require dirname(__DIR__, 2) . '/vendor/autoload.php';

header('Content-Type: application/json; charset=utf-8');

Auth::requireRole('customer');
$customerId = Auth::getUserId();

if (!Customer::hasBillingAddress($customerId)) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Je facturatieadres ontbreekt.']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Ongeldige aanvraag.']);
    exit;
}

$csrfToken = $_POST['csrf_token'] ?? '';
$id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);

if (!is_string($csrfToken) || !Auth::isCsrfTokenValid($csrfToken)) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Je sessie is verlopen. Vernieuw de pagina.']);
    exit;
}

if ($id === false) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Ongeldig voertuig.']);
    exit;
}

$vehicle = Vehicle::findByIdAndCustomer((int) $id, $customerId);
if ($vehicle === null) {
    http_response_code(404);
    echo json_encode(['success' => false, 'message' => 'Dit voertuig behoort niet tot jouw account.']);
    exit;
}

try {
    if (!Vehicle::delete((int) $id, $customerId)) {
        http_response_code(404);
        echo json_encode(['success' => false, 'message' => 'Het voertuig kon niet worden gevonden.']);
        exit;
    }

    echo json_encode(['success' => true, 'message' => 'Voertuig verwijderd.']);
} catch (\PDOException $exception) {
    if (Vehicle::isForeignKeyViolation($exception)) {
        http_response_code(409);
        echo json_encode([
            'success' => false,
            'message' => 'Dit voertuig kan niet worden verwijderd omdat er nog een lidmaatschap of oproep aan gekoppeld is.',
        ]);
        exit;
    }

    error_log($exception->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Het voertuig kon niet worden verwijderd.']);
}

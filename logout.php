<?php

use App\Services\Auth;

require __DIR__ . '/vendor/autoload.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    header('Allow: POST');
    exit('Methode niet toegestaan.');
}

$csrfToken = $_POST['csrf_token'] ?? '';
if (!is_string($csrfToken) || !Auth::isCsrfTokenValid($csrfToken)) {
    http_response_code(403);
    exit('Ongeldig verzoek. Vernieuw de pagina en probeer opnieuw.');
}

try {
    Auth::logout();
} catch (\RuntimeException $exception) {
    error_log($exception->getMessage());
    http_response_code(500);
    exit('Uitloggen is momenteel niet mogelijk.');
}

header('Location: login.php', true, 303);
exit;

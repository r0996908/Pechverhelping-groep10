<?php

use App\Models\BreakdownCall;
use App\Models\Membership;
use App\Models\Region;
use App\Services\Auth;
use App\Services\Csrf;
use App\Services\JsonResponse;
use App\Services\Validator;

require dirname(dirname(__DIR__)) . '/vendor/autoload.php';

JsonResponse::requireRole('customer');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    JsonResponse::sendError('Gebruik POST om een oproep aan te maken.', 405);
}

if (!Csrf::isValid($_POST['csrf_token'] ?? null)) {
    JsonResponse::sendError('Je sessie is verlopen. Vernieuw de pagina en probeer opnieuw.', 419);
}

try {
    $validator = new Validator($_POST);
    $validator->checkChoice('vehicle_id', array_map(
        static fn (array $membership): string => (string) $membership['vehicle_id'],
        Membership::findByCustomer(Auth::getUserId())
    ));
    $validator->checkText('location_address', 255);
    $validator->checkPostalCode('postal_code', true);
    $validator->checkText('problem_description', 2000, true);
    $validator->checkPhone('contact_phone');
    $validator->checkEmail('contact_email');

    if (!$validator->isValid()) {
        JsonResponse::send([
            'success' => false,
            'message' => Validator::ERROR_SUMMARY,
            'errors' => $validator->getErrors(),
        ], 422);
    }

    $customerId = Auth::getUserId();
    $vehicleId = (int) $validator->getValue('vehicle_id');
    $membership = Membership::findActiveByVehicle($customerId, $vehicleId);

    if ($membership === null) {
        JsonResponse::send([
            'success' => false,
            'message' => 'Dit voertuig heeft geen actief lidmaatschap.',
            'errors' => ['vehicle_id' => 'Dit voertuig heeft geen actief lidmaatschap.'],
        ], 422);
    }

    $region = Region::findByPostalCode($validator->getValue('postal_code'));
    if ($region === null) {
        JsonResponse::send([
            'success' => false,
            'message' => 'Voor deze postcode is geen regio gevonden.',
            'errors' => ['postal_code' => 'Voor deze postcode is geen regio gevonden.'],
        ], 422);
    }

    $lat = $validator->getValue('location_lat');
    $lng = $validator->getValue('location_lng');
    $locationLat = $lat === '' ? null : filter_var($lat, FILTER_VALIDATE_FLOAT);
    $locationLng = $lng === '' ? null : filter_var($lng, FILTER_VALIDATE_FLOAT);

    if (($lat !== '' && $locationLat === false) || ($lng !== '' && $locationLng === false)) {
        JsonResponse::send([
            'success' => false,
            'message' => 'De GPS-coördinaten zijn ongeldig.',
            'errors' => ['location_address' => 'De GPS-coördinaten zijn ongeldig.'],
        ], 422);
    }

    if ($locationLat !== null && ($locationLat < -90 || $locationLat > 90)) {
        JsonResponse::sendError('De breedtegraad ligt buiten het toegestane bereik.', 422);
    }
    if ($locationLng !== null && ($locationLng < -180 || $locationLng > 180)) {
        JsonResponse::sendError('De lengtegraad ligt buiten het toegestane bereik.', 422);
    }

    $usedCalls = BreakdownCall::countInMembershipYear((int) $membership['id']);
    $callNumber = $usedCalls + 1;
    $freeCalls = (int) $membership['free_calls'];
    $isExtraPaid = $callNumber > $freeCalls ? 1 : 0;
    $customerFee = $isExtraPaid === 1 ? 80.0 : 0.0;
    $warningAcknowledged = ($_POST['warning_acknowledged'] ?? '') === '1';

    if ($isExtraPaid === 1 && !$warningAcknowledged) {
        JsonResponse::send([
            'success' => false,
            'code' => 'confirmation_required',
            'message' => 'Bevestiging nodig: dit is je ' . $callNumber . 'e oproep, die kost €80.',
            'call_number' => $callNumber,
            'fee_excl_vat' => $customerFee,
        ], 409);
    }

    $call = BreakdownCall::create([
        'customer_id' => $customerId,
        'vehicle_id' => $vehicleId,
        'membership_id' => (int) $membership['id'],
        'region_id' => $region->getId(),
        'location_address' => $validator->getValue('location_address'),
        'location_lat' => $locationLat,
        'location_lng' => $locationLng,
        'problem_description' => $validator->getValue('problem_description'),
        'contact_phone' => $validator->getValue('contact_phone'),
        'contact_email' => $validator->getValue('contact_email'),
        'call_number_in_year' => $callNumber,
        'is_extra_paid' => $isExtraPaid,
        'warning_acknowledged' => $isExtraPaid === 1 ? 1 : 0,
        'customer_fee_excl_vat' => $customerFee,
    ]);

    if ($call === null) {
        JsonResponse::sendError('Er is net nog een oproep voor dit voertuig verstuurd. Kijk bij je oproepen.', 409);
    }

    JsonResponse::send([
        'success' => true,
        'message' => 'Je oproep is verstuurd.',
        'call_id' => $call['id'],
        'dossier_number' => $call['dossier_number'],
    ], 201);
} catch (\Throwable $exception) {
    error_log($exception->getMessage());
    JsonResponse::sendError('Je oproep kon niet worden aangemaakt. Probeer het opnieuw.', 500);
}

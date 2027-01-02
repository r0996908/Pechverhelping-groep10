<?php

use App\Models\Customer;
use App\Models\Membership;
use App\Models\User;
use App\Services\Auth;
use App\Services\Csrf;

require dirname(dirname(__DIR__)) . '/vendor/autoload.php';

Auth::requireRole('customer');
$userId = Auth::getUserId();
$user = null;
$memberships = [];
$billingAddress = null;
$error = '';

try {
    $user = User::findById($userId);
    $billingAddress = Customer::findBillingAddress($userId);

    if ($billingAddress === null) {
        header('Location: ../../billing-address.php', true, 303);
        exit;
    }

    Membership::expireOutdated();
    $memberships = array_values(array_filter(
        Membership::findByCustomer($userId),
        static fn (array $membership): bool => $membership['status'] === 'active'
    ));
} catch (\PDOException | \RuntimeException $exception) {
    error_log($exception->getMessage());
    $error = 'Het formulier kon niet worden geladen. Probeer het later opnieuw.';
}

$csrfToken = Csrf::getToken();

$pageTitle = 'Pechhulp aanvragen';
$basePath = '../../';
$pageClass = 'page--narrow page--billing';
$pageScript = $memberships === [] ? '' : 'public/js/new-call.js';
$navItems = ['customer/index.php' => 'Overzicht', 'customer/memberships.php' => 'Mijn lidmaatschappen'];
$showLogout = true;

require dirname(dirname(__DIR__)) . '/includes/header.php';
?>
        <h1>Pechhulp aanvragen</h1>

        <?php require dirname(dirname(__DIR__)) . '/includes/alert.php'; ?>

        <?php if ($error === '' && $memberships === []): ?>
            <p>Je hebt geen actief lidmaatschap. Daarom kun je nog geen pechhulp aanvragen.</p>
            <p><a href="../../customer/memberships.php">Bekijk je lidmaatschappen</a></p>
        <?php elseif ($error === ''): ?>
        <p>Vul je locatie en het probleem in. Je facturatieadres wordt alvast gebruikt.</p>

        <div class="alert alert--error" id="call-error" role="alert" hidden></div>
        <div class="alert alert--success" id="call-success" role="status" hidden></div>

        <form class="form" id="new-call-form" method="post" action="../ajax/create_call.php">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">
            <input type="hidden" name="location_lat" id="location_lat">
            <input type="hidden" name="location_lng" id="location_lng">

            <div class="form__field">
                <label for="vehicle_id">Voertuig</label>
                <select id="vehicle_id" name="vehicle_id" required>
                    <option value="">Kies een voertuig</option>
                    <?php foreach ($memberships as $membership): ?>
                        <option value="<?= (int) $membership['vehicle_id'] ?>">
                            <?= htmlspecialchars($membership['license_plate'] . ' - ' . $membership['brand'] . ' ' . $membership['model'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <p class="form__error" id="vehicle_id-error" hidden></p>
            </div>

            <?php
            $billingAddressText = trim(
                $billingAddress['billing_street'] . ' ' .
                $billingAddress['billing_number'] . ', ' .
                $billingAddress['billing_postal_code'] . ' ' .
                $billingAddress['billing_city']
            );
            ?>
            <div class="form__field">
                <label for="location_address">Adres</label>
                <input id="location_address" name="location_address" maxlength="255" autocomplete="street-address"
                       value="<?= htmlspecialchars($billingAddressText, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>" required>
                <p class="form__error" id="location_address-error" hidden></p>
            </div>

            <div class="form__row">
                <div class="form__field">
                    <label for="postal_code">Postcode</label>
                    <input id="postal_code" name="postal_code" maxlength="10" autocomplete="postal-code"
                           value="<?= htmlspecialchars($billingAddress['billing_postal_code'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>" required>
                    <p class="form__error" id="postal_code-error" hidden></p>
                </div>
                <div class="form__field">
                    <button class="btn btn--outline" id="use-location" type="button">Gebruik mijn locatie</button>
                    <p class="form__hint" id="location-status" role="status">Locatie is optioneel.</p>
                </div>
            </div>

            <div class="form__field">
                <label for="problem_description">Probleembeschrijving</label>
                <textarea id="problem_description" name="problem_description" maxlength="2000" rows="5" required></textarea>
                <p class="form__error" id="problem_description-error" hidden></p>
            </div>

            <div class="form__row">
                <div class="form__field">
                    <label for="contact_phone">Telefoon</label>
                    <input id="contact_phone" name="contact_phone" type="tel" maxlength="20"
                           value="<?= htmlspecialchars($user?->getPhone() ?? '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>" required>
                    <p class="form__error" id="contact_phone-error" hidden></p>
                </div>
                <div class="form__field">
                    <label for="contact_email">E-mail</label>
                    <input id="contact_email" name="contact_email" type="email" maxlength="100"
                           value="<?= htmlspecialchars($user?->getEmail() ?? '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>" required>
                    <p class="form__error" id="contact_email-error" hidden></p>
                </div>
            </div>

            <div class="alert" id="extra-call-warning" role="alert" hidden>
                <p id="extra-call-warning-text"></p>
                <label class="form__check">
                    <input type="checkbox" name="warning_acknowledged" id="warning_acknowledged" value="1">
                    Ik bevestig dat ik deze extra oproep wil aanvragen en €80 (excl. btw) betaal.
                </label>
            </div>

            <button class="btn btn--primary" id="submit-call" type="submit">Oproep versturen</button>
        </form>
        <?php endif; ?>

<?php require dirname(dirname(__DIR__)) . '/includes/footer.php'; ?>

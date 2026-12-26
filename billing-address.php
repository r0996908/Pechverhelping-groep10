<?php

use App\Models\Customer;
use App\Services\Auth;

require __DIR__ . '/vendor/autoload.php';

Auth::requireRole('customer');
$userId = Auth::getUserId();

if (Customer::hasBillingAddress($userId)) {
    Auth::redirectToDashboard();
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrfToken = $_POST['csrf_token'] ?? '';
    $street = $_POST['billing_street'] ?? '';
    $number = $_POST['billing_number'] ?? '';
    $postalCode = $_POST['billing_postal_code'] ?? '';
    $city = $_POST['billing_city'] ?? '';
    $country = $_POST['billing_country'] ?? '';

    if (!is_string($csrfToken) || !Auth::isCsrfTokenValid($csrfToken)) {
        $error = 'Je sessie is verlopen. Vernieuw de pagina en probeer opnieuw.';
    } elseif (
        !is_string($street)
        || !is_string($number)
        || !is_string($postalCode)
        || !is_string($city)
        || !is_string($country)
    ) {
        $error = 'Vul alle adresgegevens geldig in.';
    } else {
        $street = trim($street);
        $number = trim($number);
        $postalCode = trim($postalCode);
        $city = trim($city);
        $country = trim($country);

        if (
            $street === ''
            || $number === ''
            || $postalCode === ''
            || $city === ''
            || $country === ''
        ) {
            $error = 'Vul alle adresvelden in.';
        } else {
            try {
                Customer::saveBillingAddress($userId, $street, $number, $postalCode, $city, $country);
                Auth::redirectToDashboard();
            } catch (\PDOException | \RuntimeException $exception) {
                error_log($exception->getMessage());
                $error = 'Het facturatieadres kon niet worden opgeslagen. Probeer het opnieuw.';
            }
        }
    }
}

$csrfToken = Auth::getCsrfToken();

$pageTitle = 'Facturatieadres';
$showLogout = true;
$pageClass = 'page--narrow page--billing';

require __DIR__ . '/includes/header.php';
?>
        <h1>Facturatieadres</h1>
        <p>Vul je facturatieadres in om je klantaccount af te ronden.</p>

        <?php require __DIR__ . '/includes/alert.php'; ?>

        <form class="form" method="post" action="billing-address.php">
            <input
                type="hidden"
                name="csrf_token"
                value="<?= htmlspecialchars($csrfToken, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>"
            >

            <label for="billing_street">Straat</label>
            <input id="billing_street" name="billing_street" autocomplete="address-line1" required>

            <div class="form__row">
                <div>
                    <label for="billing_number">Huisnummer</label>
                    <input id="billing_number" name="billing_number" required>
                </div>
                <div>
                    <label for="billing_postal_code">Postcode</label>
                    <input id="billing_postal_code" name="billing_postal_code" autocomplete="postal-code" required>
                </div>
            </div>

            <label for="billing_city">Plaats</label>
            <input id="billing_city" name="billing_city" autocomplete="address-level2" required>

            <label for="billing_country">Land</label>
            <input id="billing_country" name="billing_country" autocomplete="country-name" required>

            <button class="btn btn--primary" type="submit">Facturatieadres opslaan</button>
        </form>

<?php require __DIR__ . '/includes/footer.php'; ?>

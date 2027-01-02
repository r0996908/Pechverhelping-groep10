<?php

use App\Models\Customer;
use App\Services\Auth;
use App\Services\Csrf;
use App\Services\Validator;

require __DIR__ . '/vendor/autoload.php';

Auth::requireRole('customer');
$userId = Auth::getUserId();

if (Customer::hasBillingAddress($userId)) {
    Auth::redirectToDashboard();
}

$error = '';
$validator = new Validator();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $validator = new Validator($_POST);
    $isBelgian = in_array(
        strtolower(str_replace(['ë', 'Ë'], 'e', $validator->getValue('billing_country'))),
        ['', 'be', 'belgie', 'belgium', 'belgique'],
        true
    );
    $validator->checkText('billing_street', 100);
    $validator->checkText('billing_number', 10);
    $validator->checkPostalCode('billing_postal_code', $isBelgian);
    $validator->checkText('billing_city', 60);
    $validator->checkText('billing_country', 60);

    if (!Csrf::isValid($_POST['csrf_token'] ?? '')) {
        $error = 'Je sessie is verlopen. Vernieuw de pagina en probeer opnieuw.';
    } elseif (!$validator->isValid()) {
        $error = Validator::ERROR_SUMMARY;
    } else {
        try {
            Customer::saveBillingAddress(
                $userId,
                $validator->getValue('billing_street'),
                $validator->getValue('billing_number'),
                $validator->getValue('billing_postal_code'),
                $validator->getValue('billing_city'),
                $validator->getValue('billing_country')
            );
            Auth::redirectToDashboard();
        } catch (\PDOException | \RuntimeException $exception) {
            error_log($exception->getMessage());
            $error = 'Het facturatieadres kon niet worden opgeslagen. Probeer het opnieuw.';
        }
    }
}

$csrfToken = Csrf::getToken();

$pageTitle = 'Facturatieadres';
$showLogout = true;
$pageClass = 'page--narrow page--billing';
$pageScript = 'js/form.js';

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

            <?php foreach ([
                ['name' => 'billing_street', 'label' => 'Straat', 'maxlength' => 100, 'autocomplete' => 'address-line1'],
            ] as $field): ?>
                <?php require __DIR__ . '/includes/field.php'; ?>
            <?php endforeach; ?>

            <div class="form__row">
                <?php foreach ([
                    ['name' => 'billing_number', 'label' => 'Huisnummer', 'maxlength' => 10],
                    ['name' => 'billing_postal_code', 'label' => 'Postcode', 'maxlength' => 10, 'autocomplete' => 'postal-code'],
                ] as $field): ?>
                    <?php require __DIR__ . '/includes/field.php'; ?>
                <?php endforeach; ?>
            </div>

            <?php foreach ([
                ['name' => 'billing_city', 'label' => 'Plaats', 'maxlength' => 60, 'autocomplete' => 'address-level2'],
                ['name' => 'billing_country', 'label' => 'Land', 'maxlength' => 60, 'autocomplete' => 'country-name'],
            ] as $field): ?>
                <?php require __DIR__ . '/includes/field.php'; ?>
            <?php endforeach; ?>

            <button class="btn btn--primary" type="submit">Facturatieadres opslaan</button>
        </form>

<?php require __DIR__ . '/includes/footer.php'; ?>

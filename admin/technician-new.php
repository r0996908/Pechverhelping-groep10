<?php

use App\Models\Region;
use App\Models\Technician;
use App\Models\User;
use App\Services\Auth;
use App\Services\Csrf;
use App\Services\Validator;

require dirname(__DIR__) . '/vendor/autoload.php';

Auth::requireRole('admin');

$validator = new Validator();
$regions = [];
$error = '';

try {
    $regions = Region::findAll();
} catch (\PDOException | \RuntimeException $exception) {
    error_log($exception->getMessage());
    $error = 'De regio\'s konden niet worden geladen. Probeer het later opnieuw.';
}

if ($error === '' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $validator = new Validator($_POST);
    $validator->checkText('username', 50);
    $validator->checkEmail('email');
    $validator->checkText('first_name', 50);
    $validator->checkText('last_name', 50);
    $validator->checkPhone('phone');
    $validator->checkPassword('password', 'password_confirmation');
    $validator->checkChoice(
        'region_id',
        array_map(static fn (Region $region): string => (string) $region->getId(), $regions)
    );

    if (!Csrf::isValid($_POST['csrf_token'] ?? '')) {
        $error = 'Je sessie is verlopen. Vernieuw de pagina en probeer opnieuw.';
    } else {
        try {
            if (!$validator->hasError('username') && !$validator->hasError('email')) {
                foreach (User::findTakenFields($validator->getValue('username'), $validator->getValue('email')) as $field) {
                    $validator->addError($field, 'Dit is al in gebruik. Kies iets anders.');
                }
            }

            if ($validator->isValid()) {
                Technician::create(
                    $validator->getValue('username'),
                    $validator->getValue('email'),
                    password_hash($validator->getPassword('password'), PASSWORD_BCRYPT, ['cost' => 12]),
                    $validator->getValue('first_name'),
                    $validator->getValue('last_name'),
                    $validator->getValue('phone'),
                    (int) $validator->getValue('region_id'),
                    Auth::getUserId()
                );
                header('Location: technicians.php?created=1', true, 303);
                exit;
            }

            $error = Validator::ERROR_SUMMARY;
        } catch (\PDOException | \RuntimeException $exception) {
            error_log($exception->getMessage());
            $error = 'De pechverhelper kon niet worden toegevoegd. Probeer het later opnieuw.';
        }
    }
}

$csrfToken = Csrf::getToken();

$pageTitle = 'Pechverhelper toevoegen';
$basePath = '../';
$navItems = require dirname(__DIR__) . '/includes/admin-nav.php';
$activePage = 'admin/technicians.php';
$showLogout = true;
$pageScript = 'js/form.js';

require dirname(__DIR__) . '/includes/header.php';
?>
        <div class="page__head">
            <h1>Pechverhelper toevoegen</h1>
            <p>Geef het e-mailadres en het wachtwoord daarna zelf door aan de pechverhelper.</p>
        </div>

        <div class="stack">
            <?php require dirname(__DIR__) . '/includes/alert.php'; ?>

            <form class="card form" method="post" action="technician-new.php">
                <input
                    type="hidden"
                    name="csrf_token"
                    value="<?= htmlspecialchars($csrfToken, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>"
                >

                <div class="form__row">
                    <?php foreach ([
                        ['name' => 'first_name', 'label' => 'Voornaam', 'maxlength' => 50],
                        ['name' => 'last_name', 'label' => 'Achternaam', 'maxlength' => 50],
                        ['name' => 'email', 'label' => 'E-mailadres', 'type' => 'email', 'maxlength' => 100],
                        ['name' => 'phone', 'label' => 'Telefoonnummer', 'type' => 'tel', 'maxlength' => 20],
                        ['name' => 'username', 'label' => 'Gebruikersnaam', 'maxlength' => 50],
                    ] as $field): ?>
                        <?php require dirname(__DIR__) . '/includes/field.php'; ?>
                    <?php endforeach; ?>
                    <div class="form__field">
                        <label for="region_id">Regio</label>
                        <select id="region_id" name="region_id" aria-describedby="region_id-error" <?= $validator->hasError('region_id') ? 'aria-invalid="true"' : '' ?> required>
                            <option value="">Kies een regio</option>
                            <?php foreach ($regions as $region): ?>
                                <option value="<?= $region->getId() ?>" <?= (string) $region->getId() === $validator->getValue('region_id') ? 'selected' : '' ?>><?= htmlspecialchars($region->getName(), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></option>
                            <?php endforeach; ?>
                        </select>
                        <?php
                        $fieldName = 'region_id';
                        require dirname(__DIR__) . '/includes/field-error.php';
                        ?>
                    </div>
                    <?php foreach ([
                        ['name' => 'password', 'label' => 'Wachtwoord (minimaal 8 tekens)', 'type' => 'password', 'minlength' => 8, 'autocomplete' => 'new-password'],
                        ['name' => 'password_confirmation', 'label' => 'Herhaal wachtwoord', 'type' => 'password', 'minlength' => 8, 'autocomplete' => 'new-password'],
                    ] as $field): ?>
                        <?php require dirname(__DIR__) . '/includes/field.php'; ?>
                    <?php endforeach; ?>
                </div>

                <button class="btn btn--primary" type="submit">Pechverhelper toevoegen</button>
            </form>

            <p><a href="technicians.php">Terug naar alle pechverhelpers</a></p>
        </div>

<?php require dirname(__DIR__) . '/includes/footer.php'; ?>

<?php

use App\Models\Region;
use App\Models\Technician;
use App\Models\User;
use App\Services\Auth;

require dirname(__DIR__) . '/vendor/autoload.php';

Auth::requireRole('admin');

// De velden met hun maximale lengte in de database
$maxLengths = ['first_name' => 50, 'last_name' => 50, 'username' => 50, 'email' => 100, 'phone' => 20];
$values = array_fill_keys(array_keys($maxLengths), '');
$regionId = 0;
$regions = [];
$error = '';

try {
    $regions = Region::findAll();
} catch (\PDOException | \RuntimeException $exception) {
    error_log($exception->getMessage());
    $error = 'De regio\'s konden niet worden geladen. Probeer het later opnieuw.';
}

if ($error === '' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrfToken = $_POST['csrf_token'] ?? '';
    $password = $_POST['password'] ?? '';
    $passwordConfirmation = $_POST['password_confirmation'] ?? '';
    $regionId = (int) filter_input(INPUT_POST, 'region_id', FILTER_VALIDATE_INT);
    $hasInvalidField = false;

    foreach ($maxLengths as $field => $maxLength) {
        $value = $_POST[$field] ?? '';
        $values[$field] = is_string($value) ? trim($value) : '';

        // De u-optie telt tekens in plaats van bytes en weigert ongeldige tekst
        if (preg_match('/^.{1,' . $maxLength . '}$/u', $values[$field]) !== 1) {
            $hasInvalidField = true;
        }
    }
    $values['email'] = strtolower($values['email']);

    $regionIds = array_map(static fn (Region $region): int => $region->getId(), $regions);

    if (!is_string($csrfToken) || !Auth::isCsrfTokenValid($csrfToken)) {
        $error = 'Je sessie is verlopen. Vernieuw de pagina en probeer opnieuw.';
    } elseif ($hasInvalidField || !filter_var($values['email'], FILTER_VALIDATE_EMAIL)) {
        $error = 'Vul alle gegevens in met een geldig e-mailadres.';
    } elseif (!in_array($regionId, $regionIds, true)) {
        $error = 'Kies een regio uit de lijst.';
    } elseif (!is_string($password) || strlen($password) < 8) {
        $error = 'Kies een wachtwoord van minimaal 8 tekens.';
    } elseif (strlen($password) > 72) {
        $error = 'Het wachtwoord mag maximaal 72 bytes lang zijn.';
    } elseif (!is_string($passwordConfirmation) || !hash_equals($password, $passwordConfirmation)) {
        $error = 'De wachtwoorden komen niet overeen.';
    } else {
        try {
            if (User::accountExists($values['username'], $values['email'])) {
                $error = 'Deze gebruikersnaam of dit e-mailadres is al in gebruik.';
            } else {
                Technician::create(
                    $values['username'],
                    $values['email'],
                    password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]),
                    $values['first_name'],
                    $values['last_name'],
                    $values['phone'],
                    $regionId,
                    Auth::getUserId()
                );
                header('Location: technicians.php?created=1', true, 303);
                exit;
            }
        } catch (\PDOException | \RuntimeException $exception) {
            error_log($exception->getMessage());
            $error = 'De pechverhelper kon niet worden toegevoegd. Probeer het later opnieuw.';
        }
    }
}

$csrfToken = Auth::getCsrfToken();

$pageTitle = 'Pechverhelper toevoegen';
$basePath = '../';
$navItems = ['admin/index.php' => 'Overzicht', 'admin/technicians.php' => 'Pechverhelpers'];
$activePage = 'admin/technicians.php';
$showLogout = true;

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
                    <div>
                        <label for="first_name">Voornaam</label>
                        <input id="first_name" name="first_name" value="<?= htmlspecialchars($values['first_name'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>" maxlength="50" autocomplete="off" required>
                    </div>
                    <div>
                        <label for="last_name">Achternaam</label>
                        <input id="last_name" name="last_name" value="<?= htmlspecialchars($values['last_name'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>" maxlength="50" autocomplete="off" required>
                    </div>
                    <div>
                        <label for="email">E-mailadres</label>
                        <input id="email" name="email" type="email" value="<?= htmlspecialchars($values['email'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>" maxlength="100" autocomplete="off" required>
                    </div>
                    <div>
                        <label for="phone">Telefoonnummer</label>
                        <input id="phone" name="phone" type="tel" value="<?= htmlspecialchars($values['phone'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>" maxlength="20" autocomplete="off" required>
                    </div>
                    <div>
                        <label for="username">Gebruikersnaam</label>
                        <input id="username" name="username" value="<?= htmlspecialchars($values['username'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>" maxlength="50" autocomplete="off" required>
                    </div>
                    <div>
                        <label for="region_id">Regio</label>
                        <select id="region_id" name="region_id" required>
                            <option value="">Kies een regio</option>
                            <?php foreach ($regions as $region): ?>
                                <option value="<?= $region->getId() ?>" <?= $region->getId() === $regionId ? 'selected' : '' ?>><?= htmlspecialchars($region->getName(), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div>
                        <label for="password">Wachtwoord (minimaal 8 tekens)</label>
                        <input id="password" name="password" type="password" minlength="8" autocomplete="new-password" required>
                    </div>
                    <div>
                        <label for="password_confirmation">Herhaal wachtwoord</label>
                        <input id="password_confirmation" name="password_confirmation" type="password" minlength="8" autocomplete="new-password" required>
                    </div>
                </div>

                <button class="btn btn--primary" type="submit">Pechverhelper toevoegen</button>
            </form>

            <p><a href="technicians.php">Terug naar alle pechverhelpers</a></p>
        </div>

<?php require dirname(__DIR__) . '/includes/footer.php'; ?>

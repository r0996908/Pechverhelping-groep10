<?php

namespace App\Services;

/**
 * Controleert de invoer van één formulier en onthoudt per veld de waarde en de fout.
 * Zo kan de pagina de fout bij het juiste veld tonen en blijft de invoer staan.
 */
final class Validator
{
    public const ERROR_SUMMARY = 'Niet alles is goed ingevuld. Kijk bij de velden hieronder.';

    private const MIN_PASSWORD_LENGTH = 8;
    // Bcrypt gebruikt enkel de eerste 72 bytes van een wachtwoord
    private const MAX_PASSWORD_BYTES = 72;

    /** @var array<string, string> */
    private array $values = [];
    /** @var array<string, string> */
    private array $errors = [];

    /**
     * @param array $input meestal $_POST; iets anders dan tekst telt als leeg
     */
    public function __construct(private array $input = [])
    {
        foreach ($input as $field => $value) {
            // Een browser stuurt een nieuwe regel als twee tekens: dat zou dubbel tellen voor de lengte
            $this->values[$field] = is_string($value) ? trim(str_replace("\r\n", "\n", $value)) : '';
        }
    }

    public function checkText(string $field, int $maxLength, bool $isMultiline = false): void
    {
        $value = $this->getValue($field);
        $controlCharacters = $isMultiline ? '/[^\P{Cc}\n\t]/u' : '/\p{Cc}/u';

        if ($value === '') {
            $this->addError($field, 'Vul dit veld in.');
        } elseif (preg_match($controlCharacters, $value) !== 0) {
            // Ook ongeldige UTF-8: dan geeft preg_match false
            $this->addError($field, 'Dit veld bevat tekens die niet mogen.');
        } elseif (preg_match('/^.{1,' . $maxLength . '}$/Dsu', $value) !== 1) {
            $this->addError($field, "Gebruik maximaal $maxLength tekens.");
        }
    }

    public function checkEmail(string $field): void
    {
        $this->values[$field] = strtolower($this->getValue($field));
        $this->checkText($field, 100);

        if (!$this->hasError($field) && filter_var($this->getValue($field), FILTER_VALIDATE_EMAIL) === false) {
            $this->addError($field, 'Vul een geldig e-mailadres in, zoals naam@voorbeeld.be.');
        }
    }

    public function checkPhone(string $field): void
    {
        $this->checkText($field, 20);
        $value = $this->getValue($field);
        $digitCount = strlen((string) preg_replace('/\D/', '', $value));

        if (
            !$this->hasError($field)
            && (preg_match('/^\+?[0-9 .\/()-]+$/D', $value) !== 1 || $digitCount < 9 || $digitCount > 15)
        ) {
            $this->addError($field, 'Vul een geldig telefoonnummer in, zoals 0470 12 34 56.');
        }
    }

    /**
     * Een Belgische postcode heeft 4 cijfers, een buitenlandse kan ook letters hebben.
     */
    public function checkPostalCode(string $field, bool $isBelgian = true): void
    {
        $this->checkText($field, 10);
        $value = $this->getValue($field);

        if ($this->hasError($field)) {
            return;
        }

        if ($isBelgian && !self::isBelgianPostalCode($value)) {
            $this->addError($field, 'Een Belgische postcode heeft 4 cijfers, zoals 2000.');
        } elseif (!$isBelgian && preg_match('/^[A-Z0-9][A-Z0-9 -]+$/Di', $value) !== 1) {
            $this->addError($field, 'Vul een geldige postcode in.');
        }
    }

    public static function isBelgianPostalCode(string $postalCode): bool
    {
        return preg_match('/^[1-9][0-9]{3}$/D', $postalCode) === 1;
    }

    public function checkLicensePlate(string $field): void
    {
        $this->values[$field] = strtoupper($this->getValue($field));
        $this->checkText($field, 15);

        if (
            !$this->hasError($field)
            && preg_match('/^[A-Z0-9]+([ -][A-Z0-9]+)*$/D', $this->getValue($field)) !== 1
        ) {
            $this->addError($field, 'Vul een geldige nummerplaat in, zoals 1-ABC-123.');
        }
    }

    /**
     * @param string[] $allowedValues
     */
    public function checkChoice(string $field, array $allowedValues): void
    {
        if (!in_array($this->getValue($field), $allowedValues, true)) {
            $this->addError($field, 'Maak een keuze uit de lijst.');
        }
    }

    public function checkPassword(string $field, string $confirmationField): void
    {
        $password = $this->getPassword($field);

        if ($password === '') {
            $this->addError($field, 'Vul dit veld in.');
        } elseif (strlen($password) < self::MIN_PASSWORD_LENGTH) {
            $this->addError($field, 'Gebruik minimaal ' . self::MIN_PASSWORD_LENGTH . ' tekens.');
        } elseif (strlen($password) > self::MAX_PASSWORD_BYTES) {
            $this->addError($field, 'Dit wachtwoord is te lang. Gebruik maximaal ' . self::MAX_PASSWORD_BYTES . ' tekens.');
        } elseif (str_contains($password, "\0")) {
            $this->addError($field, 'Dit veld bevat tekens die niet mogen.');
        } elseif (!hash_equals($password, $this->getPassword($confirmationField))) {
            $this->addError($confirmationField, 'De wachtwoorden komen niet overeen.');
        }
    }

    /**
     * Voor een fout die de pagina zelf vindt, bv. een e-mailadres dat al bestaat.
     */
    public function addError(string $field, string $message): void
    {
        // De eerste fout van een veld is de duidelijkste
        $this->errors[$field] ??= $message;
    }

    public function isValid(): bool
    {
        return $this->errors === [];
    }

    public function hasError(string $field): bool
    {
        return isset($this->errors[$field]);
    }

    public function getError(string $field): string
    {
        return $this->errors[$field] ?? '';
    }

    /** @return array<string, string> */
    public function getErrors(): array
    {
        return $this->errors;
    }

    public function getValue(string $field): string
    {
        return $this->values[$field] ?? '';
    }

    /**
     * Een wachtwoord blijft precies zoals het getypt is: een spatie vooraan of achteraan telt mee.
     */
    public function getPassword(string $field): string
    {
        $password = $this->input[$field] ?? '';

        return is_string($password) ? $password : '';
    }
}

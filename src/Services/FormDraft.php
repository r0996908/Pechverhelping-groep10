<?php

namespace App\Services;

/**
 * Bewaart tekst uit een formulier tot de volgende pagina, als opslaan niet lukte.
 */
final class FormDraft
{
    private const SESSION_KEY = 'form_drafts';

    public static function save(string $form, string $text): void
    {
        Auth::startSession();
        $_SESSION[self::SESSION_KEY][$form] = $text;
    }

    /**
     * Geeft de tekst één keer terug en vergeet hem daarna.
     */
    public static function take(string $form): string
    {
        Auth::startSession();
        $text = $_SESSION[self::SESSION_KEY][$form] ?? '';
        unset($_SESSION[self::SESSION_KEY][$form]);

        return $text;
    }
}

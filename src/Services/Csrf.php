<?php

namespace App\Services;

/**
 * Een geheim token per sessie. Een andere website kent het niet en kan dus geen
 * formulier versturen in naam van iemand die hier ingelogd is.
 */
final class Csrf
{
    private const SESSION_KEY = 'csrf_token';

    public static function getToken(): string
    {
        Auth::startSession();

        if (!isset($_SESSION[self::SESSION_KEY]) || !is_string($_SESSION[self::SESSION_KEY])) {
            $_SESSION[self::SESSION_KEY] = bin2hex(random_bytes(32));
        }

        return $_SESSION[self::SESSION_KEY];
    }

    /**
     * $token komt uit $_POST en kan dus ook ontbreken of een array zijn.
     */
    public static function isValid(mixed $token): bool
    {
        Auth::startSession();

        return is_string($token)
            && isset($_SESSION[self::SESSION_KEY])
            && is_string($_SESSION[self::SESSION_KEY])
            && hash_equals($_SESSION[self::SESSION_KEY], $token);
    }
}

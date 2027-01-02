<?php

namespace App\Services;

final class JsonResponse
{
    public static function send(array $data, int $statusCode = 200): void
    {
        http_response_code($statusCode);
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store');
        echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
        exit;
    }

    public static function sendError(string $message, int $statusCode): void
    {
        self::send(['success' => false, 'message' => $message, 'error' => $message], $statusCode);
    }

    /**
     * Rolcontrole voor AJAX: een foutcode in plaats van een redirect naar een HTML-pagina.
     */
    public static function requireRole(string $role): void
    {
        if (!Auth::isLoggedIn()) {
            self::sendError('Je bent niet meer ingelogd.', 401);
        }

        if (!Auth::hasRole($role)) {
            self::sendError('Je hebt geen toegang tot deze actie.', 403);
        }
    }
}

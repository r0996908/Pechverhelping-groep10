<?php

namespace App\Services;

use App\Models\User;
use RuntimeException;

final class Auth
{
    private const DASHBOARD_PATHS = [
        'admin' => '/admin/index.php',
        'technician' => '/mechanic/index.php',
        'customer' => '/customer/index.php',
    ];

    public static function login(string $email, string $password, ?string $requiredRole = null): bool
    {
        self::startSession();

        $email = trim($email);
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return false;
        }

        $user = User::findByEmail($email);
        if (
            $user === null
            || ($requiredRole !== null && $user->getRole() !== $requiredRole)
            || !isset(self::DASHBOARD_PATHS[$user->getRole()])
            || !password_verify($password, $user->getPasswordHash())
        ) {
            return false;
        }

        if (!session_regenerate_id(true)) {
            throw new RuntimeException('The session ID could not be regenerated.');
        }

        // Ook het CSRF-token van vóór het inloggen vervalt hier.
        $_SESSION = [
            'user_id' => $user->getId(),
            'role' => $user->getRole(),
        ];

        return true;
    }

    public static function logout(): void
    {
        self::startSession();
        $_SESSION = [];

        if (ini_get('session.use_cookies')) {
            $cookieParams = session_get_cookie_params();
            setcookie(session_name(), '', [
                'expires' => time() - 42000,
                'path' => $cookieParams['path'],
                'domain' => $cookieParams['domain'],
                'secure' => $cookieParams['secure'],
                'httponly' => $cookieParams['httponly'],
                'samesite' => $cookieParams['samesite'] ?? 'Lax',
            ]);
        }

        if (!session_destroy()) {
            throw new RuntimeException('The session could not be destroyed.');
        }
    }

    public static function isLoggedIn(): bool
    {
        self::startSession();

        return isset($_SESSION['user_id'], $_SESSION['role'])
            && is_int($_SESSION['user_id'])
            && is_string($_SESSION['role'])
            && isset(self::DASHBOARD_PATHS[$_SESSION['role']]);
    }

    public static function hasRole(string $role): bool
    {
        return self::isLoggedIn()
            && hash_equals($role, (string) $_SESSION['role']);
    }

    public static function getUserId(): int
    {
        if (!self::isLoggedIn()) {
            throw new RuntimeException('An authenticated user ID is required.');
        }

        return $_SESSION['user_id'];
    }

    public static function requireRole(string $role): void
    {
        if (!isset(self::DASHBOARD_PATHS[$role])) {
            throw new RuntimeException('The requested role has no configured dashboard.');
        }

        if (!self::isLoggedIn()) {
            self::redirectToLogin();
        }

        if (!self::hasRole($role)) {
            self::redirectToDashboard();
        }
    }

    /**
     * Nieuwe code gebruikt Csrf::getToken(). Deze methode blijft voor de branches die nog niet gemerged zijn.
     */
    public static function getCsrfToken(): string
    {
        return Csrf::getToken();
    }

    /**
     * Nieuwe code gebruikt Csrf::isValid(). Deze methode blijft voor de branches die nog niet gemerged zijn.
     */
    public static function isCsrfTokenValid(string $token): bool
    {
        return Csrf::isValid($token);
    }

    public static function redirectToDashboard(): void
    {
        if (!self::isLoggedIn()) {
            self::redirectToLogin();
        }

        $dashboardPath = self::DASHBOARD_PATHS[$_SESSION['role']];
        header('Location: ' . self::getBasePath() . $dashboardPath, true, 303);
        exit;
    }

    public static function redirectToLogin(): void
    {
        header('Location: ' . self::getBasePath() . '/login.php', true, 303);
        exit;
    }

    public static function startSession(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            return;
        }

        ini_set('session.use_strict_mode', '1');
        ini_set('session.use_only_cookies', '1');

        $isHttps = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== '' && $_SERVER['HTTPS'] !== 'off';
        session_set_cookie_params([
            'lifetime' => 0,
            'path' => '/',
            'secure' => $isHttps,
            'httponly' => true,
            'samesite' => 'Lax',
        ]);

        if (!session_start()) {
            throw new RuntimeException('The session could not be started.');
        }
    }

    private static function getBasePath(): string
    {
        $scriptName = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '');
        $directory = dirname($scriptName);

        if (in_array(basename($directory), ['admin', 'mechanic', 'customer'], true)) {
            $directory = dirname($directory);
        }
        // public/customer/ ligt nog een map dieper
        if (basename($directory) === 'public') {
            $directory = dirname($directory);
        }

        if ($directory === '.' || $directory === DIRECTORY_SEPARATOR) {
            return '';
        }

        return rtrim($directory, '/');
    }
}

<?php

namespace App\Services;

use App\Models\User;
use RuntimeException;

/**
 * Beheert login, logout en roltoegang via de PHP-sessie.
 */
class Auth
{
    public function __construct()
    {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            session_set_cookie_params([
                'lifetime' => 0,
                'path' => '/',
                'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
                'httponly' => true,
                'samesite' => 'Lax',
            ]);
            session_start();
        }
    }

    public function login(string $email, string $password): bool
    {
        $email = mb_strtolower(trim($email));
        $user = User::findByEmail($email);

        if (!$user || $user->getIsActive() !== 1) {
            return false;
        }

        if (!password_verify($password, $user->getPasswordHash())) {
            return false;
        }

        session_regenerate_id(true);
        $_SESSION['auth'] = [
            'id' => $user->getId(),
            'email' => $user->getEmail(),
            'role' => $user->getRole(),
            'first_name' => $user->getFirstName(),
            'last_name' => $user->getLastName(),
        ];

        return true;
    }

    public function logout(): void
    {
        $_SESSION = [];

        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(
                session_name(),
                '',
                [
                    'expires' => time() - 42000,
                    'path' => $params['path'],
                    'domain' => $params['domain'],
                    'secure' => $params['secure'],
                    'httponly' => $params['httponly'],
                    'samesite' => $params['samesite'] ?? 'Lax',
                ]
            );
        }

        session_destroy();
    }

    public function isLoggedIn(): bool
    {
        return isset($_SESSION['auth']);
    }

    public function hasRole(string $role): bool
    {
        return $this->isLoggedIn()
            && ($_SESSION['auth']['role'] ?? null) === $role;
    }

    public function requireRole(string $role): void
    {
        if ($this->hasRole($role)) {
            return;
        }

        if ($this->isLoggedIn()) {
            $this->redirectForRole();
            return;
        }

        header('Location: ' . $this->loginUrl());
        exit;
    }

    public function redirectUrl(): string
    {
        $role = $_SESSION['auth']['role'] ?? '';
        $base = $this->publicBaseUrl();
        $paths = [
            'admin' => '/admin/index.php',
            'pechverhelper' => '/mechanic/index.php',
            'klant' => '/customer/index.php',
        ];

        return $base . ($paths[$role] ?? '/login.php');
    }

    public function loginUrl(): string
    {
        return $this->publicBaseUrl() . '/login.php';
    }

    private function redirectForRole(): void
    {
        header('Location: ' . $this->redirectUrl());
        exit;
    }

    private function publicBaseUrl(): string
    {
        $script = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '/');
        $publicPosition = strpos($script, '/public/');

        if ($publicPosition !== false) {
            return substr($script, 0, $publicPosition + 7);
        }

        return rtrim(dirname($script), '/');
    }
}

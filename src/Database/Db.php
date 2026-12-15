<?php

namespace App\Database;

use PDO;
use RuntimeException;

final class Db
{
    private static ?self $instance = null;
    private ?PDO $connection = null;

    private function __construct()
    {
    }

    public static function getInstance(): self
    {
        if (self::$instance === null) {
            self::$instance = new self();
        }

        return self::$instance;
    }

    public function getConnection(): PDO
    {
        if ($this->connection === null) {
            $this->connection = $this->connect();
        }

        return $this->connection;
    }

    private function connect(): PDO
    {
        $envFile = dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . '.env';
        $fileConfig = [];

        if (is_file($envFile)) {
            $parsedConfig = parse_ini_file($envFile, false, INI_SCANNER_RAW);
            if ($parsedConfig === false) {
                throw new RuntimeException('The database configuration file could not be read.');
            }

            $fileConfig = $parsedConfig;
        }

        $host = $this->getConfigValue($fileConfig, 'DB_HOST');
        $database = $this->getConfigValue($fileConfig, 'DB_NAME');
        $username = $this->getConfigValue($fileConfig, 'DB_USER');
        $password = $this->getConfigValue($fileConfig, 'DB_PASSWORD', 'DB_PASS');
        $port = $this->getConfigValue($fileConfig, 'DB_PORT', null, '3306');

        foreach (['DB_HOST' => $host, 'DB_NAME' => $database, 'DB_USER' => $username] as $key => $value) {
            if (trim($value) === '') {
                throw new RuntimeException(sprintf('The %s database setting cannot be empty.', $key));
            }
        }

        if (!ctype_digit($port) || (int) $port < 1 || (int) $port > 65535) {
            throw new RuntimeException('The DB_PORT database setting must be between 1 and 65535.');
        }

        $dsn = sprintf(
            'mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4',
            $host,
            (int) $port,
            $database
        );

        return new PDO($dsn, $username, $password, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]);
    }

    /**
     * Zoekt een instelling in deze volgorde:
     * 1. omgevingsvariabelen van de server (bv. "Environment variables" op Combell)
     * 2. het lokale .env-bestand (eigen XAMPP-database van elke ontwikkelaar)
     * 3. de standaardwaarde
     */
    private function getConfigValue(
        array $fileConfig,
        string $key,
        ?string $alias = null,
        ?string $default = null
    ): string {
        $keys = $alias === null ? [$key] : [$key, $alias];

        foreach ($keys as $name) {
            $value = $this->getEnvironmentValue($name);
            if ($value !== null) {
                return $value;
            }
        }

        foreach ($keys as $name) {
            if (array_key_exists($name, $fileConfig)) {
                return (string) $fileConfig[$name];
            }
        }

        if ($default !== null) {
            return $default;
        }

        throw new RuntimeException(sprintf('The %s database setting is missing.', $key));
    }

    private function getEnvironmentValue(string $name): ?string
    {
        $value = getenv($name);
        if ($value !== false) {
            return $value;
        }

        // Apache / PHP-FPM geven variabelen soms alleen via $_SERVER of $_ENV door.
        foreach ([$_SERVER, $_ENV] as $source) {
            if (isset($source[$name]) && is_string($source[$name])) {
                return $source[$name];
            }
        }

        return null;
    }
}

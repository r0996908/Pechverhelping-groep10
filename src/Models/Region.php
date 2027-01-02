<?php

namespace App\Models;

use App\Database\Db;
use PDO;
use PDOException;
use Throwable;

final class Region
{
    // Foutcode van MariaDB: een andere tabel verwijst nog naar deze rij
    private const ERROR_ROW_IS_REFERENCED = 1451;

    private int $id;
    private string $name;
    private int $technicianCount;
    /** @var string[] */
    private array $postalCodes;

    /**
     * @param string[] $postalCodes
     */
    private function __construct(int $id, string $name, int $technicianCount, array $postalCodes)
    {
        $this->id = $id;
        $this->name = $name;
        $this->technicianCount = $technicianCount;
        $this->postalCodes = $postalCodes;
    }

    /**
     * @return self[]
     */
    public static function findAll(): array
    {
        $connection = Db::getInstance()->getConnection();

        // FETCH_GROUP geeft per region_id de lijst met postcodes
        $postalCodes = $connection
            ->query('SELECT region_id, postal_code FROM region_postal_codes ORDER BY postal_code')
            ->fetchAll(PDO::FETCH_GROUP | PDO::FETCH_COLUMN);
        $rows = $connection
            ->query(
                'SELECT r.id, r.name, COUNT(t.user_id) AS technician_count
                 FROM regions r
                 LEFT JOIN technicians t ON t.region_id = r.id
                 GROUP BY r.id, r.name
                 ORDER BY r.name'
            )
            ->fetchAll();

        return array_map(
            static fn (array $row): self => new self(
                (int) $row['id'],
                (string) $row['name'],
                (int) $row['technician_count'],
                $postalCodes[$row['id']] ?? []
            ),
            $rows
        );
    }

    public static function findById(int $id): ?self
    {
        foreach (self::findAll() as $region) {
            if ($region->getId() === $id) {
                return $region;
            }
        }

        return null;
    }

    public static function findByPostalCode(string $postalCode): ?self
    {
        $connection = Db::getInstance()->getConnection();
        $statement = $connection->prepare(
            'SELECT r.id
             FROM regions r
             INNER JOIN region_postal_codes rpc ON rpc.region_id = r.id
             WHERE rpc.postal_code = :postal_code
             LIMIT 1'
        );
        $statement->execute(['postal_code' => trim($postalCode)]);
        $regionId = $statement->fetchColumn();

        return $regionId === false ? null : self::findById((int) $regionId);
    }

    /**
     * @param string[] $postalCodes
     */
    public static function create(string $name, array $postalCodes): void
    {
        self::inTransaction(static function (PDO $connection) use ($name, $postalCodes): void {
            $connection->prepare('INSERT INTO regions (name) VALUES (:name)')->execute(['name' => $name]);
            self::addPostalCodes($connection, (int) $connection->lastInsertId(), $postalCodes);
        });
    }

    /**
     * Vervangt de naam en alle postcodes van de regio.
     *
     * @param string[] $postalCodes
     */
    public static function update(int $id, string $name, array $postalCodes): void
    {
        self::inTransaction(static function (PDO $connection) use ($id, $name, $postalCodes): void {
            $connection->prepare('UPDATE regions SET name = :name WHERE id = :id')
                ->execute(['name' => $name, 'id' => $id]);
            self::removePostalCodes($connection, $id);
            self::addPostalCodes($connection, $id, $postalCodes);
        });
    }

    /**
     * Geeft false als de regio nog dépanneurs of oproepen heeft: de foreign keys houden dat tegen.
     */
    public static function delete(int $id): bool
    {
        try {
            self::inTransaction(static function (PDO $connection) use ($id): void {
                self::removePostalCodes($connection, $id);
                $connection->prepare('DELETE FROM regions WHERE id = :id')->execute(['id' => $id]);
            });
        } catch (PDOException $exception) {
            if (($exception->errorInfo[1] ?? null) === self::ERROR_ROW_IS_REFERENCED) {
                return false;
            }

            throw $exception;
        }

        return true;
    }

    private static function removePostalCodes(PDO $connection, int $regionId): void
    {
        $connection->prepare('DELETE FROM region_postal_codes WHERE region_id = :region_id')
            ->execute(['region_id' => $regionId]);
    }

    /**
     * @param string[] $postalCodes
     */
    private static function addPostalCodes(PDO $connection, int $regionId, array $postalCodes): void
    {
        $statement = $connection->prepare(
            'INSERT INTO region_postal_codes (postal_code, region_id) VALUES (:postal_code, :region_id)'
        );

        foreach ($postalCodes as $postalCode) {
            $statement->execute(['postal_code' => $postalCode, 'region_id' => $regionId]);
        }
    }

    /**
     * Lukt één query niet, dan wordt niets bewaard.
     */
    private static function inTransaction(callable $work): void
    {
        $connection = Db::getInstance()->getConnection();
        $connection->beginTransaction();

        try {
            $work($connection);
            $connection->commit();
        } catch (Throwable $exception) {
            if ($connection->inTransaction()) {
                $connection->rollBack();
            }

            throw $exception;
        }
    }

    public function getId(): int
    {
        return $this->id;
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function getTechnicianCount(): int
    {
        return $this->technicianCount;
    }

    /**
     * @return string[]
     */
    public function getPostalCodes(): array
    {
        return $this->postalCodes;
    }
}

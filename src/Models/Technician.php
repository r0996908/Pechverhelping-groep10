<?php

namespace App\Models;

use App\Database\Db;
use Throwable;

final class Technician
{
    private const AVAILABILITY_LABELS = [
        'available' => 'Beschikbaar',
        'busy' => 'Bezet',
        'offline' => 'Offline',
    ];

    // Eén rij per dépanneur, met het aantal afgeronde oproepen en wat het bedrijf ervoor betaalde
    private const SELECT_TECHNICIANS =
        'SELECT t.user_id, t.region_id, t.availability,
                r.name AS region_name,
                u.first_name, u.last_name,
                (SELECT COUNT(*)
                 FROM breakdown_calls c
                 WHERE c.technician_id = t.user_id AND c.status = \'completed\') AS completed_calls,
                (SELECT COALESCE(SUM(c.technician_payout), 0)
                 FROM breakdown_calls c
                 WHERE c.technician_id = t.user_id AND c.status = \'completed\') AS total_payout
         FROM technicians t
         INNER JOIN users u ON u.id = t.user_id
         INNER JOIN regions r ON r.id = t.region_id';

    private int $userId;
    private int $regionId;
    private string $regionName;
    private string $firstName;
    private string $lastName;
    private string $availability;
    private int $completedCalls;
    private float $totalPayout;

    private function __construct(array $row)
    {
        $this->userId = (int) $row['user_id'];
        $this->regionId = (int) $row['region_id'];
        $this->regionName = (string) $row['region_name'];
        $this->firstName = (string) $row['first_name'];
        $this->lastName = (string) $row['last_name'];
        $this->availability = (string) $row['availability'];
        $this->completedCalls = (int) $row['completed_calls'];
        $this->totalPayout = (float) $row['total_payout'];
    }

    public static function findByUserId(int $userId): ?self
    {
        $statement = Db::getInstance()->getConnection()->prepare(
            self::SELECT_TECHNICIANS . ' WHERE t.user_id = :user_id'
        );
        $statement->execute(['user_id' => $userId]);
        $row = $statement->fetch();

        return $row === false ? null : new self($row);
    }

    /**
     * Alle dépanneurs voor de admin, ook wie nog geen oproep afhandelde.
     * De status staat in de ON: in een WHERE zou die dépanneurs zonder afgeronde oproep weglaten.
     *
     * @return self[]
     */
    public static function findAllWithStats(): array
    {
        $statement = Db::getInstance()->getConnection()->prepare(
            'SELECT t.user_id, t.region_id, t.availability,
                    r.name AS region_name,
                    u.first_name, u.last_name,
                    COUNT(c.id) AS completed_calls,
                    COALESCE(SUM(c.technician_payout), 0) AS total_payout
             FROM technicians t
             INNER JOIN users u ON u.id = t.user_id
             INNER JOIN regions r ON r.id = t.region_id
             LEFT JOIN breakdown_calls c ON c.technician_id = t.user_id AND c.status = :completed_status
             GROUP BY t.user_id, t.region_id, t.availability, r.name, u.first_name, u.last_name
             ORDER BY u.first_name, u.last_name'
        );
        $statement->execute(['completed_status' => 'completed']);

        return array_map(static fn (array $row): self => new self($row), $statement->fetchAll());
    }

    /**
     * Dépanneurs die een oproep kunnen krijgen: actief en beschikbaar.
     *
     * @return self[]
     */
    public static function findAvailable(): array
    {
        $statement = Db::getInstance()->getConnection()->prepare(
            self::SELECT_TECHNICIANS . '
             WHERE u.is_active = 1
               AND t.availability = :availability
             ORDER BY u.first_name, u.last_name'
        );
        $statement->execute(['availability' => 'available']);

        return array_map(static fn (array $row): self => new self($row), $statement->fetchAll());
    }

    /**
     * Maakt het account en de dépanneur samen aan: lukt één van de twee niet, dan wordt niets bewaard.
     */
    public static function create(
        string $username,
        string $email,
        string $passwordHash,
        string $firstName,
        string $lastName,
        string $phone,
        int $regionId,
        int $createdBy
    ): void {
        $connection = Db::getInstance()->getConnection();
        $connection->beginTransaction();

        try {
            $statement = $connection->prepare(
                'INSERT INTO users (username, email, password_hash, first_name, last_name, phone, role)
                 VALUES (:username, :email, :password_hash, :first_name, :last_name, :phone, :role)'
            );
            $statement->execute([
                'username' => $username,
                'email' => $email,
                'password_hash' => $passwordHash,
                'first_name' => $firstName,
                'last_name' => $lastName,
                'phone' => $phone,
                'role' => 'technician',
            ]);
            $userId = (int) $connection->lastInsertId();

            $statement = $connection->prepare(
                'INSERT INTO technicians (user_id, region_id, created_by)
                 VALUES (:user_id, :region_id, :created_by)'
            );
            $statement->execute([
                'user_id' => $userId,
                'region_id' => $regionId,
                'created_by' => $createdBy,
            ]);

            $connection->commit();
        } catch (Throwable $exception) {
            if ($connection->inTransaction()) {
                $connection->rollBack();
            }

            throw $exception;
        }
    }

    public function getUserId(): int
    {
        return $this->userId;
    }

    public function getRegionId(): int
    {
        return $this->regionId;
    }

    public function getRegionName(): string
    {
        return $this->regionName;
    }

    public function getFullName(): string
    {
        return $this->firstName . ' ' . $this->lastName;
    }

    public function getAvailability(): string
    {
        return $this->availability;
    }

    public function getAvailabilityLabel(): string
    {
        return self::AVAILABILITY_LABELS[$this->availability] ?? $this->availability;
    }

    public function getCompletedCalls(): int
    {
        return $this->completedCalls;
    }

    public function getTotalPayout(): float
    {
        return $this->totalPayout;
    }
}

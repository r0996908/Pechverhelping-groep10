<?php

namespace App\Models;

use App\Database\Db;
use Throwable;

final class BreakdownCall
{
    private const SELECT_CALLS =
        'SELECT c.id,
                c.dossier_number,
                c.status,
                c.location_address,
                c.problem_description,
                c.contact_phone,
                u.first_name,
                u.last_name,
                v.license_plate
         FROM breakdown_calls c
         INNER JOIN users u ON u.id = c.customer_id
         INNER JOIN vehicles v ON v.id = c.vehicle_id';

    private int $id;
    private string $dossierNumber;
    private string $status;
    private string $address;
    private string $problem;
    private string $phone;
    private string $customerName;
    private string $licensePlate;

    private function __construct(array $row)
    {
        $this->id = (int) $row['id'];
        $this->dossierNumber = (string) $row['dossier_number'];
        $this->status = (string) $row['status'];
        $this->address = (string) $row['location_address'];
        $this->problem = (string) $row['problem_description'];
        $this->phone = (string) $row['contact_phone'];
        $this->customerName = $row['first_name'] . ' ' . $row['last_name'];
        $this->licensePlate = (string) $row['license_plate'];
    }

    /**
     * Open oproepen van één regio, de oudste eerst.
     *
     * @return self[]
     */
    public static function findOpenByRegion(int $regionId): array
    {
        $statement = Db::getInstance()->getConnection()->prepare(
            self::SELECT_CALLS . '
             WHERE c.region_id = :region_id
               AND c.status = :open_status
               AND c.technician_id IS NULL
             ORDER BY c.created_at, c.id'
        );
        $statement->execute(['region_id' => $regionId, 'open_status' => 'open']);

        return self::createFromRows($statement->fetchAll());
    }

    /**
     * Oproepen die deze dépanneur aannam en die nog niet afgesloten zijn.
     *
     * @return self[]
     */
    public static function findActiveByTechnician(int $technicianId): array
    {
        $statement = Db::getInstance()->getConnection()->prepare(
            self::SELECT_CALLS . '
             WHERE c.technician_id = :technician_id
               AND c.status IN (:accepted_status, :en_route_status, :arrived_status)
             ORDER BY c.accepted_at, c.id'
        );
        $statement->execute([
            'technician_id' => $technicianId,
            'accepted_status' => 'accepted',
            'en_route_status' => 'en_route',
            'arrived_status' => 'arrived',
        ]);

        return self::createFromRows($statement->fetchAll());
    }

    /**
     * Geeft false als de oproep al aangenomen is, niet meer open staat of niet in deze regio ligt.
     */
    public static function accept(int $callId, int $technicianId, int $regionId): bool
    {
        $connection = Db::getInstance()->getConnection();
        $connection->beginTransaction();

        try {
            // De WHERE controleert en wijzigt in één stap: van twee dépanneurs lukt het er maar één.
            $statement = $connection->prepare(
                'UPDATE breakdown_calls
                 SET technician_id = :technician_id,
                     status = :accepted_status,
                     accepted_at = NOW()
                 WHERE id = :id
                   AND region_id = :region_id
                   AND status = :open_status
                   AND technician_id IS NULL'
            );
            $statement->execute([
                'technician_id' => $technicianId,
                'accepted_status' => 'accepted',
                'id' => $callId,
                'region_id' => $regionId,
                'open_status' => 'open',
            ]);

            if ($statement->rowCount() !== 1) {
                $connection->rollBack();

                return false;
            }

            $statement = $connection->prepare(
                'INSERT INTO call_status_history (call_id, status, changed_by)
                 VALUES (:call_id, :status, :changed_by)'
            );
            $statement->execute([
                'call_id' => $callId,
                'status' => 'accepted',
                'changed_by' => $technicianId,
            ]);

            $connection->commit();

            return true;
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

    public function getDossierNumber(): string
    {
        return $this->dossierNumber;
    }

    public function getStatus(): string
    {
        return $this->status;
    }

    public function getAddress(): string
    {
        return $this->address;
    }

    public function getProblem(): string
    {
        return $this->problem;
    }

    public function getPhone(): string
    {
        return $this->phone;
    }

    public function getCustomerName(): string
    {
        return $this->customerName;
    }

    public function getLicensePlate(): string
    {
        return $this->licensePlate;
    }

    /**
     * De gegevens die het dashboard van de dépanneur als JSON krijgt.
     */
    public function toArray(): array
    {
        return [
            'id' => $this->getId(),
            'dossierNumber' => $this->getDossierNumber(),
            'status' => $this->getStatus(),
            'address' => $this->getAddress(),
            'problem' => $this->getProblem(),
            'phone' => $this->getPhone(),
            'customerName' => $this->getCustomerName(),
            'licensePlate' => $this->getLicensePlate(),
        ];
    }

    private static function createFromRows(array $rows): array
    {
        return array_map(static fn (array $row): self => new self($row), $rows);
    }
}

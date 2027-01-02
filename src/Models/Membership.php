<?php

namespace App\Models;

use App\Database\Db;
use DateTimeImmutable;
use PDO;

final class Membership
{
    private const SELECT_MEMBERSHIPS =
        'SELECT m.id,
                m.customer_id,
                m.vehicle_id,
                m.start_date,
                m.end_date,
                m.status,
                m.free_calls,
                m.base_price_excl_vat,
                m.discount_percent,
                m.price_excl_vat,
                m.vat_percent,
                v.license_plate,
                v.brand,
                v.model
         FROM memberships m
         INNER JOIN vehicles v ON v.id = m.vehicle_id';

    private int $id;
    private int $customerId;
    private Vehicle $vehicle;
    private DateTimeImmutable $startDate;
    private DateTimeImmutable $endDate;
    private string $status;
    private int $freeCalls;
    private float $basePriceExclVat;
    private float $discountPercent;
    private float $priceExclVat;
    private float $vatPercent;

    public function __construct(
        int $id,
        int $customerId,
        Vehicle $vehicle,
        DateTimeImmutable $startDate,
        DateTimeImmutable $endDate,
        string $status,
        int $freeCalls,
        float $basePriceExclVat,
        float $discountPercent,
        float $priceExclVat,
        float $vatPercent
    ) {
        $this->id = $id;
        $this->customerId = $customerId;
        $this->vehicle = $vehicle;
        $this->startDate = $startDate;
        $this->endDate = $endDate;
        $this->status = $status;
        $this->freeCalls = $freeCalls;
        $this->basePriceExclVat = $basePriceExclVat;
        $this->discountPercent = $discountPercent;
        $this->priceExclVat = $priceExclVat;
        $this->vatPercent = $vatPercent;
    }

    public static function activate(PDO $connection, int $membershipId): bool
    {
        $statement = $connection->prepare(
            'UPDATE memberships
             SET status = :active_status
             WHERE id = :membership_id
               AND status = :pending_status'
        );
        $statement->execute([
            'active_status' => 'active',
            'membership_id' => $membershipId,
            'pending_status' => 'pending',
        ]);

        return $statement->rowCount() === 1;
    }

    /**
     * @return self[]
     */
    public static function findByCustomer(int $customerId): array
    {
        $statement = Db::getInstance()->getConnection()->prepare(
            self::SELECT_MEMBERSHIPS . '
             WHERE m.customer_id = :customer_id
             ORDER BY m.end_date DESC, m.id DESC'
        );
        $statement->execute(['customer_id' => $customerId]);

        return array_map(self::fromRow(...), $statement->fetchAll());
    }

    public static function findActiveByVehicle(int $customerId, int $vehicleId): ?self
    {
        $statement = Db::getInstance()->getConnection()->prepare(
            self::SELECT_MEMBERSHIPS . '
             WHERE m.customer_id = :customer_id
               AND m.vehicle_id = :vehicle_id
               AND m.status = :active_status
               AND m.start_date <= CURDATE()
               AND m.end_date >= CURDATE()
             LIMIT 1'
        );
        $statement->execute([
            'customer_id' => $customerId,
            'vehicle_id' => $vehicleId,
            'active_status' => 'active',
        ]);
        $row = $statement->fetch();

        return $row === false ? null : self::fromRow($row);
    }

    public static function expireOutdated(): void
    {
        $statement = Db::getInstance()->getConnection()->prepare(
            'UPDATE memberships
             SET status = :expired_status
             WHERE end_date < CURDATE()
               AND status IN (:active_status, :pending_status)'
        );
        $statement->execute([
            'expired_status' => 'expired',
            'active_status' => 'active',
            'pending_status' => 'pending',
        ]);
    }

    private static function fromRow(array $row): self
    {
        $vehicle = new Vehicle(
            (int) $row['vehicle_id'],
            (int) $row['customer_id'],
            (string) $row['license_plate'],
            (string) $row['brand'],
            (string) $row['model']
        );

        return new self(
            (int) $row['id'],
            (int) $row['customer_id'],
            $vehicle,
            new DateTimeImmutable((string) $row['start_date']),
            new DateTimeImmutable((string) $row['end_date']),
            (string) $row['status'],
            (int) $row['free_calls'],
            (float) $row['base_price_excl_vat'],
            (float) $row['discount_percent'],
            (float) $row['price_excl_vat'],
            (float) $row['vat_percent']
        );
    }

    public function countUsedCalls(): int
    {
        return BreakdownCall::countInMembershipYear($this->id);
    }

    public function getId(): int
    {
        return $this->id;
    }

    public function setId(int $id): void
    {
        $this->id = $id;
    }

    public function getCustomerId(): int
    {
        return $this->customerId;
    }

    public function setCustomerId(int $customerId): void
    {
        $this->customerId = $customerId;
    }

    public function getVehicle(): Vehicle
    {
        return $this->vehicle;
    }

    public function setVehicle(Vehicle $vehicle): void
    {
        $this->vehicle = $vehicle;
    }

    public function getStartDate(): DateTimeImmutable
    {
        return $this->startDate;
    }

    public function setStartDate(DateTimeImmutable $startDate): void
    {
        $this->startDate = $startDate;
    }

    public function getEndDate(): DateTimeImmutable
    {
        return $this->endDate;
    }

    public function setEndDate(DateTimeImmutable $endDate): void
    {
        $this->endDate = $endDate;
    }

    public function getStatus(): string
    {
        return $this->status;
    }

    public function setStatus(string $status): void
    {
        $this->status = $status;
    }

    public function getFreeCalls(): int
    {
        return $this->freeCalls;
    }

    public function setFreeCalls(int $freeCalls): void
    {
        $this->freeCalls = $freeCalls;
    }

    public function getBasePriceExclVat(): float
    {
        return $this->basePriceExclVat;
    }

    public function setBasePriceExclVat(float $basePriceExclVat): void
    {
        $this->basePriceExclVat = $basePriceExclVat;
    }

    public function getDiscountPercent(): float
    {
        return $this->discountPercent;
    }

    public function setDiscountPercent(float $discountPercent): void
    {
        $this->discountPercent = $discountPercent;
    }

    public function getPriceExclVat(): float
    {
        return $this->priceExclVat;
    }

    public function setPriceExclVat(float $priceExclVat): void
    {
        $this->priceExclVat = $priceExclVat;
    }

    public function getVatPercent(): float
    {
        return $this->vatPercent;
    }

    public function setVatPercent(float $vatPercent): void
    {
        $this->vatPercent = $vatPercent;
    }
}

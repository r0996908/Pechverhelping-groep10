<?php

namespace App\Models;

final class Vehicle
{
    private int $id;
    private int $customerId;
    private string $licensePlate;
    private string $brand;
    private string $model;
    private ?string $membershipStatus;

    public function __construct(
        int $id,
        int $customerId,
        string $licensePlate,
        string $brand,
        string $model,
        ?string $membershipStatus = null
    ) {
        $this->id = $id;
        $this->customerId = $customerId;
        $this->licensePlate = $licensePlate;
        $this->brand = $brand;
        $this->model = $model;
        $this->membershipStatus = $membershipStatus;
    }

    /**
     * Merk en model samen, bv. "Toyota Yaris".
     */
    public function getName(): string
    {
        return $this->brand . ' ' . $this->model;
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

    public function getLicensePlate(): string
    {
        return $this->licensePlate;
    }

    public function setLicensePlate(string $licensePlate): void
    {
        $this->licensePlate = $licensePlate;
    }

    public function getBrand(): string
    {
        return $this->brand;
    }

    public function setBrand(string $brand): void
    {
        $this->brand = $brand;
    }

    public function getModel(): string
    {
        return $this->model;
    }

    public function setModel(string $model): void
    {
        $this->model = $model;
    }

    /**
     * Status van het actieve of anders het laatste lidmaatschap. Null: geen lidmaatschap, of niet opgehaald.
     */
    public function getMembershipStatus(): ?string
    {
        return $this->membershipStatus;
    }

    public function setMembershipStatus(?string $membershipStatus): void
    {
        $this->membershipStatus = $membershipStatus;
    }
}

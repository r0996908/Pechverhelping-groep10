<?php

namespace App\Models;

use App\Db\Db;
use PDO;

/**
 * Bevat de gebruikersgegevens en voert uitsluitend gebruikersgerelateerde SQL uit.
 */
class User
{
    private ?int $id;
    private string $role;
    private string $email;
    private string $passwordHash;
    private int $isActive;
    private ?string $firstName;
    private ?string $lastName;

    public function __construct(
        ?int $id,
        string $role,
        string $email,
        string $passwordHash,
        int $isActive,
        ?string $firstName = null,
        ?string $lastName = null
    ) {
        $this->setId($id);
        $this->setRole($role);
        $this->setEmail($email);
        $this->setPasswordHash($passwordHash);
        $this->setIsActive($isActive);
        $this->setFirstName($firstName);
        $this->setLastName($lastName);
    }

    public static function findByEmail(string $email): ?self
    {
        $statement = Db::connection()->prepare(
            'SELECT id, role, email, password_hash, is_active, first_name, last_name
             FROM users
             WHERE email = :email
             LIMIT 1'
        );
        $statement->execute(['email' => $email]);
        $row = $statement->fetch(PDO::FETCH_ASSOC);

        if (!$row) {
            return null;
        }

        return new self(
            (int) $row['id'],
            (string) $row['role'],
            (string) $row['email'],
            (string) $row['password_hash'],
            (int) $row['is_active'],
            $row['first_name'] !== null ? (string) $row['first_name'] : null,
            $row['last_name'] !== null ? (string) $row['last_name'] : null
        );
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function setId(?int $id): void
    {
        $this->id = $id;
    }

    public function getRole(): string
    {
        return $this->role;
    }

    public function setRole(string $role): void
    {
        $this->role = $role;
    }

    public function getEmail(): string
    {
        return $this->email;
    }

    public function setEmail(string $email): void
    {
        $this->email = $email;
    }

    public function getPasswordHash(): string
    {
        return $this->passwordHash;
    }

    public function setPasswordHash(string $passwordHash): void
    {
        $this->passwordHash = $passwordHash;
    }

    public function getIsActive(): int
    {
        return $this->isActive;
    }

    public function setIsActive(int $isActive): void
    {
        $this->isActive = $isActive;
    }

    public function getFirstName(): ?string
    {
        return $this->firstName;
    }

    public function setFirstName(?string $firstName): void
    {
        $this->firstName = $firstName;
    }

    public function getLastName(): ?string
    {
        return $this->lastName;
    }

    public function setLastName(?string $lastName): void
    {
        $this->lastName = $lastName;
    }
}

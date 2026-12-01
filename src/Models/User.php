<?php

namespace App\Models;

use App\Database\Db;

final class User
{
    private int $id;
    private string $role;
    private string $email;
    private string $passwordHash;
    private string $firstName;
    private string $lastName;

    public function __construct(
        int $id,
        string $role,
        string $email,
        string $passwordHash,
        string $firstName,
        string $lastName
    ) {
        $this->id = $id;
        $this->role = $role;
        $this->email = $email;
        $this->passwordHash = $passwordHash;
        $this->firstName = $firstName;
        $this->lastName = $lastName;
    }

    public static function findByEmail(string $email): ?self
    {
        $statement = Db::getInstance()->getConnection()->prepare(
            'SELECT id, role, email, password_hash, first_name, last_name
             FROM users
             WHERE email = :email
             LIMIT 1'
        );
        $statement->execute(['email' => $email]);
        $row = $statement->fetch();

        if ($row === false) {
            return null;
        }

        return new self(
            (int) $row['id'],
            (string) $row['role'],
            (string) $row['email'],
            (string) $row['password_hash'],
            (string) $row['first_name'],
            (string) $row['last_name']
        );
    }

    public static function createCustomer(
        string $username,
        string $email,
        string $passwordHash,
        string $firstName,
        string $lastName,
        string $phone
    ): void {
        $statement = Db::getInstance()->getConnection()->prepare(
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
            'role' => 'customer',
        ]);
    }

    public static function accountExists(string $username, string $email): bool
    {
        $statement = Db::getInstance()->getConnection()->prepare(
            'SELECT 1
             FROM users
             WHERE username = :username OR email = :email
             LIMIT 1'
        );
        $statement->execute([
            'username' => $username,
            'email' => $email,
        ]);

        return $statement->fetchColumn() !== false;
    }

    public function getId(): int
    {
        return $this->id;
    }

    public function setId(int $id): void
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

    public function getFirstName(): string
    {
        return $this->firstName;
    }

    public function setFirstName(string $firstName): void
    {
        $this->firstName = $firstName;
    }

    public function getLastName(): string
    {
        return $this->lastName;
    }

    public function setLastName(string $lastName): void
    {
        $this->lastName = $lastName;
    }
}

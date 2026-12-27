<?php

namespace App\Models;

use App\Database\Db;

final class Technician
{
    private int $userId;
    private int $regionId;
    private string $regionName;

    private function __construct(int $userId, int $regionId, string $regionName)
    {
        $this->userId = $userId;
        $this->regionId = $regionId;
        $this->regionName = $regionName;
    }

    public static function findByUserId(int $userId): ?self
    {
        $statement = Db::getInstance()->getConnection()->prepare(
            'SELECT t.user_id, t.region_id, r.name AS region_name
             FROM technicians t
             INNER JOIN regions r ON r.id = t.region_id
             WHERE t.user_id = :user_id'
        );
        $statement->execute(['user_id' => $userId]);
        $row = $statement->fetch();

        if ($row === false) {
            return null;
        }

        return new self((int) $row['user_id'], (int) $row['region_id'], (string) $row['region_name']);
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
}

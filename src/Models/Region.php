<?php

namespace App\Models;

use App\Database\Db;

final class Region
{
    private int $id;
    private string $name;

    private function __construct(int $id, string $name)
    {
        $this->id = $id;
        $this->name = $name;
    }

    /**
     * @return self[]
     */
    public static function findAll(): array
    {
        $rows = Db::getInstance()->getConnection()
            ->query('SELECT id, name FROM regions ORDER BY name')
            ->fetchAll();

        return array_map(
            static fn (array $row): self => new self((int) $row['id'], (string) $row['name']),
            $rows
        );
    }

    public function getId(): int
    {
        return $this->id;
    }

    public function getName(): string
    {
        return $this->name;
    }
}

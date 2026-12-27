<?php

namespace App\Models;

use App\Database\Db;

final class CallStatusHistory
{
    public static function add(int $callId, string $status, int $changedBy): void
    {
        $statement = Db::getInstance()->getConnection()->prepare(
            'INSERT INTO call_status_history (call_id, status, changed_by)
             VALUES (:call_id, :status, :changed_by)'
        );
        $statement->execute([
            'call_id' => $callId,
            'status' => $status,
            'changed_by' => $changedBy,
        ]);
    }

    /**
     * Wie elke status van een oproep instelde: [status => naam].
     *
     * @return array<string, string>
     */
    public static function findNamesByCall(int $callId): array
    {
        $statement = Db::getInstance()->getConnection()->prepare(
            'SELECT h.status, u.first_name, u.last_name
             FROM call_status_history h
             INNER JOIN users u ON u.id = h.changed_by
             WHERE h.call_id = :call_id
             ORDER BY h.changed_at, h.id'
        );
        $statement->execute(['call_id' => $callId]);
        $names = [];

        foreach ($statement->fetchAll() as $row) {
            $names[$row['status']] = $row['first_name'] . ' ' . $row['last_name'];
        }

        return $names;
    }
}

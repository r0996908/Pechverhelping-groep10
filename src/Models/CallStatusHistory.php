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
}

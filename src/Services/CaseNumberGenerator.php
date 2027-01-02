<?php

namespace App\Services;

use App\Database\Db;
use PDO;

final class CaseNumberGenerator
{
    public static function generate(mixed $connectionOrYear = null, ?int $year = null): string
    {
        $connection = $connectionOrYear instanceof PDO
            ? $connectionOrYear
            : Db::getInstance()->getConnection();
        $resolvedYear = $connectionOrYear instanceof PDO
            ? ($year ?? (int) date('Y'))
            : (is_int($connectionOrYear) ? $connectionOrYear : (int) date('Y'));

        $prefix = 'PV-' . $resolvedYear . '-';
        $statement = $connection->prepare(
            'SELECT COALESCE(MAX(CAST(SUBSTRING_INDEX(dossier_number, "-", -1) AS UNSIGNED)), 0)
             FROM breakdown_calls
             WHERE dossier_number LIKE :prefix'
        );
        $statement->execute(['prefix' => $prefix . '%']);
        $nextNumber = ((int) $statement->fetchColumn()) + 1;

        return $prefix . str_pad((string) $nextNumber, 4, '0', STR_PAD_LEFT);
    }
}

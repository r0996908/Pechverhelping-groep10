<?php

if (PHP_SAPI !== 'cli') {
    exit(1);
}

require __DIR__ . '/src/Database/Db.php';

try {
    $pdo = App\Database\Db::getInstance()->getConnection();
    $pdo->query('SELECT 1');

    echo "Databaseverbinding geslaagd.\n";
} catch (PDOException | RuntimeException $exception) {
    fwrite(STDERR, "Verbinding mislukt: " . $exception->getMessage() . PHP_EOL);
    exit(1);
}
<?php
declare(strict_types=1);

require_once __DIR__ . '/../src/db.php';

try {
    $pdo = getDb();
    $migrationsDir = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'migrations';
    $files = glob($migrationsDir . DIRECTORY_SEPARATOR . '*.sql') ?: [];
    sort($files, SORT_STRING);

    foreach ($files as $file) {
        $sql = file_get_contents($file);
        if ($sql === false) {
            throw new RuntimeException('Gagal membaca file migrasi: ' . basename($file));
        }
        $pdo->exec($sql);
        echo 'Migrasi OK: ' . basename($file) . PHP_EOL;
    }
} catch (Throwable $e) {
    fwrite(STDERR, 'Migrasi gagal: ' . $e->getMessage() . PHP_EOL);
    exit(1);
}

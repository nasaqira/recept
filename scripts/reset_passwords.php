<?php
declare(strict_types=1);

require_once __DIR__ . '/../src/db.php';

try {
    $newPassword = $argv[1] ?? envVal('INITIAL_PASSWORD');
    if ($newPassword === '') {
        fwrite(STDERR, 'Berikan password baru sebagai argumen atau atur INITIAL_PASSWORD di file .env.' . PHP_EOL);
        exit(1);
    }

    $hash = password_hash($newPassword, PASSWORD_BCRYPT, ['cost' => 10]);
    $count = getDb()->exec('UPDATE pengguna SET password_hash = ' . getDb()->quote($hash));

    echo "Password {$count} akun berhasil direset." . PHP_EOL;
} catch (Throwable $e) {
    fwrite(STDERR, 'Gagal mereset password: ' . $e->getMessage() . PHP_EOL);
    exit(1);
}

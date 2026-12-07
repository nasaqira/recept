<?php
declare(strict_types=1);

require_once __DIR__ . '/../src/db.php';

try {
    $initialPassword = envVal('INITIAL_PASSWORD');
    if ($initialPassword === '') {
        fwrite(STDERR, 'INITIAL_PASSWORD belum diatur di file .env.' . PHP_EOL);
        exit(1);
    }

    $pdo = getDb();
    $nullCount = (int) $pdo->query('SELECT COUNT(*) FROM pengguna WHERE password_hash IS NULL')->fetchColumn();

    $updatedUsers = 0;
    if ($nullCount > 0) {
        $hash = password_hash($initialPassword, PASSWORD_BCRYPT, ['cost' => 10]);
        $stmt = $pdo->prepare('UPDATE pengguna SET password_hash = ? WHERE password_hash IS NULL');
        $stmt->execute([$hash]);
        $updatedUsers = $stmt->rowCount();
    }

    $priceStmt = $pdo->query("
        INSERT INTO riwayat_harga (kode_layanan, harga_lama, harga_baru, tanggal, id_pengguna)
        SELECT l.kode_layanan, NULL, l.harga, now(), NULL
        FROM layanan l
        WHERE NOT EXISTS (
            SELECT 1 FROM riwayat_harga r WHERE r.kode_layanan = l.kode_layanan
        )
    ");

    echo "Seed selesai: {$updatedUsers} pengguna diperbarui, {$priceStmt->rowCount()} riwayat harga awal ditambahkan." . PHP_EOL;
} catch (Throwable $e) {
    fwrite(STDERR, 'Gagal menjalankan seed: ' . $e->getMessage() . PHP_EOL);
    exit(1);
}

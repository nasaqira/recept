<?php
declare(strict_types=1);

function handleHargaIndex(): void
{
    requireAuth();
    $services = dbQuery(
        'SELECT kode_layanan, nama_layanan, harga FROM layanan ORDER BY kode_layanan ASC'
    )->fetchAll();

    $history = dbQuery(
        'SELECT r.id_riwayat, r.kode_layanan, l.nama_layanan, r.harga_lama, r.harga_baru,
                r.tanggal, u.nama AS nama_pengguna
         FROM riwayat_harga r
         JOIN layanan l ON l.kode_layanan = r.kode_layanan
         LEFT JOIN pengguna u ON u.id_pengguna = r.id_pengguna
         ORDER BY r.tanggal DESC, r.id_riwayat DESC'
    )->fetchAll();

    renderView('harga', [
        'title' => 'Daftar & Riwayat Harga',
        'services' => $services,
        'history' => $history,
    ]);
}

function handleHargaDeleteAllHistory(): void
{
    requireAdmin('/harga');
    $count = withTransaction(function (PDO $pdo): int {
        $del = $pdo->query('DELETE FROM riwayat_harga');
        $cnt = $del->rowCount();
        logActivity($pdo, 'Menghapus Semua Riwayat Harga', ['jumlah_dihapus' => $cnt]);
        return $cnt;
    });

    setFlash('success', "Semua riwayat perubahan harga ({$count} data) berhasil dihapus.");
    redirectTo('/harga');
}

function handleHargaDeleteHistoryItem(string $idRaw): void
{
    requireAdmin('/harga');
    if (!preg_match('/^\d+$/', $idRaw) || (int) $idRaw <= 0) {
        setFlash('error', 'ID riwayat harga tidak valid.');
        redirectTo('/harga');
    }
    $idRiwayat = (int) $idRaw;

    $deleted = withTransaction(function (PDO $pdo) use ($idRiwayat): bool {
        $del = $pdo->prepare('DELETE FROM riwayat_harga WHERE id_riwayat = ?');
        $del->execute([$idRiwayat]);
        if ($del->rowCount() === 0) {
            return false;
        }
        logActivity($pdo, 'Menghapus Riwayat Harga', ['id_riwayat' => $idRiwayat]);
        return true;
    });

    setFlash(
        $deleted ? 'success' : 'error',
        $deleted ? 'Satu riwayat perubahan harga berhasil dihapus.' : 'Riwayat harga tidak ditemukan.'
    );
    redirectTo('/harga');
}

function handleHargaUpdate(string $kodeLayanan): void
{
    requireAdmin('/harga');
    $hargaBaruRaw = trim((string) ($_POST['harga_baru'] ?? ''));

    if ($hargaBaruRaw === '' || !is_numeric($hargaBaruRaw) || !is_finite((float) $hargaBaruRaw) || (float) $hargaBaruRaw <= 0) {
        setFlash('error', 'Harga baru harus berupa angka lebih dari 0.');
        redirectTo('/harga');
    }
    $hargaBaru = (float) $hargaBaruRaw;

    $user = currentUser();
    $namaLayanan = withTransaction(function (PDO $pdo) use ($kodeLayanan, $hargaBaru, $user): ?string {
        $svcStmt = $pdo->prepare(
            'SELECT kode_layanan, nama_layanan, harga FROM layanan WHERE kode_layanan = ? FOR UPDATE'
        );
        $svcStmt->execute([$kodeLayanan]);
        $current = $svcStmt->fetch();
        if (!$current) {
            return null;
        }

        $insHist = $pdo->prepare(
            'INSERT INTO riwayat_harga (kode_layanan, harga_lama, harga_baru, tanggal, id_pengguna)
             VALUES (?, ?, ?, now(), ?)'
        );
        $insHist->execute([$kodeLayanan, $current['harga'], $hargaBaru, $user['id_pengguna']]);

        $upd = $pdo->prepare('UPDATE layanan SET harga = ? WHERE kode_layanan = ?');
        $upd->execute([$hargaBaru, $kodeLayanan]);

        logActivity($pdo, 'Mengubah Harga Layanan', [
            'kode_layanan' => $kodeLayanan,
            'harga_lama' => (float) $current['harga'],
            'harga_baru' => $hargaBaru,
        ]);

        return (string) $current['nama_layanan'];
    });

    if ($namaLayanan === null) {
        setFlash('error', 'Layanan tidak ditemukan.');
        redirectTo('/harga');
    }

    setFlash('success', "Harga layanan \"{$namaLayanan}\" berhasil diperbarui.");
    redirectTo('/harga');
}

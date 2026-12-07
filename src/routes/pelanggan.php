<?php
declare(strict_types=1);

function parseCustomerBody(array $body): array
{
    $nama = trim((string) ($body['nama'] ?? ''));
    $noHp = trim((string) ($body['no_hp'] ?? ''));
    $jenisKelamin = trim((string) ($body['jenis_kelamin'] ?? ''));
    $usiaRaw = trim((string) ($body['usia'] ?? ''));
    $alamat = trim((string) ($body['alamat'] ?? '')) ?: null;
    $riwayatPenyakit = trim((string) ($body['riwayat_penyakit'] ?? '')) ?: null;
    $catatanTambahan = trim((string) ($body['catatan_tambahan'] ?? '')) ?: null;

    $usia = null;
    if ($usiaRaw !== '') {
        if (!preg_match('/^\d+$/', $usiaRaw)) {
            return ['error' => 'Usia harus berupa angka bulat non-negatif.'];
        }
        $usia = (int) $usiaRaw;
        if ($usia < 0) {
            return ['error' => 'Usia tidak boleh kurang dari 0.'];
        }
    }

    if ($nama === '') {
        return ['error' => 'Nama pelanggan wajib diisi.'];
    }
    if ($noHp === '') {
        return ['error' => 'Nomor HP pelanggan wajib diisi.'];
    }
    if ($usia === null) {
        return ['error' => 'Usia pelanggan wajib diisi.'];
    }
    if ($jenisKelamin !== 'L' && $jenisKelamin !== 'P') {
        return ['error' => 'Jenis kelamin wajib dipilih (L atau P).'];
    }

    return [
        'data' => [
            'nama' => $nama,
            'no_hp' => $noHp,
            'usia' => $usia,
            'alamat' => $alamat,
            'riwayat_penyakit' => $riwayatPenyakit,
            'catatan_tambahan' => $catatanTambahan,
            'jenis_kelamin' => $jenisKelamin,
        ],
    ];
}

function handlePelangganList(): void
{
    requireAuth();
    $q = trim((string) ($_GET['q'] ?? ''));

    if ($q !== '') {
        $pattern = "%{$q}%";
        $stmt = dbQuery(
            'SELECT id_pelanggan, nama, no_hp, usia, jenis_kelamin, alamat
             FROM pelanggan
             WHERE nama ILIKE ? OR no_hp ILIKE ?
             ORDER BY nama ASC',
            [$pattern, $pattern]
        );
    } else {
        $stmt = dbQuery(
            'SELECT id_pelanggan, nama, no_hp, usia, jenis_kelamin, alamat
             FROM pelanggan
             ORDER BY nama ASC'
        );
    }

    renderView('pelanggan_list', [
        'title' => 'Data Pelanggan',
        'customers' => $stmt->fetchAll(),
        'q' => $q,
    ]);
}

function handlePelangganCreate(): void
{
    requireAuth();
    $returnTo = ($_POST['returnTo'] ?? '') === '/transaksi/baru' ? '/transaksi/baru' : '';
    $parsed = parseCustomerBody($_POST);

    if (!empty($parsed['error'])) {
        renderView('pelanggan_form', [
            'title' => 'Tambah Pelanggan',
            'isEdit' => false,
            'error' => $parsed['error'],
            'returnTo' => $returnTo,
            'customer' => $_POST,
        ], 400);
        return;
    }

    $d = $parsed['data'];
    $newId = withTransaction(function (PDO $pdo) use ($d): string {
        $insertedId = null;
        $ins = $pdo->prepare(
            'INSERT INTO pelanggan
              (id_pelanggan, nama, no_hp, usia, alamat, riwayat_penyakit, catatan_tambahan, jenis_kelamin)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
        );

        for ($attempt = 0; $attempt < 10; $attempt++) {
            $candidate = 'CUST-' . random_int(1000, 9999);
            $pdo->exec('SAVEPOINT sp_cust');
            try {
                $ins->execute([
                    $candidate,
                    $d['nama'],
                    $d['no_hp'],
                    $d['usia'],
                    $d['alamat'],
                    $d['riwayat_penyakit'],
                    $d['catatan_tambahan'],
                    $d['jenis_kelamin'],
                ]);
                $pdo->exec('RELEASE SAVEPOINT sp_cust');
                $insertedId = $candidate;
                break;
            } catch (Throwable $e) {
                $pdo->exec('ROLLBACK TO SAVEPOINT sp_cust');
                if (isUniqueViolation($e) && $attempt < 9) {
                    continue;
                }
                throw $e;
            }
        }

        if ($insertedId === null) {
            throw new RuntimeException('Gagal membuat ID pelanggan unik.');
        }

        logActivity($pdo, 'Menambah Pelanggan', [
            'id_pelanggan' => $insertedId,
            'nama' => $d['nama'],
        ]);

        return $insertedId;
    });

    setFlash('success', 'Pelanggan baru berhasil ditambahkan.');
    if ($returnTo === '/transaksi/baru') {
        redirectTo('/transaksi/baru?id_pelanggan=' . rawurlencode($newId));
    }
    redirectTo('/pelanggan/' . rawurlencode($newId));
}

function handlePelangganDetail(string $id): void
{
    requireAuth();
    $custStmt = dbQuery('SELECT * FROM pelanggan WHERE id_pelanggan = ?', [$id]);
    $customer = $custStmt->fetch();

    if (!$customer) {
        renderErrorPage(404, 'Pelanggan Tidak Ditemukan', 'Data pelanggan tidak ditemukan.');
        return;
    }

    $trxStmt = dbQuery(
        "SELECT t.kode_referensi, t.tanggal, t.tanggal_janji, t.sesi,
                t.metode_pembayaran, t.status, t.total_biaya,
                COALESCE(
                  (
                    SELECT string_agg(
                      COALESCE(dt.nama_layanan_kustom, l.nama_layanan) ||
                      CASE WHEN dt.quantity > 1 THEN ' x' || dt.quantity::text ELSE '' END,
                      ', ' ORDER BY dt.id_detail
                    )
                    FROM detail_transaksi dt
                    LEFT JOIN layanan l ON l.kode_layanan = dt.kode_layanan
                    WHERE dt.kode_referensi = t.kode_referensi
                  ),
                  '-'
                ) AS layanan_list
         FROM transaksi_pendapatan t
         WHERE t.id_pelanggan = ?
         ORDER BY t.tanggal DESC",
        [$id]
    );
    $transactions = $trxStmt->fetchAll();

    $totalSpend = 0.0;
    foreach ($transactions as $r) {
        $totalSpend += (float) ($r['total_biaya'] ?? 0);
    }

    renderView('pelanggan_detail', [
        'title' => 'Pelanggan - ' . $customer['nama'],
        'customer' => $customer,
        'transactions' => $transactions,
        'trxCount' => count($transactions),
        'totalSpend' => $totalSpend,
    ]);
}

function handlePelangganEditForm(string $id): void
{
    requireAuth();
    $stmt = dbQuery('SELECT * FROM pelanggan WHERE id_pelanggan = ?', [$id]);
    $customer = $stmt->fetch();

    if (!$customer) {
        renderErrorPage(404, 'Pelanggan Tidak Ditemukan', 'Data pelanggan tidak ditemukan.');
        return;
    }

    renderView('pelanggan_form', [
        'title' => 'Ubah Pelanggan - ' . $customer['nama'],
        'isEdit' => true,
        'error' => null,
        'returnTo' => '',
        'customer' => $customer,
    ]);
}

function handlePelangganUpdate(string $id): void
{
    requireAuth();
    $existsStmt = dbQuery('SELECT id_pelanggan FROM pelanggan WHERE id_pelanggan = ?', [$id]);
    if (!$existsStmt->fetch()) {
        renderErrorPage(404, 'Pelanggan Tidak Ditemukan', 'Data pelanggan tidak ditemukan.');
        return;
    }

    $parsed = parseCustomerBody($_POST);
    if (!empty($parsed['error'])) {
        renderView('pelanggan_form', [
            'title' => 'Ubah Pelanggan',
            'isEdit' => true,
            'error' => $parsed['error'],
            'returnTo' => '',
            'customer' => array_merge($_POST, ['id_pelanggan' => $id]),
        ], 400);
        return;
    }

    $d = $parsed['data'];
    withTransaction(function (PDO $pdo) use ($d, $id): void {
        $stmt = $pdo->prepare(
            'UPDATE pelanggan
             SET nama = ?, no_hp = ?, usia = ?, alamat = ?,
                 riwayat_penyakit = ?, catatan_tambahan = ?, jenis_kelamin = ?
             WHERE id_pelanggan = ?'
        );
        $stmt->execute([
            $d['nama'],
            $d['no_hp'],
            $d['usia'],
            $d['alamat'],
            $d['riwayat_penyakit'],
            $d['catatan_tambahan'],
            $d['jenis_kelamin'],
            $id,
        ]);

        logActivity($pdo, 'Mengubah Pelanggan', [
            'id_pelanggan' => $id,
            'nama' => $d['nama'],
        ]);
    });

    setFlash('success', 'Data pelanggan berhasil diperbarui.');
    redirectTo('/pelanggan/' . rawurlencode($id));
}

function handlePelangganDelete(string $id): void
{
    requireAuth();
    $cnt = (int) dbQuery(
        'SELECT COUNT(*)::int AS cnt FROM transaksi_pendapatan WHERE id_pelanggan = ?',
        [$id]
    )->fetchColumn();

    if ($cnt > 0) {
        setFlash('error', 'Pelanggan tidak dapat dihapus karena sudah memiliki riwayat transaksi.');
        redirectTo('/pelanggan/' . rawurlencode($id));
    }

    $deleted = withTransaction(function (PDO $pdo) use ($id): bool {
        $del = $pdo->prepare('DELETE FROM pelanggan WHERE id_pelanggan = ?');
        $del->execute([$id]);
        if ($del->rowCount() === 0) {
            return false;
        }
        logActivity($pdo, 'Menghapus Pelanggan', ['id_pelanggan' => $id]);
        return true;
    });

    if (!$deleted) {
        renderErrorPage(404, 'Pelanggan Tidak Ditemukan', 'Data pelanggan tidak ditemukan.');
        return;
    }

    setFlash('success', 'Data pelanggan berhasil dihapus.');
    redirectTo('/pelanggan');
}

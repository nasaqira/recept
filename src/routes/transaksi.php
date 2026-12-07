<?php
declare(strict_types=1);

final class ValidationException extends RuntimeException
{
}

function toStringArray(mixed $val): array
{
    if (is_array($val)) {
        return array_values($val);
    }
    if ($val === null) {
        return [];
    }
    return [$val];
}

function defaultCustomerForm(array $overrides = []): array
{
    return [
        'id_pelanggan' => (string) ($overrides['id_pelanggan'] ?? ''),
        'nama' => (string) ($overrides['nama'] ?? ''),
        'no_hp' => (string) ($overrides['no_hp'] ?? ''),
        'usia' => isset($overrides['usia']) && $overrides['usia'] !== null ? (string) $overrides['usia'] : '',
        'jenis_kelamin' => ($overrides['jenis_kelamin'] ?? 'L') === 'P' ? 'P' : 'L',
        'alamat' => (string) ($overrides['alamat'] ?? ''),
        'riwayat_penyakit' => (string) ($overrides['riwayat_penyakit'] ?? ''),
        'catatan_tambahan' => (string) ($overrides['catatan_tambahan'] ?? ''),
    ];
}

function defaultLineItem(): array
{
    return [
        'kode_layanan' => '',
        'nama_layanan_kustom' => '',
        'harga_kustom' => '',
        'id_terapis' => '',
        'quantity' => 1,
        'diskon' => 0,
        'catatan' => '',
    ];
}

function loadFormContext(string $userRole, ?string $targetDateStr): array
{
    $todayStr = formatDateInput();
    $selectedDate = ($targetDateStr !== null && getIsoDow($targetDateStr) !== null)
        ? $targetDateStr
        : $todayStr;
    $hari = getIsoDow($selectedDate) ?? 1;

    $customers = dbQuery(
        'SELECT id_pelanggan, nama, no_hp, usia, jenis_kelamin, alamat,
                riwayat_penyakit, catatan_tambahan
         FROM pelanggan
         ORDER BY nama ASC'
    )->fetchAll();

    $services = dbQuery(
        'SELECT kode_layanan, nama_layanan, harga FROM layanan ORDER BY kode_layanan ASC'
    )->fetchAll();

    $availRows = dbQuery(
        'SELECT t.id_terapis, t.nama, j.jam_mulai, j.jam_selesai
         FROM terapis t
         JOIN jadwal_terapis j ON j.id_terapis = t.id_terapis
         WHERE j.hari = ?
         ORDER BY t.nama ASC',
        [$hari]
    )->fetchAll();

    $bookingRows = dbQuery(
        "SELECT dt.id_terapis,
                COALESCE(dt.sesi, t.sesi) AS sesi,
                p.nama AS nama_pelanggan
         FROM detail_transaksi dt
         JOIN transaksi_pendapatan t ON t.kode_referensi = dt.kode_referensi
         JOIN pelanggan p ON p.id_pelanggan = t.id_pelanggan
         WHERE t.status <> 'Batal'
           AND COALESCE(t.tanggal_janji, t.tanggal::date) = ?::date
           AND COALESCE(dt.sesi, t.sesi) IS NOT NULL",
        [$selectedDate]
    )->fetchAll();

    $therapists = $availRows;
    $noScheduledTherapist = false;
    $adminOverrideActive = false;

    if (count($therapists) === 0) {
        $noScheduledTherapist = true;
        if ($userRole === 'Admin') {
            $therapists = dbQuery('SELECT id_terapis, nama FROM terapis ORDER BY nama ASC')->fetchAll();
            $adminOverrideActive = true;
        }
    }

    $therapistHours = [];
    foreach ($availRows as $t) {
        $therapistHours[$t['id_terapis']] = [
            'jam_mulai' => substr((string) $t['jam_mulai'], 0, 5),
            'jam_selesai' => substr((string) $t['jam_selesai'], 0, 5),
        ];
    }

    $bookedBySession = [];
    foreach ($bookingRows as $b) {
        $sKey = $b['sesi'];
        $tId = $b['id_terapis'];
        if (!isset($bookedBySession[$sKey][$tId])) {
            $bookedBySession[$sKey][$tId] = $b['nama_pelanggan'];
        }
    }

    return [
        'todayStr' => $todayStr,
        'selectedDate' => $selectedDate,
        'hari' => $hari,
        'namaHari' => HARI_NAMA[$hari] ?? '',
        'customers' => $customers,
        'services' => $services,
        'therapists' => $therapists,
        'therapistHours' => $therapistHours,
        'bookedBySession' => $bookedBySession,
        'noScheduledTherapist' => $noScheduledTherapist,
        'adminOverrideActive' => $adminOverrideActive,
    ];
}

function parseTransactionBody(array $body): array
{
    $idPelangganRaw = trim((string) ($body['id_pelanggan'] ?? ''));
    $namaPelanggan = trim((string) ($body['nama_pelanggan'] ?? ''));
    $noHpPelanggan = trim((string) ($body['no_hp_pelanggan'] ?? ''));
    $usiaRaw = trim((string) ($body['usia_pelanggan'] ?? ''));
    $jkRaw = trim((string) ($body['jenis_kelamin_pelanggan'] ?? ''));
    $alamatPelanggan = trim((string) ($body['alamat_pelanggan'] ?? ''));
    $riwayatPelanggan = trim((string) ($body['riwayat_penyakit_pelanggan'] ?? ''));
    $catatanPelanggan = trim((string) ($body['catatan_tambahan_pelanggan'] ?? ''));
    $tanggalJanji = trim((string) ($body['tanggal_janji'] ?? ''));
    $sesi = trim((string) ($body['sesi'] ?? ''));
    $metodePembayaran = trim((string) ($body['metode_pembayaran'] ?? ''));

    $kodeArr = array_map(static fn($v): string => trim((string) $v), toStringArray($body['kode_layanan'] ?? []));
    $customNameArr = array_map(static fn($v): string => trim((string) $v), toStringArray($body['nama_layanan_kustom'] ?? []));
    $customPriceArr = toStringArray($body['harga_kustom'] ?? []);
    $terapisArr = array_map(static fn($v): string => trim((string) $v), toStringArray($body['id_terapis'] ?? []));
    $qtyArr = toStringArray($body['quantity'] ?? []);
    $diskonArr = toStringArray($body['diskon'] ?? []);
    $catatanArr = array_map(static fn($v): string => trim((string) $v), toStringArray($body['catatan'] ?? []));

    $customerForm = defaultCustomerForm([
        'id_pelanggan' => $idPelangganRaw,
        'nama' => $namaPelanggan,
        'no_hp' => $noHpPelanggan,
        'usia' => $usiaRaw,
        'jenis_kelamin' => $jkRaw !== '' ? $jkRaw : 'L',
        'alamat' => $alamatPelanggan,
        'riwayat_penyakit' => $riwayatPelanggan,
        'catatan_tambahan' => $catatanPelanggan,
    ]);

    $lineCount = count($kodeArr);
    $submittedLines = [];
    if ($lineCount > 0) {
        for ($i = 0; $i < $lineCount; $i++) {
            $submittedLines[] = [
                'kode_layanan' => $kodeArr[$i],
                'nama_layanan_kustom' => $customNameArr[$i] ?? '',
                'harga_kustom' => $customPriceArr[$i] ?? '',
                'id_terapis' => $terapisArr[$i] ?? '',
                'quantity' => $qtyArr[$i] ?? 1,
                'diskon' => $diskonArr[$i] ?? 0,
                'catatan' => $catatanArr[$i] ?? '',
            ];
        }
    } else {
        $submittedLines[] = defaultLineItem();
    }

    $parsedLines = [];
    $error = null;
    $usiaNum = null;

    if ($namaPelanggan === '') {
        $error = 'Nama pelanggan wajib diisi.';
    } elseif ($noHpPelanggan === '') {
        $error = 'Nomor HP pelanggan wajib diisi.';
    } elseif ($usiaRaw === '' || !preg_match('/^\d+$/', $usiaRaw)) {
        $error = 'Usia pelanggan wajib diisi dengan angka bulat minimal 0.';
    } else {
        $usiaNum = (int) $usiaRaw;
        if ($usiaNum < 0) {
            $error = 'Usia pelanggan tidak boleh kurang dari 0.';
        }
    }

    if ($error === null && $jkRaw !== 'L' && $jkRaw !== 'P') {
        $error = 'Jenis kelamin wajib dipilih (L atau P).';
    }
    if ($error === null && ($tanggalJanji === '' || getIsoDow($tanggalJanji) === null)) {
        $error = 'Tanggal janji temu wajib diisi dengan format YYYY-MM-DD.';
    }
    if ($error === null && !isValidSesi($sesi)) {
        $error = 'Sesi janji temu wajib dipilih.';
    }
    if ($error === null && $metodePembayaran === '') {
        $error = 'Metode pembayaran wajib dipilih.';
    }
    if (
        $error === null &&
        ($lineCount === 0 ||
            count($terapisArr) !== $lineCount ||
            count($qtyArr) !== $lineCount ||
            count($diskonArr) !== $lineCount)
    ) {
        $error = 'Minimal harus ada 1 baris layanan yang lengkap.';
    }

    if ($error === null) {
        for ($i = 0; $i < $lineCount; $i++) {
            $rowNum = $i + 1;
            $isCustom = $kodeArr[$i] === '__CUSTOM__';
            $customName = $customNameArr[$i] ?? '';
            $customPriceRaw = trim((string) ($customPriceArr[$i] ?? ''));
            $customPrice = is_numeric($customPriceRaw) ? (float) $customPriceRaw : NAN;
            $qtyRaw = trim((string) ($qtyArr[$i] ?? ''));
            $qty = preg_match('/^\d+$/', $qtyRaw) ? (int) $qtyRaw : 0;
            $diskonRaw = trim((string) ($diskonArr[$i] ?? '0'));
            $diskonRaw = $diskonRaw === '' ? '0' : $diskonRaw;
            $diskon = is_numeric($diskonRaw) ? (float) $diskonRaw : NAN;
            $catatan = ($catatanArr[$i] ?? '') !== '' ? $catatanArr[$i] : null;

            if ($isCustom) {
                if ($customName === '') {
                    $error = "Nama layanan kustom pada baris {$rowNum} wajib diisi.";
                    break;
                }
                if (mb_strlen($customName, 'UTF-8') > 100) {
                    $error = "Nama layanan kustom pada baris {$rowNum} maksimal 100 karakter.";
                    break;
                }
                if ($customPriceRaw === '' || !is_finite($customPrice) || $customPrice < 0) {
                    $error = "Harga layanan kustom pada baris {$rowNum} harus berupa angka minimal 0.";
                    break;
                }
            } elseif ($kodeArr[$i] === '') {
                $error = "Layanan pada baris {$rowNum} wajib dipilih.";
                break;
            }

            if (($terapisArr[$i] ?? '') === '') {
                $error = "Terapis pada baris {$rowNum} wajib dipilih.";
                break;
            }
            if (!preg_match('/^\d+$/', $qtyRaw) || $qty < 1) {
                $error = "Jumlah (qty) pada baris {$rowNum} harus bilangan bulat minimal 1.";
                break;
            }
            if (!is_finite($diskon) || $diskon < 0) {
                $error = "Diskon pada baris {$rowNum} tidak boleh negatif.";
                break;
            }

            $parsedLines[] = [
                'isCustom' => $isCustom,
                'kode_layanan' => $isCustom ? null : $kodeArr[$i],
                'nama_layanan_kustom' => $isCustom ? $customName : null,
                'harga_kustom' => $isCustom ? $customPrice : null,
                'id_terapis' => $terapisArr[$i],
                'quantity' => $qty,
                'diskon' => $diskon,
                'catatan' => $catatan,
            ];
        }
    }

    return [
        'error' => $error,
        'customerForm' => $customerForm,
        'customerData' => [
            'id_pelanggan' => $idPelangganRaw,
            'nama' => $namaPelanggan,
            'no_hp' => $noHpPelanggan,
            'usia' => $usiaNum,
            'jenis_kelamin' => $jkRaw,
            'alamat' => $alamatPelanggan !== '' ? $alamatPelanggan : null,
            'riwayat_penyakit' => $riwayatPelanggan !== '' ? $riwayatPelanggan : null,
            'catatan_tambahan' => $catatanPelanggan !== '' ? $catatanPelanggan : null,
        ],
        'tanggalJanji' => $tanggalJanji,
        'sesi' => $sesi,
        'metodePembayaran' => $metodePembayaran,
        'parsedLines' => $parsedLines,
        'submittedLines' => $submittedLines,
    ];
}

function resolveAndSyncCustomer(PDO $pdo, array $customerData): string
{
    $resolvedCustomerId = null;

    if ($customerData['id_pelanggan'] !== '') {
        $stmt = $pdo->prepare('SELECT id_pelanggan, nama FROM pelanggan WHERE id_pelanggan = ?');
        $stmt->execute([$customerData['id_pelanggan']]);
        $row = $stmt->fetch();
        if ($row && mb_strtolower(trim((string) $row['nama']), 'UTF-8') === mb_strtolower($customerData['nama'], 'UTF-8')) {
            $resolvedCustomerId = (string) $row['id_pelanggan'];
        }
    }

    if ($resolvedCustomerId === null) {
        $byName = $pdo->prepare('SELECT id_pelanggan FROM pelanggan WHERE LOWER(TRIM(nama)) = LOWER(TRIM(?)) LIMIT 1');
        $byName->execute([$customerData['nama']]);
        $found = $byName->fetchColumn();
        if ($found !== false) {
            $resolvedCustomerId = (string) $found;
        }
    }

    if ($resolvedCustomerId !== null) {
        $upd = $pdo->prepare(
            'UPDATE pelanggan
             SET no_hp = ?, usia = ?, jenis_kelamin = ?,
                 alamat = ?, riwayat_penyakit = ?, catatan_tambahan = ?
             WHERE id_pelanggan = ?'
        );
        $upd->execute([
            $customerData['no_hp'],
            $customerData['usia'],
            $customerData['jenis_kelamin'],
            $customerData['alamat'],
            $customerData['riwayat_penyakit'],
            $customerData['catatan_tambahan'],
            $resolvedCustomerId,
        ]);
        return $resolvedCustomerId;
    }

    $ins = $pdo->prepare(
        'INSERT INTO pelanggan
          (id_pelanggan, nama, no_hp, usia, jenis_kelamin, alamat, riwayat_penyakit, catatan_tambahan)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
    );

    for ($attempt = 0; $attempt < 10; $attempt++) {
        $candidate = 'CUST-' . random_int(1000, 9999);
        $pdo->exec('SAVEPOINT sp_cust');
        try {
            $ins->execute([
                $candidate,
                $customerData['nama'],
                $customerData['no_hp'],
                $customerData['usia'],
                $customerData['jenis_kelamin'],
                $customerData['alamat'],
                $customerData['riwayat_penyakit'],
                $customerData['catatan_tambahan'],
            ]);
            $pdo->exec('RELEASE SAVEPOINT sp_cust');
            $resolvedCustomerId = $candidate;
            break;
        } catch (Throwable $e) {
            $pdo->exec('ROLLBACK TO SAVEPOINT sp_cust');
            if (isUniqueViolation($e) && $attempt < 9) {
                continue;
            }
            throw $e;
        }
    }

    if ($resolvedCustomerId === null) {
        throw new RuntimeException('Gagal membuat ID pelanggan unik.');
    }

    logActivity($pdo, 'Menambah Pelanggan', [
        'id_pelanggan' => $resolvedCustomerId,
        'nama' => $customerData['nama'],
    ]);

    return $resolvedCustomerId;
}

function validateTherapistScheduleAndBooking(
    PDO $pdo,
    string $userRole,
    string $tanggalJanji,
    string $sesi,
    array $parsedLines
): void {
    $targetDow = getIsoDow($tanggalJanji);
    $sesiObj = findSesiByKey($sesi);
    $hariNama = $targetDow !== null ? (HARI_NAMA[$targetDow] ?? '') : '';

    $availStmt = $pdo->prepare('SELECT id_terapis, jam_mulai, jam_selesai FROM jadwal_terapis WHERE hari = ?');
    $availStmt->execute([$targetDow]);
    $availRows = $availStmt->fetchAll();

    if (count($availRows) > 0) {
        $schedMap = [];
        foreach ($availRows as $r) {
            $schedMap[$r['id_terapis']] = [
                'jam_mulai' => substr((string) $r['jam_mulai'], 0, 5),
                'jam_selesai' => substr((string) $r['jam_selesai'], 0, 5),
            ];
        }
        foreach ($parsedLines as $line) {
            $sched = $schedMap[$line['id_terapis']] ?? null;
            if ($sched === null) {
                throw new ValidationException(
                    "Terapis yang dipilih tidak terjadwal pada hari {$hariNama} ({$tanggalJanji})."
                );
            }
            if ($sched['jam_mulai'] > $sesiObj['start'] || $sched['jam_selesai'] < $sesiObj['end']) {
                throw new ValidationException(
                    "Jam praktik terapis ({$sched['jam_mulai']}-{$sched['jam_selesai']}) tidak mencakup {$sesiObj['key']}."
                );
            }
        }
    } else {
        if ($userRole !== 'Admin') {
            throw new ValidationException(
                "Tidak ada terapis yang terjadwal pada hari {$hariNama} ({$tanggalJanji}). Hubungi Admin untuk pengecualian."
            );
        }
        $uniqueIds = array_values(array_unique(array_column($parsedLines, 'id_terapis')));
        $placeholders = implode(',', array_fill(0, count($uniqueIds), '?'));
        $tCheck = $pdo->prepare("SELECT id_terapis FROM terapis WHERE id_terapis IN ({$placeholders})");
        $tCheck->execute($uniqueIds);
        if (count($tCheck->fetchAll()) !== count($uniqueIds)) {
            throw new ValidationException('Salah satu terapis tidak ditemukan.');
        }
    }

    $uniqueTherapists = array_values(array_unique(array_column($parsedLines, 'id_terapis')));
    $placeholders = implode(',', array_fill(0, count($uniqueTherapists), '?'));
    $conflictStmt = $pdo->prepare(
        "SELECT dt.id_terapis, tp.nama AS nama_terapis, t.kode_referensi, p.nama AS nama_pelanggan
         FROM detail_transaksi dt
         JOIN transaksi_pendapatan t ON t.kode_referensi = dt.kode_referensi
         JOIN terapis tp ON tp.id_terapis = dt.id_terapis
         JOIN pelanggan p ON p.id_pelanggan = t.id_pelanggan
         WHERE t.status <> 'Batal'
           AND COALESCE(t.tanggal_janji, t.tanggal::date) = ?::date
           AND COALESCE(dt.sesi, t.sesi) = ?
           AND dt.id_terapis IN ({$placeholders})
         LIMIT 1"
    );
    $conflictStmt->execute(array_merge([$tanggalJanji, $sesi], $uniqueTherapists));
    $c = $conflictStmt->fetch();

    if ($c) {
        throw new ValidationException(
            "Terapis {$c['nama_terapis']} sudah terisi pada {$tanggalJanji} ({$sesi}) oleh {$c['nama_pelanggan']} ({$c['kode_referensi']}). Silakan pilih terapis atau sesi lain."
        );
    }
}

function handleTransaksiList(): void
{
    requireAuth();
    $dariRaw = trim((string) ($_GET['dari'] ?? ''));
    $sampaiRaw = trim((string) ($_GET['sampai'] ?? ''));
    $dari = getIsoDow($dariRaw) !== null ? $dariRaw : '';
    $sampai = getIsoDow($sampaiRaw) !== null ? $sampaiRaw : '';
    $metode = trim((string) ($_GET['metode'] ?? ''));
    $status = trim((string) ($_GET['status'] ?? ''));

    $conditions = [];
    $params = [];

    if ($dari !== '') {
        $conditions[] = 't.tanggal >= ?::date';
        $params[] = $dari;
    }
    if ($sampai !== '') {
        $conditions[] = "t.tanggal < (?::date + INTERVAL '1 day')";
        $params[] = $sampai;
    }
    if ($metode !== '') {
        $conditions[] = 't.metode_pembayaran = ?';
        $params[] = $metode;
    }
    if ($status !== '') {
        $conditions[] = 't.status = ?';
        $params[] = $status;
    }

    $whereSql = count($conditions) > 0 ? 'WHERE ' . implode(' AND ', $conditions) : '';
    $rows = dbQuery(
        "SELECT t.kode_referensi, t.tanggal, t.tanggal_janji, t.sesi,
                t.metode_pembayaran, t.status, t.total_biaya,
                p.id_pelanggan, p.nama AS nama_pelanggan,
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
         JOIN pelanggan p ON p.id_pelanggan = t.id_pelanggan
         {$whereSql}
         ORDER BY t.tanggal DESC",
        $params
    )->fetchAll();

    $dbMethods = dbQuery('SELECT DISTINCT metode_pembayaran FROM transaksi_pendapatan WHERE metode_pembayaran IS NOT NULL')
        ->fetchAll(PDO::FETCH_COLUMN);
    $dbStatuses = dbQuery('SELECT DISTINCT status FROM transaksi_pendapatan WHERE status IS NOT NULL')
        ->fetchAll(PDO::FETCH_COLUMN);

    $totalSum = 0.0;
    foreach ($rows as $r) {
        $totalSum += (float) ($r['total_biaya'] ?? 0);
    }

    $metodeList = array_values(array_unique(array_merge(['Cash', 'EDC BRI', 'Bank Transfer'], $dbMethods)));
    $statusList = array_values(array_unique(array_merge(['Lunas'], $dbStatuses)));

    renderView('transaksi_list', [
        'title' => 'Daftar Transaksi',
        'transactions' => $rows,
        'count' => count($rows),
        'totalSum' => $totalSum,
        'filters' => [
            'dari' => $dari,
            'sampai' => $sampai,
            'metode' => $metode,
            'status' => $status,
        ],
        'metodeList' => $metodeList,
        'statusList' => $statusList,
    ]);
}

function handleTransaksiKetersediaan(): void
{
    requireAuth();
    $user = currentUser();
    $rawTanggal = trim((string) ($_GET['tanggal'] ?? ''));
    $ctx = loadFormContext((string) ($user['role'] ?? ''), $rawTanggal);

    header('Content-Type: application/json; charset=utf-8');
    echo json_encode([
        'selectedDate' => $ctx['selectedDate'],
        'namaHari' => $ctx['namaHari'],
        'therapists' => $ctx['therapists'],
        'therapistHours' => $ctx['therapistHours'],
        'bookedBySession' => $ctx['bookedBySession'],
        'noScheduledTherapist' => $ctx['noScheduledTherapist'],
        'adminOverrideActive' => $ctx['adminOverrideActive'],
    ], JSON_UNESCAPED_UNICODE);
}

function handleTransaksiBaru(): void
{
    requireAuth();
    $user = currentUser();
    $rawTanggal = trim((string) ($_GET['tanggal'] ?? ''));
    $ctx = loadFormContext((string) ($user['role'] ?? ''), $rawTanggal);

    $selectedPelanggan = trim((string) ($_GET['id_pelanggan'] ?? ''));
    $matchedCustomer = null;
    foreach ($ctx['customers'] as $c) {
        if ($c['id_pelanggan'] === $selectedPelanggan) {
            $matchedCustomer = $c;
            break;
        }
    }

    $rawSesi = trim((string) ($_GET['sesi'] ?? ''));
    $selectedSesi = isValidSesi($rawSesi) ? $rawSesi : SESI_LIST[0]['key'];

    renderView('transaksi_baru', array_merge($ctx, [
        'title' => 'Transaksi Baru',
        'error' => null,
        'customerForm' => $matchedCustomer ? defaultCustomerForm($matchedCustomer) : defaultCustomerForm(),
        'selectedTanggal' => $ctx['selectedDate'],
        'selectedSesi' => $selectedSesi,
        'selectedMetode' => 'Cash',
        'submittedLines' => [defaultLineItem()],
    ]));
}

function handleTransaksiCreate(): void
{
    requireAuth();
    $user = currentUser();
    $userRole = (string) ($user['role'] ?? '');
    $parsed = parseTransactionBody($_POST);

    $renderValidationError = static function (string $msg) use ($parsed, $userRole): void {
        $validCtxDate = getIsoDow($parsed['tanggalJanji']) !== null ? $parsed['tanggalJanji'] : '';
        $ctx = loadFormContext($userRole, $validCtxDate);
        renderView('transaksi_baru', array_merge($ctx, [
            'title' => 'Transaksi Baru',
            'error' => $msg,
            'customerForm' => $parsed['customerForm'],
            'selectedTanggal' => $parsed['tanggalJanji'] !== '' ? $parsed['tanggalJanji'] : $ctx['selectedDate'],
            'selectedSesi' => isValidSesi($parsed['sesi']) ? $parsed['sesi'] : SESI_LIST[0]['key'],
            'selectedMetode' => $parsed['metodePembayaran'] !== '' ? $parsed['metodePembayaran'] : 'Cash',
            'submittedLines' => $parsed['submittedLines'],
        ]), 400);
    };

    if ($parsed['error'] !== null) {
        $renderValidationError($parsed['error']);
        return;
    }

    $commEnv = trim(envVal('COMMISSION_PERCENT'));
    $commPct = ($commEnv !== '' && is_numeric($commEnv)) ? (float) $commEnv : 0.0;
    $useCommission = is_finite($commPct) && $commPct > 0;

    try {
        $kodeReferensi = withTransaction(function (PDO $pdo) use ($parsed, $user, $userRole, $useCommission, $commPct): string {
            $resolvedCustomerId = resolveAndSyncCustomer($pdo, $parsed['customerData']);

            validateTherapistScheduleAndBooking(
                $pdo,
                $userRole,
                $parsed['tanggalJanji'],
                $parsed['sesi'],
                $parsed['parsedLines']
            );

            $standardCodes = [];
            foreach ($parsed['parsedLines'] as $l) {
                if (!$l['isCustom'] && $l['kode_layanan'] !== null) {
                    $standardCodes[] = $l['kode_layanan'];
                }
            }
            $standardCodes = array_values(array_unique($standardCodes));

            $priceMap = [];
            if (count($standardCodes) > 0) {
                $ph = implode(',', array_fill(0, count($standardCodes), '?'));
                $svcStmt = $pdo->prepare("SELECT kode_layanan, harga FROM layanan WHERE kode_layanan IN ({$ph})");
                $svcStmt->execute($standardCodes);
                foreach ($svcStmt->fetchAll() as $r) {
                    $priceMap[$r['kode_layanan']] = (float) $r['harga'];
                }
            }

            $totalBiaya = 0.0;
            $computedLines = [];
            foreach ($parsed['parsedLines'] as $i => $line) {
                $rowNum = $i + 1;
                if ($line['isCustom']) {
                    $hargaSatuan = (float) $line['harga_kustom'];
                } else {
                    if (!array_key_exists($line['kode_layanan'], $priceMap)) {
                        throw new ValidationException("Layanan pada baris {$rowNum} tidak ditemukan.");
                    }
                    $hargaSatuan = $priceMap[$line['kode_layanan']];
                }

                $lineSubtotal = $hargaSatuan * $line['quantity'] - $line['diskon'];
                if ($lineSubtotal < 0) {
                    throw new ValidationException(
                        "Diskon pada baris {$rowNum} tidak boleh melebihi subtotal layanan."
                    );
                }

                $komisi = $useCommission ? round(($lineSubtotal * $commPct) / 100) : 0;
                $totalBiaya += $lineSubtotal;
                $computedLines[] = array_merge($line, [
                    'harga_satuan' => $hargaSatuan,
                    'komisi' => $komisi,
                ]);
            }

            if ($totalBiaya < 0) {
                throw new ValidationException('Total biaya transaksi tidak boleh negatif.');
            }

            $datePart = formatYYMMDD();
            $refCode = null;
            $insTrx = $pdo->prepare(
                "INSERT INTO transaksi_pendapatan
                  (kode_referensi, id_pelanggan, id_pengguna, tanggal, tanggal_janji, sesi, metode_pembayaran, status, total_biaya)
                 VALUES (?, ?, ?, now(), ?::date, ?, ?, 'Lunas', ?)"
            );

            for ($attempt = 0; $attempt < 10; $attempt++) {
                $candidate = 'INV-' . $datePart . '-' . random_int(1000, 9999);
                $pdo->exec('SAVEPOINT sp_trx');
                try {
                    $insTrx->execute([
                        $candidate,
                        $resolvedCustomerId,
                        $user['id_pengguna'],
                        $parsed['tanggalJanji'],
                        $parsed['sesi'],
                        $parsed['metodePembayaran'],
                        $totalBiaya,
                    ]);
                    $pdo->exec('RELEASE SAVEPOINT sp_trx');
                    $refCode = $candidate;
                    break;
                } catch (Throwable $e) {
                    $pdo->exec('ROLLBACK TO SAVEPOINT sp_trx');
                    if (isUniqueViolation($e) && $attempt < 9) {
                        continue;
                    }
                    throw $e;
                }
            }

            if ($refCode === null) {
                throw new RuntimeException('Gagal membuat kode referensi transaksi unik.');
            }

            $insDtl = $pdo->prepare(
                'INSERT INTO detail_transaksi
                  (id_detail, kode_referensi, kode_layanan, nama_layanan_kustom, id_terapis, sesi, quantity, diskon, biaya_tambahan, catatan, komisi, harga_satuan)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, 0, ?, ?, ?)'
            );

            foreach ($computedLines as $line) {
                $detailInserted = false;
                for ($attempt = 0; $attempt < 10; $attempt++) {
                    $idDetail = 'DTL-' . random_int(100000, 999999);
                    $pdo->exec('SAVEPOINT sp_dtl');
                    try {
                        $insDtl->execute([
                            $idDetail,
                            $refCode,
                            $line['kode_layanan'],
                            $line['nama_layanan_kustom'],
                            $line['id_terapis'],
                            $parsed['sesi'],
                            $line['quantity'],
                            $line['diskon'],
                            $line['catatan'],
                            $line['komisi'],
                            $line['harga_satuan'],
                        ]);
                        $pdo->exec('RELEASE SAVEPOINT sp_dtl');
                        $detailInserted = true;
                        break;
                    } catch (Throwable $e) {
                        $pdo->exec('ROLLBACK TO SAVEPOINT sp_dtl');
                        if (isUniqueViolation($e) && $attempt < 9) {
                            continue;
                        }
                        throw $e;
                    }
                }
                if (!$detailInserted) {
                    throw new RuntimeException('Gagal membuat ID detail transaksi unik.');
                }
            }

            logActivity($pdo, 'Membuat Transaksi', [
                'kode_referensi' => $refCode,
                'id_pelanggan' => $resolvedCustomerId,
                'tanggal_janji' => $parsed['tanggalJanji'],
                'sesi' => $parsed['sesi'],
                'metode_pembayaran' => $parsed['metodePembayaran'],
                'total_biaya' => $totalBiaya,
                'jumlah_layanan' => count($computedLines),
            ]);

            return $refCode;
        });

        redirectTo('/struk/' . rawurlencode($kodeReferensi));
    } catch (ValidationException $e) {
        $renderValidationError($e->getMessage());
    }
}

function handleTransaksiDeleteAll(): void
{
    requireAuth();
    $count = withTransaction(function (PDO $pdo): int {
        $pdo->exec('DELETE FROM detail_transaksi');
        $del = $pdo->query('DELETE FROM transaksi_pendapatan');
        $cnt = $del->rowCount();
        logActivity($pdo, 'Menghapus Semua Riwayat Transaksi', ['jumlah_dihapus' => $cnt]);
        return $cnt;
    });

    setFlash('success', "Semua riwayat transaksi ({$count} data) berhasil dihapus.");
    redirectTo('/transaksi');
}

function handleTransaksiDelete(string $kodeReferensi): void
{
    requireAuth();
    $rawRedirect = trim((string) ($_POST['redirect_to'] ?? ''));
    $safeRedirect = (str_starts_with($rawRedirect, '/pelanggan/') && !str_starts_with($rawRedirect, '//'))
        ? $rawRedirect
        : '/transaksi';

    $deleted = withTransaction(function (PDO $pdo) use ($kodeReferensi): bool {
        $delDtl = $pdo->prepare('DELETE FROM detail_transaksi WHERE kode_referensi = ?');
        $delDtl->execute([$kodeReferensi]);

        $delTrx = $pdo->prepare('DELETE FROM transaksi_pendapatan WHERE kode_referensi = ?');
        $delTrx->execute([$kodeReferensi]);
        if ($delTrx->rowCount() === 0) {
            return false;
        }
        logActivity($pdo, 'Menghapus Transaksi', ['kode_referensi' => $kodeReferensi]);
        return true;
    });

    setFlash(
        $deleted ? 'success' : 'error',
        $deleted ? "Transaksi {$kodeReferensi} berhasil dihapus." : 'Transaksi tidak ditemukan.'
    );
    redirectTo($safeRedirect);
}

function handleStruk(string $kodeReferensi): void
{
    requireAuth();
    $trx = dbQuery(
        'SELECT t.kode_referensi, t.tanggal, t.tanggal_janji, t.sesi,
                t.metode_pembayaran, t.status, t.total_biaya,
                p.nama AS nama_pelanggan, u.nama AS nama_kasir
         FROM transaksi_pendapatan t
         JOIN pelanggan p ON p.id_pelanggan = t.id_pelanggan
         LEFT JOIN pengguna u ON u.id_pengguna = t.id_pengguna
         WHERE t.kode_referensi = ?',
        [$kodeReferensi]
    )->fetch();

    if (!$trx) {
        renderErrorPage(404, 'Struk Tidak Ditemukan', 'Transaksi tidak ditemukan.');
        return;
    }

    $lines = dbQuery(
        'SELECT dt.id_detail, dt.quantity, dt.diskon, dt.catatan, dt.harga_satuan,
                COALESCE(dt.nama_layanan_kustom, l.nama_layanan) AS nama_layanan,
                tp.nama AS nama_terapis
         FROM detail_transaksi dt
         LEFT JOIN layanan l ON l.kode_layanan = dt.kode_layanan
         JOIN terapis tp ON tp.id_terapis = dt.id_terapis
         WHERE dt.kode_referensi = ?
         ORDER BY dt.id_detail ASC',
        [$kodeReferensi]
    )->fetchAll();

    logActivity(getDb(), 'Cetak Struk', ['kode_referensi' => $kodeReferensi]);

    renderView('struk', [
        'title' => 'Struk ' . $trx['kode_referensi'],
        'trx' => $trx,
        'lines' => $lines,
    ]);
}

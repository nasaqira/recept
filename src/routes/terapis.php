<?php
declare(strict_types=1);

function handleTerapisIndex(): void
{
    requireAuth();
    $rawDate = trim((string) ($_GET['tanggal'] ?? ''));
    $defaultDate = formatDateInput();
    $validRaw = $rawDate !== '' && getIsoDow($rawDate) !== null;
    $tanggal = $validRaw ? $rawDate : $defaultDate;
    $hari = getIsoDow($tanggal) ?? 1;

    $availRows = dbQuery(
        'SELECT t.id_terapis, t.nama, t.no_hp, t.jenis_kelamin, t.alamat,
                j.id_jadwal, j.hari, j.jam_mulai, j.jam_selesai
         FROM terapis t
         JOIN jadwal_terapis j ON j.id_terapis = t.id_terapis
         WHERE j.hari = ?
         ORDER BY j.jam_mulai ASC, t.nama ASC',
        [$hari]
    )->fetchAll();

    $bookingRows = dbQuery(
        "SELECT dt.id_terapis,
                COALESCE(dt.sesi, t.sesi) AS sesi,
                t.kode_referensi,
                t.status,
                p.nama AS nama_pelanggan
         FROM detail_transaksi dt
         JOIN transaksi_pendapatan t ON t.kode_referensi = dt.kode_referensi
         JOIN pelanggan p ON p.id_pelanggan = t.id_pelanggan
         WHERE t.status <> 'Batal'
           AND COALESCE(t.tanggal_janji, t.tanggal::date) = ?::date
           AND COALESCE(dt.sesi, t.sesi) IS NOT NULL
         ORDER BY t.tanggal ASC",
        [$tanggal]
    )->fetchAll();

    $sessionBookings = [];
    foreach ($bookingRows as $row) {
        $tId = $row['id_terapis'];
        $sesi = $row['sesi'];
        if (!isset($sessionBookings[$tId][$sesi])) {
            $sessionBookings[$tId][$sesi] = $row;
        }
    }

    $therapists = [];
    foreach ($availRows as $t) {
        $jamMulai = substr((string) $t['jam_mulai'], 0, 5);
        $jamSelesai = substr((string) $t['jam_selesai'], 0, 5);
        $bookingsForT = $sessionBookings[$t['id_terapis']] ?? [];

        $sessions = [];
        foreach (SESI_LIST as $s) {
            $inSchedule = $jamMulai <= $s['start'] && $jamSelesai >= $s['end'];
            $booking = $bookingsForT[$s['key']] ?? null;
            $sessions[] = array_merge($s, [
                'inSchedule' => $inSchedule,
                'booking' => $booking,
                'available' => $inSchedule && $booking === null,
            ]);
        }

        $t['sessions'] = $sessions;
        $therapists[] = $t;
    }

    $allTherapists = [];
    $schedules = [];
    $user = currentUser();
    if ($user && ($user['role'] ?? '') === 'Admin') {
        $allTherapists = dbQuery('SELECT id_terapis, nama FROM terapis ORDER BY nama ASC')->fetchAll();
        $schedules = dbQuery(
            'SELECT j.id_jadwal, j.id_terapis, t.nama AS nama_terapis, j.hari, j.jam_mulai, j.jam_selesai
             FROM jadwal_terapis j
             JOIN terapis t ON t.id_terapis = j.id_terapis
             ORDER BY j.hari ASC, j.jam_mulai ASC, t.nama ASC'
        )->fetchAll();
    }

    renderView('terapis', [
        'title' => 'Ketersediaan Terapis',
        'tanggal' => $tanggal,
        'hari' => $hari,
        'namaHari' => HARI_NAMA[$hari] ?? '',
        'therapists' => $therapists,
        'sessionBookings' => $sessionBookings,
        'allTherapists' => $allTherapists,
        'schedules' => $schedules,
        'dateError' => ($rawDate !== '' && !$validRaw)
            ? 'Format tanggal tidak valid, menampilkan jadwal hari ini.'
            : null,
    ]);
}

function handleTerapisSaveJadwal(): void
{
    requireAdmin('/terapis');
    $idTerapis = trim((string) ($_POST['id_terapis'] ?? ''));
    $hariRaw = trim((string) ($_POST['hari'] ?? ''));
    $hari = preg_match('/^\d+$/', $hariRaw) ? (int) $hariRaw : 0;
    $jamMulai = trim((string) ($_POST['jam_mulai'] ?? ''));
    $jamSelesai = trim((string) ($_POST['jam_selesai'] ?? ''));

    if ($idTerapis === '') {
        setFlash('error', 'Terapis wajib dipilih.');
        redirectTo('/terapis');
    }
    if ($hari < 1 || $hari > 7) {
        setFlash('error', 'Hari tidak valid (1 sampai 7).');
        redirectTo('/terapis');
    }
    if (
        !preg_match('/^\d{2}:\d{2}(:\d{2})?$/', $jamMulai) ||
        !preg_match('/^\d{2}:\d{2}(:\d{2})?$/', $jamSelesai)
    ) {
        setFlash('error', 'Format jam mulai dan jam selesai tidak valid.');
        redirectTo('/terapis');
    }
    if ($jamSelesai <= $jamMulai) {
        setFlash('error', 'Jam selesai harus lebih besar daripada jam mulai.');
        redirectTo('/terapis');
    }

    $exists = dbQuery('SELECT id_terapis FROM terapis WHERE id_terapis = ?', [$idTerapis])->fetch();
    if (!$exists) {
        setFlash('error', 'Terapis tidak ditemukan.');
        redirectTo('/terapis');
    }

    withTransaction(function (PDO $pdo) use ($idTerapis, $hari, $jamMulai, $jamSelesai): void {
        $stmt = $pdo->prepare(
            'INSERT INTO jadwal_terapis (id_terapis, hari, jam_mulai, jam_selesai)
             VALUES (?, ?, ?, ?)
             ON CONFLICT (id_terapis, hari)
             DO UPDATE SET jam_mulai = EXCLUDED.jam_mulai, jam_selesai = EXCLUDED.jam_selesai'
        );
        $stmt->execute([$idTerapis, $hari, $jamMulai, $jamSelesai]);

        logActivity($pdo, 'Mengatur Jadwal Terapis', [
            'id_terapis' => $idTerapis,
            'hari' => $hari,
            'jam_mulai' => $jamMulai,
            'jam_selesai' => $jamSelesai,
        ]);
    });

    setFlash('success', 'Jadwal terapis berhasil disimpan.');
    redirectTo('/terapis');
}

function handleTerapisDeleteJadwal(string $idJadwalRaw): void
{
    requireAdmin('/terapis');
    if (!preg_match('/^\d+$/', $idJadwalRaw) || (int) $idJadwalRaw <= 0) {
        setFlash('error', 'ID jadwal tidak valid.');
        redirectTo('/terapis');
    }
    $idJadwal = (int) $idJadwalRaw;

    withTransaction(function (PDO $pdo) use ($idJadwal): void {
        $del = $pdo->prepare('DELETE FROM jadwal_terapis WHERE id_jadwal = ?');
        $del->execute([$idJadwal]);
        if ($del->rowCount() > 0) {
            logActivity($pdo, 'Menghapus Jadwal Terapis', ['id_jadwal' => $idJadwal]);
        }
    });

    setFlash('success', 'Jadwal terapis berhasil dihapus.');
    redirectTo('/terapis');
}

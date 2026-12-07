<?php
declare(strict_types=1);

require_once __DIR__ . '/config.php';

/**
 * Parse DATABASE_URL menjadi komponen koneksi PDO PostgreSQL.
 *
 * @return array{dsn:string,user:string,password:string,host:string,port:string,dbname:string,sslmode:string}
 */
function parseDatabaseUrl(?string $url = null): array
{
    $raw = trim($url ?? envVal('DATABASE_URL'));
    if ($raw === '') {
        throw new RuntimeException('DATABASE_URL belum diatur di file .env.');
    }
    if (str_contains($raw, 'PASSWORD_ANDA')) {
        throw new RuntimeException('Harap ganti PASSWORD_ANDA pada DATABASE_URL di file .env terlebih dahulu.');
    }

    $parts = parse_url($raw);
    if ($parts === false || empty($parts['host'])) {
        throw new RuntimeException('Format DATABASE_URL tidak valid.');
    }

    $host = $parts['host'];
    $port = isset($parts['port']) ? (string) $parts['port'] : '5432';
    $dbname = isset($parts['path']) ? rawurldecode(ltrim($parts['path'], '/')) : '';
    if ($dbname === '') {
        throw new RuntimeException('Nama database pada DATABASE_URL tidak boleh kosong.');
    }
    $user = isset($parts['user']) ? rawurldecode($parts['user']) : '';
    $password = isset($parts['pass']) ? rawurldecode($parts['pass']) : '';

    $sslmode = '';
    if (!empty($parts['query'])) {
        parse_str($parts['query'], $qParams);
        if (!empty($qParams['sslmode'])) {
            $sslmode = (string) $qParams['sslmode'];
        }
    }

    $dsn = sprintf('pgsql:host=%s;port=%s;dbname=%s', $host, $port, $dbname);
    if ($sslmode !== '') {
        $dsn .= ';sslmode=' . $sslmode;
    }

    return [
        'dsn' => $dsn,
        'user' => $user,
        'password' => $password,
        'host' => $host,
        'port' => $port,
        'dbname' => $dbname,
        'sslmode' => $sslmode,
    ];
}

function getDb(): PDO
{
    static $pdo = null;
    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $cfg = parseDatabaseUrl();
    $pdo = new PDO($cfg['dsn'], $cfg['user'], $cfg['password'], [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);

    return $pdo;
}

function dbQuery(string $sql, array $params = []): PDOStatement
{
    $stmt = getDb()->prepare($sql);
    $stmt->execute($params);
    return $stmt;
}

/**
 * Jalankan callback di dalam transaksi database dengan rollback otomatis jika gagal.
 *
 * @template T
 * @param callable(PDO): T $fn
 * @return T
 */
function withTransaction(callable $fn): mixed
{
    $pdo = getDb();
    $pdo->beginTransaction();
    try {
        $result = $fn($pdo);
        $pdo->commit();
        return $result;
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            try {
                $pdo->rollBack();
            } catch (Throwable) {
                // Abaikan error rollback agar error asli tetap diteruskan
            }
        }
        throw $e;
    }
}

function isUniqueViolation(Throwable $e): bool
{
    if (!$e instanceof PDOException) {
        return false;
    }
    $state = $e->errorInfo[0] ?? $e->getCode();
    return (string) $state === '23505';
}

function isValidSesi(string $sesiKey): bool
{
    foreach (SESI_LIST as $s) {
        if ($s['key'] === $sesiKey) {
            return true;
        }
    }
    return false;
}

function findSesiByKey(string $sesiKey): ?array
{
    foreach (SESI_LIST as $s) {
        if ($s['key'] === $sesiKey) {
            return $s;
        }
    }
    return null;
}

function formatRupiah(mixed $amount): string
{
    $num = (int) round((float) ($amount ?? 0));
    return 'Rp ' . number_format($num, 0, ',', '.');
}

function formatDateTime(mixed $value): string
{
    if (empty($value)) {
        return '-';
    }
    try {
        $dt = $value instanceof DateTimeInterface ? $value : new DateTimeImmutable((string) $value);
        return $dt->format('d/m/Y H:i');
    } catch (Throwable) {
        return '-';
    }
}

function formatDateOnly(mixed $value): string
{
    if (empty($value)) {
        return '-';
    }
    if (is_string($value) && preg_match('/^(\d{4})-(\d{2})-(\d{2})/', $value, $m)) {
        return "{$m[3]}/{$m[2]}/{$m[1]}";
    }
    try {
        $dt = $value instanceof DateTimeInterface ? $value : new DateTimeImmutable((string) $value);
        return $dt->format('d/m/Y');
    } catch (Throwable) {
        return '-';
    }
}

function formatDateInput(?string $value = null): string
{
    if ($value === null) {
        return date('Y-m-d');
    }
    if ($value === '') {
        return '';
    }
    if (preg_match('/^(\d{4}-\d{2}-\d{2})/', $value, $m)) {
        return $m[1];
    }
    try {
        return (new DateTimeImmutable($value))->format('Y-m-d');
    } catch (Throwable) {
        return '';
    }
}

function formatYYMMDD(?DateTimeInterface $value = null): string
{
    $dt = $value ?? new DateTimeImmutable('now');
    return $dt->format('ymd');
}

function getIsoDow(string $dateStr): ?int
{
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateStr)) {
        return null;
    }
    $dt = DateTimeImmutable::createFromFormat('!Y-m-d', $dateStr);
    if ($dt === false || $dt->format('Y-m-d') !== $dateStr) {
        return null;
    }
    return (int) $dt->format('N');
}

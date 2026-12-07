<?php
declare(strict_types=1);

require_once __DIR__ . '/../src/db.php';

function parseCliArgs(array $argv): array
{
    $dumpPath = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'database' . DIRECTORY_SEPARATOR . 'database_backup.dump';
    $clean = true;

    for ($i = 1; $i < count($argv); $i++) {
        $arg = $argv[$i];
        if ($arg === '--no-clean') {
            $clean = false;
        } elseif ($arg === '--file' || $arg === '-f') {
            if (empty($argv[$i + 1])) {
                throw new RuntimeException("Argumen {$arg} memerlukan path file dump.");
            }
            $dumpPath = $argv[++$i];
        } elseif (!str_starts_with($arg, '-')) {
            $dumpPath = $arg;
        } else {
            throw new RuntimeException("Opsi tidak dikenal: {$arg}");
        }
    }

    return ['dumpPath' => $dumpPath, 'clean' => $clean];
}

function findPgRestore(): ?string
{
    $envBin = trim(envVal('PG_RESTORE_PATH'));
    if ($envBin !== '') {
        if (is_file($envBin)) {
            return $envBin;
        }
        throw new RuntimeException("PG_RESTORE_PATH menunjuk ke file yang tidak ada: {$envBin}");
    }

    $whichCmd = PHP_OS_FAMILY === 'Windows' ? 'where pg_restore 2>NUL' : 'command -v pg_restore 2>/dev/null';
    $found = trim((string) shell_exec($whichCmd));
    if ($found !== '') {
        $first = preg_split('/\r?\n/', $found)[0] ?? '';
        if ($first !== '' && is_file($first)) {
            return $first;
        }
    }

    if (PHP_OS_FAMILY === 'Windows') {
        $bases = [
            (getenv('ProgramFiles') ?: 'C:\\Program Files') . '\\PostgreSQL',
            (getenv('ProgramFiles(x86)') ?: 'C:\\Program Files (x86)') . '\\PostgreSQL',
        ];
        foreach ($bases as $base) {
            if (!is_dir($base)) {
                continue;
            }
            $dirs = glob($base . '\\*', GLOB_ONLYDIR) ?: [];
            usort($dirs, static fn(string $a, string $b): int => version_compare(basename($b), basename($a)));
            foreach ($dirs as $dir) {
                $candidate = $dir . '\\bin\\pg_restore.exe';
                if (is_file($candidate)) {
                    return $candidate;
                }
            }
        }
    }

    return null;
}

function ensureDatabaseExists(array $cfg): void
{
    try {
        new PDO($cfg['dsn'], $cfg['user'], $cfg['password'], [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        ]);
        return;
    } catch (PDOException $e) {
        if (!str_contains(strtolower($e->getMessage()), 'does not exist')) {
            throw $e;
        }
    }

    $adminDsn = sprintf('pgsql:host=%s;port=%s;dbname=postgres', $cfg['host'], $cfg['port']);
    if ($cfg['sslmode'] !== '') {
        $adminDsn .= ';sslmode=' . $cfg['sslmode'];
    }
    $admin = new PDO($adminDsn, $cfg['user'], $cfg['password'], [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    ]);
    $safeIdent = '"' . str_replace('"', '""', $cfg['dbname']) . '"';
    $admin->exec("CREATE DATABASE {$safeIdent}");
    echo "Database \"{$cfg['dbname']}\" berhasil dibuat." . PHP_EOL;
}

try {
    $cfg = parseDatabaseUrl();
    $opts = parseCliArgs($argv);
    $dumpPath = $opts['dumpPath'];

    if (!is_file($dumpPath)) {
        throw new RuntimeException("File dump tidak ditemukan: {$dumpPath}");
    }

    $pgRestore = findPgRestore();
    if ($pgRestore === null) {
        throw new RuntimeException(
            'Executable pg_restore tidak ditemukan. Pastikan PostgreSQL client tools terpasang di PATH atau atur PG_RESTORE_PATH.'
        );
    }

    ensureDatabaseExists($cfg);

    $cmdParts = [
        escapeshellarg($pgRestore),
        '--no-owner',
        '--no-privileges',
        '--single-transaction',
        '--exit-on-error',
        '-w',
        '-d',
        escapeshellarg($cfg['dbname']),
    ];
    if ($opts['clean']) {
        array_splice($cmdParts, 1, 0, ['--clean', '--if-exists']);
    }
    if ($cfg['host'] !== '') {
        $cmdParts[] = '-h';
        $cmdParts[] = escapeshellarg($cfg['host']);
    }
    if ($cfg['port'] !== '') {
        $cmdParts[] = '-p';
        $cmdParts[] = escapeshellarg($cfg['port']);
    }
    if ($cfg['user'] !== '') {
        $cmdParts[] = '-U';
        $cmdParts[] = escapeshellarg($cfg['user']);
    }
    $cmdParts[] = escapeshellarg($dumpPath);

    if ($cfg['password'] !== '') {
        putenv('PGPASSWORD=' . $cfg['password']);
    }
    if ($cfg['sslmode'] !== '') {
        putenv('PGSSLMODE=' . $cfg['sslmode']);
    }

    echo "Memulihkan database \"{$cfg['dbname']}\" dari {$dumpPath}..." . PHP_EOL;
    $cmd = implode(' ', $cmdParts);
    passthru($cmd, $exitCode);
    if ($exitCode !== 0) {
        throw new RuntimeException("pg_restore keluar dengan kode {$exitCode}.");
    }
    echo "Restore database \"{$cfg['dbname']}\" selesai." . PHP_EOL;
} catch (Throwable $e) {
    fwrite(STDERR, 'Gagal memulihkan database: ' . $e->getMessage() . PHP_EOL);
    exit(1);
}

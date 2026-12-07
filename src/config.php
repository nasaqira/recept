<?php
declare(strict_types=1);

date_default_timezone_set('Asia/Jakarta');

/**
 * Muat variabel lingkungan dari file .env jika belum diatur di environment.
 */
function loadEnvFile(string $envPath): void
{
    if (!is_file($envPath)) {
        return;
    }
    $lines = file($envPath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    if ($lines === false) {
        return;
    }

    foreach ($lines as $line) {
        $trimmed = trim($line);
        if ($trimmed === '' || str_starts_with($trimmed, '#')) {
            continue;
        }
        $eqPos = strpos($trimmed, '=');
        if ($eqPos === false) {
            continue;
        }
        $key = trim(substr($trimmed, 0, $eqPos));
        $val = trim(substr($trimmed, $eqPos + 1));

        if (
            (str_starts_with($val, '"') && str_ends_with($val, '"')) ||
            (str_starts_with($val, "'") && str_ends_with($val, "'"))
        ) {
            $val = substr($val, 1, -1);
        }

        if ($key !== '' && getenv($key) === false) {
            putenv($key . '=' . $val);
            $_ENV[$key] = $val;
        }
    }
}

loadEnvFile(dirname(__DIR__) . DIRECTORY_SEPARATOR . '.env');

function envVal(string $key, string $default = ''): string
{
    $v = getenv($key);
    return $v === false ? $default : (string) $v;
}

const HARI_NAMA = [
    1 => 'Senin',
    2 => 'Selasa',
    3 => 'Rabu',
    4 => 'Kamis',
    5 => 'Jumat',
    6 => 'Sabtu',
    7 => 'Minggu',
];

const SESI_LIST = [
    ['key' => 'Sesi 1 (07:00-09:00)', 'label' => 'Sesi 1 (07:00 - 09:00)', 'start' => '07:00', 'end' => '09:00'],
    ['key' => 'Sesi 2 (10:00-12:00)', 'label' => 'Sesi 2 (10:00 - 12:00)', 'start' => '10:00', 'end' => '12:00'],
    ['key' => 'Sesi 3 (13:00-15:00)', 'label' => 'Sesi 3 (13:00 - 15:00)', 'start' => '13:00', 'end' => '15:00'],
    ['key' => 'Sesi 4 (16:00-18:00)', 'label' => 'Sesi 4 (16:00 - 18:00)', 'start' => '16:00', 'end' => '18:00'],
];

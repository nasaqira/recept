<?php
declare(strict_types=1);

require_once __DIR__ . '/db.php';

const SENSITIVE_KEYS = ['password', 'password_hash', '_csrf'];

function initSession(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

function e(mixed $val): string
{
    return htmlspecialchars((string) ($val ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function jsonForHtml(mixed $data): string
{
    return json_encode(
        $data,
        JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
    ) ?: '[]';
}

function currentUser(): ?array
{
    return isset($_SESSION['user']) && is_array($_SESSION['user']) ? $_SESSION['user'] : null;
}

function ensureCsrf(): string
{
    if (empty($_SESSION['csrf_token']) || !is_string($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function verifyCsrfOrAbort(string $currentPath): void
{
    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
        return;
    }

    $bodyToken = isset($_POST['_csrf']) && is_string($_POST['_csrf']) ? $_POST['_csrf'] : '';
    $sessionToken = isset($_SESSION['csrf_token']) && is_string($_SESSION['csrf_token'])
        ? $_SESSION['csrf_token']
        : '';

    if ($bodyToken === '' || $sessionToken === '' || !hash_equals($sessionToken, $bodyToken)) {
        renderErrorPage(
            403,
            'Akses Ditolak',
            'Token keamanan (CSRF) tidak valid. Silakan muat ulang halaman.',
            $currentPath
        );
        exit;
    }
}

function setFlash(string $type, string $text): void
{
    $_SESSION['flash'] = ['type' => $type, 'text' => $text];
}

function popFlash(): ?array
{
    if (!isset($_SESSION['flash']) || !is_array($_SESSION['flash'])) {
        return null;
    }
    $flash = $_SESSION['flash'];
    unset($_SESSION['flash']);
    return $flash;
}

function redirectTo(string $location): never
{
    header('Location: ' . $location);
    exit;
}

function requireAuth(): void
{
    if (!currentUser()) {
        redirectTo('/login');
    }
}

function requireAdmin(string $currentPath = ''): void
{
    requireAuth();
    $user = currentUser();
    if (($user['role'] ?? '') !== 'Admin') {
        renderErrorPage(
            403,
            'Akses Ditolak',
            'Akses ditolak. Fitur ini hanya untuk Admin.',
            $currentPath
        );
        exit;
    }
}

function sanitizePayload(mixed $value): mixed
{
    if ($value === null) {
        return null;
    }
    if (is_array($value)) {
        $clean = [];
        foreach ($value as $k => $v) {
            if (is_string($k) && in_array(strtolower($k), SENSITIVE_KEYS, true)) {
                continue;
            }
            $clean[$k] = sanitizePayload($v);
        }
        return $clean;
    }
    return $value;
}

function logActivity(
    PDO $pdo,
    string $keterangan,
    mixed $payload = null,
    ?array $userOverride = null
): string {
    $actor = $userOverride ?? currentUser();
    $idPengguna = $actor['id_pengguna'] ?? null;
    $namaPengguna = $actor['nama'] ?? 'Sistem';
    $ipAddress = $_SERVER['REMOTE_ADDR'] ?? null;
    $userAgent = $_SERVER['HTTP_USER_AGENT'] ?? null;
    $cleanPayload = sanitizePayload($payload);
    $payloadText = $cleanPayload !== null
        ? json_encode($cleanPayload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)
        : null;

    $inTx = $pdo->inTransaction();

    for ($attempt = 0; $attempt < 5; $attempt++) {
        if ($inTx) {
            $pdo->exec('SAVEPOINT sp_log_aktivitas');
        }
        try {
            $nextStmt = $pdo->query(
                "SELECT COALESCE(MAX(CAST(SUBSTRING(id_log FROM 5) AS INTEGER)), 0) + 1 AS next_num FROM log_aktivitas WHERE id_log ~ '^LOG-[0-9]+$'"
            );
            $nextNum = (int) $nextStmt->fetchColumn();
            $idLog = 'LOG-' . $nextNum;

            $ins = $pdo->prepare(
                'INSERT INTO log_aktivitas
                  (id_log, id_pengguna, nama_pengguna, tanggal, ip_address, user_agent, payload, keterangan)
                 VALUES (?, ?, ?, now(), ?, ?, ?, ?)'
            );
            $ins->execute([$idLog, $idPengguna, $namaPengguna, $ipAddress, $userAgent, $payloadText, $keterangan]);

            if ($inTx) {
                $pdo->exec('RELEASE SAVEPOINT sp_log_aktivitas');
            }
            return $idLog;
        } catch (Throwable $e) {
            if ($inTx) {
                $pdo->exec('ROLLBACK TO SAVEPOINT sp_log_aktivitas');
            }
            if (isUniqueViolation($e) && $attempt < 4) {
                continue;
            }
            throw $e;
        }
    }

    throw new RuntimeException('Gagal membuat id_log unik.');
}

function renderView(string $viewName, array $vars = [], int $statusCode = 200): void
{
    static $flashCache = null;
    if ($flashCache === null) {
        $flashCache = popFlash();
    }

    http_response_code($statusCode);
    $csrfToken = ensureCsrf();
    $user = currentUser();
    $flash = $flashCache;
    $currentPath = $vars['currentPath'] ?? (parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/');

    extract($vars, EXTR_SKIP);
    $viewFile = __DIR__ . '/views/' . $viewName . '.php';
    require $viewFile;
}

function renderErrorPage(int $statusCode, string $title, string $message, string $currentPath = ''): void
{
    renderView('error', [
        'title' => $title,
        'message' => $message,
        'currentPath' => $currentPath,
    ], $statusCode);
}

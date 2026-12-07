<?php
declare(strict_types=1);

$rawUriPath = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
if (PHP_SAPI === 'cli-server') {
    $staticTarget = __DIR__ . $rawUriPath;
    if ($rawUriPath !== '/' && is_file($staticTarget)) {
        return false;
    }
}

require_once __DIR__ . '/../src/auth.php';
require_once __DIR__ . '/../src/routes/auth.php';
require_once __DIR__ . '/../src/routes/pelanggan.php';
require_once __DIR__ . '/../src/routes/terapis.php';
require_once __DIR__ . '/../src/routes/transaksi.php';
require_once __DIR__ . '/../src/routes/harga.php';

try {
    initSession();
    ensureCsrf();

    $method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
    $path = $rawUriPath !== '/' ? rtrim($rawUriPath, '/') : '/';
    if ($path === '') {
        $path = '/';
    }

    verifyCsrfOrAbort($path);

    if ($method === 'GET' && $path === '/') {
        if (currentUser()) {
            redirectTo('/transaksi');
        }
        redirectTo('/login');
    }

    // Auth routes
    if ($method === 'GET' && $path === '/login') {
        handleGetLogin();
        exit;
    }
    if ($method === 'POST' && $path === '/login') {
        handlePostLogin();
        exit;
    }
    if ($method === 'POST' && $path === '/logout') {
        handlePostLogout();
        exit;
    }

    // Pelanggan routes
    if ($method === 'GET' && $path === '/pelanggan') {
        handlePelangganList();
        exit;
    }
    if ($method === 'GET' && $path === '/pelanggan/baru') {
        requireAuth();
        redirectTo('/transaksi/baru');
    }
    if ($method === 'POST' && $path === '/pelanggan') {
        handlePelangganCreate();
        exit;
    }
    if ($method === 'GET' && preg_match('#^/pelanggan/([^/]+)/edit$#', $path, $m)) {
        handlePelangganEditForm(rawurldecode($m[1]));
        exit;
    }
    if ($method === 'POST' && preg_match('#^/pelanggan/([^/]+)/edit$#', $path, $m)) {
        handlePelangganUpdate(rawurldecode($m[1]));
        exit;
    }
    if ($method === 'POST' && preg_match('#^/pelanggan/([^/]+)/hapus$#', $path, $m)) {
        handlePelangganDelete(rawurldecode($m[1]));
        exit;
    }
    if ($method === 'GET' && preg_match('#^/pelanggan/([^/]+)$#', $path, $m)) {
        handlePelangganDetail(rawurldecode($m[1]));
        exit;
    }

    // Terapis routes
    if ($method === 'GET' && $path === '/terapis') {
        handleTerapisIndex();
        exit;
    }
    if ($method === 'POST' && $path === '/terapis/jadwal') {
        handleTerapisSaveJadwal();
        exit;
    }
    if ($method === 'POST' && preg_match('#^/terapis/jadwal/([^/]+)/hapus$#', $path, $m)) {
        handleTerapisDeleteJadwal(rawurldecode($m[1]));
        exit;
    }

    // Transaksi routes
    if ($method === 'GET' && $path === '/transaksi') {
        handleTransaksiList();
        exit;
    }
    if ($method === 'GET' && $path === '/transaksi/ketersediaan') {
        handleTransaksiKetersediaan();
        exit;
    }
    if ($method === 'GET' && $path === '/transaksi/baru') {
        handleTransaksiBaru();
        exit;
    }
    if ($method === 'POST' && $path === '/transaksi') {
        handleTransaksiCreate();
        exit;
    }
    if ($method === 'POST' && $path === '/transaksi/hapus-semua') {
        handleTransaksiDeleteAll();
        exit;
    }
    if ($method === 'POST' && preg_match('#^/transaksi/([^/]+)/hapus$#', $path, $m)) {
        handleTransaksiDelete(rawurldecode($m[1]));
        exit;
    }
    if ($method === 'GET' && preg_match('#^/struk/([^/]+)$#', $path, $m)) {
        handleStruk(rawurldecode($m[1]));
        exit;
    }

    // Harga routes
    if ($method === 'GET' && $path === '/harga') {
        handleHargaIndex();
        exit;
    }
    if ($method === 'POST' && $path === '/harga/riwayat/hapus-semua') {
        handleHargaDeleteAllHistory();
        exit;
    }
    if ($method === 'POST' && preg_match('#^/harga/riwayat/([^/]+)/hapus$#', $path, $m)) {
        handleHargaDeleteHistoryItem(rawurldecode($m[1]));
        exit;
    }
    if ($method === 'POST' && preg_match('#^/harga/([^/]+)$#', $path, $m)) {
        handleHargaUpdate(rawurldecode($m[1]));
        exit;
    }

    renderErrorPage(404, 'Halaman Tidak Ditemukan', 'Halaman yang Anda cari tidak tersedia.', $path);
} catch (Throwable $e) {
    error_log('Terjadi kesalahan server: ' . $e->getMessage());
    renderErrorPage(500, 'Kesalahan Server', 'Terjadi kesalahan pada server. Silakan coba kembali.');
}

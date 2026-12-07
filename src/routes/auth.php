<?php
declare(strict_types=1);

function handleGetLogin(): void
{
    if (currentUser()) {
        redirectTo('/transaksi');
    }
    renderView('login', [
        'title' => 'Masuk',
        'error' => null,
        'no_hp' => '',
    ]);
}

function handlePostLogin(): void
{
    $noHp = trim((string) ($_POST['no_hp'] ?? ''));
    $password = isset($_POST['password']) && is_string($_POST['password']) ? $_POST['password'] : '';

    if ($noHp === '' || $password === '') {
        renderView('login', [
            'title' => 'Masuk',
            'error' => 'Nomor HP dan kata sandi wajib diisi.',
            'no_hp' => $noHp,
        ], 400);
        return;
    }

    $stmt = dbQuery(
        'SELECT id_pengguna, nama, role, password_hash FROM pengguna WHERE no_hp = ?',
        [$noHp]
    );
    $user = $stmt->fetch();

    if (!$user || empty($user['password_hash']) || !password_verify($password, (string) $user['password_hash'])) {
        renderView('login', [
            'title' => 'Masuk',
            'error' => 'Nomor HP atau kata sandi salah.',
            'no_hp' => $noHp,
        ], 401);
        return;
    }

    session_regenerate_id(true);
    $_SESSION['user'] = [
        'id_pengguna' => $user['id_pengguna'],
        'nama' => $user['nama'],
        'role' => $user['role'],
    ];

    logActivity(getDb(), 'Berhasil Masuk', null, $_SESSION['user']);
    redirectTo('/transaksi');
}

function handlePostLogout(): void
{
    $actor = currentUser();
    if ($actor) {
        logActivity(getDb(), 'Keluar', null, $actor);
    }
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(
            session_name(),
            '',
            time() - 42000,
            $params['path'],
            $params['domain'],
            $params['secure'],
            $params['httponly']
        );
    }
    session_destroy();
    redirectTo('/login');
}

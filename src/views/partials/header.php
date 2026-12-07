<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= e($title) ?> - Afdhol Bekam &amp; Therapy</title>
  <link rel="stylesheet" href="/style.css">
</head>
<body>
<?php if ($user): ?>
  <header class="topbar no-print">
    <div class="topbar-inner">
      <a href="/transaksi" class="brand">Afdhol Bekam &amp; Therapy</a>
      <nav class="nav" aria-label="Navigasi Utama">
        <a href="/transaksi/baru" class="<?= $currentPath === '/transaksi/baru' ? 'active' : '' ?>">Transaksi Baru</a>
        <a href="/transaksi" class="<?= $currentPath === '/transaksi' ? 'active' : '' ?>">Transaksi</a>
        <a href="/pelanggan" class="<?= str_starts_with($currentPath, '/pelanggan') ? 'active' : '' ?>">Pelanggan</a>
        <a href="/terapis" class="<?= str_starts_with($currentPath, '/terapis') ? 'active' : '' ?>">Terapis</a>
        <a href="/harga" class="<?= str_starts_with($currentPath, '/harga') ? 'active' : '' ?>">Harga</a>
      </nav>
      <div class="user-box">
        <span><?= e($user['nama']) ?> <span class="badge"><?= e($user['role']) ?></span></span>
        <form method="POST" action="/logout" style="margin:0">
          <input type="hidden" name="_csrf" value="<?= e($csrfToken) ?>">
          <button type="submit" class="btn btn-secondary btn-sm">Keluar</button>
        </form>
      </div>
    </div>
  </header>
<?php endif; ?>
  <main class="container">
<?php if ($flash): ?>
    <div class="alert <?= ($flash['type'] ?? '') === 'error' ? 'alert-error' : 'alert-success' ?> no-print">
      <?= e($flash['text'] ?? '') ?>
    </div>
<?php endif; ?>

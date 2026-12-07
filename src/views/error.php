<?php require __DIR__ . '/partials/header.php'; ?>

<div class="card">
  <h1><?= e($title) ?></h1>
  <p class="alert alert-error"><?= e($message) ?></p>
  <div class="actions-inline">
    <?php if ($user): ?>
      <a href="/transaksi" class="btn btn-primary">Kembali ke Daftar Transaksi</a>
    <?php else: ?>
      <a href="/login" class="btn btn-primary">Ke Halaman Masuk</a>
    <?php endif; ?>
  </div>
</div>

<?php require __DIR__ . '/partials/footer.php'; ?>

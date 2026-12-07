<?php require __DIR__ . '/partials/header.php'; ?>

<div class="login-wrapper">
  <div class="login-title">
    <h1>Afdhol Bekam &amp; Therapy</h1>
    <p class="muted">Sistem Resepsionis Klinik</p>
  </div>

  <div class="card">
    <h2>Masuk</h2>
    <?php if ($error): ?>
      <div class="alert alert-error"><?= e($error) ?></div>
    <?php endif; ?>
    <form method="POST" action="/login">
      <input type="hidden" name="_csrf" value="<?= e($csrfToken) ?>">
      <div class="form-group">
        <label for="no_hp">Nomor HP</label>
        <input id="no_hp" name="no_hp" type="text" value="<?= e($no_hp) ?>" required autofocus autocomplete="username">
      </div>
      <div class="form-group">
        <label for="password">Kata Sandi</label>
        <input id="password" name="password" type="password" required autocomplete="current-password">
      </div>
      <button type="submit" class="btn btn-cta" style="width:100%">Masuk</button>
    </form>
  </div>
</div>

<?php require __DIR__ . '/partials/footer.php'; ?>

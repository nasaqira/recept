<?php
require __DIR__ . '/partials/header.php';
$backUrl = $isEdit
    ? '/pelanggan/' . rawurlencode((string) ($customer['id_pelanggan'] ?? ''))
    : ($returnTo ?: '/pelanggan');
$actionUrl = $isEdit
    ? '/pelanggan/' . rawurlencode((string) ($customer['id_pelanggan'] ?? '')) . '/edit'
    : '/pelanggan';
?>

<div class="page-header">
  <h1><?= $isEdit ? 'Ubah Data Pelanggan' : 'Tambah Pelanggan Baru' ?></h1>
  <a href="<?= e($backUrl) ?>" class="btn btn-secondary">Kembali</a>
</div>

<div class="card">
  <?php if ($error): ?>
    <div class="alert alert-error"><?= e($error) ?></div>
  <?php endif; ?>

  <form method="POST" action="<?= e($actionUrl) ?>">
    <input type="hidden" name="_csrf" value="<?= e($csrfToken) ?>">
    <?php if (!$isEdit && $returnTo): ?>
      <input type="hidden" name="returnTo" value="<?= e($returnTo) ?>">
    <?php endif; ?>

    <div class="form-grid">
      <div class="form-group">
        <label for="nama">Nama Lengkap *</label>
        <input id="nama" name="nama" type="text" value="<?= e($customer['nama'] ?? '') ?>" required>
      </div>

      <div class="form-group">
        <label for="no_hp">Nomor HP *</label>
        <input id="no_hp" name="no_hp" type="text" value="<?= e($customer['no_hp'] ?? '') ?>" required>
      </div>

      <div class="form-group">
        <label for="jenis_kelamin">Jenis Kelamin *</label>
        <select id="jenis_kelamin" name="jenis_kelamin" required>
          <option value="L" <?= ($customer['jenis_kelamin'] ?? '') === 'L' ? 'selected' : '' ?>>Laki-laki (L)</option>
          <option value="P" <?= ($customer['jenis_kelamin'] ?? '') === 'P' ? 'selected' : '' ?>>Perempuan (P)</option>
        </select>
      </div>

      <div class="form-group">
        <label for="usia">Usia (tahun) *</label>
        <input id="usia" name="usia" type="number" min="0" step="1" value="<?= isset($customer['usia']) && $customer['usia'] !== null ? e($customer['usia']) : '' ?>" required>
      </div>
    </div>

    <div class="form-group">
      <label for="alamat">Alamat</label>
      <textarea id="alamat" name="alamat"><?= e($customer['alamat'] ?? '') ?></textarea>
    </div>

    <div class="form-group">
      <label for="riwayat_penyakit">Riwayat Penyakit</label>
      <textarea id="riwayat_penyakit" name="riwayat_penyakit"><?= e($customer['riwayat_penyakit'] ?? '') ?></textarea>
    </div>

    <div class="form-group">
      <label for="catatan_tambahan">Catatan Tambahan</label>
      <textarea id="catatan_tambahan" name="catatan_tambahan"><?= e($customer['catatan_tambahan'] ?? '') ?></textarea>
    </div>

    <div class="actions-inline">
      <button type="submit" class="btn btn-cta"><?= $isEdit ? 'Simpan Perubahan' : 'Simpan Pelanggan' ?></button>
      <a href="<?= e($backUrl) ?>" class="btn btn-secondary">Batal</a>
    </div>
  </form>
</div>

<?php require __DIR__ . '/partials/footer.php'; ?>

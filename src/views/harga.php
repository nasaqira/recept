<?php
require __DIR__ . '/partials/header.php';
$isAdmin = $user && ($user['role'] ?? '') === 'Admin';
?>

<div class="page-header">
  <h1>Daftar &amp; Riwayat Harga Layanan</h1>
</div>

<div class="card">
  <h2>Daftar Harga Saat Ini</h2>
  <div class="table-wrap">
    <table>
      <thead>
        <tr>
          <th>Kode</th>
          <th>Nama Layanan</th>
          <th class="text-right">Harga Saat Ini</th>
          <?php if ($isAdmin): ?>
            <th>Ubah Harga (Admin)</th>
          <?php endif; ?>
        </tr>
      </thead>
      <tbody>
        <?php if (count($services) === 0): ?>
          <tr>
            <td colspan="<?= $isAdmin ? 4 : 3 ?>" class="muted">Belum ada layanan terdaftar.</td>
          </tr>
        <?php endif; ?>
        <?php foreach ($services as $s): ?>
          <tr>
            <td><strong><?= e($s['kode_layanan']) ?></strong></td>
            <td><?= e($s['nama_layanan']) ?></td>
            <td class="text-right"><?= e(formatRupiah($s['harga'])) ?></td>
            <?php if ($isAdmin): ?>
              <td>
                <form method="POST" action="/harga/<?= e(rawurlencode($s['kode_layanan'])) ?>" class="actions-inline" style="margin:0">
                  <input type="hidden" name="_csrf" value="<?= e($csrfToken) ?>">
                  <input name="harga_baru" type="number" min="1" step="1" value="<?= (int) round((float) $s['harga']) ?>" style="width:140px" required>
                  <button type="submit" class="btn btn-primary btn-sm">Simpan</button>
                </form>
              </td>
            <?php endif; ?>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<div class="card">
  <div class="card-header-row">
    <h2>Riwayat Perubahan Harga</h2>
    <?php if ($isAdmin && count($history) > 0): ?>
      <form method="POST" action="/harga/riwayat/hapus-semua" style="margin:0" onsubmit="return confirm('Yakin ingin menghapus SEMUA riwayat perubahan harga?')">
        <input type="hidden" name="_csrf" value="<?= e($csrfToken) ?>">
        <button type="submit" class="btn btn-danger btn-sm">Hapus Semua Riwayat</button>
      </form>
    <?php endif; ?>
  </div>

  <div class="table-wrap">
    <table>
      <thead>
        <tr>
          <th>Tanggal</th>
          <th>Layanan</th>
          <th class="text-right">Harga Lama</th>
          <th class="text-right">Harga Baru</th>
          <th>Diubah Oleh</th>
          <?php if ($isAdmin): ?>
            <th>Aksi</th>
          <?php endif; ?>
        </tr>
      </thead>
      <tbody>
        <?php if (count($history) === 0): ?>
          <tr>
            <td colspan="<?= $isAdmin ? 6 : 5 ?>" class="muted">Belum ada catatan perubahan harga.</td>
          </tr>
        <?php endif; ?>
        <?php foreach ($history as $h): ?>
          <tr>
            <td><?= e(formatDateTime($h['tanggal'])) ?></td>
            <td><?= e($h['kode_layanan']) ?> - <?= e($h['nama_layanan']) ?></td>
            <td class="text-right"><?= $h['harga_lama'] !== null ? e(formatRupiah($h['harga_lama'])) : '-' ?></td>
            <td class="text-right"><strong><?= e(formatRupiah($h['harga_baru'])) ?></strong></td>
            <td><?= e($h['nama_pengguna'] ?: 'Sistem (Awal)') ?></td>
            <?php if ($isAdmin): ?>
              <td>
                <form method="POST" action="/harga/riwayat/<?= (int) $h['id_riwayat'] ?>/hapus" style="margin:0" onsubmit="return confirm('Hapus catatan riwayat harga ini?')">
                  <input type="hidden" name="_csrf" value="<?= e($csrfToken) ?>">
                  <button type="submit" class="btn btn-danger btn-sm">Hapus</button>
                </form>
              </td>
            <?php endif; ?>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<?php require __DIR__ . '/partials/footer.php'; ?>

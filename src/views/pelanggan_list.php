<?php require __DIR__ . '/partials/header.php'; ?>

<div class="page-header">
  <h1>Data Pelanggan</h1>
  <a href="/transaksi/baru" class="btn btn-cta">+ Transaksi Baru</a>
</div>

<div class="card">
  <form method="GET" action="/pelanggan" class="filter-bar">
    <div class="form-group" style="flex:1">
      <label for="q">Cari Pelanggan</label>
      <input id="q" name="q" type="text" value="<?= e($q) ?>" placeholder="Ketik nama atau nomor HP...">
    </div>
    <button type="submit" class="btn btn-primary">Cari</button>
    <?php if ($q !== ''): ?>
      <a href="/pelanggan" class="btn btn-secondary">Reset</a>
    <?php endif; ?>
  </form>
</div>

<div class="card">
  <div class="table-wrap">
    <table>
      <thead>
        <tr>
          <th>ID</th>
          <th>Nama</th>
          <th>No. HP</th>
          <th>JK</th>
          <th>Usia</th>
          <th>Alamat</th>
          <th>Aksi</th>
        </tr>
      </thead>
      <tbody>
        <?php if (count($customers) === 0): ?>
          <tr>
            <td colspan="7" class="muted">Belum ada data pelanggan yang sesuai.</td>
          </tr>
        <?php endif; ?>
        <?php foreach ($customers as $c): ?>
          <tr>
            <td><a href="/pelanggan/<?= e(rawurlencode($c['id_pelanggan'])) ?>"><?= e($c['id_pelanggan']) ?></a></td>
            <td><a href="/pelanggan/<?= e(rawurlencode($c['id_pelanggan'])) ?>"><strong><?= e($c['nama']) ?></strong></a></td>
            <td><?= e($c['no_hp']) ?></td>
            <td><?= e($c['jenis_kelamin']) ?></td>
            <td><?= $c['usia'] !== null ? e($c['usia'] . ' th') : '-' ?></td>
            <td><?= e($c['alamat'] ?: '-') ?></td>
            <td class="actions-inline">
              <a href="/pelanggan/<?= e(rawurlencode($c['id_pelanggan'])) ?>" class="btn btn-secondary btn-sm">Detail</a>
              <a href="/pelanggan/<?= e(rawurlencode($c['id_pelanggan'])) ?>/edit" class="btn btn-secondary btn-sm">Ubah</a>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<?php require __DIR__ . '/partials/footer.php'; ?>

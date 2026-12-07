<?php require __DIR__ . '/partials/header.php'; ?>

<div class="page-header">
  <h1>Daftar Transaksi</h1>
  <a href="/transaksi/baru" class="btn btn-cta">+ Transaksi Baru</a>
</div>

<div class="card">
  <form method="GET" action="/transaksi" class="filter-bar">
    <div class="form-group">
      <label for="dari">Dari Tanggal</label>
      <input id="dari" name="dari" type="date" value="<?= e($filters['dari']) ?>">
    </div>
    <div class="form-group">
      <label for="sampai">Sampai Tanggal</label>
      <input id="sampai" name="sampai" type="date" value="<?= e($filters['sampai']) ?>">
    </div>
    <div class="form-group">
      <label for="metode">Metode</label>
      <select id="metode" name="metode">
        <option value="">Semua Metode</option>
        <?php foreach ($metodeList as $m): ?>
          <option value="<?= e($m) ?>" <?= $filters['metode'] === $m ? 'selected' : '' ?>><?= e($m) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="form-group">
      <label for="status">Status</label>
      <select id="status" name="status">
        <option value="">Semua Status</option>
        <?php foreach ($statusList as $s): ?>
          <option value="<?= e($s) ?>" <?= $filters['status'] === $s ? 'selected' : '' ?>><?= e($s) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <button type="submit" class="btn btn-primary">Filter</button>
    <a href="/transaksi" class="btn btn-secondary">Reset</a>
  </form>
</div>

<div class="card">
  <div class="card-header-row">
    <h2>Riwayat Transaksi</h2>
    <?php if (count($transactions) > 0): ?>
      <form method="POST" action="/transaksi/hapus-semua" style="margin:0" onsubmit="return confirm('Yakin ingin menghapus SEMUA riwayat transaksi? Tindakan ini tidak dapat dibatalkan.')">
        <input type="hidden" name="_csrf" value="<?= e($csrfToken) ?>">
        <button type="submit" class="btn btn-danger btn-sm">Hapus Semua Riwayat</button>
      </form>
    <?php endif; ?>
  </div>

  <div class="table-wrap">
    <table>
      <thead>
        <tr>
          <th>No. Referensi</th>
          <th>Waktu</th>
          <th>Jadwal / Sesi</th>
          <th>Pelanggan</th>
          <th>Layanan</th>
          <th>Metode</th>
          <th class="text-right">Total</th>
          <th>Status</th>
          <th>Aksi</th>
        </tr>
      </thead>
      <tbody>
        <?php if (count($transactions) === 0): ?>
          <tr>
            <td colspan="9" class="muted">Belum ada riwayat transaksi.</td>
          </tr>
        <?php endif; ?>
        <?php foreach ($transactions as $t): ?>
          <tr>
            <td><a href="/struk/<?= e(rawurlencode($t['kode_referensi'])) ?>"><strong><?= e($t['kode_referensi']) ?></strong></a></td>
            <td><?= e(formatDateTime($t['tanggal'])) ?></td>
            <td>
              <?php if (!empty($t['tanggal_janji']) || !empty($t['sesi'])): ?>
                <div><?= !empty($t['tanggal_janji']) ? e(formatDateOnly($t['tanggal_janji'])) : '-' ?></div>
                <small class="muted"><?= e($t['sesi'] ?? '') ?></small>
              <?php else: ?>
                <span class="muted">-</span>
              <?php endif; ?>
            </td>
            <td><a href="/pelanggan/<?= e(rawurlencode($t['id_pelanggan'])) ?>"><?= e($t['nama_pelanggan']) ?></a></td>
            <td><?= e($t['layanan_list'] ?: '-') ?></td>
            <td><?= e($t['metode_pembayaran']) ?></td>
            <td class="text-right"><a href="/struk/<?= e(rawurlencode($t['kode_referensi'])) ?>"><?= e(formatRupiah($t['total_biaya'])) ?></a></td>
            <td><span class="badge badge-success"><?= e($t['status']) ?></span></td>
            <td class="actions-inline">
              <a href="/struk/<?= e(rawurlencode($t['kode_referensi'])) ?>" class="btn btn-secondary btn-sm">Struk</a>
              <form method="POST" action="/transaksi/<?= e(rawurlencode($t['kode_referensi'])) ?>/hapus" style="margin:0" onsubmit="return confirm('Yakin ingin menghapus transaksi ini?')">
                <input type="hidden" name="_csrf" value="<?= e($csrfToken) ?>">
                <button type="submit" class="btn btn-danger btn-sm">Hapus</button>
              </form>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
      <tfoot>
        <tr>
          <td colspan="6">Total Transaksi: <?= (int) $count ?></td>
          <td class="text-right"><?= e(formatRupiah($totalSum)) ?></td>
          <td></td>
          <td></td>
        </tr>
      </tfoot>
    </table>
  </div>
</div>

<?php require __DIR__ . '/partials/footer.php'; ?>

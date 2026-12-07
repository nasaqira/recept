<?php require __DIR__ . '/partials/header.php'; ?>

<div class="page-header">
  <h1>Detail Pelanggan</h1>
  <div class="actions-inline">
    <a href="/transaksi/baru?id_pelanggan=<?= e(rawurlencode($customer['id_pelanggan'])) ?>" class="btn btn-cta">+ Buat Transaksi</a>
    <a href="/pelanggan/<?= e(rawurlencode($customer['id_pelanggan'])) ?>/edit" class="btn btn-primary">Ubah Data</a>
    <a href="/pelanggan" class="btn btn-secondary">Kembali</a>
  </div>
</div>

<div class="card">
  <h2>Profil: <?= e($customer['nama']) ?> (<?= e($customer['id_pelanggan']) ?>)</h2>
  <div class="detail-grid">
    <div class="detail-item">
      <strong>Nomor HP</strong>
      <span><?= e($customer['no_hp']) ?></span>
    </div>
    <div class="detail-item">
      <strong>Jenis Kelamin</strong>
      <span><?= $customer['jenis_kelamin'] === 'L' ? 'Laki-laki (L)' : 'Perempuan (P)' ?></span>
    </div>
    <div class="detail-item">
      <strong>Usia</strong>
      <span><?= $customer['usia'] !== null ? e($customer['usia'] . ' tahun') : '-' ?></span>
    </div>
    <div class="detail-item">
      <strong>Alamat</strong>
      <span><?= e($customer['alamat'] ?: '-') ?></span>
    </div>
    <div class="detail-item">
      <strong>Riwayat Penyakit</strong>
      <span><?= e($customer['riwayat_penyakit'] ?: '-') ?></span>
    </div>
    <div class="detail-item">
      <strong>Catatan Tambahan</strong>
      <span><?= e($customer['catatan_tambahan'] ?: '-') ?></span>
    </div>
  </div>

  <?php if ($trxCount === 0): ?>
    <form method="POST" action="/pelanggan/<?= e(rawurlencode($customer['id_pelanggan'])) ?>/hapus" style="margin-top:16px" onsubmit="return confirm('Yakin ingin menghapus pelanggan ini?')">
      <input type="hidden" name="_csrf" value="<?= e($csrfToken) ?>">
      <button type="submit" class="btn btn-danger btn-sm">Hapus Pelanggan</button>
    </form>
  <?php endif; ?>
</div>

<div class="card">
  <h2>Riwayat Transaksi</h2>
  <p class="muted">Jumlah transaksi: <strong><?= (int) $trxCount ?></strong> | Total belanja: <strong><?= e(formatRupiah($totalSpend)) ?></strong></p>

  <div class="table-wrap">
    <table>
      <thead>
        <tr>
          <th>No. Referensi</th>
          <th>Waktu</th>
          <th>Jadwal / Sesi</th>
          <th>Layanan</th>
          <th>Metode</th>
          <th>Status</th>
          <th class="text-right">Total</th>
          <th>Aksi</th>
        </tr>
      </thead>
      <tbody>
        <?php if (count($transactions) === 0): ?>
          <tr>
            <td colspan="8" class="muted">Pelanggan ini belum memiliki transaksi.</td>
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
            <td><?= e($t['layanan_list'] ?: '-') ?></td>
            <td><?= e($t['metode_pembayaran']) ?></td>
            <td><span class="badge badge-success"><?= e($t['status']) ?></span></td>
            <td class="text-right"><?= e(formatRupiah($t['total_biaya'])) ?></td>
            <td class="actions-inline">
              <a href="/struk/<?= e(rawurlencode($t['kode_referensi'])) ?>" class="btn btn-secondary btn-sm">Struk</a>
              <form method="POST" action="/transaksi/<?= e(rawurlencode($t['kode_referensi'])) ?>/hapus" style="margin:0" onsubmit="return confirm('Yakin ingin menghapus transaksi ini?')">
                <input type="hidden" name="_csrf" value="<?= e($csrfToken) ?>">
                <input type="hidden" name="redirect_to" value="/pelanggan/<?= e($customer['id_pelanggan']) ?>">
                <button type="submit" class="btn btn-danger btn-sm">Hapus</button>
              </form>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<?php require __DIR__ . '/partials/footer.php'; ?>

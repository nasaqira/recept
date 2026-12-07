<?php require __DIR__ . '/partials/header.php'; ?>

<div class="page-header no-print">
  <h1>Struk Transaksi</h1>
  <div class="actions-inline">
    <button type="button" class="btn btn-cta" onclick="window.print()">Cetak</button>
    <a href="/transaksi/baru" class="btn btn-primary">+ Transaksi Baru</a>
    <a href="/transaksi" class="btn btn-secondary">Daftar Transaksi</a>
  </div>
</div>

<div class="receipt-container">
  <div class="receipt-paper">
    <div class="receipt-center">AFDHOL BEKAM &amp; THERAPY</div>
    <div class="receipt-sep"></div>

    <div class="receipt-row">
      <span>No: <?= e($trx['kode_referensi']) ?></span>
      <span>Tgl: <?= e(formatDateTime($trx['tanggal'])) ?></span>
    </div>
    <div class="receipt-row">
      <span>Kasir: <?= e($trx['nama_kasir'] ?: '-') ?></span>
      <span>Pelanggan: <?= e($trx['nama_pelanggan']) ?></span>
    </div>
    <?php if (!empty($trx['tanggal_janji']) || !empty($trx['sesi'])): ?>
      <div class="receipt-row">
        <span>Janji: <?= !empty($trx['tanggal_janji']) ? e(formatDateOnly($trx['tanggal_janji'])) : '-' ?></span>
        <span><?= e($trx['sesi'] ?? '') ?></span>
      </div>
    <?php endif; ?>

    <div class="receipt-sep"></div>

    <?php foreach ($lines as $item):
      $hargaSatuan = (float) ($item['harga_satuan'] ?? 0);
      $qty = (int) ($item['quantity'] ?? 0);
      $diskon = (float) ($item['diskon'] ?? 0);
      $subtotal = $hargaSatuan * $qty;
    ?>
      <div class="receipt-item">
        <div><?= e($item['nama_layanan']) ?> (<?= e($item['nama_terapis']) ?>)</div>
        <div class="receipt-row receipt-indent">
          <span><?= $qty ?> x <?= e(formatRupiah($hargaSatuan)) ?></span>
          <span><?= e(formatRupiah($subtotal)) ?></span>
        </div>
        <?php if ($diskon > 0): ?>
          <div class="receipt-row receipt-indent">
            <span>Diskon</span>
            <span>-<?= e(formatRupiah($diskon)) ?></span>
          </div>
        <?php endif; ?>
        <?php if (!empty($item['catatan'])): ?>
          <div class="receipt-indent receipt-note">Catatan: <?= e($item['catatan']) ?></div>
        <?php endif; ?>
      </div>
    <?php endforeach; ?>

    <div class="receipt-sep"></div>

    <div class="receipt-row" style="font-weight:700">
      <span>TOTAL</span>
      <span><?= e(formatRupiah($trx['total_biaya'])) ?></span>
    </div>
    <div class="receipt-row">
      <span>Metode: <?= e($trx['metode_pembayaran']) ?></span>
      <span>Status: <?= e($trx['status']) ?></span>
    </div>

    <div class="receipt-sep"></div>
    <div class="receipt-center">Terima kasih</div>
  </div>
</div>

<?php require __DIR__ . '/partials/footer.php'; ?>

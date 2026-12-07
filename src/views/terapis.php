<?php require __DIR__ . '/partials/header.php'; ?>

<div class="page-header">
  <h1>Ketersediaan Terapis</h1>
</div>

<div class="card">
  <form method="GET" action="/terapis" class="filter-bar">
    <div class="form-group">
      <label for="tanggal">Pilih Tanggal</label>
      <input id="tanggal" name="tanggal" type="date" value="<?= e($tanggal) ?>">
    </div>
    <button type="submit" class="btn btn-primary">Tampilkan</button>
    <a href="/terapis" class="btn btn-secondary">Hari Ini</a>
  </form>
  <?php if ($dateError): ?>
    <div class="alert alert-warning" style="margin-top:12px;margin-bottom:0"><?= e($dateError) ?></div>
  <?php endif; ?>
</div>

<div class="card">
  <h2>Jadwal Sesi Terapis: <?= e($namaHari) ?> (<?= e($tanggal) ?>)</h2>
  <div class="table-wrap">
    <table>
      <thead>
        <tr>
          <th>ID</th>
          <th>Nama Terapis</th>
          <th>JK</th>
          <th>Jam Praktik</th>
          <?php foreach (SESI_LIST as $s): ?>
            <th><?= e($s['label']) ?></th>
          <?php endforeach; ?>
        </tr>
      </thead>
      <tbody>
        <?php if (count($therapists) === 0): ?>
          <tr>
            <td colspan="<?= 4 + count(SESI_LIST) ?>" class="muted">Tidak ada terapis yang terjadwal pada hari <?= e($namaHari) ?>.</td>
          </tr>
        <?php endif; ?>
        <?php foreach ($therapists as $t): ?>
          <tr>
            <td><?= e($t['id_terapis']) ?></td>
            <td><strong><?= e($t['nama']) ?></strong><div class="muted"><?= e($t['no_hp']) ?></div></td>
            <td><?= e($t['jenis_kelamin']) ?></td>
            <td><?= e(substr((string) $t['jam_mulai'], 0, 5)) ?> - <?= e(substr((string) $t['jam_selesai'], 0, 5)) ?></td>
            <?php foreach ($t['sessions'] as $s): ?>
              <td class="session-cell">
                <?php if (!$s['inSchedule']): ?>
                  <span class="badge badge-muted">Tidak Tugas</span>
                <?php elseif ($s['booking']): ?>
                  <span class="badge badge-danger">Terisi</span>
                  <div class="muted" style="margin-top:2px"><?= e($s['booking']['nama_pelanggan']) ?></div>
                <?php else: ?>
                  <span class="badge badge-success">Tersedia</span>
                  <div style="margin-top:2px">
                    <a href="/transaksi/baru?tanggal=<?= e(rawurlencode($tanggal)) ?>&amp;sesi=<?= e(rawurlencode($s['key'])) ?>" class="muted" style="font-size:0.78rem">+ Pilih Sesi</a>
                  </div>
                <?php endif; ?>
              </td>
            <?php endforeach; ?>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<?php if ($user && ($user['role'] ?? '') === 'Admin'): ?>
  <div class="card">
    <h2>Kelola Jadwal Terapis (Admin)</h2>
    <form method="POST" action="/terapis/jadwal" class="form-grid" style="align-items:end;margin-bottom:20px">
      <input type="hidden" name="_csrf" value="<?= e($csrfToken) ?>">
      <div class="form-group" style="margin-bottom:0">
        <label for="id_terapis">Terapis</label>
        <select id="id_terapis" name="id_terapis" required>
          <option value="">-- Pilih Terapis --</option>
          <?php foreach ($allTherapists as $t): ?>
            <option value="<?= e($t['id_terapis']) ?>"><?= e($t['nama']) ?> (<?= e($t['id_terapis']) ?>)</option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="form-group" style="margin-bottom:0">
        <label for="hari">Hari</label>
        <select id="hari" name="hari" required>
          <?php foreach (HARI_NAMA as $k => $namaH): ?>
            <option value="<?= (int) $k ?>" <?= (int) $k === (int) $hari ? 'selected' : '' ?>><?= e($namaH) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="form-group" style="margin-bottom:0">
        <label for="jam_mulai">Jam Mulai</label>
        <input id="jam_mulai" name="jam_mulai" type="time" value="07:00" required>
      </div>
      <div class="form-group" style="margin-bottom:0">
        <label for="jam_selesai">Jam Selesai</label>
        <input id="jam_selesai" name="jam_selesai" type="time" value="18:00" required>
      </div>
      <div>
        <button type="submit" class="btn btn-cta">Simpan Jadwal</button>
      </div>
    </form>

    <div class="table-wrap">
      <table>
        <thead>
          <tr>
            <th>Hari</th>
            <th>Terapis</th>
            <th>Jam Mulai</th>
            <th>Jam Selesai</th>
            <th>Aksi</th>
          </tr>
        </thead>
        <tbody>
          <?php if (count($schedules) === 0): ?>
            <tr>
              <td colspan="5" class="muted">Belum ada jadwal terapis yang diatur.</td>
            </tr>
          <?php endif; ?>
          <?php foreach ($schedules as $s): ?>
            <tr>
              <td><?= e(HARI_NAMA[(int) $s['hari']] ?? (string) $s['hari']) ?></td>
              <td><?= e($s['nama_terapis']) ?> (<?= e($s['id_terapis']) ?>)</td>
              <td><?= e(substr((string) $s['jam_mulai'], 0, 5)) ?></td>
              <td><?= e(substr((string) $s['jam_selesai'], 0, 5)) ?></td>
              <td>
                <form method="POST" action="/terapis/jadwal/<?= (int) $s['id_jadwal'] ?>/hapus" style="margin:0" onsubmit="return confirm('Hapus jadwal ini?')">
                  <input type="hidden" name="_csrf" value="<?= e($csrfToken) ?>">
                  <button type="submit" class="btn btn-danger btn-sm">Hapus</button>
                </form>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
<?php endif; ?>

<?php require __DIR__ . '/partials/footer.php'; ?>

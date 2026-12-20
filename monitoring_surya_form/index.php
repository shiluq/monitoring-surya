<?php
require __DIR__ . '/lib.php';

// Preferensi ambang bawaan dari cookie tetap divalidasi
$dariCookie = angka(teks($_COOKIE, 'ambang'), 0, 900);
$default    = $dariCookie === false ? 0.0 : $dariCookie;

// Filter GET
$rawAmbang = teks($_GET, 'ambang');
$dariGet   = angka($rawAmbang, 0, 900);
$ambang    = $dariGet === false ? $default : $dariGet;
$cari      = teks($_GET, 'lokasi');
$status    = teks($_GET, 'status');
if (!in_array($status, STATUS, true)) {
    $status = 'SEMUA';
}

$data = ambilSemuaPanel();
foreach ($data as &$p) {
    $p['daya']   = hitungDaya($p['tegangan'], $p['arus']);
    $p['status'] = statusPanel($p['daya']);
}
unset($p);

$tampil = array_values(array_filter($data, fn($p) =>
    $p['daya'] >= $ambang
    && ($cari === '' || stripos($p['lokasi'], $cari) !== false)
    && ($status === 'SEMUA' || $p['status'] === $status)
));

$ringkas = ringkasanDaya(array_column($tampil, 'daya'));
$jumlahOptimal = count(array_filter($tampil, fn($p) => $p['status'] === 'OPTIMAL'));
$filterAktif = ($ambang > 0 || $cari !== '' || $status !== 'SEMUA');

$flash = ambilFlash();
$adminMode = isAdmin();
$colSpan = $adminMode ? 9 : 8;

kepala('Monitoring Panel Surya', 'index');
?>
<?php if ($flash): ?>
  <p class="alert <?= $flash['tipe'] === 'gagal' ? 'gagal-box' : 'ok' ?>"><?= e($flash['pesan']) ?></p>
<?php endif; ?>

<section class="cards" aria-label="Ringkasan daya panel yang ditampilkan">
  <div class="card"><span>Panel Ditampilkan</span><strong><?= count($tampil) ?> <small>/ <?= count($data) ?></small></strong></div>
  <div class="card"><span>Total Daya</span><strong><?= number_format($ringkas['total'], 2, '.', '') ?> <small>W</small></strong></div>
  <div class="card"><span>Rata-rata</span><strong><?= number_format($ringkas['rata'], 2, '.', '') ?> <small>W</small></strong></div>
  <div class="card"><span>Daya Tertinggi</span><strong><?= number_format($ringkas['max'], 2, '.', '') ?> <small>W</small></strong></div>
  <div class="card"><span>Daya Terendah</span><strong><?= number_format($ringkas['min'], 2, '.', '') ?> <small>W</small></strong></div>
  <div class="card"><span>Status OPTIMAL</span><strong><?= $jumlahOptimal ?> <small>unit</small></strong></div>
</section>

<form method="get" class="kotak filter-form">
  <label>Ambang daya (W)
    <input type="text" inputmode="decimal" name="ambang" value="<?= e((string) $ambang) ?>">
  </label>
  <label>Lokasi
    <input type="text" name="lokasi" value="<?= e($cari) ?>" placeholder="mis. Gedung">
  </label>
  <label>Status
    <select name="status">
      <?php foreach (['SEMUA', ...STATUS] as $s): ?>
      <option value="<?= e($s) ?>" <?= $s === $status ? 'selected' : '' ?>><?= e($s) ?></option>
      <?php endforeach; ?>
    </select>
  </label>
  <div class="filter-actions">
    <button type="submit" class="btn-primary">Filter</button>
    <?php if ($filterAktif): ?>
      <a href="index.php" class="btn-secondary">Reset</a>
    <?php endif; ?>
  </div>
</form>

<div class="table-toolbar">
  <p class="table-meta">Menampilkan <b><?= count($tampil) ?></b> dari <b><?= count($data) ?></b> data tersimpan di MySQL.</p>
  <?php if ($adminMode): ?>
    <a href="tambah.php" class="btn-primary">+ Tambah Panel</a>
  <?php endif; ?>
</div>

<div class="table-wrap" role="region" aria-label="Tabel data panel surya" tabindex="0">
  <table>
    <thead>
      <tr>
        <th>ID</th>
        <th>Lokasi</th>
        <th>V</th>
        <th>A</th>
        <th>Jam</th>
        <th>Daya (W)</th>
        <th>Status</th>
        <th>Pemeriksaan</th>
        <?php if ($adminMode): ?><th class="col-aksi">Aksi</th><?php endif; ?>
      </tr>
    </thead>
    <tbody>
      <?php foreach ($tampil as $p): ?>
      <tr>
        <td class="mono"><b><?= e($p['id']) ?></b></td>
        <td><?= e($p['lokasi']) ?></td>
        <td><?= e((string) $p['tegangan']) ?></td>
        <td><?= e((string) $p['arus']) ?></td>
        <td><?= e((string) $p['jam']) ?></td>
        <td><b><?= number_format($p['daya'], 2, '.', '') ?></b></td>
        <td>
          <span class="badge" style="color:<?= warnaStatus($p['status']) ?>; border-color:<?= warnaStatus($p['status']) ?>;">
            <?= e($p['status']) ?>
          </span>
        </td>
        <td><?= e(implode(', ', array_map(fn($k) => PERIKSA[$k], $p['periksa']))) ?></td>
        <?php if ($adminMode): ?>
        <td class="aksi-cell">
          <a href="edit.php?id=<?= urlencode($p['id']) ?>" class="btn-aksi btn-edit">Ubah</a>
          <form method="post" action="hapus.php" class="inline-form"
                onsubmit="return confirm('Yakin ingin menghapus data panel <?= e($p['id']) ?>?');">
            <?= inputCsrf() ?>
            <input type="hidden" name="id" value="<?= e($p['id']) ?>">
            <button type="submit" class="btn-aksi btn-hapus">Hapus</button>
          </form>
        </td>
        <?php endif; ?>
      </tr>
      <?php endforeach; ?>
      <?php if ($tampil === []): ?>
      <tr><td colspan="<?= $colSpan ?>" class="kosong">Tidak ada data yang cocok dengan filter.</td></tr>
      <?php endif; ?>
    </tbody>
  </table>
</div>
<?php kaki(); ?>

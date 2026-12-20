<?php
require __DIR__ . '/lib.php';
wajibAdmin();

$err = [];
$nilai = [
    'id'       => '',
    'lokasi'   => '',
    'tegangan' => '',
    'arus'     => '',
    'jam'      => '',
    'periksa'  => [],
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    cekCsrf();
    [$bersih, $err] = validasi($_POST, false);
    if (!$err) {
        try {
            simpanPanel($bersih);
            setFlash("Data panel {$bersih['id']} berhasil disimpan ke database.");
            redirect('index.php'); // pola Post/Redirect/Get
        } catch (PDOException $ex) {
            error_log('Gagal simpan panel: ' . $ex->getMessage());
            $err['umum'] = 'Data gagal disimpan. Pastikan ID belum dipakai.';
        }
    }
    foreach (['id', 'lokasi', 'tegangan', 'arus', 'jam'] as $k) {
        $nilai[$k] = teks($_POST, $k);
    }
    $nilai['periksa'] = $bersih['periksa'];
}

kepala('Tambah Data Panel', 'tambah');
$galat = fn(string $k) => isset($err[$k]) ? '<small class="err">' . e($err[$k]) . '</small>' : '';
?>
<?php if (isset($err['umum'])): ?><p class="alert gagal-box"><?= e($err['umum']) ?></p><?php endif; ?>

<form method="post" class="isian card-form" novalidate>
  <?= inputCsrf() ?>
  <label>ID panel
    <input type="text" name="id" placeholder="mis. PV13" value="<?= e($nilai['id']) ?>">
    <?= $galat('id') ?>
  </label>

  <label>Lokasi
    <select name="lokasi">
      <option value="">-- pilih --</option>
      <?php foreach (LOKASI as $l): ?>
      <option value="<?= e($l) ?>" <?= $l === $nilai['lokasi'] ? 'selected' : '' ?>><?= e($l) ?></option>
      <?php endforeach; ?>
    </select>
    <?= $galat('lokasi') ?>
  </label>

  <div class="form-row">
    <label>Tegangan (V)
      <input type="text" inputmode="decimal" name="tegangan" placeholder="0 - 60" value="<?= e($nilai['tegangan']) ?>">
      <?= $galat('tegangan') ?>
    </label>
    <label>Arus (A)
      <input type="text" inputmode="decimal" name="arus" placeholder="0 - 15" value="<?= e($nilai['arus']) ?>">
      <?= $galat('arus') ?>
    </label>
  </div>

  <label>Jam operasi (0 - 24)
    <input type="text" inputmode="numeric" name="jam" placeholder="mis. 10" value="<?= e($nilai['jam']) ?>">
    <?= $galat('jam') ?>
  </label>

  <fieldset>
    <legend>Hasil pemeriksaan</legend>
    <?php foreach (PERIKSA as $k => $teksLabel): ?>
    <label class="checkbox-line">
      <input type="checkbox" name="periksa[]" value="<?= e($k) ?>"
        <?= in_array($k, $nilai['periksa'], true) ? 'checked' : '' ?>>
      <span><?= e($teksLabel) ?></span>
    </label>
    <?php endforeach; ?>
    <?= $galat('periksa') ?>
  </fieldset>

  <div class="form-actions">
    <button type="submit" class="btn-primary">Simpan Data</button>
    <a href="index.php" class="btn-secondary">Batal</a>
  </div>
</form>
<?php kaki(); ?>

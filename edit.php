<?php
require __DIR__ . '/lib.php';
wajibAdmin();

$id = strtoupper($_SERVER['REQUEST_METHOD'] === 'POST' ? teks($_POST, 'id') : teks($_GET, 'id'));
if (!preg_match('/^PV\d{2}$/D', $id)) {
    setFlash('ID panel tidak valid.', 'gagal');
    redirect('index.php');
}

$panel = ambilPanelById($id);
if ($panel === null) {
    setFlash("Data panel {$id} tidak ditemukan.", 'gagal');
    redirect('index.php');
}

$err = [];
$nilai = [
    'id'       => $panel['id'],
    'lokasi'   => $panel['lokasi'],
    'tegangan' => (string) $panel['tegangan'],
    'arus'     => (string) $panel['arus'],
    'jam'      => (string) $panel['jam'],
    'periksa'  => $panel['periksa'],
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    cekCsrf();
    [$bersih, $err] = validasi($_POST, true, $id);
    if (!$err) {
        try {
            ubahPanel($id, $bersih);
            setFlash("Data panel {$id} berhasil diperbarui.");
            redirect('index.php'); // pola Post/Redirect/Get
        } catch (PDOException $ex) {
            error_log('Gagal ubah panel: ' . $ex->getMessage());
            $err['umum'] = 'Terjadi kesalahan saat memperbarui data.';
        }
    }
    foreach (['lokasi', 'tegangan', 'arus', 'jam'] as $k) {
        $nilai[$k] = teks($_POST, $k);
    }
    $nilai['periksa'] = $bersih['periksa'];
}

kepala('Ubah Data Panel ' . $id, 'index');
$galat = fn(string $k) => isset($err[$k]) ? '<small class="err">' . e($err[$k]) . '</small>' : '';
?>
<?php if (isset($err['umum'])): ?><p class="alert gagal-box"><?= e($err['umum']) ?></p><?php endif; ?>

<form method="post" class="isian card-form" novalidate>
  <?= inputCsrf() ?>
  <input type="hidden" name="id" value="<?= e($id) ?>">

  <label>ID panel (tidak dapat diubah)
    <input type="text" value="<?= e($id) ?>" disabled>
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
      <input type="text" inputmode="decimal" name="tegangan" value="<?= e($nilai['tegangan']) ?>">
      <?= $galat('tegangan') ?>
    </label>
    <label>Arus (A)
      <input type="text" inputmode="decimal" name="arus" value="<?= e($nilai['arus']) ?>">
      <?= $galat('arus') ?>
    </label>
  </div>

  <label>Jam operasi (0 - 24)
    <input type="text" inputmode="numeric" name="jam" value="<?= e($nilai['jam']) ?>">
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
    <button type="submit" class="btn-primary">Simpan Perubahan</button>
    <a href="index.php" class="btn-secondary">Batal</a>
  </div>
</form>
<?php kaki(); ?>

<?php
require __DIR__ . '/lib.php';

$err = '';
$isi = teks($_COOKIE, 'ambang');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    cekCsrf();
    $aksi = teks($_POST, 'aksi');

    if ($aksi === 'reset') {
        setcookie('ambang', '', [
            'expires'  => time() - 3600,
            'path'     => '/',
            'httponly' => true,
            'samesite' => 'Lax',
            'secure'   => isHttpsAktif(),
        ]);
        setFlash('Ambang daya bawaan dikembalikan ke 0 W.');
        redirect('index.php');
    }

    $isi = teks($_POST, 'ambang');
    $ambang = angka($isi, 0, 900);
    if ($ambang === false) {
        $err = 'Ambang berupa angka 0 s.d. 900';
    } else {
        setcookie('ambang', (string) $ambang, [
            'expires'  => time() + 30 * 24 * 3600, // 30 hari
            'path'     => '/',
            'httponly' => true,
            'samesite' => 'Lax',
            'secure'   => isHttpsAktif(),
        ]);
        setFlash("Ambang bawaan disimpan: {$ambang} W");
        redirect('index.php');
    }
}

kepala('Pengaturan Preferensi', 'pengaturan');
?>
<form method="post" class="isian card-form" novalidate>
  <?= inputCsrf() ?>
  <label>Ambang daya bawaan (W)
    <input type="text" inputmode="decimal" name="ambang" placeholder="0 - 900" value="<?= e($isi) ?>">
    <?php if ($err): ?><small class="err"><?= e($err) ?></small><?php endif; ?>
  </label>
  <p class="hint">Nilai ini disimpan di cookie peramban selama 30 hari sebagai nilai awal filter pada halaman utama.</p>
  <div class="form-actions">
    <button type="submit" name="aksi" value="simpan" class="btn-primary">Simpan</button>
    <button type="submit" name="aksi" value="reset" class="btn-secondary">Reset ke 0 W</button>
  </div>
</form>
<?php kaki(); ?>

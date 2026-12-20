<?php
require __DIR__ . '/lib.php';

if (sudahLogin()) {
    redirect('index.php');
}

$err = [];
$nilai = ['nama' => '', 'user' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    cekCsrf();
    $nama  = teks($_POST, 'nama');
    $user  = teks($_POST, 'user');
    $sandi = is_string($_POST['pass'] ?? null) ? $_POST['pass'] : '';
    $ulang = is_string($_POST['pass2'] ?? null) ? $_POST['pass2'] : '';

    if (panjang($nama) < 2 || panjang($nama) > 100) {
        $err['nama'] = 'Nama lengkap harus 2 s.d. 100 karakter';
    }
    if (!preg_match('/^[a-zA-Z0-9_]{4,30}$/D', $user)) {
        $err['user'] = 'Username 4-30 karakter (huruf, angka, atau _)';
    } elseif (cariUserByUsername($user) !== null) {
        $err['user'] = 'Username sudah terdaftar';
    }
    if (strlen($sandi) < 6) {
        $err['pass'] = 'Password minimal 6 karakter';
    }
    if ($sandi !== $ulang) {
        $err['pass2'] = 'Konfirmasi password tidak cocok';
    }

    if (!$err) {
        // Role selalu dikunci ke 'user' di sisi server (cegah privilege escalation)
        buatUser($user, $sandi, $nama, 'user');
        setFlash('Akun berhasil dibuat. Silakan login.');
        redirect('login.php');
    }

    $nilai['nama'] = $nama;
    $nilai['user'] = $user;
}

kepala('Daftar Akun Pengguna', 'register');
$galat = fn(string $k) => isset($err[$k]) ? '<small class="err">' . e($err[$k]) . '</small>' : '';
?>
<form method="post" class="isian card-form" novalidate>
  <?= inputCsrf() ?>
  <label>Nama lengkap
    <input type="text" name="nama" value="<?= e($nilai['nama']) ?>" autocomplete="name">
    <?= $galat('nama') ?>
  </label>
  <label>Username
    <input type="text" name="user" value="<?= e($nilai['user']) ?>" autocomplete="username">
    <?= $galat('user') ?>
  </label>
  <label>Password
    <input type="password" name="pass" autocomplete="new-password">
    <?= $galat('pass') ?>
  </label>
  <label>Ulangi password
    <input type="password" name="pass2" autocomplete="new-password">
    <?= $galat('pass2') ?>
  </label>
  <div class="form-actions">
    <button type="submit" class="btn-primary">Buat Akun</button>
    <a href="login.php" class="btn-secondary">Sudah Punya Akun</a>
  </div>
</form>
<?php kaki(); ?>

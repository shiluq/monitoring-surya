<?php
require __DIR__ . '/lib.php';

if (sudahLogin()) {
    redirect('index.php');
}

$pesan = '';
$user  = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    cekCsrf();
    $user  = teks($_POST, 'user');
    $sandi = is_string($_POST['pass'] ?? null) ? $_POST['pass'] : '';

    $akun = $user !== '' ? cariUserByUsername($user) : null;
    if ($akun && password_verify($sandi, (string) $akun['password_hash'])) {
        session_regenerate_id(true); // cegah session fixation
        $_SESSION['user'] = [
            'id'       => (int) $akun['id'],
            'username' => (string) $akun['username'],
            'nama'     => (string) $akun['nama_lengkap'],
            'role'     => (string) $akun['role'],
        ];
        unset($_SESSION['csrf']); // rotasi token CSRF setelah login
        setFlash('Selamat datang, ' . $akun['nama_lengkap'] . '.');
        redirect('index.php');
    }
    $pesan = 'Username atau password salah.';
}

$flash = ambilFlash();
kepala('Login', 'login');
?>
<?php if ($flash): ?>
  <p class="alert <?= $flash['tipe'] === 'gagal' ? 'gagal-box' : 'ok' ?>"><?= e($flash['pesan']) ?></p>
<?php endif; ?>
<?php if ($pesan): ?><p class="alert gagal-box"><?= e($pesan) ?></p><?php endif; ?>

<form method="post" class="isian card-form">
  <?= inputCsrf() ?>
  <label>Username
    <input type="text" name="user" value="<?= e($user) ?>" autocomplete="username" required>
  </label>
  <label>Password
    <input type="password" name="pass" autocomplete="current-password" required>
  </label>
  <div class="form-actions">
    <button type="submit" class="btn-primary">Masuk</button>
    <a href="register.php" class="btn-secondary">Daftar Akun Baru</a>
  </div>
</form>
<p class="hint">Belum punya akun pengguna biasa? Silakan daftar melalui menu <b>Daftar</b> (hak akses lihat &amp; filter).</p>
<?php kaki(); ?>

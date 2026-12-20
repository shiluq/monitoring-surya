<?php
// Fungsi bersama: session, CSRF, autentikasi/otorisasi, koneksi DB (CRUD), logika panel surya, validasi, layout
declare(strict_types=1);

require_once __DIR__ . '/db.php';

$isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
    || (($_SERVER['SERVER_PORT'] ?? '') === '443');

session_set_cookie_params([
    'path'     => '/',
    'httponly' => true,
    'samesite' => 'Lax',
    'secure'   => $isHttps,
]);

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

const LOKASI = [
    'Atap Gedung A',
    'Atap Gedung B',
    'Atap Gedung C',
    'Atap Lab Elektro',
    'Lapangan Parkir',
    'Pos Satpam',
];

const PERIKSA = [
    'bersih'   => 'Permukaan bersih',
    'kabel'    => 'Kabel aman',
    'inverter' => 'Inverter normal',
];

const STATUS = ['OPTIMAL', 'NORMAL', 'RENDAH', 'PERLU CEK'];

// ---------- Utilitas Keamanan & Sesi ----------
function e(string $s): string
{
    return htmlspecialchars($s, ENT_QUOTES, 'UTF-8');
}

function teks(array $sumber, string $kunci): string
{
    $v = $sumber[$kunci] ?? '';
    return is_string($v) ? trim($v) : '';
}

// Panjang string UTF-8; tetap jalan walau ekstensi mbstring dimatikan di hosting.
function panjang(string $s): int
{
    return function_exists('mb_strlen') ? mb_strlen($s, 'UTF-8') : (int) preg_match_all('/./su', $s);
}

function isHttpsAktif(): bool
{
    return (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (($_SERVER['SERVER_PORT'] ?? '') === '443');
}

function tokenCsrf(): string
{
    $_SESSION['csrf'] ??= bin2hex(random_bytes(16));
    return $_SESSION['csrf'];
}

function inputCsrf(): string
{
    return '<input type="hidden" name="csrf" value="' . e(tokenCsrf()) . '">';
}

function cekCsrf(): void
{
    if (!hash_equals(tokenCsrf(), teks($_POST, 'csrf'))) {
        http_response_code(403);
        exit('Permintaan ditolak: token CSRF tidak valid.');
    }
}

function sudahLogin(): bool
{
    return isset($_SESSION['user']) && is_array($_SESSION['user']);
}

function isAdmin(): bool
{
    return sudahLogin() && (($_SESSION['user']['role'] ?? '') === 'admin');
}

function wajibLogin(): void
{
    if (!sudahLogin()) {
        setFlash('Silakan login terlebih dahulu untuk mengakses halaman tersebut.', 'gagal');
        redirect('login.php');
    }
}

function wajibAdmin(): void
{
    wajibLogin();
    if (!isAdmin()) {
        http_response_code(403);
        setFlash('Akses ditolak: hanya akun admin yang dapat mengubah data panel.', 'gagal');
        redirect('index.php');
    }
}

function redirect(string $tujuan): never
{
    header('Location: ' . $tujuan);
    exit;
}

function setFlash(string $pesan, string $tipe = 'ok'): void
{
    $_SESSION['flash'] = ['pesan' => $pesan, 'tipe' => $tipe];
}

function ambilFlash(): ?array
{
    $flash = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    if (is_string($flash)) {
        return ['pesan' => $flash, 'tipe' => 'ok'];
    }
    return is_array($flash) ? $flash : null;
}

// ---------- Akses Basis Data: Panel Surya (CRUD dengan PDO) ----------
function ambilSemuaPanel(): array
{
    $sql = "SELECT p.id, p.lokasi, p.tegangan, p.arus, p.jam, p.updated_at,
                   GROUP_CONCAT(pp.item ORDER BY pp.item SEPARATOR ',') AS periksa_raw
            FROM panel_surya p
            LEFT JOIN panel_pemeriksaan pp ON pp.panel_id = p.id
            GROUP BY p.id, p.lokasi, p.tegangan, p.arus, p.jam, p.updated_at
            ORDER BY p.id ASC";
    $stmt = koneksiDb()->query($sql);
    $hasil = [];
    foreach ($stmt->fetchAll() as $row) {
        $items = $row['periksa_raw'] ? explode(',', $row['periksa_raw']) : [];
        $hasil[] = [
            'id'         => (string) $row['id'],
            'lokasi'     => (string) $row['lokasi'],
            'tegangan'   => (float) $row['tegangan'],
            'arus'       => (float) $row['arus'],
            'jam'        => (int) $row['jam'],
            'updated_at' => (string) $row['updated_at'],
            'periksa'    => array_values(array_intersect(array_keys(PERIKSA), $items)),
        ];
    }
    return $hasil;
}

function ambilPanelById(string $id): ?array
{
    $pdo = koneksiDb();
    $stmt = $pdo->prepare('SELECT id, lokasi, tegangan, arus, jam, updated_at FROM panel_surya WHERE id = ?');
    $stmt->execute([$id]);
    $row = $stmt->fetch();
    if (!$row) {
        return null;
    }

    $stmtPeriksa = $pdo->prepare('SELECT item FROM panel_pemeriksaan WHERE panel_id = ?');
    $stmtPeriksa->execute([$id]);
    $items = array_column($stmtPeriksa->fetchAll(), 'item');

    return [
        'id'         => (string) $row['id'],
        'lokasi'     => (string) $row['lokasi'],
        'tegangan'   => (float) $row['tegangan'],
        'arus'       => (float) $row['arus'],
        'jam'        => (int) $row['jam'],
        'updated_at' => (string) $row['updated_at'],
        'periksa'    => array_values(array_intersect(array_keys(PERIKSA), $items)),
    ];
}

function panelAda(string $id): bool
{
    $stmt = koneksiDb()->prepare('SELECT 1 FROM panel_surya WHERE id = ? LIMIT 1');
    $stmt->execute([$id]);
    return (bool) $stmt->fetchColumn();
}

function simpanPanel(array $data): void
{
    $pdo = koneksiDb();
    $pdo->beginTransaction();
    try {
        $stmt = $pdo->prepare(
            'INSERT INTO panel_surya (id, lokasi, tegangan, arus, jam) VALUES (?, ?, ?, ?, ?)'
        );
        $stmt->execute([
            $data['id'],
            $data['lokasi'],
            $data['tegangan'],
            $data['arus'],
            $data['jam'],
        ]);

        $stmtItem = $pdo->prepare(
            'INSERT INTO panel_pemeriksaan (panel_id, item) VALUES (?, ?)'
        );
        foreach ($data['periksa'] as $item) {
            $stmtItem->execute([$data['id'], $item]);
        }

        $pdo->commit();
    } catch (Throwable $ex) {
        $pdo->rollBack();
        throw $ex;
    }
}

function ubahPanel(string $id, array $data): bool
{
    $pdo = koneksiDb();
    $pdo->beginTransaction();
    try {
        $stmt = $pdo->prepare(
            'UPDATE panel_surya SET lokasi = ?, tegangan = ?, arus = ?, jam = ? WHERE id = ?'
        );
        $stmt->execute([
            $data['lokasi'],
            $data['tegangan'],
            $data['arus'],
            $data['jam'],
            $id,
        ]);

        $del = $pdo->prepare('DELETE FROM panel_pemeriksaan WHERE panel_id = ?');
        $del->execute([$id]);

        $ins = $pdo->prepare('INSERT INTO panel_pemeriksaan (panel_id, item) VALUES (?, ?)');
        foreach ($data['periksa'] as $item) {
            $ins->execute([$id, $item]);
        }

        $pdo->commit();
        return true;
    } catch (Throwable $ex) {
        $pdo->rollBack();
        throw $ex;
    }
}

function hapusPanel(string $id): bool
{
    $stmt = koneksiDb()->prepare('DELETE FROM panel_surya WHERE id = ?');
    $stmt->execute([$id]);
    return $stmt->rowCount() > 0;
}

// ---------- Akses Basis Data: Users ----------
function cariUserByUsername(string $username): ?array
{
    $stmt = koneksiDb()->prepare(
        'SELECT id, username, password_hash, nama_lengkap, role FROM users WHERE username = ? LIMIT 1'
    );
    $stmt->execute([$username]);
    $row = $stmt->fetch();
    return $row ?: null;
}

function buatUser(string $username, string $passwordPlain, string $namaLengkap, string $role = 'user'): void
{
    $hash = password_hash($passwordPlain, PASSWORD_DEFAULT);
    $stmt = koneksiDb()->prepare(
        'INSERT INTO users (username, password_hash, nama_lengkap, role) VALUES (?, ?, ?, ?)'
    );
    $stmt->execute([$username, $hash, $namaLengkap, $role]);
}

// ---------- Logika Inti Panel Surya (Pertemuan 10) ----------
function hitungDaya(float $tegangan, float $arus = 1.0): float
{
    return round($tegangan * $arus, 2);
}

function statusPanel(float $daya): string
{
    if ($daya >= 280) {
        return 'OPTIMAL';
    } elseif ($daya >= 200) {
        return 'NORMAL';
    } elseif ($daya >= 120) {
        return 'RENDAH';
    }
    return 'PERLU CEK';
}

function warnaStatus(string $status): string
{
    return match ($status) {
        'OPTIMAL'   => '#15803d',
        'NORMAL'    => '#1d4ed8',
        'RENDAH'    => '#b45309',
        'PERLU CEK' => '#b91c1c',
        default     => '#4b5563',
    };
}

function ringkasanDaya(array $daftarDaya): array
{
    $jumlah = count($daftarDaya);
    $total  = array_sum($daftarDaya);
    return [
        'jumlah' => $jumlah,
        'total'  => round($total, 2),
        'rata'   => $jumlah > 0 ? round($total / $jumlah, 2) : 0.0,
        'max'    => $jumlah > 0 ? round((float) max($daftarDaya), 2) : 0.0,
        'min'    => $jumlah > 0 ? round((float) min($daftarDaya), 2) : 0.0,
    ];
}

// ---------- Validasi Sisi Server ----------
function angka(string $s, float $min, float $maks): float|false
{
    if ($s === '') {
        return false;
    }
    return filter_var(str_replace(',', '.', $s), FILTER_VALIDATE_FLOAT, [
        'options' => ['min_range' => $min, 'max_range' => $maks],
    ]);
}

function validasi(array $in, bool $modeEdit = false, ?string $idLama = null): array
{
    $err = [];

    if ($modeEdit) {
        $id = $idLama ?? '';
    } else {
        $id = strtoupper(teks($in, 'id'));
        if (!preg_match('/^PV\d{2}$/D', $id)) {
            $err['id'] = 'Format ID: PV diikuti 2 angka, misalnya PV13';
        } elseif (panelAda($id)) {
            $err['id'] = 'ID sudah dipakai di database';
        }
    }

    $lokasi = teks($in, 'lokasi');
    if (!in_array($lokasi, LOKASI, true)) {
        $err['lokasi'] = 'Pilih lokasi dari daftar';
    }

    $tegangan = angka(teks($in, 'tegangan'), 0, 60);
    if ($tegangan === false) {
        $err['tegangan'] = 'Tegangan berupa angka 0 s.d. 60';
    }

    $arus = angka(teks($in, 'arus'), 0, 15);
    if ($arus === false) {
        $err['arus'] = 'Arus berupa angka 0 s.d. 15';
    }

    $jam = filter_var(teks($in, 'jam'), FILTER_VALIDATE_INT, [
        'options' => ['min_range' => 0, 'max_range' => 24],
    ]);
    if ($jam === false) {
        $err['jam'] = 'Jam operasi berupa bilangan bulat 0 s.d. 24';
    }

    $kirim = $in['periksa'] ?? [];
    $periksa = is_array($kirim)
        ? array_values(array_intersect(array_keys(PERIKSA), array_filter($kirim, 'is_string')))
        : [];
    if ($periksa === []) {
        $err['periksa'] = 'Centang minimal 1 hasil pemeriksaan';
    }

    return [compact('id', 'lokasi', 'tegangan', 'arus', 'jam', 'periksa'), $err];
}

// ---------- Kerangka Tampilan Responsif ----------
function kepala(string $judul, string $aktif = ''): void
{
    $navLink = function (string $href, string $label, string $key) use ($aktif): string {
        $cls = $aktif === $key ? ' class="aktif"' : '';
        return '<a href="' . e($href) . '"' . $cls . '>' . e($label) . '</a>';
    };

    echo '<!DOCTYPE html><html lang="id"><head><meta charset="utf-8">'
        . '<meta name="viewport" content="width=device-width,initial-scale=1">'
        . '<title>' . e($judul) . ' - Monitoring Surya</title>'
        . '<link rel="stylesheet" href="style.css"></head><body>'
        . '<header class="site-header"><div class="container header-inner">'
        . '<a class="brand" href="index.php"><span class="brand-dot" aria-hidden="true"></span>Monitoring Surya</a>'
        . '<nav class="nav-links" aria-label="Menu utama">'
        . $navLink('index.php', 'Data Panel', 'index');

    if (isAdmin()) {
        echo $navLink('tambah.php', 'Tambah Data', 'tambah');
    }

    echo $navLink('pengaturan.php', 'Pengaturan', 'pengaturan');

    if (sudahLogin()) {
        $u = $_SESSION['user'];
        echo '<form method="post" action="logout.php" class="nav-logout">'
            . inputCsrf()
            . '<span class="user-badge">' . e($u['username']) . ' (' . e($u['role']) . ')</span>'
            . '<button type="submit" class="btn-outline">Logout</button></form>';
    } else {
        echo $navLink('register.php', 'Daftar', 'register')
            . $navLink('login.php', 'Login', 'login');
    }

    echo '</nav></div></header>'
        . '<main class="container"><h1>' . e($judul) . '</h1>';
}

function kaki(): void
{
    echo '</main>'
        . '<footer class="site-footer"><div class="container">'
        . 'Monitoring Panel Surya &middot; Pemrograman Web &middot; S1 Teknik Elektro Universitas Tidar'
        . '</div></footer></body></html>';
}

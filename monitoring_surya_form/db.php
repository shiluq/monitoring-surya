<?php
// Koneksi database PDO (singleton) dengan prepared statements dan error handling aman.
declare(strict_types=1);

function koneksiDb(): PDO
{
    static $pdo = null;
    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $cfgFile = __DIR__ . '/config.php';
    $example = __DIR__ . '/config.example.php';
    $cfg = file_exists($cfgFile) ? require $cfgFile : require $example;

    $dsn = sprintf(
        'mysql:host=%s;port=%s;dbname=%s;charset=%s',
        $cfg['db_host'],
        $cfg['db_port'],
        $cfg['db_name'],
        $cfg['db_charset'] ?? 'utf8mb4'
    );

    try {
        $pdo = new PDO($dsn, (string) $cfg['db_user'], (string) $cfg['db_pass'], [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]);
    } catch (PDOException $ex) {
        error_log('Koneksi database gagal: ' . $ex->getMessage());
        http_response_code(500);
        exit(
            '<!DOCTYPE html><html lang="id"><head><meta charset="utf-8">'
            . '<meta name="viewport" content="width=device-width,initial-scale=1">'
            . '<title>Koneksi Database Gagal</title>'
            . '<link rel="stylesheet" href="style.css"></head><body>'
            . '<main class="container"><div class="panel-error">'
            . '<h1>Koneksi Database Gagal</h1>'
            . '<p>Pastikan layanan <b>MySQL</b> sudah berjalan di XAMPP, '
            . 'berkas <code>database/schema.sql</code> sudah diimpor ke phpMyAdmin, '
            . 'dan konfigurasi di <code>config.php</code> sudah benar '
            . '(salin dari <code>config.example.php</code>).</p>'
            . '</div></main></body></html>'
        );
    }

    return $pdo;
}

<?php
// Contoh konfigurasi database (AMAN untuk di-commit ke GitHub).
// Salin berkas ini menjadi `config.php` lalu isi kredensial sesuai server/hosting.
// Pada layanan cloud (Railway/Render/dll.), variabel lingkungan otomatis dibaca.
declare(strict_types=1);

return [
    // Default di bawah cocok untuk XAMPP lokal (user root, password kosong).
    'db_host'    => getenv('DB_HOST') ?: 'localhost',
    'db_port'    => getenv('DB_PORT') ?: '3306',
    'db_name'    => getenv('DB_NAME') ?: 'monitoring_surya',
    'db_user'    => getenv('DB_USER') ?: 'root',
    'db_pass'    => getenv('DB_PASS') !== false ? getenv('DB_PASS') : '',
    'db_charset' => 'utf8mb4',
];

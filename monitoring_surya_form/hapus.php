<?php
require __DIR__ . '/lib.php';
wajibAdmin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('index.php');
}

cekCsrf();

$id = strtoupper(teks($_POST, 'id'));
if (!preg_match('/^PV\d{2}$/D', $id)) {
    setFlash('ID panel tidak valid.', 'gagal');
    redirect('index.php');
}

if (hapusPanel($id)) {
    setFlash("Data panel {$id} berhasil dihapus.");
} else {
    setFlash("Data panel {$id} tidak ditemukan atau sudah terhapus.", 'gagal');
}

redirect('index.php');

<?php
/**
 * Pemrograman Web - Pertemuan 10
 * Modul Logika: Monitoring Panel Surya
 * S1 Teknik Elektro - Universitas Tidar
 *
 * Fitur: menampilkan data monitoring panel surya (tegangan, arus, daya)
 * beserta status tiap panel dan ringkasan daya total / rata-rata efisiensi.
 *
 * Uji dengan URL:
 *   monitoring_surya.php
 *   monitoring_surya.php?ambang=250&lokasi=Atap
 *   monitoring_surya.php?ambang=180&lokasi=Gedung
 */
declare(strict_types=1);

// ============================================================
// 1) DATA: array multidimensi asosiatif (>= 10 baris)
// ============================================================
$panel = [
    ["id" => "PV01", "lokasi" => "Atap Gedung A",   "tegangan" => 36.2, "arus" => 7.8, "jam" => 10],
    ["id" => "PV02", "lokasi" => "Atap Gedung A",   "tegangan" => 35.8, "arus" => 7.5, "jam" => 10],
    ["id" => "PV03", "lokasi" => "Atap Gedung B",   "tegangan" => 34.1, "arus" => 6.9, "jam" => 9],
    ["id" => "PV04", "lokasi" => "Atap Gedung B",   "tegangan" => 33.5, "arus" => 6.2, "jam" => 9],
    ["id" => "PV05", "lokasi" => "Lapangan Parkir", "tegangan" => 37.0, "arus" => 8.1, "jam" => 11],
    ["id" => "PV06", "lokasi" => "Lapangan Parkir", "tegangan" => 36.5, "arus" => 7.9, "jam" => 11],
    ["id" => "PV07", "lokasi" => "Atap Lab Elektro","tegangan" => 32.0, "arus" => 5.4, "jam" => 8],
    ["id" => "PV08", "lokasi" => "Atap Lab Elektro","tegangan" => 30.2, "arus" => 4.8, "jam" => 8],
    ["id" => "PV09", "lokasi" => "Atap Gedung C",   "tegangan" => 35.0, "arus" => 7.1, "jam" => 10],
    ["id" => "PV10", "lokasi" => "Atap Gedung C",   "tegangan" => 28.4, "arus" => 3.9, "jam" => 7],
    ["id" => "PV11", "lokasi" => "Pos Satpam",      "tegangan" => 34.8, "arus" => 6.7, "jam" => 9],
    ["id" => "PV12", "lokasi" => "Pos Satpam",      "tegangan" => 36.9, "arus" => 7.6, "jam" => 10],
];

// ============================================================
// 2) FUNGSI: minimal 3 fungsi bertipe
// ============================================================

// Fungsi 1 - hitung daya (W) = V x I, memakai nilai DEFAULT pada arus
function hitungDaya(float $tegangan, float $arus = 1.0): float
{
    return round($tegangan * $arus, 2);
}

// Fungsi 2 - menentukan status panel, memakai PERCABANGAN if/elseif
function statusPanel(float $daya): string
{
    if ($daya >= 280) {
        return "OPTIMAL";
    } elseif ($daya >= 200) {
        return "NORMAL";
    } elseif ($daya >= 120) {
        return "RENDAH";
    } else {
        return "PERLU CEK";
    }
}

// Fungsi 3 - mengembalikan ARRAY ringkasan (total & rata-rata)
function ringkasanDaya(array $daftarDaya): array
{
    $jumlah = count($daftarDaya);
    $total  = array_sum($daftarDaya);          // fungsi bawaan array (1)
    $rata   = $jumlah > 0 ? $total / $jumlah : 0;
    return [
        "jumlah" => $jumlah,
        "total"  => round($total, 2),
        "rata"   => round($rata, 2),
        "max"    => $jumlah > 0 ? max($daftarDaya) : 0,
        "min"    => $jumlah > 0 ? min($daftarDaya) : 0,
    ];
}

// Fungsi 4 - warna badge pakai MATCH (PHP 8)
function warnaStatus(string $status): string
{
    return match ($status) {
        "OPTIMAL"   => "#16a34a",
        "NORMAL"    => "#2563eb",
        "RENDAH"    => "#d97706",
        "PERLU CEK" => "#dc2626",
        default     => "#6b7280",
    };
}

// ============================================================
// 3) INPUT $_GET dengan ?? dan htmlspecialchars()
// ============================================================
$ambang = (float) ($_GET['ambang']  ?? 200);                         // ambang daya minimal (W)
$cari   = htmlspecialchars((string) ($_GET['lokasi'] ?? ''),
                           ENT_QUOTES, 'UTF-8');                     // filter lokasi (opsional)

// ============================================================
// 4) PROSES: for/while + fungsi bawaan array (array_filter, array_column)
// ============================================================

// FOR: tambahkan kolom "daya" ke tiap baris
for ($i = 0; $i < count($panel); $i++) {
    $panel[$i]['daya']   = hitungDaya($panel[$i]['tegangan'], $panel[$i]['arus']);
    $panel[$i]['status'] = statusPanel($panel[$i]['daya']);
}

// array_filter (fungsi bawaan array 2) - saring berdasarkan lokasi + ambang
$terfilter = array_filter($panel, function ($row) use ($cari, $ambang) {
    $cocokLokasi = $cari === '' ? true : stripos($row['lokasi'], $cari) !== false;
    return $cocokLokasi && $row['daya'] >= $ambang;
});

// array_column (fungsi bawaan array 3) - ambil kolom daya untuk ringkasan
$semuaDaya = array_column($panel, 'daya');
$ringkas   = ringkasanDaya($semuaDaya);

// WHILE: hitung panel OPTIMAL
$jumlahOptimal = 0;
$iter = 0;
while ($iter < count($panel)) {
    if ($panel[$iter]['status'] === "OPTIMAL") {
        $jumlahOptimal++;
    }
    $iter++;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<title>Monitoring Panel Surya - Pertemuan 10</title>
<style>
    body { font-family: Arial, sans-serif; margin: 24px; color:#111827; }
    h1 { margin-bottom: 4px; }
    .meta { color:#6b7280; margin-bottom: 18px; font-size: 14px; }
    form { background:#f3f4f6; padding:12px 16px; border-radius:8px; margin-bottom:16px; }
    form input { padding:6px 8px; border:1px solid #d1d5db; border-radius:6px; }
    form button { padding:6px 14px; background:#2563eb; color:#fff; border:0; border-radius:6px; cursor:pointer; }
    table { border-collapse: collapse; width: 100%; margin-top: 10px; }
    th, td { border: 1px solid #e5e7eb; padding: 8px 10px; text-align: left; font-size: 14px; }
    th { background:#1e293b; color:#fff; }
    tr:nth-child(even) td { background:#f9fafb; }
    .badge { padding:3px 10px; border-radius:999px; color:#fff; font-size:12px; font-weight:600; }
    .ringkas { display:flex; gap:12px; flex-wrap:wrap; margin-top:18px; }
    .card { flex:1; min-width:150px; background:#f3f4f6; padding:12px 14px; border-radius:8px; }
    .card b { font-size:20px; display:block; color:#1e293b; }
</style>
</head>
<body>

<h1>Monitoring Panel Surya</h1>
<p class="meta">Pemrograman Web - Pertemuan 10 - Modul Logika PHP</p>

<form method="get">
    <label>Ambang daya (W):
        <input type="number" step="1" name="ambang" value="<?= htmlspecialchars((string)$ambang) ?>">
    </label>
    &nbsp;
    <label>Lokasi mengandung:
        <input type="text" name="lokasi" value="<?= $cari ?>" placeholder="mis. Atap">
    </label>
    &nbsp;
    <button type="submit">Terapkan</button>
</form>

<p>Menampilkan panel dengan daya &ge; <b><?= htmlspecialchars((string)$ambang) ?> W</b>
   <?php if ($cari !== ''): ?> di lokasi mengandung "<b><?= $cari ?></b>"<?php endif; ?>.
</p>

<table>
    <thead>
        <tr>
            <th>ID</th><th>Lokasi</th><th>Tegangan (V)</th>
            <th>Arus (A)</th><th>Jam Operasi</th><th>Daya (W)</th><th>Status</th>
        </tr>
    </thead>
    <tbody>
    <?php if (count($terfilter) === 0): ?>
        <tr><td colspan="7" style="text-align:center; color:#6b7280;">Tidak ada panel yang memenuhi filter.</td></tr>
    <?php else: ?>
        <?php foreach ($terfilter as $p): ?>
        <tr>
            <td><?= htmlspecialchars($p['id']) ?></td>
            <td><?= htmlspecialchars($p['lokasi']) ?></td>
            <td><?= $p['tegangan'] ?></td>
            <td><?= $p['arus'] ?></td>
            <td><?= $p['jam'] ?></td>
            <td><?= $p['daya'] ?></td>
            <td>
                <span class="badge" style="background: <?= warnaStatus($p['status']) ?>">
                    <?= $p['status'] ?>
                </span>
            </td>
        </tr>
        <?php endforeach; ?>
    <?php endif; ?>
    </tbody>
</table>

<div class="ringkas">
    <div class="card">Jumlah panel<b><?= $ringkas['jumlah'] ?></b></div>
    <div class="card">Total daya (W)<b><?= $ringkas['total'] ?></b></div>
    <div class="card">Rata-rata (W)<b><?= $ringkas['rata'] ?></b></div>
    <div class="card">Daya tertinggi<b><?= $ringkas['max'] ?></b></div>
    <div class="card">Daya terendah<b><?= $ringkas['min'] ?></b></div>
    <div class="card">Panel OPTIMAL<b><?= $jumlahOptimal ?></b></div>
</div>

</body>
</html>

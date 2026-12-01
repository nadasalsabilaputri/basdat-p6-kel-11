<?php
// ============================================================
// index.php - Dashboard (ringkasan penempatan + penjualan)
// ============================================================
require __DIR__ . '/layout.php';

$totalAktif  = (int)val("SELECT COUNT(DISTINCT id_karyawan) FROM penempatan WHERE tanggal_selesai IS NULL");
$totalCabang = (int)val("SELECT COUNT(*) FROM cabang");

$perCabang = rows(
    "SELECT c.nama_cabang, COUNT(DISTINCT p.id_karyawan) AS n
     FROM cabang c
     LEFT JOIN penempatan p ON p.id_cabang = c.id_cabang AND p.tanggal_selesai IS NULL
     GROUP BY c.id_cabang, c.nama_cabang
     ORDER BY c.id_cabang"
);
$pendapatan = rows(
    "SELECT c.nama_cabang, COALESCE(SUM(p.total_bayar), 0) AS total
     FROM cabang c LEFT JOIN pesanan p ON p.id_cabang = c.id_cabang
     GROUP BY c.id_cabang, c.nama_cabang
     ORDER BY total DESC, c.nama_cabang"
);
$terbaru = rows(
    "SELECT k.nama, c.nama_cabang, p.tanggal_mulai, p.tanggal_selesai
     FROM penempatan p
     JOIN karyawan k ON k.id_karyawan = p.id_karyawan
     JOIN cabang c   ON c.id_cabang = p.id_cabang
     ORDER BY p.tanggal_mulai DESC, p.id_penempatan DESC
     LIMIT 5"
);
$pusat = rows(
    "SELECT nama, jabatan FROM karyawan WHERE jabatan = ANY($1::text[]) ORDER BY id_karyawan",
    [pg_array(JABATAN_PUSAT)]
);

// gradasi donat (conic-gradient) dari jumlah karyawan aktif per cabang
$warna = ['#7b4a2a', '#c8553d', '#e0a030', '#6b8e5a', '#b08968', '#4f7c8a', '#8a5a8f'];
$sumN = array_sum(array_column($perCabang, 'n'));
if ($sumN > 0) {
    $seg = [];
    $acc = 0;
    $last = count($perCabang) - 1;
    foreach ($perCabang as $i => $r) {
        $start = $acc;
        $acc  += $r['n'] / $sumN * 360;
        $end   = ($i === $last) ? 360 : $acc;
        $seg[] = $warna[$i % count($warna)] . ' ' . round($start, 2) . 'deg ' . round($end, 2) . 'deg';
    }
    $grad = 'conic-gradient(' . implode(',', $seg) . ')';
} else {
    $grad = '#eee2d0';
}
$maxP = 0;
foreach ($pendapatan as $r) { if ((float)$r['total'] > $maxP) $maxP = (float)$r['total']; }

page_start('Dashboard', 'index.php');
?>

<div class="top">
    <h1>Dashboard</h1>
    <span class="chip">Manajer Area &middot; <?= e(tgl(date('Y-m-d'))) ?></span>
</div>

<div class="r1">
    <div class="card ban">
        <h2>Halo, Manajer Area!</h2>
        <p>Pantau penempatan karyawan di <?= e($totalCabang) ?> cabang Warkop HS Bogor: siapa bertugas di mana, sejak kapan, dan riwayat perpindahannya.</p>
    </div>
    <div class="stats">
        <div class="card stat s1"><span>Karyawan aktif di cabang</span><b><?= e($totalAktif) ?></b></div>
        <div class="card stat s2"><span>Cabang aktif</span><b><?= e($totalCabang) ?></b></div>
    </div>
</div>

<div class="r2">
    <div class="card">
        <h3>Karyawan Aktif per Cabang</h3>
        <div class="donut">
            <div class="ring" style="background:<?= e($grad) ?>"><span><?= e($totalAktif) ?></span></div>
            <div class="lg">
                <?php foreach ($perCabang as $i => $r): ?>
                    <div><b style="background:<?= e($warna[$i % count($warna)]) ?>"></b><?= e($r['nama_cabang']) ?> (<?= e($r['n']) ?>)</div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
    <div class="card">
        <h3>Pendapatan per Cabang (Rp ribu)</h3>
        <div class="bars">
            <?php foreach ($pendapatan as $r):
                $t = (float)$r['total'];
                $h = $maxP > 0 ? max(4, (int)round($t / $maxP * 110)) : 4; ?>
                <div class="bar"><?= e(number_format($t / 1000, 0, ',', '.')) ?><div style="height:<?= $h ?>px"></div><?= e($r['nama_cabang']) ?></div>
            <?php endforeach; ?>
        </div>
    </div>
</div>

<div class="r3">
    <div class="card">
        <h3>Riwayat Penempatan Terbaru</h3>
        <table>
            <tr><th>Karyawan</th><th>Cabang</th><th>Periode</th><th>Status</th></tr>
            <?php foreach ($terbaru as $r): ?>
            <tr>
                <td><?= e($r['nama']) ?></td>
                <td><?= e($r['nama_cabang']) ?></td>
                <td><?= e(tgl($r['tanggal_mulai'])) ?> - <?= $r['tanggal_selesai'] === null ? 'sekarang' : e(tgl($r['tanggal_selesai'])) ?></td>
                <td><?= pill_status($r['tanggal_selesai']) ?></td>
            </tr>
            <?php endforeach; ?>
            <?php if (!$terbaru): ?><tr><td colspan="4">Belum ada data penempatan.</td></tr><?php endif; ?>
        </table>
    </div>
    <div class="card">
        <h3>Karyawan Pusat (tanpa penempatan cabang)</h3>
        <?php foreach ($pusat as $r): ?>
            <div class="li"><span><?= e($r['nama']) ?></span><small><?= e($r['jabatan']) ?></small></div>
        <?php endforeach; ?>
        <?php if (!$pusat): ?><p class="muted">Tidak ada data.</p><?php endif; ?>
    </div>
</div>

<?php page_end();

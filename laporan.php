<?php
// ============================================================
// laporan.php - Laporan Penjualan (baca-saja)
//   1) Rekap transaksi & pendapatan per cabang (objective Fase 3 #1)
//   2) Menu terlaris per cabang
// Filter: rentang tanggal dan cabang
// ============================================================
require __DIR__ . '/layout.php';

$errors = [];
$dari   = trim($_GET['dari'] ?? '');
$sampai = trim($_GET['sampai'] ?? '');
$fc     = $_GET['cabang'] ?? '';

if ($dari !== '' && !valid_date($dari))     { $errors[] = 'Tanggal "dari" tidak valid.'; $dari = ''; }
if ($sampai !== '' && !valid_date($sampai)) { $errors[] = 'Tanggal "sampai" tidak valid.'; $sampai = ''; }
if ($dari !== '' && $sampai !== '' && $sampai < $dari) {
    $errors[] = 'Tanggal "sampai" tidak boleh lebih awal dari tanggal "dari".';
    $sampai = '';
}
$pd = ($dari === '') ? null : $dari;
$ps = ($sampai === '') ? null : $sampai;
$pc = is_id($fc) ? $fc : null;

$cabangList = rows("SELECT id_cabang, nama_cabang FROM cabang ORDER BY nama_cabang");

$rekap = rows(
    "SELECT c.nama_cabang, c.tipe,
            COUNT(p.id_pesanan) AS jumlah_transaksi,
            COALESCE(SUM(p.total_bayar), 0) AS total_pendapatan,
            COALESCE(AVG(p.total_bayar), 0) AS rata_rata
     FROM cabang c
     LEFT JOIN pesanan p ON p.id_cabang = c.id_cabang
          AND ($1::date IS NULL OR p.waktu_pesan >= $1::date)
          AND ($2::date IS NULL OR p.waktu_pesan < $2::date + 1)
     WHERE ($3::int IS NULL OR c.id_cabang = $3::int)
     GROUP BY c.id_cabang, c.nama_cabang, c.tipe
     ORDER BY total_pendapatan DESC, c.nama_cabang",
    [$pd, $ps, $pc]
);

$terlaris = rows(
    "SELECT * FROM (
        SELECT c.nama_cabang, m.nama_menu, SUM(d.jumlah) AS total_qty,
               ROW_NUMBER() OVER (PARTITION BY c.id_cabang ORDER BY SUM(d.jumlah) DESC, m.nama_menu) AS rn
        FROM detail_pesanan d
        JOIN pesanan p ON p.id_pesanan = d.id_pesanan
        JOIN cabang c  ON c.id_cabang = p.id_cabang
        JOIN menu m    ON m.id_menu = d.id_menu
        WHERE ($1::date IS NULL OR p.waktu_pesan >= $1::date)
          AND ($2::date IS NULL OR p.waktu_pesan < $2::date + 1)
          AND ($3::int IS NULL OR c.id_cabang = $3::int)
        GROUP BY c.id_cabang, c.nama_cabang, m.id_menu, m.nama_menu
     ) t
     WHERE rn <= 3
     ORDER BY nama_cabang, rn",
    [$pd, $ps, $pc]
);

$sumTrans = array_sum(array_column($rekap, 'jumlah_transaksi'));
$sumPend  = array_sum(array_column($rekap, 'total_pendapatan'));

page_start('Laporan Penjualan', 'laporan.php');
show_errors($errors);
?>

<div class="top"><h1>Laporan Penjualan</h1></div>

<form method="GET" class="card tool">
    <label>Dari tanggal
        <input type="date" name="dari" value="<?= e($dari) ?>">
    </label>
    <label>Sampai tanggal
        <input type="date" name="sampai" value="<?= e($sampai) ?>">
    </label>
    <label>Cabang
        <select name="cabang">
            <option value="">Semua cabang</option>
            <?php foreach ($cabangList as $c): ?>
                <option value="<?= e($c['id_cabang']) ?>" <?= (string)$fc === (string)$c['id_cabang'] ? 'selected' : '' ?>><?= e($c['nama_cabang']) ?></option>
            <?php endforeach; ?>
        </select>
    </label>
    <button class="btn" type="submit">Terapkan</button>
    <a class="btn btn-gray" href="laporan.php">Reset</a>
</form>

<div class="card">
    <h3>Rekap Transaksi dan Pendapatan per Cabang</h3>
    <table>
        <tr><th>Cabang</th><th>Tipe</th><th>Jumlah transaksi</th><th>Total pendapatan</th><th>Rata-rata per transaksi</th></tr>
        <?php foreach ($rekap as $r): ?>
        <tr>
            <td><?= e($r['nama_cabang']) ?></td>
            <td><span class="pill end"><?= e($r['tipe']) ?></span></td>
            <td><?= e($r['jumlah_transaksi']) ?></td>
            <td><?= rupiah($r['total_pendapatan']) ?></td>
            <td><?= rupiah($r['rata_rata']) ?></td>
        </tr>
        <?php endforeach; ?>
        <?php if (!$rekap): ?><tr><td colspan="5">Tidak ada data.</td></tr><?php endif; ?>
        <tr class="total"><td colspan="2">TOTAL</td><td><?= e($sumTrans) ?></td><td colspan="2"><?= rupiah($sumPend) ?></td></tr>
    </table>
</div>

<div class="card">
    <h3>Menu Terlaris per Cabang (3 teratas)</h3>
    <table>
        <tr><th>Cabang</th><th>Peringkat</th><th>Menu</th><th>Jumlah terjual</th></tr>
        <?php foreach ($terlaris as $r): ?>
        <tr>
            <td><?= e($r['nama_cabang']) ?></td>
            <td><?= e($r['rn']) ?></td>
            <td><?= e($r['nama_menu']) ?></td>
            <td><?= e($r['total_qty']) ?></td>
        </tr>
        <?php endforeach; ?>
        <?php if (!$terlaris): ?><tr><td colspan="4">Tidak ada data penjualan pada filter ini.</td></tr><?php endif; ?>
    </table>
</div>

<?php page_end();

<?php
// ============================================================
// pengadaan.php - Pengadaan Bahan Baku (catat, rekap, riwayat)
// Mode (?mode=): list | form
// Aksi POST: simpan | hapus
// ============================================================
require __DIR__ . '/layout.php';

$errors = [];
$old    = [];
$mode   = $_GET['mode'] ?? 'list';
$aksi   = ($_SERVER['REQUEST_METHOD'] === 'POST') ? ($_POST['aksi'] ?? '') : '';

if ($aksi !== '') {
    try {

        // ---- CREATE / UPDATE ----
        if ($aksi === 'simpan') {
            $id     = $_POST['id'] ?? '';
            $isEdit = is_id($id);
            $idb    = $_POST['id_bahan'] ?? '';
            $ids    = $_POST['id_supplier'] ?? '';
            $idc    = $_POST['id_cabang'] ?? '';
            $tgl    = trim($_POST['tanggal_pengadaan'] ?? '');
            $sumber = $_POST['sumber'] ?? '';
            $jumlah = trim($_POST['jumlah'] ?? '');

            if (!is_id($idb) || !row("SELECT 1 FROM bahan_baku WHERE id_bahan = $1", [$idb]))     $errors[] = 'Pilih bahan baku.';
            if (!is_id($ids) || !row("SELECT 1 FROM supplier WHERE id_supplier = $1", [$ids]))    $errors[] = 'Pilih supplier.';
            if (!is_id($idc) || !row("SELECT 1 FROM cabang WHERE id_cabang = $1", [$idc]))        $errors[] = 'Pilih cabang penerima.';
            if (!valid_date($tgl))                                                                $errors[] = 'Tanggal pengadaan tidak valid.';
            if (!in_array($sumber, ['Terpusat', 'Mandiri'], true))                                $errors[] = 'Pilih sumber pengadaan.';
            if (!is_numeric($jumlah) || (float)$jumlah <= 0)                                      $errors[] = 'Jumlah harus lebih dari 0.';

            if (!$errors) {
                $p = [$idb, $ids, $idc, $tgl, $sumber, $jumlah];
                if ($isEdit) {
                    $p[] = $id;
                    q("UPDATE pengadaan SET id_bahan = $1, id_supplier = $2, id_cabang = $3, tanggal_pengadaan = $4, sumber = $5, jumlah = $6 WHERE id_pengadaan = $7", $p);
                    flash_set('ok', 'Data pengadaan berhasil diperbarui.');
                } else {
                    q("INSERT INTO pengadaan (id_bahan, id_supplier, id_cabang, tanggal_pengadaan, sumber, jumlah) VALUES ($1, $2, $3, $4, $5, $6)", $p);
                    flash_set('ok', 'Pengadaan berhasil dicatat.');
                }
                redirect('pengadaan.php');
            }
            $mode = 'form';
            $old  = $_POST;
        }

        // ---- DELETE ----
        elseif ($aksi === 'hapus') {
            if (is_id($_POST['id'] ?? '')) {
                q("DELETE FROM pengadaan WHERE id_pengadaan = $1", [$_POST['id']]);
                flash_set('ok', 'Data pengadaan berhasil dihapus.');
            }
            redirect('pengadaan.php');
        }

    } catch (Throwable $ex) {
        $errors[] = err_db($ex->getMessage());
        $old  = $_POST;
        $mode = 'form';
    }
}

// ============================================================
// AMBIL DATA
// ============================================================
$cabangList = rows("SELECT id_cabang, nama_cabang FROM cabang ORDER BY nama_cabang");

if ($mode === 'form') {
    $fid    = $_GET['id'] ?? $_POST['id'] ?? '';
    $isEdit = is_id($fid);
    $f = ['id_bahan' => '', 'id_supplier' => '', 'id_cabang' => '', 'tanggal_pengadaan' => date('Y-m-d'), 'sumber' => '', 'jumlah' => ''];
    if ($isEdit) {
        $d = row("SELECT * FROM pengadaan WHERE id_pengadaan = $1", [$fid]);
        if (!$d) { flash_set('err', 'Data pengadaan tidak ditemukan.'); redirect('pengadaan.php'); }
        $f = [
            'id_bahan' => $d['id_bahan'], 'id_supplier' => $d['id_supplier'], 'id_cabang' => $d['id_cabang'],
            'tanggal_pengadaan' => $d['tanggal_pengadaan'], 'sumber' => $d['sumber'], 'jumlah' => $d['jumlah'],
        ];
    }
    foreach ($old as $k => $v) {
        if (array_key_exists($k, $f)) $f[$k] = $v;
    }
    $bahanList    = rows("SELECT id_bahan, nama_bahan, kategori, satuan FROM bahan_baku ORDER BY nama_bahan");
    $supplierList = rows("SELECT id_supplier, nama_supplier FROM supplier ORDER BY nama_supplier");
} else {
    $mode = 'list';
    $fc = $_GET['cabang'] ?? '';
    $fk = $_GET['kategori'] ?? '';
    $fs = $_GET['sumber'] ?? '';
    $where = [];
    $params = [];
    if (is_id($fc))                                   { $params[] = $fc; $where[] = 'pg.id_cabang = $' . count($params); }
    if (in_array($fk, ['Kering', 'Segar'], true))     { $params[] = $fk; $where[] = 'bb.kategori = $' . count($params); }
    if (in_array($fs, ['Terpusat', 'Mandiri'], true)) { $params[] = $fs; $where[] = 'pg.sumber = $' . count($params); }
    $w = $where ? ' WHERE ' . implode(' AND ', $where) : '';

    $rekap = rows(
        "SELECT bb.nama_bahan, bb.kategori, bb.satuan,
                COUNT(pg.id_pengadaan) AS frekuensi, SUM(pg.jumlah) AS total
         FROM pengadaan pg JOIN bahan_baku bb ON bb.id_bahan = pg.id_bahan" . $w .
        " GROUP BY bb.id_bahan, bb.nama_bahan, bb.kategori, bb.satuan
         ORDER BY total DESC, frekuensi DESC", $params);

    $riwayat = rows(
        "SELECT pg.id_pengadaan, pg.tanggal_pengadaan, pg.sumber, pg.jumlah,
                bb.nama_bahan, bb.satuan, s.nama_supplier, c.nama_cabang
         FROM pengadaan pg
         JOIN bahan_baku bb ON bb.id_bahan = pg.id_bahan
         JOIN supplier s    ON s.id_supplier = pg.id_supplier
         JOIN cabang c      ON c.id_cabang = pg.id_cabang" . $w .
        " ORDER BY pg.tanggal_pengadaan DESC, pg.id_pengadaan DESC", $params);
}

// ============================================================
// TAMPILAN
// ============================================================
page_start('Pengadaan Bahan', 'pengadaan.php');
show_errors($errors);
?>

<?php if ($mode === 'list'): ?>

<div class="top"><h1>Pengadaan Bahan Baku</h1></div>

<form method="GET" class="card tool">
    <label>Cabang
        <select name="cabang">
            <option value="">Semua cabang</option>
            <?php foreach ($cabangList as $c): ?>
                <option value="<?= e($c['id_cabang']) ?>" <?= (string)$fc === (string)$c['id_cabang'] ? 'selected' : '' ?>><?= e($c['nama_cabang']) ?></option>
            <?php endforeach; ?>
        </select>
    </label>
    <label>Kategori
        <select name="kategori">
            <option value="">Semua</option>
            <option value="Kering" <?= $fk === 'Kering' ? 'selected' : '' ?>>Kering</option>
            <option value="Segar" <?= $fk === 'Segar' ? 'selected' : '' ?>>Segar</option>
        </select>
    </label>
    <label>Sumber
        <select name="sumber">
            <option value="">Semua</option>
            <option value="Terpusat" <?= $fs === 'Terpusat' ? 'selected' : '' ?>>Terpusat</option>
            <option value="Mandiri" <?= $fs === 'Mandiri' ? 'selected' : '' ?>>Mandiri</option>
        </select>
    </label>
    <button class="btn" type="submit">Terapkan</button>
    <a class="btn btn-gray" href="pengadaan.php">Reset</a>
    <a class="btn sp" href="pengadaan.php?mode=form">+ Catat Pengadaan</a>
</form>

<div class="card">
    <h3>Rekap per Bahan</h3>
    <table>
        <tr><th>Bahan</th><th>Kategori</th><th>Frekuensi</th><th>Total diadakan</th></tr>
        <?php foreach ($rekap as $r): ?>
        <tr>
            <td><?= e($r['nama_bahan']) ?></td>
            <td><?= e($r['kategori']) ?></td>
            <td><?= e($r['frekuensi']) ?></td>
            <td><?= e(angka($r['total'])) ?> <?= e($r['satuan']) ?></td>
        </tr>
        <?php endforeach; ?>
        <?php if (!$rekap): ?><tr><td colspan="4">Belum ada data pengadaan.</td></tr><?php endif; ?>
    </table>
</div>

<div class="card">
    <h3>Riwayat Pengadaan</h3>
    <table>
        <tr><th>Tanggal</th><th>Bahan</th><th>Supplier</th><th>Cabang</th><th>Sumber</th><th>Jumlah</th><th>Aksi</th></tr>
        <?php foreach ($riwayat as $r): ?>
        <tr>
            <td><?= e(tgl($r['tanggal_pengadaan'])) ?></td>
            <td><?= e($r['nama_bahan']) ?></td>
            <td><?= e($r['nama_supplier']) ?></td>
            <td><?= e($r['nama_cabang']) ?></td>
            <td><span class="pill <?= $r['sumber'] === 'Terpusat' ? 'ok' : 'end' ?>"><?= e($r['sumber']) ?></span></td>
            <td><?= e(angka($r['jumlah'])) ?> <?= e($r['satuan']) ?></td>
            <td>
                <a class="sm b2" href="pengadaan.php?mode=form&id=<?= urlencode($r['id_pengadaan']) ?>">Edit</a>
                <form class="inline" method="POST" action="pengadaan.php"
                      onsubmit="<?= confirm_attr('Hapus data pengadaan ' . $r['nama_bahan'] . ' tanggal ' . tgl($r['tanggal_pengadaan']) . '?') ?>">
                    <input type="hidden" name="aksi" value="hapus">
                    <input type="hidden" name="id" value="<?= e($r['id_pengadaan']) ?>">
                    <button class="sm b4" type="submit">Hapus</button>
                </form>
            </td>
        </tr>
        <?php endforeach; ?>
        <?php if (!$riwayat): ?><tr><td colspan="7">Belum ada data pengadaan.</td></tr><?php endif; ?>
    </table>
</div>

<?php else: ?>

<div class="top"><h1><?= $isEdit ? 'Edit Pengadaan' : 'Catat Pengadaan' ?></h1></div>
<div class="card">
    <form method="POST" action="pengadaan.php" class="f">
        <input type="hidden" name="aksi" value="simpan">
        <?php if ($isEdit): ?><input type="hidden" name="id" value="<?= e($fid) ?>"><?php endif; ?>
        <label>Bahan baku
            <select name="id_bahan" required>
                <option value="">-- pilih bahan --</option>
                <?php foreach ($bahanList as $b): ?>
                    <option value="<?= e($b['id_bahan']) ?>" <?= (string)$f['id_bahan'] === (string)$b['id_bahan'] ? 'selected' : '' ?>>
                        <?= e($b['nama_bahan']) ?> (<?= e($b['kategori']) ?>, <?= e($b['satuan']) ?>)
                    </option>
                <?php endforeach; ?>
            </select>
        </label>
        <label>Supplier
            <select name="id_supplier" required>
                <option value="">-- pilih supplier --</option>
                <?php foreach ($supplierList as $s): ?>
                    <option value="<?= e($s['id_supplier']) ?>" <?= (string)$f['id_supplier'] === (string)$s['id_supplier'] ? 'selected' : '' ?>><?= e($s['nama_supplier']) ?></option>
                <?php endforeach; ?>
            </select>
        </label>
        <label>Cabang penerima
            <select name="id_cabang" required>
                <option value="">-- pilih cabang --</option>
                <?php foreach ($cabangList as $c): ?>
                    <option value="<?= e($c['id_cabang']) ?>" <?= (string)$f['id_cabang'] === (string)$c['id_cabang'] ? 'selected' : '' ?>><?= e($c['nama_cabang']) ?></option>
                <?php endforeach; ?>
            </select>
        </label>
        <label>Tanggal pengadaan
            <input type="date" name="tanggal_pengadaan" value="<?= e($f['tanggal_pengadaan']) ?>" required>
        </label>
        <label>Sumber
            <select name="sumber" required>
                <option value="">-- pilih sumber --</option>
                <option value="Terpusat" <?= $f['sumber'] === 'Terpusat' ? 'selected' : '' ?>>Terpusat</option>
                <option value="Mandiri" <?= $f['sumber'] === 'Mandiri' ? 'selected' : '' ?>>Mandiri</option>
            </select>
        </label>
        <label>Jumlah
            <input type="number" name="jumlah" min="0.01" step="0.01" value="<?= e($f['jumlah']) ?>" required>
        </label>
        <div>
            <button class="btn" type="submit"><?= $isEdit ? 'Update' : 'Simpan' ?></button>
            <a class="btn btn-gray" href="pengadaan.php">Batal</a>
        </div>
    </form>
</div>

<?php endif; ?>

<?php page_end();

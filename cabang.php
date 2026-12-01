<?php
// ============================================================
// cabang.php - CRUD Cabang + daftar karyawan aktif per cabang
// Mode (?mode=): list | form | aktif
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
            $nama   = trim($_POST['nama_cabang'] ?? '');
            $alamat = trim($_POST['alamat'] ?? '');
            $tipe   = $_POST['tipe'] ?? '';

            if ($nama === '' || mb_strlen($nama) > 50) $errors[] = 'Nama cabang wajib diisi (maks. 50 karakter).';
            if (mb_strlen($alamat) > 150)              $errors[] = 'Alamat maks. 150 karakter.';
            if (!in_array($tipe, ['Reguler', 'Ber-AC'], true)) $errors[] = 'Tipe cabang tidak valid.';

            if (!$errors) {
                $p = [$nama, $alamat === '' ? null : $alamat, $tipe];
                if ($isEdit) {
                    $p[] = $id;
                    q("UPDATE cabang SET nama_cabang = $1, alamat = $2, tipe = $3 WHERE id_cabang = $4", $p);
                    flash_set('ok', 'Cabang berhasil diperbarui.');
                } else {
                    q("INSERT INTO cabang (nama_cabang, alamat, tipe) VALUES ($1, $2, $3)", $p);
                    flash_set('ok', 'Cabang berhasil ditambahkan.');
                }
                redirect('cabang.php');
            }
            $mode = 'form';
            $old  = $_POST;
        }

        // ---- DELETE ----
        elseif ($aksi === 'hapus') {
            if (is_id($_POST['id'] ?? '')) {
                try {
                    q("DELETE FROM cabang WHERE id_cabang = $1", [$_POST['id']]);
                    flash_set('ok', 'Cabang berhasil dihapus.');
                } catch (Throwable $ex) {
                    flash_set('err', 'Cabang tidak dapat dihapus karena masih memiliki riwayat penempatan, pesanan, atau pengadaan.');
                }
            }
            redirect('cabang.php');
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
if ($mode === 'form') {
    $fid    = $_GET['id'] ?? $_POST['id'] ?? '';
    $isEdit = is_id($fid);
    $f = ['nama_cabang' => '', 'alamat' => '', 'tipe' => 'Reguler'];
    if ($isEdit) {
        $d = row("SELECT * FROM cabang WHERE id_cabang = $1", [$fid]);
        if (!$d) { flash_set('err', 'Cabang tidak ditemukan.'); redirect('cabang.php'); }
        $f = ['nama_cabang' => $d['nama_cabang'], 'alamat' => (string)$d['alamat'], 'tipe' => $d['tipe']];
    }
    foreach ($old as $k => $v) {
        if (array_key_exists($k, $f)) $f[$k] = $v;
    }
} elseif ($mode === 'aktif') {
    $cid = $_GET['id'] ?? '';
    $c = is_id($cid) ? row("SELECT * FROM cabang WHERE id_cabang = $1", [$cid]) : null;
    if (!$c) { flash_set('err', 'Cabang tidak ditemukan.'); redirect('cabang.php'); }
    $aktif = rows(
        "SELECT k.id_karyawan, k.nama, k.jabatan, p.tanggal_mulai
         FROM penempatan p JOIN karyawan k ON k.id_karyawan = p.id_karyawan
         WHERE p.id_cabang = $1 AND p.tanggal_selesai IS NULL
         ORDER BY k.jabatan, k.nama",
        [$cid]
    );
} else {
    $mode = 'list';
    $daftar = rows(
        "SELECT c.id_cabang, c.nama_cabang, c.alamat, c.tipe,
                (SELECT COUNT(*) FROM penempatan p WHERE p.id_cabang = c.id_cabang AND p.tanggal_selesai IS NULL) AS jml_aktif
         FROM cabang c ORDER BY c.id_cabang"
    );
}

// ============================================================
// TAMPILAN
// ============================================================
page_start('Cabang', 'cabang.php');
show_errors($errors);
?>

<?php if ($mode === 'list'): ?>

<div class="top">
    <h1>Cabang</h1>
    <a class="btn" href="cabang.php?mode=form">+ Tambah Cabang</a>
</div>
<div class="card">
<table>
    <tr><th>ID</th><th>Nama Cabang</th><th>Alamat</th><th>Tipe</th><th>Karyawan aktif</th><th>Aksi</th></tr>
    <?php foreach ($daftar as $r): ?>
    <tr>
        <td><?= e($r['id_cabang']) ?></td>
        <td><?= e($r['nama_cabang']) ?></td>
        <td><?= e($r['alamat']) ?></td>
        <td><span class="pill end"><?= e($r['tipe']) ?></span></td>
        <td><?= e($r['jml_aktif']) ?></td>
        <td>
            <a class="sm b1" href="cabang.php?mode=aktif&id=<?= urlencode($r['id_cabang']) ?>">Karyawan aktif</a>
            <a class="sm b2" href="cabang.php?mode=form&id=<?= urlencode($r['id_cabang']) ?>">Edit</a>
            <form class="inline" method="POST" action="cabang.php"
                  onsubmit="<?= confirm_attr('Hapus cabang ' . $r['nama_cabang'] . '?') ?>">
                <input type="hidden" name="aksi" value="hapus">
                <input type="hidden" name="id" value="<?= e($r['id_cabang']) ?>">
                <button class="sm b4" type="submit">Hapus</button>
            </form>
        </td>
    </tr>
    <?php endforeach; ?>
    <?php if (!$daftar): ?><tr><td colspan="6">Belum ada cabang.</td></tr><?php endif; ?>
</table>
</div>

<?php elseif ($mode === 'form'): ?>

<div class="top"><h1><?= $isEdit ? 'Edit Cabang' : 'Tambah Cabang' ?></h1></div>
<div class="card">
    <form method="POST" action="cabang.php" class="f">
        <input type="hidden" name="aksi" value="simpan">
        <?php if ($isEdit): ?><input type="hidden" name="id" value="<?= e($fid) ?>"><?php endif; ?>
        <label>Nama cabang
            <input type="text" name="nama_cabang" maxlength="50" value="<?= e($f['nama_cabang']) ?>" required>
        </label>
        <label>Alamat
            <input type="text" name="alamat" maxlength="150" value="<?= e($f['alamat']) ?>">
        </label>
        <label>Tipe
            <select name="tipe">
                <option value="Reguler" <?= $f['tipe'] === 'Reguler' ? 'selected' : '' ?>>Reguler</option>
                <option value="Ber-AC" <?= $f['tipe'] === 'Ber-AC' ? 'selected' : '' ?>>Ber-AC</option>
            </select>
        </label>
        <div>
            <button class="btn" type="submit"><?= $isEdit ? 'Update' : 'Simpan' ?></button>
            <a class="btn btn-gray" href="cabang.php">Batal</a>
        </div>
    </form>
</div>

<?php elseif ($mode === 'aktif'): ?>

<div class="top">
    <h1>Karyawan Aktif: <?= e($c['nama_cabang']) ?></h1>
    <a class="btn btn-gray" href="cabang.php">Kembali</a>
</div>
<div class="card">
<table>
    <tr><th>Nama</th><th>Jabatan</th><th>Bertugas sejak</th></tr>
    <?php foreach ($aktif as $r): ?>
    <tr>
        <td><a href="karyawan.php?mode=riwayat&id=<?= urlencode($r['id_karyawan']) ?>"><?= e($r['nama']) ?></a></td>
        <td><?= e($r['jabatan']) ?></td>
        <td><?= e(tgl($r['tanggal_mulai'])) ?></td>
    </tr>
    <?php endforeach; ?>
    <?php if (!$aktif): ?><tr><td colspan="3">Belum ada karyawan aktif di cabang ini.</td></tr><?php endif; ?>
</table>
</div>

<?php endif; ?>

<?php page_end();

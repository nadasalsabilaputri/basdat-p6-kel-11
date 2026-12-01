<?php
// ============================================================
// karyawan.php - CRUD Karyawan + riwayat penempatan per karyawan
// Mode (?mode=): list | form | riwayat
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
            $id        = $_POST['id'] ?? '';
            $isEdit    = is_id($id);
            $nama      = trim($_POST['nama'] ?? '');
            $jabatan   = trim($_POST['jabatan'] ?? '');
            $bergabung = trim($_POST['tanggal_bergabung'] ?? '');
            $atasan    = trim($_POST['id_atasan'] ?? '');

            if ($nama === '' || mb_strlen($nama) > 50)  $errors[] = 'Nama wajib diisi (maks. 50 karakter).';
            if (mb_strlen($jabatan) > 30)               $errors[] = 'Jabatan maks. 30 karakter.';
            if ($bergabung !== '' && !valid_date($bergabung)) $errors[] = 'Tanggal bergabung tidak valid.';
            if ($atasan !== '' && !is_id($atasan))      $errors[] = 'Atasan tidak valid.';
            if ($isEdit && $atasan !== '' && (string)$atasan === (string)$id) {
                $errors[] = 'Karyawan tidak boleh menjadi atasan bagi dirinya sendiri.';
            }

            if (!$errors) {
                $p = [
                    $nama,
                    $jabatan === '' ? null : $jabatan,
                    $bergabung === '' ? null : $bergabung,
                    $atasan === '' ? null : $atasan,
                ];
                if ($isEdit) {
                    $p[] = $id;
                    q("UPDATE karyawan SET nama = $1, jabatan = $2, tanggal_bergabung = $3, id_atasan = $4 WHERE id_karyawan = $5", $p);
                    flash_set('ok', 'Data karyawan berhasil diperbarui.');
                } else {
                    q("INSERT INTO karyawan (nama, jabatan, tanggal_bergabung, id_atasan) VALUES ($1, $2, $3, $4)", $p);
                    flash_set('ok', 'Karyawan berhasil ditambahkan.');
                }
                redirect('karyawan.php');
            }
            $mode = 'form';
            $old  = $_POST;
        }

        // ---- DELETE ----
        elseif ($aksi === 'hapus') {
            if (is_id($_POST['id'] ?? '')) {
                try {
                    q("DELETE FROM karyawan WHERE id_karyawan = $1", [$_POST['id']]);
                    flash_set('ok', 'Karyawan berhasil dihapus.');
                } catch (Throwable $ex) {
                    flash_set('err', 'Karyawan tidak dapat dihapus karena masih memiliki riwayat penempatan, pesanan, atau bawahan.');
                }
            }
            redirect('karyawan.php');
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
    $f = ['nama' => '', 'jabatan' => '', 'tanggal_bergabung' => date('Y-m-d'), 'id_atasan' => ''];
    if ($isEdit) {
        $d = row("SELECT * FROM karyawan WHERE id_karyawan = $1", [$fid]);
        if (!$d) { flash_set('err', 'Karyawan tidak ditemukan.'); redirect('karyawan.php'); }
        $f = [
            'nama'              => $d['nama'],
            'jabatan'           => (string)$d['jabatan'],
            'tanggal_bergabung' => (string)$d['tanggal_bergabung'],
            'id_atasan'         => (string)$d['id_atasan'],
        ];
    }
    foreach ($old as $k => $v) {
        if (array_key_exists($k, $f)) $f[$k] = $v;
    }
    $atasanList = rows(
        "SELECT id_karyawan, nama, jabatan FROM karyawan WHERE id_karyawan <> COALESCE($1::int, 0) ORDER BY nama",
        [$isEdit ? $fid : null]
    );
} elseif ($mode === 'riwayat') {
    $rid = $_GET['id'] ?? '';
    $k = is_id($rid) ? row("SELECT * FROM karyawan WHERE id_karyawan = $1", [$rid]) : null;
    if (!$k) { flash_set('err', 'Karyawan tidak ditemukan.'); redirect('karyawan.php'); }
    $riwayat = rows(
        "SELECT p.id_penempatan, c.nama_cabang, p.tanggal_mulai, p.tanggal_selesai
         FROM penempatan p JOIN cabang c ON c.id_cabang = p.id_cabang
         WHERE p.id_karyawan = $1
         ORDER BY p.tanggal_mulai DESC",
        [$rid]
    );
} else {
    $mode = 'list';
    $daftar = rows(
        "SELECT k.id_karyawan, k.nama, k.jabatan, k.tanggal_bergabung, a.nama AS atasan,
                (SELECT c.nama_cabang FROM penempatan p JOIN cabang c ON c.id_cabang = p.id_cabang
                 WHERE p.id_karyawan = k.id_karyawan AND p.tanggal_selesai IS NULL LIMIT 1) AS cabang_aktif
         FROM karyawan k
         LEFT JOIN karyawan a ON a.id_karyawan = k.id_atasan
         ORDER BY k.id_karyawan"
    );
}

// ============================================================
// TAMPILAN
// ============================================================
page_start('Karyawan', 'karyawan.php');
show_errors($errors);
?>

<?php if ($mode === 'list'): ?>

<div class="top">
    <h1>Karyawan</h1>
    <a class="btn" href="karyawan.php?mode=form">+ Tambah Karyawan</a>
</div>
<div class="card">
<table>
    <tr><th>ID</th><th>Nama</th><th>Jabatan</th><th>Bergabung</th><th>Atasan</th><th>Cabang saat ini</th><th>Aksi</th></tr>
    <?php foreach ($daftar as $r): ?>
    <tr>
        <td><?= e($r['id_karyawan']) ?></td>
        <td><?= e($r['nama']) ?></td>
        <td><?= e($r['jabatan']) ?></td>
        <td><?= e(tgl($r['tanggal_bergabung'])) ?></td>
        <td><?= e($r['atasan'] ?? '-') ?></td>
        <td>
            <?php if ($r['cabang_aktif'] !== null): ?>
                <?= e($r['cabang_aktif']) ?>
            <?php elseif (in_array($r['jabatan'], JABATAN_PUSAT, true)): ?>
                <small>Pusat</small>
            <?php else: ?>
                <a href="penempatan.php?mode=form&karyawan=<?= urlencode($r['id_karyawan']) ?>">Belum ditempatkan - tempatkan</a>
            <?php endif; ?>
        </td>
        <td>
            <a class="sm b1" href="karyawan.php?mode=riwayat&id=<?= urlencode($r['id_karyawan']) ?>">Riwayat</a>
            <a class="sm b2" href="karyawan.php?mode=form&id=<?= urlencode($r['id_karyawan']) ?>">Edit</a>
            <form class="inline" method="POST" action="karyawan.php"
                  onsubmit="<?= confirm_attr('Hapus karyawan ' . $r['nama'] . '?') ?>">
                <input type="hidden" name="aksi" value="hapus">
                <input type="hidden" name="id" value="<?= e($r['id_karyawan']) ?>">
                <button class="sm b4" type="submit">Hapus</button>
            </form>
        </td>
    </tr>
    <?php endforeach; ?>
    <?php if (!$daftar): ?><tr><td colspan="7">Belum ada karyawan.</td></tr><?php endif; ?>
</table>
</div>

<?php elseif ($mode === 'form'): ?>

<div class="top"><h1><?= $isEdit ? 'Edit Karyawan' : 'Tambah Karyawan' ?></h1></div>
<div class="card">
    <form method="POST" action="karyawan.php" class="f">
        <input type="hidden" name="aksi" value="simpan">
        <?php if ($isEdit): ?><input type="hidden" name="id" value="<?= e($fid) ?>"><?php endif; ?>
        <label>Nama
            <input type="text" name="nama" maxlength="50" value="<?= e($f['nama']) ?>" required>
        </label>
        <label>Jabatan
            <input type="text" name="jabatan" maxlength="30" list="daftar-jabatan" value="<?= e($f['jabatan']) ?>">
            <datalist id="daftar-jabatan">
                <option value="Owner"><option value="Manajer Keuangan"><option value="Manajer Area">
                <option value="Kepala Gudang"><option value="Kepala Cabang"><option value="Karyawan">
            </datalist>
        </label>
        <label>Tanggal bergabung
            <input type="date" name="tanggal_bergabung" value="<?= e($f['tanggal_bergabung']) ?>">
        </label>
        <label>Atasan langsung
            <select name="id_atasan">
                <option value="">-- tanpa atasan --</option>
                <?php foreach ($atasanList as $a): ?>
                    <option value="<?= e($a['id_karyawan']) ?>" <?= (string)$f['id_atasan'] === (string)$a['id_karyawan'] ? 'selected' : '' ?>>
                        <?= e($a['nama']) ?> (<?= e($a['jabatan']) ?>)
                    </option>
                <?php endforeach; ?>
            </select>
        </label>
        <div>
            <button class="btn" type="submit"><?= $isEdit ? 'Update' : 'Simpan' ?></button>
            <a class="btn btn-gray" href="karyawan.php">Batal</a>
        </div>
    </form>
</div>

<?php elseif ($mode === 'riwayat'): ?>

<div class="top">
    <h1>Riwayat Penempatan: <?= e($k['nama']) ?></h1>
    <a class="btn btn-gray" href="karyawan.php">Kembali</a>
</div>
<div class="card">
<p class="muted"><?= e($k['jabatan']) ?>, bergabung <?= e(tgl($k['tanggal_bergabung'])) ?></p>
<table>
    <tr><th>Cabang</th><th>Mulai</th><th>Selesai</th><th>Status</th></tr>
    <?php foreach ($riwayat as $r): ?>
    <tr>
        <td><?= e($r['nama_cabang']) ?></td>
        <td><?= e(tgl($r['tanggal_mulai'])) ?></td>
        <td><?= e(tgl($r['tanggal_selesai'])) ?></td>
        <td><?= pill_status($r['tanggal_selesai']) ?></td>
    </tr>
    <?php endforeach; ?>
    <?php if (!$riwayat): ?><tr><td colspan="4">Karyawan ini belum pernah ditempatkan di cabang.</td></tr><?php endif; ?>
</table>
</div>

<?php endif; ?>

<?php page_end();

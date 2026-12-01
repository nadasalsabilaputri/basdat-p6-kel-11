<?php
// ============================================================
// menu.php - CRUD Menu (superclass) + subclass Makanan / Minuman
// Mode (?mode=): list | form
// Aksi POST: simpan | hapus
// ============================================================
require __DIR__ . '/layout.php';

$errors = [];
$old    = [];
$mode   = $_GET['mode'] ?? 'list';
$aksi   = ($_SERVER['REQUEST_METHOD'] === 'POST') ? ($_POST['aksi'] ?? '') : '';

// Jenis menu dari subclass: 'Makanan' / 'Minuman' / '-' ; null jika menu tidak ada
function menu_jenis($id) {
    return val(
        "SELECT CASE WHEN mk.id_menu IS NOT NULL THEN 'Makanan'
                     WHEN mn.id_menu IS NOT NULL THEN 'Minuman'
                     ELSE '-' END
         FROM menu m
         LEFT JOIN makanan mk ON mk.id_menu = m.id_menu
         LEFT JOIN minuman mn ON mn.id_menu = m.id_menu
         WHERE m.id_menu = $1",
        [$id]
    );
}

function validasi_menu($nama, $harga, $jenis, $kategori, $suhu) {
    $err = [];
    if ($nama === '' || mb_strlen($nama) > 50) $err[] = 'Nama menu wajib diisi (maks. 50 karakter).';
    if (!is_numeric($harga) || (float)$harga < 0) $err[] = 'Harga harus berupa angka minimal 0.';
    if ($jenis === 'Makanan' && mb_strlen($kategori) > 30) $err[] = 'Kategori maks. 30 karakter.';
    if ($jenis === 'Minuman' && !in_array($suhu, ['Panas', 'Dingin'], true)) $err[] = 'Pilih suhu penyajian (Panas atau Dingin).';
    return $err;
}

// ============================================================
// PROSES AKSI
// ============================================================
if ($aksi !== '') {
    try {

        // ---- CREATE / UPDATE (menu + subclass dalam satu transaksi) ----
        if ($aksi === 'simpan') {
            $id       = $_POST['id'] ?? '';
            $isEdit   = is_id($id);
            $nama     = trim($_POST['nama_menu'] ?? '');
            $harga    = trim($_POST['harga_standar'] ?? '');
            $kategori = trim($_POST['kategori_makanan'] ?? '');
            $suhu     = $_POST['suhu_penyajian'] ?? '';

            if ($isEdit) {
                $jenis = menu_jenis($id);   // jenis tidak dapat diganti saat edit
                if ($jenis === null) { flash_set('err', 'Menu tidak ditemukan.'); redirect('menu.php'); }
            } else {
                $jenis = $_POST['jenis'] ?? '';
                if (!in_array($jenis, ['Makanan', 'Minuman'], true)) $errors[] = 'Jenis menu tidak valid.';
            }
            $errors = array_merge($errors, validasi_menu($nama, $harga, $jenis, $kategori, $suhu));

            if (!$errors) {
                $kat = ($kategori === '') ? null : $kategori;
                if ($isEdit) {
                    tx(function () use ($id, $nama, $harga, $jenis, $kat, $suhu) {
                        q("UPDATE menu SET nama_menu = $1, harga_standar = $2 WHERE id_menu = $3", [$nama, $harga, $id]);
                        if ($jenis === 'Makanan') {
                            q("UPDATE makanan SET kategori_makanan = $1 WHERE id_menu = $2", [$kat, $id]);
                        } elseif ($jenis === 'Minuman') {
                            q("UPDATE minuman SET suhu_penyajian = $1 WHERE id_menu = $2", [$suhu, $id]);
                        }
                    });
                    flash_set('ok', 'Menu berhasil diperbarui.');
                } else {
                    tx(function () use ($nama, $harga, $jenis, $kat, $suhu) {
                        $newId = val("INSERT INTO menu (nama_menu, harga_standar) VALUES ($1, $2) RETURNING id_menu", [$nama, $harga]);
                        if ($jenis === 'Makanan') {
                            q("INSERT INTO makanan (id_menu, kategori_makanan) VALUES ($1, $2)", [$newId, $kat]);
                        } else {
                            q("INSERT INTO minuman (id_menu, suhu_penyajian) VALUES ($1, $2)", [$newId, $suhu]);
                        }
                    });
                    flash_set('ok', 'Menu berhasil ditambahkan.');
                }
                redirect('menu.php');
            }
            $mode = 'form';
            $old  = $_POST;
        }

        // ---- DELETE (subclass ikut terhapus: ON DELETE CASCADE) ----
        elseif ($aksi === 'hapus') {
            if (is_id($_POST['id'] ?? '')) {
                try {
                    q("DELETE FROM menu WHERE id_menu = $1", [$_POST['id']]);
                    flash_set('ok', 'Menu berhasil dihapus.');
                } catch (Throwable $ex) {
                    flash_set('err', 'Menu tidak dapat dihapus karena sudah pernah dipesan (dipakai di detail pesanan).');
                }
            }
            redirect('menu.php');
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
    $f = ['nama_menu' => '', 'harga_standar' => '', 'jenis' => 'Makanan', 'kategori_makanan' => '', 'suhu_penyajian' => ''];
    if ($isEdit) {
        $d = row(
            "SELECT m.nama_menu, m.harga_standar, mk.kategori_makanan, mn.suhu_penyajian,
                    CASE WHEN mk.id_menu IS NOT NULL THEN 'Makanan'
                         WHEN mn.id_menu IS NOT NULL THEN 'Minuman' ELSE '-' END AS jenis
             FROM menu m
             LEFT JOIN makanan mk ON mk.id_menu = m.id_menu
             LEFT JOIN minuman mn ON mn.id_menu = m.id_menu
             WHERE m.id_menu = $1", [$fid]);
        if (!$d) { flash_set('err', 'Menu tidak ditemukan.'); redirect('menu.php'); }
        $f = [
            'nama_menu'        => $d['nama_menu'],
            'harga_standar'    => $d['harga_standar'],
            'jenis'            => $d['jenis'],
            'kategori_makanan' => (string)$d['kategori_makanan'],
            'suhu_penyajian'   => (string)$d['suhu_penyajian'],
        ];
    }
    foreach ($old as $k => $v) {
        if (array_key_exists($k, $f) && !($isEdit && $k === 'jenis')) $f[$k] = $v;
    }
} else {
    $mode = 'list';
    $daftar = rows(
        "SELECT m.id_menu, m.nama_menu, m.harga_standar,
                CASE WHEN mk.id_menu IS NOT NULL THEN 'Makanan'
                     WHEN mn.id_menu IS NOT NULL THEN 'Minuman' ELSE '-' END AS jenis,
                COALESCE(mk.kategori_makanan, mn.suhu_penyajian, '-') AS keterangan
         FROM menu m
         LEFT JOIN makanan mk ON mk.id_menu = m.id_menu
         LEFT JOIN minuman mn ON mn.id_menu = m.id_menu
         ORDER BY m.id_menu"
    );
}

// ============================================================
// TAMPILAN
// ============================================================
page_start('Menu', 'menu.php');
show_errors($errors);
?>

<?php if ($mode === 'list'): ?>

<div class="top">
    <h1>Menu</h1>
    <a class="btn" href="menu.php?mode=form">+ Tambah Menu</a>
</div>
<div class="card">
<table>
    <tr>
        <th>ID</th><th>Nama menu</th><th>Jenis</th><th>Kategori / Suhu</th><th>Harga standar</th>
        <?php foreach (MARKUP_HARGA as $cab => $tambah): ?><th>Harga di <?= e($cab) ?></th><?php endforeach; ?>
        <th>Aksi</th>
    </tr>
    <?php foreach ($daftar as $r): ?>
    <tr>
        <td><?= e($r['id_menu']) ?></td>
        <td><?= e($r['nama_menu']) ?></td>
        <td><span class="pill end"><?= e($r['jenis']) ?></span></td>
        <td><?= e($r['keterangan']) ?></td>
        <td><?= rupiah($r['harga_standar']) ?></td>
        <?php foreach (MARKUP_HARGA as $cab => $tambah): ?><td><?= rupiah((float)$r['harga_standar'] + $tambah) ?></td><?php endforeach; ?>
        <td>
            <a class="sm b2" href="menu.php?mode=form&id=<?= urlencode($r['id_menu']) ?>">Edit</a>
            <form class="inline" method="POST" action="menu.php"
                  onsubmit="<?= confirm_attr('Hapus menu ' . $r['nama_menu'] . '?') ?>">
                <input type="hidden" name="aksi" value="hapus">
                <input type="hidden" name="id" value="<?= e($r['id_menu']) ?>">
                <button class="sm b4" type="submit">Hapus</button>
            </form>
        </td>
    </tr>
    <?php endforeach; ?>
    <?php if (!$daftar): ?><tr><td colspan="8">Belum ada menu.</td></tr><?php endif; ?>
</table>
</div>

<?php else: ?>

<div class="top"><h1><?= $isEdit ? 'Edit Menu' : 'Tambah Menu' ?></h1></div>
<div class="card">
    <form method="POST" action="menu.php" class="f">
        <input type="hidden" name="aksi" value="simpan">
        <?php if ($isEdit): ?><input type="hidden" name="id" value="<?= e($fid) ?>"><?php endif; ?>
        <label>Nama menu
            <input type="text" name="nama_menu" maxlength="50" value="<?= e($f['nama_menu']) ?>" required>
        </label>
        <label>Harga standar (Rp)
            <input type="number" name="harga_standar" min="0" step="0.01" value="<?= e($f['harga_standar']) ?>" required>
        </label>
        <label>Jenis
            <?php if ($isEdit): ?>
                <input type="text" value="<?= e($f['jenis']) ?>" disabled>
            <?php else: ?>
                <select name="jenis" id="jenis">
                    <option value="Makanan" <?= $f['jenis'] === 'Makanan' ? 'selected' : '' ?>>Makanan</option>
                    <option value="Minuman" <?= $f['jenis'] === 'Minuman' ? 'selected' : '' ?>>Minuman</option>
                </select>
            <?php endif; ?>
        </label>
        <?php if (!$isEdit || $f['jenis'] === 'Makanan'): ?>
        <label id="box-makanan">Kategori makanan
            <input type="text" name="kategori_makanan" maxlength="30" list="daftar-kategori" value="<?= e($f['kategori_makanan']) ?>">
            <datalist id="daftar-kategori"><option value="Makanan Berat"><option value="Makanan Ringan"></datalist>
        </label>
        <?php endif; ?>
        <?php if (!$isEdit || $f['jenis'] === 'Minuman'): ?>
        <label id="box-minuman">Suhu penyajian
            <select name="suhu_penyajian">
                <option value="">-- pilih --</option>
                <option value="Panas" <?= $f['suhu_penyajian'] === 'Panas' ? 'selected' : '' ?>>Panas</option>
                <option value="Dingin" <?= $f['suhu_penyajian'] === 'Dingin' ? 'selected' : '' ?>>Dingin</option>
            </select>
        </label>
        <?php endif; ?>
        <div>
            <button class="btn" type="submit"><?= $isEdit ? 'Update' : 'Simpan' ?></button>
            <a class="btn btn-gray" href="menu.php">Batal</a>
        </div>
    </form>
</div>
<?php if (!$isEdit): ?>
<script>
// Makanan -> kolom kategori, Minuman -> kolom suhu
function toggleJenis() {
    var j = document.getElementById('jenis').value;
    document.getElementById('box-makanan').style.display = (j === 'Makanan') ? 'grid' : 'none';
    document.getElementById('box-minuman').style.display = (j === 'Minuman') ? 'grid' : 'none';
}
document.getElementById('jenis').addEventListener('change', toggleJenis);
toggleJenis();
</script>
<?php endif; ?>

<?php endif; ?>

<?php page_end();

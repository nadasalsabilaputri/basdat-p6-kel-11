<?php
// ============================================================
// pesanan.php - Pesanan (SIMULASI penerimaan data dari sistem tablet self-order) + item pesanan
// Mode (?mode=): list | form | detail | item
// Aksi POST: simpan | hapus | tambah_item | simpan_item | hapus_item
// Aturan: kasir harus ditempatkan di cabang tsb pada tanggal pesanan;
//         harga HS Rumah = harga standar + Rp1.000 untuk SETIAP item.
// ============================================================
require __DIR__ . '/layout.php';

$errors = [];
$old    = [];
$mode   = $_GET['mode'] ?? 'list';
$aksi   = ($_SERVER['REQUEST_METHOD'] === 'POST') ? ($_POST['aksi'] ?? '') : '';

// Tambahan harga per item sesuai cabang pesanan
function harga_tambahan($id_pesanan) {
    $nama = val("SELECT c.nama_cabang FROM pesanan p JOIN cabang c ON c.id_cabang = p.id_cabang WHERE p.id_pesanan = $1", [$id_pesanan]);
    return (float)(MARKUP_HARGA[$nama] ?? 0);
}
// Subtotal item = (harga standar + tambahan cabang) x jumlah
function hitung_subtotal($id_pesanan, $id_menu, $jumlah) {
    $harga = val("SELECT harga_standar FROM menu WHERE id_menu = $1", [$id_menu]);
    if ($harga === null) throw new RuntimeException('Menu tidak ditemukan.');
    return round(((float)$harga + harga_tambahan($id_pesanan)) * (int)$jumlah, 2);
}
// total_bayar = jumlah seluruh subtotal item
function recalc_total($id_pesanan) {
    q("UPDATE pesanan SET total_bayar = (SELECT COALESCE(SUM(subtotal), 0) FROM detail_pesanan WHERE id_pesanan = $1) WHERE id_pesanan = $1", [$id_pesanan]);
}
function cek_pesanan($idc, $idk, $w) {
    $err = [];
    if (!is_id($idc) || !row("SELECT 1 FROM cabang WHERE id_cabang = $1", [$idc])) $err[] = 'Pilih cabang.';
    if (!is_id($idk)) $err[] = 'Pilih kasir.';
    $dt = DateTime::createFromFormat('Y-m-d\TH:i', (string)$w);
    if (!$dt) $err[] = 'Waktu pesanan tidak valid.';
    if (!$err && !kasir_valid($idk, $idc, $dt->format('Y-m-d'))) {
        $err[] = 'Kasir tersebut tidak ditempatkan di cabang ini pada tanggal pesanan.';
    }
    return $err;
}

// ============================================================
// PROSES AKSI
// ============================================================
if ($aksi !== '') {
    try {

        // ---- PESANAN: CREATE / UPDATE ----
        if ($aksi === 'simpan') {
            $id     = $_POST['id'] ?? '';
            $isEdit = is_id($id);
            $idc    = $_POST['id_cabang'] ?? '';
            $idk    = $_POST['id_karyawan'] ?? '';
            $w      = trim($_POST['waktu_pesan'] ?? '');

            if ($isEdit && !row("SELECT 1 FROM pesanan WHERE id_pesanan = $1", [$id])) {
                flash_set('err', 'Pesanan tidak ditemukan.');
                redirect('pesanan.php');
            }
            $errors = cek_pesanan($idc, $idk, $w);
            if (!$errors) {
                $dt = DateTime::createFromFormat('Y-m-d\TH:i', $w)->format('Y-m-d H:i:s');
                if ($isEdit) {
                    $lama = val("SELECT id_cabang FROM pesanan WHERE id_pesanan = $1", [$id]);
                    tx(function () use ($idc, $idk, $dt, $id, $lama) {
                        q("UPDATE pesanan SET id_cabang = $1, id_karyawan = $2, waktu_pesan = $3 WHERE id_pesanan = $4", [$idc, $idk, $dt, $id]);
                        // harga bergantung cabang -> hitung ulang item HANYA jika cabang berubah
                        if ((string)$idc !== (string)$lama) {
                            foreach (rows("SELECT id_detail, id_menu, jumlah FROM detail_pesanan WHERE id_pesanan = $1", [$id]) as $it) {
                                q("UPDATE detail_pesanan SET subtotal = $1 WHERE id_detail = $2",
                                  [hitung_subtotal($id, $it['id_menu'], $it['jumlah']), $it['id_detail']]);
                            }
                            recalc_total($id);
                        }
                    });
                    flash_set('ok', 'Pesanan berhasil diperbarui.');
                    redirect('pesanan.php');
                } else {
                    $newId = val("INSERT INTO pesanan (id_cabang, id_karyawan, waktu_pesan) VALUES ($1, $2, $3) RETURNING id_pesanan", [$idc, $idk, $dt]);
                    flash_set('ok', 'Pesanan dibuat. Silakan tambahkan item pesanan.');
                    redirect('pesanan.php?mode=detail&id=' . $newId);
                }
            }
            $mode = 'form';
            $old  = $_POST;
        }

        // ---- PESANAN: DELETE (item ikut terhapus: ON DELETE CASCADE) ----
        elseif ($aksi === 'hapus') {
            if (is_id($_POST['id'] ?? '')) {
                q("DELETE FROM pesanan WHERE id_pesanan = $1", [$_POST['id']]);
                flash_set('ok', 'Pesanan #' . $_POST['id'] . ' beserta item-itemnya berhasil dihapus.');
            }
            redirect('pesanan.php');
        }

        // ---- ITEM: CREATE ----
        elseif ($aksi === 'tambah_item') {
            $idp = $_POST['id_pesanan'] ?? '';
            $idm = $_POST['id_menu'] ?? '';
            $jml = $_POST['jumlah'] ?? '';
            if (!is_id($idp)) redirect('pesanan.php');
            if (!is_id($idm) || !is_id($jml) || (int)$jml < 1) {
                flash_set('err', 'Pilih menu dan isi jumlah (bilangan bulat minimal 1).');
            } else {
                tx(function () use ($idp, $idm, $jml) {
                    q("INSERT INTO detail_pesanan (id_pesanan, id_menu, jumlah, subtotal) VALUES ($1, $2, $3, $4)",
                      [$idp, $idm, $jml, hitung_subtotal($idp, $idm, $jml)]);
                    recalc_total($idp);
                });
                flash_set('ok', 'Item berhasil ditambahkan.');
            }
            redirect('pesanan.php?mode=detail&id=' . $idp);
        }

        // ---- ITEM: UPDATE ----
        elseif ($aksi === 'simpan_item') {
            $id  = $_POST['id'] ?? '';
            $dp  = is_id($id) ? row("SELECT id_pesanan FROM detail_pesanan WHERE id_detail = $1", [$id]) : null;
            if (!$dp) { flash_set('err', 'Item tidak ditemukan.'); redirect('pesanan.php'); }
            $idp = $dp['id_pesanan'];
            $idm = $_POST['id_menu'] ?? '';
            $jml = $_POST['jumlah'] ?? '';
            if (!is_id($idm))                    $errors[] = 'Pilih menu.';
            if (!is_id($jml) || (int)$jml < 1)   $errors[] = 'Jumlah harus bilangan bulat minimal 1.';
            if (!$errors) {
                tx(function () use ($id, $idp, $idm, $jml) {
                    q("UPDATE detail_pesanan SET id_menu = $1, jumlah = $2, subtotal = $3 WHERE id_detail = $4",
                      [$idm, $jml, hitung_subtotal($idp, $idm, $jml), $id]);
                    recalc_total($idp);
                });
                flash_set('ok', 'Item berhasil diperbarui.');
                redirect('pesanan.php?mode=detail&id=' . $idp);
            }
            $mode = 'item';
            $old  = $_POST;
        }

        // ---- ITEM: DELETE ----
        elseif ($aksi === 'hapus_item') {
            $id = $_POST['id'] ?? '';
            $dp = is_id($id) ? row("SELECT id_pesanan FROM detail_pesanan WHERE id_detail = $1", [$id]) : null;
            if (!$dp) { flash_set('err', 'Item tidak ditemukan.'); redirect('pesanan.php'); }
            tx(function () use ($id, $dp) {
                q("DELETE FROM detail_pesanan WHERE id_detail = $1", [$id]);
                recalc_total($dp['id_pesanan']);
            });
            flash_set('ok', 'Item berhasil dihapus.');
            redirect('pesanan.php?mode=detail&id=' . $dp['id_pesanan']);
        }

    } catch (Throwable $ex) {
        $errors[] = err_db($ex->getMessage());
        $old  = $_POST;
        $mode = ['simpan' => 'form', 'simpan_item' => 'item'][$aksi] ?? 'list';
    }
}

// ============================================================
// AMBIL DATA
// ============================================================
$cabangList = rows("SELECT id_cabang, nama_cabang FROM cabang ORDER BY nama_cabang");

if ($mode === 'form') {
    $fid    = $_GET['id'] ?? $_POST['id'] ?? '';
    $isEdit = is_id($fid);
    $f = ['id_cabang' => '', 'id_karyawan' => '', 'waktu_pesan' => date('Y-m-d\TH:i')];
    if ($isEdit) {
        $d = row("SELECT * FROM pesanan WHERE id_pesanan = $1", [$fid]);
        if (!$d) { flash_set('err', 'Pesanan tidak ditemukan.'); redirect('pesanan.php'); }
        $f = [
            'id_cabang'   => $d['id_cabang'],
            'id_karyawan' => $d['id_karyawan'],
            'waktu_pesan' => date('Y-m-d\TH:i', strtotime($d['waktu_pesan'])),
        ];
    }
    foreach ($old as $k => $v) {
        if (array_key_exists($k, $f)) $f[$k] = $v;
    }
    $penempatan = get_penempatan();

} elseif ($mode === 'detail') {
    $id = $_GET['id'] ?? '';
    $p = is_id($id) ? row(
        "SELECT p.*, c.nama_cabang, k.nama AS kasir
         FROM pesanan p
         JOIN cabang c   ON c.id_cabang = p.id_cabang
         JOIN karyawan k ON k.id_karyawan = p.id_karyawan
         WHERE p.id_pesanan = $1", [$id]) : null;
    if (!$p) { flash_set('err', 'Pesanan tidak ditemukan.'); redirect('pesanan.php'); }
    $items = rows(
        "SELECT d.id_detail, m.nama_menu, d.jumlah, d.subtotal
         FROM detail_pesanan d JOIN menu m ON m.id_menu = d.id_menu
         WHERE d.id_pesanan = $1 ORDER BY d.id_detail", [$id]);
    $tambahan = harga_tambahan($id);
    $menus = rows("SELECT id_menu, nama_menu, harga_standar FROM menu ORDER BY nama_menu");

} elseif ($mode === 'item') {
    $did = $_GET['id'] ?? $_POST['id'] ?? '';
    $it = is_id($did) ? row("SELECT * FROM detail_pesanan WHERE id_detail = $1", [$did]) : null;
    if (!$it) { flash_set('err', 'Item tidak ditemukan.'); redirect('pesanan.php'); }
    $tambahan = harga_tambahan($it['id_pesanan']);
    $menus = rows("SELECT id_menu, nama_menu, harga_standar FROM menu ORDER BY nama_menu");
    $f = ['id_menu' => $it['id_menu'], 'jumlah' => $it['jumlah']];
    foreach ($old as $k => $v) {
        if (array_key_exists($k, $f)) $f[$k] = $v;
    }

} else {
    $mode = 'list';
    $fc = $_GET['cabang'] ?? '';
    $sql = "SELECT p.id_pesanan, c.nama_cabang, k.nama AS kasir, p.waktu_pesan, p.total_bayar,
                   (SELECT COUNT(*) FROM detail_pesanan d WHERE d.id_pesanan = p.id_pesanan) AS jml_item
            FROM pesanan p
            JOIN cabang c   ON c.id_cabang = p.id_cabang
            JOIN karyawan k ON k.id_karyawan = p.id_karyawan";
    if (is_id($fc)) {
        $daftar = rows($sql . " WHERE p.id_cabang = $1 ORDER BY p.waktu_pesan DESC, p.id_pesanan DESC", [$fc]);
    } else {
        $daftar = rows($sql . " ORDER BY p.waktu_pesan DESC, p.id_pesanan DESC");
    }
}

// ============================================================
// TAMPILAN
// ============================================================
page_start('Pesanan (Simulasi)', 'pesanan.php');
show_errors($errors);
?>

<?php if ($mode === 'list'): ?>

<div class="top"><h1>Pesanan (Simulasi)</h1></div>
<form method="GET" class="card tool">
    <label>Cabang
        <select name="cabang" onchange="this.form.submit()">
            <option value="">Semua cabang</option>
            <?php foreach ($cabangList as $c): ?>
                <option value="<?= e($c['id_cabang']) ?>" <?= (string)$fc === (string)$c['id_cabang'] ? 'selected' : '' ?>><?= e($c['nama_cabang']) ?></option>
            <?php endforeach; ?>
        </select>
    </label>
    <a class="btn sp" href="pesanan.php?mode=form">+ Tambah Pesanan</a>
</form>
<div class="card">
<table>
    <tr><th>ID</th><th>Cabang</th><th>Kasir</th><th>Waktu</th><th>Jml item</th><th>Total</th><th>Aksi</th></tr>
    <?php foreach ($daftar as $r): ?>
    <tr>
        <td>#<?= e($r['id_pesanan']) ?></td>
        <td><?= e($r['nama_cabang']) ?></td>
        <td><?= e($r['kasir']) ?></td>
        <td><?= e(waktu($r['waktu_pesan'])) ?></td>
        <td><?= e($r['jml_item']) ?></td>
        <td><?= rupiah($r['total_bayar']) ?></td>
        <td>
            <a class="sm b1" href="pesanan.php?mode=detail&id=<?= urlencode($r['id_pesanan']) ?>">Detail</a>
            <a class="sm b2" href="pesanan.php?mode=form&id=<?= urlencode($r['id_pesanan']) ?>">Edit</a>
            <form class="inline" method="POST" action="pesanan.php"
                  onsubmit="<?= confirm_attr('Hapus pesanan #' . $r['id_pesanan'] . ' beserta semua item-nya?') ?>">
                <input type="hidden" name="aksi" value="hapus">
                <input type="hidden" name="id" value="<?= e($r['id_pesanan']) ?>">
                <button class="sm b4" type="submit">Hapus</button>
            </form>
        </td>
    </tr>
    <?php endforeach; ?>
    <?php if (!$daftar): ?><tr><td colspan="7">Belum ada pesanan.</td></tr><?php endif; ?>
</table>
</div>

<?php elseif ($mode === 'form'): ?>

<div class="top"><h1><?= $isEdit ? 'Edit Pesanan #' . e($fid) : 'Tambah Pesanan' ?></h1></div>
<div class="card">
    <form method="POST" action="pesanan.php" class="f">
        <input type="hidden" name="aksi" value="simpan">
        <?php if ($isEdit): ?><input type="hidden" name="id" value="<?= e($fid) ?>"><?php endif; ?>
        <label>Cabang
            <select name="id_cabang" id="cabang" required>
                <option value="">-- pilih cabang --</option>
                <?php foreach ($cabangList as $c): ?>
                    <option value="<?= e($c['id_cabang']) ?>" <?= (string)$f['id_cabang'] === (string)$c['id_cabang'] ? 'selected' : '' ?>><?= e($c['nama_cabang']) ?></option>
                <?php endforeach; ?>
            </select>
        </label>
        <label>Waktu pesanan
            <input type="datetime-local" name="waktu_pesan" id="waktu" value="<?= e($f['waktu_pesan']) ?>" required>
        </label>
        <label>Kasir
            <select name="id_karyawan" id="kasir" required>
                <option value="">-- pilih cabang dulu --</option>
            </select>
        </label>
        <div>
            <button class="btn" type="submit"><?= $isEdit ? 'Update' : 'Simpan &amp; Tambah Item' ?></button>
            <a class="btn btn-gray" href="pesanan.php">Batal</a>
        </div>
    </form>
</div>
<?php kasir_js($penempatan, $f['id_karyawan']); ?>

<?php elseif ($mode === 'detail'): ?>

<div class="top">
    <h1>Pesanan #<?= e($p['id_pesanan']) ?></h1>
    <a class="btn btn-gray" href="pesanan.php">Kembali</a>
</div>
<div class="card">
    <p><b>Cabang:</b> <?= e($p['nama_cabang']) ?> &nbsp; <b>Kasir:</b> <?= e($p['kasir']) ?> &nbsp; <b>Waktu:</b> <?= e(waktu($p['waktu_pesan'])) ?></p>
</div>

<div class="card">
    <h3>Tambah Item</h3>
    <form method="POST" action="pesanan.php" class="tool">
        <input type="hidden" name="aksi" value="tambah_item">
        <input type="hidden" name="id_pesanan" value="<?= e($p['id_pesanan']) ?>">
        <label>Menu
            <select name="id_menu" required>
                <option value="">-- pilih menu --</option>
                <?php foreach ($menus as $m): ?>
                    <option value="<?= e($m['id_menu']) ?>"><?= e($m['nama_menu']) ?> (<?= rupiah($m['harga_standar'] + $tambahan) ?>)</option>
                <?php endforeach; ?>
            </select>
        </label>
        <label>Jumlah
            <input type="number" name="jumlah" min="1" value="1" required>
        </label>
        <button class="btn" type="submit">Tambah</button>
    </form>
</div>

<div class="card">
<table>
    <tr><th>No</th><th>Menu</th><th>Jumlah</th><th>Harga satuan</th><th>Subtotal</th><th>Aksi</th></tr>
    <?php $no = 1; foreach ($items as $i): ?>
    <tr>
        <td><?= $no++ ?></td>
        <td><?= e($i['nama_menu']) ?></td>
        <td><?= e($i['jumlah']) ?></td>
        <td><?= rupiah($i['jumlah'] > 0 ? $i['subtotal'] / $i['jumlah'] : 0) ?></td>
        <td><?= rupiah($i['subtotal']) ?></td>
        <td>
            <a class="sm b2" href="pesanan.php?mode=item&id=<?= urlencode($i['id_detail']) ?>">Edit</a>
            <form class="inline" method="POST" action="pesanan.php"
                  onsubmit="<?= confirm_attr('Hapus item ' . $i['nama_menu'] . ' dari pesanan ini?') ?>">
                <input type="hidden" name="aksi" value="hapus_item">
                <input type="hidden" name="id" value="<?= e($i['id_detail']) ?>">
                <button class="sm b4" type="submit">Hapus</button>
            </form>
        </td>
    </tr>
    <?php endforeach; ?>
    <?php if (!$items): ?><tr><td colspan="6">Belum ada item.</td></tr><?php endif; ?>
    <tr class="total"><td colspan="4">TOTAL BAYAR</td><td colspan="2"><?= rupiah($p['total_bayar']) ?></td></tr>
</table>
</div>

<?php elseif ($mode === 'item'): ?>

<div class="top"><h1>Edit Item (Pesanan #<?= e($it['id_pesanan']) ?>)</h1></div>
<div class="card">
    <form method="POST" action="pesanan.php" class="f">
        <input type="hidden" name="aksi" value="simpan_item">
        <input type="hidden" name="id" value="<?= e($it['id_detail']) ?>">
        <label>Menu
            <select name="id_menu" required>
                <?php foreach ($menus as $m): ?>
                    <option value="<?= e($m['id_menu']) ?>" <?= (string)$f['id_menu'] === (string)$m['id_menu'] ? 'selected' : '' ?>>
                        <?= e($m['nama_menu']) ?> (<?= rupiah($m['harga_standar'] + $tambahan) ?>)
                    </option>
                <?php endforeach; ?>
            </select>
        </label>
        <label>Jumlah
            <input type="number" name="jumlah" min="1" value="<?= e($f['jumlah']) ?>" required>
        </label>
        <div>
            <button class="btn" type="submit">Update</button>
            <a class="btn btn-gray" href="pesanan.php?mode=detail&id=<?= e($it['id_pesanan']) ?>">Batal</a>
        </div>
    </form>
</div>

<?php endif; ?>

<?php page_end();

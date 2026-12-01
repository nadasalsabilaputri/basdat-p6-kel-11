<?php
// ============================================================
// penempatan.php - CRUD INTI: Penempatan Karyawan ke Cabang
// Mode (?mode=): list | form (tambah/edit) | pindah (mutasi) | akhiri
// Aksi POST (field "aksi"): simpan | pindah | akhiri | hapus
// ============================================================
require __DIR__ . '/layout.php';

$errors = [];
$old    = [];
$mode   = $_GET['mode'] ?? 'list';
$aksi   = ($_SERVER['REQUEST_METHOD'] === 'POST') ? ($_POST['aksi'] ?? '') : '';

// Apakah karyawan sudah punya penempatan lain yang beririsan periodenya?
function ada_overlap($id_karyawan, $mulai, $selesai, $exclude = null) {
    return (bool)val(
        "SELECT 1 FROM penempatan
         WHERE id_karyawan = $1
           AND ($4::int IS NULL OR id_penempatan <> $4::int)
           AND tanggal_mulai <= COALESCE($3::date, DATE '9999-12-31')
           AND (tanggal_selesai IS NULL OR tanggal_selesai >= $2::date)
         LIMIT 1",
        [$id_karyawan, $mulai, $selesai, $exclude]
    );
}

// Validasi penempatan (tambah / edit)
function cek_penempatan($id_karyawan, $id_cabang, $mulai, $selesai, $exclude = null) {
    $err = [];
    $k = is_id($id_karyawan)
        ? row("SELECT id_karyawan, nama, jabatan FROM karyawan WHERE id_karyawan = $1", [$id_karyawan])
        : null;
    if (!$k) {
        $err[] = 'Pilih karyawan.';
    } elseif (in_array($k['jabatan'], JABATAN_PUSAT, true)) {
        $err[] = 'Karyawan pusat (' . $k['jabatan'] . ') tidak ditempatkan di cabang.';
    }
    if (!is_id($id_cabang) || !row("SELECT 1 FROM cabang WHERE id_cabang = $1", [$id_cabang])) {
        $err[] = 'Pilih cabang.';
    }
    if (!valid_date($mulai)) {
        $err[] = 'Tanggal mulai tidak valid.';
    }
    if ($selesai !== null && !valid_date($selesai)) {
        $err[] = 'Tanggal selesai tidak valid.';
    }
    if (!$err && $selesai !== null && $selesai < $mulai) {
        $err[] = 'Tanggal selesai tidak boleh lebih awal dari tanggal mulai.';
    }
    if (!$err && ada_overlap($id_karyawan, $mulai, $selesai, $exclude)) {
        $err[] = 'Karyawan ini sudah memiliki penempatan pada periode tersebut. Akhiri penempatan sebelumnya terlebih dahulu, atau gunakan Pindahkan.';
    }
    return $err;
}

// ============================================================
// PROSES AKSI (Create / Update / Delete)
// ============================================================
if ($aksi !== '') {
    try {

        // ---- CREATE / UPDATE ----
        if ($aksi === 'simpan') {
            $id      = $_POST['id'] ?? '';
            $isEdit  = is_id($id);
            $idk     = $_POST['id_karyawan'] ?? '';
            $idc     = $_POST['id_cabang'] ?? '';
            $mulai   = trim($_POST['tanggal_mulai'] ?? '');
            $selesai = trim($_POST['tanggal_selesai'] ?? '');
            $selesai = ($selesai === '') ? null : $selesai;

            if ($isEdit) {
                $cur = row("SELECT id_karyawan FROM penempatan WHERE id_penempatan = $1", [$id]);
                if (!$cur) { flash_set('err', 'Penempatan tidak ditemukan.'); redirect('penempatan.php'); }
                $idk = $cur['id_karyawan'];   // karyawan tidak dapat diganti saat edit
            }

            $errors = cek_penempatan($idk, $idc, $mulai, $selesai, $isEdit ? $id : null);
            if (!$errors) {
                if ($isEdit) {
                    q("UPDATE penempatan SET id_cabang = $1, tanggal_mulai = $2, tanggal_selesai = $3 WHERE id_penempatan = $4",
                      [$idc, $mulai, $selesai, $id]);
                    flash_set('ok', 'Penempatan berhasil diperbarui.');
                } else {
                    q("INSERT INTO penempatan (id_karyawan, id_cabang, tanggal_mulai, tanggal_selesai) VALUES ($1, $2, $3, $4)",
                      [$idk, $idc, $mulai, $selesai]);
                    flash_set('ok', 'Penempatan berhasil ditambahkan.');
                }
                redirect('penempatan.php');
            }
            $mode = 'form';
            $old  = $_POST;
        }

        // ---- UPDATE: MUTASI (tutup penempatan lama + buka yang baru, satu transaksi) ----
        elseif ($aksi === 'pindah') {
            $id     = $_POST['id'] ?? '';
            $tujuan = $_POST['id_cabang'] ?? '';
            $tglm   = trim($_POST['tanggal_mutasi'] ?? '');
            $cur    = is_id($id) ? row("SELECT * FROM penempatan WHERE id_penempatan = $1", [$id]) : null;
            if (!$cur) { flash_set('err', 'Penempatan tidak ditemukan.'); redirect('penempatan.php'); }

            if ($cur['tanggal_selesai'] !== null) {
                $errors[] = 'Hanya penempatan yang masih aktif yang dapat dipindahkan.';
            }
            if (!is_id($tujuan) || !row("SELECT 1 FROM cabang WHERE id_cabang = $1", [$tujuan])) {
                $errors[] = 'Pilih cabang tujuan.';
            } elseif ((string)$tujuan === (string)$cur['id_cabang']) {
                $errors[] = 'Cabang tujuan harus berbeda dari cabang saat ini.';
            }
            if (!valid_date($tglm)) {
                $errors[] = 'Tanggal mutasi tidak valid.';
            } elseif ($tglm <= $cur['tanggal_mulai']) {
                $errors[] = 'Tanggal mutasi harus setelah tanggal mulai penempatan saat ini (' . tgl($cur['tanggal_mulai']) . ').';
            }

            if (!$errors) {
                $akhir = date('Y-m-d', strtotime($tglm . ' -1 day'));
                tx(function () use ($cur, $akhir, $tujuan, $tglm) {
                    q("UPDATE penempatan SET tanggal_selesai = $1 WHERE id_penempatan = $2", [$akhir, $cur['id_penempatan']]);
                    q("INSERT INTO penempatan (id_karyawan, id_cabang, tanggal_mulai, tanggal_selesai) VALUES ($1, $2, $3, NULL)",
                      [$cur['id_karyawan'], $tujuan, $tglm]);
                });
                flash_set('ok', 'Karyawan berhasil dipindahkan. Penempatan lama diakhiri ' . tgl($akhir) . '.');
                redirect('penempatan.php');
            }
            $mode = 'pindah';
            $old  = $_POST;
        }

        // ---- UPDATE: AKHIRI PENEMPATAN (isi tanggal_selesai) ----
        elseif ($aksi === 'akhiri') {
            $id   = $_POST['id'] ?? '';
            $tglx = trim($_POST['tanggal_selesai'] ?? '');
            $cur  = is_id($id) ? row("SELECT * FROM penempatan WHERE id_penempatan = $1", [$id]) : null;
            if (!$cur) { flash_set('err', 'Penempatan tidak ditemukan.'); redirect('penempatan.php'); }

            if ($cur['tanggal_selesai'] !== null) {
                $errors[] = 'Penempatan ini sudah berakhir.';
            }
            if (!valid_date($tglx)) {
                $errors[] = 'Tanggal selesai tidak valid.';
            } elseif ($tglx < $cur['tanggal_mulai']) {
                $errors[] = 'Tanggal selesai tidak boleh lebih awal dari tanggal mulai (' . tgl($cur['tanggal_mulai']) . ').';
            }

            if (!$errors) {
                q("UPDATE penempatan SET tanggal_selesai = $1 WHERE id_penempatan = $2", [$tglx, $id]);
                flash_set('ok', 'Penempatan berhasil diakhiri.');
                redirect('penempatan.php');
            }
            $mode = 'akhiri';
            $old  = $_POST;
        }

        // ---- DELETE (hanya untuk koreksi salah input) ----
        elseif ($aksi === 'hapus') {
            if (is_id($_POST['id'] ?? '')) {
                q("DELETE FROM penempatan WHERE id_penempatan = $1", [$_POST['id']]);
                flash_set('ok', 'Data penempatan berhasil dihapus.');
            }
            redirect('penempatan.php');
        }

    } catch (Throwable $ex) {
        $errors[] = err_db($ex->getMessage());
        $old  = $_POST;
        $mode = ['simpan' => 'form', 'pindah' => 'pindah', 'akhiri' => 'akhiri'][$aksi] ?? 'list';
    }
}

// ============================================================
// AMBIL DATA (READ) SESUAI MODE
// ============================================================
$cabangList = rows("SELECT id_cabang, nama_cabang FROM cabang ORDER BY nama_cabang");

if ($mode === 'form') {
    $fid    = $_GET['id'] ?? $_POST['id'] ?? '';
    $isEdit = is_id($fid);
    $f = [
        'id_karyawan'     => $_GET['karyawan'] ?? '',
        'id_cabang'       => '',
        'tanggal_mulai'   => date('Y-m-d'),
        'tanggal_selesai' => '',
    ];
    $namaKaryawan = '';
    if ($isEdit) {
        $d = row("SELECT p.*, k.nama, k.jabatan FROM penempatan p JOIN karyawan k ON k.id_karyawan = p.id_karyawan WHERE p.id_penempatan = $1", [$fid]);
        if (!$d) { flash_set('err', 'Penempatan tidak ditemukan.'); redirect('penempatan.php'); }
        $f = [
            'id_karyawan'     => $d['id_karyawan'],
            'id_cabang'       => $d['id_cabang'],
            'tanggal_mulai'   => $d['tanggal_mulai'],
            'tanggal_selesai' => (string)$d['tanggal_selesai'],
        ];
        $namaKaryawan = $d['nama'] . ' (' . $d['jabatan'] . ')';
    }
    foreach ($old as $k => $v) {
        if (array_key_exists($k, $f) && !($isEdit && $k === 'id_karyawan')) $f[$k] = $v;
    }
    // hanya karyawan non-pusat yang dapat ditempatkan
    $karyawanList = rows(
        "SELECT id_karyawan, nama, jabatan FROM karyawan
         WHERE jabatan IS NULL OR NOT (jabatan = ANY($1::text[]))
         ORDER BY nama",
        [pg_array(JABATAN_PUSAT)]
    );
} elseif ($mode === 'pindah' || $mode === 'akhiri') {
    $pid = $_GET['id'] ?? $_POST['id'] ?? '';
    $cur = is_id($pid)
        ? row("SELECT p.*, k.nama, k.jabatan, c.nama_cabang
               FROM penempatan p
               JOIN karyawan k ON k.id_karyawan = p.id_karyawan
               JOIN cabang c   ON c.id_cabang = p.id_cabang
               WHERE p.id_penempatan = $1", [$pid])
        : null;
    if (!$cur) { flash_set('err', 'Penempatan tidak ditemukan.'); redirect('penempatan.php'); }
    if ($cur['tanggal_selesai'] !== null && !$old) {
        flash_set('err', 'Penempatan ini sudah berakhir.');
        redirect('penempatan.php');
    }
} else {
    $mode = 'list';
    $fc = $_GET['cabang'] ?? '';
    $fs = $_GET['status'] ?? '';
    $fq = trim($_GET['q'] ?? '');
    $where = [];
    $params = [];
    if (is_id($fc)) { $params[] = $fc; $where[] = 'p.id_cabang = $' . count($params); }
    if ($fs === 'aktif')   $where[] = 'p.tanggal_selesai IS NULL';
    if ($fs === 'selesai') $where[] = 'p.tanggal_selesai IS NOT NULL';
    if ($fq !== '') { $params[] = '%' . $fq . '%'; $where[] = 'k.nama ILIKE $' . count($params); }
    $daftar = rows(
        "SELECT p.id_penempatan, p.id_karyawan, k.nama, k.jabatan, c.nama_cabang, p.tanggal_mulai, p.tanggal_selesai
         FROM penempatan p
         JOIN karyawan k ON k.id_karyawan = p.id_karyawan
         JOIN cabang c   ON c.id_cabang = p.id_cabang"
        . ($where ? ' WHERE ' . implode(' AND ', $where) : '') .
        " ORDER BY (p.tanggal_selesai IS NULL) DESC, c.nama_cabang, k.nama, p.tanggal_mulai DESC",
        $params
    );
}

// ============================================================
// TAMPILAN
// ============================================================
page_start('Penempatan Karyawan', 'penempatan.php');
show_errors($errors);
?>

<?php if ($mode === 'list'): ?>

<div class="top"><h1>Penempatan Karyawan</h1></div>

<form method="GET" class="card tool">
    <label>Cabang
        <select name="cabang">
            <option value="">Semua cabang</option>
            <?php foreach ($cabangList as $c): ?>
                <option value="<?= e($c['id_cabang']) ?>" <?= (string)$fc === (string)$c['id_cabang'] ? 'selected' : '' ?>><?= e($c['nama_cabang']) ?></option>
            <?php endforeach; ?>
        </select>
    </label>
    <label>Status
        <select name="status">
            <option value="">Semua</option>
            <option value="aktif" <?= $fs === 'aktif' ? 'selected' : '' ?>>Aktif</option>
            <option value="selesai" <?= $fs === 'selesai' ? 'selected' : '' ?>>Selesai</option>
        </select>
    </label>
    <label>Cari karyawan
        <input type="text" name="q" placeholder="Nama karyawan" value="<?= e($fq) ?>">
    </label>
    <button class="btn" type="submit">Terapkan</button>
    <a class="btn btn-gray" href="penempatan.php">Reset</a>
    <a class="btn sp" href="penempatan.php?mode=form">+ Tambah Penempatan</a>
</form>

<div class="card">
<table>
    <tr><th>ID</th><th>Karyawan</th><th>Cabang</th><th>Mulai</th><th>Selesai</th><th>Status</th><th>Aksi</th></tr>
    <?php foreach ($daftar as $r): ?>
    <tr>
        <td><?= e($r['id_penempatan']) ?></td>
        <td><a href="karyawan.php?mode=riwayat&id=<?= urlencode($r['id_karyawan']) ?>"><?= e($r['nama']) ?></a> <small><?= e($r['jabatan']) ?></small></td>
        <td><?= e($r['nama_cabang']) ?></td>
        <td><?= e(tgl($r['tanggal_mulai'])) ?></td>
        <td><?= e(tgl($r['tanggal_selesai'])) ?></td>
        <td><?= pill_status($r['tanggal_selesai']) ?></td>
        <td>
            <?php if ($r['tanggal_selesai'] === null): ?>
                <a class="sm b1" href="penempatan.php?mode=pindah&id=<?= urlencode($r['id_penempatan']) ?>">Pindahkan</a>
            <?php endif; ?>
            <a class="sm b2" href="penempatan.php?mode=form&id=<?= urlencode($r['id_penempatan']) ?>">Edit</a>
            <?php if ($r['tanggal_selesai'] === null): ?>
                <a class="sm b3" href="penempatan.php?mode=akhiri&id=<?= urlencode($r['id_penempatan']) ?>">Akhiri</a>
            <?php endif; ?>
            <form class="inline" method="POST" action="penempatan.php"
                  onsubmit="<?= confirm_attr('Hapus data penempatan #' . $r['id_penempatan'] . '? Gunakan hanya untuk koreksi salah input.') ?>">
                <input type="hidden" name="aksi" value="hapus">
                <input type="hidden" name="id" value="<?= e($r['id_penempatan']) ?>">
                <button class="sm b4" type="submit">Hapus</button>
            </form>
        </td>
    </tr>
    <?php endforeach; ?>
    <?php if (!$daftar): ?><tr><td colspan="7">Belum ada data penempatan.</td></tr><?php endif; ?>
</table>
</div>

<?php elseif ($mode === 'form'): ?>

<div class="top"><h1><?= $isEdit ? 'Edit Penempatan' : 'Tambah Penempatan' ?></h1></div>
<div class="card">
    <form method="POST" action="penempatan.php" class="f">
        <input type="hidden" name="aksi" value="simpan">
        <?php if ($isEdit): ?><input type="hidden" name="id" value="<?= e($fid) ?>"><?php endif; ?>

        <label>Karyawan
            <?php if ($isEdit): ?>
                <input type="text" value="<?= e($namaKaryawan) ?>" disabled>
            <?php else: ?>
                <select name="id_karyawan" required>
                    <option value="">-- pilih karyawan --</option>
                    <?php foreach ($karyawanList as $k): ?>
                        <option value="<?= e($k['id_karyawan']) ?>" <?= (string)$f['id_karyawan'] === (string)$k['id_karyawan'] ? 'selected' : '' ?>>
                            <?= e($k['nama']) ?> (<?= e($k['jabatan']) ?>)
                        </option>
                    <?php endforeach; ?>
                </select>
            <?php endif; ?>
        </label>
        <label>Cabang
            <select name="id_cabang" required>
                <option value="">-- pilih cabang --</option>
                <?php foreach ($cabangList as $c): ?>
                    <option value="<?= e($c['id_cabang']) ?>" <?= (string)$f['id_cabang'] === (string)$c['id_cabang'] ? 'selected' : '' ?>><?= e($c['nama_cabang']) ?></option>
                <?php endforeach; ?>
            </select>
        </label>
        <label>Tanggal mulai
            <input type="date" name="tanggal_mulai" value="<?= e($f['tanggal_mulai']) ?>" required>
        </label>
        <label>Tanggal selesai (kosongkan jika masih aktif)
            <input type="date" name="tanggal_selesai" value="<?= e($f['tanggal_selesai']) ?>">
        </label>
        <div>
            <button class="btn" type="submit"><?= $isEdit ? 'Update' : 'Simpan' ?></button>
            <a class="btn btn-gray" href="penempatan.php">Batal</a>
        </div>
    </form>
</div>

<?php elseif ($mode === 'pindah'): ?>

<div class="top"><h1>Pindahkan Karyawan (Mutasi)</h1></div>
<div class="card">
    <form method="POST" action="penempatan.php" class="f">
        <input type="hidden" name="aksi" value="pindah">
        <input type="hidden" name="id" value="<?= e($cur['id_penempatan']) ?>">
        <label>Karyawan
            <input type="text" value="<?= e($cur['nama'] . ' (aktif di ' . $cur['nama_cabang'] . ' sejak ' . tgl($cur['tanggal_mulai']) . ')') ?>" disabled>
        </label>
        <label>Cabang tujuan
            <select name="id_cabang" required>
                <option value="">-- pilih cabang tujuan --</option>
                <?php foreach ($cabangList as $c): if ((string)$c['id_cabang'] === (string)$cur['id_cabang']) continue; ?>
                    <option value="<?= e($c['id_cabang']) ?>" <?= (string)($old['id_cabang'] ?? '') === (string)$c['id_cabang'] ? 'selected' : '' ?>><?= e($c['nama_cabang']) ?></option>
                <?php endforeach; ?>
            </select>
        </label>
        <label>Tanggal mutasi
            <input type="date" name="tanggal_mutasi" value="<?= e($old['tanggal_mutasi'] ?? date('Y-m-d')) ?>" required>
        </label>
        <div>
            <button class="btn" type="submit">Simpan Mutasi</button>
            <a class="btn btn-gray" href="penempatan.php">Batal</a>
        </div>
    </form>
</div>

<?php elseif ($mode === 'akhiri'): ?>

<div class="top"><h1>Akhiri Penempatan</h1></div>
<div class="card">
    <form method="POST" action="penempatan.php" class="f">
        <input type="hidden" name="aksi" value="akhiri">
        <input type="hidden" name="id" value="<?= e($cur['id_penempatan']) ?>">
        <label>Karyawan
            <input type="text" value="<?= e($cur['nama'] . ' - ' . $cur['nama_cabang'] . ' (sejak ' . tgl($cur['tanggal_mulai']) . ')') ?>" disabled>
        </label>
        <label>Tanggal selesai
            <input type="date" name="tanggal_selesai" value="<?= e($old['tanggal_selesai'] ?? date('Y-m-d')) ?>" required>
        </label>
        <div>
            <button class="btn" type="submit">Akhiri Penempatan</button>
            <a class="btn btn-gray" href="penempatan.php">Batal</a>
        </div>
    </form>
</div>

<?php endif; ?>

<?php page_end();

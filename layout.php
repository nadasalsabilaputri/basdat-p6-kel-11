<?php
// ============================================================
// layout.php - Fondasi bersama semua halaman
// (koneksi, konfigurasi bisnis, helper, sidebar + CSS tema kopi)
// Membutuhkan db.php milikmu yang menghasilkan variabel $conn (pg_connect)
// ============================================================
error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once __DIR__ . '/db.php';
if (!isset($conn) || !$conn) {
    die('db.php harus menghasilkan variabel $conn dari pg_connect().');
}
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// ------------------------------------------------------------
// KONFIGURASI BISNIS
// ------------------------------------------------------------
// Tambahan harga PER ITEM (per porsi) untuk cabang tertentu.
// Fase 1: Rumah HS berharga lebih tinggi. Harga satuan = harga_standar + tambahan.
const MARKUP_HARGA = ['HS Rumah' => 1000];

// Jabatan karyawan pusat: tidak ditempatkan di cabang (Fase 1)
const JABATAN_PUSAT = ['Owner', 'Manajer Keuangan', 'Manajer Area', 'Kepala Gudang'];

// ------------------------------------------------------------
// HELPER UMUM
// ------------------------------------------------------------
function e($s) {
    return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8');
}
function rupiah($n) {
    return 'Rp ' . number_format((float)$n, 0, ',', '.');
}
function angka($n) {
    $s = number_format((float)$n, 2, ',', '.');
    return rtrim(rtrim($s, '0'), ',');
}
function is_id($v) {
    return ctype_digit((string)$v);
}
function valid_date($s) {
    $s = (string)$s;
    $d = DateTime::createFromFormat('Y-m-d', $s);
    return $d && $d->format('Y-m-d') === $s;
}
function tgl($s) {
    if (!$s) return '-';
    $bulan = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
    $t = strtotime($s);
    return date('d', $t) . ' ' . $bulan[(int)date('n', $t) - 1] . ' ' . date('Y', $t);
}
function waktu($s) {
    return tgl($s) . ' ' . date('H:i', strtotime($s));
}
function redirect($url) {
    header('Location: ' . $url);
    exit;
}
// atribut onsubmit confirm() yang aman terhadap tanda kutip
function confirm_attr($msg) {
    return e('return confirm(' . json_encode($msg, JSON_UNESCAPED_UNICODE) . ');');
}
function flash_set($type, $text) {
    $_SESSION['flash'] = ['type' => $type, 'text' => $text];
}
function flash_get() {
    if (!isset($_SESSION['flash'])) return '';
    $f = $_SESSION['flash'];
    unset($_SESSION['flash']);
    $cls = $f['type'] === 'ok' ? 'flash-ok' : 'flash-err';
    return "<div class='flash $cls'>" . e($f['text']) . "</div>";
}
function show_errors($errors) {
    foreach ($errors as $er) {
        echo "<div class='flash flash-err'>" . e($er) . "</div>";
    }
}
// array PHP -> literal array PostgreSQL ( {"a","b"} )
function pg_array($items) {
    return '{' . implode(',', array_map(function ($s) {
        return '"' . str_replace(['\\', '"'], ['\\\\', '\\"'], $s) . '"';
    }, $items)) . '}';
}

// ------------------------------------------------------------
// HELPER DATABASE (pg_query_params / prepared statement)
// ------------------------------------------------------------
function q($sql, $params = []) {
    global $conn;
    $res = @pg_query_params($conn, $sql, $params);
    if ($res === false) {
        throw new RuntimeException(pg_last_error($conn));
    }
    return $res;
}
function rows($sql, $params = []) {
    $r = pg_fetch_all(q($sql, $params));
    return $r ? $r : [];
}
function row($sql, $params = []) {
    $r = pg_fetch_assoc(q($sql, $params));
    return $r ? $r : null;
}
function val($sql, $params = []) {
    $r = pg_fetch_row(q($sql, $params));
    return $r ? $r[0] : null;
}
// jalankan beberapa query dalam satu transaksi
function tx($fn) {
    global $conn;
    q('BEGIN');
    try {
        $r = $fn();
        q('COMMIT');
        return $r;
    } catch (Throwable $e) {
        @pg_query($conn, 'ROLLBACK');
        throw $e;
    }
}
function err_db($msg) {
    $first = trim((string)strtok((string)$msg, "\n"));
    $first = preg_replace('/^ERROR:\s*/', '', $first);
    if (stripos($first, 'duplicate key') !== false) {
        return 'Data sudah ada: nilai tersebut harus unik.';
    }
    return 'Gagal memproses data: ' . $first;
}

// ------------------------------------------------------------
// LOGIKA PENEMPATAN <-> KASIR
// ------------------------------------------------------------
// Data penempatan untuk dropdown kasir dinamis
function get_penempatan() {
    return rows(
        "SELECT pn.id_karyawan, pn.id_cabang, pn.tanggal_mulai, pn.tanggal_selesai, k.nama, k.jabatan
         FROM penempatan pn
         JOIN karyawan k ON k.id_karyawan = pn.id_karyawan
         ORDER BY k.nama"
    );
}
// Kasir sah jika pada tanggal pesanan ia ditempatkan di cabang tsb
function kasir_valid($id_karyawan, $id_cabang, $tanggal) {
    $tgl = date('Y-m-d', strtotime($tanggal));
    return (bool)val(
        "SELECT 1 FROM penempatan
         WHERE id_karyawan = $1 AND id_cabang = $2
           AND tanggal_mulai <= $3::date
           AND (tanggal_selesai IS NULL OR tanggal_selesai >= $3::date)
         LIMIT 1",
        [$id_karyawan, $id_cabang, $tgl]
    );
}
// Skrip dropdown kasir: hanya karyawan yang ditempatkan di cabang terpilih
// pada tanggal pesanan. Butuh elemen berid: cabang, kasir, waktu.
function kasir_js($penempatan, $selected) { ?>
<script>
(function () {
    var P = <?= json_encode($penempatan, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
    var selected = <?= json_encode((string)$selected) ?>;
    var cabang = document.getElementById('cabang');
    var kasir  = document.getElementById('kasir');
    var waktu  = document.getElementById('waktu');

    function refreshKasir() {
        var c = cabang.value;
        var w = waktu.value ? waktu.value.slice(0, 10) : '';
        var keep = kasir.value || selected;
        var seen = {};
        var opts = [];

        P.forEach(function (p) {
            if (String(p.id_cabang) !== c || seen[p.id_karyawan]) return;
            if (w && (p.tanggal_mulai > w || (p.tanggal_selesai !== null && p.tanggal_selesai < w))) return;
            seen[p.id_karyawan] = true;
            var o = document.createElement('option');
            o.value = p.id_karyawan;
            o.textContent = p.nama + (p.jabatan ? ' (' + p.jabatan + ')' : '');
            opts.push(o);
        });

        kasir.innerHTML = '';
        var first = document.createElement('option');
        first.value = '';
        if (!c)                 first.textContent = '-- pilih cabang dulu --';
        else if (!opts.length)  first.textContent = 'Tidak ada kasir aktif di cabang ini';
        else                    first.textContent = '-- pilih kasir --';
        kasir.appendChild(first);

        opts.forEach(function (o) {
            if (o.value === String(keep)) o.selected = true;
            kasir.appendChild(o);
        });
    }

    cabang.addEventListener('change', refreshKasir);
    waktu.addEventListener('change', refreshKasir);
    refreshKasir();
})();
</script>
<?php }

// ------------------------------------------------------------
// TAMPILAN: sidebar + CSS tema kopi
// ------------------------------------------------------------
function pill_status($selesai) {
    return $selesai === null || $selesai === ''
        ? '<span class="pill ok">Aktif</span>'
        : '<span class="pill end">Selesai</span>';
}

function page_start($judul, $aktif) {
    $menu = [
        'index.php'      => 'Dashboard',
        'penempatan.php' => 'Penempatan',
        'karyawan.php'   => 'Karyawan',
        'cabang.php'     => 'Cabang',
        'menu.php'       => 'Menu',
        'pesanan.php'    => 'Pesanan (Simulasi)',
        'pengadaan.php'  => 'Pengadaan Bahan',
        'laporan.php'    => 'Laporan Penjualan',
    ];
    ?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($judul) ?> - Warkop HS</title>
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600&display=swap" rel="stylesheet">
<style>
*{box-sizing:border-box}
body{margin:0}
.app{display:grid;grid-template-columns:220px 1fr;min-height:100vh;font-family:Poppins,Arial,sans-serif;background:#f7f1e8;color:#2f1f14;font-size:13px}
.side{background:#3e2418;color:#fff;padding:24px 16px;display:flex;flex-direction:column;gap:6px}
.brand{font-size:20px;font-weight:600;margin:0 8px 24px}
.nav{padding:12px 16px;border-radius:24px 0 0 24px;margin-right:-16px;display:flex;gap:12px;align-items:center;color:#f1e3d0;text-decoration:none}
.nav i{width:14px;height:14px;border:2px solid currentColor;border-radius:4px;flex:none}
.nav.on{background:#f7f1e8;color:#6b3f1f;font-weight:500}
.main{padding:24px 32px;display:grid;gap:20px;align-content:start;min-width:0}
.top{display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap}
.top h1{margin:0;font-size:20px;color:#6b3f1f}
.chip{background:#fff;border-radius:20px;padding:8px 16px;box-shadow:0 2px 8px rgba(62,36,24,.14)}
.card{background:#fff;border-radius:14px;padding:18px 20px;box-shadow:0 4px 14px rgba(62,36,24,.14);overflow-x:auto}
.card h3{margin:0 0 14px;font-size:14px;color:#6b3f1f}
.grid2{display:grid;grid-template-columns:1fr 1fr;gap:20px}
.r1{display:grid;grid-template-columns:2fr 1fr;gap:20px}
.r2{display:grid;grid-template-columns:1fr 1.6fr;gap:20px}
.r3{display:grid;grid-template-columns:2fr 1fr;gap:20px}
.tool{display:flex;gap:12px;align-items:flex-end;flex-wrap:wrap}
.tool label,.f label{display:grid;gap:4px;font-size:11px;color:#6b5a4a}
.f{display:grid;gap:12px;max-width:480px}
select,input{padding:8px 10px;border:1px solid #d6c3a8;border-radius:8px;font:inherit;background:#fff;min-width:150px;color:#2f1f14}
.f select,.f input{width:100%}
.btn,a.btn{background:#7b4a2a;color:#fff;border:0;border-radius:8px;padding:9px 16px;font:inherit;font-weight:500;cursor:pointer;text-decoration:none;display:inline-block}
.btn-gray{background:#7a6a5a}
.sp{margin-left:auto}
table{width:100%;border-collapse:collapse}
th{text-align:left;background:#efe3d3;padding:10px;font-weight:500;color:#6b5a4a;white-space:nowrap}
td{padding:9px 10px;border-bottom:1px solid #eee2d0;vertical-align:top}
tr.total td{font-weight:600;background:#faf6f1}
.pill{padding:3px 12px;border-radius:12px;font-size:11px;font-weight:500;white-space:nowrap}
.ok{background:#d9f5ec;color:#0f6b52}.end{background:#eee6da;color:#5a4a3c}
.sm,a.sm{border:0;border-radius:6px;padding:5px 9px;font:inherit;font-size:11px;color:#fff;margin:0 3px 3px 0;cursor:pointer;text-decoration:none;display:inline-block}
.b1{background:#2a7f62}.b2{background:#a86a00}.b3{background:#7b4a2a}.b4{background:#c0392b}
form.inline{display:inline}
small,.muted{color:#6b5a4a}
.flash{padding:10px 14px;border-radius:8px}
.flash-ok{background:#d4edda;color:#155724}.flash-err{background:#f8d7da;color:#721c24}
.ban{background:#7b4a2a;color:#fff;display:flex;flex-direction:column;justify-content:center;gap:6px}
.ban h2{margin:0;font-size:18px}.ban p{margin:0;max-width:440px;line-height:1.6;color:#f7ece0}
.stats{display:grid;gap:14px}
.stat{display:flex;flex-direction:column;gap:2px;justify-content:center}
.stat b{font-size:28px}.s1{background:#f2c078}.s2{background:#d99a6c}
.donut{display:flex;gap:18px;align-items:center;flex-wrap:wrap}
.ring{width:130px;height:130px;border-radius:50%;display:grid;place-items:center;flex:none}
.ring span{width:78px;height:78px;border-radius:50%;background:#fff;display:grid;place-items:center;font-weight:600;font-size:20px}
.lg{display:grid;gap:6px;font-size:12px}.lg b{display:inline-block;width:10px;height:10px;border-radius:2px;margin-right:8px}
.bars{display:flex;gap:18px;align-items:flex-end;height:150px}
.bar{flex:1;display:flex;flex-direction:column;align-items:center;gap:6px;justify-content:flex-end;font-size:11px;text-align:center}
.bar div{width:100%;border-radius:8px 8px 0 0;background:#7b4a2a}
.li{display:flex;justify-content:space-between;padding:9px 0;border-bottom:1px solid #eee2d0;gap:10px}
@media(max-width:900px){
 .app{grid-template-columns:1fr}
 .side{flex-direction:row;flex-wrap:wrap;padding:12px}
 .brand{width:100%;margin:0 0 6px}
 .nav{border-radius:20px;margin:0;padding:8px 14px}
 .main{padding:16px}
 .r1,.r2,.r3,.grid2{grid-template-columns:1fr}
}
</style>
</head>
<body>
<div class="app">
<aside class="side">
<div class="brand">Warkop HS</div>
<?php foreach ($menu as $file => $label): ?>
<a class="nav<?= $file === $aktif ? ' on' : '' ?>" href="<?= e($file) ?>"><i></i><?= e($label) ?></a>
<?php endforeach; ?>
</aside>
<main class="main">
<?= flash_get() ?>
<?php
}

function page_end() { ?>
</main>
</div>
</body>
</html>
<?php }

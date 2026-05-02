<?php
include "koneksi.php";

// ── Filter Periode ──
$bulan  = isset($_GET['bulan'])  ? (int)$_GET['bulan']  : (int)date('m');
$tahun  = isset($_GET['tahun'])  ? (int)$_GET['tahun']  : (int)date('Y');
$dari   = isset($_GET['dari'])   ? $_GET['dari']   : date('Y-m-01');
$sampai = isset($_GET['sampai']) ? $_GET['sampai'] : date('Y-m-d');
$mode   = isset($_GET['mode'])   ? $_GET['mode']   : 'bulanan'; // bulanan | custom

if ($mode === 'bulanan') {
  $dari   = sprintf('%04d-%02d-01', $tahun, $bulan);
  $sampai = date('Y-m-t', strtotime($dari));
}

$dari_esc   = mysqli_real_escape_string($conn, $dari);
$sampai_esc = mysqli_real_escape_string($conn, $sampai);

// ── Ringkasan Transaksi ──
$res = mysqli_query($conn,
  "SELECT COUNT(*) AS jumlah, COALESCE(SUM(total),0) AS pendapatan,
          COALESCE(SUM(bayar),0) AS total_bayar,
          COALESCE(SUM(kembalian),0) AS total_kembalian
   FROM transaksi
   WHERE DATE(tanggal) BETWEEN '$dari_esc' AND '$sampai_esc'"
);
$ringkasan = $res ? mysqli_fetch_assoc($res) : ['jumlah'=>0,'pendapatan'=>0,'total_bayar'=>0,'total_kembalian'=>0];

// ── Transaksi per Hari (grafik) ──
$resHarian = mysqli_query($conn,
  "SELECT DATE(tanggal) AS tgl, COUNT(*) AS jumlah, SUM(total) AS pendapatan
   FROM transaksi
   WHERE DATE(tanggal) BETWEEN '$dari_esc' AND '$sampai_esc'
   GROUP BY DATE(tanggal) ORDER BY tgl ASC"
);
$harian = [];
if ($resHarian) while ($row = mysqli_fetch_assoc($resHarian)) $harian[] = $row;

// ── Top 5 Barang Terlaris (dari detail_transaksi jika ada, fallback ke barang) ──
// ── Top 5 Barang Terlaris ──
// Deteksi nama kolom qty & subtotal secara otomatis dari tabel detail_transaksi
$topBarang = [];
$colQty      = 'jumlah';   // default fallback
$colSubtotal = 'subtotal'; // default fallback
$colIdBarang = 'id_barang';
$colIdTrx    = 'id_transaksi';

$resCols = mysqli_query($conn, "SHOW COLUMNS FROM detail_transaksi");
if ($resCols) {
  $cols = [];
  while ($c = mysqli_fetch_assoc($resCols)) $cols[] = strtolower($c['Field']);

  // Cari kolom qty
  foreach (['qty','jumlah','kuantitas','quantity','amount'] as $try) {
    if (in_array($try, $cols)) { $colQty = $try; break; }
  }
  // Cari kolom subtotal
  foreach (['subtotal','sub_total','total_harga','harga_total','total'] as $try) {
    if (in_array($try, $cols)) { $colSubtotal = $try; break; }
  }
  // Cari kolom id_barang
  foreach (['id_barang','barang_id','id_produk','produk_id'] as $try) {
    if (in_array($try, $cols)) { $colIdBarang = $try; break; }
  }
  // Cari kolom id_transaksi
  foreach (['id_transaksi','transaksi_id','id_trx'] as $try) {
    if (in_array($try, $cols)) { $colIdTrx = $try; break; }
  }

  $resTop = mysqli_query($conn,
    "SELECT b.nama_barang,
            SUM(d.`$colQty`) AS total_qty,
            SUM(d.`$colSubtotal`) AS total_omzet
     FROM detail_transaksi d
     JOIN barang b ON d.`$colIdBarang` = b.id
     JOIN transaksi t ON d.`$colIdTrx` = t.id_transaksi
     WHERE DATE(t.tanggal) BETWEEN '$dari_esc' AND '$sampai_esc'
     GROUP BY d.`$colIdBarang`
     ORDER BY total_qty DESC LIMIT 5"
  );
  if ($resTop) while ($row = mysqli_fetch_assoc($resTop)) $topBarang[] = $row;
}

// ── Semua Transaksi Periode Ini ──
// Deteksi primary key tabel users otomatis
$pkCheck  = mysqli_query($conn, "SHOW COLUMNS FROM users LIKE 'id'");
$usersPK  = (mysqli_num_rows($pkCheck) > 0) ? 'id' : 'id_user';

$resTransaksi = mysqli_query($conn,
  "SELECT t.*, u.username
   FROM transaksi t
   LEFT JOIN users u ON t.user_id = u.$usersPK
   WHERE DATE(t.tanggal) BETWEEN '$dari_esc' AND '$sampai_esc'
   ORDER BY t.tanggal DESC"
);
// fallback tanpa join jika masih gagal
if (!$resTransaksi) {
  $resTransaksi = mysqli_query($conn,
    "SELECT t.*, NULL AS username
     FROM transaksi t
     WHERE DATE(t.tanggal) BETWEEN '$dari_esc' AND '$sampai_esc'
     ORDER BY t.tanggal DESC"
  );
}
$transaksis = [];
if ($resTransaksi) while ($row = mysqli_fetch_assoc($resTransaksi)) $transaksis[] = $row;

// ── Stok Menipis ──
$resMenipis = mysqli_query($conn, "SELECT nama_barang, stok FROM barang WHERE stok < 10 ORDER BY stok ASC");
$stokMenipis = [];
if ($resMenipis) while ($row = mysqli_fetch_assoc($resMenipis)) $stokMenipis[] = $row;

// ── Total Barang ──
$resTotal = mysqli_query($conn, "SELECT COUNT(*) FROM barang");
$totalBarang = $resTotal ? mysqli_fetch_row($resTotal)[0] : 0;

// ── Helper Format Rupiah ──
function fmtRp($n) {
  if ($n >= 1e9) return 'Rp ' . number_format($n/1e9,1,',','.').'M';
  if ($n >= 1e6) return 'Rp ' . number_format($n/1e6,1,',','.').'Jt';
  return 'Rp ' . number_format($n,0,',','.');
}

// ── Nama Bulan ──
$namaBulan = ['','Januari','Februari','Maret','April','Mei','Juni','Juli','Agustus','September','Oktober','November','Desember'];
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8"/>
<meta name="viewport" content="width=device-width, initial-scale=1.0"/>
<title>Laporan — MiniKasir</title>
<link href="https://fonts.googleapis.com/css2?family=Playfair+Display:ital,wght@0,400;0,700;1,400&family=Outfit:wght@300;400;500;600&display=swap" rel="stylesheet"/>
<style>
*,*::before,*::after{box-sizing:border-box;margin:0;padding:0}
:root{
  --bg:#080b12;--bg2:#0d1119;
  --surface:rgba(255,255,255,0.03);--surface2:rgba(255,255,255,0.055);
  --border:rgba(255,255,255,0.07);
  --accent:#63b3ed;--accent2:#7ee8a2;--accent3:#f6ad55;--accent4:#fc8181;
  --text:#e2e8f0;--muted:#718096;--sidebar-w:240px;
}
html,body{height:100%;font-family:'Outfit',sans-serif;background:var(--bg);color:var(--text);overflow:hidden;}
.mesh{position:fixed;inset:0;z-index:0;pointer-events:none;}
.mesh canvas{position:absolute;inset:0;width:100%;height:100%;}
.shell{position:relative;z-index:10;display:flex;height:100vh;width:100%;}

/* SIDEBAR */
.sidebar{width:var(--sidebar-w);min-width:var(--sidebar-w);height:100vh;background:rgba(8,11,18,0.95);border-right:1px solid var(--border);display:flex;flex-direction:column;position:relative;overflow:hidden;backdrop-filter:blur(20px);animation:slideIn 0.6s cubic-bezier(0.22,1,0.36,1) both;}
.sidebar::before{content:'';position:absolute;top:-100px;left:-80px;width:260px;height:260px;background:radial-gradient(circle,rgba(99,179,237,0.08) 0%,transparent 65%);pointer-events:none;}
.sidebar::after{content:'';position:absolute;bottom:-80px;right:-60px;width:200px;height:200px;background:radial-gradient(circle,rgba(126,232,162,0.06) 0%,transparent 65%);pointer-events:none;}
.brand{padding:1.8rem 1.5rem 1.4rem;border-bottom:1px solid var(--border);}
.brand-tag{font-size:0.6rem;letter-spacing:0.3em;text-transform:uppercase;color:var(--accent);opacity:0.7;margin-bottom:0.3rem;}
.brand-name{font-family:'Playfair Display',serif;font-size:1.35rem;font-weight:700;color:var(--text);line-height:1.1;}
.brand-name em{font-style:italic;color:var(--accent);}
.nav{flex:1;padding:1.2rem 0.75rem;display:flex;flex-direction:column;gap:0.2rem;overflow-y:auto;}
.nav-label{font-size:0.6rem;letter-spacing:0.25em;text-transform:uppercase;color:var(--muted);padding:0.6rem 0.75rem 0.3rem;opacity:0.6;}
.nav-item{display:flex;align-items:center;gap:0.75rem;padding:0.7rem 0.9rem;border-radius:10px;text-decoration:none;font-size:0.82rem;font-weight:400;color:var(--muted);transition:all 0.2s;position:relative;}
.nav-item:hover{background:rgba(255,255,255,0.05);color:var(--text);}
.nav-item.active{background:rgba(99,179,237,0.1);color:var(--accent);border:1px solid rgba(99,179,237,0.15);}
.nav-item.active::before{content:'';position:absolute;left:0;top:20%;bottom:20%;width:2px;border-radius:2px;background:var(--accent);box-shadow:0 0 8px var(--accent);}
.nav-icon{width:18px;height:18px;display:flex;align-items:center;justify-content:center;font-size:0.95rem;flex-shrink:0;}
.nav-badge{margin-left:auto;background:rgba(99,179,237,0.15);color:var(--accent);font-size:0.6rem;padding:0.15rem 0.45rem;border-radius:100px;font-weight:500;}
.sidebar-footer{padding:1rem 0.75rem;border-top:1px solid var(--border);}
.user-card{display:flex;align-items:center;gap:0.75rem;padding:0.7rem 0.75rem;border-radius:10px;background:var(--surface2);border:1px solid var(--border);}
.avatar{width:32px;height:32px;border-radius:50%;background:linear-gradient(135deg,var(--accent),#4facde);display:flex;align-items:center;justify-content:center;font-size:0.75rem;font-weight:600;color:#08131f;flex-shrink:0;}
.user-info{flex:1;overflow:hidden;}
.user-name{font-size:0.78rem;font-weight:500;color:var(--text);white-space:nowrap;overflow:hidden;text-overflow:ellipsis;}
.user-role{font-size:0.65rem;color:var(--muted);}
.logout-btn{color:var(--muted);text-decoration:none;font-size:0.85rem;transition:color 0.2s;}
.logout-btn:hover{color:var(--accent4);}

/* MAIN */
.main{flex:1;height:100vh;overflow-y:auto;display:flex;flex-direction:column;}
.topbar{display:flex;align-items:center;justify-content:space-between;padding:1.2rem 2rem;border-bottom:1px solid var(--border);background:rgba(8,11,18,0.6);backdrop-filter:blur(20px);position:sticky;top:0;z-index:50;animation:fadeDown 0.5s 0.1s both;}
.topbar-left h1{font-family:'Playfair Display',serif;font-size:1.3rem;font-weight:400;color:var(--text);}
.topbar-left p{font-size:0.75rem;color:var(--muted);margin-top:0.1rem;}
.topbar-right{display:flex;align-items:center;gap:0.75rem;}
.topbar-btn{display:flex;align-items:center;gap:0.5rem;padding:0.55rem 1.1rem;border-radius:8px;font-size:0.78rem;font-family:'Outfit',sans-serif;font-weight:500;cursor:pointer;transition:all 0.2s;border:none;text-decoration:none;}
.topbar-btn.ghost{background:var(--surface2);border:1px solid var(--border);color:var(--muted);}
.topbar-btn.ghost:hover{color:var(--text);border-color:rgba(255,255,255,0.15);}
.topbar-btn.primary{background:linear-gradient(135deg,var(--accent),#4facde);color:#08131f;}
.topbar-btn.primary:hover{transform:translateY(-1px);box-shadow:0 6px 20px rgba(99,179,237,0.3);}
.content{padding:2rem;flex:1;}

/* STATS */
.stats-row{display:flex;gap:1rem;margin-bottom:1.75rem;animation:fadeUp 0.5s 0.15s both;}
.mini-stat{background:var(--surface);border:1px solid var(--border);border-radius:12px;padding:1rem 1.3rem;display:flex;align-items:center;gap:0.85rem;flex:1;transition:border-color 0.2s,transform 0.2s;}
.mini-stat:hover{border-color:rgba(255,255,255,0.12);transform:translateY(-1px);}
.mini-stat-icon{width:34px;height:34px;border-radius:9px;display:flex;align-items:center;justify-content:center;font-size:0.95rem;flex-shrink:0;}
.mini-stat.blue .mini-stat-icon{background:rgba(99,179,237,0.12);}
.mini-stat.green .mini-stat-icon{background:rgba(126,232,162,0.12);}
.mini-stat.orange .mini-stat-icon{background:rgba(246,173,85,0.12);}
.mini-stat.red .mini-stat-icon{background:rgba(252,129,129,0.12);}
.mini-stat-val{font-family:'Playfair Display',serif;font-size:1.4rem;font-weight:700;line-height:1;}
.mini-stat.blue .mini-stat-val{color:var(--accent);}
.mini-stat.green .mini-stat-val{color:var(--accent2);}
.mini-stat.orange .mini-stat-val{color:var(--accent3);}
.mini-stat.red .mini-stat-val{color:var(--accent4);}
.mini-stat-label{font-size:0.7rem;color:var(--muted);margin-top:0.2rem;}

/* FILTER */
.filter-bar{background:var(--surface);border:1px solid var(--border);border-radius:12px;padding:1rem 1.5rem;margin-bottom:1.25rem;display:flex;align-items:center;gap:1rem;flex-wrap:wrap;animation:fadeUp 0.5s 0.2s both;}
.filter-label{font-size:0.7rem;letter-spacing:0.08em;text-transform:uppercase;color:var(--muted);font-weight:500;white-space:nowrap;}
.filter-input,.filter-select{background:var(--surface2);border:1px solid var(--border);border-radius:8px;padding:0.45rem 0.75rem;font-size:0.78rem;font-family:'Outfit',sans-serif;color:var(--text);outline:none;transition:border-color 0.2s;}
.filter-input:focus,.filter-select:focus{border-color:rgba(99,179,237,0.4);}
.filter-select option{background:var(--bg2);color:var(--text);}
.filter-btn{padding:0.45rem 1rem;border-radius:8px;font-size:0.78rem;font-family:'Outfit',sans-serif;font-weight:500;cursor:pointer;background:linear-gradient(135deg,var(--accent),#4facde);color:#08131f;border:none;transition:all 0.2s;}
.filter-btn:hover{transform:translateY(-1px);box-shadow:0 4px 15px rgba(99,179,237,0.3);}
.filter-reset{padding:0.45rem 0.85rem;border-radius:8px;font-size:0.78rem;font-family:'Outfit',sans-serif;color:var(--muted);background:var(--surface2);border:1px solid var(--border);text-decoration:none;transition:all 0.2s;}
.filter-reset:hover{color:var(--text);}
.mode-tab{display:flex;gap:0.25rem;background:var(--surface2);padding:0.2rem;border-radius:8px;border:1px solid var(--border);}
.mode-tab a{padding:0.3rem 0.75rem;border-radius:6px;font-size:0.73rem;text-decoration:none;color:var(--muted);transition:all 0.2s;}
.mode-tab a.active{background:rgba(99,179,237,0.15);color:var(--accent);}

/* GRID */
.lap-grid{display:grid;grid-template-columns:1fr 300px;gap:1.25rem;margin-bottom:1.25rem;animation:fadeUp 0.5s 0.25s both;}

/* CHART */
.chart-card{background:var(--surface);border:1px solid var(--border);border-radius:14px;overflow:hidden;}
.card-head{display:flex;align-items:center;justify-content:space-between;padding:1.1rem 1.5rem;border-bottom:1px solid var(--border);}
.card-head h3{font-family:'Playfair Display',serif;font-size:0.95rem;font-weight:400;color:var(--text);}
.card-head p{font-size:0.72rem;color:var(--muted);margin-top:0.1rem;}
.chart-wrap{padding:1.25rem 1.5rem;}
.bar-chart{display:flex;align-items:flex-end;gap:4px;height:140px;overflow-x:auto;padding-bottom:0.5rem;}
.bar-item{display:flex;flex-direction:column;align-items:center;gap:4px;flex:1;min-width:28px;}
.bar-fill{width:100%;border-radius:4px 4px 0 0;background:linear-gradient(180deg,rgba(99,179,237,0.7),rgba(99,179,237,0.2));transition:height 0.6s cubic-bezier(0.22,1,0.36,1);min-height:2px;}
.bar-fill:hover{background:linear-gradient(180deg,var(--accent),rgba(99,179,237,0.4));}
.bar-label{font-size:0.55rem;color:var(--muted);white-space:nowrap;}
.empty-chart{text-align:center;padding:2.5rem 1rem;color:var(--muted);font-size:0.82rem;}

/* TOP BARANG */
.top-card{background:var(--surface);border:1px solid var(--border);border-radius:14px;overflow:hidden;}
.top-list{padding:0.5rem 0;}
.top-item{display:flex;align-items:center;gap:0.85rem;padding:0.75rem 1.25rem;border-bottom:1px solid rgba(255,255,255,0.03);transition:background 0.15s;}
.top-item:last-child{border-bottom:none;}
.top-item:hover{background:rgba(255,255,255,0.02);}
.top-rank{width:22px;height:22px;border-radius:6px;display:flex;align-items:center;justify-content:center;font-size:0.65rem;font-weight:600;flex-shrink:0;}
.top-rank.r1{background:rgba(246,173,85,0.15);color:var(--accent3);}
.top-rank.r2{background:rgba(255,255,255,0.07);color:var(--muted);}
.top-rank.r3{background:rgba(246,173,85,0.07);color:#c67c2a;}
.top-rank.r4,.top-rank.r5{background:var(--surface2);color:var(--muted);}
.top-name{flex:1;font-size:0.8rem;font-weight:500;color:var(--text);}
.top-qty{font-size:0.72rem;color:var(--muted);}
.top-empty{text-align:center;padding:2rem 1rem;color:var(--muted);font-size:0.8rem;}

/* STOK MENIPIS */
.menipis-card{background:var(--surface);border:1px solid rgba(252,129,129,0.15);border-radius:14px;overflow:hidden;animation:fadeUp 0.5s 0.3s both;}
.menipis-list{padding:0.5rem 0;}
.menipis-item{display:flex;align-items:center;justify-content:space-between;padding:0.7rem 1.25rem;border-bottom:1px solid rgba(255,255,255,0.03);}
.menipis-item:last-child{border-bottom:none;}
.menipis-name{font-size:0.8rem;font-weight:500;color:var(--text);}
.menipis-stok{font-size:0.72rem;font-weight:600;color:var(--accent4);background:rgba(252,129,129,0.08);padding:0.18rem 0.55rem;border-radius:100px;border:1px solid rgba(252,129,129,0.15);}

/* TABLE */
.table-card{background:var(--surface);border:1px solid var(--border);border-radius:14px;overflow:hidden;animation:fadeUp 0.5s 0.35s both;}
.table-head{display:flex;align-items:center;justify-content:space-between;padding:1.1rem 1.5rem;border-bottom:1px solid var(--border);gap:1rem;flex-wrap:wrap;}
.table-head h3{font-family:'Playfair Display',serif;font-size:0.95rem;font-weight:400;color:var(--text);}
.table-head p{font-size:0.72rem;color:var(--muted);margin-top:0.1rem;}
table{width:100%;border-collapse:collapse;}
thead tr{border-bottom:1px solid var(--border);}
th{padding:0.7rem 1.2rem;text-align:left;font-size:0.62rem;letter-spacing:0.12em;text-transform:uppercase;color:var(--muted);font-weight:500;}
td{padding:0.78rem 1.2rem;font-size:0.81rem;color:var(--text);border-bottom:1px solid var(--border);}
tbody tr:last-child td{border-bottom:none;}
tbody tr{transition:background 0.15s;}
tbody tr:hover{background:rgba(255,255,255,0.025);}
.td-muted{color:var(--muted);font-size:0.74rem;}
.td-green{color:var(--accent2);font-family:'Playfair Display',serif;}
.td-blue{color:var(--accent);font-family:'Playfair Display',serif;}
.td-orange{color:var(--accent3);font-family:'Playfair Display',serif;}
.kasir-badge{display:inline-flex;align-items:center;gap:0.35rem;font-size:0.72rem;padding:0.18rem 0.55rem;border-radius:100px;background:var(--surface2);border:1px solid var(--border);color:var(--muted);}
.empty-state{text-align:center;padding:3rem 1rem;color:var(--muted);font-size:0.82rem;}
.table-footer{display:flex;gap:2rem;padding:0.85rem 1.5rem;border-top:1px solid var(--border);background:rgba(255,255,255,0.015);}
.tfoot-item{font-size:0.75rem;color:var(--muted);}

@keyframes slideIn{from{opacity:0;transform:translateX(-20px);}to{opacity:1;transform:translateX(0);}}
@keyframes fadeDown{from{opacity:0;transform:translateY(-12px);}to{opacity:1;transform:translateY(0);}}
@keyframes fadeUp{from{opacity:0;transform:translateY(16px);}to{opacity:1;transform:translateY(0);}}
.main::-webkit-scrollbar{width:4px;}
.main::-webkit-scrollbar-track{background:transparent;}
.main::-webkit-scrollbar-thumb{background:rgba(99,179,237,0.2);border-radius:4px;}
@media(max-width:1100px){.lap-grid{grid-template-columns:1fr;}}
@media(max-width:720px){.sidebar{display:none;}.content{padding:1rem;}.topbar{padding:1rem 1.25rem;}.stats-row{flex-wrap:wrap;}}
</style>
</head>
<body>

<div class="mesh"><canvas id="c"></canvas></div>

<div class="shell">

  <!-- SIDEBAR -->
  <aside class="sidebar">
    <div class="brand">
      <div class="brand-tag">✦ Admin Panel</div>
      <div class="brand-name">Mini<em>Kasir</em></div>
    </div>
    <nav class="nav">
      <div class="nav-label">Utama</div>
      <a href="admin.php" class="nav-item">
        <span class="nav-icon">⬡</span> Dashboard
      </a>
      <a href="barang.php" class="nav-item">
        <span class="nav-icon">◈</span> Kelola Barang
        <span class="nav-badge"><?= $totalBarang ?></span>
      </a>
      <a href="transaksi.php" class="nav-item">
        <span class="nav-icon">◎</span> Transaksi
      </a>
      <a href="laporan.php" class="nav-item active">
        <span class="nav-icon">◉</span> Laporan
      </a>
      <div class="nav-label" style="margin-top:0.5rem;">Pengaturan</div>
    
      <a href="pengaturan.php" class="nav-item">
        <span class="nav-icon">⊕</span> Pengaturan
      </a>
    </nav>
    <div class="sidebar-footer">
      <div class="user-card">
        <div class="avatar">A</div>
        <div class="user-info">
          <div class="user-name">Administrator</div>
          <div class="user-role">Super Admin</div>
        </div>
        <a href="logout.php" class="logout-btn" title="Logout">⏻</a>
      </div>
    </div>
  </aside>

  <!-- MAIN -->
  <main class="main">

    <!-- TOPBAR -->
    <div class="topbar">
      <div class="topbar-left">
        <h1>Laporan <em style="font-style:italic;color:var(--accent)">Penjualan</em></h1>
        <p id="tgl">Memuat tanggal...</p>
      </div>
      <div class="topbar-right">
        <a href="admin.php" class="topbar-btn ghost">← Dashboard</a>
        <button onclick="window.print()" class="topbar-btn primary">🖨 Cetak</button>
      </div>
    </div>

    <!-- CONTENT -->
    <div class="content">

      <!-- STATS -->
      <div class="stats-row">
        <div class="mini-stat blue">
          <div class="mini-stat-icon">🧾</div>
          <div>
            <div class="mini-stat-val"><?= number_format($ringkasan['jumlah']) ?></div>
            <div class="mini-stat-label">Total Transaksi</div>
          </div>
        </div>
        <div class="mini-stat green">
          <div class="mini-stat-icon">💰</div>
          <div>
            <div class="mini-stat-val"><?= fmtRp($ringkasan['pendapatan']) ?></div>
            <div class="mini-stat-label">Total Pendapatan</div>
          </div>
        </div>
        <div class="mini-stat orange">
          <div class="mini-stat-icon">💳</div>
          <div>
            <div class="mini-stat-val"><?= fmtRp($ringkasan['total_bayar']) ?></div>
            <div class="mini-stat-label">Total Dibayar</div>
          </div>
        </div>
        <div class="mini-stat red">
          <div class="mini-stat-icon">↩️</div>
          <div>
            <div class="mini-stat-val"><?= fmtRp($ringkasan['total_kembalian']) ?></div>
            <div class="mini-stat-label">Total Kembalian</div>
          </div>
        </div>
      </div>

      <!-- FILTER -->
      <form method="GET" class="filter-bar">
        <span class="filter-label">Mode</span>
        <div class="mode-tab">
          <a href="laporan.php?mode=bulanan&bulan=<?= $bulan ?>&tahun=<?= $tahun ?>" class="<?= $mode==='bulanan'?'active':'' ?>">Bulanan</a>
          <a href="laporan.php?mode=custom&dari=<?= $dari ?>&sampai=<?= $sampai ?>" class="<?= $mode==='custom'?'active':'' ?>">Kustom</a>
        </div>
        <input type="hidden" name="mode" value="<?= $mode ?>">
        <?php if ($mode === 'bulanan'): ?>
        <span class="filter-label">Bulan</span>
        <select name="bulan" class="filter-select">
          <?php for ($m=1;$m<=12;$m++): ?>
          <option value="<?= $m ?>" <?= $m==$bulan?'selected':'' ?>><?= $namaBulan[$m] ?></option>
          <?php endfor; ?>
        </select>
        <select name="tahun" class="filter-select">
          <?php for ($y=date('Y');$y>=date('Y')-5;$y--): ?>
          <option value="<?= $y ?>" <?= $y==$tahun?'selected':'' ?>><?= $y ?></option>
          <?php endfor; ?>
        </select>
        <?php else: ?>
        <span class="filter-label">Dari</span>
        <input type="date" name="dari" class="filter-input" value="<?= $dari ?>">
        <span class="filter-label" style="opacity:0.5;">s/d</span>
        <input type="date" name="sampai" class="filter-input" value="<?= $sampai ?>">
        <?php endif; ?>
        <button type="submit" class="filter-btn">Terapkan</button>
        <a href="laporan.php" class="filter-reset">Reset</a>
        <span style="margin-left:auto;font-size:0.73rem;color:var(--muted);">
          <?= date('d M Y', strtotime($dari)) ?> — <?= date('d M Y', strtotime($sampai)) ?>
        </span>
      </form>

      <!-- CHART + TOP BARANG -->
      <div class="lap-grid">

        <!-- GRAFIK PENDAPATAN HARIAN -->
        <div class="chart-card">
          <div class="card-head">
            <div>
              <h3>Grafik Pendapatan Harian</h3>
              <p>Pendapatan per hari selama periode yang dipilih</p>
            </div>
          </div>
          <div class="chart-wrap">
            <?php if (empty($harian)): ?>
            <div class="empty-chart">📊 Tidak ada data transaksi pada periode ini</div>
            <?php else:
              $maxVal = max(array_column($harian, 'pendapatan')) ?: 1;
            ?>
            <div class="bar-chart" id="barChart">
              <?php foreach ($harian as $h):
                $pct = round(($h['pendapatan'] / $maxVal) * 130);
                $tgl = date('d/M', strtotime($h['tgl']));
              ?>
              <div class="bar-item" title="<?= $tgl ?>: Rp <?= number_format($h['pendapatan'],0,',','.') ?>">
                <div class="bar-fill" style="height:<?= $pct ?>px"></div>
                <div class="bar-label"><?= $tgl ?></div>
              </div>
              <?php endforeach; ?>
            </div>
            <?php endif; ?>
          </div>
        </div>

        <!-- TOP BARANG -->
        <div class="top-card">
          <div class="card-head">
            <div>
              <h3>Top 5 Barang Terlaris</h3>
              <p>Berdasarkan kuantitas terjual</p>
            </div>
          </div>
          <?php if (empty($topBarang)): ?>
          <div class="top-empty">📦 Data detail transaksi<br>belum tersedia</div>
          <?php else: ?>
          <div class="top-list">
            <?php foreach ($topBarang as $i => $tb):
              $rankClass = 'r'.($i+1);
            ?>
            <div class="top-item">
              <div class="top-rank <?= $rankClass ?>"><?= $i+1 ?></div>
              <div class="top-name"><?= htmlspecialchars($tb['nama_barang']) ?></div>
              <div class="top-qty"><?= number_format($tb['total_qty']) ?> pcs</div>
            </div>
            <?php endforeach; ?>
          </div>
          <?php endif; ?>
        </div>

      </div>

      <!-- STOK MENIPIS -->
      <?php if (!empty($stokMenipis)): ?>
      <div class="menipis-card" style="margin-bottom:1.25rem;">
        <div class="card-head">
          <div>
            <h3>⚠️ Peringatan Stok Menipis</h3>
            <p><?= count($stokMenipis) ?> barang dengan stok di bawah 10 unit</p>
          </div>
          <a href="barang.php" style="font-size:0.73rem;color:var(--accent);text-decoration:none;opacity:0.8;">Kelola →</a>
        </div>
        <div class="menipis-list">
          <?php foreach ($stokMenipis as $sm): ?>
          <div class="menipis-item">
            <span class="menipis-name"><?= htmlspecialchars($sm['nama_barang']) ?></span>
            <span class="menipis-stok">Sisa <?= $sm['stok'] ?> unit</span>
          </div>
          <?php endforeach; ?>
        </div>
      </div>
      <?php endif; ?>

      <!-- TABEL TRANSAKSI -->
      <div class="table-card">
        <div class="table-head">
          <div>
            <h3>Rincian Transaksi</h3>
            <p>Menampilkan <?= count($transaksis) ?> transaksi pada periode ini</p>
          </div>
          <a href="transaksi.php?dari=<?= $dari ?>&sampai=<?= $sampai ?>" style="font-size:0.73rem;color:var(--accent);text-decoration:none;opacity:0.8;">Lihat semua →</a>
        </div>

        <?php if (empty($transaksis)): ?>
        <div class="empty-state">🧾 Tidak ada transaksi pada periode ini</div>
        <?php else: ?>
        <table>
          <thead>
            <tr>
              <th>#</th>
              <th>ID</th>
              <th>Tanggal & Waktu</th>
              <th>Kasir</th>
              <th>Total</th>
              <th>Dibayar</th>
              <th>Kembalian</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($transaksis as $i => $t): ?>
            <tr>
              <td class="td-muted"><?= $i+1 ?></td>
              <td style="font-family:'Playfair Display',serif;font-size:0.88rem;color:var(--accent);">
                #<?= str_pad($t['id_transaksi'],4,'0',STR_PAD_LEFT) ?>
              </td>
              <td>
                <div><?= date('d M Y', strtotime($t['tanggal'])) ?></div>
                <div class="td-muted"><?= date('H:i', strtotime($t['tanggal'])) ?></div>
              </td>
              <td><span class="kasir-badge">👤 <?= htmlspecialchars($t['username'] ?? 'Kasir #'.$t['user_id']) ?></span></td>
              <td class="td-green">Rp <?= number_format($t['total'],0,',','.') ?></td>
              <td class="td-blue">Rp <?= number_format($t['bayar'],0,',','.') ?></td>
              <td class="td-orange">Rp <?= number_format($t['kembalian'],0,',','.') ?></td>
            </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
        <div class="table-footer">
          <span class="tfoot-item">Total Pendapatan: <strong style="color:var(--accent2);">Rp <?= number_format($ringkasan['pendapatan'],0,',','.') ?></strong></span>
          <span class="tfoot-item">Total Transaksi: <strong style="color:var(--accent);"><?= number_format($ringkasan['jumlah']) ?></strong></span>
          <span class="tfoot-item">Rata-rata: <strong style="color:var(--accent3);"><?= $ringkasan['jumlah'] > 0 ? fmtRp($ringkasan['pendapatan']/$ringkasan['jumlah']) : 'Rp 0' ?></strong></span>
        </div>
        <?php endif; ?>
      </div>

    </div><!-- /content -->
  </main>
</div><!-- /shell -->

<script>
document.getElementById('tgl').textContent = new Date().toLocaleDateString('id-ID',{weekday:'long',year:'numeric',month:'long',day:'numeric'});

// Particle background
const canvas = document.getElementById('c');
const ctx = canvas.getContext('2d');
let W, H, pts;
function resize(){W=canvas.width=window.innerWidth;H=canvas.height=window.innerHeight;init();}
function init(){pts=Array.from({length:50},()=>({x:Math.random()*W,y:Math.random()*H,vx:(Math.random()-0.5)*0.25,vy:(Math.random()-0.5)*0.25,r:Math.random()*1.2+0.4}));}
function draw(){
  ctx.clearRect(0,0,W,H);
  for(let i=0;i<pts.length;i++){for(let j=i+1;j<pts.length;j++){const dx=pts[i].x-pts[j].x,dy=pts[i].y-pts[j].y,d=Math.sqrt(dx*dx+dy*dy);if(d<120){ctx.beginPath();ctx.moveTo(pts[i].x,pts[i].y);ctx.lineTo(pts[j].x,pts[j].y);ctx.strokeStyle=`rgba(99,179,237,${0.05*(1-d/120)})`;ctx.lineWidth=0.5;ctx.stroke();}}}
  pts.forEach(p=>{ctx.beginPath();ctx.arc(p.x,p.y,p.r,0,Math.PI*2);ctx.fillStyle='rgba(99,179,237,0.2)';ctx.fill();p.x+=p.vx;p.y+=p.vy;if(p.x<0||p.x>W)p.vx*=-1;if(p.y<0||p.y>H)p.vy*=-1;});
  requestAnimationFrame(draw);
}
window.addEventListener('resize',resize);
resize();draw();
</script>
</body>
</html>
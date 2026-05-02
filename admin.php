<?php
// ── Koneksi pakai koneksi.php yang sama dengan barang.php ──
include "koneksi.php";

// ── Fungsi helper mysqli ──
function mqVal($conn, $sql, $default = 0) {
  $r = mysqli_query($conn, $sql);
  if (!$r) return $default;
  $row = mysqli_fetch_row($r);
  return $row ? $row[0] : $default;
}

// ── 1. Total Barang ──
$totalBarang = mqVal($conn, "SELECT COUNT(*) FROM barang");

// ── 2. Pendapatan Bulan Ini ──
$pendapatanRaw = mqVal($conn,
  "SELECT COALESCE(SUM(total), 0) FROM transaksi
   WHERE MONTH(tanggal) = MONTH(CURDATE()) AND YEAR(tanggal) = YEAR(CURDATE())"
);
function formatRupiah($angka) {
  if ($angka >= 1_000_000_000) return 'Rp ' . number_format($angka / 1_000_000_000, 1, ',', '.') . 'M';
  if ($angka >= 1_000_000)     return 'Rp ' . number_format($angka / 1_000_000, 1, ',', '.') . 'Jt';
  if ($angka >= 1_000)         return 'Rp ' . number_format($angka / 1_000, 1, ',', '.') . 'Rb';
  return 'Rp ' . number_format($angka, 0, ',', '.');
}
$pendapatan = formatRupiah($pendapatanRaw);

// ── 3. Transaksi Hari Ini ──
$transaksiHariIni = mqVal($conn,
  "SELECT COUNT(*) FROM transaksi WHERE DATE(tanggal) = CURDATE()"
);

// ── 4. Stok Menipis (stok < 10) ──
$stokMenipis = mqVal($conn, "SELECT COUNT(*) FROM barang WHERE stok < 10");
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8"/>
<meta name="viewport" content="width=device-width, initial-scale=1.0"/>
<title>Admin Dashboard</title>
<link href="https://fonts.googleapis.com/css2?family=Playfair+Display:ital,wght@0,400;0,700;1,400&family=Outfit:wght@300;400;500;600&display=swap" rel="stylesheet"/>
<style>
*,*::before,*::after{box-sizing:border-box;margin:0;padding:0}
:root{
  --bg:#080b12;
  --bg2:#0d1119;
  --surface:rgba(255,255,255,0.03);
  --surface2:rgba(255,255,255,0.055);
  --border:rgba(255,255,255,0.07);
  --border-glow:rgba(99,179,237,0.35);
  --accent:#63b3ed;
  --accent2:#7ee8a2;
  --accent3:#f6ad55;
  --accent4:#fc8181;
  --text:#e2e8f0;
  --muted:#718096;
  --sidebar-w:240px;
}
html,body{
  height:100%;
  font-family:'Outfit',sans-serif;
  background:var(--bg);
  color:var(--text);
  overflow:hidden;
}

/* ── MESH BG ── */
.mesh{position:fixed;inset:0;z-index:0;pointer-events:none;}
.mesh canvas{position:absolute;inset:0;width:100%;height:100%;}

/* ── LAYOUT ── */
.shell{
  position:relative;z-index:10;
  display:flex;
  height:100vh;
  width:100%;
}

/* ── SIDEBAR ── */
.sidebar{
  width:var(--sidebar-w);
  min-width:var(--sidebar-w);
  height:100vh;
  background:rgba(8,11,18,0.95);
  border-right:1px solid var(--border);
  display:flex;flex-direction:column;
  padding:0;
  position:relative;
  overflow:hidden;
  backdrop-filter:blur(20px);
  animation:slideIn 0.6s cubic-bezier(0.22,1,0.36,1) both;
}
.sidebar::before{
  content:'';
  position:absolute;
  top:-100px;left:-80px;
  width:260px;height:260px;
  background:radial-gradient(circle,rgba(99,179,237,0.08) 0%,transparent 65%);
  pointer-events:none;
}
.sidebar::after{
  content:'';
  position:absolute;
  bottom:-80px;right:-60px;
  width:200px;height:200px;
  background:radial-gradient(circle,rgba(126,232,162,0.06) 0%,transparent 65%);
  pointer-events:none;
}

.brand{
  padding:1.8rem 1.5rem 1.4rem;
  border-bottom:1px solid var(--border);
  position:relative;
}
.brand-tag{
  font-size:0.6rem;
  letter-spacing:0.3em;
  text-transform:uppercase;
  color:var(--accent);
  opacity:0.7;
  margin-bottom:0.3rem;
}
.brand-name{
  font-family:'Playfair Display',serif;
  font-size:1.35rem;
  font-weight:700;
  color:var(--text);
  line-height:1.1;
}
.brand-name em{font-style:italic;color:var(--accent);}

.nav{
  flex:1;
  padding:1.2rem 0.75rem;
  display:flex;flex-direction:column;
  gap:0.2rem;
  overflow-y:auto;
}
.nav-label{
  font-size:0.6rem;
  letter-spacing:0.25em;
  text-transform:uppercase;
  color:var(--muted);
  padding:0.6rem 0.75rem 0.3rem;
  opacity:0.6;
}
.nav-item{
  display:flex;align-items:center;gap:0.75rem;
  padding:0.7rem 0.9rem;
  border-radius:10px;
  text-decoration:none;
  font-size:0.82rem;
  font-weight:400;
  color:var(--muted);
  transition:all 0.2s;
  position:relative;
  cursor:pointer;
  border:none;background:none;width:100%;text-align:left;
}
.nav-item:hover{
  background:rgba(255,255,255,0.05);
  color:var(--text);
}
.nav-item.active{
  background:rgba(99,179,237,0.1);
  color:var(--accent);
  border:1px solid rgba(99,179,237,0.15);
}
.nav-item.active::before{
  content:'';
  position:absolute;left:0;top:20%;bottom:20%;
  width:2px;border-radius:2px;
  background:var(--accent);
  box-shadow:0 0 8px var(--accent);
}
.nav-icon{
  width:18px;height:18px;
  display:flex;align-items:center;justify-content:center;
  font-size:0.95rem;
  flex-shrink:0;
}
.nav-badge{
  margin-left:auto;
  background:rgba(99,179,237,0.15);
  color:var(--accent);
  font-size:0.6rem;
  padding:0.15rem 0.45rem;
  border-radius:100px;
  font-weight:500;
}

.sidebar-footer{
  padding:1rem 0.75rem;
  border-top:1px solid var(--border);
}
.user-card{
  display:flex;align-items:center;gap:0.75rem;
  padding:0.7rem 0.75rem;
  border-radius:10px;
  background:var(--surface2);
  border:1px solid var(--border);
}
.avatar{
  width:32px;height:32px;
  border-radius:50%;
  background:linear-gradient(135deg,var(--accent),#4facde);
  display:flex;align-items:center;justify-content:center;
  font-size:0.75rem;
  font-weight:600;
  color:#08131f;
  flex-shrink:0;
}
.user-info{flex:1;overflow:hidden;}
.user-name{font-size:0.78rem;font-weight:500;color:var(--text);white-space:nowrap;overflow:hidden;text-overflow:ellipsis;}
.user-role{font-size:0.65rem;color:var(--muted);}
.logout-btn{
  color:var(--muted);
  text-decoration:none;
  font-size:0.85rem;
  transition:color 0.2s;
  cursor:pointer;
}
.logout-btn:hover{color:var(--accent4);}

/* ── MAIN ── */
.main{
  flex:1;
  height:100vh;
  overflow-y:auto;
  display:flex;flex-direction:column;
}

/* ── TOPBAR ── */
.topbar{
  display:flex;align-items:center;justify-content:space-between;
  padding:1.2rem 2rem;
  border-bottom:1px solid var(--border);
  background:rgba(8,11,18,0.6);
  backdrop-filter:blur(20px);
  position:sticky;top:0;z-index:50;
  animation:fadeDown 0.5s 0.1s both;
}
.topbar-left h1{
  font-family:'Playfair Display',serif;
  font-size:1.3rem;
  font-weight:400;
  color:var(--text);
}
.topbar-left p{
  font-size:0.75rem;
  color:var(--muted);
  margin-top:0.1rem;
}
.topbar-right{
  display:flex;align-items:center;gap:0.75rem;
}
.topbar-btn{
  display:flex;align-items:center;gap:0.5rem;
  padding:0.55rem 1.1rem;
  border-radius:8px;
  font-size:0.78rem;
  font-family:'Outfit',sans-serif;
  font-weight:500;
  cursor:pointer;
  transition:all 0.2s;
  border:none;
}
.topbar-btn.primary{
  background:linear-gradient(135deg,var(--accent) 0%,#4facde 100%);
  color:#08131f;
}
.topbar-btn.primary:hover{
  transform:translateY(-1px);
  box-shadow:0 6px 20px rgba(99,179,237,0.3);
}
.topbar-btn.ghost{
  background:var(--surface2);
  border:1px solid var(--border);
  color:var(--muted);
}
.topbar-btn.ghost:hover{color:var(--text);border-color:rgba(255,255,255,0.15);}
.notif-dot{
  width:6px;height:6px;
  border-radius:50%;
  background:var(--accent4);
  display:inline-block;
  box-shadow:0 0 6px var(--accent4);
}

/* ── CONTENT ── */
.content{
  padding:2rem;
  flex:1;
}

/* ── STATS ── */
.stats-grid{
  display:grid;
  grid-template-columns:repeat(4,1fr);
  gap:1rem;
  margin-bottom:2rem;
}
.stat-card{
  background:var(--surface);
  border:1px solid var(--border);
  border-radius:14px;
  padding:1.4rem 1.5rem;
  position:relative;
  overflow:hidden;
  transition:border-color 0.2s,transform 0.2s;
  animation:fadeUp 0.5s both;
}
.stat-card:hover{
  border-color:rgba(255,255,255,0.12);
  transform:translateY(-2px);
}
.stat-card:nth-child(1){animation-delay:0.15s;}
.stat-card:nth-child(2){animation-delay:0.2s;}
.stat-card:nth-child(3){animation-delay:0.25s;}
.stat-card:nth-child(4){animation-delay:0.3s;}
.stat-card::before{
  content:'';
  position:absolute;
  top:-40px;right:-40px;
  width:100px;height:100px;
  border-radius:50%;
  opacity:0.5;
}
.stat-card.blue::before{background:radial-gradient(circle,rgba(99,179,237,0.2),transparent);}
.stat-card.green::before{background:radial-gradient(circle,rgba(126,232,162,0.2),transparent);}
.stat-card.orange::before{background:radial-gradient(circle,rgba(246,173,85,0.2),transparent);}
.stat-card.red::before{background:radial-gradient(circle,rgba(252,129,129,0.2),transparent);}

.stat-top{
  display:flex;align-items:center;justify-content:space-between;
  margin-bottom:1rem;
}
.stat-icon{
  width:36px;height:36px;
  border-radius:10px;
  display:flex;align-items:center;justify-content:center;
  font-size:1rem;
}
.stat-card.blue .stat-icon{background:rgba(99,179,237,0.12);color:var(--accent);}
.stat-card.green .stat-icon{background:rgba(126,232,162,0.12);color:var(--accent2);}
.stat-card.orange .stat-icon{background:rgba(246,173,85,0.12);color:var(--accent3);}
.stat-card.red .stat-icon{background:rgba(252,129,129,0.12);color:var(--accent4);}
.stat-trend{
  font-size:0.68rem;
  padding:0.2rem 0.5rem;
  border-radius:100px;
  font-weight:500;
}
.stat-trend.up{background:rgba(126,232,162,0.1);color:var(--accent2);}
.stat-trend.down{background:rgba(252,129,129,0.1);color:var(--accent4);}
.stat-val{
  font-family:'Playfair Display',serif;
  font-size:2rem;
  font-weight:700;
  color:var(--text);
  line-height:1;
}
.stat-label{
  font-size:0.73rem;
  color:var(--muted);
  margin-top:0.3rem;
}

/* ── BOTTOM GRID ── */
.bottom-grid{
  display:grid;
  grid-template-columns:1fr 320px;
  gap:1rem;
}

/* ── TABLE ── */
.table-card{
  background:var(--surface);
  border:1px solid var(--border);
  border-radius:14px;
  overflow:hidden;
  animation:fadeUp 0.5s 0.35s both;
}
.table-head{
  display:flex;align-items:center;justify-content:space-between;
  padding:1.2rem 1.5rem;
  border-bottom:1px solid var(--border);
}
.table-head h3{
  font-family:'Playfair Display',serif;
  font-size:1rem;
  font-weight:400;
  color:var(--text);
}
.table-head p{font-size:0.73rem;color:var(--muted);margin-top:0.1rem;}
.view-all{
  font-size:0.73rem;color:var(--accent);
  text-decoration:none;
  opacity:0.8;
  transition:opacity 0.2s;
}
.view-all:hover{opacity:1;}

table{width:100%;border-collapse:collapse;}
thead tr{border-bottom:1px solid var(--border);}
th{
  padding:0.75rem 1.5rem;
  text-align:left;
  font-size:0.65rem;
  letter-spacing:0.12em;
  text-transform:uppercase;
  color:var(--muted);
  font-weight:500;
}
td{
  padding:0.85rem 1.5rem;
  font-size:0.82rem;
  color:var(--text);
  border-bottom:1px solid var(--border);
}
tbody tr:last-child td{border-bottom:none;}
tbody tr{transition:background 0.15s;}
tbody tr:hover{background:rgba(255,255,255,0.025);}
.td-name{font-weight:500;}
.td-cat{
  display:inline-block;
  font-size:0.68rem;
  padding:0.18rem 0.55rem;
  border-radius:100px;
  background:rgba(99,179,237,0.08);
  color:var(--accent);
  border:1px solid rgba(99,179,237,0.15);
}
.td-stock{font-weight:500;}
.td-stock.low{color:var(--accent4);}
.td-stock.ok{color:var(--accent2);}
.td-price{font-family:'Playfair Display',serif;font-size:0.9rem;}
.td-actions{display:flex;gap:0.5rem;}
.act-btn{
  padding:0.3rem 0.7rem;
  border-radius:6px;
  font-size:0.7rem;
  font-family:'Outfit',sans-serif;
  cursor:pointer;
  border:1px solid var(--border);
  background:var(--surface2);
  color:var(--muted);
  transition:all 0.15s;
}
.act-btn:hover{border-color:var(--accent);color:var(--accent);}
.act-btn.del:hover{border-color:var(--accent4);color:var(--accent4);}

/* ── ACTIVITY ── */
.activity-card{
  background:var(--surface);
  border:1px solid var(--border);
  border-radius:14px;
  overflow:hidden;
  animation:fadeUp 0.5s 0.4s both;
}
.activity-head{
  padding:1.2rem 1.5rem;
  border-bottom:1px solid var(--border);
}
.activity-head h3{
  font-family:'Playfair Display',serif;
  font-size:1rem;
  font-weight:400;
  color:var(--text);
}
.activity-head p{font-size:0.73rem;color:var(--muted);margin-top:0.1rem;}
.activity-list{padding:0.5rem 0;}
.activity-item{
  display:flex;align-items:flex-start;gap:0.85rem;
  padding:0.85rem 1.5rem;
  border-bottom:1px solid rgba(255,255,255,0.03);
  transition:background 0.15s;
}
.activity-item:last-child{border-bottom:none;}
.activity-item:hover{background:rgba(255,255,255,0.02);}
.act-dot{
  width:8px;height:8px;border-radius:50%;
  flex-shrink:0;margin-top:0.3rem;
}
.act-dot.blue{background:var(--accent);box-shadow:0 0 6px rgba(99,179,237,0.5);}
.act-dot.green{background:var(--accent2);box-shadow:0 0 6px rgba(126,232,162,0.5);}
.act-dot.orange{background:var(--accent3);box-shadow:0 0 6px rgba(246,173,85,0.5);}
.act-dot.red{background:var(--accent4);box-shadow:0 0 6px rgba(252,129,129,0.5);}
.act-text{flex:1;}
.act-text strong{font-size:0.79rem;font-weight:500;color:var(--text);display:block;}
.act-text span{font-size:0.71rem;color:var(--muted);display:block;margin-top:0.15rem;}
.act-time{font-size:0.67rem;color:var(--muted);white-space:nowrap;margin-top:0.3rem;}

@keyframes slideIn{from{opacity:0;transform:translateX(-20px);}to{opacity:1;transform:translateX(0);}}
@keyframes fadeDown{from{opacity:0;transform:translateY(-12px);}to{opacity:1;transform:translateY(0);}}
@keyframes fadeUp{from{opacity:0;transform:translateY(16px);}to{opacity:1;transform:translateY(0);}}

/* ── SCROLLBAR ── */
.main::-webkit-scrollbar{width:4px;}
.main::-webkit-scrollbar-track{background:transparent;}
.main::-webkit-scrollbar-thumb{background:rgba(99,179,237,0.2);border-radius:4px;}

/* ── RESPONSIVE ── */
@media(max-width:1100px){
  .stats-grid{grid-template-columns:repeat(2,1fr);}
  .bottom-grid{grid-template-columns:1fr;}
}
@media(max-width:720px){
  .sidebar{display:none;}
  .stats-grid{grid-template-columns:1fr 1fr;}
  .content{padding:1rem;}
  .topbar{padding:1rem 1.25rem;}
}
</style>
</head>
<body>

<div class="mesh"><canvas id="c"></canvas></div>

<div class="shell">

  <!-- ── SIDEBAR ── -->
  <aside class="sidebar">
    <div class="brand">
      <div class="brand-tag">✦ Admin Panel</div>
      <div class="brand-name">Mini<em>Kasir</em></div>
    </div>

    <nav class="nav">
      <div class="nav-label">Utama</div>
      <a href="admin.php" class="nav-item active">
        <span class="nav-icon">⬡</span> Dashboard
      </a>
      <a href="barang.php" class="nav-item">
        <span class="nav-icon">◈</span> Kelola Barang
        <span class="nav-badge"><?= $totalBarang ?></span>
      </a>
      <a href="#" class="nav-item">
        <span class="nav-icon">◎</span> Transaksi
      </a>
      <a href="#" class="nav-item">
        <span class="nav-icon">◉</span> Laporan
      </a>

      <div class="nav-label" style="margin-top:0.5rem;">Pengaturan</div>
      <a href="#" class="nav-item">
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

  <!-- ── MAIN ── -->
  <main class="main">

    <!-- TOPBAR -->
    <div class="topbar">
      <div class="topbar-left">
        <h1>Selamat Datang, <em style="font-style:italic;color:var(--accent)">Admin</em></h1>
        <p id="tgl">Memuat tanggal...</p>
      </div>
      <div class="topbar-right">
        <button class="topbar-btn ghost">
          <span class="notif-dot"></span> &nbsp;Notifikasi
        </button>
        <a href="barang.php" class="topbar-btn primary">+ Tambah Barang</a>
      </div>
    </div>

    <!-- CONTENT -->
    <div class="content">

      <!-- STATS -->
      <div class="stats-grid">
        <div class="stat-card blue">
          <div class="stat-top">
            <div class="stat-icon">📦</div>
            <span class="stat-trend up">↑ 12%</span>
          </div>
          <div class="stat-val"><?= number_format($totalBarang, 0, ',', '.') ?></div>
          <div class="stat-label">Total Barang</div>
        </div>
        <div class="stat-card green">
          <div class="stat-top">
            <div class="stat-icon">💰</div>
            <span class="stat-trend up">↑ 8%</span>
          </div>
          <div class="stat-val"><?= htmlspecialchars($pendapatan) ?></div>
          <div class="stat-label">Pendapatan Bulan Ini</div>
        </div>
        <div class="stat-card orange">
          <div class="stat-top">
            <div class="stat-icon">🧾</div>
            <span class="stat-trend up">↑ 5%</span>
          </div>
          <div class="stat-val"><?= number_format($transaksiHariIni, 0, ',', '.') ?></div>
          <div class="stat-label">Transaksi Hari Ini</div>
        </div>
        <div class="stat-card red">
          <div class="stat-top">
            <div class="stat-icon">⚠️</div>
            <span class="stat-trend down">↓ Perlu Restock</span>
          </div>
          <div class="stat-val"><?= number_format($stokMenipis, 0, ',', '.') ?></div>
          <div class="stat-label">Stok Menipis</div>
        </div>
      </div>

      <!-- BOTTOM GRID -->
      <div class="bottom-grid">

        <!-- TABLE -->
        <div class="table-card">
          <div class="table-head">
            <div>
              <h3>Daftar Barang Terbaru</h3>
              <p>Menampilkan <?= min(5, $totalBarang) ?> dari <?= $totalBarang ?> barang</p>
            </div>
            <a href="barang.php" class="view-all">Lihat semua →</a>
          </div>
          <table>
            <thead>
              <tr>
                <th>Nama Barang</th>
                <th>Kategori</th>
                <th>Stok</th>
                <th>Harga</th>
                <th>Aksi</th>
              </tr>
            </thead>
            <tbody>
              <?php
              // Ambil 5 barang terbaru dari database secara otomatis
              $barangTerbaru = [];
              $resBaru = mysqli_query($conn, "SELECT * FROM barang ORDER BY id DESC LIMIT 5");
              if ($resBaru) {
                while ($row = mysqli_fetch_assoc($resBaru)) $barangTerbaru[] = $row;
              }
              if (empty($barangTerbaru)): ?>
              <tr>
                <td colspan="5" style="text-align:center;color:var(--muted);padding:2rem;font-size:0.82rem;">
                  📭 Belum ada barang. <a href="barang.php" style="color:var(--accent);">Tambah sekarang →</a>
                </td>
              </tr>
              <?php else:
                foreach ($barangTerbaru as $b):
                  $stokClass   = $b['stok'] < 10 ? 'low' : 'ok';
                  $namaBarang  = htmlspecialchars($b['nama_barang'] ?? $b['nama'] ?? '-');
                  $kategori    = htmlspecialchars($b['kategori'] ?? 'Umum');
              ?>
              <tr>
                <td class="td-name"><?= $namaBarang ?></td>
                <td><span class="td-cat"><?= $kategori ?></span></td>
                <td class="td-stock <?= $stokClass ?>"><?= number_format($b['stok']) ?></td>
                <td class="td-price">Rp <?= number_format($b['harga'], 0, ',', '.') ?></td>
                <td>
                  <div class="td-actions">
                    <a href="barang.php?edit=<?= $b['id'] ?>" class="act-btn">Edit</a>
                    <a href="barang.php?hapus=<?= $b['id'] ?>" class="act-btn del"
                       onclick="return confirm('Hapus <?= addslashes($namaBarang) ?>?')">Hapus</a>
                  </div>
                </td>
              </tr>
              <?php endforeach; endif; ?>
            </tbody>
          </table>
        </div>

        <!-- ACTIVITY -->
        <div class="activity-card">
          <div class="activity-head">
            <h3>Aktivitas Terkini</h3>
            <p>Barang stok rendah & terbaru</p>
          </div>
          <div class="activity-list">
            <?php
            // Barang stok menipis (< 10)
            $menipis = [];
            $resMenipis = mysqli_query($conn, "SELECT nama_barang, stok FROM barang WHERE stok < 10 ORDER BY stok ASC LIMIT 3");
            if ($resMenipis) {
              while ($row = mysqli_fetch_assoc($resMenipis)) $menipis[] = $row;
            }
            foreach ($menipis as $m): ?>
            <div class="activity-item">
              <div class="act-dot red"></div>
              <div class="act-text">
                <strong>⚠️ Stok Menipis</strong>
                <span><?= htmlspecialchars($m['nama_barang']) ?> — sisa <?= $m['stok'] ?> unit</span>
              </div>
            </div>
            <?php endforeach;

            // 5 barang terbaru ditambahkan
            $baru = [];
            $resBaru2 = mysqli_query($conn, "SELECT nama_barang, stok, harga FROM barang ORDER BY id DESC LIMIT 5");
            if ($resBaru2) {
              while ($row = mysqli_fetch_assoc($resBaru2)) $baru[] = $row;
            }
            foreach ($baru as $br): ?>
            <div class="activity-item">
              <div class="act-dot blue"></div>
              <div class="act-text">
                <strong>Barang tersedia</strong>
                <span><?= htmlspecialchars($br['nama_barang']) ?> — stok <?= $br['stok'] ?> · Rp <?= number_format($br['harga'],0,',','.') ?></span>
              </div>
            </div>
            <?php endforeach;

            if (empty($menipis) && empty($baru)): ?>
            <div class="activity-item">
              <div class="act-dot blue"></div>
              <div class="act-text">
                <strong>Belum ada data</strong>
                <span>Tambahkan barang untuk melihat aktivitas</span>
              </div>
            </div>
            <?php endif; ?>
          </div>
        </div>

      </div><!-- /bottom-grid -->
    </div><!-- /content -->
  </main>

</div><!-- /shell -->

<script>
// Date display
const tgl = document.getElementById('tgl');
const now = new Date();
tgl.textContent = now.toLocaleDateString('id-ID',{weekday:'long',year:'numeric',month:'long',day:'numeric'});

// Particle background (same as login)
const canvas = document.getElementById('c');
const ctx = canvas.getContext('2d');
let W, H, pts;
function resize(){
  W = canvas.width = window.innerWidth;
  H = canvas.height = window.innerHeight;
  init();
}
function init(){
  pts = Array.from({length:50},()=>({
    x:Math.random()*W, y:Math.random()*H,
    vx:(Math.random()-0.5)*0.25, vy:(Math.random()-0.5)*0.25,
    r:Math.random()*1.2+0.4
  }));
}
function draw(){
  ctx.clearRect(0,0,W,H);
  for(let i=0;i<pts.length;i++){
    for(let j=i+1;j<pts.length;j++){
      const dx=pts[i].x-pts[j].x, dy=pts[i].y-pts[j].y;
      const d=Math.sqrt(dx*dx+dy*dy);
      if(d<120){
        ctx.beginPath();ctx.moveTo(pts[i].x,pts[i].y);ctx.lineTo(pts[j].x,pts[j].y);
        ctx.strokeStyle=`rgba(99,179,237,${0.05*(1-d/120)})`;ctx.lineWidth=0.5;ctx.stroke();
      }
    }
  }
  pts.forEach(p=>{
    ctx.beginPath();ctx.arc(p.x,p.y,p.r,0,Math.PI*2);
    ctx.fillStyle='rgba(99,179,237,0.2)';ctx.fill();
    p.x+=p.vx; p.y+=p.vy;
    if(p.x<0||p.x>W)p.vx*=-1;
    if(p.y<0||p.y>H)p.vy*=-1;
  });
  requestAnimationFrame(draw);
}
window.addEventListener('resize',resize);
resize(); draw();
</script>
</body>
</html>
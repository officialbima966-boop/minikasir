<?php
include "koneksi.php";

// ── Helper format Rupiah ──
function fmtRp($n){
  if($n >= 1e9) return 'Rp '.number_format($n/1e9,1,',','.').'M';
  if($n >= 1e6) return 'Rp '.number_format($n/1e6,1,',','.').'Jt';
  return 'Rp '.number_format($n,0,',','.');
}

// ── Tambah Barang ──
if (isset($_POST['tambah'])) {
  $nama  = mysqli_real_escape_string($conn, $_POST['nama']);
  $harga = (int)$_POST['harga'];
  $stok  = (int)$_POST['stok'];
  mysqli_query($conn, "INSERT INTO barang (nama_barang, harga, stok) VALUES ('$nama', $harga, $stok)");
  header("Location: barang.php?status=tambah");
  exit;
}

// ── Hapus Barang ──
if (isset($_GET['hapus'])) {
  $id = (int)$_GET['hapus'];
  mysqli_query($conn, "DELETE FROM barang WHERE id = $id");
  header("Location: barang.php?status=hapus");
  exit;
}

// ── Edit Barang ──
$editData = null;
if (isset($_GET['edit'])) {
  $id = (int)$_GET['edit'];
  $res = mysqli_query($conn, "SELECT * FROM barang WHERE id = $id");
  if ($res) {
    $row = mysqli_fetch_assoc($res);
    if ($row) {
      // Normalisasi agar template bisa pakai key 'nama' dan 'kategori'
      $editData = $row;
      $editData['nama']     = $row['nama_barang'] ?? '';
      $editData['kategori'] = '';
    }
  }
}
if (isset($_POST['update'])) {
  $id    = (int)$_POST['id'];
  $nama  = mysqli_real_escape_string($conn, $_POST['nama']);
  $harga = (int)$_POST['harga'];
  $stok  = (int)$_POST['stok'];
  mysqli_query($conn, "UPDATE barang SET nama_barang='$nama', harga=$harga, stok=$stok WHERE id=$id");
  header("Location: barang.php?status=edit");
  exit;
}

// ── Ambil Semua Barang ──
$search = isset($_GET['q']) ? mysqli_real_escape_string($conn, $_GET['q']) : '';
$sql = "SELECT * FROM barang";
if ($search) $sql .= " WHERE nama_barang LIKE '%$search%'";
$sql .= " ORDER BY id DESC";
$result = mysqli_query($conn, $sql);
$barangs = [];
while ($row = mysqli_fetch_assoc($result)) {
  // Normalisasi key agar seluruh template HTML tidak perlu diubah
  $row['nama']     = $row['nama_barang'] ?? '';
  $row['kategori'] = '-';
  $barangs[] = $row;
}
$total = count($barangs);

// ── Stats dari DB langsung (selalu akurat) ──
$statsQuery = mysqli_query($conn, "SELECT COUNT(*) AS total_barang, COALESCE(SUM(stok),0) AS total_stok, COALESCE(SUM(harga*stok),0) AS total_nilai, COUNT(CASE WHEN stok < 10 THEN 1 END) AS stok_menipis FROM barang");
$r = mysqli_fetch_assoc($statsQuery);
mysqli_free_result($statsQuery);
$totalBarang = $r['total_barang'];
$totalStok   = $r['total_stok'];
$totalNilai  = $r['total_nilai'];
$stokMenipis = $r['stok_menipis'];
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8"/>
<meta name="viewport" content="width=device-width, initial-scale=1.0"/>
<title>Kelola Barang — MiniKasir</title>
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
html,body{height:100%;font-family:'Outfit',sans-serif;background:var(--bg);color:var(--text);overflow:hidden;}

/* MESH BG */
.mesh{position:fixed;inset:0;z-index:0;pointer-events:none;}
.mesh canvas{position:absolute;inset:0;width:100%;height:100%;}

/* LAYOUT */
.shell{position:relative;z-index:10;display:flex;height:100vh;width:100%;}

/* SIDEBAR */
.sidebar{
  width:var(--sidebar-w);min-width:var(--sidebar-w);height:100vh;
  background:rgba(8,11,18,0.95);border-right:1px solid var(--border);
  display:flex;flex-direction:column;position:relative;overflow:hidden;
  backdrop-filter:blur(20px);animation:slideIn 0.6s cubic-bezier(0.22,1,0.36,1) both;
}
.sidebar::before{content:'';position:absolute;top:-100px;left:-80px;width:260px;height:260px;background:radial-gradient(circle,rgba(99,179,237,0.08) 0%,transparent 65%);pointer-events:none;}
.sidebar::after{content:'';position:absolute;bottom:-80px;right:-60px;width:200px;height:200px;background:radial-gradient(circle,rgba(126,232,162,0.06) 0%,transparent 65%);pointer-events:none;}

.brand{padding:1.8rem 1.5rem 1.4rem;border-bottom:1px solid var(--border);}
.brand-tag{font-size:0.6rem;letter-spacing:0.3em;text-transform:uppercase;color:var(--accent);opacity:0.7;margin-bottom:0.3rem;}
.brand-name{font-family:'Playfair Display',serif;font-size:1.35rem;font-weight:700;color:var(--text);line-height:1.1;}
.brand-name em{font-style:italic;color:var(--accent);}

.nav{flex:1;padding:1.2rem 0.75rem;display:flex;flex-direction:column;gap:0.2rem;overflow-y:auto;}
.nav-label{font-size:0.6rem;letter-spacing:0.25em;text-transform:uppercase;color:var(--muted);padding:0.6rem 0.75rem 0.3rem;opacity:0.6;}
.nav-item{
  display:flex;align-items:center;gap:0.75rem;padding:0.7rem 0.9rem;border-radius:10px;
  text-decoration:none;font-size:0.82rem;font-weight:400;color:var(--muted);
  transition:all 0.2s;position:relative;cursor:pointer;border:none;background:none;width:100%;text-align:left;
}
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
.logout-btn{color:var(--muted);text-decoration:none;font-size:0.85rem;transition:color 0.2s;cursor:pointer;}
.logout-btn:hover{color:var(--accent4);}

/* MAIN */
.main{flex:1;height:100vh;overflow-y:auto;display:flex;flex-direction:column;}

/* TOPBAR */
.topbar{
  display:flex;align-items:center;justify-content:space-between;
  padding:1.2rem 2rem;border-bottom:1px solid var(--border);
  background:rgba(8,11,18,0.6);backdrop-filter:blur(20px);
  position:sticky;top:0;z-index:50;animation:fadeDown 0.5s 0.1s both;
}
.topbar-left h1{font-family:'Playfair Display',serif;font-size:1.3rem;font-weight:400;color:var(--text);}
.topbar-left p{font-size:0.75rem;color:var(--muted);margin-top:0.1rem;}
.topbar-right{display:flex;align-items:center;gap:0.75rem;}
.topbar-btn{
  display:flex;align-items:center;gap:0.5rem;padding:0.55rem 1.1rem;border-radius:8px;
  font-size:0.78rem;font-family:'Outfit',sans-serif;font-weight:500;cursor:pointer;transition:all 0.2s;border:none;
}
.topbar-btn.primary{background:linear-gradient(135deg,var(--accent) 0%,#4facde 100%);color:#08131f;}
.topbar-btn.primary:hover{transform:translateY(-1px);box-shadow:0 6px 20px rgba(99,179,237,0.3);}
.topbar-btn.ghost{background:var(--surface2);border:1px solid var(--border);color:var(--muted);text-decoration:none;}
.topbar-btn.ghost:hover{color:var(--text);border-color:rgba(255,255,255,0.15);}

/* CONTENT */
.content{padding:2rem;flex:1;}

/* TOAST NOTIF */
.toast{
  position:fixed;top:1.5rem;right:1.5rem;z-index:999;
  padding:0.75rem 1.25rem;border-radius:10px;font-size:0.8rem;font-weight:500;
  display:flex;align-items:center;gap:0.5rem;
  animation:toastIn 0.3s ease, toastOut 0.3s 2.7s ease forwards;
  backdrop-filter:blur(20px);
}
.toast.success{background:rgba(126,232,162,0.12);border:1px solid rgba(126,232,162,0.2);color:var(--accent2);}
.toast.info{background:rgba(99,179,237,0.12);border:1px solid rgba(99,179,237,0.2);color:var(--accent);}
@keyframes toastIn{from{opacity:0;transform:translateX(20px);}to{opacity:1;transform:translateX(0);}}
@keyframes toastOut{from{opacity:1;}to{opacity:0;pointer-events:none;}}

/* STATS ROW */
.stats-row{display:flex;gap:1rem;margin-bottom:1.75rem;animation:fadeUp 0.5s 0.15s both;}
.mini-stat{
  background:var(--surface);border:1px solid var(--border);border-radius:12px;
  padding:1rem 1.3rem;display:flex;align-items:center;gap:0.85rem;flex:1;
  transition:border-color 0.2s,transform 0.2s;
}
.mini-stat:hover{border-color:rgba(255,255,255,0.12);transform:translateY(-1px);}
.mini-stat-icon{width:34px;height:34px;border-radius:9px;display:flex;align-items:center;justify-content:center;font-size:0.95rem;flex-shrink:0;}
.mini-stat.blue .mini-stat-icon{background:rgba(99,179,237,0.12);}
.mini-stat.green .mini-stat-icon{background:rgba(126,232,162,0.12);}
.mini-stat.orange .mini-stat-icon{background:rgba(246,173,85,0.12);}
.mini-stat.red .mini-stat-icon{background:rgba(252,129,129,0.12);}
.mini-stat-val{font-family:'Playfair Display',serif;font-size:1.5rem;font-weight:700;line-height:1;}
.mini-stat.blue .mini-stat-val{color:var(--accent);}
.mini-stat.green .mini-stat-val{color:var(--accent2);}
.mini-stat.orange .mini-stat-val{color:var(--accent3);}
.mini-stat.red .mini-stat-val{color:var(--accent4);}
.mini-stat-label{font-size:0.7rem;color:var(--muted);margin-top:0.2rem;}

/* MAIN GRID */
.main-grid{display:grid;grid-template-columns:1fr 360px;gap:1.25rem;animation:fadeUp 0.5s 0.25s both;}

/* TABLE CARD */
.table-card{background:var(--surface);border:1px solid var(--border);border-radius:14px;overflow:hidden;}
.table-head{
  display:flex;align-items:center;justify-content:space-between;
  padding:1.2rem 1.5rem;border-bottom:1px solid var(--border);gap:1rem;flex-wrap:wrap;
}
.table-head-left h3{font-family:'Playfair Display',serif;font-size:1rem;font-weight:400;color:var(--text);}
.table-head-left p{font-size:0.73rem;color:var(--muted);margin-top:0.1rem;}
.search-wrap{display:flex;align-items:center;gap:0.5rem;}
.search-input{
  background:var(--surface2);border:1px solid var(--border);
  border-radius:8px;padding:0.45rem 0.85rem;font-size:0.78rem;
  font-family:'Outfit',sans-serif;color:var(--text);outline:none;
  width:200px;transition:border-color 0.2s;
}
.search-input::placeholder{color:var(--muted);}
.search-input:focus{border-color:rgba(99,179,237,0.4);}

table{width:100%;border-collapse:collapse;}
thead tr{border-bottom:1px solid var(--border);}
th{padding:0.75rem 1.2rem;text-align:left;font-size:0.62rem;letter-spacing:0.12em;text-transform:uppercase;color:var(--muted);font-weight:500;}
td{padding:0.8rem 1.2rem;font-size:0.82rem;color:var(--text);border-bottom:1px solid var(--border);}
tbody tr:last-child td{border-bottom:none;}
tbody tr{transition:background 0.15s;}
tbody tr:hover{background:rgba(255,255,255,0.025);}
.td-name{font-weight:500;}
.td-cat{
  display:inline-block;font-size:0.68rem;padding:0.18rem 0.55rem;border-radius:100px;
  background:rgba(99,179,237,0.08);color:var(--accent);border:1px solid rgba(99,179,237,0.15);
}
.td-cat.green{background:rgba(126,232,162,0.08);color:var(--accent2);border-color:rgba(126,232,162,0.15);}
.td-cat.orange{background:rgba(246,173,85,0.08);color:var(--accent3);border-color:rgba(246,173,85,0.15);}
.td-cat.red{background:rgba(252,129,129,0.08);color:var(--accent4);border-color:rgba(252,129,129,0.15);}
.td-stock{font-weight:500;}
.td-stock.low{color:var(--accent4);}
.td-stock.ok{color:var(--accent2);}
.td-price{font-family:'Playfair Display',serif;font-size:0.88rem;}
.td-actions{display:flex;gap:0.4rem;}
.act-btn{
  padding:0.28rem 0.65rem;border-radius:6px;font-size:0.68rem;
  font-family:'Outfit',sans-serif;cursor:pointer;border:1px solid var(--border);
  background:var(--surface2);color:var(--muted);transition:all 0.15s;text-decoration:none;display:inline-flex;align-items:center;
}
.act-btn:hover{border-color:var(--accent);color:var(--accent);}
.act-btn.del:hover{border-color:var(--accent4);color:var(--accent4);}

.empty-state{text-align:center;padding:3rem 1rem;color:var(--muted);font-size:0.85rem;}
.empty-state span{font-size:2rem;display:block;margin-bottom:0.75rem;opacity:0.4;}

/* FORM CARD */
.form-card{
  background:var(--surface);border:1px solid var(--border);border-radius:14px;
  overflow:hidden;height:fit-content;position:sticky;top:5rem;
}
.form-head{padding:1.2rem 1.5rem;border-bottom:1px solid var(--border);}
.form-head h3{font-family:'Playfair Display',serif;font-size:1rem;font-weight:400;color:var(--text);}
.form-head p{font-size:0.73rem;color:var(--muted);margin-top:0.1rem;}
.form-body{padding:1.4rem 1.5rem;display:flex;flex-direction:column;gap:1rem;}

.form-group{display:flex;flex-direction:column;gap:0.4rem;}
.form-label{font-size:0.7rem;letter-spacing:0.08em;text-transform:uppercase;color:var(--muted);font-weight:500;}
.form-input,.form-select{
  background:var(--surface2);border:1px solid var(--border);border-radius:9px;
  padding:0.65rem 0.9rem;font-size:0.82rem;font-family:'Outfit',sans-serif;
  color:var(--text);outline:none;transition:border-color 0.2s,box-shadow 0.2s;width:100%;
}
.form-input::placeholder{color:var(--muted);}
.form-input:focus,.form-select:focus{border-color:rgba(99,179,237,0.4);box-shadow:0 0 0 3px rgba(99,179,237,0.06);}
.form-select option{background:var(--bg2);color:var(--text);}
.form-row{display:grid;grid-template-columns:1fr 1fr;gap:0.75rem;}
.form-prefix{position:relative;}
.form-prefix span{
  position:absolute;left:0.9rem;top:50%;transform:translateY(-50%);
  font-size:0.75rem;color:var(--muted);pointer-events:none;
}
.form-prefix .form-input{padding-left:2.5rem;}

.btn-submit{
  width:100%;padding:0.75rem;border-radius:9px;
  font-size:0.82rem;font-family:'Outfit',sans-serif;font-weight:500;
  cursor:pointer;border:none;transition:all 0.2s;margin-top:0.25rem;
  background:linear-gradient(135deg,var(--accent) 0%,#4facde 100%);
  color:#08131f;
}
.btn-submit:hover{transform:translateY(-1px);box-shadow:0 6px 20px rgba(99,179,237,0.3);}
.btn-cancel{
  width:100%;padding:0.65rem;border-radius:9px;
  font-size:0.78rem;font-family:'Outfit',sans-serif;font-weight:500;
  cursor:pointer;background:var(--surface2);border:1px solid var(--border);
  color:var(--muted);transition:all 0.2s;text-align:center;text-decoration:none;display:block;margin-top:0.4rem;
}
.btn-cancel:hover{color:var(--text);border-color:rgba(255,255,255,0.15);}

.edit-banner{
  margin-bottom:0.5rem;padding:0.6rem 0.9rem;border-radius:8px;
  background:rgba(246,173,85,0.08);border:1px solid rgba(246,173,85,0.18);
  font-size:0.73rem;color:var(--accent3);display:flex;align-items:center;gap:0.4rem;
}

@keyframes slideIn{from{opacity:0;transform:translateX(-20px);}to{opacity:1;transform:translateX(0);}}
@keyframes fadeDown{from{opacity:0;transform:translateY(-12px);}to{opacity:1;transform:translateY(0);}}
@keyframes fadeUp{from{opacity:0;transform:translateY(16px);}to{opacity:1;transform:translateY(0);}}

/* SCROLLBAR */
.main::-webkit-scrollbar{width:4px;}
.main::-webkit-scrollbar-track{background:transparent;}
.main::-webkit-scrollbar-thumb{background:rgba(99,179,237,0.2);border-radius:4px;}

/* RESPONSIVE */
@media(max-width:1100px){.main-grid{grid-template-columns:1fr;}.form-card{position:static;}}
@media(max-width:720px){.sidebar{display:none;}.content{padding:1rem;}.topbar{padding:1rem 1.25rem;}.stats-row{flex-wrap:wrap;}}
</style>
</head>
<body>

<div class="mesh"><canvas id="c"></canvas></div>

<?php
// Toast notifikasi
if (isset($_GET['status'])):
  $msg = ''; $type = 'success';
  if ($_GET['status'] === 'tambah') { $msg = '✦ Barang berhasil ditambahkan'; }
  if ($_GET['status'] === 'edit')   { $msg = '✦ Barang berhasil diperbarui'; }
  if ($_GET['status'] === 'hapus')  { $msg = '✦ Barang berhasil dihapus'; $type = 'info'; }
  if ($msg):
?>
<div class="toast <?= $type ?>"><?= $msg ?></div>
<?php endif; endif; ?>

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
      <a href="barang.php" class="nav-item active">
        <span class="nav-icon">◈</span> Kelola Barang
        <span class="nav-badge"><?= $total ?></span>
      </a>
      <a href="transaksi.php" class="nav-item">
        <span class="nav-icon">◎</span> Transaksi
      </a>
      <a href="laporan.php" class="nav-item">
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
        <h1>Kelola <em style="font-style:italic;color:var(--accent)">Barang</em></h1>
        <p id="tgl">Memuat tanggal...</p>
      </div>
      <div class="topbar-right">
        <a href="admin.php" class="topbar-btn ghost">← Dashboard</a>
      </div>
    </div>

    <!-- CONTENT -->
    <div class="content">

      <!-- STATS ROW -->
      <div class="stats-row">
        <div class="mini-stat blue">
          <div class="mini-stat-icon">📦</div>
          <div>
            <div class="mini-stat-val"><?= $totalBarang ?></div>
            <div class="mini-stat-label">Total Barang</div>
          </div>
        </div>
        <div class="mini-stat green">
          <div class="mini-stat-icon">💎</div>
          <div>
            <div class="mini-stat-val"><?= fmtRp($totalNilai) ?></div>
            <div class="mini-stat-label">Nilai Stok</div>
          </div>
        </div>
        <div class="mini-stat orange">
          <div class="mini-stat-icon">🏷️</div>
          <div>
            <div class="mini-stat-val"><?= number_format($totalStok) ?></div>
            <div class="mini-stat-label">Total Stok</div>
          </div>
        </div>
        <div class="mini-stat red">
          <div class="mini-stat-icon">⚠️</div>
          <div>
            <div class="mini-stat-val"><?= $stokMenipis ?></div>
            <div class="mini-stat-label">Stok Menipis</div>
          </div>
        </div>
      </div>

      <!-- MAIN GRID -->
      <div class="main-grid">

        <!-- TABLE -->
        <div class="table-card">
          <div class="table-head">
            <div class="table-head-left">
              <h3>Daftar Barang</h3>
              <p>Menampilkan <?= $totalBarang ?> barang<?= $search ? ' untuk pencarian "<em>'.$search.'</em>"' : '' ?></p>
            </div>
            <form method="GET" class="search-wrap">
              <input type="text" name="q" class="search-input" placeholder="🔍  Cari barang..." value="<?= htmlspecialchars($search) ?>">
              <?php if($search): ?>
              <a href="barang.php" class="act-btn">✕</a>
              <?php endif; ?>
            </form>
          </div>

          <?php if (empty($barangs)): ?>
          <div class="empty-state">
            <span>📭</span>
            <?= $search ? 'Tidak ada barang yang cocok dengan "<strong>'.$search.'</strong>"' : 'Belum ada barang. Tambahkan barang pertama kamu!' ?>
          </div>
          <?php else: ?>
          <table>
            <thead>
              <tr>
                <th>#</th>
                <th>Nama Barang</th>
                <th>Stok</th>
                <th>Harga</th>
                <th>Aksi</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($barangs as $i => $b):
                $stokClass = $b['stok'] < 10 ? 'low' : 'ok';
              ?>
              <tr>
                <td style="color:var(--muted);font-size:0.75rem;"><?= $i+1 ?></td>
                <td class="td-name"><?= htmlspecialchars($b['nama']) ?></td>
                <td class="td-stock <?= $stokClass ?>"><?= number_format($b['stok']) ?></td>
                <td class="td-price">Rp <?= number_format($b['harga'],0,',','.') ?></td>
                <td>
                  <div class="td-actions">
                    <a href="barang.php?edit=<?= $b['id'] ?>" class="act-btn">Edit</a>
                    <a href="barang.php?hapus=<?= $b['id'] ?>" class="act-btn del"
                       onclick="return confirm('Hapus barang <?= addslashes(htmlspecialchars($b['nama'])) ?>?')">Hapus</a>
                  </div>
                </td>
              </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
          <?php endif; ?>
        </div>

        <!-- FORM CARD -->
        <div class="form-card">
          <div class="form-head">
            <?php if ($editData): ?>
            <h3>Edit Barang</h3>
            <p>Perbarui data barang yang dipilih</p>
            <?php else: ?>
            <h3>Tambah Barang</h3>
            <p>Masukkan data barang baru</p>
            <?php endif; ?>
          </div>
          <div class="form-body">

            <?php if ($editData): ?>
            <div class="edit-banner">✏️ Mode edit: <strong><?= htmlspecialchars($editData['nama']) ?></strong></div>
            <?php endif; ?>

            <form method="POST" style="display:contents;">
              <?php if ($editData): ?>
              <input type="hidden" name="id" value="<?= $editData['id'] ?>">
              <?php endif; ?>

              <div class="form-group">
                <label class="form-label">Nama Barang</label>
                <input type="text" name="nama" class="form-input" placeholder="contoh: Beras Premium 5kg" required
                  value="<?= $editData ? htmlspecialchars($editData['nama']) : '' ?>">
              </div>

              <div class="form-row">
                <div class="form-group">
                  <label class="form-label">Harga</label>
                  <div class="form-prefix">
                    <span>Rp</span>
                    <input type="number" name="harga" class="form-input" placeholder="0" min="0" required
                      value="<?= $editData ? $editData['harga'] : '' ?>">
                  </div>
                </div>
                <div class="form-group">
                  <label class="form-label">Stok</label>
                  <input type="number" name="stok" class="form-input" placeholder="0" min="0" required
                    value="<?= $editData ? $editData['stok'] : '' ?>">
                </div>
              </div>

              <?php if ($editData): ?>
              <button type="submit" name="update" class="btn-submit">💾 &nbsp;Simpan Perubahan</button>
              <a href="barang.php" class="btn-cancel">Batal</a>
              <?php else: ?>
              <button type="submit" name="tambah" class="btn-submit">+ &nbsp;Tambah Barang</button>
              <?php endif; ?>
            </form>

          </div>
        </div>

      </div><!-- /main-grid -->
    </div><!-- /content -->
  </main>

</div><!-- /shell -->

<script>
// Tanggal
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

// Auto-hide toast
setTimeout(()=>{const t=document.querySelector('.toast');if(t)t.remove();},3000);
</script>
</body>
</html>
<?php
include "koneksi.php";

// ── Filter Tanggal ──
$dari   = isset($_GET['dari'])   ? $_GET['dari']   : date('Y-m-01');
$sampai = isset($_GET['sampai']) ? $_GET['sampai'] : date('Y-m-d');

$dari_esc   = mysqli_real_escape_string($conn, $dari);
$sampai_esc = mysqli_real_escape_string($conn, $sampai);

// ── Hapus Transaksi ──
if (isset($_GET['hapus'])) {
  $id = (int)$_GET['hapus'];
  mysqli_query($conn, "DELETE FROM transaksi WHERE id_transaksi = $id");
  header("Location: transaksi.php?dari=$dari&sampai=$sampai&status=hapus");
  exit;
}

// ── Ambil Data Transaksi ──
// Deteksi nama kolom primary key tabel users secara otomatis
$pk_check = mysqli_query($conn, "SHOW COLUMNS FROM users LIKE 'id'");
$pk_col   = (mysqli_num_rows($pk_check) > 0) ? 'id' : 'id_user';

$sql = "SELECT t.*, u.username
        FROM transaksi t
        LEFT JOIN users u ON t.user_id = u.$pk_col
        WHERE DATE(t.tanggal) BETWEEN '$dari_esc' AND '$sampai_esc'
        ORDER BY t.id_transaksi DESC";
$result     = mysqli_query($conn, $sql);
$transaksis = [];
while ($row = mysqli_fetch_assoc($result)) $transaksis[] = $row;

// ── Stats ──
$totalTrx        = count($transaksis);
$totalPendapatan = array_sum(array_column($transaksis, 'total'));
$totalBayar      = array_sum(array_column($transaksis, 'bayar'));
$totalKembalian  = array_sum(array_column($transaksis, 'kembalian'));

function fmtRp($n){
  if($n>=1e9) return 'Rp '.number_format($n/1e9,1,',','.').'M';
  if($n>=1e6) return 'Rp '.number_format($n/1e6,1,',','.').'Jt';
  return 'Rp '.number_format($n,0,',','.');
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8"/>
<meta name="viewport" content="width=device-width, initial-scale=1.0"/>
<title>Riwayat Transaksi — MiniKasir</title>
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
.topbar-btn{display:flex;align-items:center;gap:0.5rem;padding:0.55rem 1.1rem;border-radius:8px;font-size:0.78rem;font-family:'Outfit',sans-serif;font-weight:500;cursor:pointer;transition:all 0.2s;border:none;}
.topbar-btn.ghost{background:var(--surface2);border:1px solid var(--border);color:var(--muted);text-decoration:none;}
.topbar-btn.ghost:hover{color:var(--text);border-color:rgba(255,255,255,0.15);}
.content{padding:2rem;flex:1;}

/* TOAST */
.toast{position:fixed;top:1.5rem;right:1.5rem;z-index:999;padding:0.75rem 1.25rem;border-radius:10px;font-size:0.8rem;font-weight:500;display:flex;align-items:center;gap:0.5rem;animation:toastIn 0.3s ease, toastOut 0.3s 2.7s ease forwards;backdrop-filter:blur(20px);}
.toast.info{background:rgba(99,179,237,0.12);border:1px solid rgba(99,179,237,0.2);color:var(--accent);}
@keyframes toastIn{from{opacity:0;transform:translateX(20px);}to{opacity:1;transform:translateX(0);}}
@keyframes toastOut{from{opacity:1;}to{opacity:0;pointer-events:none;}}

/* STATS */
.stats-row{display:flex;gap:1rem;margin-bottom:1.75rem;animation:fadeUp 0.5s 0.15s both;}
.mini-stat{background:var(--surface);border:1px solid var(--border);border-radius:12px;padding:1rem 1.3rem;display:flex;align-items:center;gap:0.85rem;flex:1;transition:border-color 0.2s,transform 0.2s;}
.mini-stat:hover{border-color:rgba(255,255,255,0.12);transform:translateY(-1px);}
.mini-stat-icon{width:34px;height:34px;border-radius:9px;display:flex;align-items:center;justify-content:center;font-size:0.95rem;flex-shrink:0;}
.mini-stat.blue .mini-stat-icon{background:rgba(99,179,237,0.12);}
.mini-stat.green .mini-stat-icon{background:rgba(126,232,162,0.12);}
.mini-stat.orange .mini-stat-icon{background:rgba(246,173,85,0.12);}
.mini-stat.red .mini-stat-icon{background:rgba(252,129,129,0.12);}
.mini-stat-val{font-family:'Playfair Display',serif;font-size:1.35rem;font-weight:700;line-height:1;}
.mini-stat.blue .mini-stat-val{color:var(--accent);}
.mini-stat.green .mini-stat-val{color:var(--accent2);}
.mini-stat.orange .mini-stat-val{color:var(--accent3);}
.mini-stat.red .mini-stat-val{color:var(--accent4);}
.mini-stat-label{font-size:0.7rem;color:var(--muted);margin-top:0.2rem;}

/* FILTER */
.filter-bar{background:var(--surface);border:1px solid var(--border);border-radius:12px;padding:1rem 1.5rem;margin-bottom:1.25rem;display:flex;align-items:center;gap:1rem;flex-wrap:wrap;animation:fadeUp 0.5s 0.2s both;}
.filter-label{font-size:0.7rem;letter-spacing:0.08em;text-transform:uppercase;color:var(--muted);font-weight:500;white-space:nowrap;}
.filter-input{background:var(--surface2);border:1px solid var(--border);border-radius:8px;padding:0.45rem 0.75rem;font-size:0.78rem;font-family:'Outfit',sans-serif;color:var(--text);outline:none;transition:border-color 0.2s;}
.filter-input:focus{border-color:rgba(99,179,237,0.4);}
.filter-btn{padding:0.45rem 1rem;border-radius:8px;font-size:0.78rem;font-family:'Outfit',sans-serif;font-weight:500;cursor:pointer;background:linear-gradient(135deg,var(--accent),#4facde);color:#08131f;border:none;transition:all 0.2s;}
.filter-btn:hover{transform:translateY(-1px);box-shadow:0 4px 15px rgba(99,179,237,0.3);}
.filter-reset{padding:0.45rem 0.85rem;border-radius:8px;font-size:0.78rem;font-family:'Outfit',sans-serif;color:var(--muted);background:var(--surface2);border:1px solid var(--border);text-decoration:none;transition:all 0.2s;}
.filter-reset:hover{color:var(--text);}
.filter-info{margin-left:auto;font-size:0.73rem;color:var(--muted);}

/* TABLE */
.table-card{background:var(--surface);border:1px solid var(--border);border-radius:14px;overflow:hidden;animation:fadeUp 0.5s 0.25s both;}
.table-head{display:flex;align-items:center;justify-content:space-between;padding:1.2rem 1.5rem;border-bottom:1px solid var(--border);gap:1rem;flex-wrap:wrap;}
.table-head-left h3{font-family:'Playfair Display',serif;font-size:1rem;font-weight:400;}
.table-head-left p{font-size:0.73rem;color:var(--muted);margin-top:0.1rem;}
table{width:100%;border-collapse:collapse;}
thead tr{border-bottom:1px solid var(--border);}
th{padding:0.75rem 1.2rem;text-align:left;font-size:0.62rem;letter-spacing:0.12em;text-transform:uppercase;color:var(--muted);font-weight:500;}
td{padding:0.85rem 1.2rem;font-size:0.82rem;color:var(--text);border-bottom:1px solid var(--border);}
tbody tr:last-child td{border-bottom:none;}
tbody tr{transition:background 0.15s;}
tbody tr:hover{background:rgba(255,255,255,0.025);}
.td-price{font-family:'Playfair Display',serif;font-size:0.88rem;}
.td-green{color:var(--accent2);}
.td-blue{color:var(--accent);}
.td-orange{color:var(--accent3);}
.td-muted{color:var(--muted);font-size:0.75rem;}
.td-actions{display:flex;gap:0.4rem;}
.act-btn{padding:0.28rem 0.65rem;border-radius:6px;font-size:0.68rem;font-family:'Outfit',sans-serif;cursor:pointer;border:1px solid var(--border);background:var(--surface2);color:var(--muted);transition:all 0.15s;text-decoration:none;display:inline-flex;align-items:center;}
.act-btn:hover{border-color:var(--accent);color:var(--accent);}
.act-btn.del:hover{border-color:var(--accent4);color:var(--accent4);}
.kasir-badge{display:inline-flex;align-items:center;gap:0.3rem;font-size:0.68rem;padding:0.2rem 0.55rem;border-radius:100px;background:rgba(99,179,237,0.08);color:var(--accent);border:1px solid rgba(99,179,237,0.15);}
.empty-state{text-align:center;padding:4rem 1rem;color:var(--muted);}
.empty-state span{font-size:2.5rem;display:block;margin-bottom:0.75rem;opacity:0.3;}
.empty-state p{font-size:0.85rem;}
.table-footer{padding:1rem 1.5rem;border-top:1px solid var(--border);display:flex;gap:2rem;justify-content:flex-end;flex-wrap:wrap;}
.tfoot-item{font-size:0.75rem;color:var(--muted);}
.tfoot-item strong{font-family:'Playfair Display',serif;font-size:0.95rem;margin-left:0.3rem;}

@keyframes slideIn{from{opacity:0;transform:translateX(-20px);}to{opacity:1;transform:translateX(0);}}
@keyframes fadeDown{from{opacity:0;transform:translateY(-12px);}to{opacity:1;transform:translateY(0);}}
@keyframes fadeUp{from{opacity:0;transform:translateY(16px);}to{opacity:1;transform:translateY(0);}}
.main::-webkit-scrollbar{width:4px;}
.main::-webkit-scrollbar-track{background:transparent;}
.main::-webkit-scrollbar-thumb{background:rgba(99,179,237,0.2);border-radius:4px;}
@media(max-width:720px){.sidebar{display:none;}.content{padding:1rem;}.topbar{padding:1rem 1.25rem;}.stats-row{flex-wrap:wrap;}}
</style>
</head>
<body>

<div class="mesh"><canvas id="c"></canvas></div>

<?php if (isset($_GET['status']) && $_GET['status'] === 'hapus'): ?>
<div class="toast info">✦ Transaksi berhasil dihapus</div>
<?php endif; ?>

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
      </a>
      <a href="transaksi.php" class="nav-item active">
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
    <div class="topbar">
      <div class="topbar-left">
        <h1>Riwayat <em style="font-style:italic;color:var(--accent)">Transaksi</em></h1>
        <p id="tgl">Memuat tanggal...</p>
      </div>
      <div class="topbar-right">
        <a href="admin.php" class="topbar-btn ghost">← Dashboard</a>
      </div>
    </div>

    <div class="content">

      <!-- STATS -->
      <div class="stats-row">
        <div class="mini-stat blue">
          <div class="mini-stat-icon">🧾</div>
          <div>
            <div class="mini-stat-val"><?= $totalTrx ?></div>
            <div class="mini-stat-label">Total Transaksi</div>
          </div>
        </div>
        <div class="mini-stat green">
          <div class="mini-stat-icon">💰</div>
          <div>
            <div class="mini-stat-val"><?= fmtRp($totalPendapatan) ?></div>
            <div class="mini-stat-label">Total Pendapatan</div>
          </div>
        </div>
        <div class="mini-stat orange">
          <div class="mini-stat-icon">💳</div>
          <div>
            <div class="mini-stat-val"><?= fmtRp($totalBayar) ?></div>
            <div class="mini-stat-label">Total Dibayar</div>
          </div>
        </div>
        <div class="mini-stat red">
          <div class="mini-stat-icon">↩️</div>
          <div>
            <div class="mini-stat-val"><?= fmtRp($totalKembalian) ?></div>
            <div class="mini-stat-label">Total Kembalian</div>
          </div>
        </div>
      </div>

      <!-- FILTER -->
      <form method="GET" class="filter-bar">
        <span class="filter-label">📅 Filter Tanggal</span>
        <input type="date" name="dari" class="filter-input" value="<?= htmlspecialchars($dari) ?>">
        <span class="filter-label" style="opacity:0.5;">s/d</span>
        <input type="date" name="sampai" class="filter-input" value="<?= htmlspecialchars($sampai) ?>">
        <button type="submit" class="filter-btn">Terapkan</button>
        <a href="transaksi.php" class="filter-reset">Reset</a>
        <span class="filter-info"><?= date('d M Y', strtotime($dari)) ?> — <?= date('d M Y', strtotime($sampai)) ?></span>
      </form>

      <!-- TABLE -->
      <div class="table-card">
        <div class="table-head">
          <div class="table-head-left">
            <h3>Daftar Transaksi</h3>
            <p>Menampilkan <?= $totalTrx ?> transaksi pada periode yang dipilih</p>
          </div>
        </div>

        <?php if (empty($transaksis)): ?>
        <div class="empty-state">
          <span>🧾</span>
          <p>Tidak ada transaksi pada periode<br>
          <strong><?= date('d M Y', strtotime($dari)) ?> — <?= date('d M Y', strtotime($sampai)) ?></strong></p>
        </div>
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
              <th>Aksi</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($transaksis as $i => $t): ?>
            <tr>
              <td class="td-muted"><?= $i + 1 ?></td>
              <td style="font-family:'Playfair Display',serif;font-size:0.88rem;color:var(--accent);">
                #<?= str_pad($t['id_transaksi'], 4, '0', STR_PAD_LEFT) ?>
              </td>
              <td>
                <div><?= date('d M Y', strtotime($t['tanggal'])) ?></div>
                <div class="td-muted"><?= date('H:i', strtotime($t['tanggal'])) ?></div>
              </td>
              <td>
                <span class="kasir-badge">
                  👤 <?= htmlspecialchars($t['username'] ?? 'Kasir #'.$t['user_id']) ?>
                </span>
              </td>
              <td class="td-price td-green">Rp <?= number_format($t['total'],0,',','.') ?></td>
              <td class="td-price td-blue">Rp <?= number_format($t['bayar'],0,',','.') ?></td>
              <td class="td-price td-orange">Rp <?= number_format($t['kembalian'],0,',','.') ?></td>
              <td>
                <div class="td-actions">
                  <a href="detail_transaksi.php?id=<?= $t['id_transaksi'] ?>" class="act-btn">Detail</a>
                  <a href="transaksi.php?hapus=<?= $t['id_transaksi'] ?>&dari=<?= urlencode($dari) ?>&sampai=<?= urlencode($sampai) ?>"
                     class="act-btn del"
                     onclick="return confirm('Hapus transaksi #<?= str_pad($t['id_transaksi'],4,'0',STR_PAD_LEFT) ?>?')">Hapus</a>
                </div>
              </td>
            </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
        <div class="table-footer">
          <span class="tfoot-item">Total Pendapatan: <strong style="color:var(--accent2);">Rp <?= number_format($totalPendapatan,0,',','.') ?></strong></span>
          <span class="tfoot-item">Total Kembalian: <strong style="color:var(--accent3);">Rp <?= number_format($totalKembalian,0,',','.') ?></strong></span>
        </div>
        <?php endif; ?>
      </div>

    </div>
  </main>
</div>

<script>
document.getElementById('tgl').textContent = new Date().toLocaleDateString('id-ID',{weekday:'long',year:'numeric',month:'long',day:'numeric'});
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
setTimeout(()=>{const t=document.querySelector('.toast');if(t)t.remove();},3000);
</script>
</body>
</html>
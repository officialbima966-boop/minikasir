<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8"/>
<meta name="viewport" content="width=device-width, initial-scale=1.0"/>
<title>Login</title>
<link href="https://fonts.googleapis.com/css2?family=Playfair+Display:ital,wght@0,400;0,700;1,400&family=Outfit:wght@300;400;500&display=swap" rel="stylesheet"/>
<style>
*,*::before,*::after{box-sizing:border-box;margin:0;padding:0}
:root{
  --bg:#080b12;
  --surface:rgba(255,255,255,0.03);
  --border:rgba(255,255,255,0.07);
  --border-glow:rgba(99,179,237,0.35);
  --accent:#63b3ed;
  --accent2:#7ee8a2;
  --text:#e2e8f0;
  --muted:#718096;
}
html,body{height:100%;font-family:'Outfit',sans-serif;background:var(--bg);overflow:hidden}

.mesh{position:fixed;inset:0;z-index:0}
.mesh canvas{position:absolute;inset:0;width:100%;height:100%}

.layout{
  position:relative;z-index:10;
  display:grid;
  grid-template-columns:1fr 1px 1fr;
  height:100vh;
  width:100%;
}

/* LEFT */
.left{
  display:flex;flex-direction:column;
  justify-content:center;align-items:center;
  padding:5rem 4rem;
  position:relative;
  overflow:hidden;
  text-align:center;
}
.left::before{
  content:'';
  position:absolute;inset:0;
  background:linear-gradient(135deg,rgba(99,179,237,0.06) 0%,transparent 60%);
}
.left-num{
  font-family:'Playfair Display',serif;
  font-size:clamp(6rem,14vw,13rem);
  line-height:0.85;
  font-weight:700;
  color:rgba(255,255,255,0.04);
  position:absolute;
  bottom:-1rem;left:-1rem;
  pointer-events:none;
  user-select:none;
}
.left-inner{
  display:flex;flex-direction:column;
  align-items:center;
  position:relative;
  z-index:1;
}
.tag{
  font-size:0.68rem;
  letter-spacing:0.3em;
  text-transform:uppercase;
  color:var(--accent);
  background:rgba(99,179,237,0.08);
  border:1px solid rgba(99,179,237,0.2);
  padding:0.3rem 0.8rem;
  border-radius:100px;
  margin-bottom:2rem;
  animation:fadeSlide 0.8s 0.1s both;
}
.left h1{
  font-family:'Playfair Display',serif;
  font-size:clamp(2.2rem,4vw,3.6rem);
  font-weight:400;
  line-height:1.15;
  color:var(--text);
  animation:fadeSlide 0.8s 0.2s both;
}
.left h1 em{
  font-style:italic;
  color:var(--accent);
}
.left p{
  margin-top:1.5rem;
  font-size:0.9rem;
  line-height:1.7;
  color:var(--muted);
  max-width:320px;
  animation:fadeSlide 0.8s 0.3s both;
}
.stats{
  display:flex;gap:2rem;
  margin-top:2.5rem;
  animation:fadeSlide 0.8s 0.4s both;
  justify-content:center;
}
.stat{text-align:center;}
.stat span{
  display:block;
  font-family:'Playfair Display',serif;
  font-size:1.8rem;
  color:var(--text);
  font-weight:700;
}
.stat small{
  font-size:0.7rem;
  color:var(--muted);
  letter-spacing:0.1em;
  text-transform:uppercase;
}

/* DIVIDER */
.divider{
  width:1px;
  background:linear-gradient(to bottom, transparent, var(--border) 20%, var(--border) 80%, transparent);
  position:relative;
}
.divider::after{
  content:'';
  position:absolute;
  left:50%;top:50%;
  transform:translate(-50%,-50%);
  width:8px;height:8px;
  background:var(--accent);
  border-radius:50%;
  box-shadow:0 0 20px var(--accent);
  animation:pulse 2s ease-in-out infinite;
}
@keyframes pulse{
  0%,100%{box-shadow:0 0 8px var(--accent);}
  50%{box-shadow:0 0 24px var(--accent),0 0 40px rgba(99,179,237,0.3);}
}

/* RIGHT */
.right{
  display:flex;flex-direction:column;
  justify-content:center;align-items:center;
  padding:3rem;
}
.card{
  width:100%;max-width:400px;
  background:rgba(255,255,255,0.03);
  border:1px solid var(--border);
  border-radius:16px;
  padding:2.8rem;
  position:relative;
  overflow:hidden;
  animation:fadeUp 0.9s 0.2s both;
}
.card::before{
  content:'';
  position:absolute;
  top:-80px;right:-80px;
  width:200px;height:200px;
  background:radial-gradient(circle,rgba(99,179,237,0.15) 0%,transparent 70%);
  pointer-events:none;
}
.card::after{
  content:'';
  position:absolute;
  bottom:-60px;left:-60px;
  width:160px;height:160px;
  background:radial-gradient(circle,rgba(126,232,162,0.1) 0%,transparent 70%);
  pointer-events:none;
}
.card-head{margin-bottom:2.2rem;text-align:center;}
.card-head h2{
  font-family:'Playfair Display',serif;
  font-size:1.75rem;
  font-weight:400;
  color:var(--text);
}
.card-head p{
  margin-top:0.35rem;
  font-size:0.82rem;
  color:var(--muted);
}

/* FLOATING LABEL */
.field{
  position:relative;
  margin-bottom:1.4rem;
}
.field label{
  position:absolute;
  top:50%;left:1rem;
  transform:translateY(-50%);
  font-size:0.82rem;
  color:var(--muted);
  pointer-events:none;
  transition:all 0.25s cubic-bezier(0.4,0,0.2,1);
}
.field input{
  width:100%;
  background:rgba(255,255,255,0.04);
  border:1px solid var(--border);
  border-radius:10px;
  padding:1.1rem 1rem 0.45rem;
  color:var(--text);
  font-family:'Outfit',sans-serif;
  font-size:0.9rem;
  font-weight:400;
  outline:none;
  transition:all 0.25s;
}
.field input::placeholder{color:transparent;}
.field input:focus{
  border-color:var(--border-glow);
  background:rgba(99,179,237,0.04);
  box-shadow:0 0 0 3px rgba(99,179,237,0.08);
}
.field input:focus + label,
.field input:not(:placeholder-shown) + label{
  top:0.55rem;
  transform:translateY(0);
  font-size:0.65rem;
  letter-spacing:0.06em;
  color:var(--accent);
}
.field-icon{
  position:absolute;right:1rem;top:50%;
  transform:translateY(-50%);
  color:var(--muted);
  font-size:1rem;
  transition:color 0.2s;
  cursor:pointer;
}
.field input:focus ~ .field-icon{color:var(--accent);}

/* OPTIONS */
.opts{
  display:flex;justify-content:space-between;align-items:center;
  margin-bottom:1.8rem;
}
.remember{
  display:flex;align-items:center;gap:0.5rem;
  cursor:pointer;
}
.remember input{
  width:14px;height:14px;
  accent-color:var(--accent);
  cursor:pointer;
}
.remember span{font-size:0.78rem;color:var(--muted);}
.forgot{
  font-size:0.78rem;
  color:var(--accent);
  text-decoration:none;
  opacity:0.7;
  transition:opacity 0.2s;
}
.forgot:hover{opacity:1;}

/* BUTTON */
.btn{
  width:100%;
  padding:0.85rem;
  background:linear-gradient(135deg,var(--accent) 0%,#4facde 100%);
  border:none;border-radius:10px;
  color:#08131f;
  font-family:'Outfit',sans-serif;
  font-size:0.85rem;
  font-weight:500;
  letter-spacing:0.08em;
  cursor:pointer;
  position:relative;overflow:hidden;
  transition:transform 0.15s,box-shadow 0.3s;
}
.btn:hover{
  transform:translateY(-2px);
  box-shadow:0 8px 30px rgba(99,179,237,0.3);
}
.btn:active{transform:translateY(0);}
.btn::before{
  content:'';
  position:absolute;top:0;left:-100%;
  width:60%;height:100%;
  background:linear-gradient(to right,transparent,rgba(255,255,255,0.18),transparent);
  transition:left 0.5s ease;
}
.btn:hover::before{left:150%;}

/* SEPARATOR */
.sep{
  display:flex;align-items:center;gap:1rem;
  margin:1.5rem 0;
}
.sep span{flex:1;height:1px;background:var(--border);}
.sep p{font-size:0.72rem;color:var(--muted);white-space:nowrap;}

/* OAUTH */
.oauth{
  display:grid;grid-template-columns:1fr 1fr;gap:0.75rem;
}
.oauth-btn{
  display:flex;align-items:center;justify-content:center;gap:0.5rem;
  padding:0.65rem;
  background:rgba(255,255,255,0.04);
  border:1px solid var(--border);
  border-radius:8px;
  cursor:pointer;
  font-size:0.78rem;
  color:var(--text);
  font-family:'Outfit',sans-serif;
  transition:all 0.2s;
}
.oauth-btn:hover{
  background:rgba(255,255,255,0.07);
  border-color:rgba(255,255,255,0.15);
}
.oauth-btn svg{width:16px;height:16px;}

.foot{
  text-align:center;
  margin-top:1.5rem;
  font-size:0.76rem;
  color:var(--muted);
}
.foot a{color:var(--accent);text-decoration:none;}

@keyframes fadeSlide{
  from{opacity:0;transform:translateY(-20px);}
  to{opacity:1;transform:translateY(0);}
}
@keyframes fadeUp{
  from{opacity:0;transform:translateY(24px);}
  to{opacity:1;transform:translateY(0);}
}

/* RESPONSIVE */
@media(max-width:900px){
  .layout{
    grid-template-columns:1fr;
    grid-template-rows:auto auto;
    overflow-y:auto;
    height:auto;
    min-height:100vh;
  }
  html,body{overflow:auto;}
  .divider{display:none;}
  .left{
    padding:3rem 2rem 2rem;
    min-height:auto;
  }
  .right{
    padding:2rem 1.5rem 3rem;
  }
}
</style>
</head>
<body>

<div class="mesh">
  <canvas id="c"></canvas>
</div>

<div class="layout">

  <!-- LEFT PANEL -->
  <div class="left">
    <div class="left-inner">
      
      <h1>Selamat<br/>Datang <em>Kembali</em></h1>
      <p>Kelola semua aktivitas Anda dalam satu dasbor yang elegan dan intuitif.</p>
      <div class="stats">
        <div class="stat">
          <span>12K+</span>
          <small>Pengguna aktif</small>
        </div>
        <div class="stat">
          <span>99.9%</span>
          <small>Uptime</small>
        </div>
        <div class="stat">
          <span>256-bit</span>
          <small>Enkripsi SSL</small>
        </div>
      </div>
    </div>
    <div class="left-num">01</div>
  </div>

  <div class="divider"></div>

  <!-- RIGHT PANEL -->
  <div class="right">
    <div class="card">
      <div class="card-head">
        <h2>Masuk Akun</h2>
        <p>Isi detail Anda untuk melanjutkan</p>
      </div>

      <form action="proses_login.php" method="POST">
        <div class="field">
          <input type="text" id="username" name="username" placeholder="username" autocomplete="off"/>
          <label for="username">Username</label>
          <span class="field-icon">◎</span>
        </div>
        <div class="field">
          <input type="password" id="password" name="password" placeholder="password"/>
          <label for="password">Password</label>
          <span class="field-icon" id="eye">◉</span>
        </div>
        <div class="opts">
          <label class="remember">
            <input type="checkbox" name="remember"/>
            <span>Ingat saya</span>
          </label>
          <a href="lupa_password.php" class="forgot">Lupa password?</a>
        </div>
        <button type="submit" class="btn">Masuk Sekarang →</button>
      </form>

      <div class="sep">
        <span></span>
        <p>atau masuk dengan</p>
        <span></span>
      </div>

      <div class="oauth">
        <button class="oauth-btn" type="button">
          <svg viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
            <path d="M22.56 12.25c0-.78-.07-1.53-.2-2.25H12v4.26h5.92c-.26 1.37-1.04 2.53-2.21 3.31v2.77h3.57c2.08-1.92 3.28-4.74 3.28-8.09z" fill="#4285F4"/>
            <path d="M12 23c2.97 0 5.46-.98 7.28-2.66l-3.57-2.77c-.98.66-2.23 1.06-3.71 1.06-2.86 0-5.29-1.93-6.16-4.53H2.18v2.84C3.99 20.53 7.7 23 12 23z" fill="#34A853"/>
            <path d="M5.84 14.09c-.22-.66-.35-1.36-.35-2.09s.13-1.43.35-2.09V7.07H2.18C1.43 8.55 1 10.22 1 12s.43 3.45 1.18 4.93l3.66-2.84z" fill="#FBBC05"/>
            <path d="M12 5.38c1.62 0 3.06.56 4.21 1.64l3.15-3.15C17.45 2.09 14.97 1 12 1 7.7 1 3.99 3.47 2.18 7.07l3.66 2.84c.87-2.6 3.3-4.53 6.16-4.53z" fill="#EA4335"/>
          </svg>
          Google
        </button>
        <button class="oauth-btn" type="button">
          <svg viewBox="0 0 24 24" fill="currentColor">
            <path d="M12 0C5.37 0 0 5.37 0 12c0 5.31 3.435 9.795 8.205 11.385.6.105.825-.255.825-.57 0-.285-.015-1.23-.015-2.235-3.015.555-3.795-.735-4.035-1.41-.135-.345-.72-1.41-1.23-1.695-.42-.225-1.02-.78-.015-.795.945-.015 1.62.87 1.845 1.23 1.08 1.815 2.805 1.305 3.495.99.105-.78.42-1.305.765-1.605-2.67-.3-5.46-1.335-5.46-5.925 0-1.305.465-2.385 1.23-3.225-.12-.3-.54-1.53.12-3.18 0 0 1.005-.315 3.3 1.23.96-.27 1.98-.405 3-.405s2.04.135 3 .405c2.295-1.56 3.3-1.23 3.3-1.23.66 1.65.24 2.88.12 3.18.765.84 1.23 1.905 1.23 3.225 0 4.605-2.805 5.625-5.475 5.925.435.375.81 1.095.81 2.22 0 1.605-.015 2.895-.015 3.3 0 .315.225.69.825.57A12.02 12.02 0 0024 12c0-6.63-5.37-12-12-12z"/>
          </svg>
          GitHub
        </button>
      </div>

      <p class="foot">Belum punya akun? <a href="register.php">Daftar gratis</a></p>
    </div>
  </div>

</div>

<script>
const canvas = document.getElementById('c');
const ctx = canvas.getContext('2d');
let W, H, pts;

function resize() {
  W = canvas.width = window.innerWidth;
  H = canvas.height = window.innerHeight;
  init();
}

function init() {
  pts = Array.from({ length: 55 }, () => ({
    x: Math.random() * W,
    y: Math.random() * H,
    vx: (Math.random() - 0.5) * 0.3,
    vy: (Math.random() - 0.5) * 0.3,
    r: Math.random() * 1.5 + 0.5
  }));
}

function draw() {
  ctx.clearRect(0, 0, W, H);
  for (let i = 0; i < pts.length; i++) {
    for (let j = i + 1; j < pts.length; j++) {
      const dx = pts[i].x - pts[j].x;
      const dy = pts[i].y - pts[j].y;
      const d = Math.sqrt(dx * dx + dy * dy);
      if (d < 130) {
        ctx.beginPath();
        ctx.moveTo(pts[i].x, pts[i].y);
        ctx.lineTo(pts[j].x, pts[j].y);
        ctx.strokeStyle = `rgba(99,179,237,${0.06 * (1 - d / 130)})`;
        ctx.lineWidth = 0.5;
        ctx.stroke();
      }
    }
  }
  pts.forEach(p => {
    ctx.beginPath();
    ctx.arc(p.x, p.y, p.r, 0, Math.PI * 2);
    ctx.fillStyle = 'rgba(99,179,237,0.25)';
    ctx.fill();
    p.x += p.vx;
    p.y += p.vy;
    if (p.x < 0 || p.x > W) p.vx *= -1;
    if (p.y < 0 || p.y > H) p.vy *= -1;
  });
  requestAnimationFrame(draw);
}

window.addEventListener('resize', resize);
resize();
draw();

const eye = document.getElementById('eye');
const pwd = document.getElementById('password');
eye.addEventListener('click', () => {
  if (pwd.type === 'password') {
    pwd.type = 'text';
    eye.textContent = '◎';
  } else {
    pwd.type = 'password';
    eye.textContent = '◉';
  }
});
</script>
</body>
</html>
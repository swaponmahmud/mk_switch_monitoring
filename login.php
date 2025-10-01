<?php
require_once __DIR__.'/config.php';
require_once __DIR__.'/db.php';

ini_set('session.use_strict_mode', 1);
session_set_cookie_params(['lifetime'=>0,'path'=>'/','httponly'=>true,'samesite'=>'Lax']);
session_start();

$pdo = db();
$error = '';
$setup_mode = false;

// check if users exist
$hasUsers = (int)$pdo->query("SELECT COUNT(*) FROM users WHERE active=1")->fetchColumn();

if (!$hasUsers) {
  // Initial admin setup
  $setup_mode = true;
  if ($_SERVER['REQUEST_METHOD']==='POST' && ($_POST['mode'] ?? '')==='setup') {
    $u = trim($_POST['user'] ?? '');
    $p = $_POST['pass'] ?? '';
    $c = $_POST['confirm'] ?? '';
    if ($u==='' || $p==='') { $error = 'Username/Password required'; }
    elseif ($p !== $c) { $error = 'Passwords do not match'; }
    else {
      $hash = password_hash($p, PASSWORD_DEFAULT);
      $stmt = $pdo->prepare("INSERT INTO users (username, pass_hash, role, active) VALUES (?,?, 'admin', 1)");
      $stmt->execute([$u, $hash]);
      // auto login
      session_regenerate_id(true);
      $_SESSION['auth'] = ['user_id'=>$pdo->lastInsertId(), 'username'=>$u, 'role'=>'admin', 'time'=>time()];
      header("Location: index.php"); exit;
    }
  }
} else if ($_SERVER['REQUEST_METHOD']==='POST') {
  // Normal login
  $u = trim($_POST['user'] ?? '');
  $p = $_POST['pass'] ?? '';
  $stmt = $pdo->prepare("SELECT id, username, pass_hash, role, active FROM users WHERE username=? LIMIT 1");
  $stmt->execute([$u]);
  $user = $stmt->fetch();
  if ($user && (int)$user['active']===1 && password_verify($p, $user['pass_hash'])) {
    session_regenerate_id(true);
    $_SESSION['auth'] = ['user_id'=>(int)$user['id'],'username'=>$user['username'],'role'=>$user['role'],'time'=>time()];
    $next = $_GET['next'] ?? 'index.php';
    header("Location: {$next}"); exit;
  } else {
    $error = 'ভুল ইউজারনেম/পাসওয়ার্ড বা অ্যাকাউন্ট নিষ্ক্রিয়।';
  }
}
?>
<!DOCTYPE html>
<html lang="bn">
<head>
  <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?=htmlspecialchars($setup_mode ? 'Initial Setup' : 'Login')?> — <?=htmlspecialchars(APP_NAME)?></title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
  <style>
    :root{
      --brand:#0d6efd;
      --glass-bg: rgba(255,255,255,0.82);
      --glass-br: 16px;
    }
    body{
      min-height:100vh;
      background:
        linear-gradient( to bottom right, rgba(255,255,255,0.9), rgba(255,255,255,0.6) ),
        url('https://images.unsplash.com/photo-1581092580495-0782a7a44e78?q=80&w=1600&auto=format&fit=crop'); /* network cable close-up */
      background-size: cover;
      background-position: center;
      backdrop-filter: blur(0px);
    }
    .hero-overlay{
      position: fixed; inset: 0;
      background: radial-gradient(1000px 600px at 10% 10%, rgba(13,110,253,0.08), transparent 60%),
                  radial-gradient(800px 500px at 90% 90%, rgba(32,201,151,0.08), transparent 60%);
      pointer-events:none;
    }
    .brand-badge{
      display:inline-flex; align-items:center; gap:.5rem;
      font-weight:600; color:#0b5ed7;
    }
    .login-wrap{
      display:flex; align-items:center; justify-content:center; min-height:100vh;
      padding: 24px;
    }
    .glass-card{
      border-radius: var(--glass-br);
      background: var(--glass-bg);
      box-shadow: 0 20px 40px rgba(0,0,0,0.12);
      border: 1px solid rgba(0,0,0,0.06);
      backdrop-filter: blur(6px);
      overflow: hidden;
    }
    .card-head{
      background: linear-gradient(90deg, rgba(13,110,253,0.95), rgba(32,201,151,0.95));
      color:#fff;
    }
    .soft-note{
      font-size:.9rem; color:#6c757d;
    }
    .input-group .btn{
      border-color:#ced4da;
    }
    .footer-link{
      color:#6c757d; text-decoration:none;
    }
    .footer-link:hover{ color:#495057; text-decoration:underline; }
  </style>
</head>
<body>
<div class="hero-overlay"></div>

<div class="login-wrap container">
  <div class="col-12 col-sm-10 col-md-7 col-lg-5">
    <div class="glass-card">
      <div class="card-head p-3 d-flex justify-content-between align-items-center">
        <div class="brand-badge">
          <i class="bi bi-hdd-network"></i>
          <span><?=htmlspecialchars(APP_NAME)?></span>
        </div>
        <span class="badge bg-light text-dark">
          <?= $setup_mode ? 'Initial Admin Setup' : 'Secure Login' ?>
        </span>
      </div>

      <div class="p-4">
        <?php if($error): ?>
          <div class="alert alert-danger py-2 mb-3"><?=$error?></div>
        <?php endif; ?>

        <?php if($setup_mode): ?>
          <div class="soft-note mb-3">প্রথমে একজন <strong>Admin</strong> একাউন্ট তৈরি করুন।</div>
          <form method="post" autocomplete="off">
            <input type="hidden" name="mode" value="setup">

            <div class="mb-3">
              <label class="form-label">Admin Username</label>
              <input class="form-control" name="user" required autofocus>
            </div>

            <div class="mb-3">
              <label class="form-label">Password</label>
              <div class="input-group">
                <input type="password" class="form-control" name="pass" id="pass_setup" required>
                <button class="btn btn-outline-secondary" type="button" onclick="togglePass('pass_setup', this)" aria-label="Show/Hide password">
                  <i class="bi bi-eye"></i>
                </button>
              </div>
            </div>

            <div class="mb-3">
              <label class="form-label">Confirm Password</label>
              <div class="input-group">
                <input type="password" class="form-control" name="confirm" id="confirm_setup" required>
                <button class="btn btn-outline-secondary" type="button" onclick="togglePass('confirm_setup', this)" aria-label="Show/Hide confirm">
                  <i class="bi bi-eye"></i>
                </button>
              </div>
            </div>

            <button class="btn btn-primary w-100">Create Admin</button>
            <div class="soft-note mt-2">Password অন্তত ৮ অক্ষর রাখুন।</div>
          </form>

        <?php else: ?>
          <div class="soft-note mb-3">আপনার অ্যাকাউন্ট দিয়ে লগইন করুন।</div>
          <form method="post" autocomplete="off">
            <div class="mb-3">
              <label class="form-label">Username</label>
              <input class="form-control" name="user" required autofocus>
            </div>

            <div class="mb-3">
              <label class="form-label">Password</label>
              <div class="input-group">
                <input type="password" class="form-control" name="pass" id="pass_login" required>
                <button class="btn btn-outline-secondary" type="button" onclick="togglePass('pass_login', this)" aria-label="Show/Hide password">
                  <i class="bi bi-eye"></i>
                </button>
              </div>
            </div>

            <button class="btn btn-primary w-100">Login</button>
            <div class="d-flex justify-content-between mt-2">
              <span class="soft-note">Forgot password? (admin only)</span>
              <!-- ভবিষ্যতে রিকভারি লিংক যোগ করতে পারেন -->
            </div>
          </form>
        <?php endif; ?>
      </div>

      <div class="px-4 pb-4">
        <hr class="mt-0">
        <div class="d-flex justify-content-between align-items-center">
          <span class="text-muted small">© <?=date('Y')?> · Secure Portal</span>
          <a href="https://facebook.com/bapa.swapon" target="_blank" rel="noopener" class="footer-link small d-inline-flex align-items-center">
            <i class="bi bi-facebook me-1"></i> BAPA
          </a>
        </div>
      </div>
    </div>
  </div>
</div>

<script>
function togglePass(id, btn){
  const el = document.getElementById(id);
  const icon = btn.querySelector("i");
  if (!el) return;
  if (el.type === "password") {
    el.type = "text";
    icon.classList.remove("bi-eye");
    icon.classList.add("bi-eye-slash");
  } else {
    el.type = "password";
    icon.classList.remove("bi-eye-slash");
    icon.classList.add("bi-eye");
  }
}
</script>
</body>
</html>

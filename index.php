<?php
require_once __DIR__.'/auth.php';
require_login();  // auth.php ইতিমধ্যে db.php include করেছে
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <title>Switch Inventory</title>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
  <style>
    body{ background:#f3f6fb; font-family:"Segoe UI", Arial, sans-serif; }
    .hero{ background:linear-gradient(135deg,#2563eb,#22c55e); color:#fff; border-radius:18px; padding:18px 22px; margin:16px 0; }
    .grid{ display:grid; gap:14px; }
    @media (min-width:576px){ .grid{ grid-template-columns:repeat(2,1fr);} }
    @media (min-width:992px){ .grid{ grid-template-columns:repeat(3,1fr);} }
    @media (min-width:1400px){ .grid{ grid-template-columns:repeat(4,1fr);} }
    .sw-card{ background:#fff; border:1px solid #e5e7eb; border-radius:14px; padding:14px; box-shadow:0 8px 20px rgba(0,0,0,.05); }
    .sw-card h5{ margin:0 0 4px; font-weight:800; }
    .meta{ color:#475569; font-size:13px; }
    .ip-line{ display:flex; align-items:center; gap:.5rem; flex-wrap:wrap; }
    .ip-mask{ letter-spacing:.08em; }
    .btn-eye{ padding:2px 8px; line-height:1; }
  </style>
</head>
<body>
<div class="container-fluid p-3 p-md-4">
  <div class="hero d-flex justify-content-between align-items-center">
    <div>
      <h3 class="m-0">Switch Inventory</h3>
    </div>
    <div>
      <a class="btn btn-light btn-sm" href="admin.php">Admin</a>
      <a class="btn btn-outline-light btn-sm" href="logout.php">Logout</a>
    </div>
  </div>

  <div class="grid">
    <?php
      $pdo = db();
      $stmt = $pdo->query("SELECT id,label,mgmt_ip,location FROM switches WHERE enabled=1 ORDER BY label");
      foreach ($stmt as $row):
        $rid = (int)$row['id'];
    ?>
      <div class="sw-card">
        <h5><?=h($row['label'])?></h5>

        <div class="meta ip-line">
          <span>IP:</span>
          <strong>
            <span
              id="ip<?= $rid ?>"
              class="ip-mask"
              data-ip="<?= h($row['mgmt_ip']) ?>"
              data-visible="0">••••••••</span>
          </strong>
          <button type="button" class="btn btn-outline-secondary btn-sm btn-eye"
                  onclick="toggleIp('ip<?= $rid ?>', this)" aria-label="Show/Hide IP">
            <i class="bi bi-eye"></i>
          </button>
        </div>

        <div class="meta">Location: <?=h($row['location'] ?: '—')?></div>

        <div class="mt-3">
          <a class="btn btn-primary btn-sm" href="switch.php?id=<?= $rid ?>">Monitor</a>
        </div>
      </div>
    <?php endforeach; ?>
  </div>
</div>

<footer class="text-center text-muted small py-3">© <?=date('Y')?>  · <a href="https://facebook.com/bapa.swapon" target="_blank" rel="noopener" class="text-decoration-none"><svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" fill="currentColor" viewBox="0 0 16 16" style="position:relative;top:-1px;margin-right:4px"><path d="M16 8.049A8 8 0 1 0 6.75 15.9V10.31H4.72V8.05h2.03V6.28c0-2 1.2-3.11 3.03-3.11.88 0 1.8.157 1.8.157v1.98h-1.01c-.99 0-1.3.62-1.3 1.26v1.48h2.22ল-.355 2.26H9.27V15.9A8 8 0 0 0 16 8.05z"/></svg>BAPA</a></footer>

<script>
function toggleIp(spanId, btn){
  const el = document.getElementById(spanId);
  if(!el) return;
  const icon = btn.querySelector('i');
  const visible = el.getAttribute('data-visible') === '1';
  if(visible){
    el.textContent = '••••••••';
    el.setAttribute('data-visible','0');
    if(icon){ icon.classList.remove('bi-eye-slash'); icon.classList.add('bi-eye'); }
  }else{
    el.textContent = el.getAttribute('data-ip') || '';
    el.setAttribute('data-visible','1');
    if(icon){ icon.classList.remove('bi-eye'); icon.classList.add('bi-eye-slash'); }
  }
}
</script>
</body>
</html>

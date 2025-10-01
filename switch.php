<?php
require_once __DIR__.'/auth.php';
require_login();
require_once __DIR__.'/mikrotik_api_class.php';








$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$pdo = db();
$stmt = $pdo->prepare("SELECT * FROM switches WHERE id=? AND enabled=1");
$stmt->execute([$id]);
$switch = $stmt->fetch();

if (!$switch) { http_response_code(404); echo "Switch not found or disabled"; exit; }

$user = $switch['api_user'];
$pass = $switch['api_pass'];
$ip   = $switch['mgmt_ip'];

$API = new RouterosAPI();
$API->debug = false;

$identityName = '—';
$connected = false;

if ($API->connect($ip, $user, $pass)) {
    $connected = true;
    $API->write('/system/identity/print');
    $identity = $API->read();
    if (is_array($identity) && isset($identity[0]['name'])) $identityName = $identity[0]['name'];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <title><?=h($switch['label'])?> — SFP Port Cards</title>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <style>
    :root{ --ok:#16a34a; --warn:#f59e0b; --down:#dc2626; --muted:#94a3b8; --surface:#ffffff; --surface-alt:#f8fafc; --ring:#e5e7eb; }
    body{ background:#f3f6fb; font-family:"Segoe UI", Arial, sans-serif; }
    .wrap{ width:100%; padding:12px; margin:0 auto; }
    .hero{ background:linear-gradient(135deg,#2563eb,#22c55e); color:#fff; border-radius:18px; padding:18px 22px; margin:10px 0 14px; box-shadow:0 6px 20px rgba(0,0,0,.10); }
    .hero h3{ margin:0; font-weight:800; letter-spacing:.2px; }
    .identity{ font-size:14px; opacity:.92; }
    .back a{ color:#fff; text-decoration:underline; font-size:13px; }

    .port-grid{ display:grid; gap:12px; }
    @media (min-width:576px){ .port-grid{ grid-template-columns:repeat(2,1fr); } }
    @media (min-width:992px){ .port-grid{ grid-template-columns:repeat(3,1fr); } }
    @media (min-width:1400px){ .port-grid{ grid-template-columns:repeat(4,1fr); } }

    .port-card{ background:var(--surface); border:1px solid var(--ring); border-radius:14px; padding:12px 12px 10px; position:relative; overflow:hidden;
                transition:transform .08s ease, box-shadow .12s ease, border-color .12s ease; cursor:pointer; }
    .port-card:hover{ transform:translateY(-2px); box-shadow:0 10px 24px rgba(0,0,0,.08); border-color:#dbe0e6; }
    .accent{ content:""; position:absolute; left:0; top:0; bottom:0; width:5px; border-radius:14px 0 0 14px; background:var(--muted); }
    .acc-ok .accent{ background:var(--ok);} .acc-warn .accent{ background:var(--warn);} .acc-down .accent{ background:var(--down);} .acc-na .accent{ background:var(--muted);}
    .port-head{ display:flex; align-items:center; gap:8px; margin-left:6px; }
    .status-dot{ width:10px; height:10px; border-radius:999px; background:var(--muted); flex:0 0 10px; }
    .acc-ok .status-dot{ background:var(--ok);} .acc-warn .status-dot{ background:var(--warn);} .acc-down .status-dot{ background:var(--down);} .acc-na .status-dot{ background:var(--muted);}
    .if-name{ font-weight:700; font-family:Consolas, Menlo, monospace; font-size:15px; white-space:nowrap; overflow:hidden; text-overflow:ellipsis; }
    .comment{ color:#334155; font-size:13px; margin:2px 0 8px 6px; white-space:normal; word-break:break-word; }

    .chips{ display:flex; flex-wrap:wrap; gap:6px; margin-left:6px; }
    .chip{ background:var(--surface-alt); border:1px solid var(--ring); color:#0f172a; border-radius:999px; padding:6px 10px; font-size:12px; line-height:1; display:inline-flex; gap:6px; align-items:center; }
    .chip .mono{ font-family:Consolas, Menlo, monospace; font-weight:700; }
    .chip.ok{   border-color:rgba(22,163,74,.4); background:rgba(220,252,231,.6); color:#166534; }
    .chip.warn{ border-color:rgba(245,158,11,.4); background:rgba(254,249,195,.6); color:#92400e; }
    .chip.down{ border-color:rgba(220,38,38,.35); background:rgba(254,226,226,.7); color:#991b1b; }
    .chip.na{ color:#475569; }

    @media (max-width:480px){ .chip{ padding:5px 8px; font-size:11px; } .if-name{ font-size:14px; } .comment{ font-size:12px; } }
  </style>
</head>
<body>
<div class="wrap container-fluid">
  <div class="hero">
    <div class="d-flex justify-content-between align-items-center">
      <div>
        <h3 class="mb-1"><?=h($switch['label'])?> — SFP Ports</h3>
        <div class="identity"><?= $connected ? h($identityName) : 'Connection failed' ?> | IP: <?=h($ip)?></div>
      </div>
      <div class="back"><a href="index.php">← All Switches</a></div>
    </div>
  </div>

  <?php if(!$connected): ?>
    <div class="alert alert-danger">RouterOS API-তে সংযোগ সম্ভব হয়নি। IP/ক্রেডেনশিয়াল যাচাই করুন।</div>
  <?php else: ?>
    <div class="port-grid">
    <?php
      $API->write('/interface/print');
      $interfaces = $API->read();

      if (is_array($interfaces)) {
        foreach ($interfaces as $interface) {
          if (!isset($interface['name']) || strpos($interface['name'], 'sfp') === false) continue;

          $API->write('/interface/ethernet/monitor', false);
          $API->write('=numbers=' . $interface['.id'], false);
          $API->write('=once=');
          $READ = $API->read();
          if (!is_array($READ)) continue;

          foreach ($READ as $data) {
            $isRunning = isset($interface['running']) && $interface['running'] === 'true';

            // Rx thresholds: < -30 => down, > -10 => ok, else warn
            $rxRaw = $data['sfp-rx-power'] ?? 'N/A';
            $rxClass='na'; $rxText='N/A'; $accClass='acc-na';
            if ($rxRaw !== 'N/A' && is_numeric($rxRaw)) {
              $rxVal = (float)$rxRaw;
              if ($rxVal < -30){ $rxClass='down'; $rxText=h($rxRaw).' dBm'; $accClass='acc-down'; }
              elseif ($rxVal > -10){ $rxClass='ok'; $rxText=h($rxRaw).' dBm'; $accClass='acc-ok'; }
              else { $rxClass='warn'; $rxText=h($rxRaw).' dBm'; $accClass='acc-warn'; }
            } else { $rxClass='na'; $rxText='NO SFP'; $accClass='acc-na'; }

            // Tx >0.5 => ok else down
            $txRaw = $data['sfp-tx-power'] ?? 'N/A';
            if ($txRaw === 'N/A')      $txChip = '<span class="chip na"><span class="mono">Tx</span> N/A</span>';
            else if (is_numeric($txRaw) && (float)$txRaw > 0.5)
                                      $txChip = '<span class="chip ok"><span class="mono">Tx</span> '.h($txRaw).' dBm</span>';
            else                       $txChip = '<span class="chip down"><span class="mono">Tx</span> '.h($txRaw).' dBm</span>';

            $temp = $data['sfp-temperature'] ?? 'N/A';
            $wave = $data['sfp-wavelength'] ?? 'N/A';
            $vend = $data['sfp-vendor-name'] ?? 'N/A';

            // Rx chip
            if ($rxClass==='ok')       $rxChip = '<span class="chip ok"><span class="mono">Rx</span> '.$rxText.'</span>';
            elseif ($rxClass==='down') $rxChip = '<span class="chip down"><span class="mono">Rx</span> '.$rxText.'</span>';
            elseif ($rxClass==='warn') $rxChip = '<span class="chip warn"><span class="mono">Rx</span> '.$rxText.'</span>';
            else                       $rxChip = '<span class="chip na"><span class="mono">Rx</span> '.$rxText.'</span>';

            $tempChip = ($temp==='N/A')
              ? '<span class="chip na"><span class="mono">Temp</span> N/A</span>'
              : '<span class="chip"><span class="mono">Temp</span> '.h($temp).' °C</span>';

            $waveChip = ($wave==='N/A')
              ? '<span class="chip na"><span class="mono">λ</span> N/A</span>'
              : '<span class="chip"><span class="mono">λ</span> '.h($wave).' nm</span>';

            $vendChip = ($vend==='N/A')
              ? '<span class="chip na"><span class="mono">Vendor</span> N/A</span>'
              : '<span class="chip"><span class="mono">Vendor</span> '.h($vend).'</span>';

            $outerClass = $accClass;
            if (!$isRunning) $outerClass = 'acc-down';

            echo '<div class="port-card '.$outerClass.'">';
              echo '<span class="accent"></span>';
              echo '<div class="port-head"><span class="status-dot"></span><div class="if-name">'.h($interface['name']).'</div></div>';
              echo '<div class="comment">'.h($interface['comment'] ?? '').'</div>';
              echo '<div class="chips">'.$rxChip.$txChip.$tempChip.$waveChip.$vendChip.'</div>';
            echo '</div>';
          }
        }
      }
      $API->disconnect();
    ?>
    </div>
  <?php endif; ?>
</div>
</body>
</html>

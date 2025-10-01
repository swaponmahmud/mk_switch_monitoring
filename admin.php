<?php
require_once __DIR__.'/auth.php';
require_role('admin');

$pdo = db();
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

/* HTML-safe helper */
if (!function_exists('h')) {
  function h($s){ return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
}

// POST: Edit / Delete
if ($_SERVER['REQUEST_METHOD']==='POST') {
  $act = $_POST['act'] ?? '';
  if ($act === 'edit') {
    $q = $pdo->prepare("UPDATE switches 
      SET label=?, mgmt_ip=?, api_user=?, api_pass=?, location=?, enabled=? 
      WHERE id=?");
    $q->execute([
      $_POST['label'] ?? '',
      $_POST['mgmt_ip'] ?? '',
      $_POST['api_user'] ?? '',
      $_POST['api_pass'] ?? '',
      $_POST['location'] ?? '',
      (int)($_POST['enabled'] ?? 0),
      (int)($_POST['id'] ?? 0)
    ]);
  } elseif ($act === 'del') {
    $q = $pdo->prepare("DELETE FROM switches WHERE id=?");
    $q->execute([(int)($_POST['id'] ?? 0)]);
  }
  header('Location: admin.php'); exit;
}

// Fetch rows
$rows = [];
try{
  $rows = $pdo->query("SELECT id,label,mgmt_ip,api_user,api_pass,location,enabled FROM switches ORDER BY id DESC")
              ->fetchAll(PDO::FETCH_ASSOC);
}catch(Throwable $e){
  // জরুরি ডিবাগ প্রয়োজন হলে আনকমেন্ট করুন
  // die("DB Error: ".h($e->getMessage()));
  $rows = [];
}

// Optional debug view: /admin.php?debug=1
if (isset($_GET['debug']) && $_GET['debug'] == '1') {
  echo "<pre>DEBUG rows:\n".h(print_r($rows, true))."</pre>";
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <title>Switch Admin</title>
  <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
</head>
<body class="bg-light">
<div class="container py-4">
  <div class="d-flex justify-content-between align-items-center mb-3">
    <h3 class="m-0">Switch Admin</h3>
    <div>
      <a href="switch_add.php" class="btn btn-outline-primary btn-sm">+ Add Switch</a>
      <a href="user_add.php" class="btn btn-outline-primary btn-sm">+ Add User</a>
      <a href="index.php" class="btn btn-outline-secondary btn-sm">← Inventory</a>
      <a href="logout.php" class="btn btn-outline-danger btn-sm">Logout</a>
    </div>
  </div>

  <div class="card shadow-sm">
    <div class="card-header d-flex justify-content-between align-items-center">
      <span>All Switches</span>
      <span class="badge bg-secondary"><?= count($rows) ?> found</span>
    </div>

    <?php if (!count($rows)): ?>
      <div class="card-body">
        <div class="alert alert-info mb-0">
          No switches found. <a href="switch_add.php" class="alert-link">Add your first switch</a>.
        </div>
      </div>
    <?php else: ?>
      <div class="card-body table-responsive">
        <table class="table table-sm table-hover align-middle mb-0">
          <thead>
            <tr>
              <th style="width:60px;">ID</th>
              <th>Label</th>
              <th>IP</th>
              <th>User</th>
              <th>Pass</th>
              <th>Location</th>
              <th style="width:100px;">Enabled</th>
              <th style="width:220px;">Actions</th>
            </tr>
          </thead>
          <tbody>
          <?php foreach($rows as $r): 
            $id = (int)$r['id'];
          ?>
            <tr>
              <!-- প্রতি-রো আলাদা ফর্ম (ভ্যালিড HTML): সব ইনপুটে form="f<ID>" -->
              <td><?= $id ?></td>

              <td>
                <input class="form-control form-control-sm" name="label" value="<?=h($r['label'])?>" form="f<?= $id ?>" required>
              </td>

              <td>
                <input class="form-control form-control-sm" name="mgmt_ip" value="<?=h($r['mgmt_ip'])?>" form="f<?= $id ?>" required>
              </td>

              <td>
                <div class="input-group input-group-sm">
                  <input type="password" class="form-control" name="api_user" value="<?=h($r['api_user'])?>" id="user<?= $id ?>" form="f<?= $id ?>">
                  <button class="btn btn-outline-secondary" type="button" onclick="togglePass('user<?= $id ?>', this)" title="Show/Hide"><i class="bi bi-eye"></i></button>
                </div>
              </td>

              <td>
                <div class="input-group input-group-sm">
                  <input type="password" class="form-control" name="api_pass" value="<?=h($r['api_pass'])?>" id="pass<?= $id ?>" form="f<?= $id ?>">
                  <button class="btn btn-outline-secondary" type="button" onclick="togglePass('pass<?= $id ?>', this)" title="Show/Hide"><i class="bi bi-eye"></i></button>
                </div>
              </td>

              <td>
                <input class="form-control form-control-sm" name="location" value="<?=h($r['location'])?>" form="f<?= $id ?>">
              </td>

              <td>
                <select class="form-select form-select-sm" name="enabled" form="f<?= $id ?>">
                  <option value="1" <?= ((int)$r['enabled']===1)?'selected':'' ?>>Yes</option>
                  <option value="0" <?= ((int)$r['enabled']!==1)?'selected':'' ?>>No</option>
                </select>
              </td>

              <td class="text-nowrap">
                <!-- রো-ফর্ম (খালি) যেখানে সব ইনপুট form অ্যাট্রিবিউট দিয়ে পয়েন্ট করে -->
                <form method="post" id="f<?= $id ?>" class="d-inline">
                  <input type="hidden" name="id" value="<?= $id ?>">
                  <button name="act" value="edit" class="btn btn-sm btn-success">Save</button>
                  <button name="act" value="del" class="btn btn-sm btn-danger" onclick="return confirm('Delete this switch?')">Delete</button>
                </form>
                <a class="btn btn-sm btn-primary" href="switch.php?id=<?= $id ?>">Monitor</a>
              </td>
            </tr>
          <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php endif; ?>
  </div>
</div>

<script>
function togglePass(id, btn){
  const el = document.getElementById(id);
  if(!el) return;
  const icon = btn.querySelector("i");
  if(el.type === "password"){
    el.type = "text";
    icon?.classList.remove("bi-eye");
    icon?.classList.add("bi-eye-slash");
  } else {
    el.type = "password";
    icon?.classList.remove("bi-eye-slash");
    icon?.classList.add("bi-eye");
  }
}
</script>
</body>
</html>

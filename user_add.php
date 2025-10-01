<?php
require_once __DIR__.'/auth.php';
require_role('admin');      // কেবল admin
require_once __DIR__.'/db.php';

$pdo = db();
$msg = ''; $err = '';

if ($_SERVER['REQUEST_METHOD']==='POST') {
  $act = $_POST['act'] ?? '';
  if ($act === 'add') {
    $u = trim($_POST['username'] ?? '');
    $p = $_POST['password'] ?? '';
    $role = ($_POST['role'] ?? 'viewer') === 'admin' ? 'admin' : 'viewer';
    if ($u === '' || $p === '') { $err = 'Username ও Password লাগবে'; }
    else {
      try {
        $hash = password_hash($p, PASSWORD_DEFAULT);
        $stmt = $pdo->prepare("INSERT INTO users (username, pass_hash, role, active) VALUES (?,?,?,1)");
        $stmt->execute([$u, $hash, $role]);
        $msg = 'User added';
      } catch (Throwable $e) { $err = 'Username already exists'; }
    }
  }
  if ($act === 'update') {
    $id = (int)$_POST['id'];
    $role = ($_POST['role'] ?? 'viewer') === 'admin' ? 'admin' : 'viewer';
    $active = (int)($_POST['active'] ?? 0);
    $pdo->prepare("UPDATE users SET role=?, active=? WHERE id=?")->execute([$role, $active, $id]);
    if (!empty($_POST['newpass'])) {
      $hash = password_hash($_POST['newpass'], PASSWORD_DEFAULT);
      $pdo->prepare("UPDATE users SET pass_hash=? WHERE id=?")->execute([$hash, $id]);
    }
    $msg = 'User updated';
  }
}

$users = $pdo->query("SELECT id, username, role, active, created_at FROM users ORDER BY id ASC")->fetchAll();
?>
<!DOCTYPE html>
<html lang="bn">
<head>
  <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
  <title>User Admin</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<div class="container py-4">
  <div class="d-flex justify-content-between align-items-center mb-3">
    <h3 class="m-0">User Admin</h3>
    <div>
      <a href="index.php" class="btn btn-outline-secondary btn-sm">← Inventory</a>
      <a href="logout.php" class="btn btn-outline-danger btn-sm">Logout</a>
    </div>
  </div>

  <?php if($msg): ?><div class="alert alert-success py-2"><?=$msg?></div><?php endif; ?>
  <?php if($err): ?><div class="alert alert-danger py-2"><?=$err?></div><?php endif; ?>

  <div class="card shadow-sm mb-4">
    <div class="card-header">Add User</div>
    <div class="card-body">
      <form method="post" class="row g-2">
        <input type="hidden" name="act" value="add">
        <div class="col-md-4"><label class="form-label">Username</label><input class="form-control" name="username" required></div>
        <div class="col-md-4"><label class="form-label">Password</label><input type="password" class="form-control" name="password" required></div>
        <div class="col-md-3">
          <label class="form-label">Role</label>
          <select class="form-select" name="role">
            <option value="viewer" selected>viewer (read-only)</option>
            <option value="admin">admin</option>
          </select>
        </div>
        <div class="col-md-1 d-flex align-items-end"><button class="btn btn-primary w-100">Add</button></div>
      </form>
    </div>
  </div>

  <div class="card shadow-sm">
    <div class="card-header">All Users</div>
    <div class="card-body table-responsive">
      <table class="table table-sm table-hover align-middle">
        <thead><tr><th>ID</th><th>Username</th><th>Role</th><th>Active</th><th>New Password</th><th>Save</th></tr></thead>
        <tbody>
        <?php foreach($users as $u): ?>
          <tr>
            <form method="post">
              <input type="hidden" name="act" value="update">
              <input type="hidden" name="id" value="<?= (int)$u['id'] ?>">
              <td><?= (int)$u['id'] ?></td>
              <td><?= h($u['username']) ?></td>
              <td>
                <select class="form-select form-select-sm" name="role">
                  <option value="viewer" <?= $u['role']==='viewer'?'selected':'' ?>>viewer</option>
                  <option value="admin"  <?= $u['role']==='admin'?'selected':''  ?>>admin</option>
                </select>
              </td>
              <td>
                <select class="form-select form-select-sm" name="active">
                  <option value="1" <?= $u['active']?'selected':'' ?>>Yes</option>
                  <option value="0" <?= !$u['active']?'selected':'' ?>>No</option>
                </select>
              </td>
              <td><input class="form-control form-control-sm" name="newpass" placeholder="(leave blank to keep)"></td>
              <td><button class="btn btn-sm btn-success">Save</button></td>
            </form>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>
</body>
</html>

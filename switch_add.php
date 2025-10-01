<?php
// switch_add.php  (same folder as admin.php)
require_once __DIR__.'/auth.php';     // keep same include style as admin.php
require_role('admin');

$pdo = db();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  // Basic validation (optional)
  $label   = trim($_POST['label'] ?? '');
  $mgmt_ip = trim($_POST['mgmt_ip'] ?? '');
  $api_user= trim($_POST['api_user'] ?? '');
  $api_pass= trim($_POST['api_pass'] ?? '');
  $location= trim($_POST['location'] ?? '');

  if ($label !== '' && $mgmt_ip !== '' && $api_user !== '' && $api_pass !== '') {
    $q = $pdo->prepare("INSERT INTO switches (label, mgmt_ip, api_user, api_pass, location, enabled) VALUES (?,?,?,?,?,1)");
    $q->execute([$label, $mgmt_ip, $api_user, $api_pass, $location]);
    header('Location: admin.php'); exit;
  } else {
    $err = 'Please fill all required fields.';
  }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Add Switch</title>
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
</head>
<body class="bg-light">
<div class="container py-4">

  <div class="d-flex justify-content-between align-items-center mb-3">
    <h3 class="m-0">Add Switch</h3>
    <div>
      <a href="admin.php" class="btn btn-outline-secondary btn-sm">← Back</a>
      <a href="logout.php" class="btn btn-outline-danger btn-sm">Logout</a>
    </div>
  </div>

  <?php if (!empty($err)): ?>
    <div class="alert alert-danger"><?= htmlspecialchars($err, ENT_QUOTES, 'UTF-8') ?></div>
  <?php endif; ?>

  <div class="card shadow-sm">
    <div class="card-body">
      <form method="post" class="row g-3">

        <div class="col-md-4">
          <label class="form-label">Label <span class="text-danger">*</span></label>
          <input class="form-control" name="label" required>
        </div>

        <div class="col-md-4">
          <label class="form-label">Management IP <span class="text-danger">*</span></label>
          <input class="form-control" name="mgmt_ip" placeholder="e.g. 10.10.10.2" required>
        </div>

        <div class="col-md-4">
          <label class="form-label">Location</label>
          <input class="form-control" name="location" placeholder="Rack/Room">
        </div>

        <div class="col-md-4">
          <label class="form-label">API User <span class="text-danger">*</span></label>
          <div class="input-group">
            <input class="form-control" type="password" name="api_user" id="api_user" required>
            <button class="btn btn-outline-secondary" type="button" onclick="togglePass('api_user', this)">
              <i class="bi bi-eye"></i>
            </button>
          </div>
        </div>

        <div class="col-md-4">
          <label class="form-label">API Pass <span class="text-danger">*</span></label>
          <div class="input-group">
            <input class="form-control" type="password" name="api_pass" id="api_pass" required>
            <button class="btn btn-outline-secondary" type="button" onclick="togglePass('api_pass', this)">
              <i class="bi bi-eye"></i>
            </button>
          </div>
        </div>

        <div class="col-md-4 d-flex align-items-end">
          <button class="btn btn-primary w-100">Save Switch</button>
        </div>
      </form>
    </div>
  </div>

</div>

<script>
function togglePass(id, btn){
  const el = document.getElementById(id);
  const icon = btn.querySelector("i");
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

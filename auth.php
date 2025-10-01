<?php

require_once __DIR__.'/config.php';
require_once __DIR__.'/db.php';







ini_set('session.use_strict_mode', 1);
session_set_cookie_params([ 'lifetime'=>0, 'path'=>'/', 'httponly'=>true, 'samesite'=>'Lax' ]);
session_start();

function is_logged_in(): bool {
  return isset($_SESSION['auth']['user_id']);
}
function current_user() {
  return $_SESSION['auth'] ?? null;
}
function require_login(): void {
  if (is_logged_in()) return;
  $next = urlencode($_SERVER['REQUEST_URI'] ?? 'index.php');
  header("Location: login.php?next={$next}"); exit;
}
function require_role(string $role): void {
  if (!is_logged_in()) { require_login(); return; }
  if (($_SESSION['auth']['role'] ?? '') !== $role) {
    http_response_code(403); echo "Forbidden"; exit;
  }
}

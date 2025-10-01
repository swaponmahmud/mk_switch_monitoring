<?php
ini_set('session.use_strict_mode', 1);
session_set_cookie_params(['lifetime'=>0,'path'=>'/','httponly'=>true,'samesite'=>'Lax']);
session_start();
$_SESSION = [];
if (ini_get("session.use_cookies")) {
  $p = session_get_cookie_params();
  setcookie(session_name(), '', time()-42000, $p["path"], $p["domain"]??'', $p["secure"]??false, $p["httponly"]??true);
}
session_destroy();
header('Location: login.php'); exit;

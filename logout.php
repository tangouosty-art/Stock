<?php
require __DIR__ . "/config.php";

$_SESSION = []; //vide le tableau session
if (ini_get("session.use_cookies")) { // verifie si php utilise les cookies pour gere les sessions
  $p = session_get_cookie_params();
  setcookie(session_name(), "", time() - 42000, $p["path"], $p["domain"], $p["secure"], $p["httponly"]);
}
session_destroy(); // suppression du bon cookie

header("Location: login.php");
exit;

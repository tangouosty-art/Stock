<?php
require __DIR__ . "/config.php";

// Si déjà connecté
if (!empty($_SESSION["user_id"])) {
  header("Location: " . (($_SESSION["user_role"] ?? "") === "admin" ? "index.php" : "caisse.php"));
  exit;
}

$msg = null;

if ($_SERVER["REQUEST_METHOD"] === "POST") {
  $username = trim($_POST["username"] ?? "");// enleve les spaces inutile autour de username
  $password = (string)($_POST["password"] ?? "");

  if ($username === "" || $password === "") {
    $msg = "Veuillez saisir l'identifiant et le mot de passe.";
  } else {
    $st = $pdo->prepare("SELECT id, username, password_hash, role, actif FROM users WHERE username = ? LIMIT 1");
    $st->execute([$username]);
    $u = $st->fetch();

    if ($u && (int)$u["actif"] === 1 && password_verify($password, $u["password_hash"])) {
      session_regenerate_id(true);

      $_SESSION["user_id"] = (int)$u["id"];
      $_SESSION["user_username"] = $u["username"];
      $_SESSION["user_role"] = $u["role"];

      header("Location: " . ($u["role"] === "admin" ? "index.php" : "caisse.php"));
      exit;
    } else {
      $msg = "Identifiants incorrects.";
    }
  }
}
?>
<!doctype html>
<html lang="fr">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Connexion</title>
  <link rel="stylesheet" href="assets/style.css">
</head>
<body>
<main class="container" style="max-width:520px;">
  <div class="card">
    <h2>Connexion</h2>

    <?php if ($msg): ?>
      <div class="msg err"><?= htmlspecialchars($msg) ?></div>
    <?php endif; ?>

    <form method="post">
      <div class="full">
        <label>Identifiant</label>
        <input name="username" autocomplete="username" required>
      </div>
      <div class="full">
        <label>Mot de passe</label>
        <input type="password" name="password" autocomplete="current-password" required>
      </div>
      <div class="full">
        <button type="submit">Se connecter</button>
      </div>
    </form>

    <p style="margin-top:10px;color:#666;">Admin et vendeur peuvent se connecter ici.</p>
  </div>
</main>
</body>
</html>

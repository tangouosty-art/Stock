<?php // header.php ?>
<!doctype html>
<html lang="fr">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Stock App</title>
  <link rel="stylesheet" href="assets/style.css">
</head>
<body>
<header class="topbar">
  <div class="container">
    <h1>Stock App</h1>
    <nav>
      <a href="logout.php">Déconnexion</a>

      <?php if (is_admin()): ?>
      <a href="index.php">Dashboard</a>
      <a href="produits.php">Produits</a>
      <a href="fournisseurs.php">Fournisseurs</a>
      <a href="mouvements.php">Mouvements</a>
      <?php else: ?>
      <a href="caisse.php">Caisse</a>
      <?php endif; ?>
    </nav>

  </div>
</header>
<main class="container">

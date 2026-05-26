<?php
require __DIR__ . "/config.php";
require __DIR__ . "/auth.php";
require_admin();

require __DIR__ . "/header.php";

$msg = null; $msgClass = "ok";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
  $nom = trim($_POST["nom"] ?? "");
  $ref = trim($_POST["reference"] ?? "");
  $seuil = (int)($_POST["seuil_alerte"] ?? 0);
  $prix = (float)str_replace(",", ".", ($_POST["prix_unitaire"] ?? "0"));

  if ($nom === "" || $ref === "") {
    $msg = "Nom et référence sont obligatoires.";
    $msgClass = "err";
  } else {
    try {
      $st = $pdo->prepare("INSERT INTO produits(nom, reference, seuil_alerte, prix_unitaire) VALUES(?,?,?,?)");
      $st->execute([$nom, $ref, $seuil, $prix]);
      $msg = "Produit ajouté.";
      $msgClass = "ok";
    } catch (PDOException $e) {
      $msg = "Erreur : " . $e->getMessage();
      $msgClass = "err";
    }
  }
}

$produits = $pdo->query("SELECT * FROM produits ORDER BY nom")->fetchAll();
?>
<div class="card">
  <h2>Ajouter un produit</h2>
  <?php if ($msg): ?><div class="msg <?= $msgClass ?>"><?= htmlspecialchars($msg) ?></div><?php endif; ?>
  <form method="post">
    <div>
      <label>Nom</label>
      <input name="nom" required>
    </div>
    <div>
      <label>Référence</label>
      <input name="reference" required>
    </div>
    <div>
      <label>Seuil alerte</label>
      <input name="seuil_alerte" type="number" min="0" value="0">
    </div>
    <div>
      <label>Prix unitaire (€)</label>
      <input name="prix_unitaire" inputmode="decimal" value="0">
    </div>
    <div class="full">
      <button type="submit">Enregistrer</button>
    </div>
  </form>
</div>

<div class="card">
  <h2>Liste des produits</h2>
  <table>
    <thead><tr><th>ID</th><th>Nom</th><th>Réf</th><th>Seuil</th><th>Prix</th></tr></thead>
    <tbody>
      <?php foreach($produits as $p): ?>
      <tr>
        <td><?= (int)$p["id"] ?></td>
        <td><?= htmlspecialchars($p["nom"]) ?></td>
        <td><?= htmlspecialchars($p["reference"]) ?></td>
        <td><?= (int)$p["seuil_alerte"] ?></td>
        <td><?= number_format((float)$p["prix_unitaire"], 2, ",", " ") ?> €</td>
      </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</div>

<?php require __DIR__ . "/footer.php"; ?>

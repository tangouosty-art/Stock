<?php
require __DIR__ . "/config.php";
require __DIR__ . "/auth.php";
require_admin();

require __DIR__ . "/header.php";

$msg = null; $msgClass="ok";

// listes pour select
$produits = $pdo->query("SELECT id, nom, reference FROM produits ORDER BY nom")->fetchAll();
$fournisseurs = $pdo->query("SELECT id, nom FROM fournisseurs ORDER BY nom")->fetchAll();

if ($_SERVER["REQUEST_METHOD"] === "POST") {
  $produit_id = (int)($_POST["produit_id"] ?? 0);
  $type = $_POST["type_mouvement"] ?? "";
  $quantite = (int)($_POST["quantite"] ?? 0);
  $fournisseur_id = $_POST["fournisseur_id"] ?? "";
  $commentaire = trim($_POST["commentaire"] ?? "");

  $fournisseur_id = ($fournisseur_id === "" || $fournisseur_id === "0") ? null : (int)$fournisseur_id;

  if ($produit_id <= 0 || !in_array($type, ["ENTREE","SORTIE"], true) || $quantite <= 0) {
    $msg = "Vérifie le produit, le type et la quantité.";
    $msgClass="err";
  } else {
    try {
      $st = $pdo->prepare("
        INSERT INTO mouvements_stock(produit_id, fournisseur_id, type_mouvement, quantite, commentaire)
        VALUES(?,?,?,?,?)
      ");
      $st->execute([$produit_id, $fournisseur_id, $type, $quantite, $commentaire ?: null]);
      $msg = "Mouvement ajouté.";
      $msgClass="ok";
    } catch (PDOException $e) {
      $msg = "Erreur : " . $e->getMessage();
      $msgClass="err";
    }
  }
}

$mouvements = $pdo->query("
SELECT m.id, m.date_mouvement, m.type_mouvement, m.quantite, m.commentaire,
       p.nom AS produit, p.reference,
       f.nom AS fournisseur
FROM mouvements_stock m
JOIN produits p ON p.id = m.produit_id
LEFT JOIN fournisseurs f ON f.id = m.fournisseur_id
ORDER BY m.date_mouvement DESC, m.id DESC
LIMIT 200;
")->fetchAll();
?>

<div class="card">
  <h2>Ajouter un mouvement (entrée/sortie)</h2>
  <?php if ($msg): ?><div class="msg <?= $msgClass ?>"><?= htmlspecialchars($msg) ?></div><?php endif; ?>

  <form method="post">
    <div>
      <label>Produit</label>
      <select name="produit_id" required>
        <option value="">-- Choisir --</option>
        <?php foreach($produits as $p): ?>
          <option value="<?= (int)$p["id"] ?>">
            <?= htmlspecialchars($p["nom"]) ?> (<?= htmlspecialchars($p["reference"]) ?>)
          </option>
        <?php endforeach; ?>
      </select>
    </div>

    <div>
      <label>Type</label>
      <select name="type_mouvement" required>
        <option value="ENTREE">ENTREE</option>
        <option value="SORTIE">SORTIE</option>
      </select>
    </div>

    <div>
      <label>Quantité</label>
      <input type="number" name="quantite" min="1" required>
    </div>

    <div>
      <label>Fournisseur (optionnel)</label>
      <select name="fournisseur_id">
        <option value="">-- Aucun --</option>
        <?php foreach($fournisseurs as $f): ?>
          <option value="<?= (int)$f["id"] ?>"><?= htmlspecialchars($f["nom"]) ?></option>
        <?php endforeach; ?>
      </select>
    </div>

    <div class="full">
      <label>Commentaire</label>
      <input name="commentaire" placeholder="Ex: Réapprovisionnement / Ventes semaine 1">
    </div>

    <div class="full">
      <button type="submit">Enregistrer</button>
    </div>
  </form>
</div>

<div class="card">
  <h2>Historique des mouvements</h2>
  <table>
    <thead>
      <tr><th>Date</th><th>Produit</th><th>Type</th><th>Qté</th><th>Fournisseur</th><th>Commentaire</th></tr>
    </thead>
    <tbody>
    <?php foreach($mouvements as $m): ?>
      <tr>
        <td><?= htmlspecialchars($m["date_mouvement"]) ?></td>
        <td><?= htmlspecialchars($m["produit"]) ?> (<?= htmlspecialchars($m["reference"]) ?>)</td>
        <td><?= htmlspecialchars($m["type_mouvement"]) ?></td>
        <td><?= (int)$m["quantite"] ?></td>
        <td><?= htmlspecialchars((string)$m["fournisseur"]) ?></td>
        <td><?= htmlspecialchars((string)$m["commentaire"]) ?></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
</div>

<?php require __DIR__ . "/footer.php"; ?>

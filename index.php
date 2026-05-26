<?php
require __DIR__ . "/config.php";
require __DIR__ . "/auth.php";
require_admin();

require __DIR__ . "/header.php";

// Stock actuel (ENTREE - SORTIE)
$sqlStock = "
SELECT
  p.id, p.nom, p.reference, p.seuil_alerte, p.prix_unitaire,
  COALESCE(SUM(CASE WHEN m.type_mouvement='ENTREE' THEN m.quantite ELSE 0 END),0)
  - COALESCE(SUM(CASE WHEN m.type_mouvement='SORTIE' THEN m.quantite ELSE 0 END),0) AS stock_actuel
FROM produits p
LEFT JOIN mouvements_stock m ON m.produit_id = p.id
GROUP BY p.id, p.nom, p.reference, p.seuil_alerte, p.prix_unitaire
ORDER BY p.nom;
";
$rows = $pdo->query($sqlStock)->fetchAll();

$alertes = array_filter($rows, fn($r) => (int)$r["stock_actuel"] <= (int)$r["seuil_alerte"]);
?>
<div class="card">
  <h2>Alertes (stock ≤ seuil)</h2>
  <?php if (count($alertes) === 0): ?>
    <div class="badge ok">Aucune alerte</div>
  <?php else: ?>
    <table>
      <thead><tr><th>Produit</th><th>Réf</th><th>Stock</th><th>Seuil</th></tr></thead>
      <tbody>
      <?php foreach ($alertes as $a): ?>
        <tr>
          <td><?= htmlspecialchars($a["nom"]) ?></td>
          <td><?= htmlspecialchars($a["reference"]) ?></td>
          <td><span class="badge danger"><?= (int)$a["stock_actuel"] ?></span></td>
          <td><?= (int)$a["seuil_alerte"] ?></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  <?php endif; ?>
</div>

<div class="card">
  <h2>Stock actuel</h2>
  <table>
    <thead>
      <tr>
        <th>Produit</th><th>Réf</th><th>Stock</th><th>Seuil</th><th>Prix</th><th>Valeur</th>
      </tr>
    </thead>
    <tbody>
    <?php foreach ($rows as $r): 
      $stock = (int)$r["stock_actuel"];
      $seuil = (int)$r["seuil_alerte"];
      $prix = (float)$r["prix_unitaire"];
      $val = $stock * $prix;
      ?>
      <tr>
        <td><?= htmlspecialchars($r["nom"]) ?></td>
        <td><?= htmlspecialchars($r["reference"]) ?></td>
        <td>
          <span class="badge <?= ($stock <= $seuil) ? "danger" : "ok" ?>">
            <?= $stock ?>
          </span>
        </td>
        <td><?= $seuil ?></td>
        <td><?= number_format($prix, 2, ",", " ") ?> €</td>
        <td><?= number_format($val, 2, ",", " ") ?> €</td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
</div>

<?php require __DIR__ . "/footer.php"; ?>

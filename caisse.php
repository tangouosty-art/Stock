<?php
require __DIR__ . "/config.php";
require __DIR__ . "/auth.php";
require_vendeur();

require __DIR__ . "/header.php";

function stock_actuel(PDO $pdo, int $produitId): int {
  $sql = "
    SELECT
      COALESCE(SUM(CASE WHEN type_mouvement='ENTREE' THEN quantite ELSE 0 END),0)
      - COALESCE(SUM(CASE WHEN type_mouvement='SORTIE' THEN quantite ELSE 0 END),0) AS stock
    FROM mouvements_stock
    WHERE produit_id = ?
  ";
  $st = $pdo->prepare($sql);
  $st->execute([$produitId]);
  return (int)($st->fetchColumn() ?? 0);
}

$msg = null; $msgClass = "ok";
$venteCreee = null;

// Liste produits
$produits = $pdo->query("SELECT id, nom, reference, prix_unitaire FROM produits ORDER BY nom")->fetchAll();

// Soumission vente
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["valider_vente"])) {
  $clientNom = trim($_POST["client_nom"] ?? "");
  $modePaiement = trim($_POST["mode_paiement"] ?? "");
  $items = $_POST["items"] ?? [];

  // Nettoyage items: garder ceux avec quantite > 0
  $clean = [];
  foreach ($items as $it) {
    $pid = (int)($it["produit_id"] ?? 0);
    $qty = (int)($it["quantite"] ?? 0);
    if ($pid > 0 && $qty > 0) $clean[] = ["produit_id"=>$pid, "quantite"=>$qty];
  }

  if (count($clean) === 0) {
    $msg = "Ajoute au moins un produit avec une quantité.";
    $msgClass = "err";
  } else {
    try {
      $pdo->beginTransaction();

      // Charger prix/noms pour calcul
      $total = 0.0;
      $lignes = [];

      foreach ($clean as $it) {
        $pid = $it["produit_id"];
        $qty = $it["quantite"];

        // infos produit
        $stp = $pdo->prepare("SELECT id, nom, prix_unitaire FROM produits WHERE id=?");
        $stp->execute([$pid]);
        $p = $stp->fetch();
        if (!$p) throw new Exception("Produit introuvable (ID $pid).");

        $stock = stock_actuel($pdo, (int)$pid);
        if ($qty > $stock) {
          throw new Exception("Stock insuffisant pour {$p["nom"]}. Stock actuel: $stock, demandé: $qty.");
        }

        $prix = (float)$p["prix_unitaire"];
        $sousTotal = $prix * $qty;
        $total += $sousTotal;

        $lignes[] = [
          "produit_id" => (int)$pid,
          "nom" => $p["nom"],
          "quantite" => $qty,
          "prix_unitaire" => $prix,
          "sous_total" => $sousTotal
        ];
      }

      // Insérer vente
      $stV = $pdo->prepare("INSERT INTO ventes(vendeur_id, client_nom, total, mode_paiement) VALUES(?,?,?,?)");
      $stV->execute([(int)$_SESSION["user_id"], $clientNom ?: null, $total, $modePaiement ?: null]);
      $venteId = (int)$pdo->lastInsertId();

      // Insérer lignes + mouvements SORTIE
      $stL = $pdo->prepare("
        INSERT INTO vente_lignes(vente_id, produit_id, quantite, prix_unitaire, sous_total)
        VALUES(?,?,?,?,?)
      ");

      $stM = $pdo->prepare("
        INSERT INTO mouvements_stock(produit_id, type_mouvement, quantite, date_mouvement, fournisseur_id)
        VALUES(?, 'SORTIE', ?, NOW(), NULL)
      ");

      foreach ($lignes as $li) {
        $stL->execute([$venteId, $li["produit_id"], $li["quantite"], $li["prix_unitaire"], $li["sous_total"]]);
        $stM->execute([$li["produit_id"], $li["quantite"]]);
      }

      $pdo->commit();

      $venteCreee = [
        "id" => $venteId,
        "client_nom" => $clientNom,
        "mode_paiement" => $modePaiement,
        "total" => $total,
        "lignes" => $lignes
      ];
      $msg = "Vente enregistrée (N° #$venteId).";
      $msgClass = "ok";

    } catch (Throwable $e) {
      if ($pdo->inTransaction()) $pdo->rollBack();
      $msg = "Erreur vente : " . $e->getMessage();
      $msgClass = "err";
    }
  }
}
?>

<div class="card">
  <h2>Caisse (Ventes)</h2>
  <?php if ($msg): ?><div class="msg <?= $msgClass ?>"><?= htmlspecialchars($msg) ?></div><?php endif; ?>

  <?php if ($venteCreee): ?>
    <div class="card" style="margin-top:12px;">
      <h3>Reçu — Vente #<?= (int)$venteCreee["id"] ?></h3>
      <p>
        Client: <?= htmlspecialchars($venteCreee["client_nom"] ?: "—") ?><br>
        Paiement: <?= htmlspecialchars($venteCreee["mode_paiement"] ?: "—") ?>
      </p>

      <table>
        <thead><tr><th>Produit</th><th>Qté</th><th>PU</th><th>S/T</th></tr></thead>
        <tbody>
          <?php foreach ($venteCreee["lignes"] as $li): ?>
            <tr>
              <td><?= htmlspecialchars($li["nom"]) ?></td>
              <td><?= (int)$li["quantite"] ?></td>
              <td><?= number_format($li["prix_unitaire"], 2, ",", " ") ?> €</td>
              <td><?= number_format($li["sous_total"], 2, ",", " ") ?> €</td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>

      <p><strong>Total: <?= number_format($venteCreee["total"], 2, ",", " ") ?> €</strong></p>

      <button type="button" onclick="window.print()">Imprimer</button>
      <a href="caisse.php" style="margin-left:8px;">Nouvelle vente</a>
    </div>

  <?php else: ?>
    <form method="post">
      <div class="grid">
        <div class="full">
          <label>Nom client (optionnel)</label>
          <input name="client_nom" placeholder="Ex: Client comptoir">
        </div>

        <div class="full">
          <label>Mode de paiement (optionnel)</label>
          <input name="mode_paiement" placeholder="Espèces / CB / Mobile Money...">
        </div>
      </div>

      <h3>Articles</h3>
      <p style="color:#666;margin-top:-8px;">Choisis un produit et la quantité (jusqu’à 10 lignes).</p>

      <?php for ($i=0; $i<10; $i++): ?>
        <div class="grid" style="align-items:end; margin-bottom:8px;">
          <div class="full">
            <label>Produit</label>
            <select name="items[<?= $i ?>][produit_id]">
              <option value="">—</option>
              <?php foreach ($produits as $p): ?>
                <option value="<?= (int)$p["id"] ?>">
                  <?= htmlspecialchars($p["nom"]) ?> (<?= htmlspecialchars($p["reference"]) ?>) — <?= number_format((float)$p["prix_unitaire"], 2, ",", " ") ?> €
                </option>
              <?php endforeach; ?>
            </select>
          </div>
          <div>
            <label>Quantité</label>
            <input type="number" min="0" name="items[<?= $i ?>][quantite]" value="0">
          </div>
        </div>
      <?php endfor; ?>

      <div class="full" style="margin-top:12px;">
        <button type="submit" name="valider_vente" value="1">Valider la vente</button>
      </div>
    </form>
  <?php endif; ?>
</div>

<?php require __DIR__ . "/footer.php"; ?>

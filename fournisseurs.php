<?php
require __DIR__ . "/config.php";
require __DIR__ . "/auth.php";
require_admin();

require __DIR__ . "/header.php";

$msg = null;
$msgClass = "ok";

/* =========================
   SUPPRIMER (DELETE)
========================= */
if (isset($_GET["delete"])) {
  $id = (int)$_GET["delete"];
  $st = $pdo->prepare("DELETE FROM fournisseurs WHERE id = ?");
  $st->execute([$id]);
  $msg = "Fournisseur supprimé.";
}

/* =========================
   MODIFIER (UPDATE)
========================= */
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["update"])) {
  $id = (int)$_POST["id"];
  $nom = trim($_POST["nom"] ?? "");
  $email = trim($_POST["email"] ?? "");
  $tel = trim($_POST["telephone"] ?? "");

  if ($nom === "") {
    $msg = "Le nom est obligatoire.";
    $msgClass = "err";
  } else {
    $st = $pdo->prepare(
      "UPDATE fournisseurs SET nom=?, email=?, telephone=? WHERE id=?"
    );
    $st->execute([$nom, $email ?: null, $tel ?: null, $id]);
    $msg = "Fournisseur modifié.";
  }
}

/* =========================
   AJOUT (CREATE)
========================= */
if ($_SERVER["REQUEST_METHOD"] === "POST" && !isset($_POST["update"])) {
  $nom = trim($_POST["nom"] ?? "");
  $email = trim($_POST["email"] ?? "");
  $tel = trim($_POST["telephone"] ?? "");

  if ($nom === "") {
    $msg = "Le nom est obligatoire.";
    $msgClass = "err";
  } else {
    $st = $pdo->prepare(
      "INSERT INTO fournisseurs(nom, email, telephone) VALUES(?,?,?)"
    );
    $st->execute([$nom, $email ?: null, $tel ?: null]);
    $msg = "Fournisseur ajouté.";
  }
}

/* =========================
   MODE ÉDITION
========================= */
$edit = null;
if (isset($_GET["edit"])) {
  $st = $pdo->prepare("SELECT * FROM fournisseurs WHERE id=?");
  $st->execute([(int)$_GET["edit"]]);
  $edit = $st->fetch();
}

$fournisseurs = $pdo->query(
  "SELECT * FROM fournisseurs ORDER BY nom"
)->fetchAll();
?>

<div class="card">
  <h2><?= $edit ? "Modifier un fournisseur" : "Ajouter un fournisseur" ?></h2>

  <?php if ($msg): ?>
    <div class="msg <?= $msgClass ?>"><?= htmlspecialchars($msg) ?></div>
  <?php endif; ?>

  <form method="post">
    <?php if ($edit): ?>
      <input type="hidden" name="id" value="<?= (int)$edit["id"] ?>">
      <input type="hidden" name="update" value="1">
    <?php endif; ?>

    <div>
      <label>Nom</label>
      <input name="nom" required
        value="<?= htmlspecialchars($edit["nom"] ?? "") ?>">
    </div>

    <div>
      <label>Email</label>
      <input name="email" type="email"
        value="<?= htmlspecialchars($edit["email"] ?? "") ?>">
    </div>

    <div>
      <label>Téléphone</label>
      <input name="telephone"
        value="<?= htmlspecialchars($edit["telephone"] ?? "") ?>">
    </div>

    <div class="full">
      <button type="submit">
        <?= $edit ? "Mettre à jour" : "Enregistrer" ?>
      </button>
    </div>
  </form>
</div>

<div class="card">
  <h2>Liste des fournisseurs</h2>

  <table>
    <thead>
      <tr>
        <th>ID</th><th>Nom</th><th>Email</th><th>Téléphone</th><th>Actions</th>
      </tr>
    </thead>
    <tbody>
      <?php foreach ($fournisseurs as $f): ?>
        <tr>
          <td><?= (int)$f["id"] ?></td>
          <td><?= htmlspecialchars($f["nom"]) ?></td>
          <td><?= htmlspecialchars((string)$f["email"]) ?></td>
          <td><?= htmlspecialchars((string)$f["telephone"]) ?></td>
          <td>
            <a href="?edit=<?= (int)$f["id"] ?>">Modifier</a> |
            <a href="?delete=<?= (int)$f["id"] ?>"
               onclick="return confirm('Supprimer ce fournisseur ?')">
               Supprimer
            </a>
          </td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</div>

<?php require __DIR__ . "/footer.php"; ?>

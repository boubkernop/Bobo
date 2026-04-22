<?php
declare(strict_types=1);

require_once "config/connexion.php";
require_once "config/upload.php";

if (!isset($_SESSION["user_id"])) {
    header("Location: connexion.php");
    exit();
}
if (!isAdmin($conn)) {
    header("Location: index.php");
    exit();
}
$succes = "";
$erreur = "";
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    if (!csrf_verify_post()) {
        $erreur = "Session expirée ou formulaire invalide. Rechargez la page.";
    } else {
        $nom = trim($_POST["nom"] ?? "");
        $desc = trim($_POST["description"] ?? "");
        $prix = floatval($_POST["prix"] ?? 0);
        $stock = (int) ($_POST["stock"] ?? 0);
        $photo = "";
        if (!empty($_FILES["photo"]["name"])) {
            $ext = strtolower(
                pathinfo($_FILES["photo"]["name"], PATHINFO_EXTENSION),
            );
            if (!in_array($ext, ["jpg", "jpeg", "png", "webp"], true)) {
                $erreur = "Format non autorisé.";
            } elseif (($_FILES["photo"]["size"] ?? 0) > 5 * 1024 * 1024) {
                $erreur = "Image trop lourde.";
            } elseif (
                !is_uploaded_file($_FILES["photo"]["tmp_name"] ?? "") ||
                !boshop_validate_uploaded_image($_FILES["photo"]["tmp_name"])
            ) {
                $erreur = "Fichier image invalide (contenu non reconnu).";
            } else {
                $fichier = time() . "_" . uniqid("", true) . "." . $ext;
                if (
                    move_uploaded_file(
                        $_FILES["photo"]["tmp_name"],
                        "uploads/" . $fichier,
                    )
                ) {
                    $photo = "uploads/" . $fichier;
                } else {
                    $erreur = "Échec enregistrement du fichier.";
                }
            }
        }
        if (!$erreur) {
            $stmt = $conn->prepare(
                "INSERT INTO produits (nom, description, prix, stock, photo) VALUES (?,?,?,?,?)",
            );
            if ($stmt) {
                $stmt->bind_param("ssdis", $nom, $desc, $prix, $stock, $photo);
                $succes = $stmt->execute() ? "Produit ajouté !" : "Erreur.";
            } else {
                $erreur = "Erreur base de données.";
            }
        }
    }
}
$produits = $conn
    ->query("SELECT * FROM produits ORDER BY id DESC")
    ->fetch_all(MYSQLI_ASSOC);
?>
<!DOCTYPE html>
<html lang="<?= $GLOBALS["BOSHOP_LANG"] ?? "fr" ?>"<?= boshop_lang_is_rtl()
    ? ' dir="rtl"'
    : "" ?>>
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= htmlspecialchars(
      __("admin.page_title"),
      ENT_QUOTES,
      "UTF-8",
  ) ?></title>
  <link href="https://fonts.googleapis.com/css2?family=Syne:wght@700;800&family=Outfit:wght@400;500&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="css/style.css?v=9">
</head>
<body>
<header class="navbar">
  <div class="navbar-inner">
    <?php require __DIR__ . "/partials/logo.php"; ?>

    <form class="nav-search" role="search" action="index.php" method="GET">
      <input type="text" class="nav-search-input" name="q"
             placeholder="<?= htmlspecialchars(
                 __("nav.search_placeholder"),
                 ENT_QUOTES,
                 "UTF-8",
             ) ?>"
             autocomplete="off">
      <button class="nav-search-btn" type="submit" aria-label="Rechercher">
        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.35-4.35"/></svg>
      </button>
    </form>

    <div class="nav-actions">
      <div class="nav-account">
        <span class="nav-hello"><?= __("nav.admin_label") ?></span>
        <span class="nav-account-name" style="color:var(--neon);"><?= __(
            "nav.admin_title",
        ) ?></span>
      </div>
      <a href="index.php" class="btn-outline" style="font-size:12px;padding:6px 14px;"><?= __(
          "nav.view_shop",
      ) ?></a>
      <a href="deconnexion.php" class="btn-outline" style="font-size:12px;padding:6px 14px;"><?= __(
          "nav.logout",
      ) ?></a>
    </div>
  </div>
</header>
<div class="admin-page">
  <div class="admin-form-wrap">
    <h2 class="admin-title"><?= __("admin.add_title") ?></h2>
    <?php if (
        $succes
    ): ?><div class="alert alert-success"><?= $succes ?></div><?php endif; ?>
    <?php if (
        $erreur
    ): ?><div class="alert alert-error"><?= $erreur ?></div><?php endif; ?>
    <form method="POST" enctype="multipart/form-data" class="admin-form">
      <?php csrf_field(); ?>
      <div class="form-group"><label>Nom du produit</label><input type="text" name="nom" placeholder="Ex: Sac en cuir" required></div>
      <div class="form-group"><label>Description</label><textarea name="description" rows="3" placeholder="Décrivez le produit..."></textarea></div>
      <div class="form-row">
        <div class="form-group"><label>Prix (MAD)</label><input type="number" name="prix" step="0.01" min="0" placeholder="0.00" required></div>
        <div class="form-group"><label>Stock</label><input type="number" name="stock" min="0" placeholder="0" required></div>
      </div>
      <div class="form-group"><label>Photo</label><input type="file" name="photo" accept="image/*"><span class="input-hint">JPG, PNG, WEBP — max 5Mo</span></div>
      <button type="submit" class="btn-auth">Ajouter le produit</button>
    </form>
  </div>
  <div>
    <h2 class="admin-title"><?= sprintf(
        __("admin.products_title"),
        count($produits),
    ) ?></h2>
    <div class="admin-table-wrap">
      <table class="admin-table">
        <thead><tr>
          <th><?= __("admin.col_photo") ?></th>
          <th><?= __("admin.col_name") ?></th>
          <th><?= __("admin.col_price") ?></th>
          <th><?= __("admin.col_stock") ?></th>
          <th><?= __("admin.col_action") ?></th>
        </tr></thead>
        <tbody>
        <?php foreach ($produits as $p): ?>
          <tr>
            <td><?php if (
                !empty($p["photo"]) &&
                file_exists($p["photo"])
            ): ?><img src="<?= htmlspecialchars(
    $p["photo"],
) ?>" class="admin-thumb"><?php else: ?><div class="admin-thumb-placeholder">◆</div><?php endif; ?></td>
            <td><?= htmlspecialchars($p["nom"]) ?></td>
            <td><?= number_format((float) $p["prix"], 2, ",", " ") ?> MAD</td>
            <td><?= $p["stock"] ?></td>
            <td><a href="supprimer.php?id=<?= $p[
                "id"
            ] ?>&amp;csrf=<?= urlencode(
    csrf_token(),
) ?>" onclick="return confirm('<?= addslashes(
    __("admin.confirm_del"),
) ?>')" class="btn-delete"><?= __("admin.delete_btn") ?></a></td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>
</body>
</html>

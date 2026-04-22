<?php declare(strict_types=1);

require_once 'config/connexion.php';
require_once 'config/upload.php';

// Suppression d'une image secondaire (doit être tout en haut AVANT tout HTML)
if (isset($_GET['delimg'])) {
  $id = (int) ($_GET['id'] ?? 0);
  $imgId = (int)$_GET['delimg'];
  $resImg = $conn->query("SELECT image FROM produit_images WHERE id=$imgId AND produit_id=$id");
  $img = $resImg ? $resImg->fetch_assoc() : null;
  if ($img && file_exists($img['image'])) unlink($img['image']);
  $conn->query("DELETE FROM produit_images WHERE id=$imgId AND produit_id=$id");
  header("Location: modifier_produit.php?id=$id");
  exit;
}

if (!isset($_SESSION['user_id']) || !isAdmin($conn)) {
  header('Location: index.php');
  exit;
}

$id = (int) ($_GET['id'] ?? 0);
if (!$id) {
  header('Location: admin.php');
  exit;
}

$res = $conn->query("SELECT * FROM produits WHERE id=$id LIMIT 1");
$produit = $res ? $res->fetch_assoc() : null;
if (!$produit) {
    header('Location: admin.php');
    exit;
}


$succes = '';
$erreur = '';
// Récupérer les images secondaires
$images = [];
$resImgs = $conn->query("SELECT * FROM produit_images WHERE produit_id=$id");
if ($resImgs) {
  $images = $resImgs->fetch_all(MYSQLI_ASSOC);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_verify_post()) {
        $erreur = 'Session expirée ou formulaire invalide. Rechargez la page.';
    } else {
        $nom = trim($_POST['nom'] ?? '');
        $desc = trim($_POST['description'] ?? '');
        $prix = floatval($_POST['prix'] ?? 0);
        $stock = (int) ($_POST['stock'] ?? 0);
        $photo = $produit['photo'];

        if (!empty($_FILES['photo']['name'])) {
            $ext = strtolower(pathinfo($_FILES['photo']['name'], PATHINFO_EXTENSION));
            if (!in_array($ext, ['jpg', 'jpeg', 'png', 'webp'], true)) {
                $erreur = 'Format non autorisé.';
            } elseif (($_FILES['photo']['size'] ?? 0) > 5 * 1024 * 1024) {
                $erreur = 'Image trop lourde (max 5Mo).';
            } elseif (!is_uploaded_file($_FILES['photo']['tmp_name'] ?? '') || !boshop_validate_uploaded_image($_FILES['photo']['tmp_name'])) {
                $erreur = 'Fichier image invalide (contenu non reconnu).';
            } else {
                $fichier = time() . '_' . uniqid('', true) . '.' . $ext;
                if (move_uploaded_file($_FILES['photo']['tmp_name'], 'uploads/' . $fichier)) {
                    if (!empty($produit['photo']) && file_exists($produit['photo'])) {
                        @unlink($produit['photo']);
                    }
                    $photo = 'uploads/' . $fichier;
                } else {
                    $erreur = 'Échec enregistrement du fichier.';
                }
            }
        }

        // Gestion de l'upload de plusieurs images secondaires
        if (isset($_FILES['images']) && is_array($_FILES['images']['name'])) {
          $uploadDir = 'uploads/';
          foreach ($_FILES['images']['name'] as $idx => $fileName) {
            if ($_FILES['images']['error'][$idx] === UPLOAD_ERR_OK) {
              $targetFile = $uploadDir . uniqid() . '_' . basename($fileName);
              if (move_uploaded_file($_FILES['images']['tmp_name'][$idx], $targetFile)) {
                // Ajout en base
                $stmtImg = $conn->prepare('INSERT INTO produit_images (produit_id, image) VALUES (?, ?)');
                $stmtImg->bind_param('is', $id, $targetFile);
                $stmtImg->execute();
                $stmtImg->close();
              }
            }
          }
        }
        if (!$erreur) {
          $stmt = $conn->prepare('UPDATE produits SET nom=?, description=?, prix=?, stock=?, photo=? WHERE id=?');
          if ($stmt) {
            $stmt->bind_param('ssdisi', $nom, $desc, $prix, $stock, $photo, $id);
            if ($stmt->execute()) {
              $succes = 'Produit modifié avec succès !';
              $res2 = $conn->query("SELECT * FROM produits WHERE id=$id LIMIT 1");
              $produit = $res2 ? $res2->fetch_assoc() : $produit;
            } else {
              $erreur = 'Erreur lors de la modification.';
            }
          } else {
            $erreur = 'Erreur base de données.';
          }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Modifier produit — BOShop</title>
  <link href="https://fonts.googleapis.com/css2?family=Syne:wght@700;800&family=Outfit:wght@400;500&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="css/style.css?v=9">
</head>
<body>
<header class="navbar">
  <div class="navbar-inner">
    <?php require __DIR__ . '/partials/logo.php'; ?>
    <span style="font-size:13px;color:var(--neon);flex:1;padding-left:16px;font-weight:600;">⚙ Panel Admin</span>
    <div class="nav-actions">
      <a href="admin.php" class="btn-outline">← Admin</a>
      <a href="deconnexion.php" class="btn-outline">Déconnexion</a>
    </div>
  </div>
</header>

<div class="admin-page" style="max-width:640px;">
  <div class="admin-form-wrap">
    <h2 class="admin-title">Modifier le produit</h2>

    <div class="modifier-preview">
      <?php if(!empty($produit['photo']) && file_exists($produit['photo'])): ?>
        <img src="<?=htmlspecialchars($produit['photo'])?>" alt="">
      <?php else: ?><div class="preview-placeholder">🛍️</div><?php endif; ?>
      <div class="modifier-preview-info">
        <div class="modifier-preview-nom"><?=htmlspecialchars($produit['nom'])?></div>
        <div class="modifier-preview-prix"><?=number_format((float) $produit['prix'], 2, ',', ' ')?> MAD · Stock : <?=$produit['stock']?></div>
      </div>
    </div>

    <?php if($succes): ?><div class="alert alert-success"><?=$succes?></div><?php endif; ?>
    <?php if($erreur): ?><div class="alert alert-error"><?=$erreur?></div><?php endif; ?>

    <form method="POST" enctype="multipart/form-data" class="admin-form">
      <?php csrf_field(); ?>
      <div class="form-group">
        <label>Nom du produit</label>
        <input type="text" name="nom" value="<?=htmlspecialchars($produit['nom'])?>" required>
      </div>
      <div class="form-group">
        <label>Description</label>
        <textarea name="description" rows="3"><?=htmlspecialchars($produit['description'])?></textarea>
      </div>
      <div class="form-row">
        <div class="form-group">
          <label>Prix (MAD)</label>
          <input type="number" name="prix" step="0.01" min="0" value="<?=$produit['prix']?>" required>
        </div>
        <div class="form-group">
          <label>Stock</label>
          <input type="number" name="stock" min="0" value="<?=$produit['stock']?>" required>
        </div>
      </div>
      <div class="form-group">
        <label>Nouvelle photo principale (optionnel)</label>
        <input type="file" name="photo" accept="image/*">
        <span class="input-hint">JPG, PNG, WEBP — max 5Mo. Laisser vide pour garder l'actuelle.</span>
      </div>
      <div class="form-group">
        <label>Ajouter des images secondaires</label>
        <input type="file" name="images[]" accept="image/*" multiple>
        <span class="input-hint">Vous pouvez ajouter plusieurs images secondaires.</span>
      </div>
      <?php if (!empty($images)): ?>
      <div class="form-group">
        <label>Images secondaires actuelles :</label>
        <div style="display:flex;gap:10px;flex-wrap:wrap;">
          <?php foreach($images as $img): ?>
            <div style="position:relative;display:inline-block;">
              <img src="<?=htmlspecialchars($img['image'])?>" alt="" style="width:70px;height:70px;object-fit:cover;border-radius:8px;border:1px solid #ccc;">
              <a href="?id=<?=$id?>&delimg=<?=$img['id']?>" onclick="return confirm('Supprimer cette image ?')" style="position:absolute;top:2px;right:2px;background:#f73785;color:#fff;border-radius:50%;width:20px;height:20px;display:flex;align-items:center;justify-content:center;font-size:13px;text-decoration:none;">×</a>
            </div>
          <?php endforeach; ?>
        </div>
      </div>
      <?php endif; ?>
      <div style="display:flex;gap:12px;">
        <button type="submit" class="btn-auth" style="flex:1;">Enregistrer les modifications</button>
        <a href="admin.php" class="btn-outline" style="padding:14px 20px;border-radius:12px;font-size:15px;font-weight:600;text-decoration:none;text-align:center;">Annuler</a>
      </div>
    </form>
  </div>
</div>
</body>
</html>

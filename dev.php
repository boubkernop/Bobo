<?php
declare(strict_types=1);

require_once 'config/connexion.php';
require_once 'config/upload.php';

// ============================================================
//  CHANGER CE MOT DE PASSE !
// ============================================================
define('DEV_KEY', 'boshop_dev_2026');

// Protection désactivée temporairement pour debug

// --- Actions ---
$msg = ''; $msgType = '';

// Ajouter produit
if (isset($_POST['action']) && $_POST['action'] === 'ajouter') {
    if (!csrf_verify_post()) {
        $msg = 'Session expirée ou formulaire invalide. Rechargez la page.';
        $msgType = 'error';
    } else {
    $nom   = trim($_POST['nom'] ?? '');
    $desc  = trim($_POST['description'] ?? '');
    $prix  = floatval($_POST['prix'] ?? 0);
    $stock = (int) ($_POST['stock'] ?? 0);
    $photo = '';

    if (!empty($_FILES['photo']['name'])) {
        $ext = strtolower(pathinfo($_FILES['photo']['name'], PATHINFO_EXTENSION));
        if (!in_array($ext, ['jpg', 'jpeg', 'png', 'webp'], true) || ($_FILES['photo']['size'] ?? 0) > 5 * 1024 * 1024) {
            $msg = 'Image invalide (format ou taille).';
            $msgType = 'error';
        } elseif (!is_uploaded_file($_FILES['photo']['tmp_name'] ?? '') || !boshop_validate_uploaded_image($_FILES['photo']['tmp_name'])) {
            $msg = 'Fichier image invalide (contenu non reconnu).';
            $msgType = 'error';
        } else {
            $fichier = time() . '_' . uniqid('', true) . '.' . $ext;
            if (move_uploaded_file($_FILES['photo']['tmp_name'], 'uploads/' . $fichier)) {
                $photo = 'uploads/' . $fichier;
            } else {
                $msg = 'Échec enregistrement du fichier.';
                $msgType = 'error';
            }
        }
    }

    if (!$msg) {
        $stmt = $conn->prepare('INSERT INTO produits (nom, description, prix, stock, photo) VALUES (?,?,?,?,?)');
        if ($stmt) {
            $stmt->bind_param('ssdis', $nom, $desc, $prix, $stock, $photo);
            $ok = $stmt->execute();
            $msg = $ok ? "✅ Produit \"$nom\" ajouté !" : '❌ Erreur DB.';
            $msgType = $ok ? 'success' : 'error';
        } else {
            $msg = '❌ Erreur DB.';
            $msgType = 'error';
        }
    }
    }
}

// Supprimer produit
if (isset($_GET['del'])) {
    if (!csrf_verify_get()) {
        header('Location: dev.php');
        exit;
    }
    $did = intval($_GET['del']);
    $res = $conn->query("SELECT photo FROM produits WHERE id=$did");
    $p = $res->fetch_assoc();
    if (!empty($p['photo']) && file_exists($p['photo'])) unlink($p['photo']);
    $conn->query("DELETE FROM produits WHERE id=$did");
    $msg = "🗑️ Produit supprimé."; $msgType='success';
    header("Location: dev.php"); exit;
}

// Ajouter admin (set role)
if (isset($_POST['action']) && $_POST['action'] === 'set_admin') {
    if (!csrf_verify_post()) {
        $msg = 'Session expirée ou formulaire invalide.';
        $msgType = 'error';
    } else {
        $uid = (int) ($_POST['user_id'] ?? 0);
        $role = ($_POST['role'] ?? '') === 'admin' ? 'admin' : 'client';
        $st = $conn->prepare('UPDATE utilisateurs SET role=? WHERE id=?');
        if ($st) {
            $st->bind_param('si', $role, $uid);
            $st->execute();
        }
        $msg = '✅ Rôle mis à jour.';
        $msgType = 'success';
    }
}

// Données
$produits = $conn->query("SELECT * FROM produits ORDER BY id DESC")->fetch_all(MYSQLI_ASSOC);
$users    = $conn->query("SELECT id, nom, email, role, date_inscription, email_verifie FROM utilisateurs ORDER BY id DESC")->fetch_all(MYSQLI_ASSOC);
$nb_prod  = count($produits);
$nb_users = count($users);
$admins   = count(array_filter($users, fn($u) => $u['role']==='admin'));
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Dev Panel — BOShop</title>
  <link href="https://fonts.googleapis.com/css2?family=Syne:wght@400;600;700;800&family=Outfit:wght@300;400;500;600&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="css/style.css?v=7">
  <style>
    .dev-layout { display: grid; grid-template-columns: 280px 1fr; min-height: 100vh; }
    .dev-sidebar { background: #0d0d1a; border-right: 1px solid rgba(255,255,255,0.06); padding: 32px 20px; position: sticky; top: 0; height: 100vh; overflow-y: auto; }
    .dev-sidebar-logo { font-family:'Syne',sans-serif; font-weight:800; font-size:18px; color:white; display:flex; align-items:center; gap:10px; margin-bottom:32px; padding-bottom:24px; border-bottom:1px solid rgba(255,255,255,0.08); }
    .dev-badge { font-size:10px; background:var(--neon); color:#000; padding:2px 8px; border-radius:100px; font-weight:700; }
    .dev-nav-item { display:flex; align-items:center; gap:10px; padding:10px 14px; border-radius:10px; color:rgba(255,255,255,0.6); font-size:14px; font-weight:500; cursor:pointer; margin-bottom:4px; transition:all .2s; text-decoration:none; }
    .dev-nav-item:hover, .dev-nav-item.active { background:rgba(124,92,252,0.15); color:white; }
    .dev-nav-section { font-size:10px; font-weight:700; color:rgba(255,255,255,0.25); letter-spacing:1.5px; padding:16px 14px 6px; }
    .dev-main { padding: 40px; background: var(--bg); overflow-y: auto; }
    .dev-stats { display:grid; grid-template-columns:repeat(3,1fr); gap:16px; margin-bottom:40px; }
    .dev-stat { background:var(--card); border:1px solid var(--border); border-radius:16px; padding:24px; }
    .dev-stat-num { font-family:'Syne',sans-serif; font-weight:800; font-size:32px; color:var(--accent); }
    .dev-stat-label { font-size:13px; color:var(--text2); margin-top:4px; }
    .dev-section { display:none; }
    .dev-section.active { display:block; }
    .dev-section-title { font-family:'Syne',sans-serif; font-weight:800; font-size:22px; margin-bottom:24px; }
    /* Formulaire ajout rapide */
    .quick-form { background:var(--card); border:1px solid var(--border); border-radius:20px; padding:32px; max-width:600px; }
    .quick-form .form-group { margin-bottom:16px; }
    .quick-form label { font-size:13px; font-weight:600; color:var(--text2); display:block; margin-bottom:6px; }
    .quick-form input, .quick-form textarea, .quick-form select {
      width:100%; padding:12px 14px; background:var(--bg); border:1px solid var(--border2);
      border-radius:10px; color:var(--text); font-size:14px; font-family:inherit; box-sizing:border-box;
    }
    .quick-form input:focus, .quick-form textarea:focus { outline:none; border-color:var(--accent); }
    .quick-row { display:grid; grid-template-columns:1fr 1fr; gap:16px; }
    /* Users table */
    .dev-table { width:100%; border-collapse:collapse; }
    .dev-table th { font-size:11px; font-weight:700; color:var(--text2); text-transform:uppercase; letter-spacing:1px; padding:12px 16px; text-align:left; border-bottom:1px solid var(--border); }
    .dev-table td { padding:14px 16px; font-size:14px; border-bottom:1px solid var(--border); vertical-align:middle; }
    .dev-table tr:last-child td { border:none; }
    .role-badge { font-size:10px; font-weight:700; padding:3px 10px; border-radius:100px; }
    .role-admin { background:rgba(124,92,252,0.15); color:var(--accent); }
    .role-client { background:rgba(255,255,255,0.06); color:var(--text2); }
    .verif-ok { color:#22c55e; font-size:16px; }
    .verif-no { color:var(--rose); font-size:16px; }
    /* Produits liste */
    .dev-prod-grid { display:grid; grid-template-columns:repeat(auto-fill,minmax(220px,1fr)); gap:16px; }
    .dev-prod-card { background:var(--card); border:1px solid var(--border); border-radius:14px; overflow:hidden; }
    .dev-prod-img { width:100%; height:140px; object-fit:cover; background:var(--border); display:flex; align-items:center; justify-content:center; font-size:36px; }
    .dev-prod-body { padding:14px; }
    .dev-prod-name { font-weight:700; font-size:14px; margin-bottom:4px; }
    .dev-prod-meta { font-size:12px; color:var(--text2); }
    .dev-prod-actions { display:flex; gap:8px; margin-top:12px; }
    .btn-sm { font-size:12px; font-weight:600; padding:6px 12px; border-radius:8px; border:none; cursor:pointer; text-decoration:none; display:inline-block; }
    .btn-edit { background:rgba(124,92,252,0.12); color:var(--accent); }
    .btn-del  { background:rgba(247,37,133,0.1); color:var(--rose); }
    @media(max-width:900px){ .dev-layout{grid-template-columns:1fr;} .dev-sidebar{height:auto;position:static;} }
  </style>
</head>
<body>
<div class="dev-layout">
  <!-- Sidebar -->
  <aside class="dev-sidebar">
    <div class="dev-sidebar-logo">
      <div style="width:32px;height:32px;background:linear-gradient(135deg,var(--accent),var(--accent2));border-radius:8px;display:flex;align-items:center;justify-content:center;font-size:14px;color:white;">◆</div>
      BOShop <span class="dev-badge">DEV</span>
    </div>
    <div class="dev-nav-section">Dashboard</div>
    <a class="dev-nav-item active" onclick="showSection('overview', this)">📊 Vue d'ensemble</a>
    <div class="dev-nav-section">Catalogue</div>
    <a class="dev-nav-item" onclick="showSection('ajouter', this)">➕ Ajouter produit</a>
    <a class="dev-nav-item" onclick="showSection('produits', this)">📦 Gérer produits (<?=$nb_prod?>)</a>
    <div class="dev-nav-section">Utilisateurs</div>
    <a class="dev-nav-item" onclick="showSection('users', this)">👥 Utilisateurs (<?=$nb_users?>)</a>
    <div class="dev-nav-section">Accès</div>
    <a class="dev-nav-item" href="index.php" target="_blank">🛍️ Voir la boutique</a>
    <a class="dev-nav-item" href="admin.php">⚙️ Panel Admin</a>
    <a class="dev-nav-item" href="?key=&logout=1" onclick="<?php session_destroy(); ?>">🚪 Déconnexion dev</a>
  </aside>

  <!-- Main -->
  <main class="dev-main">
    <?php if($msg): ?>
      <div class="alert alert-<?=$msgType?>" style="margin-bottom:24px;"><?=$msg?></div>
    <?php endif; ?>

    <!-- Vue d'ensemble -->
    <div class="dev-section active" id="section-overview">
      <h2 class="dev-section-title">Vue d'ensemble</h2>
      <div class="dev-stats">
        <div class="dev-stat">
          <div class="dev-stat-num"><?=$nb_prod?></div>
          <div class="dev-stat-label">Produits</div>
        </div>
        <div class="dev-stat">
          <div class="dev-stat-num"><?=$nb_users?></div>
          <div class="dev-stat-label">Utilisateurs</div>
        </div>
        <div class="dev-stat">
          <div class="dev-stat-num"><?=$admins?></div>
          <div class="dev-stat-label">Admins</div>
        </div>
      </div>
      <div style="background:var(--card);border:1px solid var(--border);border-radius:16px;padding:24px;">
        <p style="font-size:13px;color:var(--text2);margin:0 0 8px;">🔐 Accès via URL :</p>
        <code style="font-size:13px;color:var(--neon);">dev.php?key=<?=DEV_KEY?></code>
        <p style="font-size:12px;color:var(--text2);margin:12px 0 0;">⚠️ Changez la clé <code>DEV_KEY</code> dans <code>dev.php</code> avant la mise en production.</p>
      </div>
    </div>

    <!-- Ajouter produit -->
    <div class="dev-section" id="section-ajouter">
      <h2 class="dev-section-title">Ajouter un produit</h2>
      <div class="quick-form">
        <form method="POST" enctype="multipart/form-data">
          <?php csrf_field(); ?>
          <input type="hidden" name="action" value="ajouter">
          <div class="form-group">
            <label>Nom du produit *</label>
            <input type="text" name="nom" placeholder="Ex: Sac en cuir marron" required autofocus>
          </div>
          <div class="form-group">
            <label>Description</label>
            <textarea name="description" rows="3" placeholder="Description du produit..."></textarea>
          </div>
          <div class="quick-row">
            <div class="form-group">
              <label>Prix (MAD) *</label>
              <input type="number" name="prix" step="0.01" min="0" placeholder="0.00" required>
            </div>
            <div class="form-group">
              <label>Stock *</label>
              <input type="number" name="stock" min="0" placeholder="0" required>
            </div>
          </div>
          <div class="form-group">
            <label>Photo</label>
            <input type="file" name="photo" accept="image/jpeg,image/png,image/webp">
            <span style="font-size:11px;color:var(--text2);margin-top:4px;display:block;">JPG · PNG · WEBP — max 5Mo</span>
          </div>
          <button type="submit" class="btn-auth" style="margin-top:8px;">➕ Ajouter le produit</button>
        </form>
      </div>
    </div>

    <!-- Gérer produits -->
    <div class="dev-section" id="section-produits">
      <h2 class="dev-section-title">Produits (<?=$nb_prod?>)</h2>
      <?php if(empty($produits)): ?>
        <p style="color:var(--text2);">Aucun produit. <a onclick="showSection('ajouter')" style="color:var(--accent);cursor:pointer;">En ajouter un ?</a></p>
      <?php else: ?>
      <div class="dev-prod-grid">
        <?php foreach($produits as $p): ?>
        <div class="dev-prod-card">
          <?php if(!empty($p['photo']) && file_exists($p['photo'])): ?>
            <img src="<?=htmlspecialchars($p['photo'])?>" class="dev-prod-img" alt="">
          <?php else: ?><div class="dev-prod-img">🛍️</div><?php endif; ?>
          <div class="dev-prod-body">
            <div class="dev-prod-name"><?=htmlspecialchars($p['nom'])?></div>
            <div class="dev-prod-meta"><?=number_format((float) $p['prix'], 2, ',', ' ')?> MAD · Stock: <?=$p['stock']?></div>
            <div class="dev-prod-actions">
              <a href="modifier_produit.php?id=<?=$p['id']?>" class="btn-sm btn-edit">✏️ Modifier</a>
              <a href="dev.php?del=<?=$p['id']?>&amp;csrf=<?= urlencode(csrf_token()) ?>" onclick="return confirm('Supprimer ?')" class="btn-sm btn-del">🗑️</a>
            </div>
          </div>
        </div>
        <?php endforeach; ?>
      </div>
      <?php endif; ?>
    </div>

    <!-- Utilisateurs -->
    <div class="dev-section" id="section-users">
      <h2 class="dev-section-title">Utilisateurs (<?=$nb_users?>)</h2>
      <div style="background:var(--card);border:1px solid var(--border);border-radius:16px;overflow:hidden;">
        <table class="dev-table">
          <thead><tr>
            <th>#</th><th>Nom</th><th>Email</th><th>Vérifié</th><th>Rôle</th><th>Inscription</th><th>Action</th>
          </tr></thead>
          <tbody>
          <?php foreach($users as $u): ?>
          <tr>
            <td style="color:var(--text2);font-size:12px;"><?=$u['id']?></td>
            <td style="font-weight:600;"><?=htmlspecialchars($u['nom'])?></td>
            <td style="font-size:13px;color:var(--text2);"><?=htmlspecialchars($u['email'])?></td>
            <td style="text-align:center;">
              <?php if(isset($u['email_verifie']) && $u['email_verifie']): ?>
                <span class="verif-ok" title="Vérifié">✅</span>
              <?php else: ?>
                <span class="verif-no" title="Non vérifié">❌</span>
              <?php endif; ?>
            </td>
            <td><span class="role-badge role-<?=$u['role']?>"><?=strtoupper($u['role'])?></span></td>
            <td style="font-size:12px;color:var(--text2);"><?=date('d/m/Y', strtotime($u['date_inscription']))?></td>
            <td>
              <form method="POST" style="display:flex;gap:6px;align-items:center;">
                <?php csrf_field(); ?>
                <input type="hidden" name="action" value="set_admin">
                <input type="hidden" name="user_id" value="<?=$u['id']?>">
                <select name="role" style="font-size:12px;padding:4px 8px;border-radius:6px;border:1px solid var(--border2);background:var(--bg);color:var(--text);">
                  <option value="client" <?=$u['role']==='client'?'selected':''?>>client</option>
                  <option value="admin"  <?=$u['role']==='admin' ?'selected':''?>>admin</option>
                </select>
                <button type="submit" class="btn-sm btn-edit">OK</button>
              </form>
            </td>
          </tr>
          <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>

  </main>
</div>

<script>
function showSection(name, el) {
  document.querySelectorAll('.dev-section').forEach(s => s.classList.remove('active'));
  document.querySelectorAll('.dev-nav-item').forEach(n => n.classList.remove('active'));
  document.getElementById('section-' + name).classList.add('active');
  if(el) el.classList.add('active');
}
</script>
</body>
</html>

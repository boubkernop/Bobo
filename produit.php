<?php
declare(strict_types=1);

require_once 'config/connexion.php';

$id = (int) ($_GET['id'] ?? 0);
if (!$id) {
    header('Location: index.php');
    exit;
}

$res = $conn->query("SELECT * FROM produits WHERE id=$id LIMIT 1");
$produit = $res ? $res->fetch_assoc() : null;
if (!$produit) {
    header('Location: index.php');
    exit;
}

// Images secondaires
$images = [];
$resImgs = $conn->query("SELECT * FROM produit_images WHERE produit_id=$id ORDER BY id");
if ($resImgs) {
    $images = $resImgs->fetch_all(MYSQLI_ASSOC);
}

// Note moyenne et nombre d'avis
$avgNote = 0;
$nbAvis = 0;
$resAvg = $conn->query("SELECT AVG(note) as moy, COUNT(*) as nb FROM avis WHERE produit_id=$id");
if ($resAvg) {
    $row = $resAvg->fetch_assoc();
    $avgNote = round((float) ($row['moy'] ?? 0), 1);
    $nbAvis = (int) ($row['nb'] ?? 0);
}

// Liste des avis
$avis = [];
$resAvis = $conn->query("SELECT a.*, u.nom FROM avis a JOIN utilisateurs u ON u.id = a.utilisateur_id WHERE a.produit_id=$id ORDER BY a.date_avis DESC");
if ($resAvis) {
    $avis = $resAvis->fetch_all(MYSQLI_ASSOC);
}

// Favoris
$favoris = $_SESSION['favoris'] ?? [];
$favIds = array_values(array_unique(array_map('intval', is_array($favoris) ? $favoris : [])));
$isFav = in_array((int) $produit['id'], $favIds, true);

// Panier
$nb_panier = isset($_SESSION['panier']) ? array_sum($_SESSION['panier']) : 0;

// Utilisateur
$user_nom = '';
$admin = isAdmin($conn);
if (isset($_SESSION['user_id'])) {
    $uid = intval($_SESSION['user_id']);
    $resU = $conn->query("SELECT nom FROM utilisateurs WHERE id=$uid LIMIT 1");
    if ($resU) {
        $u = $resU->fetch_assoc();
        if ($u) $user_nom = $u['nom'];
    }
}

// Soumission d'un avis
$erreurAvis = '';
$succesAvis = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_avis'])) {
    if (!isset($_SESSION['user_id'])) {
        $erreurAvis = 'Vous devez être connecté pour laisser un avis.';
    } elseif (!csrf_verify_post()) {
        $erreurAvis = 'Session expirée. Rechargez la page.';
    } else {
        $note = (int) ($_POST['note'] ?? 5);
        if ($note < 1) $note = 1;
        if ($note > 5) $note = 5;
        $commentaire = trim($_POST['commentaire'] ?? '');

        // Vérifier si l'utilisateur a déjà posté un avis
        $check = $conn->prepare("SELECT id FROM avis WHERE produit_id=? AND utilisateur_id=?");
        $check->bind_param('ii', $id, $_SESSION['user_id']);
        $check->execute();
        $exists = $check->get_result()->fetch_assoc();

        if ($exists) {
            $erreurAvis = 'Vous avez déjà posté un avis pour ce produit.';
        } else {
            $stmt = $conn->prepare("INSERT INTO avis (produit_id, utilisateur_id, note, commentaire) VALUES (?, ?, ?, ?)");
            $stmt->bind_param('iiis', $id, $_SESSION['user_id'], $note, $commentaire);
            if ($stmt->execute()) {
                $succesAvis = 'Merci pour votre avis !';
                // Rafraîchir les données
                $resAvg = $conn->query("SELECT AVG(note) as moy, COUNT(*) as nb FROM avis WHERE produit_id=$id");
                if ($resAvg) {
                    $row = $resAvg->fetch_assoc();
                    $avgNote = round((float) ($row['moy'] ?? 0), 1);
                    $nbAvis = (int) ($row['nb'] ?? 0);
                }
                $resAvis = $conn->query("SELECT a.*, u.nom FROM avis a JOIN utilisateurs u ON u.id = a.utilisateur_id WHERE a.produit_id=$id ORDER BY a.date_avis DESC");
                if ($resAvis) $avis = $resAvis->fetch_all(MYSQLI_ASSOC);
            } else {
                $erreurAvis = 'Erreur lors de l\'enregistrement de l\'avis.';
            }
        }
    }
}

// Distribution des notes (pour le graphique)
$noteDist = [1 => 0, 2 => 0, 3 => 0, 4 => 0, 5 => 0];
$resDist = $conn->query("SELECT note, COUNT(*) as c FROM avis WHERE produit_id=$id GROUP BY note");
if ($resDist) {
    while ($r = $resDist->fetch_assoc()) {
        $n = (int) $r['note'];
        if ($n >= 1 && $n <= 5) $noteDist[$n] = (int) $r['c'];
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= htmlspecialchars($produit['nom']) ?> — BOShop</title>
  <link href="https://fonts.googleapis.com/css2?family=Syne:wght@400;600;700;800&family=Outfit:wght@300;400;500;600&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="css/style.css?v=10">
</head>
<body data-csrf="<?= htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8') ?>">

<header class="navbar">
  <div class="navbar-inner">
    <?php require __DIR__ . '/partials/logo.php'; ?>

    <form class="nav-search" role="search" action="index.php" method="GET">
      <input type="text" class="nav-search-input" name="q"
             placeholder="Rechercher un produit..."
             autocomplete="off">
      <button class="nav-search-btn" type="submit" aria-label="Rechercher">
        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.35-4.35"/></svg>
      </button>
    </form>

    <div class="nav-actions">
      <?php if (isset($_SESSION['user_id'])): ?>
        <div class="nav-account">
          <span class="nav-hello">Bonjour <?= htmlspecialchars($user_nom, ENT_QUOTES, 'UTF-8') ?></span>
          <span class="nav-account-name">Mon compte<?php if ($admin): ?> <a href="admin.php" style="color:var(--neon);font-size:11px;font-weight:700;text-decoration:none;">Admin</a><?php endif; ?></span>
        </div>
        <a href="deconnexion.php" class="btn-outline" style="font-size:12px;padding:6px 14px;">Déconnexion</a>
      <?php else: ?>
        <a href="connexion.php" class="btn-outline">Connexion</a>
        <a href="inscription.php" class="btn-primary">Inscription</a>
      <?php endif; ?>

      <button type="button" class="cart-btn" id="favDrawerOpen" title="Favoris" aria-label="Favoris">
        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"/></svg>
        <span class="cart-badge" id="favNavBadge"<?= count($favIds) ? '' : ' style="display:none;"' ?>><?= count($favIds) ?></span>
      </button>

      <a href="panier.php" class="cart-btn nav-cart">
        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="9" cy="21" r="1"/><circle cx="20" cy="21" r="1"/><path d="M1 1h4l2.68 13.39a2 2 0 0 0 2 1.61h9.72a2 2 0 0 0 2-1.61L23 6H6"/></svg>
        <span class="nav-cart-label">Panier</span>
        <span class="cart-badge"<?= $nb_panier ? '' : ' style="display:none;"' ?>><?= $nb_panier ?></span>
      </a>
    </div>
  </div>
</header>

<!-- Fil d'Ariane -->
<nav class="breadcrumb">
  <div class="container">
    <a href="index.php">Accueil</a>
    <span class="breadcrumb-sep">›</span>
    <span><?= htmlspecialchars($produit['nom']) ?></span>
  </div>
</nav>

<!-- Page produit -->
<section class="product-detail">
  <div class="container">
    <div class="pd-grid">

      <!-- Galerie photos -->
      <div class="pd-gallery">
        <div class="pd-main-img">
          <?php if (!empty($produit['photo']) && file_exists($produit['photo'])): ?>
            <img src="<?= htmlspecialchars($produit['photo']) ?>" alt="<?= htmlspecialchars($produit['nom']) ?>" id="pdMainImg">
          <?php else: ?>
            <div class="product-img-placeholder" style="width:100%;height:400px;">🛍️</div>
          <?php endif; ?>
        </div>
        <?php if (!empty($images)): ?>
        <div class="pd-thumbs">
          <?php if (!empty($produit['photo']) && file_exists($produit['photo'])): ?>
          <div class="pd-thumb active" onclick="switchImg(this,'<?= htmlspecialchars($produit['photo']) ?>')">
            <img src="<?= htmlspecialchars($produit['photo']) ?>" alt="">
          </div>
          <?php endif; ?>
          <?php foreach ($images as $img): ?>
          <div class="pd-thumb" onclick="switchImg(this,'<?= htmlspecialchars($img['image']) ?>')">
            <img src="<?= htmlspecialchars($img['image']) ?>" alt="">
          </div>
          <?php endforeach; ?>
        </div>
        <?php endif; ?>
      </div>

      <!-- Infos produit -->
      <div class="pd-info">
        <div class="pd-category">Produit Premium</div>
        <h1 class="pd-title"><?= htmlspecialchars($produit['nom']) ?></h1>

        <div class="pd-rating-row">
          <div class="pd-stars"><?= str_repeat('★', (int) round($avgNote)) . str_repeat('☆', 5 - (int) round($avgNote)) ?></div>
          <span class="pd-rating-text"><?= $avgNote ?> / 5</span>
          <span class="pd-rating-count">(<?= $nbAvis ?> avis)</span>
        </div>

        <div class="pd-price-block">
          <span class="pd-price"><?= number_format((float) $produit['prix'], 2, ',', ' ') ?> MAD</span>
          <span class="pd-price-old"><?= number_format((float) $produit['prix'] * 1.2, 2, ',', ' ') ?> MAD</span>
          <span class="pd-discount">-20%</span>
        </div>

        <?php if (!empty($produit['description'])): ?>
        <div class="pd-desc">
          <h3>Description</h3>
          <p><?= nl2br(htmlspecialchars($produit['description'])) ?></p>
        </div>
        <?php endif; ?>

        <div class="pd-specs">
          <h3>Caractéristiques</h3>
          <table class="specs-table">
            <tr><td>Stock disponible</td><td><?= $produit['stock'] > 0 ? "<strong style='color:var(--neon)'>{$produit['stock']} en stock</strong>" : "<strong style='color:var(--rose)'>Rupture</strong>" ?></td></tr>
            <tr><td>Livraison</td><td>24–48h partout au Maroc</td></tr>
            <tr><td>Retours</td><td>30 jours pour retour gratuit</td></tr>
            <tr><td>Paiement</td><td>Sécurisé &amp; crypté</td></tr>
          </table>
        </div>

        <div class="pd-actions">
          <?php if (isset($_SESSION['user_id'])): ?>
          <form method="POST" action="panier.php" class="cart-add-form" style="display:inline-flex;flex:1;">
            <?php csrf_field(); ?>
            <input type="hidden" name="produit_id" value="<?= $produit['id'] ?>">
            <input type="hidden" name="action" value="ajouter">
            <button type="submit" class="btn-add-cart-lg" <?= $produit['stock'] <= 0 ? 'disabled' : '' ?>>
              <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="9" cy="21" r="1"/><circle cx="20" cy="21" r="1"/><path d="M1 1h4l2.68 13.39a2 2 0 0 0 2 1.61h9.72a2 2 0 0 0 2-1.61L23 6H6"/></svg>
              <?= $produit['stock'] > 0 ? 'Ajouter au panier' : 'Rupture de stock' ?>
            </button>
          </form>
          <?php else: ?>
          <a href="connexion.php" class="btn-add-cart-lg" style="text-decoration:none;text-align:center;">Connectez-vous pour acheter</a>
          <?php endif; ?>

          <button type="button" class="btn-fav-lg <?= $isFav ? 'active' : '' ?>" onclick="toggleFavori(<?= (int) $produit['id'] ?>, this)">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="<?= $isFav ? 'currentColor' : 'none' ?>" stroke="currentColor" stroke-width="2"><path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"/></svg>
          </button>
        </div>

        <?php if ($admin): ?>
        <div class="pd-admin-bar">
          <a href="modifier_produit.php?id=<?= $produit['id'] ?>" class="btn-outline" style="font-size:13px;padding:8px 16px;">Modifier le produit</a>
          <a href="supprimer.php?id=<?= $produit['id'] ?>&csrf=<?= urlencode(csrf_token()) ?>" onclick="return confirm('Supprimer ce produit ?')" class="btn-outline" style="font-size:13px;padding:8px 16px;color:var(--rose);border-color:var(--rose);">Supprimer</a>
        </div>
        <?php endif; ?>
      </div>
    </div>

    <!-- Section Avis -->
    <div class="pd-reviews">
      <h2 class="pd-section-title">Avis clients</h2>

      <div class="pd-reviews-grid">
        <!-- Résumé notes -->
        <div class="pd-review-summary">
          <div class="pd-review-big-note"><?= $avgNote ?></div>
          <div class="pd-review-big-stars"><?= str_repeat('★', (int) round($avgNote)) . str_repeat('☆', 5 - (int) round($avgNote)) ?></div>
          <div class="pd-review-big-count"><?= $nbAvis ?> avis</div>
          <div class="pd-note-bars">
            <?php for ($i = 5; $i >= 1; $i--): ?>
            <div class="pd-note-bar-row">
              <span><?= $i ?> ★</span>
              <div class="pd-note-bar-bg"><div class="pd-note-bar-fill" style="width:<?= $nbAvis > 0 ? ($noteDist[$i] / $nbAvis * 100) : 0 ?>%"></div></div>
              <span><?= $noteDist[$i] ?></span>
            </div>
            <?php endfor; ?>
          </div>
        </div>

        <!-- Liste des avis -->
        <div class="pd-review-list">
          <?php if (empty($avis)): ?>
            <div class="pd-no-reviews">Aucun avis pour le moment. Soyez le premier !</div>
          <?php else: ?>
            <?php foreach ($avis as $a): ?>
            <div class="pd-review-card">
              <div class="pd-review-header">
                <div class="pd-review-avatar"><?= strtoupper(mb_substr($a['nom'], 0, 1)) ?></div>
                <div>
                  <div class="pd-review-name"><?= htmlspecialchars($a['nom']) ?></div>
                  <div class="pd-review-date"><?= date('d M Y', strtotime($a['date_avis'])) ?></div>
                </div>
                <div class="pd-review-stars"><?= str_repeat('★', (int) $a['note']) . str_repeat('☆', 5 - (int) $a['note']) ?></div>
              </div>
              <?php if (!empty($a['commentaire'])): ?>
              <p class="pd-review-text"><?= htmlspecialchars($a['commentaire']) ?></p>
              <?php endif; ?>
            </div>
            <?php endforeach; ?>
          <?php endif; ?>

          <!-- Formulaire avis -->
          <?php if (isset($_SESSION['user_id'])): ?>
          <div class="pd-review-form">
            <h3>Laisser un avis</h3>
            <?php if ($erreurAvis): ?><div class="alert alert-error"><?= $erreurAvis ?></div><?php endif; ?>
            <?php if ($succesAvis): ?><div class="alert alert-success"><?= $succesAvis ?></div><?php endif; ?>
            <form method="POST">
              <?php csrf_field(); ?>
              <div class="pd-star-input">
                <span>Votre note :</span>
                <?php for ($i = 1; $i <= 5; $i++): ?>
                <label class="star-label"><input type="radio" name="note" value="<?= $i ?>" <?= $i === 5 ? 'checked' : '' ?>><span class="star-icon">★</span></label>
                <?php endfor; ?>
              </div>
              <textarea name="commentaire" rows="3" placeholder="Partagez votre expérience avec ce produit..."></textarea>
              <button type="submit" name="submit_avis" class="btn-primary" style="padding:12px 28px;border-radius:12px;">Publier l'avis</button>
            </form>
          </div>
          <?php else: ?>
          <div class="pd-review-login">
            <a href="connexion.php" style="color:var(--accent);font-weight:600;">Connectez-vous</a> pour laisser un avis.
          </div>
          <?php endif; ?>
        </div>
      </div>
    </div>
  </div>
</section>

<footer class="footer">
  <div class="container">
    <div class="footer-grid">
      <div class="footer-brand-col">
        <div class="footer-logo-wrap"><?php require __DIR__ . '/partials/logo.php'; ?></div>
        <p>Votre boutique premium au Maroc</p>
      </div>
      <div>
        <p class="footer-col-title">Boutique</p>
        <div class="footer-col-links">
          <a href="index.php">Accueil</a>
          <a href="favoris.php">Favoris</a>
          <a href="panier.php">Panier</a>
        </div>
      </div>
      <div>
        <p class="footer-col-title">Mon compte</p>
        <div class="footer-col-links">
          <a href="inscription.php">Inscription</a>
          <a href="connexion.php">Connexion</a>
        </div>
      </div>
      <div>
        <p class="footer-col-title">Contact</p>
        <div class="footer-col-links">
          <a href="#">contact@boshop.ma</a>
          <a href="#">+212 6 00 00 00 00</a>
          <a href="#">Rabat, Maroc</a>
        </div>
      </div>
    </div>
    <div class="footer-bottom">
      <p class="footer-copy">&copy; <?= date('Y') ?> BOShop. Tous droits réservés.</p>
    </div>
  </div>
</footer>

<script>
function switchImg(thumb, src) {
  document.getElementById('pdMainImg').src = src;
  document.querySelectorAll('.pd-thumb').forEach(t => t.classList.remove('active'));
  thumb.classList.add('active');
}
function toggleFavori(id, btn) {
  const fd = new FormData();
  fd.append('_csrf', document.body.dataset.csrf || '');
  fd.append('id', String(id));
  return fetch('favoris_toggle.php', { method: 'POST', body: fd })
    .then(r => r.json())
    .then(data => {
      const active = data.action === 'added';
      const svg = btn.querySelector('svg');
      if (active) { btn.classList.add('active'); if (svg) svg.setAttribute('fill','currentColor'); }
      else { btn.classList.remove('active'); if (svg) svg.setAttribute('fill','none'); }
      showToast(active ? 'Ajouté aux favoris !' : 'Retiré des favoris');
      const n = typeof data.count === 'number' ? data.count : 0;
      const badge = document.getElementById('favNavBadge');
      if (badge) { badge.textContent = n; badge.style.display = n > 0 ? '' : 'none'; }
    })
    .catch(() => showToast('Erreur réseau.'));
}
function showToast(msg) {
  const t = document.createElement('div');
  t.textContent = msg;
  t.style.cssText = 'position:fixed;bottom:32px;right:32px;z-index:9999;background:var(--accent);color:white;padding:14px 24px;border-radius:14px;font-size:14px;font-weight:600;box-shadow:0 8px 32px rgba(124,92,252,0.4);';
  document.body.appendChild(t);
  setTimeout(() => t.remove(), 3000);
}
// Star input interaction
document.querySelectorAll('.star-label').forEach((label, idx, arr) => {
  label.addEventListener('mouseenter', () => {
    arr.forEach((l, i) => l.querySelector('.star-icon').style.color = i <= idx ? 'var(--neon)' : '');
  });
});
document.querySelector('.pd-star-input')?.addEventListener('mouseleave', () => {
  const checked = document.querySelector('.star-label input:checked');
  if (checked) {
    const idx = [...document.querySelectorAll('.star-label input')].indexOf(checked);
    document.querySelectorAll('.star-label .star-icon').forEach((s, i) => s.style.color = i <= idx ? 'var(--neon)' : '');
  }
});

// Modal add to cart
document.querySelectorAll('.cart-add-form').forEach(form => {
  form.addEventListener('submit', function(e) {
    e.preventDefault();
    const fd = new FormData(this);
    fetch('panier.php', {
      method: 'POST',
      body: fd,
      headers: {'X-Requested-With': 'XMLHttpRequest'}
    })
    .then(r => r.json())
    .then(data => {
      if (data.success) {
        // Update cart badge
        const badge = document.querySelector('.nav-cart .cart-badge');
        if (badge) { badge.textContent = data.count; badge.style.display = data.count > 0 ? '' : 'none'; }
        // Show modal
        document.getElementById('cartModal').style.display = 'flex';
      }
    })
    .catch(() => showToast('Erreur lors de l\'ajout au panier.'));
  });
});
function closeCartModal() {
  document.getElementById('cartModal').style.display = 'none';
}
function goToCart() {
  window.location.href = 'panier.php';
}
</script>

<!-- Modal Add to Cart -->
<div id="cartModal" class="cart-modal" style="display:none;position:fixed;top:0;left:0;right:0;bottom:0;background:rgba(0,0,0,0.6);z-index:9999;justify-content:center;align-items:center;">
  <div class="cart-modal-content" style="background:var(--surface);border:1px solid var(--border2);border-radius:24px;padding:40px;max-width:420px;width:90%;text-align:center;box-shadow:0 20px 60px rgba(0,0,0,0.5);">
    <div style="font-size:64px;margin-bottom:16px;">🛒</div>
    <h2 style="font-family:var(--font-display);font-size:24px;font-weight:800;margin:0 0 12px;color:var(--texte);">Produit ajouté !</h2>
    <p style="color:var(--texte2);margin:0 0 28px;font-size:15px;">Que souhaitez-vous faire ?</p>
    <div style="display:flex;gap:12px;justify-content:center;">
      <button onclick="closeCartModal()" class="btn-hero-outline" style="flex:1;max-width:180px;">Continuer les achats</button>
      <button onclick="goToCart()" class="btn-hero" style="flex:1;max-width:180px;background:linear-gradient(135deg,var(--neon),#34d399);color:#0d0b1a;">Aller au paiement</button>
    </div>
  </div>
</div>
<?php require __DIR__ . '/partials/favoris_drawer.php'; ?>
</body>
</html>

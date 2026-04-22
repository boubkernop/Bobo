<?php
declare(strict_types=1);

require_once "config/connexion.php";

if (isset($_SESSION["user_id"])) {
    boshop_refresh_favoris_session($conn);
}


// Best sellers: produits les plus récents (colonne ventes absente)
$best_sellers = [];
$res_best = $conn->query("SELECT * FROM produits ORDER BY id DESC LIMIT 3");
if ($res_best) {
  $best_sellers = $res_best->fetch_all(MYSQLI_ASSOC);
}

// Mieux notés: produits les plus chers (colonne note absente)
$top_rated = [];
$res_top = $conn->query("SELECT * FROM produits ORDER BY prix DESC LIMIT 3");
if ($res_top) {
  $top_rated = $res_top->fetch_all(MYSQLI_ASSOC);
}

// Tous les produits (pour affichage complet)
$produits = [];
$result = $conn->query("SELECT * FROM produits ORDER BY id DESC");
if ($result) {
  $produits = $result->fetch_all(MYSQLI_ASSOC);
}

$nb_panier = isset($_SESSION["panier"]) ? array_sum($_SESSION["panier"]) : 0;
$favoris = $_SESSION["favoris"] ?? [];
$favIds = array_values(
    array_unique(array_map("intval", is_array($favoris) ? $favoris : [])),
);
$favCountNav = count($favIds);
$user_nom = "";
$admin = isAdmin($conn);

if (isset($_SESSION["user_id"])) {
    $uid = intval($_SESSION["user_id"]);
    $res = $conn->query("SELECT nom FROM utilisateurs WHERE id=$uid LIMIT 1");
    if ($res) {
        $u = $res->fetch_assoc();
        if ($u) {
            $user_nom = $u["nom"];
        }
    }
}

?>
<!DOCTYPE html>
<html lang="<?= htmlspecialchars(
  $GLOBALS["BOSHOP_LANG"] ?? "fr",
  ENT_QUOTES,
  "UTF-8"
) ?>"<?= boshop_lang_is_rtl() ? ' dir="rtl"' : "" ?>>
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>BOShop — Boutique Premium</title>
  <link href="https://fonts.googleapis.com/css2?family=Syne:wght@400;600;700;800&family=Outfit:wght@300;400;500;600&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="css/style.css?v=9">
</head>
<body data-csrf="<?= htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8') ?>">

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
      <?php if (isset($_SESSION["user_id"])): ?>
        <div class="nav-account">
          <span class="nav-hello"><?= __("nav.hello") ?> <?= htmlspecialchars($user_nom, ENT_QUOTES, "UTF-8") ?></span>
          <span class="nav-account-name"><?= __("nav.my_account") ?><?php if ($admin): ?> <a href="admin.php" style="color:var(--neon);font-size:11px;font-weight:700;text-decoration:none;"><?= __("nav.admin_link") ?></a><?php endif; ?></span>
        </div>
        <a href="deconnexion.php" class="btn-outline" style="font-size:12px;padding:6px 14px;"><?= __("nav.logout") ?></a>
      <?php else: ?>
        <a href="connexion.php" class="btn-outline"><?= __("nav.login") ?></a>
        <a href="inscription.php" class="btn-primary"><?= __("nav.register") ?></a>
      <?php endif; ?>

      <button type="button" class="cart-btn" id="favDrawerOpen"
              title="<?= htmlspecialchars(__("nav.favorites_title"), ENT_QUOTES, "UTF-8") ?>"
              aria-label="<?= htmlspecialchars(__("nav.favorites_title"), ENT_QUOTES, "UTF-8") ?>">
        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"/></svg>
        <span class="cart-badge" id="favNavBadge"<?= $favCountNav ? "" : ' style="display:none;"' ?>><?= $favCountNav ?></span>
      </button>

      <a href="panier.php" class="cart-btn nav-cart">
        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="9" cy="21" r="1"/><circle cx="20" cy="21" r="1"/><path d="M1 1h4l2.68 13.39a2 2 0 0 0 2 1.61h9.72a2 2 0 0 0 2-1.61L23 6H6"/></svg>
        <span class="nav-cart-label"><?= __("nav.cart") ?></span>
        <span class="cart-badge"<?= $nb_panier ? "" : ' style="display:none;"' ?>><?= $nb_panier ?></span>
      </a>
    </div>
  </div>
</header>

<!-- Hero d'accueil -->
<section class="hero">
  <div class="hero-content">
    <div class="hero-eyebrow">
      <span class="hero-eyebrow-line"></span>
      <span>Bienvenue sur BOShop</span>
      <span class="hero-eyebrow-dot">●</span>
      <span>Livraison partout au Maroc</span>
    </div>
    <?php if (isset($_SESSION["user_id"])): ?>
    <h1 class="hero-title">Bonjour <em><?= htmlspecialchars($user_nom, ENT_QUOTES, "UTF-8") ?></em>,</h1>
    <?php else: ?>
    <h1 class="hero-title">Découvrez <em>votre</em> boutique en ligne</h1>
    <?php endif; ?>
    <p class="hero-sub">Des produits premium sélectionnés avec soin, aux meilleurs prix. Livraison rapide, paiement sécurisé — votre satisfaction est notre priorité.</p>
    <div class="hero-btns">
      <a href="#best-sellers" class="btn-hero">Nos Best Sellers</a>
      <a href="#top-rated" class="btn-hero-outline">Les Mieux Notés</a>
    </div>
    <div class="hero-stats">
      <div class="stat-item"><span class="stat-num"><?= count($produits) ?></span><span class="stat-label">Produits</span></div>
      <div class="stat-item"><span class="stat-num">24<span>h</span></span><span class="stat-label">Livraison</span></div>
      <div class="stat-item"><span class="stat-num">100<span>%</span></span><span class="stat-label">Sécurisé</span></div>
    </div>
  </div>
</section>

<!-- Section Best Sellers -->
<section class="products-header" id="best-sellers">
  <div class="container">
    <div class="products-top">
      <div>
        <p class="section-eyebrow">Best Sellers</p>
        <h2 class="section-title">Nos Best Sellers</h2>
      </div>
    </div>
    <div class="products-grid">
      <?php foreach ($best_sellers as $i => $p):
        $isFav = in_array((int) $p["id"], $favIds, true); ?>
        <article class="product-card">
          <button type="button" class="fav-btn <?= $isFav ? "active" : "" ?>" data-product-id="<?= (int) $p["id"] ?>" onclick="toggleFavori(<?= (int) $p["id"] ?>, this)">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="<?= $isFav ? "currentColor" : "none" ?>" stroke="currentColor" stroke-width="2"><path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"/></svg>
          </button>
          <a href="#" class="product-img-wrap">
            <?php if (!empty($p["photo"]) && file_exists($p["photo"])): ?>
              <img src="<?= htmlspecialchars($p["photo"]) ?>" alt="<?= htmlspecialchars($p["nom"]) ?>" class="product-img">
            <?php else: ?><div class="product-img-placeholder">🛍️</div><?php endif; ?>
          </a>
          <div class="product-info">
            <h3 class="product-name"><a href="#"><?= htmlspecialchars($p["nom"]) ?></a></h3>
            <div class="product-rating"><span class="stars">★★★★★</span></div>
            <div class="product-price">
              <span class="price-main"><?= number_format((float) $p["prix"], 2, ",", " ") ?> MAD</span>
            </div>
          </div>
        </article>
      <?php endforeach; ?>
    </div>
  </div>
</section>

    <!-- Section Mieux Notés -->
    <section class="products-header" id="top-rated">
      <div class="container">
        <div class="products-top">
          <div>
            <p class="section-eyebrow">Mieux Notés</p>
            <h2 class="section-title">Les Mieux Notés</h2>
          </div>
        </div>
        <div class="products-grid">
          <?php foreach ($top_rated as $i => $p):
            $isFav = in_array((int) $p["id"], $favIds, true); ?>
            <article class="product-card">
              <button type="button" class="fav-btn <?= $isFav ? "active" : "" ?>" data-product-id="<?= (int) $p["id"] ?>" onclick="toggleFavori(<?= (int) $p["id"] ?>, this)">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="<?= $isFav ? "currentColor" : "none" ?>" stroke="currentColor" stroke-width="2"><path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"/></svg>
              </button>
              <a href="#" class="product-img-wrap">
                <?php if (!empty($p["photo"]) && file_exists($p["photo"])): ?>
                  <img src="<?= htmlspecialchars($p["photo"]) ?>" alt="<?= htmlspecialchars($p["nom"]) ?>" class="product-img">
                <?php else: ?><div class="product-img-placeholder">🛍️</div><?php endif; ?>
              </a>
              <div class="product-info">
                <h3 class="product-name"><a href="#"><?= htmlspecialchars($p["nom"]) ?></a></h3>
                <div class="product-rating"><span class="stars">★★★★★</span></div>
                <div class="product-price">
                  <span class="price-main"><?= number_format((float) $p["prix"], 2, ",", " ") ?> MAD</span>
                </div>
              </div>
            </article>
          <?php endforeach; ?>
        </div>
      </div>
    </section>

    <!-- Bouton pour afficher tous les produits -->
    <div style="text-align:center;margin:32px 0;">
      <button id="showAllBtn" class="btn-primary" style="padding:14px 32px;font-size:17px;">Voir tous les produits</button>
    </div>

    <!-- Section tous les produits (masquée par défaut) -->
    <section class="products-header" id="produits" style="display:none;">
      <div class="container">
        <div class="products-top">
          <div>
            <p class="section-eyebrow"><?= __("products.eyebrow") ?></p>
            <h2 class="section-title"><?= __("products.title") ?></h2>
            <p class="section-sub"><?= sprintf(
                __("products.count"),
                count($produits),
            ) ?></p>
            <?php if ($admin): ?>
              <a href="admin.php" class="btn-primary" style="margin-top:10px;padding:10px 24px;border-radius:10px;font-size:15px;display:inline-block;">➕ Ajouter un produit</a>
            <?php endif; ?>
          </div>
        </div>
      </div>
    </section>
    <section class="products-section" id="all-products-section" style="display:none;">
      <div class="container">
        <?php if (empty($produits)): ?>
          <div class="empty-state">
            <div class="empty-icon">📦</div>
            <h3><?= __("products.empty_title") ?></h3>
            <p><?= __("products.empty_sub") ?></p>
            <?php if ($admin): ?><a href="admin.php" class="btn-primary" style="padding:14px 32px;border-radius:12px;font-size:15px;display:inline-block;margin-top:8px;"><?= __("products.add_btn") ?></a><?php endif; ?>
          </div>
        <?php else: ?>
          <div class="products-grid" id="grid">
            <?php foreach ($produits as $i => $p):
                $isFav = in_array((int) $p["id"], $favIds, true); ?>
            <article class="product-card" style="animation-delay:<?= $i * 0.07 ?>s">
              <?php if ($i === 0): ?><div class="product-badge"><?= __("products.badge_new") ?></div><?php endif; ?>
              <button type="button" class="fav-btn <?= $isFav ? "active" : "" ?>" data-product-id="<?= (int) $p["id"] ?>" onclick="toggleFavori(<?= (int) $p["id"] ?>, this)">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="<?= $isFav ? "currentColor" : "none" ?>" stroke="currentColor" stroke-width="2"><path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"/></svg>
              </button>
              <a href="#" class="product-img-wrap">
                <?php if (!empty($p["photo"]) && file_exists($p["photo"])): ?>
                  <img src="<?= htmlspecialchars($p["photo"]) ?>" alt="<?= htmlspecialchars($p["nom"]) ?>" class="product-img">
                <?php else: ?><div class="product-img-placeholder">🛍️</div><?php endif; ?>
                <div class="product-img-overlay"><span class="overlay-text"><?= __("products.view_overlay") ?></span></div>
              </a>
              <div class="product-info">
                <p class="product-category"><?= __("products.category_label") ?></p>
                <h3 class="product-name"><a href="#"><?= htmlspecialchars($p["nom"]) ?></a></h3>
                <?php if (!empty($p["description"])): ?><p class="product-desc"><?= htmlspecialchars(substr($p["description"], 0, 75)) ?>...</p><?php endif; ?>
                <div class="product-rating"><span class="stars">★★★★★</span><span class="rating-count">(<?= rand(12,128) ?>)</span></div>
                <div class="product-footer">
                  <div class="product-price">
                    <span class="price-main"><?= number_format((float) $p["prix"], 2, ",", " ") ?> MAD</span>
                    <span class="price-old"><?= number_format((float) $p["prix"] * 1.2, 2, ",", " ") ?> MAD</span>
                  </div>
                  <?php if (isset($_SESSION["user_id"])): ?>
                    <form method="POST" action="panier.php">
                      <?php csrf_field(); ?>
                      <input type="hidden" name="produit_id" value="<?= $p["id"] ?>">
                      <input type="hidden" name="action" value="ajouter">
                      <button type="submit" class="btn-add-cart"><?= __("products.add_cart") ?></button>
                    </form>
                  <?php else: ?>
                    <a href="connexion.php" class="btn-add-cart" style="text-decoration:none;"><?= __("products.login_to_buy") ?></a>
                  <?php endif; ?>
                </div>
                <?php if ($admin): ?>
                  <div style="margin-top:12px;padding-top:12px;border-top:1px solid var(--border);display:flex;gap:8px;">
                    <a href="modifier_produit.php?id=<?= $p["id"] ?>" style="flex:1;text-align:center;font-size:12px;font-weight:600;color:var(--accent);border:1px solid var(--border2);border-radius:8px;padding:7px;"><?= __("products.edit") ?></a>
                    <a href="supprimer.php?id=<?= $p["id"] ?>&amp;csrf=<?= urlencode(csrf_token()) ?>" onclick="return confirm('<?= addslashes(__("products.confirm_del")) ?>')" style="flex:1;text-align:center;font-size:12px;font-weight:600;color:var(--rose);border:1px solid rgba(247,37,133,0.3);border-radius:8px;padding:7px;background:rgba(247,37,133,0.05);"><?= __("products.delete") ?></a>
                  </div>
                <?php endif; ?>
              </div>
            </article>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>
      </div>
    </section>

    <script>
    document.getElementById('showAllBtn').onclick = function() {
      document.getElementById('produits').style.display = '';
      document.getElementById('all-products-section').style.display = '';
      this.style.display = 'none';
      window.scrollTo({top: document.getElementById('produits').offsetTop - 60, behavior: 'smooth'});
    };
    </script>

<footer class="footer">
  <div class="container">
    <div class="footer-grid">
      <div class="footer-brand-col">
        <div class="footer-logo-wrap"><?php require __DIR__ .
            "/partials/logo.php"; ?></div>
        <p><?= __("footer.tagline") ?></p>
      </div>
      <div>
        <p class="footer-col-title"><?= __("footer.col_shop") ?></p>
        <div class="footer-col-links">
          <a href="index.php"><?= __("footer.home") ?></a>
          <a href="favoris.php"><?= __("footer.favorites") ?></a>
          <a href="panier.php"><?= __("footer.cart") ?></a>
        </div>
      </div>
      <div>
        <p class="footer-col-title"><?= __("footer.col_account") ?></p>
        <div class="footer-col-links">
          <a href="inscription.php"><?= __("footer.register") ?></a>
          <a href="connexion.php"><?= __("footer.login") ?></a>
          <?php if ($admin): ?><a href="admin.php"><?= __(
    "footer.admin",
) ?></a><?php endif; ?>
        </div>
      </div>
      <div>
        <p class="footer-col-title"><?= __("footer.col_contact") ?></p>
        <div class="footer-col-links">
          <a href="#">contact@boshop.ma</a>
          <a href="#">+212 6 00 00 00 00</a>
          <a href="#">Rabat, Maroc</a>
        </div>
      </div>
    </div>
    <div class="footer-payment">
      <?php require __DIR__ . "/partials/payment_methods.php"; ?>
    </div>
    <div class="footer-bottom">
      <p class="footer-copy"><?= sprintf(
          __("footer.copyright"),
          date("Y"),
      ) ?></p>
      <div class="footer-social"><a href="#" class="social-btn">f</a><a href="#" class="social-btn">in</a><a href="#" class="social-btn">ig</a></div>
    </div>
  </div>
</footer>

<script>
function filtrer(v) {
  document.querySelectorAll('.product-card').forEach(c => {
    const nom = c.querySelector('.product-name').textContent.toLowerCase();
    c.style.display = nom.includes(v.toLowerCase()) ? '' : 'none';
  });
}
function toggleFavori(id, btn) {
  const fd = new FormData();
  fd.append('_csrf', document.body.dataset.csrf || '');
  fd.append('id', String(id));
  return fetch('favoris_toggle.php', { method: 'POST', body: fd })
    .then(function (r) { return r.json(); })
    .then(function (data) {
      if (data.action === 'error') {
        showToast('Impossible de mettre à jour les favoris. Rechargez la page.');
        return data;
      }
      const active = data.action === 'added';
      document.querySelectorAll('.fav-btn[data-product-id="' + id + '"]').forEach(function (b) {
        const svg = b.querySelector('svg');
        if (active) {
          b.classList.add('active');
          if (svg) svg.setAttribute('fill', 'currentColor');
        } else {
          b.classList.remove('active');
          if (svg) svg.setAttribute('fill', 'none');
        }
      });
      showToast(active ? 'Ajouté aux favoris !' : 'Retiré des favoris');
      const n = typeof data.count === 'number' ? data.count : 0;
      const badge = document.getElementById('favNavBadge');
      const linkB = document.getElementById('favNavLinkBadge');
      if (badge) { badge.textContent = n; badge.style.display = n > 0 ? '' : 'none'; }
      if (linkB) { linkB.textContent = n; linkB.style.display = n > 0 ? 'inline' : 'none'; }
      if (typeof window.boshopFavDrawerReload === 'function') window.boshopFavDrawerReload();
      return data;
    })
    .catch(function () { showToast('Erreur réseau.'); });
}
function showToast(msg) {
  const t = document.createElement('div');
  t.textContent = msg;
  t.style.cssText = 'position:fixed;bottom:32px;right:32px;z-index:9999;background:var(--accent);color:white;padding:14px 24px;border-radius:14px;font-size:14px;font-weight:600;box-shadow:0 8px 32px rgba(124,92,252,0.4);';
  document.body.appendChild(t);
  setTimeout(() => t.remove(), 3000);
}
</script>
<?php require __DIR__ . "/partials/favoris_drawer.php"; ?>
</body>
</html>

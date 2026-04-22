<?php
declare(strict_types=1);

require_once "config/connexion.php";

$user_nom = "";
$produits = [];

if (isset($_SESSION["user_id"])) {
    $uid = (int) $_SESSION["user_id"];
    $res = $conn->query("SELECT nom FROM utilisateurs WHERE id=$uid LIMIT 1");
    if ($res) {
        $u = $res->fetch_assoc();
        if ($u) {
            $user_nom = $u["nom"];
        }
    }
    boshop_refresh_favoris_session($conn);
    $favIds = array_map("intval", $_SESSION["favoris"] ?? []);
} else {
    $favIds = array_values(
        array_unique(array_map("intval", $_SESSION["favoris"] ?? [])),
    );
}

$favCountNav = count($favIds);

if ($favIds !== []) {
    $ids = implode(",", $favIds);
    $result = $conn->query("SELECT * FROM produits WHERE id IN ($ids)");
    if ($result) {
        $produits = $result->fetch_all(MYSQLI_ASSOC);
    }
}
$admin = isAdmin($conn);
$nb_panier_f = isset($_SESSION["panier"]) ? array_sum($_SESSION["panier"]) : 0;
?>
<!DOCTYPE html>
<html lang="<?= htmlspecialchars(
    $GLOBALS["BOSHOP_LANG"] ?? "fr",
    ENT_QUOTES,
    "UTF-8",
) ?>"<?= boshop_lang_is_rtl() ? ' dir="rtl"' : "" ?>>
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Favoris — BOShop</title>
  <link href="https://fonts.googleapis.com/css2?family=Syne:wght@700;800&family=Outfit:wght@400;500&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="css/style.css?v=9">
</head>
<body data-csrf="<?= htmlspecialchars(csrf_token(), ENT_QUOTES, "UTF-8") ?>">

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
          <span class="nav-hello"><?= __("nav.hello") ?> <?= htmlspecialchars(
     $user_nom,
     ENT_QUOTES,
     "UTF-8",
 ) ?></span>
          <span class="nav-account-name"><?= __("nav.my_account") ?><?php if ($admin): ?> <span style="color:var(--neon);font-size:11px;">· <?= __(
     "nav.admin_link",
 ) ?></span><?php endif; ?></span>
        </div>
        <a href="deconnexion.php" class="btn-outline" style="font-size:12px;padding:6px 14px;"><?= __(
            "nav.logout",
        ) ?></a>
      <?php else: ?>
        <a href="connexion.php" class="btn-outline"><?= __("nav.login") ?></a>
        <a href="inscription.php" class="btn-primary"><?= __(
            "nav.register",
        ) ?></a>
      <?php endif; ?>

      <button type="button" class="cart-btn" id="favDrawerOpen"
              title="<?= htmlspecialchars(
                  __("nav.favorites_title"),
                  ENT_QUOTES,
                  "UTF-8",
              ) ?>"
              aria-label="<?= htmlspecialchars(
                  __("nav.favorites_title"),
                  ENT_QUOTES,
                  "UTF-8",
              ) ?>">
        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"/></svg>
        <span class="cart-badge" id="favNavBadge"<?= $favCountNav
            ? ""
            : ' style="display:none;"' ?>><?= $favCountNav ?></span>
      </button>

      <a href="panier.php" class="cart-btn nav-cart">
        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="9" cy="21" r="1"/><circle cx="20" cy="21" r="1"/><path d="M1 1h4l2.68 13.39a2 2 0 0 0 2 1.61h9.72a2 2 0 0 0 2-1.61L23 6H6"/></svg>
        <?php if (
            $nb_panier_f > 0
        ): ?><span class="cart-badge"><?= $nb_panier_f ?></span><?php endif; ?>
        <span class="nav-cart-label"><?= __("nav.cart") ?></span>
      </a>
    </div>
  </div>
</header>

<div class="container" style="padding-top:60px;padding-bottom:100px;">
  <p class="section-eyebrow"><?= __("fav.eyebrow") ?></p>
  <h1 class="section-title" style="margin-bottom:8px;"><?= __(
      "fav.title",
  ) ?></h1>
  <p class="section-sub" style="margin-bottom:48px;">
    <?php $cnt = count($produits); ?>
    <?= sprintf($cnt <= 1 ? __("fav.count") : __("fav.count_pl"), $cnt) ?>
  </p>

  <?php if (empty($produits)): ?>
    <div class="empty-state">
      <div class="empty-icon">🤍</div>
      <h3><?= __("fav.empty_title") ?></h3>
      <p><?= __("fav.empty_sub") ?></p>
      <a href="index.php" class="btn-primary" style="padding:14px 32px;border-radius:12px;font-size:15px;display:inline-block;margin-top:8px;"><?= __(
          "fav.discover_btn",
      ) ?></a>
    </div>
  <?php else: ?>
    <div class="products-grid">
      <?php foreach ($produits as $i => $p): ?>
      <article class="product-card" style="animation-delay:<?= $i * 0.07 ?>s">
        <button type="button" class="fav-btn active"
                data-product-id="<?= (int) $p["id"] ?>"
                onclick="retirerFavori(<?= (int) $p[
                    "id"
                ] ?>, this.closest('.product-card'))">
          <svg width="16" height="16" viewBox="0 0 24 24" fill="currentColor" stroke="currentColor" stroke-width="2"><path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"/></svg>
        </button>
        <a href="produit.php?id=<?= (int) $p["id"] ?>" class="product-img-wrap">
          <?php if (!empty($p["photo"]) && file_exists($p["photo"])): ?>
            <img src="<?= htmlspecialchars($p["photo"]) ?>"
                 alt="<?= htmlspecialchars($p["nom"]) ?>"
                 class="product-img">
          <?php else: ?><div class="product-img-placeholder">🛍️</div><?php endif; ?>
          <div class="product-img-overlay"><span class="overlay-text"><?= __(
              "products.view_overlay",
          ) ?></span></div>
        </a>
        <div class="product-info">
          <p class="product-category"><?= __("products.category_label") ?></p>
          <h3 class="product-name"><a href="produit.php?id=<?= (int) $p["id"] ?>"><?= htmlspecialchars(
              $p["nom"],
          ) ?></a></h3>
          <?php if (!empty($p["description"])): ?>
            <p class="product-desc"><?= htmlspecialchars(
                substr($p["description"], 0, 75),
            ) ?>...</p>
          <?php endif; ?>
          <div class="product-footer">
            <div class="product-price">
              <span class="price-main"><?= number_format(
                  (float) $p["prix"],
                  2,
                  ",",
                  " ",
              ) ?> MAD</span>
              <span class="price-old"><?= number_format(
                  (float) $p["prix"] * 1.2,
                  2,
                  ",",
                  " ",
              ) ?> MAD</span>
            </div>
            <?php if (isset($_SESSION["user_id"])): ?>
              <form method="POST" action="panier.php" class="cart-add-form" data-product="<?= $p["id"] ?>">
                <?php csrf_field(); ?>
                <input type="hidden" name="produit_id" value="<?= $p["id"] ?>">
                <input type="hidden" name="action" value="ajouter">
                <button type="submit" class="btn-add-cart"><?= __(
                    "products.add_cart",
                ) ?></button>
              </form>
            <?php else: ?>
              <a href="connexion.php" class="btn-add-cart" style="text-decoration:none;"><?= __(
                  "products.login_to_buy",
              ) ?></a>
            <?php endif; ?>
          </div>
        </div>
      </article>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
</div>

<script>
function toggleFavori(id, btn) {
  const fd = new FormData();
  fd.append('_csrf', document.body.dataset.csrf || '');
  fd.append('id', String(id));
  return fetch('favoris_toggle.php', { method: 'POST', body: fd })
    .then(function (r) { return r.json(); })
    .then(function (data) {
      if (data.action === 'error') {
        alert('Impossible de mettre à jour les favoris. Rechargez la page.');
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
      const n = typeof data.count === 'number' ? data.count : 0;
      const badge = document.getElementById('favNavBadge');
      const linkB = document.getElementById('favNavLinkBadge');
      if (badge) { badge.textContent = n; badge.style.display = n > 0 ? '' : 'none'; }
      if (linkB) { linkB.textContent = n; linkB.style.display = n > 0 ? 'inline' : 'none'; }
      if (typeof window.boshopFavDrawerReload === 'function') window.boshopFavDrawerReload();
      return data;
    });
}
function retirerFavori(id, card) {
  toggleFavori(id, null).then(function (data) {
    if (!data || data.action === 'error') return;
    card.style.transition = 'all 0.4s ease';
    card.style.opacity = '0';
    card.style.transform = 'scale(0.9)';
    setTimeout(function () { card.remove(); }, 400);
  });
}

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
        const badge = document.querySelector('.nav-cart .cart-badge');
        if (badge) { badge.textContent = data.count; badge.style.display = data.count > 0 ? '' : 'none'; }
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

<?php require __DIR__ . "/partials/favoris_drawer.php"; ?>
</body>
</html>

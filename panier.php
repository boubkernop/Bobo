<?php
declare(strict_types=1);

require_once "config/connexion.php";

if (!isset($_SESSION["user_id"])) {
    header("Location: connexion.php");
    exit();
}

boshop_refresh_favoris_session($conn);
$favIdsNav = array_map("intval", $_SESSION["favoris"] ?? []);
$favCountNav = count($favIdsNav);

if ($_SERVER["REQUEST_METHOD"] === "POST" && !csrf_verify_post()) {
    header("Location: panier.php");
    exit();
}

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $action = $_POST["action"] ?? "";
    $pid = intval($_POST["produit_id"] ?? 0);
    if (!isset($_SESSION["panier"])) {
        $_SESSION["panier"] = [];
    }

    if ($action === "ajouter" && $pid > 0) {
        $_SESSION["panier"][$pid] = ($_SESSION["panier"][$pid] ?? 0) + 1;
        // Détecter requête AJAX
        $isAjax = !empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest';
        if ($isAjax) {
            header('Content-Type: application/json');
            echo json_encode(['success' => true, 'count' => array_sum($_SESSION["panier"])]);
            exit();
        }
        header("Location: index.php");
        exit();
    }
    if ($action === "augmenter" && $pid > 0) {
        $_SESSION["panier"][$pid] = ($_SESSION["panier"][$pid] ?? 0) + 1;
    }
    if ($action === "diminuer" && $pid > 0) {
        $_SESSION["panier"][$pid] = ($_SESSION["panier"][$pid] ?? 1) - 1;
        if ($_SESSION["panier"][$pid] <= 0) {
            unset($_SESSION["panier"][$pid]);
        }
    }
    if ($action === "supprimer" && $pid > 0) {
        unset($_SESSION["panier"][$pid]);
    }
    if ($action === "vider") {
        $_SESSION["panier"] = [];
    }
    header("Location: panier.php");
    exit();
}

$panier = isset($_SESSION["panier"]) ? $_SESSION["panier"] : [];
$produits = [];
$total = 0;

if (!empty($panier)) {
    $ids = implode(",", array_map("intval", array_keys($panier)));
    $result = $conn->query("SELECT * FROM produits WHERE id IN ($ids)");
    $produits = $result->fetch_all(MYSQLI_ASSOC);
    foreach ($produits as $p) {
        $total += (float) $p["prix"] * (int) ($panier[$p["id"]] ?? 1);
    }
}

$nb_panier = array_sum($panier);
$user_nom = "";
$uid = intval($_SESSION["user_id"]);
$res = $conn->query("SELECT nom FROM utilisateurs WHERE id=$uid LIMIT 1");
if ($res) {
    $u = $res->fetch_assoc();
    if ($u) {
        $user_nom = $u["nom"];
    }
}
$admin = isAdmin($conn);
?>
<!DOCTYPE html>
<html lang="<?= $GLOBALS['BOSHOP_LANG'] ?? 'fr' ?>"<?= boshop_lang_is_rtl() ? ' dir="rtl"' : '' ?>>
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Panier — BOShop</title>
  <link href="https://fonts.googleapis.com/css2?family=Syne:wght@400;600;700;800&family=Outfit:wght@300;400;500;600&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="css/style.css?v=9">
  <style>
    /* ===== PAGE PANIER ===== */
    .panier-page { max-width: 1100px; margin: 0 auto; padding: 60px 24px 100px; }
    .panier-grid { display: grid; grid-template-columns: 1fr 340px; gap: 40px; }
    @media(max-width:800px){ .panier-grid { grid-template-columns: 1fr; } }
    .panier-items { display: flex; flex-direction: column; gap: 16px; }
    .panier-item { background: var(--surface); border: 1px solid var(--border); border-radius: 16px; padding: 20px; display: flex; gap: 20px; align-items: center; }
    .panier-item-img { width: 80px; height: 80px; border-radius: 12px; object-fit: cover; background: var(--border); display: flex; align-items: center; justify-content: center; font-size: 28px; flex-shrink: 0; }
    .panier-item-info { flex: 1; }
    .panier-item-nom { font-family: 'Syne', sans-serif; font-weight: 700; font-size: 15px; color: var(--texte); margin-bottom: 4px; }
    .panier-item-prix { font-size: 14px; color: var(--texte2); }
    .panier-qty { display: flex; align-items: center; gap: 10px; }
    .qty-btn { width: 32px; height: 32px; border-radius: 8px; border: 1px solid var(--border2); background: var(--bg); color: var(--texte); font-size: 16px; cursor: pointer; display: flex; align-items: center; justify-content: center; transition: background .2s; }
    .qty-btn:hover { background: var(--accent); color: white; border-color: var(--accent); }
    .qty-val { font-weight: 700; font-size: 15px; min-width: 20px; text-align: center; }
    .panier-item-total { font-family: 'Syne', sans-serif; font-weight: 800; font-size: 16px; color: var(--accent); white-space: nowrap; }
    .del-btn { background: none; border: none; cursor: pointer; color: var(--rose); font-size: 18px; padding: 4px; opacity: 0.7; transition: opacity .2s; }
    .del-btn:hover { opacity: 1; }
    .panier-summary { background: var(--surface); border: 1px solid var(--border); border-radius: 20px; padding: 32px; position: sticky; top: 100px; height: fit-content; }
    .summary-title { font-family: 'Syne', sans-serif; font-weight: 800; font-size: 20px; margin-bottom: 24px; }
    .summary-row { display: flex; justify-content: space-between; font-size: 14px; color: var(--texte2); margin-bottom: 12px; }
    .summary-total { display: flex; justify-content: space-between; font-family: 'Syne', sans-serif; font-weight: 800; font-size: 20px; color: var(--texte); border-top: 1px solid var(--border); padding-top: 20px; margin-top: 8px; margin-bottom: 24px; }
    .btn-commander { width: 100%; padding: 16px; background: linear-gradient(135deg, var(--accent), var(--accent2)); color: white; border: none; border-radius: 12px; font-family: 'Syne', sans-serif; font-weight: 700; font-size: 16px; cursor: pointer; transition: opacity .2s; }
    .btn-commander:hover { opacity: 0.9; }
    .btn-vider { width: 100%; padding: 12px; background: transparent; color: var(--rose); border: 1px solid rgba(247,37,133,0.3); border-radius: 12px; font-weight: 600; font-size: 14px; cursor: pointer; margin-top: 10px; transition: background .2s; }
    .btn-vider:hover { background: rgba(247,37,133,0.07); }

    /* ===== MODAL DE PAIEMENT ===== */

    /* Overlay */
    .pm-overlay {
      position: fixed;
      inset: 0;
      background: rgba(0, 0, 0, 0.75);
      backdrop-filter: blur(6px);
      -webkit-backdrop-filter: blur(6px);
      z-index: 9000;
      display: flex;
      align-items: flex-end;
      justify-content: center;
      opacity: 0;
      pointer-events: none;
      transition: opacity 0.3s ease;
    }
    .pm-overlay.pm-open {
      opacity: 1;
      pointer-events: all;
    }
    @media(min-width: 640px) {
      .pm-overlay { align-items: center; }
    }

    /* Container */
    .pm-container {
      background: var(--bg2);
      border: 1px solid var(--border);
      border-radius: 24px 24px 0 0;
      width: 100%;
      max-width: 640px;
      max-height: 92vh;
      display: flex;
      flex-direction: column;
      transform: translateY(64px);
      opacity: 0;
      transition: transform 0.42s cubic-bezier(0.34, 1.38, 0.64, 1), opacity 0.3s ease;
      box-shadow: 0 -10px 60px rgba(0, 0, 0, 0.55);
      overflow: hidden;
    }
    @media(min-width: 640px) {
      .pm-container {
        border-radius: 24px;
        transform: translateY(28px) scale(0.96);
        box-shadow: 0 28px 90px rgba(0, 0, 0, 0.65);
      }
    }
    .pm-overlay.pm-open .pm-container {
      transform: translateY(0) scale(1);
      opacity: 1;
    }

    /* Header */
    .pm-header {
      display: flex;
      align-items: center;
      gap: 14px;
      padding: 18px 22px 16px;
      border-bottom: 1px solid var(--border);
      flex-shrink: 0;
      background: var(--bg2);
    }

    /* Step indicator */
    .pm-stepper {
      display: flex;
      align-items: center;
      gap: 6px;
      flex: 1;
      min-width: 0;
    }
    .pm-step-item {
      display: flex;
      align-items: center;
      gap: 6px;
    }
    .pm-step-num {
      width: 26px;
      height: 26px;
      border-radius: 50%;
      background: var(--bg3);
      border: 2px solid var(--border2);
      color: var(--texte2);
      font-size: 11px;
      font-weight: 700;
      font-family: 'Syne', sans-serif;
      display: flex;
      align-items: center;
      justify-content: center;
      flex-shrink: 0;
      transition: background 0.35s ease, border-color 0.35s ease, color 0.35s ease;
    }
    .pm-step-label {
      font-size: 11px;
      font-weight: 500;
      color: var(--texte2);
      white-space: nowrap;
      transition: color 0.35s ease, font-weight 0.2s ease;
    }
    .pm-step-connector {
      width: 20px;
      height: 2px;
      background: var(--border2);
      border-radius: 1px;
      flex-shrink: 0;
      transition: background 0.35s ease;
    }
    /* Active step */
    .pm-step-item.is-active .pm-step-num {
      background: var(--accent);
      border-color: var(--accent);
      color: #fff;
    }
    .pm-step-item.is-active .pm-step-label {
      color: var(--texte);
      font-weight: 700;
    }
    /* Done step */
    .pm-step-item.is-done .pm-step-num {
      background: var(--neon);
      border-color: var(--neon);
      color: #06060f;
    }
    .pm-step-item.is-done .pm-step-label {
      color: var(--neon);
    }
    @media(max-width: 380px) { .pm-step-label { display: none; } }

    /* Header total + close */
    .pm-header-total {
      font-family: 'Syne', sans-serif;
      font-weight: 800;
      font-size: 13px;
      color: var(--accent);
      white-space: nowrap;
      flex-shrink: 0;
    }
    .pm-close-btn {
      width: 34px;
      height: 34px;
      border-radius: 50%;
      background: var(--surface);
      border: 1px solid var(--border);
      color: var(--texte2);
      font-size: 15px;
      cursor: pointer;
      display: flex;
      align-items: center;
      justify-content: center;
      transition: background 0.2s, color 0.2s, border-color 0.2s;
      flex-shrink: 0;
      line-height: 1;
      padding: 0;
    }
    .pm-close-btn:hover {
      background: var(--rose);
      color: #fff;
      border-color: var(--rose);
    }

    /* Scrollable body */
    .pm-body {
      flex: 1;
      overflow-y: auto;
      scrollbar-width: thin;
      scrollbar-color: var(--border2) transparent;
    }
    .pm-body::-webkit-scrollbar { width: 5px; }
    .pm-body::-webkit-scrollbar-track { background: transparent; }
    .pm-body::-webkit-scrollbar-thumb { background: var(--border2); border-radius: 4px; }

    /* Step content panels */
    .pm-step-content {
      display: none;
      padding: 28px 24px 32px;
    }
    .pm-step-content.pm-active {
      display: block;
      animation: pmFadeIn 0.32s ease both;
    }
    @keyframes pmFadeIn {
      from { opacity: 0; transform: translateY(16px); }
      to   { opacity: 1; transform: translateY(0); }
    }
    @keyframes pmFadeOut {
      from { opacity: 1; transform: translateY(0); }
      to   { opacity: 0; transform: translateY(-12px); }
    }
    .pm-step-content h2 {
      font-family: 'Syne', sans-serif;
      font-weight: 800;
      font-size: 20px;
      color: var(--texte);
      margin: 0 0 22px;
    }

    /* ---- Step 1 : Payment method cards ---- */
    .pm-method-cards {
      display: grid;
      grid-template-columns: repeat(3, 1fr);
      gap: 12px;
    }
    @media(max-width: 480px) { .pm-method-cards { grid-template-columns: 1fr; } }

    .pm-method-card {
      background: var(--surface);
      border: 2px solid var(--border);
      border-radius: 16px;
      padding: 22px 12px 18px;
      cursor: pointer;
      text-align: center;
      transition: border-color 0.22s, background 0.22s, transform 0.22s, box-shadow 0.22s;
      user-select: none;
      outline: none;
    }
    .pm-method-card:hover {
      border-color: var(--accent);
      background: var(--surface2);
      transform: translateY(-4px);
      box-shadow: 0 8px 24px rgba(0,0,0,0.25);
    }
    .pm-method-card:active { transform: translateY(-1px); }
    .pm-method-card:focus-visible { border-color: var(--accent); box-shadow: 0 0 0 3px rgba(114,9,183,0.25); }
    .pm-method-icon  { font-size: 36px; margin-bottom: 10px; line-height: 1; }
    .pm-method-title {
      font-family: 'Syne', sans-serif;
      font-weight: 700;
      font-size: 13px;
      color: var(--texte);
      margin-bottom: 4px;
    }
    .pm-method-sub { font-size: 11px; color: var(--texte2); }

    /* ---- Step 2 : Forms ---- */
    .pm-form-section { animation: pmFadeIn 0.25s ease both; }

    .pm-field { margin-bottom: 14px; position: relative; }
    .pm-field label {
      display: block;
      font-size: 11px;
      font-weight: 700;
      letter-spacing: 0.06em;
      text-transform: uppercase;
      color: var(--texte2);
      margin-bottom: 6px;
    }
    .pm-field input {
      width: 100%;
      padding: 11px 14px;
      background: var(--bg);
      border: 1.5px solid var(--border);
      border-radius: 10px;
      color: var(--texte);
      font-size: 14px;
      font-family: 'Outfit', sans-serif;
      transition: border-color 0.2s, box-shadow 0.2s;
      box-sizing: border-box;
      outline: none;
      -webkit-appearance: none;
      appearance: none;
    }
    .pm-field input::placeholder { color: var(--texte2); opacity: 0.45; }
    .pm-field input:focus {
      border-color: var(--accent);
      box-shadow: 0 0 0 3px rgba(139, 92, 246, 0.18);
    }
    .pm-field input.pm-input-error {
      border-color: var(--rose) !important;
      box-shadow: 0 0 0 3px rgba(247, 37, 133, 0.15) !important;
    }
    .pm-field-error {
      display: block;
      font-size: 11px;
      color: var(--rose);
      margin-top: 5px;
      animation: pmFadeIn 0.2s ease;
    }
    .pm-row {
      display: grid;
      grid-template-columns: 1fr 1fr;
      gap: 12px;
    }
    @media(max-width: 440px) { .pm-row { grid-template-columns: 1fr; } }

    .pm-section-divider {
      font-family: 'Syne', sans-serif;
      font-weight: 700;
      font-size: 13px;
      color: var(--texte);
      margin: 22px 0 16px;
      padding-bottom: 10px;
      border-bottom: 1px solid var(--border);
      letter-spacing: 0.02em;
    }

    /* PayPal branding */
    .pm-paypal-banner {
      display: flex;
      align-items: center;
      justify-content: center;
      gap: 4px;
      background: #003087;
      border-radius: 12px;
      padding: 14px 20px;
      margin-bottom: 22px;
      font-size: 22px;
      font-family: 'Syne', sans-serif;
      font-weight: 800;
      color: #fff;
      letter-spacing: -0.5px;
    }
    .pm-paypal-banner span.pp-blue { color: #009cde; }

    .pm-btn-paypal-continue {
      width: 100%;
      padding: 13px;
      background: #0070ba;
      color: #fff;
      border: none;
      border-radius: 10px;
      font-family: 'Syne', sans-serif;
      font-weight: 700;
      font-size: 14px;
      cursor: pointer;
      margin-top: 4px;
      transition: opacity 0.2s, transform 0.15s;
    }
    .pm-btn-paypal-continue:hover { opacity: 0.88; transform: translateY(-1px); }
    .pm-btn-paypal-continue:active { transform: translateY(0); }

    /* Step 2 action bar */
    .pm-step2-actions {
      display: flex;
      gap: 10px;
      margin-top: 26px;
      padding-top: 20px;
      border-top: 1px solid var(--border);
    }
    .pm-btn-back {
      padding: 12px 18px;
      background: transparent;
      border: 1.5px solid var(--border2);
      border-radius: 10px;
      color: var(--texte2);
      font-size: 13px;
      font-weight: 600;
      font-family: 'Outfit', sans-serif;
      cursor: pointer;
      white-space: nowrap;
      transition: background 0.2s, color 0.2s, border-color 0.2s;
    }
    .pm-btn-back:hover { background: var(--surface); color: var(--texte); border-color: var(--border); }

    .pm-btn-confirm {
      flex: 1;
      padding: 13px;
      background: linear-gradient(135deg, var(--accent), var(--accent2));
      color: #fff;
      border: none;
      border-radius: 10px;
      font-family: 'Syne', sans-serif;
      font-weight: 700;
      font-size: 14px;
      cursor: pointer;
      transition: opacity 0.2s, transform 0.15s;
    }
    .pm-btn-confirm:hover { opacity: 0.88; transform: translateY(-1px); }
    .pm-btn-confirm:active { transform: translateY(0); }

    /* ---- Step 3 : Confirmation ---- */
    .pm-confirmation {
      text-align: center;
      padding: 16px 12px 12px;
    }
    .pm-checkmark-wrap {
      width: 90px;
      height: 90px;
      margin: 0 auto 24px;
    }
    .pm-checkmark {
      width: 90px;
      height: 90px;
      display: block;
    }
    .pm-checkmark-circle {
      stroke: var(--neon);
      stroke-width: 2;
      stroke-dasharray: 166;
      stroke-dashoffset: 166;
      fill: none;
      animation: pmStroke 0.65s cubic-bezier(0.65, 0, 0.45, 1) 0.15s both;
    }
    .pm-checkmark-path {
      stroke: var(--neon);
      stroke-width: 3;
      stroke-linecap: round;
      stroke-linejoin: round;
      stroke-dasharray: 48;
      stroke-dashoffset: 48;
      fill: none;
      animation: pmStroke 0.32s cubic-bezier(0.65, 0, 0.45, 1) 0.78s both;
    }
    @keyframes pmStroke {
      to { stroke-dashoffset: 0; }
    }
    .pm-confirmation h2 {
      font-family: 'Syne', sans-serif;
      font-weight: 800;
      font-size: 26px;
      color: var(--texte);
      margin: 0 0 12px;
    }
    .pm-confirmation p {
      font-size: 14px;
      color: var(--texte2);
      line-height: 1.7;
      margin: 0 auto 32px;
      max-width: 360px;
    }
    .pm-btn-boutique {
      display: inline-block;
      padding: 14px 36px;
      background: linear-gradient(135deg, var(--accent), var(--accent2));
      color: #fff;
      border-radius: 12px;
      font-family: 'Syne', sans-serif;
      font-weight: 700;
      font-size: 15px;
      text-decoration: none;
      transition: opacity 0.2s, transform 0.15s;
    }
    .pm-btn-boutique:hover { opacity: 0.88; transform: translateY(-2px); }
    .pm-btn-boutique:active { transform: translateY(0); }

    /* Shake error animation */
    @keyframes pmShake {
      0%, 100% { transform: translateX(0); }
      15%, 45%, 75% { transform: translateX(-7px); }
      30%, 60%, 90% { transform: translateX(7px); }
    }
    .pm-shake { animation: pmShake 0.5s ease; }
  </style>
</head>
<body data-csrf="<?= htmlspecialchars(csrf_token(), ENT_QUOTES, "UTF-8") ?>">
<header class="navbar">
  <div class="navbar-inner">
    <?php require __DIR__ . "/partials/logo.php"; ?>
    <!-- Barre de recherche centrale -->
    <form class="nav-search" role="search" action="index.php" method="GET">
      <input type="text" class="nav-search-input" name="q" placeholder="<?= htmlspecialchars(__('nav.search_placeholder'), ENT_QUOTES, 'UTF-8') ?>" autocomplete="off">
      <button class="nav-search-btn" type="submit" aria-label="Rechercher">
        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.35-4.35"/></svg>
      </button>
    </form>

    <div class="nav-actions">
      <div class="nav-account">
        <span class="nav-hello"><?= __('nav.hello') ?> <?= htmlspecialchars($user_nom, ENT_QUOTES, 'UTF-8') ?></span>
        <span class="nav-account-name"><?= __('nav.my_account') ?><?php if ($admin): ?> <a href="admin.php" style="color:var(--neon);font-size:11px;font-weight:700;text-decoration:none;"><?= __('nav.admin_link') ?></a><?php endif; ?></span>
      </div>
      <a href="deconnexion.php" class="btn-outline" style="font-size:12px;padding:6px 14px;"><?= __('nav.logout') ?></a>
      <button type="button" class="cart-btn" id="favDrawerOpen" title="<?= htmlspecialchars(__('nav.favorites_title'), ENT_QUOTES, 'UTF-8') ?>" aria-label="<?= htmlspecialchars(__('nav.favorites_title'), ENT_QUOTES, 'UTF-8') ?>">
        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"/></svg>
        <span class="cart-badge" id="favNavBadge"<?= $favCountNav
            ? ""
            : ' style="display:none;"' ?>><?= $favCountNav ?></span>
      </button>
      <a href="panier.php" class="cart-btn nav-cart">
        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="9" cy="21" r="1"/><circle cx="20" cy="21" r="1"/><path d="M1 1h4l2.68 13.39a2 2 0 0 0 2 1.61h9.72a2 2 0 0 0 2-1.61L23 6H6"/></svg>
        <?php if (
            $nb_panier > 0
        ): ?><span class="cart-badge"><?= $nb_panier ?></span><?php endif; ?>
        <span class="nav-cart-label"><?= __('nav.cart') ?></span>
      </a>
    </div>
  </div>
</header>

<div class="panier-page">
  <p class="section-eyebrow"><?= __('cart.eyebrow') ?></p>
  <h1 class="section-title" style="margin-bottom:8px;"><?= __('cart.title') ?></h1>
  <p class="section-sub" style="margin-bottom:48px;"><?= sprintf($nb_panier <= 1 ? __('cart.articles') : __('cart.articles_pl'), $nb_panier) ?></p>

  <?php if (empty($produits)): ?>
    <div class="empty-state">
      <div class="empty-icon">🛒</div>
      <h3><?= __('cart.empty_title') ?></h3>
      <p><?= __('cart.empty_sub') ?></p>
      <a href="index.php" class="btn-primary" style="padding:14px 32px;border-radius:12px;font-size:15px;display:inline-block;margin-top:8px;"><?= __('cart.discover_btn') ?></a>
    </div>
  <?php else: ?>
    <div class="panier-grid">
      <div class="panier-items">
        <?php foreach ($produits as $p):

            $qte = $panier[$p["id"]] ?? 1;
            $sous_total = (float) $p["prix"] * $qte;
            ?>
        <div class="panier-item">
          <?php if (!empty($p["photo"]) && file_exists($p["photo"])): ?>
            <img src="<?= htmlspecialchars(
                $p["photo"],
            ) ?>" class="panier-item-img" alt="">
          <?php else: ?><div class="panier-item-img">🛍️</div><?php endif; ?>
          <div class="panier-item-info">
            <div class="panier-item-nom"><?= htmlspecialchars(
                $p["nom"],
            ) ?></div>
            <div class="panier-item-prix"><?= number_format(
                (float) $p["prix"],
                2,
                ",",
                " ",
            ) ?> <?= __('cart.mad_unit') ?></div>
            <div class="panier-qty" style="margin-top:10px;">
              <form method="POST" style="display:contents;">
                <?php csrf_field(); ?>
                <input type="hidden" name="produit_id" value="<?= $p["id"] ?>">
                <input type="hidden" name="action" value="diminuer">
                <button class="qty-btn" type="submit">−</button>
              </form>
              <span class="qty-val"><?= $qte ?></span>
              <form method="POST" style="display:contents;">
                <?php csrf_field(); ?>
                <input type="hidden" name="produit_id" value="<?= $p["id"] ?>">
                <input type="hidden" name="action" value="augmenter">
                <button class="qty-btn" type="submit">+</button>
              </form>
            </div>
          </div>
          <div style="display:flex;flex-direction:column;align-items:flex-end;gap:12px;">
            <span class="panier-item-total"><?= number_format(
                (float) $sous_total,
                2,
                ",",
                " ",
            ) ?> MAD</span>
            <form method="POST">
              <?php csrf_field(); ?>
              <input type="hidden" name="produit_id" value="<?= $p["id"] ?>">
              <input type="hidden" name="action" value="supprimer">
              <button class="del-btn" type="submit" title="<?= htmlspecialchars(__('cart.delete_title'), ENT_QUOTES, 'UTF-8') ?>">🗑️</button>
            </form>
          </div>
        </div>
        <?php
        endforeach; ?>
      </div>

      <div class="panier-summary">
        <div class="summary-title"><?= __('cart.summary_title') ?></div>
        <div class="summary-row"><span><?= sprintf(__('cart.subtotal'), $nb_panier) ?></span><span><?= number_format(
     (float) $total,
     2,
     ",",
     " ",
 ) ?> MAD</span></div>
        <div class="summary-row"><span><?= __('cart.shipping') ?></span><span style="color:var(--neon);"><?= __('cart.free') ?></span></div>
        <div class="summary-total"><span><?= __('cart.total') ?></span><span><?= number_format(
            (float) $total,
            2,
            ",",
            " ",
        ) ?> MAD</span></div>
        <button class="btn-commander" id="btnCommander" type="button"><?= __('cart.order_btn') ?></button>
        <form method="POST">
          <?php csrf_field(); ?>
          <input type="hidden" name="action" value="vider">
          <button class="btn-vider" type="submit"><?= __('cart.clear_btn') ?></button>
        </form>
      </div>
    </div>
  <?php endif; ?>
</div>

<footer class="footer">
  <div class="container">
    <div class="footer-bottom">
      <p class="footer-copy">&copy; <?= date(
          "Y",
      ) ?> BOShop &mdash; Tous droits réservés.</p>
    </div>
  </div>
</footer>

<script>
function toggleFavori(id, btn) {
  const fd = new FormData();
  fd.append('_csrf', document.body.dataset.csrf || '');
  fd.append('id', String(id));
  return fetch('favoris_toggle.php', { method: 'POST', body: fd })
    .then(function (r) { return r.json(); })
    .then(function (data) {
      if (data.action === 'error') return data;
      const active = data.action === 'added';
      document.querySelectorAll('.fav-btn[data-product-id="' + id + '"]').forEach(function (b) {
        const svg = b.querySelector('svg');
        if (active) { b.classList.add('active'); if (svg) svg.setAttribute('fill', 'currentColor'); }
        else { b.classList.remove('active'); if (svg) svg.setAttribute('fill', 'none'); }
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
</script>

<!-- ===================================================
     MODAL DE PAIEMENT EN 3 ÉTAPES
     =================================================== -->
<div id="pmOverlay" class="pm-overlay" role="dialog" aria-modal="true" aria-labelledby="pmModalTitle">
  <div id="pmContainer" class="pm-container">

    <!-- ── Header fixe ── -->
    <div class="pm-header">
      <div class="pm-stepper">
        <div class="pm-step-item is-active" id="pmStepItem1">
          <div class="pm-step-num">1</div>
          <span class="pm-step-label"><?= __('pay.step_payment') ?></span>
        </div>
        <div class="pm-step-connector" id="pmConn1"></div>
        <div class="pm-step-item" id="pmStepItem2">
          <div class="pm-step-num">2</div>
          <span class="pm-step-label"><?= __('pay.step_details') ?></span>
        </div>
        <div class="pm-step-connector" id="pmConn2"></div>
        <div class="pm-step-item" id="pmStepItem3">
          <div class="pm-step-num">3</div>
          <span class="pm-step-label"><?= __('pay.step_confirm') ?></span>
        </div>
      </div>
      <div class="pm-header-total"><?= number_format(
          (float) $total,
          2,
          ",",
          " ",
      ) ?> MAD</div>
      <button class="pm-close-btn" id="pmClose" type="button" aria-label="Fermer">&#x2715;</button>
    </div>

    <!-- ── Corps scrollable ── -->
    <div class="pm-body" id="pmBody">

      <!-- ══ ÉTAPE 1 — Choix de la méthode ══ -->
      <div class="pm-step-content pm-active" id="pmContent1">
        <h2 id="pmModalTitle"><?= __('pay.method_title') ?></h2>
        <div class="pm-method-cards">

          <div class="pm-method-card" data-method="card" role="button" tabindex="0" aria-label="Carte bancaire">
            <div class="pm-method-icon">💳</div>
            <div class="pm-method-title"><?= __('pay.card_title') ?></div>
            <div class="pm-method-sub"><?= __('pay.card_sub') ?></div>
          </div>

          <div class="pm-method-card" data-method="paypal" role="button" tabindex="0" aria-label="PayPal">
            <div class="pm-method-icon">🅿️</div>
            <div class="pm-method-title">PayPal</div>
            <div class="pm-method-sub"><?= __('pay.paypal_sub') ?></div>
          </div>

          <div class="pm-method-card" data-method="cod" role="button" tabindex="0" aria-label="Paiement à la livraison">
            <div class="pm-method-icon">📦</div>
            <div class="pm-method-title"><?= __('pay.cod_title') ?></div>
            <div class="pm-method-sub"><?= __('pay.cod_sub') ?></div>
          </div>

        </div>
      </div>

      <!-- ══ ÉTAPE 2 — Formulaires ══ -->
      <div class="pm-step-content" id="pmContent2">

        <!-- Formulaire Carte bancaire -->
        <div id="pmFormCard" class="pm-form-section">
          <h2><?= __('pay.form_card_h') ?></h2>

          <div class="pm-field">
            <label for="pmCardName"><?= __('pay.card_holder') ?></label>
            <input type="text" id="pmCardName" autocomplete="cc-name" placeholder="<?= htmlspecialchars(__('pay.card_holder_ph'), ENT_QUOTES, 'UTF-8') ?>">
          </div>

          <div class="pm-field">
            <label for="pmCardNumber"><?= __('pay.card_number') ?></label>
            <input type="text" id="pmCardNumber" autocomplete="cc-number" placeholder="xxxx xxxx xxxx xxxx" inputmode="numeric" maxlength="19">
          </div>

          <div class="pm-row">
            <div class="pm-field">
              <label for="pmCardExpiry"><?= __('pay.expiry') ?></label>
              <input type="text" id="pmCardExpiry" autocomplete="cc-exp" placeholder="MM/AA" inputmode="numeric" maxlength="5">
            </div>
            <div class="pm-field">
              <label for="pmCardCvv"><?= __('pay.cvv') ?></label>
              <input type="password" id="pmCardCvv" autocomplete="cc-csc" placeholder="•••" inputmode="numeric" maxlength="4">
            </div>
          </div>

          <div class="pm-section-divider"><?= __('pay.addr_section') ?></div>

          <div class="pm-row">
            <div class="pm-field">
              <label for="pmCardFirstName"><?= __('pay.firstname') ?></label>
              <input type="text" id="pmCardFirstName" autocomplete="given-name" placeholder="<?= htmlspecialchars(__('pay.firstname_ph'), ENT_QUOTES, 'UTF-8') ?>">
            </div>
            <div class="pm-field">
              <label for="pmCardLastName"><?= __('pay.lastname') ?></label>
              <input type="text" id="pmCardLastName" autocomplete="family-name" placeholder="<?= htmlspecialchars(__('pay.lastname_ph'), ENT_QUOTES, 'UTF-8') ?>">
            </div>
          </div>

          <div class="pm-field">
            <label for="pmCardAddress"><?= __('pay.address') ?></label>
            <input type="text" id="pmCardAddress" autocomplete="street-address" placeholder="<?= htmlspecialchars(__('pay.address_ph'), ENT_QUOTES, 'UTF-8') ?>">
          </div>

          <div class="pm-row">
            <div class="pm-field">
              <label for="pmCardZip"><?= __('pay.zip') ?></label>
              <input type="text" id="pmCardZip" autocomplete="postal-code" placeholder="<?= htmlspecialchars(__('pay.zip_ph'), ENT_QUOTES, 'UTF-8') ?>" inputmode="numeric">
            </div>
            <div class="pm-field">
              <label for="pmCardCity"><?= __('pay.city') ?></label>
              <input type="text" id="pmCardCity" autocomplete="address-level2" placeholder="<?= htmlspecialchars(__('pay.city_ph'), ENT_QUOTES, 'UTF-8') ?>">
            </div>
          </div>

          <div class="pm-field">
            <label for="pmCardCountry"><?= __('pay.country') ?></label>
            <input type="text" id="pmCardCountry" autocomplete="country-name" placeholder="<?= htmlspecialchars(__('pay.country_ph'), ENT_QUOTES, 'UTF-8') ?>">
          </div>
        </div>
        <!-- /FormCard -->

        <!-- Formulaire PayPal -->
        <div id="pmFormPaypal" class="pm-form-section" style="display:none">
          <h2><?= __('pay.paypal_form_h') ?></h2>

          <div class="pm-paypal-banner">
            <span>Pay</span><span class="pp-blue">Pal</span>
          </div>

          <div class="pm-field">
            <label for="pmPaypalEmail"><?= __('pay.paypal_email_l') ?></label>
            <input type="email" id="pmPaypalEmail" autocomplete="email" placeholder="<?= htmlspecialchars(__('pay.paypal_email_ph'), ENT_QUOTES, 'UTF-8') ?>">
          </div>

          <button class="pm-btn-paypal-continue" id="pmBtnPaypalContinue" type="button">
            <?= htmlspecialchars(__('pay.paypal_continue'), ENT_QUOTES, 'UTF-8') ?>
          </button>
        </div>
        <!-- /FormPaypal -->

        <!-- Formulaire Paiement à la livraison -->
        <div id="pmFormCod" class="pm-form-section" style="display:none">
          <h2><?= __('pay.cod_form_h') ?></h2>

          <div class="pm-row">
            <div class="pm-field">
              <label for="pmCodFirstName"><?= __('pay.firstname') ?></label>
              <input type="text" id="pmCodFirstName" autocomplete="given-name" placeholder="<?= htmlspecialchars(__('pay.firstname_ph'), ENT_QUOTES, 'UTF-8') ?>">
            </div>
            <div class="pm-field">
              <label for="pmCodLastName"><?= __('pay.lastname') ?></label>
              <input type="text" id="pmCodLastName" autocomplete="family-name" placeholder="<?= htmlspecialchars(__('pay.lastname_ph'), ENT_QUOTES, 'UTF-8') ?>">
            </div>
          </div>

          <div class="pm-field">
            <label for="pmCodAddress"><?= __('pay.address') ?></label>
            <input type="text" id="pmCodAddress" autocomplete="street-address" placeholder="<?= htmlspecialchars(__('pay.address_ph'), ENT_QUOTES, 'UTF-8') ?>">
          </div>

          <div class="pm-row">
            <div class="pm-field">
              <label for="pmCodZip"><?= __('pay.zip') ?></label>
              <input type="text" id="pmCodZip" autocomplete="postal-code" placeholder="<?= htmlspecialchars(__('pay.zip_ph'), ENT_QUOTES, 'UTF-8') ?>" inputmode="numeric">
            </div>
            <div class="pm-field">
              <label for="pmCodCity"><?= __('pay.city') ?></label>
              <input type="text" id="pmCodCity" autocomplete="address-level2" placeholder="<?= htmlspecialchars(__('pay.city_ph'), ENT_QUOTES, 'UTF-8') ?>">
            </div>
          </div>

          <div class="pm-field">
            <label for="pmCodCountry"><?= __('pay.country') ?></label>
            <input type="text" id="pmCodCountry" autocomplete="country-name" placeholder="<?= htmlspecialchars(__('pay.country_ph'), ENT_QUOTES, 'UTF-8') ?>">
          </div>
        </div>
        <!-- /FormCod -->

        <!-- Barre d'actions -->
        <div class="pm-step2-actions">
          <button class="pm-btn-back" id="pmBtnBack" type="button"><?= htmlspecialchars(__('pay.back_btn'), ENT_QUOTES, 'UTF-8') ?></button>
          <button class="pm-btn-confirm" id="pmBtnConfirm" type="button"><?= __('pay.confirm_btn') ?></button>
        </div>

      </div>
      <!-- /pmContent2 -->

      <!-- ══ ÉTAPE 3 — Confirmation ══ -->
      <div class="pm-step-content" id="pmContent3">
        <div class="pm-confirmation">

          <div class="pm-checkmark-wrap">
            <svg class="pm-checkmark" viewBox="0 0 52 52" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
              <circle class="pm-checkmark-circle" cx="26" cy="26" r="25"/>
              <path class="pm-checkmark-path" d="M14.1 27.2l7.1 7.2 16.7-16.8"/>
            </svg>
          </div>

          <h2><?= htmlspecialchars(__('pay.success_title'), ENT_QUOTES, 'UTF-8') ?></h2>
          <p><?= nl2br(htmlspecialchars(__('pay.success_sub'), ENT_QUOTES, 'UTF-8')) ?></p>
          <a href="index.php" class="pm-btn-boutique"><?= htmlspecialchars(__('pay.back_shop'), ENT_QUOTES, 'UTF-8') ?></a>

        </div>
      </div>
      <!-- /pmContent3 -->

    </div><!-- /pm-body -->
  </div><!-- /pm-container -->
</div><!-- /pm-overlay -->

<script>
var BOSHOP_I18N = {
  errRequired: "<?= addslashes(__('pay.err_required')) ?>",
  errCard:     "<?= addslashes(__('pay.err_card')) ?>",
  errExpiry:   "<?= addslashes(__('pay.err_expiry')) ?>",
  errCvv:      "<?= addslashes(__('pay.err_cvv')) ?>",
  errEmail:    "<?= addslashes(__('pay.err_email')) ?>"
};
</script><script>
(function () {
  'use strict';

  /* ── Références DOM ── */
  var overlay    = document.getElementById('pmOverlay');
  var pmBody     = document.getElementById('pmBody');
  var btnOpen    = document.getElementById('btnCommander');
  var btnClose   = document.getElementById('pmClose');

  var stepItems  = [
    document.getElementById('pmStepItem1'),
    document.getElementById('pmStepItem2'),
    document.getElementById('pmStepItem3')
  ];
  var stepConns  = [
    document.getElementById('pmConn1'),
    document.getElementById('pmConn2')
  ];
  var stepPanels = [
    document.getElementById('pmContent1'),
    document.getElementById('pmContent2'),
    document.getElementById('pmContent3')
  ];

  var formCard   = document.getElementById('pmFormCard');
  var formPaypal = document.getElementById('pmFormPaypal');
  var formCod    = document.getElementById('pmFormCod');
  var btnBack    = document.getElementById('pmBtnBack');
  var btnConfirm = document.getElementById('pmBtnConfirm');
  var btnPaypal  = document.getElementById('pmBtnPaypalContinue');

  var currentStep   = 1;
  var currentMethod = null;
  var transitioning = false;

  /* ── Ouvrir / fermer ── */
  if (btnOpen) {
    btnOpen.addEventListener('click', openModal);
  }

  function openModal() {
    currentStep   = 1;
    currentMethod = null;
    clearAllErrors();
    // Affiche directement l'étape 1 sans animation
    stepPanels.forEach(function (p) { p.classList.remove('pm-active'); p.style.animation = ''; });
    stepPanels[0].classList.add('pm-active');
    updateIndicators(1);
    updateCloseBtn(1);
    overlay.classList.add('pm-open');
    document.body.style.overflow = 'hidden';
  }

  function closeModal() {
    overlay.classList.remove('pm-open');
    document.body.style.overflow = '';
  }

  if (btnClose) { btnClose.addEventListener('click', closeModal); }

  overlay.addEventListener('click', function (e) {
    if (e.target === overlay && currentStep < 3) closeModal();
  });

  document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape' && overlay.classList.contains('pm-open') && currentStep < 3) closeModal();
  });

  /* ── Navigation entre étapes (avec animation) ── */
  function goToStep(next) {
    if (next === currentStep || transitioning) return;
    transitioning = true;

    var oldPanel = stepPanels[currentStep - 1];
    var newPanel = stepPanels[next - 1];

    // Fade-out du panneau actuel
    oldPanel.style.animation = 'pmFadeOut 0.18s ease both';

    setTimeout(function () {
      oldPanel.classList.remove('pm-active');
      oldPanel.style.animation = '';

      // Scroll en haut
      if (pmBody) pmBody.scrollTop = 0;

      // Fade-in du nouveau panneau
      newPanel.classList.add('pm-active');

      updateIndicators(next);
      updateCloseBtn(next);
      currentStep   = next;
      transitioning = false;
    }, 175);
  }

  /* ── Mise à jour des indicateurs d'étapes ── */
  function updateIndicators(step) {
    stepItems.forEach(function (item, i) {
      item.classList.remove('is-active', 'is-done');
      if (i + 1 === step)      item.classList.add('is-active');
      else if (i + 1 < step)   item.classList.add('is-done');
    });
    // Connecteurs
    stepConns.forEach(function (conn, i) {
      if (i + 1 < step) conn.style.background = 'var(--neon)';
      else conn.style.background = '';
    });
  }

  function updateCloseBtn(step) {
    if (btnClose) btnClose.style.display = (step === 3) ? 'none' : '';
  }

  /* ── Sélection de la méthode de paiement (étape 1) ── */
  document.querySelectorAll('.pm-method-card').forEach(function (card) {
    card.addEventListener('click', function () {
      selectMethod(this.dataset.method);
    });
    card.addEventListener('keydown', function (e) {
      if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); this.click(); }
    });
  });

  function selectMethod(method) {
    currentMethod = method;
    clearAllErrors();

    formCard.style.display   = (method === 'card')   ? '' : 'none';
    formPaypal.style.display = (method === 'paypal') ? '' : 'none';
    formCod.style.display    = (method === 'cod')    ? '' : 'none';

    // Bouton confirmer masqué pour PayPal (qui a son propre bouton)
    if (btnConfirm) btnConfirm.style.display = (method === 'paypal') ? 'none' : '';

    goToStep(2);
  }

  /* ── Bouton Retour ── */
  if (btnBack) {
    btnBack.addEventListener('click', function () {
      clearAllErrors();
      goToStep(1);
    });
  }

  /* ── Bouton PayPal → étape 3 directement ── */
  if (btnPaypal) {
    btnPaypal.addEventListener('click', function () {
      clearAllErrors();
      var emailEl = document.getElementById('pmPaypalEmail');
      if (!emailEl.value.trim() || !isValidEmail(emailEl.value.trim())) {
        showFieldError(emailEl, BOSHOP_I18N.errEmail);
        shakeForm(formPaypal);
        emailEl.focus();
        return;
      }
      goToStep(3);
    });
  }

  /* ── Bouton Confirmer la commande ── */
  if (btnConfirm) {
    btnConfirm.addEventListener('click', function () {
      clearAllErrors();
      if (validateStep2()) goToStep(3);
    });
  }

  /* ── Validation étape 2 ── */
  function validateStep2() {
    var valid        = true;
    var firstInvalid = null;

    function require(id, msg) {
      var el = document.getElementById(id);
      if (!el) return;
      if (!el.value.trim()) {
        showFieldError(el, msg || BOSHOP_I18N.errRequired);
        if (!firstInvalid) firstInvalid = el;
        valid = false;
      }
    }

    if (currentMethod === 'card') {
      require('pmCardName');
      require('pmCardNumber');
      require('pmCardExpiry');
      require('pmCardCvv');
      require('pmCardFirstName');
      require('pmCardLastName');
      require('pmCardAddress');
      require('pmCardZip');
      require('pmCardCity');
      require('pmCardCountry');

      // Numéro de carte : 16 chiffres
      var numEl = document.getElementById('pmCardNumber');
      if (numEl && numEl.value.replace(/\s/g, '').length < 16) {
        showFieldError(numEl, BOSHOP_I18N.errCard);
        if (!firstInvalid) firstInvalid = numEl;
        valid = false;
      }
      // Format date MM/AA
      var expEl = document.getElementById('pmCardExpiry');
      if (expEl && expEl.value.trim() && !/^\d{2}\/\d{2}$/.test(expEl.value.trim())) {
        showFieldError(expEl, BOSHOP_I18N.errExpiry);
        if (!firstInvalid) firstInvalid = expEl;
        valid = false;
      }

      if (!valid) shakeForm(formCard);

    } else if (currentMethod === 'cod') {
      require('pmCodFirstName');
      require('pmCodLastName');
      require('pmCodAddress');
      require('pmCodZip');
      require('pmCodCity');
      require('pmCodCountry');

      if (!valid) shakeForm(formCod);
    }

    if (!valid && firstInvalid) firstInvalid.focus();
    return valid;
  }

  /* ── Helpers erreurs ── */
  function showFieldError(el, msg) {
    el.classList.add('pm-input-error');
    var existing = el.parentNode.querySelector('.pm-field-error');
    if (existing) { existing.textContent = msg; return; }
    var span = document.createElement('span');
    span.className   = 'pm-field-error';
    span.textContent = msg;
    el.parentNode.appendChild(span);
  }

  function clearAllErrors() {
    overlay.querySelectorAll('.pm-input-error').forEach(function (el) { el.classList.remove('pm-input-error'); });
    overlay.querySelectorAll('.pm-field-error').forEach(function (el) { el.remove(); });
  }

  function shakeForm(formEl) {
    if (!formEl) return;
    formEl.classList.remove('pm-shake');
    void formEl.offsetWidth; // reflow pour relancer l'animation
    formEl.classList.add('pm-shake');
    setTimeout(function () { formEl.classList.remove('pm-shake'); }, 520);
  }

  function isValidEmail(str) {
    return /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(str);
  }

  /* ── Formatage automatique : numéro de carte ── */
  var cardNumInput = document.getElementById('pmCardNumber');
  if (cardNumInput) {
    cardNumInput.addEventListener('input', function () {
      var pos     = this.selectionStart;
      var raw     = this.value.replace(/\D/g, '').substring(0, 16);
      var groups  = raw.match(/.{1,4}/g);
      var formatted = groups ? groups.join(' ') : '';
      var diff    = formatted.length - this.value.length;
      this.value  = formatted;
      // Ajustement curseur
      var newPos = pos + diff;
      if (newPos < 0) newPos = 0;
      if (newPos > formatted.length) newPos = formatted.length;
      this.setSelectionRange(newPos, newPos);
    });
  }

  /* ── Formatage automatique : date d'expiration ── */
  var cardExpInput = document.getElementById('pmCardExpiry');
  if (cardExpInput) {
    cardExpInput.addEventListener('input', function (e) {
      var digits = this.value.replace(/\D/g, '').substring(0, 4);
      if (digits.length > 2) {
        this.value = digits.substring(0, 2) + '/' + digits.substring(2);
      } else {
        this.value = digits;
      }
    });
    // Empêche la suppression du slash de bloquer l'UX
    cardExpInput.addEventListener('keydown', function (e) {
      if (e.key === 'Backspace' && this.value.endsWith('/')) {
        e.preventDefault();
        this.value = this.value.slice(0, -1);
      }
    });
  }

})();
</script>

<?php require __DIR__ . "/partials/favoris_drawer.php"; ?>
</body>
</html>

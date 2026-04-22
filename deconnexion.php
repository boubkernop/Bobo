<?php
declare(strict_types=1);

require_once __DIR__ . '/config/session.php';
require_once __DIR__ . '/config/csrf.php';

if (isset($_GET['confirm']) && $_GET['confirm'] === '1') {
    if (!csrf_verify_get()) {
        header('Location: deconnexion.php');
        exit;
    }
    session_destroy();
    header('Location: index.php');
    exit;
}

if (!isset($_SESSION['user_id'])) {
    header('Location: index.php');
    exit;
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Déconnexion — BOShop</title>
  <link href="https://fonts.googleapis.com/css2?family=Syne:wght@700;800&family=Outfit:wght@400;500&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="css/style.css?v=9">
</head>
<body>
<div class="auth-page">
  <div class="auth-card" style="max-width:420px;">
    <?php $variant = 'auth'; require __DIR__ . '/partials/logo.php'; ?>
    <h1 class="auth-title" style="text-align:center;">Se déconnecter ?</h1>
    <p class="auth-sub" style="text-align:center;">Vous devrez vous reconnecter pour accéder à votre compte.</p>
    <div style="display:flex;flex-direction:column;gap:12px;margin-top:24px;">
      <a href="deconnexion.php?confirm=1&amp;csrf=<?= urlencode(csrf_token()) ?>" class="btn-auth" style="text-align:center;text-decoration:none;">Oui, me déconnecter</a>
      <a href="index.php" class="btn-outline" style="text-align:center;text-decoration:none;padding:12px 20px;border-radius:12px;">Non, rester connecté</a>
    </div>
  </div>
</div>
</body>
</html>

<?php
declare(strict_types=1);

require_once 'config/connexion.php';

if (isset($_SESSION['user_id'])) {
    header('Location: index.php');
    exit;
}

if (!isset($_SESSION['reset_mdp_email'])) {
    header('Location: mot_de_passe_oublie.php');
    exit;
}

$email = $_SESSION['reset_mdp_email'];
$erreur = '';
$infoMail = '';

if (!empty($_SESSION['reset_mdp_mail_failed'])) {
    if (!empty($_SESSION['reset_mdp_dev_code']) && is_string($_SESSION['reset_mdp_dev_code'])) {
        $dev = preg_replace('/\D/', '', $_SESSION['reset_mdp_dev_code']);
        if (strlen($dev) === 6) {
            $infoMail = 'L\'envoi par email a échoué (vérifiez MailHog + php.ini SMTP port 1025). En local, voici votre code : <strong style="letter-spacing:4px;font-family:monospace;">' . htmlspecialchars($dev) . '</strong>';
        }
        unset($_SESSION['reset_mdp_dev_code']);
    } else {
        $infoMail = 'L\'envoi par email a peut-être échoué. Vérifiez que MailHog tourne et que PHP envoie sur 127.0.0.1:1025, puis redemandez un code.';
    }
    unset($_SESSION['reset_mdp_mail_failed']);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_verify_post()) {
        $erreur = 'Session expirée ou formulaire invalide. Rechargez la page.';
    } else {
    $code = preg_replace('/\D/', '', trim($_POST['code'] ?? ''));
    $mdp = $_POST['mdp'] ?? '';
    $mdp2 = $_POST['mdp2'] ?? '';

    if (strlen($code) !== 6) {
        $erreur = 'Le code doit contenir 6 chiffres.';
    } elseif (strlen($mdp) < 6) {
        $erreur = 'Le mot de passe doit contenir au moins 6 caractères.';
    } elseif ($mdp !== $mdp2) {
        $erreur = 'Les mots de passe ne correspondent pas.';
    } else {
        $stmt = $conn->prepare('SELECT id, password_reset_code, password_reset_expiry FROM utilisateurs WHERE email=? LIMIT 1');
        if (!$stmt) {
            $erreur = 'Erreur base de donnees. Ajoutez les colonnes password_reset_code et password_reset_expiry (voir shop/config/shop_updated.sql).';
        } else {
            $stmt->bind_param('s', $email);
            $stmt->execute();
            $user = $stmt->get_result()->fetch_assoc();

            $dbCodeRaw = $user['password_reset_code'] ?? null;
            $dbExpRaw = $user['password_reset_expiry'] ?? null;
            $dbCode = preg_replace('/\D/', '', (string) $dbCodeRaw);

            if (!$user || $dbCode === '' || $dbExpRaw === null || $dbExpRaw === '') {
                $erreur = 'Code invalide ou demande expirée. <a href="mot_de_passe_oublie.php" style="color:var(--accent);">Redemander un code</a>';
            } elseif (strtotime((string) $dbExpRaw) < time()) {
                $erreur = 'Ce code a expiré. <a href="mot_de_passe_oublie.php" style="color:var(--accent);">Demander un nouveau code</a>';
            } elseif ($code !== $dbCode) {
                $erreur = 'Code incorrect.';
            } else {
                $hash = password_hash($mdp, PASSWORD_DEFAULT);
                $id = (int) $user['id'];
                $up = $conn->prepare('UPDATE utilisateurs SET mot_de_passe=?, password_reset_code=NULL, password_reset_expiry=NULL WHERE id=?');
                if (!$up) {
                    $erreur = 'Erreur lors de la mise à jour.';
                } else {
                    $up->bind_param('si', $hash, $id);
                    if ($up->execute()) {
                        unset($_SESSION['reset_mdp_email']);
                        header('Location: connexion.php?reinit=1');
                        exit;
                    }
                    if ($conn->errno === 1054) {
                        $erreur = 'Colonnes SQL manquantes sur utilisateurs (password_reset_*). Exécutez la migration dans phpMyAdmin.';
                    } else {
                        $erreur = 'Erreur lors de la mise à jour.';
                    }
                }
            }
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
  <title>Nouveau mot de passe — BOShop</title>
  <link href="https://fonts.googleapis.com/css2?family=Syne:wght@700;800&family=Outfit:wght@400;500&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="css/style.css?v=9">
</head>
<body>
<div class="auth-page">
  <div class="auth-card">
    <?php $variant = 'auth'; require __DIR__ . '/partials/logo.php'; ?>
    <h1 class="auth-title">Nouveau mot de passe</h1>
    <p class="auth-sub">Code envoyé à <strong><?= htmlspecialchars($email) ?></strong> (vérifiez MailHog : <a href="http://127.0.0.1:8025" target="_blank" rel="noopener" style="color:var(--accent);">127.0.0.1:8025</a>).</p>
    <?php if ($infoMail): ?><div class="alert alert-error" style="border-color:rgba(247,37,133,0.35);"><?= $infoMail ?></div><?php endif; ?>
    <?php if ($erreur): ?><div class="alert alert-error"><?= $erreur ?></div><?php endif; ?>
    <form method="POST" class="auth-form">
      <?php csrf_field(); ?>
      <div class="form-group">
        <label>Code à 6 chiffres</label>
        <input type="text" name="code" inputmode="numeric" maxlength="6" pattern="[0-9]{6}" placeholder="000000" required>
      </div>
      <div class="form-group">
        <label>Nouveau mot de passe</label>
        <input type="password" name="mdp" placeholder="Minimum 6 caractères" required>
      </div>
      <div class="form-group">
        <label>Confirmer le mot de passe</label>
        <input type="password" name="mdp2" placeholder="Répétez le mot de passe" required>
      </div>
      <button type="submit" class="btn-auth">Enregistrer</button>
    </form>
    <p class="auth-switch"><a href="mot_de_passe_oublie.php">← Autre email</a></p>
  </div>
</div>
</body>
</html>

<?php
declare(strict_types=1);

require_once 'config/connexion.php';
require_once 'config/mailer.php';

function boshop_is_local_request(): bool {
    $h = $_SERVER['HTTP_HOST'] ?? '';
    return stripos($h, 'localhost') !== false || stripos($h, '127.0.0.1') !== false;
}

if (isset($_SESSION['user_id'])) {
    header('Location: index.php');
    exit;
}

$erreur = '';
$succes = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_verify_post()) {
        $erreur = 'Session expirée ou formulaire invalide. Rechargez la page.';
    } else {
    $email = trim($_POST['email'] ?? '');
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $erreur = 'Adresse email invalide.';
    } else {
        $stmt = $conn->prepare('SELECT id, nom, email_verifie FROM utilisateurs WHERE email=? LIMIT 1');
        if (!$stmt) {
            $erreur = 'Erreur base de donnees. Verifiez la migration SQL (password_reset_*).';
        } else {
            $stmt->bind_param('s', $email);
            $stmt->execute();
            $user = $stmt->get_result()->fetch_assoc();

            if ($user && (int) $user['email_verifie'] === 1) {
                $code = strval(random_int(100000, 999999));
                $expiry = date('Y-m-d H:i:s', strtotime('+60 minutes'));
                $up = $conn->prepare('UPDATE utilisateurs SET password_reset_code=?, password_reset_expiry=? WHERE id=?');
                if (!$up) {
                    $erreur = 'Erreur base de donnees. Ajoutez les colonnes password_reset_* (voir shop/config/shop_updated.sql).';
                } else {
                    $uid = (int) $user['id'];
                    $up->bind_param('ssi', $code, $expiry, $uid);
                    if ($up->execute()) {
                        unset($_SESSION['reset_mdp_mail_failed'], $_SESSION['reset_mdp_dev_code']);
                        $sent = sendPasswordResetEmail($email, $user['nom'], $code);
                        $_SESSION['reset_mdp_email'] = $email;
                        if (!$sent) {
                            $_SESSION['reset_mdp_mail_failed'] = true;
                            if (boshop_is_local_request()) {
                                $_SESSION['reset_mdp_dev_code'] = $code;
                            }
                        }
                        header('Location: reinitialiser_mdp.php');
                        exit;
                    }
                    if ($conn->errno === 1054) {
                        $erreur = 'Colonnes SQL manquantes. Dans phpMyAdmin, base « shop », exécutez : ALTER TABLE utilisateurs ADD password_reset_code VARCHAR(16) NULL, ADD password_reset_expiry DATETIME NULL;';
                    } else {
                        $erreur = 'Impossible d\'enregistrer la demande. Réessayez.';
                    }
                }
            } elseif ($user && (int) $user['email_verifie'] !== 1) {
                $erreur = 'Ce compte existe mais l\'email n\'est pas encore vérifié. Complétez d\'abord la vérification (inscription), puis réessayez.';
            } else {
                $succes = 'Si un compte vérifié existe avec cet email, vous recevrez les instructions.';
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
  <title>Mot de passe oublié — BOShop</title>
  <link href="https://fonts.googleapis.com/css2?family=Syne:wght@700;800&family=Outfit:wght@400;500&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="css/style.css?v=9">
</head>
<body>
<div class="auth-page">
  <div class="auth-card">
    <?php $variant = 'auth'; require __DIR__ . '/partials/logo.php'; ?>
    <h1 class="auth-title">Mot de passe oublié</h1>
    <p class="auth-sub">Indiquez votre email : nous vous enverrons un code pour choisir un nouveau mot de passe.</p>
    <?php if ($erreur): ?><div class="alert alert-error"><?= htmlspecialchars($erreur) ?></div><?php endif; ?>
    <?php if ($succes): ?><div class="alert alert-success"><?= htmlspecialchars($succes) ?></div><?php endif; ?>
    <form method="POST" class="auth-form">
      <?php csrf_field(); ?>
      <div class="form-group">
        <label>Email</label>
        <input type="email" name="email" placeholder="vous@email.com" value="<?= htmlspecialchars($_POST['email'] ?? '') ?>" required>
      </div>
      <button type="submit" class="btn-auth">Envoyer le code</button>
    </form>
    <p class="auth-switch"><a href="connexion.php">← Retour à la connexion</a></p>
  </div>
</div>
</body>
</html>

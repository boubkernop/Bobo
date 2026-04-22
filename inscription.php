<?php
declare(strict_types=1);

require_once "config/connexion.php";
require_once "config/mailer.php";

if (isset($_SESSION["user_id"])) {
    header("Location: index.php");
    exit();
}

$erreur = "";
$succes = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    if (!csrf_verify_post()) {
        $erreur = __("reg.err_csrf");
    } else {
        $nom = trim($_POST["nom"] ?? "");
        $email = trim($_POST["email"] ?? "");
        $mdp = $_POST["mdp"] ?? "";
        $mdp2 = $_POST["mdp2"] ?? "";

        if (strlen($nom) < 2) {
            $erreur = __("reg.err_name");
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $erreur = __("reg.err_email");
        } elseif (strlen($mdp) < 6) {
            $erreur = __("reg.err_password");
        } elseif ($mdp !== $mdp2) {
            $erreur = __("reg.err_match");
        } else {
            $check = $conn->prepare(
                "SELECT id, email_verifie FROM utilisateurs WHERE email=? LIMIT 1",
            );
            if (!$check) {
                $erreur =
                    "Erreur base de donnees: migration manquante. Importez `shop/config/shop_updated.sql` dans phpMyAdmin.";
            } else {
                $check->bind_param("s", $email);
                $check->execute();
                $existing = $check->get_result()->fetch_assoc();

                if ($existing && $existing["email_verifie"] == 1) {
                    $erreur = __("reg.err_exists");
                } else {
                    // Supprimer ancien compte non vérifié si existe
                    if ($existing) {
                        $conn->query(
                            "DELETE FROM utilisateurs WHERE id=" .
                                intval($existing["id"]),
                        );
                    }

                    $hash = password_hash($mdp, PASSWORD_DEFAULT);
                    $code = strval(random_int(100000, 999999));
                    $expiry = date("Y-m-d H:i:s", strtotime("+15 minutes"));

                    $stmt = $conn->prepare(
                        "INSERT INTO utilisateurs (nom, email, mot_de_passe, token_verification, token_expiry, email_verifie) VALUES (?,?,?,?,?,0)",
                    );
                    if (!$stmt) {
                        $erreur =
                            "Erreur base de donnees: colonnes de verification email absentes. Importez `shop/config/shop_updated.sql`.";
                    } else {
                        $stmt->bind_param(
                            "sssss",
                            $nom,
                            $email,
                            $hash,
                            $code,
                            $expiry,
                        );

                        if ($stmt->execute()) {
                            $sent = sendVerificationEmail($email, $nom, $code);
                            $_SESSION["verif_email"] = $email;
                            $_SESSION["verif_nom"] = $nom;
                            header("Location: verifier_email.php");
                            exit();
                        } else {
                            $erreur = __("reg.err_db");
                        }
                    }
                }
            }
        }
    }
}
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
  <title><?= htmlspecialchars(
      __("reg.page_title"),
      ENT_QUOTES,
      "UTF-8",
  ) ?></title>
  <link href="https://fonts.googleapis.com/css2?family=Syne:wght@700;800&family=Outfit:wght@400;500&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="css/style.css?v=9">
</head>
<body>
<div class="auth-page">
  <div class="auth-card">
    <?php
    $variant = "auth";
    require __DIR__ . "/partials/logo.php";
    ?>
    <h1 class="auth-title"><?= __("reg.title") ?></h1>
    <p class="auth-sub"><?= __("reg.sub") ?></p>
    <?php if ($erreur): ?>
      <div class="alert alert-error"><?= htmlspecialchars(
          $erreur,
          ENT_QUOTES,
          "UTF-8",
      ) ?></div>
    <?php endif; ?>
    <form method="POST" class="auth-form">
      <?php csrf_field(); ?>
      <div class="form-group">
        <label><?= __("reg.fullname") ?></label>
        <input type="text" name="nom"
               placeholder="<?= htmlspecialchars(
                   __("reg.fullname_ph"),
                   ENT_QUOTES,
                   "UTF-8",
               ) ?>"
               value="<?= htmlspecialchars(
                   $_POST["nom"] ?? "",
                   ENT_QUOTES,
                   "UTF-8",
               ) ?>"
               required>
      </div>
      <div class="form-group">
        <label><?= __("reg.email") ?></label>
        <input type="email" name="email"
               placeholder="<?= htmlspecialchars(
                   __("reg.email_ph"),
                   ENT_QUOTES,
                   "UTF-8",
               ) ?>"
               value="<?= htmlspecialchars(
                   $_POST["email"] ?? "",
                   ENT_QUOTES,
                   "UTF-8",
               ) ?>"
               required>
      </div>
      <div class="form-group">
        <label><?= __("reg.password") ?></label>
        <input type="password" name="mdp"
               placeholder="<?= htmlspecialchars(
                   __("reg.password_ph"),
                   ENT_QUOTES,
                   "UTF-8",
               ) ?>"
               required>
      </div>
      <div class="form-group">
        <label><?= __("reg.confirm") ?></label>
        <input type="password" name="mdp2"
               placeholder="<?= htmlspecialchars(
                   __("reg.confirm_ph"),
                   ENT_QUOTES,
                   "UTF-8",
               ) ?>"
               required>
      </div>
      <button type="submit" class="btn-auth"><?= __("reg.btn") ?></button>
    </form>
    <p class="auth-switch">
      <?= __("reg.has_account") ?>
      <a href="connexion.php"><?= __("reg.login_link") ?></a>
    </p>
  </div>
</div>
</body>
</html>

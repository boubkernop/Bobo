<?php
declare(strict_types=1);

require_once "config/connexion.php";

if (isset($_SESSION["user_id"])) {
    header("Location: index.php");
    exit();
}
$erreur = "";
$succes = "";
if (isset($_GET["reinit"]) && $_GET["reinit"] === "1") {
    $succes = __("login.success_reinit");
}
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    if (!csrf_verify_post()) {
        $erreur = __("login.err_csrf");
    } else {
        $email = trim($_POST["email"] ?? "");
        $mdp = $_POST["mdp"] ?? "";
        $stmt = $conn->prepare("SELECT * FROM utilisateurs WHERE email=?");
        if (!$stmt) {
            $erreur = __("login.err_invalid");
        } else {
            $stmt->bind_param("s", $email);
            $stmt->execute();
            $user = $stmt->get_result()->fetch_assoc();
            if ($user && password_verify($mdp, $user["mot_de_passe"])) {
                if (
                    isset($user["email_verifie"]) &&
                    $user["email_verifie"] == 0
                ) {
                    $_SESSION["verif_email"] = $user["email"];
                    $_SESSION["verif_nom"] = $user["nom"];
                    header("Location: verifier_email.php");
                    exit();
                }
                $_SESSION["user_id"] = $user["id"];
                $_SESSION["user_nom"] = $user["nom"];
                boshop_merge_guest_favoris_into_db($conn, (int) $user["id"]);
                boshop_refresh_favoris_session($conn);
                header("Location: index.php");
                exit();
            } else {
                $erreur = __("login.err_invalid");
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
      __("login.page_title"),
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
    <h1 class="auth-title"><?= __("login.title") ?></h1>
    <p class="auth-sub"><?= __("login.sub") ?></p>
    <?php if ($erreur): ?><div class="alert alert-error"><?= htmlspecialchars(
    $erreur,
) ?></div><?php endif; ?>
    <?php if ($succes): ?><div class="alert alert-success"><?= htmlspecialchars(
    $succes,
) ?></div><?php endif; ?>
    <form method="POST" class="auth-form">
      <?php csrf_field(); ?>
      <div class="form-group">
        <label><?= __("login.email") ?></label>
        <input type="email" name="email"
               placeholder="<?= htmlspecialchars(
                   __("login.email_ph"),
                   ENT_QUOTES,
                   "UTF-8",
               ) ?>"
               required>
      </div>
      <div class="form-group">
        <label><?= __("login.password") ?></label>
        <input type="password" name="mdp"
               placeholder="<?= htmlspecialchars(
                   __("login.password_ph"),
                   ENT_QUOTES,
                   "UTF-8",
               ) ?>"
               required>
        <p style="margin:10px 0 0;text-align:right;">
          <a href="mot_de_passe_oublie.php" style="display:inline-flex;align-items:center;gap:6px;font-size:13px;font-weight:600;color:var(--accent);text-decoration:none;">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M15 7a2 2 0 012 2m4 0a6 6 0 01-7.743 5.743L11 17H9v2H7v2H4a1 1 0 01-1-1v-2.586a1 1 0 01.293-.707l5.964-5.964A6 6 0 1121 9z"/></svg>
            <?= __("login.forgot") ?>
          </a>
        </p>
      </div>
      <button type="submit" class="btn-auth"><?= __("login.btn") ?></button>
    </form>
    <p class="auth-switch"><?= __(
        "login.no_account",
    ) ?> <a href="inscription.php"><?= __("login.register_link") ?></a></p>
  </div>
</div>
</body>
</html>

<?php
declare(strict_types=1);

require_once 'config/connexion.php';
require_once 'config/mailer.php';

if (!isset($_SESSION['verif_email'])) {
    header('Location: inscription.php');
    exit;
}

$email  = $_SESSION['verif_email'];
$nom    = $_SESSION['verif_nom'] ?? '';
$erreur = '';
$succes = '';

$csrfRenvoyer = rawurlencode(csrf_token());

if (isset($_GET['renvoyer'])) {
    if (!csrf_verify_get()) {
        $erreur = 'Lien invalide ou session expirée. Utilisez le bouton « Renvoyer le code » sur cette page.';
    } else {
    $newCode   = strval(random_int(100000, 999999));
    $newExpiry = date('Y-m-d H:i:s', strtotime('+15 minutes'));
    $stmt = $conn->prepare('UPDATE utilisateurs SET token_verification=?, token_expiry=? WHERE email=? AND email_verifie=0');
    if (!$stmt) {
        $erreur = 'Erreur base de donnees lors du renvoi du code.';
    } else {
        $stmt->bind_param('sss', $newCode, $newExpiry, $email);
        $stmt->execute();
        sendVerificationEmail($email, $nom, $newCode);
        $succes = 'Nouveau code envoyé à <strong>' . htmlspecialchars($email) . '</strong>.';
    }
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_verify_post()) {
        $erreur = 'Session expirée ou formulaire invalide. Rechargez la page.';
    } else {
    $code_saisi = preg_replace('/\D/', '', trim(implode('', $_POST['digit'] ?? [])));

    $stmt = $conn->prepare('SELECT id, token_verification, token_expiry FROM utilisateurs WHERE email=? AND email_verifie=0 LIMIT 1');
    if (!$stmt) {
        $user = null;
        $erreur = "Erreur base de donnees: verification impossible pour le moment.";
    } else {
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $user = $stmt->get_result()->fetch_assoc();
    }

    if (!$erreur && !$user) {
        $erreur = "Compte introuvable. Veuillez vous réinscrire.";
    } elseif (!$erreur && strtotime((string) ($user['token_expiry'] ?? '')) < time()) {
        $erreur = "Code expiré. <a href='?renvoyer=1&amp;csrf=" . htmlspecialchars($csrfRenvoyer, ENT_QUOTES, 'UTF-8') . "' style='color:var(--accent);'>Recevoir un nouveau code</a>";
    } elseif (!$erreur && $code_saisi !== preg_replace('/\D/', '', (string) ($user['token_verification'] ?? ''))) {
        $erreur = "Code incorrect. Vérifiez votre email.";
    } elseif (!$erreur) {
        $id = intval($user['id']);
        $conn->query("UPDATE utilisateurs SET email_verifie=1, token_verification=NULL, token_expiry=NULL WHERE id=$id");
        $_SESSION['user_id']  = $id;
        $_SESSION['user_nom'] = $nom;
        boshop_merge_guest_favoris_into_db($conn, $id);
        boshop_refresh_favoris_session($conn);
        unset($_SESSION['verif_email'], $_SESSION['verif_nom']);
        header('Location: index.php');
        exit;
    }
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Vérification email — BOShop</title>
  <link href="https://fonts.googleapis.com/css2?family=Syne:wght@700;800&family=Outfit:wght@400;500&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="css/style.css?v=9">
  <style>
    .code-inputs { display:flex; gap:12px; justify-content:center; margin:28px 0; }
    .code-input {
      width:52px; height:64px; text-align:center; font-size:28px; font-weight:800;
      font-family:'Syne',sans-serif; border:2px solid var(--border2); border-radius:14px;
      background:var(--bg); color:var(--text); transition:border-color .2s, box-shadow .2s;
      outline:none;
    }
    .code-input:focus { border-color:var(--accent); box-shadow:0 0 0 3px rgba(124,92,252,0.15); }
    .code-input.filled { border-color:var(--accent); background:rgba(124,92,252,0.05); }
    .email-hint { font-size:13px; color:var(--text2); text-align:center; margin-bottom:4px; }
    .email-hint strong { color:var(--text); }
    .timer { font-size:13px; color:var(--text2); text-align:center; margin-top:8px; }
    .timer span { color:var(--rose); font-weight:700; }
  </style>
</head>
<body>
<div class="auth-page">
  <div class="auth-card" style="max-width:420px;">
    <?php $variant = 'auth'; require __DIR__ . '/partials/logo.php'; ?>
    <div style="text-align:center;font-size:48px;margin-bottom:8px;">📧</div>
    <h1 class="auth-title" style="text-align:center;">Vérifiez votre email</h1>
    <p class="email-hint">Code envoyé à <strong><?=htmlspecialchars($email)?></strong></p>
    <p class="email-hint" style="margin-top:4px;">Vérifiez aussi vos <strong>spams</strong>.</p>

    <?php if($erreur): ?><div class="alert alert-error" style="margin-top:16px;"><?=$erreur?></div><?php endif; ?>
    <?php if($succes): ?><div class="alert alert-success" style="margin-top:16px;"><?=$succes?></div><?php endif; ?>

    <form method="POST" id="verif-form">
      <?php csrf_field(); ?>
      <!-- Champs cachés pour les digits -->
      <input type="hidden" name="digit[]" id="d1" value="">
      <input type="hidden" name="digit[]" id="d2" value="">
      <input type="hidden" name="digit[]" id="d3" value="">
      <input type="hidden" name="digit[]" id="d4" value="">
      <input type="hidden" name="digit[]" id="d5" value="">
      <input type="hidden" name="digit[]" id="d6" value="">

      <div class="code-inputs">
        <?php for($i=1;$i<=6;$i++): ?>
        <input type="text" class="code-input" maxlength="1" inputmode="numeric" pattern="[0-9]" id="box<?=$i?>" autocomplete="off">
        <?php endfor; ?>
      </div>

      <div class="timer">Expire dans <span id="countdown">15:00</span></div>

      <button type="submit" class="btn-auth" style="margin-top:20px;" id="btn-verif" disabled>Vérifier mon email</button>
    </form>

    <p style="text-align:center;font-size:13px;color:var(--text2);margin-top:16px;">
      Pas reçu ? <a href="?renvoyer=1&amp;csrf=<?= htmlspecialchars($csrfRenvoyer, ENT_QUOTES, 'UTF-8') ?>" style="color:var(--accent);font-weight:600;">Renvoyer le code</a>
    </p>
    <p style="text-align:center;font-size:13px;color:var(--text2);margin-top:8px;">
      <a href="inscription.php" style="color:var(--text2);">← Retour à l'inscription</a>
    </p>
  </div>
</div>

<script>
// Navigation automatique entre les cases
const boxes = document.querySelectorAll('.code-input');
const hiddens = [document.getElementById('d1'),document.getElementById('d2'),document.getElementById('d3'),document.getElementById('d4'),document.getElementById('d5'),document.getElementById('d6')];
const btn = document.getElementById('btn-verif');

boxes.forEach((box, i) => {
  box.addEventListener('input', () => {
    box.value = box.value.replace(/\D/,'');
    hiddens[i].value = box.value;
    if (box.value) { box.classList.add('filled'); if(i<5) boxes[i+1].focus(); }
    else box.classList.remove('filled');
    btn.disabled = ![...boxes].every(b => b.value.length===1);
  });
  box.addEventListener('keydown', e => {
    if (e.key==='Backspace' && !box.value && i>0) boxes[i-1].focus();
    if (e.key==='ArrowLeft' && i>0) boxes[i-1].focus();
    if (e.key==='ArrowRight' && i<5) boxes[i+1].focus();
  });
  // Coller un code complet
  box.addEventListener('paste', e => {
    e.preventDefault();
    const paste = (e.clipboardData||window.clipboardData).getData('text').replace(/\D/g,'').slice(0,6);
    [...paste].forEach((c,j) => { if(boxes[j]){ boxes[j].value=c; hiddens[j].value=c; boxes[j].classList.add('filled'); } });
    if(paste.length===6){ btn.disabled=false; boxes[5].focus(); }
  });
});
boxes[0].focus();

// Compte à rebours 15 min
let secs = 15*60;
const cd = document.getElementById('countdown');
const timer = setInterval(()=>{
  secs--;
  if(secs<=0){ clearInterval(timer); cd.textContent='00:00'; cd.style.color='var(--rose)'; return; }
  const m=String(Math.floor(secs/60)).padStart(2,'0');
  const s=String(secs%60).padStart(2,'0');
  cd.textContent=m+':'+s;
}, 1000);
</script>
</body>
</html>

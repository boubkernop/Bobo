<?php
declare(strict_types=1);

require_once 'config/connexion.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: connexion.php');
    exit;
}
if (!isAdmin($conn)) {
    header('Location: index.php');
    exit;
}
if (isset($_GET['id'])) {
    if (!csrf_verify_get()) {
        header('Location: admin.php');
        exit;
    }
    $id = intval($_GET['id']);
    $res = $conn->query("SELECT photo FROM produits WHERE id=$id");
    $prod = $res ? $res->fetch_assoc() : null;
    if ($prod) {
        if (!empty($prod['photo']) && file_exists($prod['photo'])) {
            unlink($prod['photo']);
        }
        $conn->query("DELETE FROM produits WHERE id=$id");
    }
}
header('Location: admin.php');
exit;
?>
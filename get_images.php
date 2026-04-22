<?php
// Récupérer les images secondaires d'un produit
require_once 'config/connexion.php';
$id = (int)($_GET['id'] ?? 0);
$images = [];
if ($id) {
    $res = $conn->query("SELECT * FROM produit_images WHERE produit_id=$id");
    if ($res) {
        $images = $res->fetch_all(MYSQLI_ASSOC);
    }
}
header('Content-Type: application/json');
echo json_encode($images);
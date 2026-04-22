<?php
// ajouter_produit.php

require_once 'config/connexion.php';
if (!isset($_SESSION['user_id']) || !isAdmin($conn)) {
    header('Location: index.php');
    exit;
}

$message = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nom = $_POST['nom'] ?? '';
    $prix = $_POST['prix'] ?? '';
    $description = $_POST['description'] ?? '';
    $photo = '';

    // Gestion de l'upload de plusieurs images
    $photos = [];
    if (isset($_FILES['images']) && is_array($_FILES['images']['name'])) {
        $uploadDir = 'uploads/';
        foreach ($_FILES['images']['name'] as $idx => $fileName) {
            if ($_FILES['images']['error'][$idx] === UPLOAD_ERR_OK) {
                $targetFile = $uploadDir . uniqid() . '_' . basename($fileName);
                if (move_uploaded_file($_FILES['images']['tmp_name'][$idx], $targetFile)) {
                    $photos[] = $targetFile;
                }
            }
        }
    }
    // On garde la première image comme image principale
    $photo = $photos[0] ?? '';

    // Insertion en base de données (mysqli)
    $stmt = $conn->prepare('INSERT INTO produits (nom, prix, description, photo) VALUES (?, ?, ?, ?)');
    if ($stmt) {
        $stmt->bind_param('sdss', $nom, $prix, $description, $photo);
        if ($stmt->execute()) {
            $produit_id = $conn->insert_id;
            // Insertion des autres images dans produit_images
            if (count($photos) > 1) {
                $stmtImg = $conn->prepare('INSERT INTO produit_images (produit_id, image) VALUES (?, ?)');
                for ($i = 1; $i < count($photos); $i++) {
                    $stmtImg->bind_param('is', $produit_id, $photos[$i]);
                    $stmtImg->execute();
                }
                $stmtImg->close();
            }
            $message = 'Produit ajouté avec succès !';
        } else {
            $message = "Erreur lors de l'ajout du produit : " . $stmt->error;
        }
        $stmt->close();
    } else {
        $message = "Erreur de préparation de la requête : " . $conn->error;
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Ajouter un produit</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <h1>Ajouter un produit</h1>
    <?php if ($message): ?>
        <p><?= htmlspecialchars($message) ?></p>
    <?php endif; ?>
    <form method="post" enctype="multipart/form-data">
        <label>Nom du produit : <input type="text" name="nom" required></label><br>
        <label>Prix : <input type="number" step="0.01" name="prix" required></label><br>
        <label>Description : <textarea name="description" required></textarea></label><br>
        <label>Photos : <input type="file" name="images[]" accept="image/*" multiple></label><br>
        <span style="font-size:12px;color:#888;">Vous pouvez sélectionner plusieurs images (la première sera l'image principale).</span><br>
        <button type="submit">Ajouter</button>
    </form>
    <a href="index.php">Retour à l'accueil</a>
</body>
</html>

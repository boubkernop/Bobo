<?php
declare(strict_types=1);

require_once __DIR__ . '/config/connexion.php';

header('Content-Type: application/json; charset=UTF-8');

if (isset($_SESSION['user_id'])) {
    boshop_refresh_favoris_session($conn);
}

$ids = array_values(array_unique(array_map('intval', $_SESSION['favoris'] ?? [])));
if ($ids === []) {
    echo json_encode(['items' => [], 'count' => 0]);
    exit;
}

$placeholders = implode(',', array_fill(0, count($ids), '?'));
$types = str_repeat('i', count($ids));
$sql = "SELECT id, nom, photo, prix FROM produits WHERE id IN ($placeholders)";
$stmt = $conn->prepare($sql);
if (!$stmt) {
    echo json_encode(['items' => [], 'count' => 0, 'error' => 'db']);
    exit;
}
$stmt->bind_param($types, ...$ids);
$stmt->execute();
$res = $stmt->get_result();
$items = [];
while ($r = $res->fetch_assoc()) {
    $items[] = [
        'id' => (int) $r['id'],
        'nom' => $r['nom'],
        'photo' => $r['photo'] ?? '',
        'prix' => (float) $r['prix'],
    ];
}

echo json_encode(['items' => $items, 'count' => count($ids)]);

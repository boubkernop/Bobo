<?php
declare(strict_types=1);

require_once __DIR__ . '/config/connexion.php';

header('Content-Type: application/json; charset=UTF-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !csrf_verify_post()) {
    http_response_code(403);
    echo json_encode(['action' => 'error', 'count' => 0]);
    exit;
}

$id = (int) ($_POST['id'] ?? 0);
if ($id <= 0) {
    echo json_encode(['action' => 'error', 'count' => 0]);
    exit;
}

$action = 'error';

if (isset($_SESSION['user_id'])) {
    $uid = (int) $_SESSION['user_id'];
    $chk = $conn->prepare('SELECT id FROM favoris WHERE utilisateur_id=? AND produit_id=? LIMIT 1');
    if (!$chk) {
        echo json_encode(['action' => 'error', 'count' => 0]);
        exit;
    }
    $chk->bind_param('ii', $uid, $id);
    $chk->execute();
    $exists = $chk->get_result()->fetch_assoc();

    if ($exists) {
        $del = $conn->prepare('DELETE FROM favoris WHERE utilisateur_id=? AND produit_id=?');
        if ($del) {
            $del->bind_param('ii', $uid, $id);
            $del->execute();
        }
        $action = 'removed';
    } else {
        $ins = $conn->prepare('INSERT INTO favoris (utilisateur_id, produit_id) VALUES (?, ?)');
        if ($ins) {
            $ins->bind_param('ii', $uid, $id);
            if ($ins->execute()) {
                $action = 'added';
            } else {
                $action = 'error';
            }
        } else {
            $action = 'error';
        }
    }
    boshop_refresh_favoris_session($conn);
} else {
    if (!isset($_SESSION['favoris'])) {
        $_SESSION['favoris'] = [];
    }
    $favIds = array_map('intval', $_SESSION['favoris']);
    if (in_array($id, $favIds, true)) {
        $_SESSION['favoris'] = array_values(array_filter($_SESSION['favoris'], static fn ($x) => (int) $x !== $id));
        $action = 'removed';
    } else {
        $_SESSION['favoris'][] = $id;
        $action = 'added';
    }
}

$count = count(array_unique(array_map('intval', $_SESSION['favoris'] ?? [])));
echo json_encode(['action' => $action, 'count' => $count]);

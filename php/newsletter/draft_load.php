<?php
ob_start();
require_once __DIR__ . '/../auth.php';
require_once __DIR__ . '/lib.php';
header('Content-Type: application/json');

if (!is_logged_in() || !has_any_role(['admin', 'moderateur'])) {
    ob_end_clean(); echo json_encode(['success' => false, 'error' => 'Accès refusé']); exit;
}

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($id <= 0) {
    ob_end_clean(); echo json_encode(['success' => false, 'error' => 'Identifiant manquant.']); exit;
}

$pdo = get_pdo();
$st  = $pdo->prepare(
    "SELECT id, statut, scheduled_at, contenu FROM newsletters WHERE id = ? AND statut IN ('brouillon', 'programmee')"
);
$st->execute([$id]);
$row = $st->fetch(PDO::FETCH_ASSOC);
if (!$row) {
    ob_end_clean(); echo json_encode(['success' => false, 'error' => 'Brouillon introuvable.']); exit;
}

$data = json_decode($row['contenu'], true);
$content = $data['content'] ?? [];

ob_end_clean();
echo json_encode([
    'success'      => true,
    'id'           => (int)$row['id'],
    'statut'       => $row['statut'],
    'scheduled_at' => $row['scheduled_at'],
    'content'      => $content,
]);

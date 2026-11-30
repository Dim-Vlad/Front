<?php
ob_start();
require_once __DIR__ . '/../auth.php';
require_once __DIR__ . '/lib.php';
header('Content-Type: application/json');

if (!is_logged_in() || !has_any_role(['admin', 'moderateur'])) {
    ob_end_clean(); echo json_encode(['success' => false, 'error' => 'Accès refusé']); exit;
}

$pdo  = get_pdo();
$rows = $pdo->query(
    "SELECT id, titre, statut, scheduled_at, updated_at FROM newsletters
     WHERE statut IN ('brouillon', 'programmee')
     ORDER BY (statut = 'programmee') DESC, scheduled_at ASC, updated_at DESC"
)->fetchAll(PDO::FETCH_ASSOC);

ob_end_clean();
echo json_encode(['success' => true, 'items' => $rows]);

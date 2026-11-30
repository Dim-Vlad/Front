<?php
ob_start();
require_once __DIR__ . '/../auth.php';
require_once __DIR__ . '/lib.php';
header('Content-Type: application/json');

if (!is_logged_in() || !has_any_role(['admin', 'moderateur'])) {
    ob_end_clean(); echo json_encode(['success' => false, 'error' => 'Accès refusé']); exit;
}
check_csrf();
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    ob_end_clean(); echo json_encode(['success' => false, 'error' => 'Méthode non autorisée']); exit;
}

$id = isset($_POST['id']) ? (int)$_POST['id'] : 0;
if ($id <= 0) {
    ob_end_clean(); echo json_encode(['success' => false, 'error' => 'Identifiant manquant.']); exit;
}

$pdo = get_pdo();
$st  = $pdo->prepare("DELETE FROM newsletters WHERE id = ? AND statut IN ('brouillon', 'programmee')");
$st->execute([$id]);

if ($st->rowCount() === 0) {
    ob_end_clean(); echo json_encode(['success' => false, 'error' => 'Brouillon introuvable ou déjà envoyé.']); exit;
}

ob_end_clean();
echo json_encode(['success' => true]);

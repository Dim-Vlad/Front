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

$content = nl_content_from_post();
if ($content['titre'] === '') {
    ob_end_clean(); echo json_encode(['success' => false, 'error' => 'Le titre de la newsletter est requis.']); exit;
}

$mode = ($_POST['mode'] ?? '') === 'programmee' ? 'programmee' : 'brouillon';
$id   = isset($_POST['id']) && $_POST['id'] !== '' ? (int)$_POST['id'] : null;

$scheduledAt = null;
if ($mode === 'programmee') {
    $raw = trim($_POST['scheduled_at'] ?? '');
    $ts  = $raw !== '' ? strtotime($raw) : false;
    if ($ts === false) {
        ob_end_clean(); echo json_encode(['success' => false, 'error' => 'Date de programmation invalide.']); exit;
    }
    if ($ts <= time()) {
        ob_end_clean(); echo json_encode(['success' => false, 'error' => 'La date de programmation doit être dans le futur.']); exit;
    }
    $scheduledAt = date('Y-m-d H:i:s', $ts);
}

$pdo      = get_pdo();
$contenu  = json_encode(['content' => $content], JSON_UNESCAPED_UNICODE);

$updated = false;
if ($id !== null) {
    $st = $pdo->prepare(
        "UPDATE newsletters SET titre = ?, contenu = ?, statut = ?, scheduled_at = ? WHERE id = ? AND statut IN ('brouillon', 'programmee')"
    );
    $st->execute([$content['titre'], $contenu, $mode, $scheduledAt, $id]);
    $updated = $st->rowCount() > 0;
}
if (!$updated) {
    $pdo->prepare(
        'INSERT INTO newsletters (titre, contenu, statut, scheduled_at, created_by) VALUES (?, ?, ?, ?, ?)'
    )->execute([$content['titre'], $contenu, $mode, $scheduledAt, (int)current_user()['id']]);
    $id = (int)$pdo->lastInsertId();
}

ob_end_clean();
echo json_encode(['success' => true, 'id' => $id]);

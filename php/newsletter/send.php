<?php
ob_start();
require_once __DIR__ . '/../auth.php';
require_once __DIR__ . '/../journal_log.php';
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
if ($content['intro'] === '' && $content['une_texte'] === '' && !$content['show_events']) {
    ob_end_clean(); echo json_encode(['success' => false, 'error' => 'La newsletter est vide : ajoutez un texte ou des événements.']); exit;
}

set_time_limit(0);

$pdo = get_pdo();
$id  = isset($_POST['id']) && $_POST['id'] !== '' ? (int)$_POST['id'] : null;

$result  = nl_dispatch($pdo, $content);
$envoyes = $result['envoyes'];
$ignores = $result['ignores'];
$snapshot = json_encode(['content' => $content, 'events' => $result['events'], 'club' => $result['club']], JSON_UNESCAPED_UNICODE);

$updated = false;
if ($id !== null) {
    $st = $pdo->prepare("UPDATE newsletters SET titre = ?, contenu = ?, statut = 'envoyee', nb_envois = ?, sent_at = NOW() WHERE id = ? AND statut IN ('brouillon', 'programmee')");
    $st->execute([$content['titre'], $snapshot, $envoyes, $id]);
    $updated = $st->rowCount() > 0;
}
if (!$updated) {
    $pdo->prepare('INSERT INTO newsletters (titre, contenu, nb_envois, created_by) VALUES (?, ?, ?, ?)')
        ->execute([$content['titre'], $snapshot, $envoyes, (int)current_user()['id']]);
}

log_activite($pdo, 'ajout', 'newsletter', "Newsletter « {$content['titre']} » envoyée à {$envoyes} destinataire(s)");

ob_end_clean();
echo json_encode(['success' => true, 'envoyes' => $envoyes, 'ignores' => $ignores]);

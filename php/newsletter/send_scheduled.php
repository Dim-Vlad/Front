<?php
ob_start();
/**
 * Envoi des newsletters programmées dont la date est atteinte.
 *
 * Utilisation HTTP (admin uniquement) : POST /php/newsletter/send_scheduled.php
 * Utilisation CLI (CRON OVH)         : php send_scheduled.php
 */

$isCli = php_sapi_name() === 'cli';

if ($isCli) {
    // Mode CLI : on charge directement la config sans passer par la session
    require_once __DIR__ . '/../config.php';
    require_once __DIR__ . '/lib.php';
    try {
        $pdo = new PDO(
            'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=' . DB_CHARSET,
            DB_USER,
            DB_PASS,
            [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]
        );
    } catch (Exception $e) {
        fwrite(STDERR, '[send_scheduled] Connexion DB impossible : ' . $e->getMessage() . PHP_EOL);
        exit(1);
    }
} else {
    // Mode HTTP : vérification de l'authentification admin
    require_once __DIR__ . '/../auth.php';
    require_once __DIR__ . '/../journal_log.php';
    require_once __DIR__ . '/lib.php';
    header('Content-Type: application/json');

    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        http_response_code(405);
        ob_end_clean(); echo json_encode(['success' => false, 'error' => 'Méthode non autorisée']);
        exit;
    }

    if (!has_any_role(['admin'])) {
        http_response_code(403);
        ob_end_clean(); echo json_encode(['success' => false, 'error' => 'Accès refusé']);
        exit;
    }

    check_csrf();

    try {
        $pdo = get_pdo();
    } catch (Exception $e) {
        ob_end_clean(); echo json_encode(['success' => false, 'error' => 'Erreur serveur']);
        exit;
    }
}

set_time_limit(0);

try {
    $rows = $pdo->query(
        "SELECT id, titre, contenu FROM newsletters WHERE statut = 'programmee' AND scheduled_at <= NOW()"
    )->fetchAll(PDO::FETCH_ASSOC);

    $traitees = [];
    foreach ($rows as $row) {
        $data    = json_decode($row['contenu'], true);
        $content = $data['content'] ?? null;
        if (!$content) continue;

        $result   = nl_dispatch($pdo, $content);
        $snapshot = json_encode(['content' => $content, 'events' => $result['events'], 'club' => $result['club']], JSON_UNESCAPED_UNICODE);

        $pdo->prepare("UPDATE newsletters SET contenu = ?, statut = 'envoyee', nb_envois = ?, sent_at = NOW() WHERE id = ?")
            ->execute([$snapshot, $result['envoyes'], $row['id']]);

        if (!$isCli) {
            log_activite($pdo, 'ajout', 'newsletter', "Newsletter « {$row['titre']} » (programmée) envoyée à {$result['envoyes']} destinataire(s)");
        }

        $traitees[] = ['id' => (int)$row['id'], 'titre' => $row['titre'], 'envoyes' => $result['envoyes'], 'ignores' => $result['ignores']];
    }

    if ($isCli) {
        if (empty($traitees)) {
            echo '[send_scheduled] Aucune newsletter programmée à envoyer.' . PHP_EOL;
        }
        foreach ($traitees as $t) {
            echo "[send_scheduled] « {$t['titre']} » envoyée à {$t['envoyes']} destinataire(s), {$t['ignores']} ignoré(s)." . PHP_EOL;
        }
    } else {
        ob_end_clean();
        echo json_encode(['success' => true, 'traitees' => $traitees]);
    }
} catch (Exception $e) {
    if ($isCli) {
        fwrite(STDERR, '[send_scheduled] Erreur : ' . $e->getMessage() . PHP_EOL);
        exit(1);
    }
    ob_end_clean(); echo json_encode(['success' => false, 'error' => 'Erreur serveur']);
}

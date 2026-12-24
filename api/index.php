<?php
declare(strict_types=1);

require __DIR__ . '/bootstrap.php';

try {
    // INITIALISATION
    $method = $_SERVER['REQUEST_METHOD'];

    $path = trim($_GET['route'] ?? '', '/');
    $seg = $path === '' ? [] : explode('/', $path);

    $res = $seg[0] ?? '';

    $id = isset($seg[1]) && ctype_digit($seg[1])
        ? (int) $seg[1]
        : null;

    $db = db();

    // AUTHENTIFICATION
    if ($res === 'auth') {
        require __DIR__ . '/routes/auth.php';
    }

    // ENQUÊTES ET MES ENQUÊTES
    if (in_array($res, ['enquetes', 'mes-enquetes'], true)) {
        require __DIR__ . '/routes/enquetes.php';
    }

    // INDICES
    if ($res === 'indices') {
        require __DIR__ . '/routes/indices.php';
    }

    // HYPOTHÈSES
    if ($res === 'hypotheses') {
        require __DIR__ . '/routes/hypotheses.php';
    }

    // GESTION DES PREUVES
    if ($res === 'preuves') {

        $u = creator();

        // RÉCUPÉRER LES PREUVES
        if ($method === 'GET') {

            $hypotheseId = filter_var(
                $_GET['hypothese_id'] ?? null,
                FILTER_VALIDATE_INT
            );

            if (!$hypotheseId) {
                respond(422, [
                    'success' => false,
                    'errors' => [
                        'hypothese_id' => 'Identifiant invalide'
                    ]
                ]);
            }

            $stmt = $db->prepare(
                'SELECT enquete_id
                 FROM hypotheses
                 WHERE id = ?'
            );

            $stmt->execute([$hypotheseId]);
            $hypothese = $stmt->fetch();

            if (!$hypothese) {
                respond(404, [
                    'success' => false,
                    'message' => 'Hypothèse introuvable'
                ]);
            }

            owned(
                $db,
                (int) $hypothese['enquete_id'],
                $u
            );

            $stmt = $db->prepare(
                'SELECT indice_id
                 FROM preuves
                 WHERE hypothese_id = ?'
            );

            $stmt->execute([$hypotheseId]);

            respond(200, [
                'success' => true,
                'indices' => array_map(
                    'intval',
                    $stmt->fetchAll(PDO::FETCH_COLUMN)
                )
            ]);
        }

        // ENREGISTRER LES PREUVES
        if ($method === 'PUT') {

            $data = input();

            $hypotheseId = filter_var(
                $data['hypothese_id'] ?? null,
                FILTER_VALIDATE_INT
            );

            $indices = $data['indices'] ?? null;

            if (!$hypotheseId || !is_array($indices)) {
                respond(422, [
                    'success' => false,
                    'errors' => [
                        'indices' => 'Données invalides'
                    ]
                ]);
            }

            $stmt = $db->prepare(
                'SELECT enquete_id
                 FROM hypotheses
                 WHERE id = ?'
            );

            $stmt->execute([$hypotheseId]);
            $hypothese = $stmt->fetch();

            if (!$hypothese) {
                respond(404, [
                    'success' => false,
                    'message' => 'Hypothèse introuvable'
                ]);
            }

            $enqueteId = (int) $hypothese['enquete_id'];

            owned($db, $enqueteId, $u);

            $ids = [];

            foreach ($indices as $indice) {

                $indiceId = filter_var(
                    $indice,
                    FILTER_VALIDATE_INT
                );

                if (!$indiceId) {
                    respond(422, [
                        'success' => false,
                        'errors' => [
                            'indices' => 'Identifiant invalide'
                        ]
                    ]);
                }

                $ids[] = $indiceId;
            }

            $ids = array_values(array_unique($ids));

            // VÉRIFICATION DES INDICES
            $verification = $db->prepare(
                'SELECT id
                 FROM indices
                 WHERE id = ?
                 AND enquete_id = ?'
            );

            foreach ($ids as $indiceId) {

                $verification->execute([
                    $indiceId,
                    $enqueteId
                ]);

                if (!$verification->fetch()) {
                    respond(422, [
                        'success' => false,
                        'errors' => [
                            'indices' => 'Indice non autorisé'
                        ]
                    ]);
                }
            }

            // TRANSACTION MYSQL
            $db->beginTransaction();

            try {

                $suppression = $db->prepare(
                    'DELETE FROM preuves
                     WHERE hypothese_id = ?'
                );

                $suppression->execute([$hypotheseId]);

                $insertion = $db->prepare(
                    'INSERT INTO preuves
                     (hypothese_id, indice_id)
                     VALUES (?, ?)'
                );

                foreach ($ids as $indiceId) {

                    $insertion->execute([
                        $hypotheseId,
                        $indiceId
                    ]);
                }

                $db->commit();

            } catch (Throwable $e) {

                $db->rollBack();
                throw $e;
            }

            respond(200, [
                'success' => true,
                'message' => 'Preuves enregistrées'
            ]);
        }

        respond(405, [
            'success' => false,
            'message' => 'Méthode non autorisée'
        ]);
    }

    // TENTATIVES ET SCORES
    if ($res === 'tentatives') {

        $u = user();

        // HISTORIQUE
        if ($method === 'GET') {

            $s = $db->prepare(
                'SELECT t.id, e.titre, t.score,
                        t.maximum, t.created_at
                 FROM tentatives t
                 JOIN enquetes e ON e.id = t.enquete_id
                 WHERE t.user_id = ?
                 ORDER BY t.id DESC'
            );

            $s->execute([$u['id']]);

            respond(200, [
                'success' => true,
                'items' => $s->fetchAll()
            ]);
        }

        // SOUMETTRE UNE DÉDUCTION
        if ($method === 'POST') {

            $d = input();

            $eid = filter_var(
                $d['enquete_id'] ?? null,
                FILTER_VALIDATE_INT
            );

            $hid = filter_var(
                $d['hypothese_id'] ?? null,
                FILTER_VALIDATE_INT
            );

            $ids = $d['indices'] ?? [];

            if (!$eid || !$hid || !is_array($ids)) {
                respond(422, [
                    'success' => false,
                    'errors' => [
                        'choix' => 'Choix invalide'
                    ]
                ]);
            }

            // VÉRIFIER L'ENQUÊTE
            $s = $db->prepare(
                "SELECT id FROM enquetes
                 WHERE id = ? AND statut = 'publie'"
            );

            $s->execute([$eid]);

            if (!$s->fetch()) {
                respond(404, [
                    'success' => false,
                    'message' => 'Enquête indisponible'
                ]);
            }

            // VÉRIFIER L'HYPOTHÈSE
            $s = $db->prepare(
                'SELECT id, correcte
                 FROM hypotheses
                 WHERE id = ? AND enquete_id = ?'
            );

            $s->execute([$hid, $eid]);
            $h = $s->fetch();

            if (!$h) {
                respond(422, [
                    'success' => false,
                    'errors' => [
                        'hypothese_id' => 'Hypothèse invalide'
                    ]
                ]);
            }

            // RÉCUPÉRER LES PREUVES CORRECTES
            $s = $db->prepare(
                'SELECT p.indice_id
                 FROM preuves p
                 JOIN hypotheses h ON h.id = p.hypothese_id
                 WHERE h.enquete_id = ?
                 AND h.correcte = 1'
            );

            $s->execute([$eid]);

            $correct = array_map(
                'intval',
                $s->fetchAll(PDO::FETCH_COLUMN)
            );

            // RÉCUPÉRER LES INDICES AUTORISÉS
            $s = $db->prepare(
                'SELECT id FROM indices WHERE enquete_id = ?'
            );

            $s->execute([$eid]);

            $allowed = array_map(
                'intval',
                $s->fetchAll(PDO::FETCH_COLUMN)
            );

            $chosen = array_values(
                array_unique(
                    array_map('intval', $ids)
                )
            );

            foreach ($chosen as $v) {

                if (!in_array($v, $allowed, true)) {
                    respond(422, [
                        'success' => false,
                        'errors' => [
                            'indices' => 'Indice invalide'
                        ]
                    ]);
                }
            }

            // CALCUL DU SCORE
            $proofPoints = count(
                array_intersect($correct, $chosen)
            );

            $penalty = count(
                array_diff($chosen, $correct)
            );

            $max = 10 + count($correct) * 2;

            $score =
                (!empty($h['correcte']) ? 10 : 0)
                + max(0, 2 * $proofPoints - $penalty);

            $score = min($max, $score);

            // ENREGISTRER LA TENTATIVE
            $s = $db->prepare(
                'INSERT INTO tentatives
                 (user_id, enquete_id, hypothese_id, score, maximum)
                 VALUES (?, ?, ?, ?, ?)'
            );

            $s->execute([
                $u['id'],
                $eid,
                $hid,
                $score,
                $max
            ]);

            respond(201, [
                'success' => true,
                'score' => $score,
                'maximum' => $max,
                'correcte' => (bool) $h['correcte'],
                'preuves_trouvees' => $proofPoints,
                'preuves_attendues' => count($correct)
            ]);
        }

        respond(405, [
            'success' => false,
            'message' => 'Méthode non autorisée'
        ]);
    }

    // ROUTE INCONNUE
    respond(404, [
        'success' => false,
        'message' => 'Route inconnue'
    ]);

} catch (Throwable $e) {

    error_log($e->getMessage());

    respond(500, [
        'success' => false,
        'message' => 'Erreur serveur'
    ]);
}
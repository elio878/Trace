<?php
declare(strict_types=1);

// Gestion des tentatives, scores et historique de TRACE

if ($res === 'tentatives') {

    $u = user();

    // HISTORIQUE DES TENTATIVES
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
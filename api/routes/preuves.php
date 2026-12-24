<?php
declare(strict_types=1);

// Gestion des preuves de TRACE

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

        // VÉRIFIER QUE LES INDICES APPARTIENNENT
        // À LA BONNE ENQUÊTE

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
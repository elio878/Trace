<?php
declare(strict_types=1);

// Gestion des hypothèses de TRACE

if ($res === 'hypotheses') {

    $u = creator();

    $d = in_array($method, ['POST', 'PUT'], true)
        ? input()
        : [];

    // AJOUTER UNE HYPOTHÈSE
    if ($method === 'POST' && $id === null) {

        required($d, ['texte']);

        $enqueteId = filter_var(
            $d['enquete_id'] ?? null,
            FILTER_VALIDATE_INT
        );

        if (!$enqueteId) {
            respond(422, [
                'success' => false,
                'errors' => [
                    'enquete_id' => 'ID invalide'
                ]
            ]);
        }

        owned($db, $enqueteId, $u);

        $s = $db->prepare(
            'INSERT INTO hypotheses
             (enquete_id, texte, correcte)
             VALUES (?, ?, ?)'
        );

        $s->execute([
            $enqueteId,
            trim($d['texte']),
            !empty($d['correcte']) ? 1 : 0
        ]);

        respond(201, [
            'success' => true,
            'id' => (int) $db->lastInsertId()
        ]);
    }

    if (!$id) {
        respond(404, [
            'success' => false,
            'message' => 'Introuvable'
        ]);
    }

    $s = $db->prepare(
        'SELECT enquete_id FROM hypotheses WHERE id = ?'
    );

    $s->execute([$id]);
    $row = $s->fetch();

    if (!$row) {
        respond(404, [
            'success' => false,
            'message' => 'Introuvable'
        ]);
    }

    owned($db, (int) $row['enquete_id'], $u);

    // MODIFIER UNE HYPOTHÈSE
    if ($method === 'PUT') {

        required($d, ['texte']);

        if (array_key_exists('correcte', $d)) {

            $s = $db->prepare(
                'UPDATE hypotheses
                 SET texte = ?, correcte = ?
                 WHERE id = ?'
            );

            $s->execute([
                trim($d['texte']),
                !empty($d['correcte']) ? 1 : 0,
                $id
            ]);

        } else {

            // Préserver le statut de bonne réponse.
            $s = $db->prepare(
                'UPDATE hypotheses
                 SET texte = ?
                 WHERE id = ?'
            );

            $s->execute([
                trim($d['texte']),
                $id
            ]);
        }

        respond(200, ['success' => true]);
    }

    // SUPPRIMER UNE HYPOTHÈSE
    if ($method === 'DELETE') {

        $s = $db->prepare(
            'DELETE FROM hypotheses WHERE id = ?'
        );

        $s->execute([$id]);

        respond(200, ['success' => true]);
    }

    respond(405, [
        'success' => false,
        'message' => 'Méthode non autorisée'
    ]);
}
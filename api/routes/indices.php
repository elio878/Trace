<?php
declare(strict_types=1);

// Gestion des indices de TRACE

if ($res === 'indices') {

    $u = creator();

    $d = in_array($method, ['POST', 'PUT'], true)
        ? input()
        : [];

    // AJOUTER UN INDICE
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
            'INSERT INTO indices (enquete_id, texte)
             VALUES (?, ?)'
        );

        $s->execute([
            $enqueteId,
            trim($d['texte'])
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
        'SELECT enquete_id FROM indices WHERE id = ?'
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

    // MODIFIER UN INDICE
    if ($method === 'PUT') {

        required($d, ['texte']);

        $s = $db->prepare(
            'UPDATE indices SET texte = ? WHERE id = ?'
        );

        $s->execute([
            trim($d['texte']),
            $id
        ]);

        respond(200, ['success' => true]);
    }

    // SUPPRIMER UN INDICE
    if ($method === 'DELETE') {

        $s = $db->prepare(
            'DELETE FROM indices WHERE id = ?'
        );

        $s->execute([$id]);

        respond(200, ['success' => true]);
    }

    respond(405, [
        'success' => false,
        'message' => 'Méthode non autorisée'
    ]);
}
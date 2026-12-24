<?php
declare(strict_types=1);

// Routes des enquêtes de TRACE

// Liste des enquêtes publiées
if ($res === 'enquetes' && $method === 'GET' && $id === null) {

    $s = $db->query(
        "SELECT
            e.id,
            e.titre,
            e.description,
            e.statut,
            COUNT(DISTINCT i.id) AS nb_indices
         FROM enquetes e
         LEFT JOIN indices i ON i.enquete_id = e.id
         WHERE e.statut = 'publie'
         GROUP BY e.id
         ORDER BY e.id DESC"
    );

    respond(200, [
        'success' => true,
        'items' => $s->fetchAll()
    ]);
}

// Consulter une enquête
if ($res === 'enquetes' && $method === 'GET' && $id !== null) {

    $s = $db->prepare(
        'SELECT id, titre, description, statut, auteur_id
         FROM enquetes
         WHERE id = ?'
    );

    $s->execute([$id]);

    $e = $s->fetch();

    if (!$e) {
        respond(404, [
            'success' => false,
            'message' => 'Introuvable'
        ]);
    }

    $u = $_SESSION['user'] ?? null;

    $owner = $u &&
        (int) $e['auteur_id'] === (int) $u['id'];

    if ($e['statut'] !== 'publie' && !$owner) {
        respond(403, [
            'success' => false,
            'message' => 'Enquête non publiée'
        ]);
    }

    $s = $db->prepare(
        'SELECT id, texte
         FROM indices
         WHERE enquete_id = ?'
    );

    $s->execute([$id]);

    $e['indices'] = $s->fetchAll();

    $s = $db->prepare(
        'SELECT id, texte
         FROM hypotheses
         WHERE enquete_id = ?'
    );

    $s->execute([$id]);

    $e['hypotheses'] = $s->fetchAll();

    respond(200, [
        'success' => true,
        'item' => $e
    ]);
}

// Liste des enquêtes du créateur
if ($res === 'mes-enquetes' && $method === 'GET') {

    $u = creator();

    $s = $db->prepare(
        'SELECT id, titre, description, statut
         FROM enquetes
         WHERE auteur_id = ?
         ORDER BY id DESC'
    );

    $s->execute([$u['id']]);

    respond(200, [
        'success' => true,
        'items' => $s->fetchAll()
    ]);
}

// Opérations réservées aux créateurs
if ($res === 'enquetes') {

    $u = creator();

    // Créer une enquête
    if ($method === 'POST' && $id === null) {

        $d = input();

        required($d, ['titre', 'description']);

        $s = $db->prepare(
            'INSERT INTO enquetes
             (auteur_id, titre, description)
             VALUES (?, ?, ?)'
        );

        $s->execute([
            $u['id'],
            trim($d['titre']),
            trim($d['description'])
        ]);

        respond(201, [
            'success' => true,
            'id' => (int) $db->lastInsertId()
        ]);
    }

    if (!$id) {
        respond(404, [
            'success' => false,
            'message' => 'Route inconnue'
        ]);
    }

    owned($db, $id, $u);

    // Modifier une enquête ou son statut
    if ($method === 'PUT') {

        $d = input();

        required($d, [
            'titre',
            'description',
            'statut'
        ]);

        if (!in_array(
            $d['statut'],
            ['brouillon', 'publie'],
            true
        )) {
            respond(422, [
                'success' => false,
                'errors' => [
                    'statut' => 'Statut invalide'
                ]
            ]);
        }

        // Vérification avant publication
        if ($d['statut'] === 'publie') {

            $s = $db->prepare(
                'SELECT
                    (SELECT COUNT(*)
                     FROM indices
                     WHERE enquete_id = ?) AS ni,
                    (SELECT COUNT(*)
                     FROM hypotheses
                     WHERE enquete_id = ?
                     AND correcte = 1) AS nh'
            );

            $s->execute([$id, $id]);

            $c = $s->fetch();

            if (!$c['ni'] || !$c['nh']) {
                respond(422, [
                    'success' => false,
                    'errors' => [
                        'statut' =>
                            'Ajoutez un indice et une hypothèse correcte avant publication'
                    ]
                ]);
            }
        }

        $s = $db->prepare(
            'UPDATE enquetes
             SET titre = ?,
                 description = ?,
                 statut = ?
             WHERE id = ?'
        );

        $s->execute([
            trim($d['titre']),
            trim($d['description']),
            $d['statut'],
            $id
        ]);

        respond(200, [
            'success' => true
        ]);
    }

    // Supprimer une enquête
    if ($method === 'DELETE') {

        $s = $db->prepare(
            'DELETE FROM enquetes WHERE id = ?'
        );

        $s->execute([$id]);

        respond(200, [
            'success' => true
        ]);
    }

    respond(405, [
        'success' => false,
        'message' => 'Méthode non autorisée'
    ]);
}
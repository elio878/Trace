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

    // PREUVES
    if ($res === 'preuves') {
        require __DIR__ . '/routes/preuves.php';
    }

    // TENTATIVES ET SCORES
    if ($res === 'tentatives') {
        require __DIR__ . '/routes/tentatives.php';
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
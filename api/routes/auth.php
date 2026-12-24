<?php
declare(strict_types=1);

// Routes d'authentification de TRACE

if ($res === 'auth') {

    // Vérifier la session
    if ($path === 'auth/me' && $method === 'GET') {
        respond(200, [
            'success' => true,
            'user' => $_SESSION['user'] ?? null
        ]);
    }

    // Déconnexion
    if ($path === 'auth/logout' && $method === 'POST') {

        $_SESSION = [];
        session_destroy();

        respond(200, [
            'success' => true
        ]);
    }

    if ($method !== 'POST') {
        respond(405, [
            'success' => false,
            'message' => 'Méthode non autorisée'
        ]);
    }

    $d = input();

    required(
        $d,
        $path === 'auth/register'
            ? ['name', 'email', 'password', 'role']
            : ['email', 'password']
    );

    // Inscription
    if ($path === 'auth/register') {

        $errors = [];

        if (!filter_var($d['email'], FILTER_VALIDATE_EMAIL)) {
            $errors['email'] = 'Courriel invalide';
        }

        if (strlen($d['password']) < 8) {
            $errors['password'] = '8 caractères minimum';
        }

        if (!in_array(
            $d['role'],
            ['joueur', 'createur'],
            true
        )) {
            $errors['role'] = 'Rôle invalide';
        }

        if ($errors) {
            respond(422, [
                'success' => false,
                'errors' => $errors
            ]);
        }

        try {

            $s = $db->prepare(
                'INSERT INTO users
                (name, email, password_hash, role)
                VALUES (?, ?, ?, ?)'
            );

            $s->execute([
                trim($d['name']),
                strtolower(trim($d['email'])),
                password_hash(
                    $d['password'],
                    PASSWORD_DEFAULT
                ),
                $d['role']
            ]);

        } catch (PDOException $e) {

            if ($e->getCode() === '23000') {
                respond(422, [
                    'success' => false,
                    'errors' => [
                        'email' => 'Courriel déjà utilisé'
                    ]
                ]);
            }

            throw $e;
        }

        session_regenerate_id(true);

        $_SESSION['user'] = [
            'id' => (int) $db->lastInsertId(),
            'name' => $d['name'],
            'role' => $d['role']
        ];

        respond(201, [
            'success' => true,
            'user' => $_SESSION['user']
        ]);
    }

    // Connexion
    if ($path === 'auth/login') {

        $s = $db->prepare(
            'SELECT * FROM users WHERE email = ?'
        );

        $s->execute([
            strtolower(trim($d['email']))
        ]);

        $u = $s->fetch();

        if (
            !$u ||
            !password_verify(
                $d['password'],
                $u['password_hash']
            )
        ) {
            respond(401, [
                'success' => false,
                'message' => 'Identifiants incorrects'
            ]);
        }

        session_regenerate_id(true);

        $_SESSION['user'] = [
            'id' => (int) $u['id'],
            'name' => $u['name'],
            'role' => $u['role']
        ];

        respond(200, [
            'success' => true,
            'user' => $_SESSION['user']
        ]);
    }

    respond(404, [
        'success' => false,
        'message' => 'Route inconnue'
    ]);
}
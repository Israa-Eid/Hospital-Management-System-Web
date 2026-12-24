
<?php

require_once __DIR__ . '/../config/common.php';

safe_run(function () {

    method('GET', 'POST');

    // GET: Return current logged-in user
    if ($_SERVER['REQUEST_METHOD'] === 'GET') {

        $u = current_user();

        reply(200, [
            'user' => $u,
            'csrf' => $_SESSION['csrf']
        ]);
    }

    // POST: Read request data
    $d = payload();

    required($d, ['action']);

    // LOGIN
    if ($d['action'] === 'login') {

        required($d, [
            'username',
            'password'
        ]);

        $rows = query_all(
            db(),
            'SELECT
                UserID,
                Username,
                PasswordHash,
                FullName,
                Role,
                IsActive,
                DoctorID
             FROM Users
             WHERE Username = ?',
            's',
            [trim($d['username'])]
        );

        if (
            !$rows ||
            !(int)$rows[0]['IsActive'] ||
            !password_verify(
                $d['password'],
                $rows[0]['PasswordHash']
            )
        ) {
            reply(401, [
                'error' => 'Invalid credentials or inactive account'
            ]);
        }

        // Regenerate session ID after successful login
        session_regenerate_id(true);

        // Clear previous session data
        $_SESSION = [];

        $r = $rows[0];

        // Store authenticated user
        $_SESSION['user'] = [
            'id' => (int)$r['UserID'],
            'name' => $r['FullName'],
            'role' => $r['Role'],
            'username' => $r['Username'],
            'doctor_id' => $r['DoctorID'] !== null
                ? (int)$r['DoctorID']
                : null
        ];

        // Generate CSRF token
        $_SESSION['csrf'] = bin2hex(
            random_bytes(24)
        );

        reply(200, [
            'user' => $_SESSION['user'],
            'csrf' => $_SESSION['csrf']
        ]);
    }

    // LOGOUT
    if ($d['action'] === 'logout') {

        current_user();
        csrf();

        $_SESSION = [];

        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();

            setcookie(
                session_name(),
                '',
                [
                    'expires' => time() - 42000,
                    'path' => $params['path'],
                    'domain' => $params['domain'],
                    'secure' => $params['secure'],
                    'httponly' => $params['httponly'],
                    'samesite' => $params['samesite']
                ]
            );
        }

        session_destroy();

        reply(200, [
            'message' => 'Logged out'
        ]);
    }

    reply(400, [
        'error' => 'Unknown action'
    ]);

});

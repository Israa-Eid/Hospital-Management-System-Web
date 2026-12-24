
<?php

require_once __DIR__ . '/../config/common.php';

safe_run(function () {

    allow('Administrator');

    method('GET', 'POST');

    $c = db();

    // GET: List doctors for account creation
    if (
        $_SERVER['REQUEST_METHOD'] === 'GET' &&
        ($_GET['list'] ?? '') === 'doctors'
    ) {

        $doctors = query_all(
            $c,
            'SELECT
                d.DoctorID,
                CONCAT(d.FirstName, " ", d.LastName) AS DoctorName
             FROM Doctor d
             ORDER BY d.FirstName, d.LastName'
        );

        reply(200, [
            'data' => $doctors
        ]);
    }

    // GET: List users
    if ($_SERVER['REQUEST_METHOD'] === 'GET') {

        reply(200, [
            'data' => query_all(
                $c,
                'SELECT
                    UserID,
                    Username,
                    FullName,
                    Role,
                    IsActive,
                    CreatedAt
                 FROM Users
                 ORDER BY UserID DESC'
            )
        ]);
    }

    csrf();

    $d = payload();

    required($d, ['action']);

    // CREATE USER
    if ($d['action'] === 'create') {

        required($d, [
            'Username',
            'FullName',
            'Role',
            'Password'
        ]);

        if (!in_array(
            $d['Role'],
            ['Administrator', 'Receptionist', 'Doctor'],
            true
        )) {
            reply(422, [
                'error' => 'Invalid role'
            ]);
        }

        if (
            strlen($d['Password']) < 10 ||
            !preg_match('/[A-Z]/', $d['Password']) ||
            !preg_match('/[a-z]/', $d['Password']) ||
            !preg_match('/[0-9]/', $d['Password']) ||
            !preg_match('/[^A-Za-z0-9]/', $d['Password'])
        ) {
            reply(422, [
                'error' => 'Password must contain at least 10 characters, an uppercase letter, a lowercase letter, a number, and a special character.'
            ]);
        }

        $username = trim($d['Username']);
        $fullName = trim($d['FullName']);
        $role = $d['Role'];

        if ($username === '' || $fullName === '') {
            reply(422, [
                'error' => 'Username and full name are required'
            ]);
        }

        $passwordHash = password_hash(
            $d['Password'],
            PASSWORD_DEFAULT
        );

        // Doctor account
        if ($role === 'Doctor') {

            $doctorValue = (string)($d['DoctorID'] ?? '');

            if (
                !ctype_digit($doctorValue) ||
                (int)$doctorValue <= 0
            ) {
                reply(422, [
                    'error' => 'Please select a valid doctor'
                ]);
            }

            $doctorId = (int)$doctorValue;

            // Verify doctor exists
            $doctor = query_all(
                $c,
                'SELECT DoctorID
                 FROM Doctor
                 WHERE DoctorID = ?',
                'i',
                [$doctorId]
            );

            if (!$doctor) {
                reply(422, [
                    'error' => 'Selected doctor does not exist'
                ]);
            }

            // Prevent multiple accounts for one doctor
            $existing = query_all(
                $c,
                'SELECT UserID
                 FROM Users
                 WHERE DoctorID = ?',
                'i',
                [$doctorId]
            );

            if ($existing) {
                reply(422, [
                    'error' => 'This doctor already has a user account'
                ]);
            }

            run_stmt(
                $c,
                'INSERT INTO Users
                 (Username, PasswordHash, FullName, Role, IsActive, DoctorID)
                 VALUES (?, ?, ?, ?, 1, ?)',
                'ssssi',
                [
                    $username,
                    $passwordHash,
                    $fullName,
                    $role,
                    $doctorId
                ]
            );

            reply(201, [
                'message' => 'Doctor account created successfully'
            ]);
        }

        // Administrator / Receptionist accounts
        run_stmt(
            $c,
            'INSERT INTO Users
             (Username, PasswordHash, FullName, Role, IsActive)
             VALUES (?, ?, ?, ?, 1)',
            'ssss',
            [
                $username,
                $passwordHash,
                $fullName,
                $role
            ]
        );

        reply(201, [
            'message' => 'Account created'
        ]);
    }

    // UPDATE USER
    if ($d['action'] === 'update') {

        required($d, [
            'id',
            'FullName',
            'Role',
            'IsActive'
        ]);

        $userId = filter_var(
            $d['id'],
            FILTER_VALIDATE_INT
        );

        if ($userId === false || $userId <= 0) {
            reply(422, [
                'error' => 'Invalid user ID'
            ]);
        }

        $fullName = trim($d['FullName']);

        if ($fullName === '') {
            reply(422, [
                'error' => 'Full name is required'
            ]);
        }

        if (!in_array(
            $d['Role'],
            ['Administrator', 'Receptionist', 'Doctor'],
            true
        )) {
            reply(422, [
                'error' => 'Invalid role'
            ]);
        }

        if (!in_array((string)$d['IsActive'], ['0', '1'], true)) {
            reply(422, [
                'error' => 'Invalid account status'
            ]);
        }

        $newRole = $d['Role'];
        $isActive = (int)$d['IsActive'];

        if (
            $userId === (int)$_SESSION['user']['id'] &&
            !$isActive
        ) {
            reply(422, [
                'error' => 'Cannot deactivate your own account'
            ]);
        }

        // Check existing user
        $existingUser = query_all(
            $c,
            'SELECT Role, IsActive
             FROM Users
             WHERE UserID = ?',
            'i',
            [$userId]
        );

        if (!$existingUser) {
            reply(404, [
                'error' => 'User not found'
            ]);
        }

        $currentRole = $existingUser[0]['Role'];

        // Prevent changing doctor mapping through this action
        if (
            ($currentRole === 'Doctor' && $newRole !== 'Doctor') ||
            ($currentRole !== 'Doctor' && $newRole === 'Doctor')
        ) {
            reply(422, [
                'error' => 'Doctor role changes require DoctorID mapping'
            ]);
        }

        // Prevent deactivating the last active administrator
        if (
            $currentRole === 'Administrator' &&
            $isActive === 0 &&
            (int)$existingUser[0]['IsActive'] === 1
        ) {

            $activeAdmins = query_all(
                $c,
                'SELECT UserID
                 FROM Users
                 WHERE Role = ?
                   AND IsActive = 1',
                's',
                ['Administrator']
            );

            if (count($activeAdmins) <= 1) {
                reply(422, [
                    'error' => 'Cannot deactivate the last active administrator'
                ]);
            }
        }

        run_stmt(
            $c,
            'UPDATE Users
             SET FullName = ?,
                 Role = ?,
                 IsActive = ?
             WHERE UserID = ?',
            'ssii',
            [
                $fullName,
                $newRole,
                $isActive,
                $userId
            ]
        );

        reply(200, [
            'message' => 'Account updated'
        ]);
    }

    // RESET PASSWORD
    if ($d['action'] === 'reset') {

        required($d, [
            'id',
            'Password'
        ]);

        $userId = filter_var(
            $d['id'],
            FILTER_VALIDATE_INT
        );

        if ($userId === false || $userId <= 0) {
            reply(422, [
                'error' => 'Invalid user ID'
            ]);
        }

        $password = $d['Password'];

        if (
            strlen($password) < 10 ||
            !preg_match('/[A-Z]/', $password) ||
            !preg_match('/[a-z]/', $password) ||
            !preg_match('/[0-9]/', $password) ||
            !preg_match('/[^A-Za-z0-9]/', $password)
        ) {
            reply(422, [
                'error' => 'Password must contain at least 10 characters, an uppercase letter, a lowercase letter, a number, and a special character.'
            ]);
        }

        $existing = query_all(
            $c,
            'SELECT UserID
             FROM Users
             WHERE UserID = ?',
            'i',
            [$userId]
        );

        if (!$existing) {
            reply(404, [
                'error' => 'User not found'
            ]);
        }

        $passwordHash = password_hash(
            $password,
            PASSWORD_DEFAULT
        );

        run_stmt(
            $c,
            'UPDATE Users
             SET PasswordHash = ?
             WHERE UserID = ?',
            'si',
            [
                $passwordHash,
                $userId
            ]
        );

        reply(200, [
            'message' => 'Password reset'
        ]);
    }

    reply(400, [
        'error' => 'Unknown action'
    ]);

});


<?php

require_once __DIR__ . '/../config/common.php';

safe_run(function () {

    $u = allow('Administrator', 'Receptionist', 'Doctor');

    method('GET', 'POST');

    $c = db();

    // GET PATIENTS
    if ($_SERVER['REQUEST_METHOD'] === 'GET') {

        $q = trim($_GET['q'] ?? '');

        // Doctors can only see patients linked to their appointments
        if ($u['role'] === 'Doctor') {

            $doctorId = (int)($u['doctor_id'] ?? 0);

            if ($doctorId <= 0) {
                reply(403, [
                    'error' => 'No doctor profile linked to this account'
                ]);
            }

            $like = '%' . $q . '%';

            $rows = query_all(
                $c,
                'SELECT DISTINCT p.*
                 FROM Patient p
                 INNER JOIN Appointment a
                     ON a.PatientID = p.PatientID
                 WHERE a.DoctorID = ?
                   AND (
                       CAST(p.PatientID AS CHAR) LIKE ?
                       OR CONCAT(p.FirstName, " ", p.LastName) LIKE ?
                   )
                 ORDER BY p.PatientID DESC
                 LIMIT 100',
                'iss',
                [$doctorId, $like, $like]
            );

            reply(200, [
                'data' => $rows
            ]);
        }

        // Administrator and Receptionist can see all patients
        $like = '%' . $q . '%';

        $rows = query_all(
            $c,
            'SELECT * FROM Patient
             WHERE CAST(PatientID AS CHAR) LIKE ?
                OR CONCAT(FirstName, " ", LastName) LIKE ?
             ORDER BY PatientID DESC
             LIMIT 100',
            'ss',
            [$like, $like]
        );

        reply(200, [
            'data' => $rows
        ]);
    }

    // Only Administrator and Receptionist can modify patients
    allow('Administrator', 'Receptionist');

    csrf();

    $d = payload();

    required($d, ['action']);

    // DELETE PATIENT
    if ($d['action'] === 'delete') {

        allow('Administrator');

        required($d, ['id']);

        $patientId = filter_var(
            $d['id'],
            FILTER_VALIDATE_INT
        );

        if ($patientId === false || $patientId <= 0) {
            reply(422, [
                'error' => 'Invalid patient ID'
            ]);
        }

        $n = run_stmt(
            $c,
            'DELETE FROM Patient WHERE PatientID = ?',
            'i',
            [$patientId]
        );

        reply(
            $n ? 200 : 404,
            [
                'message' => $n ? 'Deleted' : 'Not found'
            ]
        );
    }

    // VALIDATE PATIENT DATA
    required($d, [
        'FirstName',
        'LastName',
        'DateOfBirth',
        'Gender'
    ]);

    // VALIDATE ACTION
    if (!in_array($d['action'], ['create', 'update'], true)) {
        reply(400, [
            'error' => 'Unknown action'
        ]);
    }

    // VALIDATE PATIENT ID
    $patientId = 0;

    if ($d['action'] === 'update') {

        required($d, ['id']);

        $patientId = filter_var(
            $d['id'],
            FILTER_VALIDATE_INT
        );

        if ($patientId === false || $patientId <= 0) {
            reply(422, [
                'error' => 'Invalid patient ID'
            ]);
        }

        // Check whether patient exists
        $existing = query_all(
            $c,
            'SELECT PatientID
             FROM Patient
             WHERE PatientID = ?',
            'i',
            [$patientId]
        );

        if (!$existing) {
            reply(404, [
                'error' => 'Patient not found'
            ]);
        }
    }

    // VALIDATE GENDER
    if (!in_array(
        $d['Gender'],
        ['Male', 'Female', 'Other'],
        true
    )) {
        reply(422, [
            'error' => 'Invalid gender'
        ]);
    }

    // VALIDATE DATE OF BIRTH
    $date = DateTimeImmutable::createFromFormat(
        '!Y-m-d',
        $d['DateOfBirth']
    );

    if (
        !$date ||
        $date->format('Y-m-d') !== $d['DateOfBirth'] ||
        $date > new DateTimeImmutable('today')
    ) {
        reply(422, [
            'error' => 'Invalid birth date'
        ]);
    }

    // VALIDATE EMAIL
    $email = trim($d['Email'] ?? '');

    if (
        $email !== '' &&
        !filter_var($email, FILTER_VALIDATE_EMAIL)
    ) {
        reply(422, [
            'error' => 'Invalid email'
        ]);
    }

    // VALIDATE BLOOD TYPE
    $blood = $d['BloodType'] ?? '';

    if (
        $blood !== '' &&
        !in_array(
            $blood,
            ['A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-'],
            true
        )
    ) {
        reply(422, [
            'error' => 'Invalid blood type'
        ]);
    }

    // VALIDATE PHONE NUMBER
    $phone = trim($d['Phone'] ?? '');

    $digits = str_replace('-', '', $phone);

    if (!preg_match('/^[0-9]{10}$/', $digits)) {
        reply(422, [
            'error' => 'Phone number must contain exactly 10 digits'
        ]);
    }

    // FORMAT PHONE NUMBER
    $phone = substr($digits, 0, 3) . '-' .
             substr($digits, 3, 3) . '-' .
             substr($digits, 6, 4);

    // CHECK DUPLICATE PHONE
    $duplicatePhone = query_all(
        $c,
        'SELECT PatientID
         FROM Patient
         WHERE REPLACE(Phone, "-", "") = ?
           AND PatientID <> ?
         LIMIT 1',
        'si',
        [$digits, $patientId]
    );

    if (!empty($duplicatePhone)) {
        reply(409, [
            'error' => 'This phone number is already used by another patient.'
        ]);
    }

    // PREPARE PATIENT DATA
    $vals = [
        trim($d['FirstName']),
        trim($d['LastName']),
        $d['DateOfBirth'],
        $d['Gender'],
        $phone,
        $email ?: null,
        trim($d['Address'] ?? ''),
        $blood ?: null
    ];

    // CREATE PATIENT
    if ($d['action'] === 'create') {

        run_stmt(
            $c,
            'INSERT INTO Patient
             (FirstName, LastName, DateOfBirth, Gender, Phone, Email, Address, BloodType)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?)',
            'ssssssss',
            $vals
        );

        reply(201, [
            'message' => 'Patient created',
            'id' => mysqli_insert_id($c)
        ]);
    }

    // UPDATE PATIENT
    if ($d['action'] === 'update') {

        $n = run_stmt(
            $c,
            'UPDATE Patient
             SET FirstName = ?,
                 LastName = ?,
                 DateOfBirth = ?,
                 Gender = ?,
                 Phone = ?,
                 Email = ?,
                 Address = ?,
                 BloodType = ?
             WHERE PatientID = ?',
            'ssssssssi',
            [...$vals, $patientId]
        );

        reply(200, [
            'message' => 'Patient updated',
            'affected' => $n
        ]);
    }

});

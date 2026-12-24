<?php

require_once __DIR__ . '/../config/common.php';

safe_run(function () {

    $u = allow('Administrator', 'Doctor');
    method('GET', 'POST');

    $c = db();

    $isDoctor = $u['role'] === 'Doctor';
    $doctorId = (int)($u['doctor_id'] ?? 0);

    if ($isDoctor && $doctorId <= 0) {
        reply(403, [
            'error' => 'No doctor profile linked to this account'
        ]);
    }

    // GET: Search and retrieve medical records
    if ($_SERVER['REQUEST_METHOD'] === 'GET') {

        $q = trim($_GET['q'] ?? '');
        $like = '%' . $q . '%';

        $sql = 'SELECT
                    m.*,
                    CONCAT(p.FirstName, " ", p.LastName) AS PatientName,
                    CONCAT(d.FirstName, " ", d.LastName) AS DoctorName
                FROM MedicalRecord m
                JOIN Patient p ON p.PatientID = m.PatientID
                JOIN Doctor d ON d.DoctorID = m.DoctorID
                JOIN Appointment a
                    ON a.AppointmentID = m.AppointmentID
                    AND a.PatientID = m.PatientID
                    AND a.DoctorID = m.DoctorID
                WHERE (
                    CAST(m.RecordID AS CHAR) LIKE ?
                    OR CAST(m.AppointmentID AS CHAR) LIKE ?
                    OR CONCAT(p.FirstName, " ", p.LastName) LIKE ?
                    OR CONCAT(d.FirstName, " ", d.LastName) LIKE ?
                    OR m.Diagnosis LIKE ?
                    OR m.Treatment LIKE ?
                )';

        $types = 'ssssss';

        $params = [
            $like, $like, $like,
            $like, $like, $like
        ];

        // Doctors can only access their own records
        if ($isDoctor) {
            $sql .= ' AND m.DoctorID = ?';
            $types .= 'i';
            $params[] = $doctorId;
        }

        $sql .= ' ORDER BY m.RecordDate DESC,
                           m.RecordID DESC';

        $rows = query_all(
            $c,
            $sql,
            $types,
            $params
        );

        reply(200, ['data' => $rows]);
    }

    // Protect all modification requests
    csrf();

    $d = payload();

    required($d, ['action']);

    $action = $d['action'];

    if (!in_array(
        $action,
        ['create', 'update', 'delete'],
        true
    )) {
        reply(400, ['error' => 'Unknown action']);
    }

    // Validate record ID for update and delete
    $recordId = 0;
    $existing = null;

    if ($action !== 'create') {

        $recordId = filter_var(
            $d['id'] ?? null,
            FILTER_VALIDATE_INT
        );

        if (!$recordId || $recordId <= 0) {
            reply(422, ['error' => 'Invalid record ID']);
        }

        $rows = query_all(
            $c,
            'SELECT m.*
             FROM MedicalRecord m
             JOIN Appointment a
                ON a.AppointmentID = m.AppointmentID
                AND a.PatientID = m.PatientID
                AND a.DoctorID = m.DoctorID
             WHERE m.RecordID = ?',
            'i',
            [$recordId]
        );

        if (!$rows) {
            reply(404, ['error' => 'Record not found']);
        }

        $existing = $rows[0];

        if (
            $isDoctor &&
            (int)$existing['DoctorID'] !== $doctorId
        ) {
            reply(403, ['error' => 'Permission denied']);
        }
    }

    // DELETE: Administrator only
    if ($action === 'delete') {

        allow('Administrator');

        run_stmt(
            $c,
            'DELETE FROM MedicalRecord
             WHERE RecordID = ?',
            'i',
            [$recordId]
        );

        reply(200, [
            'message' => 'Medical record deleted'
        ]);
    }

    // Validate medical information
    $fields = [
        'Symptoms',
        'Diagnosis',
        'Treatment',
        'Notes'
    ];

    foreach ($fields as $field) {

        if (
            isset($d[$field]) &&
            !is_string($d[$field])
        ) {
            reply(422, [
                'error' => "Invalid field: $field"
            ]);
        }

        $d[$field] = trim($d[$field] ?? '');

        if (strlen($d[$field]) > 10000) {
            reply(422, [
                'error' => "$field is too long"
            ]);
        }
    }

    required($d, ['Diagnosis', 'Treatment']);

    // CREATE
    if ($action === 'create') {

        $appointmentId = filter_var(
            $d['AppointmentID'] ?? null,
            FILTER_VALIDATE_INT
        );

        if (!$appointmentId || $appointmentId <= 0) {
            reply(422, [
                'error' => 'Invalid appointment ID'
            ]);
        }

        // Insert directly from the authorized appointment.
        // Never trust PatientID or DoctorID from the browser.

        $sql = 'INSERT INTO MedicalRecord
                    (
                        PatientID,
                        DoctorID,
                        AppointmentID,
                        RecordDate,
                        Symptoms,
                        Diagnosis,
                        Treatment,
                        Notes
                    )
                SELECT
                    a.PatientID,
                    a.DoctorID,
                    a.AppointmentID,
                    CURRENT_DATE(),
                    ?, ?, ?, ?
                FROM Appointment a
                WHERE a.AppointmentID = ?
                  AND a.Status = "Completed"';

        $types = 'ssssi';

        $params = [
            $d['Symptoms'],
            $d['Diagnosis'],
            $d['Treatment'],
            $d['Notes'],
            $appointmentId
        ];

        if ($isDoctor) {
            $sql .= ' AND a.DoctorID = ?';
            $types .= 'i';
            $params[] = $doctorId;
        }

        $n = run_stmt(
            $c,
            $sql,
            $types,
            $params
        );

        if (!$n) {
            reply(403, [
                'error' => 'Appointment unavailable, unauthorized or not completed'
            ]);
        }

        reply(201, [
            'message' => 'Medical record created',
            'id' => mysqli_insert_id($c)
        ]);
    }

    // UPDATE: Medical information only
    // Patient, doctor and appointment cannot be reassigned.

    $sql = 'UPDATE MedicalRecord m
            JOIN Appointment a
                ON a.AppointmentID = m.AppointmentID
                AND a.PatientID = m.PatientID
                AND a.DoctorID = m.DoctorID
            SET m.Symptoms = ?,
                m.Diagnosis = ?,
                m.Treatment = ?,
                m.Notes = ?
            WHERE m.RecordID = ?';

    $types = 'ssssi';

    $params = [
        $d['Symptoms'],
        $d['Diagnosis'],
        $d['Treatment'],
        $d['Notes'],
        $recordId
    ];

    if ($isDoctor) {
        $sql .= ' AND m.DoctorID = ?';
        $types .= 'i';
        $params[] = $doctorId;
    }

    run_stmt(
        $c,
        $sql,
        $types,
        $params
    );

    reply(200, [
        'message' => 'Medical record updated'
    ]);

});
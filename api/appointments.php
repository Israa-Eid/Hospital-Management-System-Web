
<?php
require_once __DIR__ . '/../config/common.php';

safe_run(function () {

    $u = allow('Administrator', 'Receptionist', 'Doctor');
    method('GET', 'POST');

    $c = db();

    // GET: Retrieve appointments
    if ($_SERVER['REQUEST_METHOD'] === 'GET') {

        // Doctors can only see their own appointments
        if ($u['role'] === 'Doctor') {

            $doctorId = (int)($u['doctor_id'] ?? 0);

            if ($doctorId <= 0) {
                reply(403, [
                    'error' => 'No doctor profile linked to this account'
                ]);
            }

            $q = trim($_GET['q'] ?? '');
            $like = '%' . $q . '%';

            $rows = query_all(
                $c,
                'SELECT
                    a.*,
                    CONCAT(p.FirstName, " ", p.LastName) AS PatientName,
                    CONCAT(d.FirstName, " ", d.LastName) AS DoctorName
                 FROM Appointment a
                 JOIN Patient p ON p.PatientID = a.PatientID
                 JOIN Doctor d ON d.DoctorID = a.DoctorID
                 WHERE a.DoctorID = ?
                   AND (
                       CAST(a.AppointmentID AS CHAR) LIKE ?
                       OR CONCAT(p.FirstName, " ", p.LastName) LIKE ?
                       OR CONCAT(d.FirstName, " ", d.LastName) LIKE ?
                       OR CAST(a.AppointmentDate AS CHAR) LIKE ?
                       OR a.Status LIKE ?
                   )
                 ORDER BY a.AppointmentDate DESC
                 LIMIT 100',
                'isssss',
                [$doctorId, $like, $like, $like, $like, $like]
            );

            reply(200, ['data' => $rows]);
        }

        // Administrator and Receptionist can see all appointments
        $q = trim($_GET['q'] ?? '');
        $like = '%' . $q . '%';

        $rows = query_all(
            $c,
            'SELECT
                a.*,
                CONCAT(p.FirstName, " ", p.LastName) AS PatientName,
                CONCAT(d.FirstName, " ", d.LastName) AS DoctorName
             FROM Appointment a
             JOIN Patient p ON p.PatientID = a.PatientID
             JOIN Doctor d ON d.DoctorID = a.DoctorID
             WHERE CAST(a.AppointmentID AS CHAR) LIKE ?
                OR CONCAT(p.FirstName, " ", p.LastName) LIKE ?
                OR CONCAT(d.FirstName, " ", d.LastName) LIKE ?
                OR CAST(a.AppointmentDate AS CHAR) LIKE ?
                OR a.Status LIKE ?
             ORDER BY a.AppointmentDate DESC
             LIMIT 100',
            'sssss',
            [$like, $like, $like, $like, $like]
        );

        reply(200, ['data' => $rows]);
    }

    // POST: Only Administrator and Receptionist can modify appointments
    allow('Administrator', 'Receptionist');

    csrf();

    $d = payload();

    required($d, ['action']);

    // Delete appointment (Administrator only)
    if ($d['action'] === 'delete') {

        allow('Administrator');

        required($d, ['id']);

        $n = run_stmt(
            $c,
            'DELETE FROM Appointment WHERE AppointmentID = ?',
            'i',
            [(int)$d['id']]
        );

        reply(
            $n ? 200 : 404,
            ['message' => $n ? 'Deleted' : 'Not found']
        );
    }

    // Validate required appointment fields
    required($d, [
        'PatientID',
        'DoctorID',
        'AppointmentDate',
        'Status'
    ]);

    // Validate patient and doctor IDs
    if (
        !filter_var($d['PatientID'], FILTER_VALIDATE_INT) ||
        (int)$d['PatientID'] <= 0 ||
        !filter_var($d['DoctorID'], FILTER_VALIDATE_INT) ||
        (int)$d['DoctorID'] <= 0
    ) {
        reply(422, [
            'error' => 'Invalid patient or doctor ID'
        ]);
    }

    // Validate appointment status
    $allowedStatuses = [
        'Scheduled',
        'Completed',
        'Cancelled'
    ];

    if (!in_array($d['Status'], $allowedStatuses, true)) {
        reply(422, [
            'error' => 'Invalid appointment status'
        ]);
    }

    // Validate appointment date
    $dateText = str_replace(
        'T',
        ' ',
        trim($d['AppointmentDate'])
    );

    $date = DateTimeImmutable::createFromFormat(
        '!Y-m-d H:i:s',
        $dateText
    );

    if (!$date) {
        $date = DateTimeImmutable::createFromFormat(
            '!Y-m-d H:i',
            $dateText
        );
    }

    $errors = DateTimeImmutable::getLastErrors();

    if (
        !$date ||
        ($errors !== false &&
            (
                $errors['warning_count'] > 0 ||
                $errors['error_count'] > 0
            ))
    ) {
        reply(422, [
            'error' => 'Invalid appointment date'
        ]);
    }

    // Prepare appointment values
    $vals = [
        (int)$d['PatientID'],
        (int)$d['DoctorID'],
        $date->format('Y-m-d H:i:s'),
        trim($d['Reason'] ?? ''),
        $d['Status']
    ];

    // Create appointment
    if ($d['action'] === 'create') {

        run_stmt(
            $c,
            'INSERT INTO Appointment
                (PatientID, DoctorID, AppointmentDate, Reason, Status)
             VALUES (?, ?, ?, ?, ?)',
            'iisss',
            $vals
        );

        reply(201, [
            'message' => 'Appointment created',
            'id' => mysqli_insert_id($c)
        ]);
    }

    // Update appointment
    if ($d['action'] === 'update') {

        required($d, ['id']);

        $appointmentId = (int)$d['id'];

        $n = run_stmt(
            $c,
            'UPDATE Appointment
             SET PatientID = ?,
                 DoctorID = ?,
                 AppointmentDate = ?,
                 Reason = ?,
                 Status = ?
             WHERE AppointmentID = ?',
            'iisssi',
            [...$vals, $appointmentId]
        );

        // Check whether the appointment exists
        $check = query_all(
            $c,
            'SELECT AppointmentID
             FROM Appointment
             WHERE AppointmentID = ?',
            'i',
            [$appointmentId]
        );

        if (!$check) {
            reply(404, [
                'error' => 'Appointment not found'
            ]);
        }

        reply(200, [
            'message' => 'Appointment updated',
            'affected' => $n
        ]);
    }

    reply(400, [
        'error' => 'Unknown action'
    ]);

});

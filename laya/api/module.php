
<?php
require_once __DIR__.'/../../config/common.php';

safe_run(function() {
    $u = allow('Administrator', 'Receptionist', 'Doctor');
    method('GET', 'POST');
    $c = db();
    $resource = $_GET['resource'] ?? '';

    if ($_SERVER['REQUEST_METHOD'] === 'GET') {

        if ($resource === 'dashboard') {
            $counts = [];

            foreach ([
                'patients' => 'Patient',
                'doctors' => 'Doctor',
                'departments' => 'Department',
                'appointments' => 'Appointment'
            ] as $key => $table) {
                $counts[$key] = (int)query_all(
                    $c,
                    "SELECT COUNT(*) AS n FROM `$table`"
                )[0]['n'];
            }

            $counts['scheduled'] = (int)query_all(
                $c,
                "SELECT COUNT(*) AS n FROM Appointment WHERE Status='Scheduled'"
            )[0]['n'];

            $counts['completed'] = (int)query_all(
                $c,
                "SELECT COUNT(*) AS n FROM Appointment WHERE Status='Completed'"
            )[0]['n'];

            $counts['cancelled'] = (int)query_all(
                $c,
                "SELECT COUNT(*) AS n FROM Appointment WHERE Status='Cancelled'"
            )[0]['n'];

            $counts['byDepartment'] = query_all(
                $c,
                'SELECT d.DepartmentName, COUNT(doc.DoctorID) AS Total
                 FROM Department d
                 LEFT JOIN Doctor doc ON d.DepartmentID=doc.DepartmentID
                 GROUP BY d.DepartmentID,d.DepartmentName
                 ORDER BY d.DepartmentName'
            );

            reply(200, ['data' => $counts]);
        }

        if ($resource === 'departments') {
            $q = '%'.trim($_GET['q'] ?? '').'%';

            reply(200, [
                'data' => query_all(
                    $c,
                    'SELECT d.DepartmentID,d.DepartmentName,d.Location,d.Phone,
                            COUNT(doc.DoctorID) AS DoctorCount
                     FROM Department d
                     LEFT JOIN Doctor doc ON doc.DepartmentID=d.DepartmentID
                     WHERE d.DepartmentName LIKE ?
                        OR CAST(d.DepartmentID AS CHAR) LIKE ?
                        OR d.Location LIKE ?
                     GROUP BY d.DepartmentID,d.DepartmentName,d.Location,d.Phone
                     ORDER BY d.DepartmentID DESC',
                    'sss',
                    [$q,$q,$q]
                )
            ]);
        }

        if ($resource === 'doctors') {
            $q = '%'.trim($_GET['q'] ?? '').'%';

            reply(200, [
                'data' => query_all(
                    $c,
                    'SELECT doc.DoctorID,doc.FirstName,doc.LastName,
                            doc.Specialization,doc.Phone,doc.Email,
                            doc.DepartmentID,d.DepartmentName
                     FROM Doctor doc
                     JOIN Department d ON doc.DepartmentID=d.DepartmentID
                     WHERE CONCAT(doc.FirstName," ",doc.LastName) LIKE ?
                        OR doc.Specialization LIKE ?
                        OR d.DepartmentName LIKE ?
                        OR CAST(doc.DoctorID AS CHAR) LIKE ?
                     ORDER BY doc.DoctorID DESC',
                    'ssss',
                    [$q,$q,$q,$q]
                )
            ]);
        }

        reply(404, ['error' => 'Unknown resource']);
    }

    allow('Administrator', 'Receptionist');
   csrf();

$d = payload();
required($d, ['action']);

// Only Administrator can create, update or delete
// doctors and departments.
allow('Administrator');

    if (!in_array($resource, ['doctors', 'departments'], true)) {
        reply(404, ['error' => 'Unknown resource']);
    }

    if ($d['action'] === 'delete') {
        allow('Administrator');
        required($d, ['id']);

        $table = $resource === 'doctors' ? 'Doctor' : 'Department';
        $idcol = $resource === 'doctors' ? 'DoctorID' : 'DepartmentID';

        $n = run_stmt(
            $c,
            "DELETE FROM `$table` WHERE `$idcol`=?",
            'i',
            [(int)$d['id']]
        );

        reply($n ? 200 : 404, [
            'message' => $n ? 'Deleted' : 'Not found'
        ]);
    }

    // =========================
    // DEPARTMENTS
    // =========================

    if ($resource === 'departments') {

        required($d, ['DepartmentName']);

        $name = trim($d['DepartmentName']);
        $location = trim($d['Location'] ?? '');
        $phone = trim($d['Phone'] ?? '');

        if (
            strlen($name) > 100 ||
            strlen($location) > 100 ||
            strlen($phone) > 25
        ) {
            reply(422, ['error' => 'Field too long']);
        }

        if ($d['action'] === 'create') {
            run_stmt(
                $c,
                'INSERT INTO Department (DepartmentName,Location,Phone)
                 VALUES (?,?,?)',
                'sss',
                [$name,$location,$phone]
            );

            reply(201, ['message' => 'Department created']);
        }

        if ($d['action'] === 'update') {
            required($d, ['id']);

            $n = run_stmt(
                $c,
                'UPDATE Department
                 SET DepartmentName=?,Location=?,Phone=?
                 WHERE DepartmentID=?',
                'sssi',
                [$name,$location,$phone,(int)$d['id']]
            );

            reply(200, [
                'message' => 'Department updated',
                'affected' => $n
            ]);
        }

    } else {

        // =========================
        // DOCTORS
        // =========================

        required($d, [
            'FirstName',
            'LastName',
            'Specialization',
            'DepartmentID'
        ]);

        $first = trim($d['FirstName']);
        $last = trim($d['LastName']);
        $spec = trim($d['Specialization']);
        $phone = trim($d['Phone'] ?? '');
        $email = trim($d['Email'] ?? '');
        $dept = (int)$d['DepartmentID'];

        if (
            !$dept ||
            strlen($first) > 50 ||
            strlen($last) > 50 ||
            strlen($spec) > 100 ||
            strlen($phone) > 25 ||
            strlen($email) > 120
        ) {
            reply(422, ['error' => 'Invalid field values']);
        }

        // Validate phone number
        $digits = str_replace('-', '', $phone);

        if (!preg_match('/^[0-9]{10}$/', $digits)) {
            reply(422, [
                'error' => 'Phone number must contain exactly 10 digits'
            ]);
        }

        // Format phone number
        $phone = substr($digits, 0, 3) . '-' .
                 substr($digits, 3, 3) . '-' .
                 substr($digits, 6, 4);

        // Validate email
        if (
            $email !== '' &&
            !filter_var($email, FILTER_VALIDATE_EMAIL)
        ) {
            reply(422, ['error' => 'Invalid email address']);
        }

        // Validate action and ID before checking duplicates
        if (!in_array($d['action'], ['create', 'update'], true)) {
            reply(400, ['error' => 'Unknown action']);
        }

        $doctorId = 0;

        if ($d['action'] === 'update') {
            required($d, ['id']);
            $doctorId = (int)$d['id'];

            if ($doctorId <= 0) {
                reply(422, ['error' => 'Invalid doctor ID']);
            }
        }

        // =========================
        // CHECK DUPLICATE PHONE
        // =========================

        // Normalize stored numbers to digits for comparison
        $duplicatePhone = query_all(
            $c,
            'SELECT DoctorID
             FROM Doctor
             WHERE REPLACE(Phone, "-", "") = ?
               AND DoctorID <> ?
             LIMIT 1',
            'si',
            [$digits, $doctorId]
        );

        if (!empty($duplicatePhone)) {
            reply(409, [
                'error' => 'This phone number is already used by another doctor.'
            ]);
        }

        // =========================
        // CHECK DUPLICATE EMAIL
        // =========================

        if ($email !== '') {

            $duplicateEmail = query_all(
                $c,
                'SELECT DoctorID
                 FROM Doctor
                 WHERE LOWER(Email) = LOWER(?)
                   AND DoctorID <> ?
                 LIMIT 1',
                'si',
                [$email, $doctorId]
            );

            if (!empty($duplicateEmail)) {
                reply(409, [
                    'error' => 'This email address is already used by another doctor.'
                ]);
            }
        }

        // =========================
        // SAVE DOCTOR
        // =========================

        $vals = [
            $first,
            $last,
            $spec,
            $phone,
            $email ?: null,
            $dept
        ];

        if ($d['action'] === 'create') {

            run_stmt(
                $c,
                'INSERT INTO Doctor
                 (FirstName,LastName,Specialization,Phone,Email,DepartmentID)
                 VALUES (?,?,?,?,?,?)',
                'sssssi',
                $vals
            );

            reply(201, ['message' => 'Doctor created']);
        }

        if ($d['action'] === 'update') {

            $n = run_stmt(
                $c,
                'UPDATE Doctor
                 SET FirstName=?,LastName=?,Specialization=?,
                     Phone=?,Email=?,DepartmentID=?
                 WHERE DoctorID=?',
                'sssssii',
                [...$vals, $doctorId]
            );

            reply(200, [
                'message' => 'Doctor updated',
                'affected' => $n
            ]);
        }
    }

    reply(400, ['error' => 'Unknown action']);
});

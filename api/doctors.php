
<?php
require_once __DIR__ . '/../config/common.php';

safe_run(function () {
    allow('Administrator', 'Receptionist', 'Doctor');
    method('GET');

    $c = db();

    $rows = query_all(
        $c,
        'SELECT DoctorID, FirstName, LastName
         FROM Doctor
         ORDER BY FirstName, LastName',
        '',
        []
    );

    reply(200, ['data' => $rows]);
});

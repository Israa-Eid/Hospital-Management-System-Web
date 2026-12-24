
<?php
require_once __DIR__ . '/../config/common.php';

safe_run(function () {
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

    reply(200, [
        'success' => true,
        'count' => count($rows),
        'data' => $rows
    ]);
});

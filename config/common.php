
<?php

require_once __DIR__ . '/db.php';

// Session security
ini_set('session.use_strict_mode', '1');

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_set_cookie_params([
        'httponly' => true,
        'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
        'samesite' => 'Lax',
        'path' => '/'
    ]);

    session_start();
}

// Security headers
header('X-Content-Type-Options: nosniff');
header('Cache-Control: no-store');

// JSON response
function reply(int $status, array $payload): never {
    http_response_code($status);

    header('Content-Type: application/json; charset=utf-8');

    echo json_encode(
        $payload,
        JSON_UNESCAPED_UNICODE
    );

    exit;
}

// Request method validation
function method(string ...$allowed): void {
    if (!in_array($_SERVER['REQUEST_METHOD'], $allowed, true)) {
        reply(405, [
            'error' => 'Method not allowed'
        ]);
    }
}

// Get logged-in user
function current_user(): array {
    if (empty($_SESSION['user'])) {
        reply(401, [
            'error' => 'Login required'
        ]);
    }

    return $_SESSION['user'];
}

// Check user permissions
function allow(string ...$roles): array {
    $u = current_user();

    if (!in_array($u['role'], $roles, true)) {
        reply(403, [
            'error' => 'Permission denied'
        ]);
    }

    return $u;
}

// Read JSON request body
function payload(): array {
    $v = json_decode(
        file_get_contents('php://input'),
        true
    );

    if (!is_array($v)) {
        reply(400, [
            'error' => 'Valid JSON body required'
        ]);
    }

    return $v;
}

// CSRF protection
function csrf(): void {

    $expected = $_SESSION['csrf'] ?? '';
    $provided = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';

    if (
        !is_string($expected) ||
        !is_string($provided) ||
        $expected === '' ||
        !hash_equals($expected, $provided)
    ) {
        reply(403, [
            'error' => 'Invalid CSRF token'
        ]);
    }
}

// Validate required fields
function required(array $data, array $fields): void {

    foreach ($fields as $f) {

        if (
            !isset($data[$f]) ||
            trim((string)$data[$f]) === ''
        ) {
            reply(422, [
                'error' => "Missing field: $f"
            ]);
        }
    }
}

// Execute SELECT queries safely
function query_all(
    mysqli $c,
    string $sql,
    string $types = '',
    array $params = []
): array {

    $st = mysqli_prepare($c, $sql);

    if (!$st) {
        throw new RuntimeException('Query preparation failed');
    }

    if ($types !== '') {
        mysqli_stmt_bind_param($st, $types, ...$params);
    }

    mysqli_stmt_execute($st);

    $result = mysqli_stmt_get_result($st);

    $rows = mysqli_fetch_all(
        $result,
        MYSQLI_ASSOC
    );

    mysqli_stmt_close($st);

    return $rows;
}

// Execute INSERT, UPDATE and DELETE queries
function run_stmt(
    mysqli $c,
    string $sql,
    string $types,
    array $params
): int {

    $st = mysqli_prepare($c, $sql);

    if (!$st) {
        throw new RuntimeException('Query preparation failed');
    }

    if ($types !== '') {
        mysqli_stmt_bind_param($st, $types, ...$params);
    }

    mysqli_stmt_execute($st);

    $n = mysqli_stmt_affected_rows($st);

    mysqli_stmt_close($st);

    return $n;
}

// Handle database errors
function safe_run(callable $fn): void {

    try {

        $fn();

    } catch (mysqli_sql_exception $e) {

        $code = (int)$e->getCode();

        if ($code === 1062) {
            reply(409, [
                'error' => 'Duplicate value already exists'
            ]);
        }

        if (in_array($code, [1451, 1452], true)) {
            reply(409, [
                'error' => 'Related records prevent this operation or reference is invalid'
            ]);
        }

        error_log($e->getMessage());

        reply(500, [
            'error' => 'Database operation failed'
        ]);

    } catch (Throwable $e) {

        error_log($e->getMessage());

        reply(500, [
            'error' => 'Internal server error'
        ]);
    }
}

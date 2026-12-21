<?php
// Opens one PDO connection to MySQL and returns it.
// Prepared statements are used everywhere to prevent SQL injection.

if (file_exists(__DIR__ . '/config.php')) {
    require_once __DIR__ . '/config.php';
} else {
    require_once __DIR__ . '/config.example.php';
}

function get_db()
{
    static $pdo = null; // reuse the same connection during one request

    if ($pdo === null) {
        $dsn = 'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4';
        $options = array(
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false
        );
        try {
            $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
        } catch (PDOException $ex) {
            // Log the real reason on the server, show a short message to the user.
            error_log('3allemny database error: ' . $ex->getMessage());
            http_response_code(500);
            if (strpos($_SERVER['SCRIPT_NAME'], '/api/') !== false) {
                header('Content-Type: application/json; charset=utf-8');
                echo json_encode(array('ok' => false, 'error' => 'Database is not available.'));
            } else {
                header('Content-Type: text/plain; charset=utf-8');
                echo 'Database connection failed. Start MySQL, import database.sql and check includes/config.example.php.';
            }
            exit;
        }
    }
    return $pdo;
}

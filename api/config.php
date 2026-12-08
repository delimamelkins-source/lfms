<?php
declare(strict_types=1);

/**
 * Database Configuration for Lost and Found Management System (LFMS)
 * Uses PDO with prepared statements for secure database operations.
 */

define('DB_HOST', getenv('LFMS_DB_HOST') ?: '127.0.0.1');
define('DB_PORT', getenv('LFMS_DB_PORT') ?: '3307');
define('DB_NAME', getenv('LFMS_DB_NAME') ?: 'lfms');
define('DB_USER', getenv('LFMS_DB_USER') ?: 'root');
define('DB_PASS', getenv('LFMS_DB_PASS') !== false ? getenv('LFMS_DB_PASS') : '');

/**
 * Creates and returns a configured PDO connection to MySQL.
 * Automatically tries port 3307 (XAMPP custom port) and falls back to 3306 (standard XAMPP port)
 * so the project works seamlessly across all group members' machines.
 */
function get_db_connection(): PDO
{
    static $pdo = null;

    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $portsToTry = getenv('LFMS_DB_PORT') ? [DB_PORT] : array_unique([DB_PORT, '3306']);
    $options = [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ];

    $lastException = null;
    foreach ($portsToTry as $port) {
        $dsn = sprintf(
            'mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4',
            DB_HOST,
            $port,
            DB_NAME
        );
        try {
            $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
            return $pdo;
        } catch (PDOException $e) {
            $lastException = $e;
        }
    }

    http_response_code(500);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode([
        'error'   => 'Database connection failed',
        'details' => [
            'database' => 'Verify that MySQL is running in XAMPP and database "' . DB_NAME . '" has been imported from database/lfms.sql.'
        ]
    ], JSON_UNESCAPED_SLASHES);
    exit;
}

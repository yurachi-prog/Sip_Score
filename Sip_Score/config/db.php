<?php
/**
 * Database Connection Configuration (PDO + MySQL)
 * Default settings match standard XAMPP local installation.
 */

define('DB_HOST', '127.0.0.1');
define('DB_PORT', '3307');
define('DB_NAME', 'sip_score');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_CHARSET', 'utf8mb4');

/**
 * Returns a shared PDO instance configured for secure prepared statements.
 */
function get_pdo(): PDO
{
    static $pdo = null;

    if ($pdo !== null) {
        return $pdo;
    }

    $dsn = sprintf(
        'mysql:host=%s;port=%s;dbname=%s;charset=%s',
        DB_HOST,
        DB_PORT,
        DB_NAME,
        DB_CHARSET
    );

    $options = [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ];

    try {
        $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
    } catch (PDOException $e) {
        http_response_code(500);
        die(
            '<div style="font-family:system-ui,sans-serif;background:#0b0a10;color:#f5f3ff;padding:2rem;border:1px solid #ff2e93;border-radius:20px;max-width:640px;margin:3rem auto;">'
            . '<h2 style="color:#00f5d4;margin-top:0;">Database Connection Error</h2>'
            . '<p>Could not connect to the <strong>sip_score</strong> MySQL database.</p>'
            . '<p style="color:#b8b3d1;">Please ensure MySQL is running in XAMPP and that you have imported <code>database.sql</code> via phpMyAdmin.</p>'
            . '</div>'
        );
    }

    return $pdo;
}

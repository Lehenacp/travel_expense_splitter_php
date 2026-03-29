<?php
/**
 * Database Configuration
 * Update these values to match your WAMP/MySQL setup.
 */

/**
 * Auto-detect the base URL so the app works whether deployed at
 * the domain root (http://example.com/) or a subdirectory
 * (http://example.com/output_project/).
 *
 * How it works: __FILE__ is the absolute path of this config file.
 * DOCUMENT_ROOT is the server's web root.
 * The difference gives us the subfolder path.
 */
if (!defined('BASE_URL')) {
    $scriptDir   = str_replace('\\', '/', dirname(dirname(__FILE__))); // project root
    $docRoot     = str_replace('\\', '/', rtrim($_SERVER['DOCUMENT_ROOT'], '/'));
    $subPath     = str_replace($docRoot, '', $scriptDir);
    $scheme      = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
    $host        = $_SERVER['HTTP_HOST'] ?? 'localhost';
    define('BASE_URL', '/tai/tai_lehena_clairet_porte_v2/project'); // e.g. http://localhost/output_project
}

define('DB_HOST', 'localhost');
define('DB_NAME', 'tai_lehena_clairet_porte_v2');
define('DB_USER', 'tai_lehena_clairet_porte_v2');
define('DB_PASS', '432KVFP01V_v2');        // WAMP default: empty password
define('DB_CHARSET', 'utf8mb4');

/**
 * Create and return a PDO connection.
 */
function getDB(): PDO
{
    static $pdo = null;

    if ($pdo === null) {
        $dsn = 'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=' . DB_CHARSET;
        $options = [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ];

        try {
            $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
        } catch (PDOException $e) {
            die('Database connection failed: ' . $e->getMessage());
        }
    }

    return $pdo;
}

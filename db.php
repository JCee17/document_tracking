<?php
// db.php — Secure PDO Connection

// Include centralized security initializer (sets headers, enforces HTTPS, hardens session cookies)
require_once __DIR__ . '/lib/security_init.php';

$servername = "localhost";
$username   = "root";
$password   = "";
$dbname     = "document_tracking";

// reCAPTCHA keys (production keys provided)
define('RECAPTCHA_SITE_KEY', '6LdqTEssAAAAAG2AAROUdEkgL2MQ5oQEh6rh6COH');
define('RECAPTCHA_SECRET_KEY', '6LdqTEssAAAAAEx-7Ejo42KrcD24X0U0Mq3UtixN');

// Security & performance options
$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,   // Throw exceptions
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,         // Fetch assoc arrays
    PDO::ATTR_EMULATE_PREPARES   => false,                    // Real prepared statements
    PDO::ATTR_PERSISTENT         => false,                    // No persistent connections (safer)
];

try {
    $dsn = "mysql:host=$servername;dbname=$dbname;charset=utf8mb4";
    $conn = new PDO($dsn, $username, $password, $options);

    // Set strict SQL mode (prevents silent data corruption)
    $conn->exec("SET SESSION sql_mode = 'STRICT_ALL_TABLES'");

    // Set timezone for consistency
    $conn->exec("SET time_zone = '+00:00'");

} catch(PDOException $e) {
    // Secure error output (no DB details exposed in production)
    error_log("DB Connection Error: " . $e->getMessage());
    die("Database connection failed. Please contact system administrator.");
}
?>

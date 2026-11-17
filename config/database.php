<?php
/**
 * config/database.php
 * ------------------------------------------------------------------
 * Creates and returns a PDO connection to the MySQL database.
 * PDO (PHP Data Objects) is used throughout the app because it
 * supports prepared statements, which prevent SQL injection.
 * ------------------------------------------------------------------
 */

// --- Database credentials ---
define('DB_HOST', 'localhost');
define('DB_USER', 'root');       // Change to your MySQL username
define('DB_PASS', 'root');           // Change to your MySQL password
define('DB_NAME', 'expense_tracker');
define('DB_CHARSET', 'utf8mb4');

/**
 * getDBConnection()
 * Returns a singleton PDO instance so we don't open multiple connections.
 */
function getDBConnection(): PDO {
    static $pdo = null;          // Keep one connection for the whole request

    if ($pdo === null) {
        $dsn = "mysql:host=" . DB_HOST
             . ";dbname=" . DB_NAME
             . ";charset=" . DB_CHARSET;

        $options = [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION, // Throw exceptions on error
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,       // Return rows as associative arrays
            PDO::ATTR_EMULATE_PREPARES   => false,                  // Use real prepared statements
        ];

        try {
            $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
        } catch (PDOException $e) {
            // Show a friendly error — never expose $e->getMessage() in production
            die('<div style="font-family:sans-serif;color:red;padding:20px;">
                    <h3>Database Connection Failed</h3>
                    <p>Could not connect to MySQL. Please check your credentials in <code>config/database.php</code>.</p>
                    <p><em>' . htmlspecialchars($e->getMessage()) . '</em></p>
                 </div>');
        }
    }

    return $pdo;
}

<?php
// ============================================================
// Database Configuration
// ============================================================
// Reads credentials from a .env file if present.
// Copy .env.example to .env and fill in your values.
// NEVER commit your .env file to version control.
// ============================================================

/**
 * Simple .env file parser.
 * Loads KEY=VALUE pairs from a .env file into the environment.
 */
function load_env(string $path): void {
    if (!file_exists($path)) return;

    $lines = file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    foreach ($lines as $line) {
        // Skip comments
        if (str_starts_with(trim($line), '#')) continue;

        if (str_contains($line, '=')) {
            [$key, $value] = explode('=', $line, 2);
            $key   = trim($key);
            $value = trim($value);
            // Strip surrounding quotes if present
            $value = trim($value, '"\'');
            if (!array_key_exists($key, $_ENV)) {
                $_ENV[$key] = $value;
                putenv("$key=$value");
            }
        }
    }
}

// Load .env from project root (one level up from /config)
load_env(__DIR__ . '/../.env');

// ============================================================
// Connection Constants
// ============================================================
define("DB_HOST", $_ENV['DB_HOST'] ?? 'localhost');
define("DB_USER", $_ENV['DB_USER'] ?? 'root');
define("DB_PASS", $_ENV['DB_PASS'] ?? '');
define("DB_NAME", $_ENV['DB_NAME'] ?? 'internet_cafe_data');
// Ubuntu MySQL default port is 3306. XAMPP on Windows used 3307.
define("DB_PORT", (int)($_ENV['DB_PORT'] ?? 3306));

// ============================================================
// Create Database Connection
// ============================================================
$conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME, DB_PORT);

if ($conn->connect_error) {
    die(
        "<strong>Database connection failed:</strong> " . $conn->connect_error .
        "<br><br>Please check your <code>.env</code> file or <code>config/database.php</code>."
    );
}

// Use UTF-8 for proper character encoding
$conn->set_charset("utf8mb4");
?>
<?php
/**
 * Database Bootstrap
 *
 * This file is loaded on every request and intentionally does NOT run schema
 * DDL anymore. It:
 *   1. Configures environment/debug + error reporting (production-safe).
 *   2. Establishes the PDO connection (creating the database if needed).
 *   3. Runs pending schema migrations (only new ones — ~1 cheap query).
 *   4. Self-heals an interrupted install by rebuilding the base schema.
 *
 * The full base schema lives in install/schema.php (run by setup.php).
 * New schema changes go in install/migrations.php.
 */

// ---- Environment & error reporting (production-safe defaults) ----
if (!defined('APP_ENV')) {
    define('APP_ENV', getenv('APP_ENV') ?: 'production');
}
if (!defined('APP_DEBUG')) {
    $envDebug = getenv('APP_DEBUG');
    define('APP_DEBUG', $envDebug !== false
        ? in_array(strtolower($envDebug), ['1', 'true', 'yes', 'on'], true)
        : APP_ENV === 'development' || APP_ENV === 'local');
}

error_reporting(E_ALL);
ini_set('display_errors', APP_DEBUG ? '1' : '0');
ini_set('display_startup_errors', APP_DEBUG ? '1' : '0');
ini_set('log_errors', '1');

// ---- Database configuration ----
function getDbConfigValue($name, $envKey, $default) {
    if (defined($name)) {
        $value = constant($name);
        if ($value !== null && $value !== '') {
            return $value;
        }
    }

    $value = getenv($envKey);
    if ($value !== false && $value !== '') {
        return $value;
    }

    return $default;
}

$configFile = __DIR__ . '/installed.php';
$isInstalled = file_exists($configFile);

if ($isInstalled) {
    require $configFile;
}

// App identity (guarded: installed.php may already define these)
if (!defined('APP_NAME')) define('APP_NAME', 'ProjectTracker');
if (!defined('APP_VERSION')) define('APP_VERSION', '1.0.0');

// Use 127.0.0.1 instead of localhost to force TCP connection (avoids socket path issues with XAMPP/LAMPP)
if (!defined('DB_HOST')) {
    define('DB_HOST', getDbConfigValue('DB_HOST', 'DB_HOST', '127.0.0.1'));
}

if (!defined('DB_NAME')) {
    define('DB_NAME', getDbConfigValue('DB_NAME', 'DB_NAME', 'project_tracker'));
}

if (!defined('DB_USER')) {
    define('DB_USER', getDbConfigValue('DB_USER', 'DB_USER', 'root'));
}

if (!defined('DB_PASS')) {
    define('DB_PASS', getDbConfigValue('DB_PASS', 'DB_PASS', ''));
}

try {
    $pdo = new PDO("mysql:host=" . DB_HOST, DB_USER, DB_PASS, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);

    $pdo->exec("CREATE DATABASE IF NOT EXISTS `" . DB_NAME . "` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    $pdo->exec("USE `" . DB_NAME . "`");

    // Only manage schema once the application has been installed
    if ($isInstalled) {
        // Apply pending migrations (only unapplied ones run)
        require_once __DIR__ . '/../install/migrations.php';
        run_migrations($pdo);

        // Self-heal an interrupted installation (core tables missing)
        try {
            $pdo->query("SELECT 1 FROM users LIMIT 1");
        } catch (PDOException $e) {
            require_once __DIR__ . '/../install/schema.php';
            run_schema($pdo);
        }
    }
} catch (PDOException $e) {
    if (str_contains($e->getMessage(), 'could not find driver')) {
        die('The PHP MySQL PDO driver is not installed. Enable the PDO MySQL extension in your PHP installation before continuing. On Ubuntu/Debian, install php8.3-mysql (or php-mysql); on XAMPP, enable pdo_mysql in php.ini and restart Apache.');
    }

    die("Database connection failed: " . $e->getMessage());
}

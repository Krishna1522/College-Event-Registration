<?php
declare(strict_types=1);

/**
 * Open the DB connection only when requested by a form submission.
 * Environment variables override the optional ignored local settings file.
 */
function database(): mysqli
{
    static $connection = null;
    if ($connection instanceof mysqli) {
        return $connection;
    }

    $local = [];
    $localFile = __DIR__ . '/config.local.php';
    if (is_file($localFile)) {
        $local = require $localFile;
        if (!is_array($local)) {
            throw new RuntimeException('Invalid local database configuration');
        }
    }

    $setting = static function (string $key, string $default = '') use ($local): string {
        $value = getenv($key);
        return $value !== false ? $value : (string) ($local[$key] ?? $default);
    };

    $user = $setting('DB_USER');
    $port = filter_var($setting('DB_PORT', '3306'), FILTER_VALIDATE_INT, [
        'options' => ['min_range' => 1, 'max_range' => 65535],
    ]);
    if ($user === '' || $port === false) {
        throw new RuntimeException('Configure DB_USER and a valid DB_PORT');
    }

    mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
    $connection = new mysqli(
        $setting('DB_HOST', '127.0.0.1'),
        $user,
        $setting('DB_PASS'),
        $setting('DB_NAME', 'user_system'),
        $port
    );
    $connection->set_charset('utf8mb4');
    return $connection;
}

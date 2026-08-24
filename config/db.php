<?php
declare(strict_types=1);

/**
 * Single place where the database connection is created.
 *
 * Usage:   require_once __DIR__ . '/db.php';
 *          $pdo = db();
 *          $rows = $pdo->query('SELECT * FROM employees')->fetchAll();
 */

function db_config(): array
{
    $custom = __DIR__ . '/config.php';
    $sample = __DIR__ . '/config.sample.php';

    if (is_file($custom)) {
        return require $custom;
    }
    if (is_file($sample)) {
        return require $sample;
    }

    throw new RuntimeException(
        'No database configuration found. Copy config/config.sample.php to config/config.php.'
    );
}

/**
 * Returns a shared PDO connection. Throws PDOException if it cannot connect.
 */
function db(): PDO
{
    static $pdo = null;

    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $cfg = db_config();

    $dsn = sprintf(
        'mysql:host=%s;port=%d;dbname=%s;charset=%s',
        $cfg['host'],
        $cfg['port'],
        $cfg['database'],
        $cfg['charset']
    );

    $options = [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
        PDO::ATTR_TIMEOUT            => 10,
    ];

    // TLS options - required by most online/managed MySQL providers.
    if (!empty($cfg['ssl_ca'])) {
        $options[PDO::MYSQL_ATTR_SSL_CA] = $cfg['ssl_ca'];
    }
    if (isset($cfg['ssl_verify']) && $cfg['ssl_verify'] === false
        && defined('PDO::MYSQL_ATTR_SSL_VERIFY_SERVER_CERT')) {
        $options[PDO::MYSQL_ATTR_SSL_VERIFY_SERVER_CERT] = false;
    }

    $pdo = new PDO($dsn, $cfg['username'], $cfg['password'], $options);

    return $pdo;
}

/**
 * Convenience wrapper: run a prepared statement and get the rows back.
 */
function db_query(string $sql, array $params = []): array
{
    $stmt = db()->prepare($sql);
    $stmt->execute($params);

    return $stmt->fetchAll();
}

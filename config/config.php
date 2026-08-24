<?php
/**
 * Database credentials.
 *
 * Copy this file to config/config.php and fill in your own values.
 * config/config.php is git-ignored so your real password never gets committed.
 *
 * Every value can also be supplied through an environment variable, which is
 * what most online hosts (Railway, Render, Clever Cloud, Heroku...) give you.
 */

return [
    // Hostname of the MySQL/MariaDB server.
    //   Local Laragon      -> 127.0.0.1
    //   cPanel / shared    -> localhost   (the DB usually sits on the same box)
    //   Cloud DB provider  -> something like mysql-abc123.aivencloud.com
    'host'     => getenv('DB_HOST') ?: '127.0.0.1',

    // 3306 locally; cloud providers often use a custom port (e.g. 21472).
    'port'     => (int) (getenv('DB_PORT') ?: 3306),

    'database' => getenv('DB_NAME') ?: 'nsa_employee_management',
    'username' => getenv('DB_USER') ?: 'root',
    'password' => getenv('DB_PASS') ?: '',

    'charset'  => 'utf8mb4',

    // Most managed/online MySQL servers require TLS. Point this at the CA
    // certificate file they gave you (e.g. __DIR__ . '/ca.pem'), or leave it
    // null for a plain local connection.
    'ssl_ca'   => getenv('DB_SSL_CA') ?: null,

    // Set to false only if your host uses a self-signed certificate and the
    // connection fails with a certificate-verification error.
    'ssl_verify' => true,
];

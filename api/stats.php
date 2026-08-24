<?php
declare(strict_types=1);

/**
 * GET api/stats.php
 * Headline figures for the overview page. The per-department breakdown lives
 * in api/departments.php.
 */

require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../config/db.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

if (!auth_check()) {
    http_response_code(401);
    echo json_encode(['ok' => false, 'error' => 'Your session has expired. Please sign in again.']);
    exit;
}

try {
    // `terminated` is a reserved word in MySQL/MariaDB, so the alias is quoted.
    $totals = db_query(
        'SELECT COUNT(*)                   AS total,
                SUM(status = "active")     AS active,
                SUM(status = "on_leave")   AS on_leave,
                SUM(status = "terminated") AS `terminated`
         FROM employees'
    )[0];

    $departments = (int) db_query('SELECT COUNT(*) AS total FROM departments')[0]['total'];

    echo json_encode([
        'ok'   => true,
        'data' => [
            'employees' => [
                'total'      => (int) $totals['total'],
                'active'     => (int) $totals['active'],
                'on_leave'   => (int) $totals['on_leave'],
                'terminated' => (int) $totals['terminated'],
            ],
            'departments' => $departments,
        ],
    ], JSON_UNESCAPED_SLASHES);
} catch (Throwable $e) {
    http_response_code(500);
    error_log('stats.php: ' . $e->getMessage());
    echo json_encode(['ok' => false, 'error' => 'Could not read the statistics.']);
}

<?php
declare(strict_types=1);

/**
 * Department CRUD endpoint.
 *
 *   GET  api/departments.php   -> every department with its headcount split by status
 *   POST api/departments.php   -> JSON body {action: create|update|delete, ...}
 *
 * Deleting a department that still has employees requires a decision:
 *   mode "reassign"  + target_id -> move the employees to another department
 *   mode "terminate"             -> mark them terminated and clear their department
 */

require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../config/db.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

function respond(int $status, array $payload): never
{
    http_response_code($status);
    echo json_encode($payload, JSON_UNESCAPED_SLASHES);
    exit;
}

if (!auth_check()) {
    respond(401, ['ok' => false, 'error' => 'Your session has expired. Please sign in again.']);
}

/** Departments with a per-status headcount, plus an "Unassigned" bucket. */
function department_rows(): array
{
    $rows = [];

    foreach (db_query(
        'SELECT d.id,
                d.name,
                COUNT(e.id)                  AS headcount,
                SUM(e.status = "active")     AS active,
                SUM(e.status = "on_leave")   AS on_leave,
                SUM(e.status = "terminated") AS `terminated`
         FROM departments d
         LEFT JOIN employees e ON e.department_id = d.id
         GROUP BY d.id, d.name
         ORDER BY d.name'
    ) as $row) {
        $rows[] = [
            'id'         => (int) $row['id'],
            'name'       => (string) $row['name'],
            'headcount'  => (int) $row['headcount'],
            'active'     => (int) $row['active'],
            'on_leave'   => (int) $row['on_leave'],
            'terminated' => (int) $row['terminated'],
        ];
    }

    $none = db_query(
        'SELECT COUNT(*)                   AS headcount,
                SUM(status = "active")     AS active,
                SUM(status = "on_leave")   AS on_leave,
                SUM(status = "terminated") AS `terminated`
         FROM employees
         WHERE department_id IS NULL'
    )[0];

    if ((int) $none['headcount'] > 0) {
        $rows[] = [
            'id'         => null,
            'name'       => 'Unassigned',
            'headcount'  => (int) $none['headcount'],
            'active'     => (int) $none['active'],
            'on_leave'   => (int) $none['on_leave'],
            'terminated' => (int) $none['terminated'],
        ];
    }

    return $rows;
}

function clean_name(array $body): string
{
    $name = trim((string) ($body['name'] ?? ''));

    if ($name === '' || mb_strlen($name) > 100) {
        respond(422, ['ok' => false, 'error' => 'Department name is required (max 100 characters).']);
    }

    return $name;
}

function department_id(array $body): int
{
    $id = (int) ($body['id'] ?? 0);
    if ($id < 1) {
        respond(422, ['ok' => false, 'error' => 'Missing department id.']);
    }

    return $id;
}

function headcount_of(int $id): int
{
    return (int) db_query(
        'SELECT COUNT(*) AS total FROM employees WHERE department_id = :id',
        [':id' => $id]
    )[0]['total'];
}

try {
    $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

    if ($method === 'GET') {
        respond(200, ['ok' => true, 'data' => department_rows()]);
    }

    if ($method !== 'POST') {
        header('Allow: GET, POST');
        respond(405, ['ok' => false, 'error' => 'Method not allowed.']);
    }

    $body = json_decode((string) file_get_contents('php://input'), true);
    if (!is_array($body)) {
        $body = $_POST;
    }

    switch ((string) ($body['action'] ?? '')) {
        case 'create':
            $stmt = db()->prepare('INSERT INTO departments (name) VALUES (:name)');
            $stmt->execute([':name' => clean_name($body)]);
            respond(201, [
                'ok'      => true,
                'message' => 'Department added.',
                'id'      => (int) db()->lastInsertId(),
            ]);

        case 'update':
            $id = department_id($body);
            $stmt = db()->prepare('UPDATE departments SET name = :name WHERE id = :id');
            $stmt->execute([':name' => clean_name($body), ':id' => $id]);
            respond(200, ['ok' => true, 'message' => 'Department updated.']);

        case 'delete':
            $id    = department_id($body);
            $mode  = (string) ($body['mode'] ?? '');
            $staff = headcount_of($id);

            $exists = db_query('SELECT name FROM departments WHERE id = :id', [':id' => $id]);
            if (!$exists) {
                respond(404, ['ok' => false, 'error' => 'Department not found.']);
            }

            $pdo = db();
            $pdo->beginTransaction();

            try {
                $moved = 0;

                if ($staff > 0) {
                    if ($mode === 'reassign') {
                        $target = (int) ($body['target_id'] ?? 0);

                        if ($target < 1 || $target === $id) {
                            $pdo->rollBack();
                            respond(422, ['ok' => false, 'error' => 'Please choose the department to move the employees to.']);
                        }
                        if (!db_query('SELECT id FROM departments WHERE id = :id', [':id' => $target])) {
                            $pdo->rollBack();
                            respond(422, ['ok' => false, 'error' => 'That destination department no longer exists.']);
                        }

                        $stmt = $pdo->prepare(
                            'UPDATE employees SET department_id = :target WHERE department_id = :id'
                        );
                        $stmt->execute([':target' => $target, ':id' => $id]);
                        $moved = $stmt->rowCount();
                    } elseif ($mode === 'terminate') {
                        // Mark them terminated and detach them from the department.
                        $stmt = $pdo->prepare(
                            'UPDATE employees
                             SET status = "terminated", department_id = NULL
                             WHERE department_id = :id'
                        );
                        $stmt->execute([':id' => $id]);
                        $moved = $stmt->rowCount();
                    } else {
                        $pdo->rollBack();
                        respond(422, [
                            'ok'    => false,
                            'error' => 'Choose what should happen to the employees in this department.',
                        ]);
                    }
                }

                $pdo->prepare('DELETE FROM departments WHERE id = :id')->execute([':id' => $id]);
                $pdo->commit();
            } catch (Throwable $e) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                throw $e;
            }

            $message = 'Department deleted.';
            if ($staff > 0 && $mode === 'reassign') {
                $message = sprintf('Department deleted. %d employee%s moved.', $moved, $moved === 1 ? '' : 's');
            } elseif ($staff > 0 && $mode === 'terminate') {
                $message = sprintf('Department deleted. %d employee%s terminated.', $moved, $moved === 1 ? '' : 's');
            }

            respond(200, ['ok' => true, 'message' => $message]);

        default:
            respond(400, ['ok' => false, 'error' => 'Unknown action.']);
    }
} catch (PDOException $e) {
    // 23000 = integrity constraint violation, which here means a duplicate name.
    if ($e->getCode() === '23000') {
        respond(422, ['ok' => false, 'error' => 'A department with that name already exists.']);
    }
    error_log('departments.php: ' . $e->getMessage());
    respond(500, ['ok' => false, 'error' => 'Database error. Please try again.']);
} catch (Throwable $e) {
    error_log('departments.php: ' . $e->getMessage());
    respond(500, ['ok' => false, 'error' => 'Something went wrong. Please try again.']);
}

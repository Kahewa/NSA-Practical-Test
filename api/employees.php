<?php
declare(strict_types=1);

/**
 * Employee CRUD endpoint used by the dashboard.
 *
 *   GET  api/employees.php            -> list every employee
 *   GET  api/employees.php?id=5       -> read one employee
 *   POST api/employees.php            -> JSON body {action: create|update|delete, ...}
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

const STATUSES = ['active', 'on_leave', 'terminated'];

// Staff addresses live on the Agency's own mail domain, and Namibian numbers
// carry the +264 country code.
const EMAIL_DOMAIN = 'nsa.na';
const PHONE_PREFIX = '+264';

const SELECT_SQL = 'SELECT e.id, e.first_name, e.last_name, e.email, e.phone, e.job_title,
                           e.department_id, d.name AS department, e.status
                    FROM employees e
                    LEFT JOIN departments d ON d.id = e.department_id';

/** Pulls and validates the employee fields out of the request body. */
function clean_input(array $body): array
{
    $first  = trim((string) ($body['first_name'] ?? ''));
    $last   = trim((string) ($body['last_name'] ?? ''));
    $email  = trim((string) ($body['email'] ?? ''));
    $phone  = trim((string) ($body['phone'] ?? ''));
    $job    = trim((string) ($body['job_title'] ?? ''));
    $dept   = trim((string) ($body['department_id'] ?? ''));
    $status = (string) ($body['status'] ?? 'active');

    $errors = [];
    if ($first === '' || mb_strlen($first) > 60) {
        $errors[] = 'First name is required (max 60 characters).';
    }
    if ($last === '' || mb_strlen($last) > 60) {
        $errors[] = 'Last name is required (max 60 characters).';
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 150) {
        $errors[] = 'A valid email address is required.';
    } elseif (!str_ends_with(mb_strtolower($email), '@' . EMAIL_DOMAIN)) {
        $errors[] = 'Only @' . EMAIL_DOMAIN . ' addresses can be registered. '
            . 'Please ask IT to configure an @' . EMAIL_DOMAIN
            . ' address for this employee on the system, then try again.';
    }
    // The form pre-fills the country code, so a bare prefix means "not given".
    if (preg_replace('/[\s\-()]/', '', $phone) === PHONE_PREFIX) {
        $phone = '';
    }

    if ($phone !== '') {
        // Compare without spaces or separators so "+264 81 000 0000" is accepted.
        $compact = (string) preg_replace('/[\s\-()]/', '', $phone);

        if (mb_strlen($phone) > 30) {
            $errors[] = 'Phone number is too long (max 30 characters).';
        } elseif (!str_starts_with($compact, PHONE_PREFIX)) {
            $errors[] = 'Phone numbers must start with ' . PHONE_PREFIX . '.';
        }
    }
    if ($job !== '' && mb_strlen($job) > 100) {
        $errors[] = 'Job title is too long (max 100 characters).';
    }
    if (!in_array($status, STATUSES, true)) {
        $errors[] = 'Please choose a valid status.';
    }
    if ($dept !== '' && !ctype_digit($dept)) {
        $errors[] = 'Please choose a valid department.';
    }

    if ($errors) {
        respond(422, ['ok' => false, 'error' => implode(' ', $errors)]);
    }

    return [
        ':first_name'    => $first,
        ':last_name'     => $last,
        ':email'         => $email,
        ':phone'         => $phone !== '' ? $phone : null,
        ':job_title'     => $job !== '' ? $job : null,
        ':department_id' => $dept !== '' ? (int) $dept : null,
        ':status'        => $status,
    ];
}

function employee_id(array $body): int
{
    $id = (int) ($body['id'] ?? 0);
    if ($id < 1) {
        respond(422, ['ok' => false, 'error' => 'Missing employee id.']);
    }

    return $id;
}

try {
    $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

    if ($method === 'GET') {
        if (isset($_GET['id'])) {
            $row = db_query(SELECT_SQL . ' WHERE e.id = :id', [':id' => (int) $_GET['id']])[0] ?? null;
            if (!$row) {
                respond(404, ['ok' => false, 'error' => 'Employee not found.']);
            }
            respond(200, ['ok' => true, 'data' => $row]);
        }

        $rows = db_query(SELECT_SQL . ' ORDER BY e.id');
        respond(200, ['ok' => true, 'data' => $rows]);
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
            $params = clean_input($body);
            $stmt = db()->prepare(
                'INSERT INTO employees
                    (first_name, last_name, email, phone, job_title, department_id, status)
                 VALUES
                    (:first_name, :last_name, :email, :phone, :job_title, :department_id, :status)'
            );
            $stmt->execute($params);
            respond(201, [
                'ok'      => true,
                'message' => 'Employee added.',
                'id'      => (int) db()->lastInsertId(),
            ]);

        case 'update':
            $id = employee_id($body);
            $params = clean_input($body) + [':id' => $id];
            $stmt = db()->prepare(
                'UPDATE employees SET
                    first_name = :first_name,
                    last_name  = :last_name,
                    email      = :email,
                    phone      = :phone,
                    job_title  = :job_title,
                    department_id = :department_id,
                    status     = :status
                 WHERE id = :id'
            );
            $stmt->execute($params);
            respond(200, ['ok' => true, 'message' => 'Employee updated.']);

        case 'delete':
            $id   = employee_id($body);
            $mode = (string) ($body['mode'] ?? 'delete');

            if (!db_query('SELECT id FROM employees WHERE id = :id', [':id' => $id])) {
                respond(404, ['ok' => false, 'error' => 'Employee not found.']);
            }

            // Terminating keeps the record and its history; deleting does not.
            if ($mode === 'terminate') {
                db()->prepare('UPDATE employees SET status = "terminated" WHERE id = :id')
                    ->execute([':id' => $id]);
                respond(200, ['ok' => true, 'message' => 'Employee marked as terminated.']);
            }

            db()->prepare('DELETE FROM employees WHERE id = :id')->execute([':id' => $id]);
            respond(200, ['ok' => true, 'message' => 'Employee record deleted.']);

        default:
            respond(400, ['ok' => false, 'error' => 'Unknown action.']);
    }
} catch (PDOException $e) {
    // 23000 = integrity constraint violation, which here means a duplicate email.
    if ($e->getCode() === '23000') {
        respond(422, ['ok' => false, 'error' => 'That email address is already in use.']);
    }
    error_log('employees.php: ' . $e->getMessage());
    respond(500, ['ok' => false, 'error' => 'Database error. Please try again.']);
} catch (Throwable $e) {
    error_log('employees.php: ' . $e->getMessage());
    respond(500, ['ok' => false, 'error' => 'Something went wrong. Please try again.']);
}

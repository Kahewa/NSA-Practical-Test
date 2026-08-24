<?php
declare(strict_types=1);

/**
 * Session handling for the single hard-coded administrator account.
 */

const ADMIN_USERNAME = 'admin';
const ADMIN_PASSWORD = 'admin123';

function auth_start(): void
{
    if (session_status() !== PHP_SESSION_ACTIVE) {
        session_start();
    }
}

/** Checks the submitted credentials against the hard-coded account. */
function auth_attempt(string $username, string $password): bool
{
    if ($username !== ADMIN_USERNAME || $password !== ADMIN_PASSWORD) {
        return false;
    }

    auth_start();
    session_regenerate_id(true);
    $_SESSION['user'] = $username;

    return true;
}

function auth_user(): ?string
{
    auth_start();

    return $_SESSION['user'] ?? null;
}

function auth_check(): bool
{
    return auth_user() !== null;
}

/** Sends browsers to the login page when there is no active session. */
function auth_require(): void
{
    if (!auth_check()) {
        header('Location: index.php');
        exit;
    }
}

function auth_logout(): void
{
    auth_start();
    $_SESSION = [];
    session_destroy();
}

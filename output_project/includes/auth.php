<?php
/**
 * Authentication helpers.
 * Manages PHP sessions and access control.
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/** Check if a user is logged in. */
function isLoggedIn(): bool
{
    return isset($_SESSION['user_id']);
}

/** Get the current user's ID (or null). */
function currentUserId(): ?int
{
    return $_SESSION['user_id'] ?? null;
}

/** Get the current user's role. */
function currentUserRole(): string
{
    return $_SESSION['user_role'] ?? 'visitor';
}

/** Get the current user's name. */
function currentUserName(): string
{
    return $_SESSION['user_name'] ?? 'Guest';
}

/** Require authentication – redirect to login if not logged in. */
function requireLogin(): void
{
    if (!isLoggedIn()) {
        header('Location: ' . BASE_URL . '/login.php');
        exit;
    }
}

/** Require admin role. */
function requireAdmin(): void
{
    requireLogin();
    if (currentUserRole() !== 'admin') {
        header('Location: ' . BASE_URL . '/dashboard.php');
        exit;
    }
}

/** Log a user in by storing data in session. */
function loginUser(array $user): void
{
    $_SESSION['user_id']   = (int)$user['id'];
    $_SESSION['user_name'] = $user['name'];
    $_SESSION['user_email'] = $user['email'];
    $_SESSION['user_role'] = $user['role'];
}

/** Log the user out. */
function logoutUser(): void
{
    session_unset();
    session_destroy();
}

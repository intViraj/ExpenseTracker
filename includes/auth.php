<?php
/**
 * includes/auth.php
 * ------------------------------------------------------------------
 * Provides session-based authentication helpers.
 * Include this file at the top of every protected page.
 * ------------------------------------------------------------------
 */

// Start a session if one hasn't been started yet
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/**
 * requireLogin()
 * Redirects the user to the login page if they are not logged in.
 * Call this at the top of every page that requires authentication.
 */
function requireLogin(): void {
    if (!isset($_SESSION['user_id'])) {
        header('Location: ' . getBasePath() . '../auth/login.php');
        exit;
    }
}

/**
 * isLoggedIn()
 * Returns true if the user is currently logged in.
 */
function isLoggedIn(): bool {
    return isset($_SESSION['user_id']);
}

/**
 * getCurrentUserId()
 * Returns the ID of the currently logged-in user.
 */
function getCurrentUserId(): int {
    return (int) ($_SESSION['user_id'] ?? 0);
}

/**
 * getCurrentUserName()
 * Returns the display name of the currently logged-in user.
 */
function getCurrentUserName(): string {
    return $_SESSION['user_name'] ?? 'User';
}

/**
 * getCurrentUserEmail()
 * Returns the email of the currently logged-in user.
 */
function getCurrentUserEmail(): string {
    return $_SESSION['user_email'] ?? '';
}

/**
 * loginUser()
 * Stores user data in the session after a successful login.
 */
function loginUser(array $user): void {
    $_SESSION['user_id']    = $user['id'];
    $_SESSION['user_name']  = $user['name'];
    $_SESSION['user_email'] = $user['email'];
}

/**
 * logoutUser()
 * Destroys the session and redirects to the login page.
 */
function logoutUser(): void {
    $_SESSION = [];
    session_destroy();
    header('Location: ' . getBasePath() . '../auth/login.php');
    exit;
}

/**
 * getBasePath()
 * Returns the relative path back to the project root.
 * Used to build correct URLs from subdirectories.
 */
function getBasePath(): string {
    // Count how many directory levels deep we are
    $depth = substr_count(str_replace('\\', '/', $_SERVER['SCRIPT_NAME']), '/') - 1;
    return str_repeat('../', max(0, $depth - 1));
}

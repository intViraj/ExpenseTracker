<?php
/**
 * index.php
 * ------------------------------------------------------------------
 * Entry point: redirect logged-in users to dashboard, others to login.
 * ------------------------------------------------------------------
 */
session_start();
if (isset($_SESSION['user_id'])) {
    header('Location: /dashboard.php');
} else {
    header('Location: /auth/login.php');
}
exit;

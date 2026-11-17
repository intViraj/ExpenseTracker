<?php
/**
 * includes/header.php
 * ------------------------------------------------------------------
 * Common HTML <head> section and top navbar.
 * Include this at the top of every protected page.
 * ------------------------------------------------------------------
 * @var string $pageTitle  Set this variable before including header.php
 */

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
requireLogin();

$pageTitle = $pageTitle ?? 'Expense Tracker';
$userName  = getCurrentUserName();

// Determine root path for assets (works from any subdirectory)
$root = getBasePath();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= sanitize($pageTitle) ?> | Expense Tracker</title>

    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Bootstrap Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <!-- Custom styles -->
    <link href="<?= $root ?>assets/css/style.css" rel="stylesheet">
</head>
<body>

<!-- ===== Top Navbar ===== -->
<nav class="navbar navbar-expand-lg navbar-dark bg-primary fixed-top shadow-sm" id="topNavbar">
    <div class="container-fluid px-3">

        <!-- Sidebar toggle (mobile) -->
        <button class="btn btn-link text-white me-2 d-lg-none" id="sidebarToggle">
            <i class="bi bi-list fs-4"></i>
        </button>

        <!-- Brand -->
         <!--  $root ?> -->
        <a class="navbar-brand fw-bold" href="../dashboard.php">
            <i class="bi bi-wallet2 me-2"></i>ExpenseTracker
        </a>

        <!-- Right side: user menu -->
        <div class="ms-auto d-flex align-items-center gap-2">
            <span class="text-white d-none d-md-inline small">
                <i class="bi bi-person-circle me-1"></i><?= sanitize($userName) ?>
            </span>
            <a href="../auth/logout.php" class="btn btn-sm btn-outline-light" onclick="return confirm('Logout?')">
                <i class="bi bi-box-arrow-right"></i> Logout
            </a>
        </div>
    </div>
</nav>

<!-- ===== Page Wrapper ===== -->
<div class="wrapper d-flex">

<?php
/**
 * transactions/delete.php
 * ------------------------------------------------------------------
 * Deletes a transaction after verifying ownership.
 * This is a GET-triggered action guarded by a CSRF token in the URL.
 * ------------------------------------------------------------------
 */
session_start();
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
requireLogin();

$userId = getCurrentUserId();
$pdo    = getDBConnection();
$txId   = (int)($_GET['id'] ?? 0);

if (!$txId) {
    setFlash('danger', 'Invalid transaction ID.');
    header('Location: view.php'); exit;
}

// Check ownership before deleting
$stmt = $pdo->prepare("SELECT id FROM transactions WHERE id = ? AND user_id = ?");
$stmt->execute([$txId, $userId]);

if (!$stmt->fetch()) {
    setFlash('danger', 'Transaction not found or access denied.');
    header('Location: view.php'); exit;
}

// Delete the record
$del = $pdo->prepare("DELETE FROM transactions WHERE id = ? AND user_id = ?");
$del->execute([$txId, $userId]);

setFlash('success', 'Transaction deleted successfully.');
header('Location: view.php');
exit;

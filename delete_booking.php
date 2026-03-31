<?php
session_start();
require_once 'db.php';

// --- 1. SESSION CHECK ---
// Ensure the person is actually a logged-in admin
if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true) {
    die("Access Denied: You must be logged in to perform this action.");
}

// --- 2. CSRF TOKEN CHECK ---
// Validate that the delete request came from your dashboard and not a malicious link
if (!isset($_GET['token']) || $_GET['token'] !== $_SESSION['csrf_token']) {
    die("Security Error: Invalid Request Token. Delete action blocked.");
}

// --- 3. SECURE DELETE ---
if (isset($_GET['id'])) {
    $id = $_GET['id'];
    
    // We use a prepared statement to prevent SQL Injection
    $stmt = $pdo->prepare("DELETE FROM bookings WHERE id = ?");
    
    if ($stmt->execute([$id])) {
        // Optional: Redirect with a success message
        header("Location: admin.php?status=deleted");
    } else {
        // Optional: Redirect with an error message
        header("Location: admin.php?status=error");
    }
} else {
    header("Location: admin.php");
}
exit();
?>
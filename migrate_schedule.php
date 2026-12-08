<?php
ini_set('display_errors', 1);
error_reporting(E_ALL);

/**
 * Migration: Add scheduled_at column to tickets table.
 * Run once in browser, then delete this file.
 */

$conn = new mysqli('localhost', 'root', '', 'bura_helpdesk');
if ($conn->connect_error) {
    die("<p style='font-family:sans-serif;color:red;padding:20px'>❌ DB Connection failed: " . $conn->connect_error . "</p>");
}

// Check if column already exists
$result = $conn->query("SHOW COLUMNS FROM tickets LIKE 'scheduled_at'");

if ($result && $result->num_rows > 0) {
    echo "<p style='font-family:sans-serif;color:orange;padding:20px'>⚠️ Column <code>scheduled_at</code> already exists. Nothing to do.</p>";
} else {
    $r = $conn->query("ALTER TABLE tickets ADD COLUMN scheduled_at DATETIME NULL DEFAULT NULL AFTER resolved_at");
    if ($r) {
        echo "<p style='font-family:sans-serif;color:green;padding:20px'>✅ Migration complete. <code>scheduled_at</code> column added to tickets table.</p>";
    } else {
        echo "<p style='font-family:sans-serif;color:red;padding:20px'>❌ Migration failed: " . $conn->error . "</p>";
    }
}

echo "<p style='font-family:sans-serif;padding:0 20px'><strong>Delete this file after running.</strong> <a href='index.php'>Go to Login</a></p>";
$conn->close();

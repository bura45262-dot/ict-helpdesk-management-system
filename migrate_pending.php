<?php
/**
 * One-time migration:
 *  1. Adds 'pending' to the users.status ENUM
 *  2. Creates the password_resets table for OTP-based password reset
 * Run this once on an existing database, then delete this file.
 */
$conn = new mysqli('localhost','root','','bura_helpdesk');
if($conn->connect_error) die("DB error: ".$conn->connect_error);

$r1 = $conn->query("ALTER TABLE users MODIFY COLUMN status ENUM('active','inactive','pending') DEFAULT 'active'");
$r2 = $conn->query("CREATE TABLE IF NOT EXISTS password_resets(
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    otp_code VARCHAR(6) NOT NULL,
    expires_at DATETIME NOT NULL,
    used TINYINT(1) DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE CASCADE
)");

if($r1 && $r2){
    echo "<p style='font-family:sans-serif;color:green;padding:20px'>✅ Migration complete. <code>pending</code> status and <code>password_resets</code> table are ready.</p>";
    echo "<p style='font-family:sans-serif;padding:0 20px'><strong>Delete this file now.</strong> <a href='index.php'>Go to Login</a></p>";
} else {
    echo "<p style='font-family:sans-serif;color:red;padding:20px'>❌ Migration failed: ".$conn->error."</p>";
}
$conn->close();

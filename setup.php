<?php
$conn = new mysqli('localhost','root','');
if($conn->connect_error) die("<h2 style='color:red;font-family:sans-serif'>MySQL not running: ".$conn->connect_error."</h2>");
$conn->query("CREATE DATABASE IF NOT EXISTS bura_helpdesk");
$conn->select_db('bura_helpdesk');
$conn->query("CREATE TABLE IF NOT EXISTS users(id INT AUTO_INCREMENT PRIMARY KEY,name VARCHAR(100) NOT NULL,email VARCHAR(100) UNIQUE NOT NULL,password VARCHAR(255) NOT NULL,role ENUM('admin','technician','user') DEFAULT 'user',department VARCHAR(100),phone VARCHAR(20),status ENUM('active','inactive','pending') DEFAULT 'active',created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP)");
$conn->query("ALTER TABLE users MODIFY COLUMN status ENUM('active','inactive','pending') DEFAULT 'active'");
$conn->query("CREATE TABLE IF NOT EXISTS tickets(id INT AUTO_INCREMENT PRIMARY KEY,ticket_number VARCHAR(20) UNIQUE NOT NULL,title VARCHAR(255) NOT NULL,description TEXT NOT NULL,category ENUM('hardware','software','network','email','printer','other') NOT NULL,priority ENUM('low','medium','high','critical') DEFAULT 'medium',status ENUM('open','in_progress','resolved','closed') DEFAULT 'open',user_id INT NOT NULL,assigned_to INT DEFAULT NULL,scheduled_at DATETIME NULL DEFAULT NULL,resolved_at TIMESTAMP NULL,created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE CASCADE,FOREIGN KEY(assigned_to) REFERENCES users(id) ON DELETE SET NULL)");
$schedCol = $conn->query("SHOW COLUMNS FROM tickets LIKE 'scheduled_at'");
if($schedCol && $schedCol->num_rows===0){
    $conn->query("ALTER TABLE tickets ADD COLUMN scheduled_at DATETIME NULL DEFAULT NULL AFTER assigned_to");
}
$conn->query("CREATE TABLE IF NOT EXISTS ticket_comments(id INT AUTO_INCREMENT PRIMARY KEY,ticket_id INT NOT NULL,user_id INT NOT NULL,comment TEXT NOT NULL,created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,FOREIGN KEY(ticket_id) REFERENCES tickets(id) ON DELETE CASCADE,FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE CASCADE)");
$conn->query("CREATE TABLE IF NOT EXISTS password_resets(id INT AUTO_INCREMENT PRIMARY KEY,user_id INT NOT NULL,otp_code VARCHAR(6) NOT NULL,expires_at DATETIME NOT NULL,used TINYINT(1) DEFAULT 0,created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE CASCADE)");
$conn->query("SET FOREIGN_KEY_CHECKS=0");
$conn->query("TRUNCATE TABLE password_resets");
$conn->query("TRUNCATE TABLE ticket_comments");
$conn->query("TRUNCATE TABLE tickets");
$conn->query("TRUNCATE TABLE users");
$conn->query("SET FOREIGN_KEY_CHECKS=1");
$h = password_hash('password', PASSWORD_DEFAULT);
$conn->query("INSERT INTO users(name,email,password,role,department,status) VALUES('System Admin','admin@helpdesk.com','$h','admin','IT Department','active'),('John Technician','tech@helpdesk.com','$h','technician','IT Support','active'),('Jane User','user@helpdesk.com','$h','user','Finance','active')");
$uid=$conn->query("SELECT id FROM users WHERE email='user@helpdesk.com'")->fetch_assoc()['id'];
$tid=$conn->query("SELECT id FROM users WHERE email='tech@helpdesk.com'")->fetch_assoc()['id'];
$conn->query("INSERT INTO tickets(ticket_number,title,description,category,priority,status,user_id,assigned_to) VALUES('TKT-001','Computer not turning on','Desktop does not power on.','hardware','high','open',$uid,NULL),('TKT-002','Cannot access email','Error in Outlook.','email','medium','in_progress',$uid,$tid),('TKT-003','Slow internet','Internet slow for 2 days.','network','low','resolved',$uid,$tid),('TKT-004','Printer offline','Office printer shows offline.','printer','medium','open',$uid,NULL)");
$ok = password_verify('password',$h);
?><!DOCTYPE html><html><head><title>Setup</title>
<style>*{margin:0;padding:0;box-sizing:border-box;}body{font-family:'Segoe UI',sans-serif;background:#1a237e;min-height:100vh;display:flex;align-items:center;justify-content:center;}
.box{background:#fff;border-radius:16px;padding:40px;width:500px;box-shadow:0 20px 60px rgba(0,0,0,.4);}
h2{color:#1a237e;margin-bottom:20px;}p{margin:8px 0;font-size:.95rem;}
.ok{color:#2e7d32;font-weight:700;}.err{color:#c62828;font-weight:700;}
table{width:100%;border-collapse:collapse;margin:16px 0;}th,td{padding:10px;border:1px solid #e0e0e0;font-size:.9rem;}th{background:#e8eaf6;color:#1a237e;}
.btn{display:block;text-align:center;padding:14px;background:#1565c0;color:#fff;border-radius:10px;text-decoration:none;font-weight:700;margin-top:20px;}
.warn{background:#fff3e0;border:1px solid #ffb74d;padding:12px;border-radius:8px;margin-top:16px;color:#e65100;font-size:.85rem;}</style></head>
<body><div class="box">
<h2>✅ BURA ICT Helpdesk — Setup Done</h2>
<p>Database: <span class="ok">bura_helpdesk created</span></p>
<p>Tables: <span class="ok">created</span></p>
<p>Hash test: <span class="<?=$ok?'ok':'err'?>"><?=$ok?'PASSED':'FAILED'?></span></p>
<p>Users: <span class="ok">3 inserted</span></p>
<p>Tickets: <span class="ok">4 sample tickets</span></p>
<h3 style="margin-top:20px;color:#1a237e">Login Credentials</h3>
<table><tr><th>Role</th><th>Email</th><th>Password</th></tr>
<tr><td>Admin</td><td>admin@helpdesk.com</td><td><b>password</b></td></tr>
<tr><td>Technician</td><td>tech@helpdesk.com</td><td><b>password</b></td></tr>
<tr><td>User</td><td>user@helpdesk.com</td><td><b>password</b></td></tr></table>
<a class="btn" href="index.php">→ Go to Login</a>
<div class="warn">⚠️ Delete setup.php after logging in!</div>
</div></body></html>

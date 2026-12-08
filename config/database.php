<?php
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'bura_helpdesk');

$conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
if ($conn->connect_error) {
    $setupPath = (basename(dirname($_SERVER['SCRIPT_NAME'] ?? '')) === 'pages') ? '../setup.php' : 'setup.php';
    die("<div style='font-family:sans-serif;padding:20px;color:red'>
        <h2>Database Error</h2><p>".htmlspecialchars($conn->connect_error)."</p>
        <p>Run <a href='".htmlspecialchars($setupPath)."'>setup.php</a> first.</p></div>");
}
$conn->set_charset('utf8mb4');

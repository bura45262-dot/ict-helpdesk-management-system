<?php
if (session_status() === PHP_SESSION_NONE) session_start();
if (!isset($_SESSION['user_id'])) { header('Location: ../index.php'); exit(); }
require_once '../config/database.php';

$userId = (int)$_SESSION['user_id'];
$authStmt = $conn->prepare("SELECT id, name, role, department, status FROM users WHERE id=?");
$authStmt->bind_param('i', $userId);
$authStmt->execute();
$authUser = $authStmt->get_result()->fetch_assoc();
$authStmt->close();

if (!$authUser || $authUser['status'] !== 'active') {
    session_unset();
    session_destroy();
    header('Location: ../index.php');
    exit();
}

$userId      = (int)$authUser['id'];
$userName    = $authUser['name'];
$userRole    = $authUser['role'];
$userDept    = $authUser['department'] ?? '';
$_SESSION['user_id']   = $userId;
$_SESSION['user_name'] = $userName;
$_SESSION['user_role'] = $userRole;
$_SESSION['user_dept'] = $userDept;
$currentPage = basename($_SERVER['PHP_SELF'], '.php');

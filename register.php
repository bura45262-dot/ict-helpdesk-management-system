<?php
session_start();
if (isset($_SESSION['user_id'])) { header('Location: pages/dashboard.php'); exit(); }
require_once 'config/database.php';
$success = $error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name  = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $pass  = $_POST['password'] ?? '';
    $conf  = $_POST['confirm'] ?? '';
    $dept  = trim($_POST['department'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    if (!$name||!$email||!$pass||!$conf) { $error='All required fields must be filled.'; }
    elseif (!filter_var($email,FILTER_VALIDATE_EMAIL)) { $error='Invalid email address.'; }
    elseif (strlen($pass)<6) { $error='Password must be at least 6 characters.'; }
    elseif ($pass!==$conf) { $error='Passwords do not match.'; }
    else {
        $chk=$conn->prepare("SELECT id FROM users WHERE email=?");
        $chk->bind_param('s',$email); $chk->execute(); $chk->store_result();
        if ($chk->num_rows>0) { $error='Email already registered.'; }
        else {
            $h=password_hash($pass,PASSWORD_DEFAULT);
            $st=$conn->prepare("INSERT INTO users(name,email,password,role,department,phone,status) VALUES(?,?,?,'user',?,?,'pending')");
            $st->bind_param('sssss',$name,$email,$h,$dept,$phone);
            if ($st->execute()) $success='Registration submitted! Your account is pending admin approval. You will be able to login once approved.';
            else $error='Registration failed. Try again.';
            $st->close();
        }
        $chk->close();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Register - BURA ICT Helpdesk</title>
<link rel="stylesheet" href="pages/assets/css/style.css">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body class="auth-page">
<div class="auth-wrapper">
    <div class="auth-card">
        <div class="auth-card-header">
            <a href="index.php" class="back-link"><i class="fas fa-arrow-left"></i> Back to Login</a>
            <div class="auth-icon"><i class="fas fa-user-plus"></i></div>
            <h2>Create Account</h2>
            <p>Register as an End User</p>
        </div>
        <div class="auth-info"><i class="fas fa-info-circle"></i> New accounts require <strong>admin approval</strong> before you can login.</div>
        <?php if($success): ?>
        <div class="msg success"><i class="fas fa-check-circle"></i> <?= htmlspecialchars($success) ?></div>
        <?php elseif($error): ?>
        <div class="msg error"><i class="fas fa-exclamation-circle"></i> <?= htmlspecialchars($error) ?></div>
        <?php endif; ?>
        <?php if(!$success): ?>
        <form method="POST" class="auth-form">
            <div class="form-row">
                <div class="field-wrap">
                    <label>Full Name <span>*</span></label>
                    <div class="field"><i class="fas fa-user field-icon"></i><input type="text" name="name" placeholder="Full name" value="<?= htmlspecialchars($_POST['name']??'') ?>" required></div>
                </div>
                <div class="field-wrap">
                    <label>Email <span>*</span></label>
                    <div class="field"><i class="fas fa-envelope field-icon"></i><input type="email" name="email" placeholder="Email address" value="<?= htmlspecialchars($_POST['email']??'') ?>" required></div>
                </div>
            </div>
            <div class="form-row">
                <div class="field-wrap">
                    <label>Password <span>*</span></label>
                    <div class="field"><i class="fas fa-lock field-icon"></i><input type="password" name="password" placeholder="Min 6 characters" required></div>
                </div>
                <div class="field-wrap">
                    <label>Confirm Password <span>*</span></label>
                    <div class="field"><i class="fas fa-lock field-icon"></i><input type="password" name="confirm" placeholder="Repeat password" required></div>
                </div>
            </div>
            <div class="form-row">
                <div class="field-wrap">
                    <label>Department</label>
                    <div class="field"><i class="fas fa-building field-icon"></i><input type="text" name="department" placeholder="Your department" value="<?= htmlspecialchars($_POST['department']??'') ?>"></div>
                </div>
                <div class="field-wrap">
                    <label>Phone</label>
                    <div class="field"><i class="fas fa-phone field-icon"></i><input type="text" name="phone" placeholder="Phone number" value="<?= htmlspecialchars($_POST['phone']??'') ?>"></div>
                </div>
            </div>
            <button type="submit" class="login-btn"><i class="fas fa-user-plus"></i> Create Account</button>
        </form>
        <?php endif; ?>
        <div class="auth-footer">Already have an account? <a href="index.php">Sign In</a></div>
    </div>
</div>
</body>
</html>

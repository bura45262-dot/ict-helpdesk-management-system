<?php
session_start();
if (isset($_SESSION['user_id'])) { header('Location: pages/dashboard.php'); exit(); }
require_once 'config/database.php';
require_once 'includes/mailer.php';

$step    = $_POST['step'] ?? '1';
$success = $error = '';
$user    = null;

// STEP 1 — find account by email
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $step === '1') {
    $email = trim($_POST['email'] ?? '');
    if (!$email) {
        $error = 'Please enter your email.';
    } else {
        $st = $conn->prepare("SELECT id,name,email FROM users WHERE email=? AND status='active'");
        $st->bind_param('s', $email);
        $st->execute();
        $user = $st->get_result()->fetch_assoc();
        $st->close();
        if (!$user) {
            $error = 'No active account found with that email.';
        } else {
            $step = '2';
        }
    }
// STEP 2 — set new password
} elseif ($_SERVER['REQUEST_METHOD'] === 'POST' && $step === '2') {
    $email   = trim($_POST['email'] ?? '');
    $new     = $_POST['new_password'] ?? '';
    $confirm = $_POST['confirm_password'] ?? '';

    // Re-fetch user
    $st = $conn->prepare("SELECT id,name,email FROM users WHERE email=? AND status='active'");
    $st->bind_param('s', $email);
    $st->execute();
    $user = $st->get_result()->fetch_assoc();
    $st->close();

    if (!$user) {
        $error = 'Invalid request.'; $step = '1';
    } elseif (strlen($new) < 6) {
        $error = 'Password must be at least 6 characters.'; $step = '2';
    } elseif ($new !== $confirm) {
        $error = 'Passwords do not match.'; $step = '2';
    } else {
        $hash = password_hash($new, PASSWORD_DEFAULT);
        $up = $conn->prepare("UPDATE users SET password=? WHERE id=?");
        $up->bind_param('si', $hash, $user['id']);
        if ($up->execute()) {
            $mailSent = sendPasswordResetEmail($user['email'], $user['name']);
            $success = $mailSent
                ? 'Password reset successfully! A confirmation email has been sent. You can now login.'
                : 'Password reset successfully! You can now login.';
            $step = 'done';
        } else {
            $error = 'Failed to reset password.'; $step = '2';
        }
        $up->close();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Forgot Password - BURA ICT Helpdesk</title>
<link rel="stylesheet" href="pages/assets/css/style.css">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body class="auth-page">
<div class="auth-wrapper">
    <div class="auth-card">
        <div class="auth-card-header">
            <a href="index.php" class="back-link"><i class="fas fa-arrow-left"></i> Back to Login</a>
            <div class="auth-icon"><i class="fas fa-key"></i></div>
            <h2>Reset Password</h2>
            <p><?= $step === '2' ? 'Set your new password' : 'Enter your email to reset' ?></p>
        </div>

        <?php if($success): ?>
        <div class="msg success"><i class="fas fa-check-circle"></i> <?= htmlspecialchars($success) ?> <a href="index.php">Login →</a></div>
        <?php elseif($error): ?>
        <div class="msg error"><i class="fas fa-exclamation-circle"></i> <?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <?php if($step === '1'): ?>
        <!-- STEP 1: Enter Email -->
        <form method="POST" class="auth-form">
            <input type="hidden" name="step" value="1">
            <div class="field-wrap full" style="margin-bottom:16px;">
                <label>Email Address <span>*</span></label>
                <div class="field">
                    <i class="fas fa-envelope field-icon"></i>
                    <input type="email" name="email" placeholder="Your registered email" value="<?= htmlspecialchars($_POST['email'] ?? '') ?>" required>
                </div>
            </div>
            <button type="submit" class="login-btn"><i class="fas fa-search"></i> Find Account</button>
        </form>

        <?php elseif($step === '2'): ?>
        <!-- STEP 2: Set New Password -->
        <div class="msg success" style="margin-bottom:16px;"><i class="fas fa-user-check"></i> Account found: <strong><?= htmlspecialchars($user['name']) ?></strong></div>
        <form method="POST" class="auth-form">
            <input type="hidden" name="step" value="2">
            <input type="hidden" name="email" value="<?= htmlspecialchars($user['email']) ?>">
            <div class="field-wrap full" style="margin-bottom:14px;">
                <label>New Password <span>*</span></label>
                <div class="field">
                    <i class="fas fa-lock field-icon"></i>
                    <input type="password" name="new_password" placeholder="Min 6 characters" required>
                </div>
            </div>
            <div class="field-wrap full" style="margin-bottom:16px;">
                <label>Confirm Password <span>*</span></label>
                <div class="field">
                    <i class="fas fa-lock field-icon"></i>
                    <input type="password" name="confirm_password" placeholder="Repeat new password" required>
                </div>
            </div>
            <button type="submit" class="login-btn"><i class="fas fa-save"></i> Reset Password</button>
        </form>
        <?php endif; ?>

        <div class="auth-footer" style="margin-top:16px;">
            Remember your password? <a href="index.php">Sign In</a>
        </div>
    </div>
</div>
</body>
</html>

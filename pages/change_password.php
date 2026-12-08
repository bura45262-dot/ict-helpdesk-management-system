<?php
require_once '../includes/auth.php';
require_once '../includes/mailer.php';

$success = $error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $current  = $_POST['current_password'] ?? '';
    $new      = $_POST['new_password'] ?? '';
    $confirm  = $_POST['confirm_password'] ?? '';

    if (!$current || !$new || !$confirm) {
        $error = 'All fields are required.';
    } elseif (strlen($new) < 6) {
        $error = 'New password must be at least 6 characters.';
    } elseif ($new !== $confirm) {
        $error = 'New passwords do not match.';
    } else {
        // Verify current password
        $st = $conn->prepare("SELECT password FROM users WHERE id=?");
        $st->bind_param('i', $userId);
        $st->execute();
        $row = $st->get_result()->fetch_assoc();
        $st->close();

        if (!$row || !password_verify($current, $row['password'])) {
            $error = 'Current password is incorrect.';
        } else {
            $hash = password_hash($new, PASSWORD_DEFAULT);
            $up = $conn->prepare("UPDATE users SET password=? WHERE id=?");
            $up->bind_param('si', $hash, $userId);
            if ($up->execute()) {
                // Fetch user email and name for the confirmation email
                $uq = $conn->prepare("SELECT name, email FROM users WHERE id=?");
                $uq->bind_param('i', $userId);
                $uq->execute();
                $urow = $uq->get_result()->fetch_assoc();
                $uq->close();
                $mailSent = sendPasswordChangedEmail($urow['email'], $urow['name']);
                $success = $mailSent
                    ? 'Password changed successfully! A confirmation email has been sent to your address.'
                    : 'Password changed successfully!';
            } else {
                $error = 'Failed to update password.';
            }
            $up->close();
        }
    }
}

require_once '../includes/layout.php';
?>

<div class="page-header">
    <div><h1><i class="fas fa-key"></i> Change Password</h1><p>Update your account password</p></div>
</div>

<?php if($success): ?><div class="msg success"><i class="fas fa-check-circle"></i> <?= htmlspecialchars($success) ?></div><?php endif; ?>
<?php if($error): ?><div class="msg error"><i class="fas fa-exclamation-circle"></i> <?= htmlspecialchars($error) ?></div><?php endif; ?>

<div class="card form-card" style="max-width:480px;">
    <div class="card-head"><h2><i class="fas fa-lock"></i> Update Password</h2></div>
    <form method="POST" class="form-body">
        <div class="field-wrap full">
            <label>Current Password <span class="req">*</span></label>
            <input type="password" name="current_password" placeholder="Enter current password" required>
        </div>
        <div class="field-wrap full">
            <label>New Password <span class="req">*</span></label>
            <input type="password" name="new_password" placeholder="Min 6 characters" required>
        </div>
        <div class="field-wrap full">
            <label>Confirm New Password <span class="req">*</span></label>
            <input type="password" name="confirm_password" placeholder="Repeat new password" required>
        </div>
        <div class="form-actions">
            <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Update Password</button>
            <a href="dashboard.php" class="btn btn-outline">Cancel</a>
        </div>
    </form>
</div>

<?php require_once '../includes/layout_end.php'; ?>

<?php
require_once '../includes/auth.php';

$id = (int)($_GET['id'] ?? 0);
if (!$id) { header('Location: tickets.php'); exit(); }

// Get ticket — users can only see their own
$where = $userRole === 'user' ? "AND t.user_id=$userId" : ($userRole === 'technician' ? "AND (t.assigned_to=$userId OR t.user_id=$userId)" : '');
$ticket = $conn->query("SELECT t.*,u.name uname,u.email uemail,tc.name tname FROM tickets t JOIN users u ON t.user_id=u.id LEFT JOIN users tc ON t.assigned_to=tc.id WHERE t.id=$id $where")->fetch_assoc();

if (!$ticket) { header('Location: tickets.php'); exit(); }

$success = $error = '';

// Handle comment submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['comment'])) {
    $comment = trim($_POST['comment'] ?? '');
    if ($comment) {
        $st = $conn->prepare("INSERT INTO ticket_comments(ticket_id,user_id,comment) VALUES(?,?,?)");
        $st->bind_param('iis', $id, $userId, $comment);
        if ($st->execute()) {
            $success = 'Comment added.';
            header("Location: view_ticket.php?id=$id&success=1"); exit();
        } else { $error = 'Failed to add comment.'; }
        $st->close();
    } else { $error = 'Comment cannot be empty.'; }
}

// Handle user closing resolved ticket
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['close_ticket'])) {
    if ($userRole === 'user' && $ticket['status'] === 'resolved') {
        $conn->query("UPDATE tickets SET status='closed' WHERE id=$id AND user_id=$userId");
        header("Location: view_ticket.php?id=$id"); exit();
    }
}

// Handle admin reopening closed ticket
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['reopen_ticket'])) {
    if ($userRole === 'admin') {
        $conn->query("UPDATE tickets SET status='open', assigned_to=NULL, resolved_at=NULL, scheduled_at=NULL WHERE id=$id");
        header("Location: view_ticket.php?id=$id"); exit();
    }
}

// Handle technician setting scheduled visit time
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['schedule_action'])) {
    if ($userRole === 'technician' && (int)$ticket['assigned_to'] === $userId) {
        if ($_POST['schedule_action'] === 'set') {
            $rawScheduled = trim($_POST['scheduled_at'] ?? '');
            $dt = DateTime::createFromFormat('Y-m-d\TH:i', $rawScheduled) ?: DateTime::createFromFormat('Y-m-d H:i:s', $rawScheduled);
            if ($dt) {
                $scheduled = $dt->format('Y-m-d H:i:s');
                $st = $conn->prepare("UPDATE tickets SET scheduled_at=? WHERE id=? AND assigned_to=?");
                $st->bind_param('sii', $scheduled, $id, $userId);
                if ($st->execute()) {
                    $success = 'Visit time scheduled. The user will see it on their ticket.';
                } else { $error = 'Failed to set schedule.'; }
                $st->close();
            } else { $error = 'Please select a valid date and time.'; }
        } elseif ($_POST['schedule_action'] === 'clear') {
            $conn->query("UPDATE tickets SET scheduled_at=NULL WHERE id=$id AND assigned_to=$userId");
            $success = 'Scheduled visit time cleared.';
        }
        // Re-fetch ticket to show updated value
        $ticket = $conn->query("SELECT t.*,u.name uname,u.email uemail,tc.name tname FROM tickets t JOIN users u ON t.user_id=u.id LEFT JOIN users tc ON t.assigned_to=tc.id WHERE t.id=$id")->fetch_assoc();
    }
}

if (isset($_GET['success'])) $success = 'Comment added successfully.';

// Get comments
$comments = $conn->query("SELECT c.*,u.name uname,u.role urole FROM ticket_comments c JOIN users u ON c.user_id=u.id WHERE c.ticket_id=$id ORDER BY c.created_at ASC");

require_once '../includes/layout.php';
?>

<div class="page-header">
    <div>
        <h1><i class="fas fa-ticket-alt"></i> <?= htmlspecialchars($ticket['ticket_number']) ?></h1>
        <p><?= htmlspecialchars($ticket['title']) ?></p>
    </div>
    <a href="tickets.php" class="btn btn-outline"><i class="fas fa-arrow-left"></i> Back</a>
</div>

<?php if($success): ?><div class="msg success"><i class="fas fa-check-circle"></i> <?= htmlspecialchars($success) ?></div><?php endif; ?>
<?php if($error): ?><div class="msg error"><i class="fas fa-exclamation-circle"></i> <?= htmlspecialchars($error) ?></div><?php endif; ?>

<div class="ticket-detail-grid">

    <!-- LEFT: Ticket Info -->
    <div>
        <div class="card">
            <div class="card-head"><h2><i class="fas fa-info-circle"></i> Ticket Details</h2></div>
            <div class="card-body">
                <div class="detail-row"><span class="detail-label">Ticket #</span><span class="tkt-num"><?= htmlspecialchars($ticket['ticket_number']) ?></span></div>
                <div class="detail-row"><span class="detail-label">Title</span><span><?= htmlspecialchars($ticket['title']) ?></span></div>
                <div class="detail-row"><span class="detail-label">Category</span><span class="tag"><?= ucfirst($ticket['category']) ?></span></div>
                <div class="detail-row"><span class="detail-label">Priority</span><span class="badge pri-<?= $ticket['priority'] ?>"><?= ucfirst($ticket['priority']) ?></span></div>
                <div class="detail-row"><span class="detail-label">Status</span><span class="badge sts-<?= $ticket['status'] ?>"><?= ucfirst(str_replace('_',' ',$ticket['status'])) ?></span></div>
                <div class="detail-row"><span class="detail-label">Submitted By</span><span><?= htmlspecialchars($ticket['uname']) ?></span></div>
                <div class="detail-row"><span class="detail-label">Assigned To</span><span><?= $ticket['tname'] ? htmlspecialchars($ticket['tname']) : '<span class="na">Unassigned</span>' ?></span></div>
                <div class="detail-row"><span class="detail-label">Created</span><span class="date"><?= date('M d, Y H:i', strtotime($ticket['created_at'])) ?></span></div>
                <?php if($ticket['resolved_at']): ?>
                <div class="detail-row"><span class="detail-label">Resolved</span><span class="date"><?= date('M d, Y H:i', strtotime($ticket['resolved_at'])) ?></span></div>
                <?php endif; ?>
                <?php if(!empty($ticket['scheduled_at'])): ?>
                <div class="detail-row">
                    <span class="detail-label">Scheduled</span>
                    <span class="scheduled-badge"><i class="fas fa-calendar-check"></i> <?= date('M d, Y \a\t H:i', strtotime($ticket['scheduled_at'])) ?></span>
                </div>
                <?php endif; ?>
                <div class="detail-desc">
                    <span class="detail-label">Description</span>
                    <p><?= nl2br(htmlspecialchars($ticket['description'])) ?></p>
                </div>
            </div>
        </div>

        <!-- Close button for user on resolved tickets -->
        <?php if($userRole === 'user' && $ticket['status'] === 'resolved'): ?>
        <div class="card">
            <div class="card-body">
                <p style="color:#64748b;font-size:.875rem;margin-bottom:12px;">Issue resolved? You can close this ticket.</p>
                <form method="POST">
                    <input type="hidden" name="close_ticket" value="1">
                    <button type="submit" class="btn btn-danger" onclick="return confirm('Close this ticket?')"><i class="fas fa-times-circle"></i> Close Ticket</button>
                </form>
            </div>
        </div>
        <?php endif; ?>

        <!-- Reopen button for admin on closed tickets -->
        <?php if($userRole === 'admin' && $ticket['status'] === 'closed'): ?>
        <div class="card">
            <div class="card-body">
                <p style="color:#64748b;font-size:.875rem;margin-bottom:12px;">This ticket is closed. You can reopen it to reassign and resolve again.</p>
                <form method="POST">
                    <input type="hidden" name="reopen_ticket" value="1">
                    <button type="submit" class="btn btn-primary" onclick="return confirm('Reopen this ticket?')"><i class="fas fa-redo"></i> Reopen Ticket</button>
                </form>
            </div>
        </div>
        <?php endif; ?>

        <!-- Technician: Schedule visit time -->
        <?php if($userRole === 'technician' && $ticket['assigned_to'] == $userId && $ticket['status'] !== 'resolved' && $ticket['status'] !== 'closed'): ?>
        <div class="card schedule-card">
            <div class="card-head"><h2><i class="fas fa-calendar-alt"></i> Schedule Visit</h2></div>
            <div class="card-body">
                <p style="color:#64748b;font-size:.875rem;margin-bottom:14px;">Set a date and time to visit the user and fix the issue. They will see this on their ticket.</p>
                <!-- Set / Update schedule -->
                <form method="POST">
                    <input type="hidden" name="schedule_action" value="set">
                    <div style="display:flex;gap:10px;align-items:flex-end;flex-wrap:wrap;">
                        <div style="flex:1;min-width:200px;">
                            <label style="font-size:.78rem;font-weight:600;color:#64748b;text-transform:uppercase;display:block;margin-bottom:6px;">Visit Date & Time</label>
                            <input type="datetime-local" name="scheduled_at"
                                value="<?= !empty($ticket['scheduled_at']) ? date('Y-m-d\TH:i', strtotime($ticket['scheduled_at'])) : '' ?>"
                                required
                                style="width:100%;padding:10px 12px;border:2px solid #e2e8f0;border-radius:10px;font-size:.875rem;background:#f8fafc;">
                        </div>
                        <button type="submit" class="btn btn-primary"><i class="fas fa-calendar-check"></i> <?= !empty($ticket['scheduled_at']) ? 'Update' : 'Set' ?> Schedule</button>
                    </div>
                </form>
                <?php if(!empty($ticket['scheduled_at'])): ?>
                <!-- Clear schedule — separate form to avoid field name conflict -->
                <form method="POST" style="margin-top:10px;" onsubmit="return confirm('Clear the scheduled time?')">
                    <input type="hidden" name="schedule_action" value="clear">
                    <button type="submit" class="btn btn-outline btn-sm"><i class="fas fa-times"></i> Clear Schedule</button>
                </form>
                <?php endif; ?>
            </div>
        </div>
        <?php endif; ?>

        <!-- User: Scheduled visit notification -->
        <?php if($userRole === 'user' && !empty($ticket['scheduled_at']) && $ticket['status'] !== 'resolved' && $ticket['status'] !== 'closed'): ?>
        <div class="card visit-alert-card">
            <div class="card-body" style="display:flex;align-items:flex-start;gap:14px;">
                <div style="font-size:2rem;line-height:1;">📅</div>
                <div>
                    <strong style="font-size:.95rem;color:#1e293b;display:block;margin-bottom:4px;">Technician Visit Scheduled</strong>
                    <p style="margin:0;font-size:.875rem;color:#475569;">
                        <strong><?= htmlspecialchars($ticket['tname'] ?? 'Your technician') ?></strong> will come to fix your issue on:<br>
                        <span style="font-size:1.05rem;font-weight:700;color:#2563eb;display:inline-block;margin-top:6px;">
                            <i class="fas fa-clock"></i> <?= date('l, F j, Y \a\t H:i', strtotime($ticket['scheduled_at'])) ?>
                        </span>
                    </p>
                </div>
            </div>
        </div>
        <?php endif; ?>
    </div>

    <!-- RIGHT: Comments -->
    <div>
        <div class="card">
            <div class="card-head"><h2><i class="fas fa-comments"></i> Comments <span class="count-tag"><?= $comments->num_rows ?></span></h2></div>
            <div class="comments-list">
                <?php if($comments->num_rows > 0): while($c = $comments->fetch_assoc()): ?>
                <div class="comment-item <?= $c['user_id'] == $userId ? 'mine' : '' ?>">
                    <div class="comment-avatar"><?= strtoupper(substr($c['uname'],0,1)) ?></div>
                    <div class="comment-body">
                        <div class="comment-meta">
                            <strong><?= htmlspecialchars($c['uname']) ?></strong>
                            <span class="role-tag role-<?= $c['urole'] ?>"><?= ucfirst($c['urole']) ?></span>
                            <span class="date"><?= date('M d, Y H:i', strtotime($c['created_at'])) ?></span>
                        </div>
                        <p><?= nl2br(htmlspecialchars($c['comment'])) ?></p>
                    </div>
                </div>
                <?php endwhile; else: ?>
                <div class="no-comments"><i class="fas fa-comment-slash"></i><p>No comments yet. Be the first to comment.</p></div>
                <?php endif; ?>
            </div>

            <!-- Add Comment -->
            <?php if($ticket['status'] !== 'closed'): ?>
            <div class="comment-form">
                <form method="POST">
                    <div class="comment-input-wrap">
                        <div class="comment-form-avatar"><?= strtoupper(substr($userName,0,1)) ?></div>
                        <div style="flex:1">
                            <textarea name="comment" rows="3" placeholder="Write a comment..." required></textarea>
                            <button type="submit" class="btn btn-primary btn-sm" style="margin-top:8px"><i class="fas fa-paper-plane"></i> Post Comment</button>
                        </div>
                    </div>
                </form>
            </div>
            <?php else: ?>
            <div class="comment-form"><p style="color:#94a3b8;font-size:.85rem;text-align:center;padding:8px 0"><i class="fas fa-lock"></i> This ticket is closed. No more comments.</p></div>
            <?php endif; ?>
        </div>
    </div>

</div>

<style>
.ticket-detail-grid{display:grid;grid-template-columns:1fr 1fr;gap:20px;}
.detail-row{display:flex;align-items:center;gap:12px;padding:10px 0;border-bottom:1px solid #f1f5f9;}
.detail-row:last-child{border:none;}
.detail-label{font-size:.78rem;font-weight:600;color:#94a3b8;text-transform:uppercase;width:110px;flex-shrink:0;}
.detail-desc{padding:12px 0;}
.detail-desc p{margin-top:8px;font-size:.875rem;color:#475569;line-height:1.7;background:#f8fafc;padding:12px;border-radius:10px;}
.comments-list{padding:0 20px;max-height:420px;overflow-y:auto;}
.comment-item{display:flex;gap:10px;padding:14px 0;border-bottom:1px solid #f1f5f9;}
.comment-item:last-child{border:none;}
.comment-avatar{width:34px;height:34px;border-radius:50%;background:linear-gradient(135deg,#2563eb,#60a5fa);color:#fff;display:flex;align-items:center;justify-content:center;font-weight:700;font-size:.8rem;flex-shrink:0;}
.comment-item.mine .comment-avatar{background:linear-gradient(135deg,#16a34a,#4ade80);}
.comment-body{flex:1;}
.comment-meta{display:flex;align-items:center;gap:8px;margin-bottom:6px;flex-wrap:wrap;}
.comment-meta strong{font-size:.85rem;color:#1e293b;}
.comment-meta .date{font-size:.75rem;color:#94a3b8;margin-left:auto;}
.comment-body p{font-size:.875rem;color:#475569;line-height:1.6;}
.no-comments{text-align:center;padding:32px 20px;color:#94a3b8;}
.no-comments i{font-size:2rem;margin-bottom:8px;display:block;}
.no-comments p{font-size:.875rem;}
.comment-form{padding:16px 20px;border-top:1px solid #f1f5f9;}
.comment-input-wrap{display:flex;gap:10px;}
.comment-form-avatar{width:34px;height:34px;border-radius:50%;background:linear-gradient(135deg,#2563eb,#60a5fa);color:#fff;display:flex;align-items:center;justify-content:center;font-weight:700;font-size:.8rem;flex-shrink:0;margin-top:2px;}
.comment-form textarea{width:100%;padding:10px 12px;border:2px solid #e2e8f0;border-radius:10px;font-size:.875rem;resize:none;font-family:inherit;background:#f8fafc;}
.comment-form textarea:focus{outline:none;border-color:#2563eb;background:#fff;}
.count-tag{background:#eff6ff;color:#2563eb;font-size:.72rem;padding:2px 8px;border-radius:20px;margin-left:6px;font-weight:600;}
@media(max-width:768px){.ticket-detail-grid{grid-template-columns:1fr;}}
/* Scheduled visit styles */
.scheduled-badge{display:inline-flex;align-items:center;gap:6px;background:#eff6ff;color:#1d4ed8;padding:4px 12px;border-radius:20px;font-size:.85rem;font-weight:600;}
.scheduled-badge i{color:#2563eb;}
.schedule-card{border:2px solid #e0f2fe;}
.schedule-card .card-head{background:#f0f9ff;}
.visit-alert-card{border:2px solid #2563eb;background:linear-gradient(135deg,#eff6ff,#dbeafe);}
</style>

<?php require_once '../includes/layout_end.php'; ?>

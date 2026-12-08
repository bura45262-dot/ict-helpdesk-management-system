<?php
require_once '../includes/auth.php';
if($userRole==='admin'){
    $total=$conn->query("SELECT COUNT(*) c FROM tickets")->fetch_assoc()['c'];
    $open=$conn->query("SELECT COUNT(*) c FROM tickets WHERE status='open'")->fetch_assoc()['c'];
    $prog=$conn->query("SELECT COUNT(*) c FROM tickets WHERE status='in_progress'")->fetch_assoc()['c'];
    $done=$conn->query("SELECT COUNT(*) c FROM tickets WHERE status='resolved'")->fetch_assoc()['c'];
    $tusers=$conn->query("SELECT COUNT(*) c FROM users WHERE role='user'")->fetch_assoc()['c'];
    $ttechs=$conn->query("SELECT COUNT(*) c FROM users WHERE role='technician'")->fetch_assoc()['c'];
    $rows=$conn->query("SELECT t.*,u.name uname,tc.name tname FROM tickets t JOIN users u ON t.user_id=u.id LEFT JOIN users tc ON t.assigned_to=tc.id ORDER BY t.created_at DESC LIMIT 8");
} elseif($userRole==='technician'){
    $total=$conn->query("SELECT COUNT(*) c FROM tickets WHERE assigned_to=$userId")->fetch_assoc()['c'];
    $open=$conn->query("SELECT COUNT(*) c FROM tickets WHERE assigned_to=$userId AND status='open'")->fetch_assoc()['c'];
    $prog=$conn->query("SELECT COUNT(*) c FROM tickets WHERE assigned_to=$userId AND status='in_progress'")->fetch_assoc()['c'];
    $done=$conn->query("SELECT COUNT(*) c FROM tickets WHERE assigned_to=$userId AND status='resolved'")->fetch_assoc()['c'];
    $rows=$conn->query("SELECT t.*,u.name uname,tc.name tname FROM tickets t JOIN users u ON t.user_id=u.id LEFT JOIN users tc ON t.assigned_to=tc.id WHERE t.assigned_to=$userId ORDER BY t.created_at DESC LIMIT 8");
} else {
    $total=$conn->query("SELECT COUNT(*) c FROM tickets WHERE user_id=$userId")->fetch_assoc()['c'];
    $open=$conn->query("SELECT COUNT(*) c FROM tickets WHERE user_id=$userId AND status='open'")->fetch_assoc()['c'];
    $prog=$conn->query("SELECT COUNT(*) c FROM tickets WHERE user_id=$userId AND status='in_progress'")->fetch_assoc()['c'];
    $done=$conn->query("SELECT COUNT(*) c FROM tickets WHERE user_id=$userId AND status='resolved'")->fetch_assoc()['c'];
    $rows=$conn->query("SELECT t.*,u.name uname,tc.name tname FROM tickets t JOIN users u ON t.user_id=u.id LEFT JOIN users tc ON t.assigned_to=tc.id WHERE t.user_id=$userId ORDER BY t.created_at DESC LIMIT 8");
}
require_once '../includes/layout.php';
?>
<div class="page-header">
    <div><h1>Dashboard</h1><p>Welcome back, <strong><?= htmlspecialchars($userName) ?></strong></p></div>
    <?php if($userRole!=='technician'): ?><a href="create_ticket.php" class="btn btn-primary"><i class="fas fa-plus"></i> New Ticket</a><?php endif; ?>
</div>

<div class="stats-row">
    <div class="stat-box blue"><i class="fas fa-ticket-alt"></i><div><h3><?=$total?></h3><p>Total Tickets</p></div></div>
    <div class="stat-box orange"><i class="fas fa-folder-open"></i><div><h3><?=$open?></h3><p>Open</p></div></div>
    <div class="stat-box yellow"><i class="fas fa-spinner"></i><div><h3><?=$prog?></h3><p>In Progress</p></div></div>
    <div class="stat-box green"><i class="fas fa-check-circle"></i><div><h3><?=$done?></h3><p>Resolved</p></div></div>
    <?php if($userRole==='admin'): ?>
    <div class="stat-box purple"><i class="fas fa-users"></i><div><h3><?=$tusers?></h3><p>End Users</p></div></div>
    <div class="stat-box teal"><i class="fas fa-tools"></i><div><h3><?=$ttechs?></h3><p>Technicians</p></div></div>
    <?php endif; ?>
</div>

<div class="card">
    <div class="card-head"><h2><i class="fas fa-clock"></i> Recent Tickets</h2><a href="tickets.php" class="btn btn-sm btn-outline">View All</a></div>
    <div class="table-wrap">
        <table class="tbl">
            <thead><tr><th>Ticket #</th><th>Title</th><th>Category</th><th>Priority</th><th>Status</th><?php if($userRole!=='user'): ?><th>User</th><?php endif; ?><th>Assigned</th><th>Date</th></tr></thead>
            <tbody>
            <?php if($rows&&$rows->num_rows>0): while($r=$rows->fetch_assoc()): ?>
            <tr>
                <td><span class="tkt-num"><?=htmlspecialchars($r['ticket_number'])?></span></td>
                <td class="tbl-title"><a href="view_ticket.php?id=<?=$r['id']?>" style="color:#2563eb;font-weight:600;"><?=htmlspecialchars($r['title'])?></a></td>
                <td><span class="tag"><?=ucfirst($r['category'])?></span></td>
                <td><span class="badge pri-<?=$r['priority']?>"><?=ucfirst($r['priority'])?></span></td>
                <td><span class="badge sts-<?=$r['status']?>"><?=ucfirst(str_replace('_',' ',$r['status']))?></span></td>
                <?php if($userRole!=='user'): ?><td><?=htmlspecialchars($r['uname'])?></td><?php endif; ?>
                <td><?=$r['tname']?htmlspecialchars($r['tname']):'<span class="na">Unassigned</span>'?></td>
                <td class="date"><?=date('M d, Y',strtotime($r['created_at']))?></td>
            </tr>
            <?php endwhile; else: ?>
            <tr><td colspan="<?=$userRole!=='user'?8:7?>" class="empty">No tickets found.</td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?php require_once '../includes/layout_end.php'; ?>

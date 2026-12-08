<?php
require_once '../includes/auth.php';
if($userRole!=='admin'){header('Location: dashboard.php');exit();}
$s=['total'=>$conn->query("SELECT COUNT(*) c FROM tickets")->fetch_assoc()['c'],'open'=>$conn->query("SELECT COUNT(*) c FROM tickets WHERE status='open'")->fetch_assoc()['c'],'prog'=>$conn->query("SELECT COUNT(*) c FROM tickets WHERE status='in_progress'")->fetch_assoc()['c'],'resolved'=>$conn->query("SELECT COUNT(*) c FROM tickets WHERE status='resolved'")->fetch_assoc()['c'],'closed'=>$conn->query("SELECT COUNT(*) c FROM tickets WHERE status='closed'")->fetch_assoc()['c']];
$byCat=$conn->query("SELECT category,COUNT(*) c FROM tickets GROUP BY category ORDER BY c DESC");
$byPri=$conn->query("SELECT priority,COUNT(*) c FROM tickets GROUP BY priority ORDER BY FIELD(priority,'critical','high','medium','low')");
$techs=$conn->query("SELECT u.name,COUNT(t.id) total,COALESCE(SUM(t.status IN('resolved','closed')),0) resolved,COALESCE(SUM(t.status='in_progress'),0) prog FROM users u LEFT JOIN tickets t ON t.assigned_to=u.id WHERE u.role='technician' GROUP BY u.id,u.name ORDER BY resolved DESC");
$recent=$conn->query("SELECT t.*,u.name uname,tc.name tname FROM tickets t JOIN users u ON t.user_id=u.id LEFT JOIN users tc ON t.assigned_to=tc.id WHERE t.status IN('resolved','closed') ORDER BY t.resolved_at DESC LIMIT 10");
require_once '../includes/layout.php';
?>
<div class="page-header"><div><h1>Reports</h1><p>Analytics and performance overview</p></div></div>

<div class="stats-row">
    <div class="stat-box blue"><i class="fas fa-ticket-alt"></i><div><h3><?=$s['total']?></h3><p>Total</p></div></div>
    <div class="stat-box orange"><i class="fas fa-folder-open"></i><div><h3><?=$s['open']?></h3><p>Open</p></div></div>
    <div class="stat-box yellow"><i class="fas fa-spinner"></i><div><h3><?=$s['prog']?></h3><p>In Progress</p></div></div>
    <div class="stat-box green"><i class="fas fa-check-circle"></i><div><h3><?=$s['resolved']?></h3><p>Resolved</p></div></div>
    <div class="stat-box red"><i class="fas fa-times-circle"></i><div><h3><?=$s['closed']?></h3><p>Closed</p></div></div>
</div>

<div class="two-col">
    <div class="card">
        <div class="card-head"><h2><i class="fas fa-tags"></i> By Category</h2></div>
        <div class="card-body">
            <?php if($byCat&&$byCat->num_rows>0): while($r=$byCat->fetch_assoc()):
                $pct=$s['total']>0?round(($r['c']/$s['total'])*100):0; ?>
            <div class="bar-item"><div class="bar-label"><span><?=ucfirst($r['category'])?></span><span><?=$r['c']?> (<?=$pct?>%)</span></div><div class="bar-track"><div class="bar-fill" style="width:<?=$pct?>%;background:#1565c0"></div></div></div>
            <?php endwhile; else: ?><p class="empty">No data.</p><?php endif; ?>
        </div>
    </div>
    <div class="card">
        <div class="card-head"><h2><i class="fas fa-exclamation-triangle"></i> By Priority</h2></div>
        <div class="card-body">
            <?php $pc=['critical'=>'#c62828','high'=>'#e65100','medium'=>'#f9a825','low'=>'#2e7d32'];
            if($byPri&&$byPri->num_rows>0): while($r=$byPri->fetch_assoc()):
                $pct=$s['total']>0?round(($r['c']/$s['total'])*100):0; $col=$pc[$r['priority']]??'#1565c0'; ?>
            <div class="bar-item"><div class="bar-label"><span><?=ucfirst($r['priority'])?></span><span><?=$r['c']?> (<?=$pct?>%)</span></div><div class="bar-track"><div class="bar-fill" style="width:<?=$pct?>%;background:<?=$col?>"></div></div></div>
            <?php endwhile; else: ?><p class="empty">No data.</p><?php endif; ?>
        </div>
    </div>
</div>

<div class="card">
    <div class="card-head"><h2><i class="fas fa-user-cog"></i> Technician Performance</h2></div>
    <div class="table-wrap">
        <table class="tbl">
            <thead><tr><th>Technician</th><th>Assigned</th><th>Resolved</th><th>In Progress</th><th>Rate</th></tr></thead>
            <tbody>
            <?php if($techs&&$techs->num_rows>0): while($t=$techs->fetch_assoc()):
                $rate=$t['total']>0?round(($t['resolved']/$t['total'])*100):0; ?>
            <tr>
                <td><div class="user-cell"><div class="u-avatar"><?=strtoupper(substr($t['name'],0,1))?></div><?=htmlspecialchars($t['name'])?></div></td>
                <td><?=$t['total']?></td>
                <td><span class="badge sts-resolved"><?=$t['resolved']?></span></td>
                <td><span class="badge sts-in_progress"><?=$t['prog']?></span></td>
                <td><div style="display:flex;align-items:center;gap:8px"><div class="bar-track" style="width:100px"><div class="bar-fill" style="width:<?=$rate?>%;background:#2e7d32"></div></div><small><?=$rate?>%</small></div></td>
            </tr>
            <?php endwhile; else: ?>
            <tr><td colspan="5" class="empty">No technicians.</td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<div class="card">
    <div class="card-head"><h2><i class="fas fa-history"></i> Recently Resolved</h2></div>
    <div class="table-wrap">
        <table class="tbl">
            <thead><tr><th>Ticket #</th><th>Title</th><th>Priority</th><th>Submitted By</th><th>Resolved By</th><th>Resolved At</th></tr></thead>
            <tbody>
            <?php if($recent&&$recent->num_rows>0): while($r=$recent->fetch_assoc()): ?>
            <tr>
                <td><span class="tkt-num"><?=htmlspecialchars($r['ticket_number'])?></span></td>
                <td class="tbl-title"><?=htmlspecialchars($r['title'])?></td>
                <td><span class="badge pri-<?=$r['priority']?>"><?=ucfirst($r['priority'])?></span></td>
                <td><?=htmlspecialchars($r['uname'])?></td>
                <td><?=$r['tname']?htmlspecialchars($r['tname']):'—'?></td>
                <td class="date"><?=$r['resolved_at']?date('M d, Y H:i',strtotime($r['resolved_at'])):'—'?></td>
            </tr>
            <?php endwhile; else: ?>
            <tr><td colspan="6" class="empty">No resolved tickets yet.</td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?php require_once '../includes/layout_end.php'; ?>

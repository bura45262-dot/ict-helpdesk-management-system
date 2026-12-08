<?php
require_once '../includes/auth.php';

// Allow user to close their own resolved tickets
if($_SERVER['REQUEST_METHOD']==='POST' && isset($_POST['close_ticket'])){
    $tid=(int)$_POST['close_ticket'];
    $stmt=$conn->prepare("UPDATE tickets SET status='closed' WHERE id=? AND user_id=? AND status='resolved'");
    $stmt->bind_param('ii',$tid,$userId);
    $stmt->execute();
    $stmt->close();
    header('Location: tickets.php'); exit();
}

$sts=$_GET['status']??''; $pri=$_GET['priority']??''; $q=$_GET['q']??'';
$w=[];
if($userRole==='user') $w[]="t.user_id=$userId";
if($userRole==='technician') $w[]="t.assigned_to=$userId";
if($sts) $w[]="t.status='".$conn->real_escape_string($sts)."'";
if($pri) $w[]="t.priority='".$conn->real_escape_string($pri)."'";
if($q) $w[]="(t.title LIKE '%".$conn->real_escape_string($q)."%' OR t.ticket_number LIKE '%".$conn->real_escape_string($q)."%')";
$sql="SELECT t.*,u.name uname,tc.name tname FROM tickets t JOIN users u ON t.user_id=u.id LEFT JOIN users tc ON t.assigned_to=tc.id".($w?' WHERE '.implode(' AND ',$w):'')." ORDER BY t.created_at DESC";
$rows=$conn->query($sql);
require_once '../includes/layout.php';
?>
<div class="page-header">
    <div><h1>Tickets</h1><p><?=$rows?$rows->num_rows:0?> ticket(s) found</p></div>
    <?php if($userRole!=='technician'): ?><a href="create_ticket.php" class="btn btn-primary"><i class="fas fa-plus"></i> New Ticket</a><?php endif; ?>
</div>

<div class="filter-bar">
    <form method="GET" class="filter-form" id="filterForm">
        <div class="filter-field"><i class="fas fa-search"></i><input type="text" id="fq" name="q" placeholder="Search tickets..." value="<?=htmlspecialchars($q)?>"></div>
        <select id="fsts" name="status">
            <option value="">All Status</option>
            <?php foreach(['open','in_progress','resolved','closed'] as $s): ?>
            <option value="<?=$s?>" <?=$sts===$s?'selected':''?>><?=ucfirst(str_replace('_',' ',$s))?></option>
            <?php endforeach; ?>
        </select>
        <select id="fpri" name="priority">
            <option value="">All Priority</option>
            <?php foreach(['low','medium','high','critical'] as $p): ?>
            <option value="<?=$p?>" <?=$pri===$p?'selected':''?>><?=ucfirst($p)?></option>
            <?php endforeach; ?>
        </select>
        <button type="submit" class="btn btn-primary"><i class="fas fa-filter"></i> Filter</button>
        <a href="tickets.php" class="btn btn-outline"><i class="fas fa-times"></i> Clear</a>
    </form>
</div>

<div class="card">
    <div class="table-wrap">
        <table class="tbl">
            <thead><tr><th>Ticket #</th><th>Title</th><th>Category</th><th>Priority</th><th>Status</th><?php if($userRole!=='user'): ?><th>User</th><?php endif; ?><th>Assigned</th><th>Date</th><th>Actions</th></tr></thead>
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
                <td><div class="act-btns">
                    <a href="view_ticket.php?id=<?=$r['id']?>" class="act-btn blue" title="View & Comment"><i class="fas fa-eye"></i></a>
                    <?php if($userRole==='admin' && $r['status']==='open'): ?><a href="assign_ticket.php?id=<?=$r['id']?>" class="act-btn teal" title="Assign"><i class="fas fa-user-check"></i></a><?php endif; ?>
                    <?php if($userRole!=='user' && in_array($r['status'],['open','in_progress'],true)): ?><a href="resolve_ticket.php?id=<?=$r['id']?>" class="act-btn green" title="Resolve"><i class="fas fa-check"></i></a><?php endif; ?>
                    <?php if($userRole==='user' && $r['status']==='resolved'): ?>
                    <form method="POST" style="display:contents">
                        <input type="hidden" name="close_ticket" value="<?=$r['id']?>">
                        <button type="submit" class="act-btn red" title="Close Ticket" onclick="return confirm('Close this ticket?')"><i class="fas fa-times"></i></button>
                    </form>
                    <?php endif; ?>
                </div></td>
            </tr>
            <?php endwhile; else: ?>
            <tr><td colspan="<?=$userRole!=='user'?9:8?>" class="empty">No tickets found.</td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?php require_once '../includes/layout_end.php'; ?>

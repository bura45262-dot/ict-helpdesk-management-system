<?php
require_once '../includes/auth.php';
if($userRole==='user'){header('Location: dashboard.php');exit();}
$success=$error='';
if($_SERVER['REQUEST_METHOD']==='POST'){
    $tid=(int)($_POST['ticket_id']??0); $comment=trim($_POST['comment']??''); $action=$_POST['action']??'resolve';
    if($tid && in_array($action,['resolve','close'],true)){
        $ns=$action==='close'?'closed':'resolved';
        $ra=date('Y-m-d H:i:s');
        if($userRole==='technician'){
            $st=$conn->prepare("UPDATE tickets SET status=?,resolved_at=COALESCE(resolved_at,?) WHERE id=? AND assigned_to=? AND status IN('open','in_progress')");
            $st->bind_param('ssii',$ns,$ra,$tid,$userId);
        } else {
            $st=$conn->prepare("UPDATE tickets SET status=?,resolved_at=COALESCE(resolved_at,?) WHERE id=? AND status IN('open','in_progress')");
            $st->bind_param('ssi',$ns,$ra,$tid);
        }
        if($st->execute()&&$st->affected_rows>0){
            if($comment){$cs=$conn->prepare("INSERT INTO ticket_comments(ticket_id,user_id,comment) VALUES(?,?,?)");$cs->bind_param('iis',$tid,$userId,$comment);$cs->execute();$cs->close();}
            $success="Ticket marked as <strong>$ns</strong>!";
        } else $error='Update failed or ticket is not accessible.';
        $st->close();
    } else {
        $error='Invalid request.';
    }
}
$highlightId=(int)($_GET['id']??0);
$w=$userRole==='technician'?"AND t.assigned_to=$userId":'';
$rows=$conn->query("SELECT t.*,u.name uname,tc.name tname FROM tickets t JOIN users u ON t.user_id=u.id LEFT JOIN users tc ON t.assigned_to=tc.id WHERE t.status IN('open','in_progress') $w ORDER BY FIELD(t.priority,'critical','high','medium','low'),t.created_at");
require_once '../includes/layout.php';
?>
<div class="page-header"><div><h1>Resolve Tickets</h1><p>Update and close active tickets</p></div></div>
<?php if($success): ?><div class="msg success"><i class="fas fa-check-circle"></i> <?=$success?></div><?php endif; ?>
<?php if($error): ?><div class="msg error"><i class="fas fa-exclamation-circle"></i> <?=htmlspecialchars($error)?></div><?php endif; ?>
<div class="card">
    <div class="card-head"><h2><i class="fas fa-tasks"></i> Active Tickets</h2></div>
    <div class="table-wrap">
        <table class="tbl">
            <thead><tr><th>Ticket #</th><th>Title</th><th>Priority</th><th>Status</th><th>User</th><th>Assigned</th><th>Note</th><th>Action</th></tr></thead>
            <tbody>
            <?php if($rows&&$rows->num_rows>0): while($r=$rows->fetch_assoc()): ?>
            <tr<?= $highlightId===(int)$r['id']?' style="background:#eff6ff;"':'' ?>>
                <td><span class="tkt-num"><?=htmlspecialchars($r['ticket_number'])?></span></td>
                <td class="tbl-title"><a href="view_ticket.php?id=<?=$r['id']?>" style="color:#2563eb;font-weight:600;"><?=htmlspecialchars($r['title'])?></a></td>
                <td><span class="badge pri-<?=$r['priority']?>"><?=ucfirst($r['priority'])?></span></td>
                <td><span class="badge sts-<?=$r['status']?>"><?=ucfirst(str_replace('_',' ',$r['status']))?></span></td>
                <td><?=htmlspecialchars($r['uname'])?></td>
                <td><?=$r['tname']?htmlspecialchars($r['tname']):'<span class="na">—</span>'?></td>
                <td>
                    <form id="resolveForm_<?=$r['id']?>" method="POST">
                        <input type="hidden" name="ticket_id" value="<?=$r['id']?>">
                    </form>
                    <textarea name="comment" form="resolveForm_<?=$r['id']?>" rows="2" placeholder="Resolution note..." style="width:150px;padding:6px;border:1px solid #ddd;border-radius:8px;font-size:.8rem;resize:none;"></textarea>
                </td>
                <td><div class="act-btns">
                    <button type="submit" form="resolveForm_<?=$r['id']?>" name="action" value="resolve" class="btn btn-sm btn-success"><i class="fas fa-check"></i> Resolve</button>
                    <button type="submit" form="resolveForm_<?=$r['id']?>" name="action" value="close" class="btn btn-sm btn-danger" onclick="return confirm('Close this ticket?')"><i class="fas fa-times"></i> Close</button>
                </div></td>
            </tr>
            <?php endwhile; else: ?>
            <tr><td colspan="8" class="empty">No active tickets.</td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?php require_once '../includes/layout_end.php'; ?>

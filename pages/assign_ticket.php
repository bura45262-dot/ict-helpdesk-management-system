<?php
require_once '../includes/auth.php';
if($userRole!=='admin'){header('Location: dashboard.php');exit();}
$success=$error='';
if($_SERVER['REQUEST_METHOD']==='POST'){
    $tid=(int)($_POST['ticket_id']??0); $techid=(int)($_POST['technician_id']??0);
    if($tid&&$techid){
        $tc=$conn->prepare("SELECT id FROM users WHERE id=? AND role='technician' AND status='active'");
        $tc->bind_param('i',$techid);
        $tc->execute();
        $validTech=$tc->get_result()->fetch_assoc();
        $tc->close();
        if($validTech){
            $st=$conn->prepare("UPDATE tickets SET assigned_to=?,status='in_progress' WHERE id=? AND status='open'");
            $st->bind_param('ii',$techid,$tid);
            if($st->execute()&&$st->affected_rows>0){
                $success='Ticket assigned successfully!';
            } else {
                $error='Ticket could not be assigned (it may already be assigned).';
            }
            $st->close();
        } else {
            $error='Selected technician is not active.';
        }
    } else $error='Please select a technician.';
}
$highlightId=(int)($_GET['id']??0);
$tickets=$conn->query("SELECT t.*,u.name uname FROM tickets t JOIN users u ON t.user_id=u.id WHERE t.status='open' ORDER BY FIELD(t.priority,'critical','high','medium','low'),t.created_at");
$techRes=$conn->query("SELECT id,name FROM users WHERE role='technician' AND status='active' ORDER BY name");
$techList=$techRes?$techRes->fetch_all(MYSQLI_ASSOC):[];
require_once '../includes/layout.php';
?>
<div class="page-header"><div><h1>Assign Tickets</h1><p>Assign open tickets to technicians</p></div></div>
<?php if($success): ?><div class="msg success"><i class="fas fa-check-circle"></i> <?=htmlspecialchars($success)?></div><?php endif; ?>
<?php if($error): ?><div class="msg error"><i class="fas fa-exclamation-circle"></i> <?=htmlspecialchars($error)?></div><?php endif; ?>
<?php if(empty($techList)): ?><div class="msg error"><i class="fas fa-exclamation-triangle"></i> No active technicians available. Add or activate a technician in <a href="users.php" style="text-decoration:underline;font-weight:700;">Users</a> first.</div><?php endif; ?>
<div class="card">
    <div class="card-head"><h2><i class="fas fa-inbox"></i> Open Tickets</h2></div>
    <div class="table-wrap">
        <table class="tbl">
            <thead><tr><th>Ticket #</th><th>Title</th><th>Category</th><th>Priority</th><th>Submitted By</th><th>Date</th><th>Assign To</th><th>Action</th></tr></thead>
            <tbody>
            <?php if($tickets&&$tickets->num_rows>0): while($r=$tickets->fetch_assoc()): ?>
            <tr<?= $highlightId===(int)$r['id']?' style="background:#eff6ff;"':'' ?>>
                <td><span class="tkt-num"><?=htmlspecialchars($r['ticket_number'])?></span></td>
                <td class="tbl-title"><a href="view_ticket.php?id=<?=$r['id']?>" style="color:#2563eb;font-weight:600;"><?=htmlspecialchars($r['title'])?></a></td>
                <td><span class="tag"><?=ucfirst($r['category'])?></span></td>
                <td><span class="badge pri-<?=$r['priority']?>"><?=ucfirst($r['priority'])?></span></td>
                <td><?=htmlspecialchars($r['uname'])?></td>
                <td class="date"><?=date('M d, Y',strtotime($r['created_at']))?></td>
                <td>
                    <form id="assignForm_<?=$r['id']?>" method="POST">
                        <input type="hidden" name="ticket_id" value="<?=$r['id']?>">
                    </form>
                    <select name="technician_id" form="assignForm_<?=$r['id']?>" required <?=empty($techList)?'disabled':''?> style="padding:6px 10px;border:1px solid #ddd;border-radius:8px;font-size:.85rem;">
                        <option value="">Select...</option>
                        <?php foreach($techList as $tc): ?>
                        <option value="<?=$tc['id']?>"><?=htmlspecialchars($tc['name'])?></option>
                        <?php endforeach; ?>
                    </select>
                </td>
                <td><button type="submit" form="assignForm_<?=$r['id']?>" class="btn btn-sm btn-primary" <?=empty($techList)?'disabled':''?>><i class="fas fa-check"></i> Assign</button></td>
            </tr>
            <?php endwhile; else: ?>
            <tr><td colspan="8" class="empty">No open tickets to assign.</td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?php require_once '../includes/layout_end.php'; ?>

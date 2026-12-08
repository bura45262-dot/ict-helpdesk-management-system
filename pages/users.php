<?php
require_once '../includes/auth.php';
if($userRole!=='admin'){header('Location: dashboard.php');exit();}
$success=$error='';
if($_SERVER['REQUEST_METHOD']==='POST'){
    $action=$_POST['action']??'';
    if($action==='add'){
        $name=trim($_POST['name']??'');$email=trim($_POST['email']??'');$pass=$_POST['password']??'';
        $role=$_POST['role']??'user';$dept=trim($_POST['department']??'');$phone=trim($_POST['phone']??'');
        if(!in_array($role,['admin','technician','user'],true)) $role='user';
        if(!$name||!$email||!$pass){$error='Name, email and password required.';}
        elseif(!filter_var($email,FILTER_VALIDATE_EMAIL)){$error='Invalid email address.';}
        elseif(strlen($pass)<6){$error='Password must be at least 6 characters.';}
        else{
            $chk=$conn->prepare("SELECT id FROM users WHERE email=?");
            $chk->bind_param('s',$email);$chk->execute();$chk->store_result();
            if($chk->num_rows>0){$error='Email already exists.';}
            else{
                $h=password_hash($pass,PASSWORD_DEFAULT);
                $st=$conn->prepare("INSERT INTO users(name,email,password,role,department,phone,status) VALUES(?,?,?,?,?,?,'active')");
                $st->bind_param('ssssss',$name,$email,$h,$role,$dept,$phone);
                if($st->execute()) $success="User <strong>".htmlspecialchars($name)."</strong> added!";
                else $error='Failed to add user.';
                $st->close();
            }
            $chk->close();
        }
    } elseif($action==='approve'){
        $uid=(int)$_POST['uid'];
        $conn->query("UPDATE users SET status='active' WHERE id=$uid AND status='pending'");
        $success='User approved and can now login.';
    } elseif($action==='reject'){
        $uid=(int)$_POST['uid'];
        if($uid===$userId){$error='Cannot reject your own account.';}
        else{$conn->query("DELETE FROM users WHERE id=$uid AND status='pending'");$success='Registration rejected and removed.';}
    } elseif($action==='toggle'){
        $uid=(int)$_POST['uid'];
        if($uid!==$userId) $conn->query("UPDATE users SET status=IF(status='active','inactive','active') WHERE id=$uid AND status!='pending'");
        $success='Status updated.';
    } elseif($action==='delete'){
        $uid=(int)$_POST['uid'];
        if($uid===$userId){$error='Cannot delete your own account.';}
        else{$conn->query("DELETE FROM users WHERE id=$uid");$success='User deleted.';}
    }
}
$rf=$_GET['role']??'';
$sf=$_GET['status']??'';
$where=[];
if($rf) $where[]="role='".$conn->real_escape_string($rf)."'";
if($sf) $where[]="status='".$conn->real_escape_string($sf)."'";
$whereSQL=$where?"WHERE ".implode(' AND ',$where):'';
$users=$conn->query("SELECT * FROM users $whereSQL ORDER BY FIELD(status,'pending','active','inactive'),role,name");
$pendingCount=$conn->query("SELECT COUNT(*) as c FROM users WHERE status='pending'")->fetch_assoc()['c'];
require_once '../includes/layout.php';
?>
<div class="page-header">
    <div><h1>Users</h1><p>Manage system users</p></div>
    <button class="btn btn-primary" onclick="showModal('addModal')"><i class="fas fa-user-plus"></i> Add User</button>
</div>
<?php if($success): ?><div class="msg success"><i class="fas fa-check-circle"></i> <?=$success?></div><?php endif; ?>
<?php if($error): ?><div class="msg error"><i class="fas fa-exclamation-circle"></i> <?=htmlspecialchars($error)?></div><?php endif; ?>

<div class="tab-row">
    <a href="users.php" class="tab-btn <?=!$rf&&!$sf?'active':''?>">All</a>
    <a href="users.php?status=pending" class="tab-btn <?=$sf==='pending'?'active':''?>">
        Pending <?php if($pendingCount>0): ?><span class="badge-count"><?=$pendingCount?></span><?php endif; ?>
    </a>
    <a href="users.php?role=admin" class="tab-btn <?=$rf==='admin'?'active':''?>">Admins</a>
    <a href="users.php?role=technician" class="tab-btn <?=$rf==='technician'?'active':''?>">Technicians</a>
    <a href="users.php?role=user" class="tab-btn <?=$rf==='user'&&!$sf?'active':''?>">End Users</a>
</div>

<div class="card">
    <div class="table-wrap">
        <table class="tbl">
            <thead><tr><th>#</th><th>Name</th><th>Email</th><th>Role</th><th>Department</th><th>Phone</th><th>Status</th><th>Joined</th><th>Actions</th></tr></thead>
            <tbody>
            <?php if($users&&$users->num_rows>0): $i=1; while($u=$users->fetch_assoc()): ?>
            <tr>
                <td><?=$i++?></td>
                <td><div class="user-cell"><div class="u-avatar"><?=strtoupper(substr($u['name'],0,1))?></div><?=htmlspecialchars($u['name'])?></div></td>
                <td><?=htmlspecialchars($u['email'])?></td>
                <td><span class="role-tag role-<?=$u['role']?>"><?=ucfirst($u['role'])?></span></td>
                <td><?=($u['department']??'')!==''?htmlspecialchars($u['department']):'—'?></td>
                <td><?=($u['phone']??'')!==''?htmlspecialchars($u['phone']):'—'?></td>
                <td><span class="badge <?=$u['status']==='active'?'sts-resolved':($u['status']==='pending'?'sts-open':'sts-closed')?>"><?=ucfirst($u['status'])?></span></td>
                <td class="date"><?=date('M d, Y',strtotime($u['created_at']))?></td>
                <td><div class="act-btns">
                    <?php if((int)$u['id']!==$userId): ?>
                    <?php if($u['status']==='pending'): ?>
                    <form method="POST" style="display:contents"><input type="hidden" name="action" value="approve"><input type="hidden" name="uid" value="<?=$u['id']?>">
                    <button type="submit" class="act-btn green" title="Approve"><i class="fas fa-check"></i></button></form>
                    <form method="POST" style="display:contents" onsubmit="return confirm('Reject and delete this registration?')"><input type="hidden" name="action" value="reject"><input type="hidden" name="uid" value="<?=$u['id']?>">
                    <button type="submit" class="act-btn red" title="Reject"><i class="fas fa-times"></i></button></form>
                    <?php else: ?>
                    <form method="POST" style="display:contents"><input type="hidden" name="action" value="toggle"><input type="hidden" name="uid" value="<?=$u['id']?>">
                    <button type="submit" class="act-btn <?=$u['status']==='active'?'orange':'green'?>" title="Toggle"><i class="fas fa-<?=$u['status']==='active'?'ban':'check'?>"></i></button></form>
                    <form method="POST" style="display:contents" onsubmit="return confirm('Delete this user?')"><input type="hidden" name="action" value="delete"><input type="hidden" name="uid" value="<?=$u['id']?>">
                    <button type="submit" class="act-btn red"><i class="fas fa-trash"></i></button></form>
                    <?php endif; ?>
                    <?php else: ?><span class="na">You</span><?php endif; ?>
                </div></td>
            </tr>
            <?php endwhile; else: ?>
            <tr><td colspan="9" class="empty">No users found.</td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- ADD USER MODAL -->
<div class="modal-bg" id="addModal" style="display:none">
    <div class="modal-box">
        <div class="modal-head"><h3><i class="fas fa-user-plus"></i> Add New User</h3><button onclick="hideModal('addModal')" class="modal-x">&times;</button></div>
        <form method="POST" class="modal-body">
            <input type="hidden" name="action" value="add">
            <div class="form-row">
                <div class="field-wrap"><label>Full Name <span class="req">*</span></label><input type="text" name="name" required placeholder="Full name"></div>
                <div class="field-wrap"><label>Email <span class="req">*</span></label><input type="email" name="email" required placeholder="Email"></div>
            </div>
            <div class="form-row">
                <div class="field-wrap"><label>Password <span class="req">*</span></label><input type="password" name="password" required placeholder="Password"></div>
                <div class="field-wrap"><label>Role</label><select name="role"><option value="user">End User</option><option value="technician">Technician</option><option value="admin">Admin</option></select></div>
            </div>
            <div class="form-row">
                <div class="field-wrap"><label>Department</label><input type="text" name="department" placeholder="Department"></div>
                <div class="field-wrap"><label>Phone</label><input type="text" name="phone" placeholder="Phone"></div>
            </div>
            <div class="form-actions"><button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Add User</button><button type="button" class="btn btn-outline" onclick="hideModal('addModal')">Cancel</button></div>
        </form>
    </div>
</div>
<?php require_once '../includes/layout_end.php'; ?>

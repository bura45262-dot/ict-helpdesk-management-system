<?php
require_once '../includes/auth.php';
if($userRole==='technician'){header('Location: dashboard.php');exit();}
$success=$error='';
$formTitle=$formDesc=$formCat=''; $formPri='medium';
if($_SERVER['REQUEST_METHOD']==='POST'){
    $title=trim($_POST['title']??''); $desc=trim($_POST['description']??'');
    $cat=$_POST['category']??''; $pri=$_POST['priority']??'medium';
    $allowedCats=['hardware','software','network','email','printer','other'];
    $allowedPris=['low','medium','high','critical'];
    if(!$title||!$desc||!in_array($cat,$allowedCats,true)){
        $error='Please fill all required fields.';
        $formTitle=$title;$formDesc=$desc;$formCat=$cat;$formPri=$pri;
    } else {
        if(!in_array($pri,$allowedPris,true)) $pri='medium';
        $last=$conn->query("SELECT COALESCE(MAX(CAST(SUBSTRING(ticket_number,5) AS UNSIGNED)),0) AS max_num FROM tickets WHERE ticket_number LIKE 'TKT-%'")->fetch_assoc();
        $n=(int)($last['max_num']??0);
        $tnum='TKT-'.str_pad($n+1,3,'0',STR_PAD_LEFT);
        $st=$conn->prepare("INSERT INTO tickets(ticket_number,title,description,category,priority,user_id) VALUES(?,?,?,?,?,?)");
        $st->bind_param('sssssi',$tnum,$title,$desc,$cat,$pri,$userId);
        if($st->execute()) $success="Ticket <strong>$tnum</strong> submitted successfully!";
        else { $error='Failed to create ticket.'; $formTitle=$title;$formDesc=$desc;$formCat=$cat;$formPri=$pri; }
        $st->close();
    }
}
require_once '../includes/layout.php';
?>
<div class="page-header">
    <div><h1>New Ticket</h1><p>Submit a new support request</p></div>
    <a href="tickets.php" class="btn btn-outline"><i class="fas fa-arrow-left"></i> Back</a>
</div>
<?php if($success): ?><div class="msg success"><i class="fas fa-check-circle"></i> <?=$success?></div><?php endif; ?>
<?php if($error): ?><div class="msg error"><i class="fas fa-exclamation-circle"></i> <?=htmlspecialchars($error)?></div><?php endif; ?>
<div class="card form-card">
    <form method="POST" class="form-body">
        <div class="form-row">
            <div class="field-wrap full">
                <label>Title <span class="req">*</span></label>
                <input type="text" name="title" placeholder="Brief description of the issue" value="<?=htmlspecialchars($formTitle)?>" required>
            </div>
        </div>
        <div class="form-row">
            <div class="field-wrap">
                <label>Category <span class="req">*</span></label>
                <select name="category" required>
                    <option value="">Select category</option>
                    <?php foreach(['hardware','software','network','email','printer','other'] as $c): ?>
                    <option value="<?=$c?>" <?=$formCat===$c?'selected':''?>><?=ucfirst($c)?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="field-wrap">
                <label>Priority</label>
                <select name="priority">
                    <?php foreach(['low','medium','high','critical'] as $p): ?>
                    <option value="<?=$p?>" <?=$formPri===$p?'selected':''?>><?=ucfirst($p)?></option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>
        <div class="form-row">
            <div class="field-wrap full">
                <label>Description <span class="req">*</span></label>
                <textarea name="description" rows="5" placeholder="Describe the issue in detail..." required><?=htmlspecialchars($formDesc)?></textarea>
            </div>
        </div>
        <div class="form-actions">
            <button type="submit" class="btn btn-primary"><i class="fas fa-paper-plane"></i> Submit Ticket</button>
            <a href="tickets.php" class="btn btn-outline">Cancel</a>
        </div>
    </form>
</div>
<?php require_once '../includes/layout_end.php'; ?>

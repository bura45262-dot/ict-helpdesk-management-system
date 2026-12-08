<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>BURA ICT Helpdesk — <?= ucwords(str_replace('_',' ',$currentPage)) ?></title>
<link rel="stylesheet" href="../pages/assets/css/style.css">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body class="app-body">
<div class="app-layout">

<!-- SIDEBAR -->
<aside class="sidebar" id="sidebar">
    <div class="sidebar-brand">
        <div class="brand-icon"><i class="fas fa-headset"></i></div>
        <span class="brand-text">BURA Helpdesk</span>
        <button type="button" class="sidebar-close" id="sidebarClose"><i class="fas fa-times"></i></button>
    </div>

    <div class="sidebar-profile">
        <div class="profile-avatar"><?= strtoupper(substr($userName,0,1)) ?></div>
        <div class="profile-info">
            <strong><?= htmlspecialchars($userName) ?></strong>
            <span class="role-tag role-<?= $userRole ?>"><?= ucfirst($userRole) ?></span>
        </div>
    </div>

    <nav class="sidebar-menu">
        <div class="menu-label">Main</div>
        <a href="dashboard.php" class="menu-item <?= $currentPage==='dashboard'?'active':'' ?>">
            <i class="fas fa-th-large"></i><span>Dashboard</span>
        </a>
        <a href="tickets.php" class="menu-item <?= $currentPage==='tickets'?'active':'' ?>">
            <i class="fas fa-ticket-alt"></i><span>Tickets</span>
        </a>
        <?php if($userRole!=='technician'): ?>
        <a href="create_ticket.php" class="menu-item <?= $currentPage==='create_ticket'?'active':'' ?>">
            <i class="fas fa-plus-circle"></i><span>New Ticket</span>
        </a>
        <?php endif; ?>
        <?php if($userRole!=='user'): ?>
        <div class="menu-label">Management</div>
        <?php if($userRole==='admin'): ?>
        <a href="assign_ticket.php" class="menu-item <?= $currentPage==='assign_ticket'?'active':'' ?>">
            <i class="fas fa-user-check"></i><span>Assign</span>
        </a>
        <?php endif; ?>
        <a href="resolve_ticket.php" class="menu-item <?= $currentPage==='resolve_ticket'?'active':'' ?>">
            <i class="fas fa-check-circle"></i><span>Resolve</span>
        </a>
        <?php endif; ?>
        <?php if($userRole==='admin'): ?>
        <div class="menu-label">Admin</div>
        <a href="users.php" class="menu-item <?= $currentPage==='users'?'active':'' ?>">
            <i class="fas fa-users"></i><span>Users</span>
        </a>
        <a href="reports.php" class="menu-item <?= $currentPage==='reports'?'active':'' ?>">
            <i class="fas fa-chart-bar"></i><span>Reports</span>
        </a>
        <?php endif; ?>
        <a href="change_password.php" class="menu-item <?= $currentPage==='change_password'?'active':'' ?>">
            <i class="fas fa-key"></i><span>Change Password</span>
        </a>
    </nav>

    <a href="../logout.php" class="sidebar-logout">
        <i class="fas fa-sign-out-alt"></i><span>Logout</span>
    </a>
</aside>

<!-- MAIN -->
<div class="app-main" id="appMain">
    <!-- TOPBAR -->
    <header class="topbar">
        <div class="topbar-left">
            <button type="button" class="menu-toggle" id="menuToggle"><i class="fas fa-bars"></i></button>
            <div class="topbar-title"><?= ucwords(str_replace('_',' ',$currentPage)) ?></div>
        </div>
        <div class="topbar-right">
            <div class="topbar-profile">
                <div class="tp-avatar"><?= strtoupper(substr($userName,0,1)) ?></div>
                <div class="tp-info">
                    <strong><?= htmlspecialchars($userName) ?></strong>
                    <small><?= htmlspecialchars($userDept) ?></small>
                </div>
            </div>
            <a href="../logout.php" class="tp-logout" title="Logout"><i class="fas fa-sign-out-alt"></i></a>
        </div>
    </header>

    <!-- PAGE CONTENT -->
    <main class="page-main">

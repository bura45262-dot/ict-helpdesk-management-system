<?php
session_start();
if (isset($_SESSION['user_id'])) { header('Location: pages/dashboard.php'); exit(); }
require_once 'config/database.php';
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $pass  = $_POST['password'] ?? '';
    if ($email && $pass) {
        $st = $conn->prepare("SELECT id,name,email,password,role,department,status FROM users WHERE email=?");
        $st->bind_param('s', $email);
        $st->execute();
        $u = $st->get_result()->fetch_assoc();
        if ($u && password_verify($pass, $u['password'])) {
            if ($u['status'] === 'pending') {
                $error = 'Your account is pending admin approval. Please wait for confirmation.';
            } elseif ($u['status'] === 'inactive') {
                $error = 'Your account has been deactivated. Contact the administrator.';
            } else {
                session_regenerate_id(true);
                $_SESSION['user_id']   = (int)$u['id'];
                $_SESSION['user_name'] = $u['name'];
                $_SESSION['user_role'] = $u['role'];
                $_SESSION['user_dept'] = $u['department'];
                header('Location: pages/dashboard.php'); exit();
            }
        } else { $error = 'Invalid email or password.'; }
        $st->close();
    } else { $error = 'Please fill in all fields.'; }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>BURA ICT Helpdesk</title>
<link rel="stylesheet" href="pages/assets/css/style.css">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
<style>
/* NAVBAR LOGIN DROPDOWN */
.nav-login-wrap{position:relative;}
.nav-login-btn{display:flex;align-items:center;gap:6px;padding:8px 18px;background:#2563eb;color:#fff;border:none;border-radius:8px;font-size:.875rem;font-weight:600;cursor:pointer;transition:background .2s;}
.nav-login-btn:hover{background:#1d4ed8;}
.nav-dropdown{position:absolute;top:calc(100% + 12px);right:0;width:320px;background:#fff;border-radius:16px;box-shadow:0 20px 60px rgba(0,0,0,.25);padding:24px;z-index:999;display:none;}
.nav-dropdown.open{display:block;}
.nav-dropdown::before{content:'';position:absolute;top:-6px;right:20px;width:12px;height:12px;background:#fff;transform:rotate(45deg);box-shadow:-2px -2px 4px rgba(0,0,0,.05);}
.nav-dropdown h3{font-size:1rem;font-weight:700;color:#1e293b;margin-bottom:4px;}
.nav-dropdown p{font-size:.78rem;color:#94a3b8;margin-bottom:16px;}
.nav-dropdown .field{position:relative;margin-bottom:12px;}
.nav-dropdown .field i.field-icon{position:absolute;left:10px;top:50%;transform:translateY(-50%);color:#94a3b8;font-size:.85rem;}
.nav-dropdown .field input{width:100%;padding:10px 10px 10px 32px;border:2px solid #e2e8f0;border-radius:10px;font-size:.875rem;background:#f8fafc;}
.nav-dropdown .field input:focus{outline:none;border-color:#2563eb;background:#fff;}
.nav-dropdown .eye-btn{position:absolute;right:10px;top:50%;transform:translateY(-50%);background:none;border:none;cursor:pointer;color:#94a3b8;}
.nav-dropdown .login-btn{width:100%;padding:11px;background:#2563eb;color:#fff;border:none;border-radius:10px;font-size:.875rem;font-weight:600;cursor:pointer;display:flex;align-items:center;justify-content:center;gap:6px;margin-top:4px;}
.nav-dropdown .login-btn:hover{background:#1d4ed8;}
.nav-dropdown .drop-links{display:flex;justify-content:space-between;margin-top:14px;font-size:.78rem;}
.nav-dropdown .drop-links a{color:#2563eb;font-weight:600;}
.nav-dropdown .msg{padding:8px 12px;border-radius:8px;font-size:.8rem;margin-bottom:12px;display:flex;align-items:center;gap:6px;}
.nav-dropdown .msg.error{background:#fef2f2;color:#991b1b;border:1px solid #fecaca;}

/* HERO full width */
.hero-full{padding:100px 48px 80px;max-width:900px;margin:0 auto;text-align:center;}
.hero-full .hero-badge{display:inline-flex;align-items:center;gap:8px;background:rgba(96,165,250,.15);border:1px solid rgba(96,165,250,.3);color:#60a5fa;padding:6px 16px;border-radius:20px;font-size:.8rem;font-weight:600;margin-bottom:24px;}
.hero-full h1{font-size:3.2rem;font-weight:800;line-height:1.15;color:#fff;margin-bottom:16px;}
.hero-full h1 span{background:linear-gradient(135deg,#60a5fa,#a78bfa);-webkit-background-clip:text;-webkit-text-fill-color:transparent;background-clip:text;}
.hero-full p{font-size:1.1rem;color:rgba(255,255,255,.65);line-height:1.7;margin-bottom:40px;max-width:600px;margin-left:auto;margin-right:auto;}
.hero-cta{display:flex;gap:12px;justify-content:center;flex-wrap:wrap;margin-bottom:56px;}
.hero-cta .cta-btn{padding:13px 28px;border-radius:12px;font-size:.95rem;font-weight:600;cursor:pointer;border:none;transition:all .2s;display:flex;align-items:center;gap:8px;}
.cta-primary{background:#2563eb;color:#fff;}
.cta-primary:hover{background:#1d4ed8;}
.cta-secondary{background:rgba(255,255,255,.1);color:#fff;border:1px solid rgba(255,255,255,.2);}
.cta-secondary:hover{background:rgba(255,255,255,.2);}
.hero-stats-row{display:flex;gap:20px;justify-content:center;flex-wrap:wrap;}
.hero-stat{background:rgba(255,255,255,.08);border:1px solid rgba(255,255,255,.12);padding:16px 28px;border-radius:14px;text-align:center;backdrop-filter:blur(10px);}
.hero-stat i{font-size:1.4rem;color:#60a5fa;margin-bottom:8px;display:block;}
.hero-stat strong{display:block;color:#fff;font-size:.95rem;font-weight:600;}
.hero-stat span{font-size:.78rem;color:rgba(255,255,255,.5);}
@media(max-width:768px){
  .hero-full{padding:60px 24px 40px;}
  .hero-full h1{font-size:2rem;}
  .nav-dropdown{width:280px;}
}
/* Feature cards as links */
a.feat-card{display:block;text-decoration:none;color:inherit;cursor:pointer;}
</style>
</head>
<body class="home-body">

<!-- NAVBAR -->
<nav class="home-navbar">
    <div class="nav-brand"><i class="fas fa-headset"></i> BURA ICT Helpdesk</div>
    <div class="nav-links">
        <a href="#features">Features</a>
        <a href="#roles">Roles</a>
        <a href="register.php" class="nav-register-btn">Register</a>
        <!-- LOGIN DROPDOWN -->
        <div class="nav-login-wrap">
            <button type="button" class="nav-login-btn" onclick="toggleLoginDrop()">
                <i class="fas fa-sign-in-alt"></i> Login
            </button>
            <div class="nav-dropdown" id="loginDrop">
                <h3>Sign In</h3>
                <p>Access your helpdesk account</p>
                <?php if($error): ?>
                <div class="msg error"><i class="fas fa-exclamation-circle"></i> <?= htmlspecialchars($error) ?></div>
                <?php endif; ?>
                <form method="POST">
                    <div class="field">
                        <i class="fas fa-envelope field-icon"></i>
                        <input type="email" name="email" placeholder="Email address" value="<?= htmlspecialchars($_POST['email'] ?? '') ?>" required>
                    </div>
                    <div class="field">
                        <i class="fas fa-lock field-icon"></i>
                        <input type="password" id="pwd" name="password" placeholder="Password" required>
                        <button type="button" class="eye-btn" onclick="togglePwd()"><i class="fas fa-eye" id="eye"></i></button>
                    </div>
                    <button type="submit" class="login-btn"><i class="fas fa-sign-in-alt"></i> Sign In</button>
                </form>
                <div class="drop-links">
                    <a href="register.php">Create account</a>
                    <a href="forgot_password.php">Forgot password?</a>
                </div>
            </div>
        </div>
    </div>
</nav>

<!-- HERO — full width, no login box -->
<section class="hero-full">
    <div class="hero-badge"><i class="fas fa-shield-alt"></i> Trusted IT Support Platform</div>
    <h1>BURA ICT<br><span>Helpdesk System</span></h1>
    <p>Submit, track and resolve IT issues faster. Built for teams that need reliable and efficient support management.</p>
    <div class="hero-stats-row">
        <div class="hero-stat"><i class="fas fa-ticket-alt"></i><strong>Smart Ticketing</strong><span>Submit & track issues</span></div>
        <div class="hero-stat"><i class="fas fa-users-cog"></i><strong>Role-Based Access</strong><span>Admin, Tech, User</span></div>
        <div class="hero-stat"><i class="fas fa-chart-pie"></i><strong>Live Reports</strong><span>Data-driven insights</span></div>
        <div class="hero-stat"><i class="fas fa-comments"></i><strong>Comments</strong><span>Collaborate on tickets</span></div>
    </div>
</section>

<!-- FEATURES -->
<section class="features-section" id="features">
    <div class="section-wrap">
        <div class="section-head">
            <h2>System Features</h2>
            <p>Everything your IT team needs in one place</p>
        </div>
        <div class="features-grid">
            <a href="register.php" class="feat-card"><div class="feat-icon" style="background:#1565c0"><i class="fas fa-ticket-alt"></i></div><h3>Ticket Management</h3><p>Create and track support tickets with priorities and real-time status updates.</p></a>
            <a href="register.php" class="feat-card"><div class="feat-icon" style="background:#2e7d32"><i class="fas fa-users"></i></div><h3>User Management</h3><p>Manage admins, technicians and end users with role-based permissions.</p></a>
            <a href="register.php" class="feat-card"><div class="feat-icon" style="background:#e65100"><i class="fas fa-user-check"></i></div><h3>Ticket Assignment</h3><p>Assign tickets to technicians and monitor resolution progress.</p></a>
            <a href="register.php" class="feat-card"><div class="feat-icon" style="background:#6a1b9a"><i class="fas fa-chart-bar"></i></div><h3>Reports</h3><p>Analytics on ticket trends, technician performance and resolution rates.</p></a>
            <a href="register.php" class="feat-card"><div class="feat-icon" style="background:#c62828"><i class="fas fa-bell"></i></div><h3>Priority Alerts</h3><p>Flag critical issues and ensure urgent tickets get immediate attention.</p></a>
            <a href="register.php" class="feat-card"><div class="feat-icon" style="background:#00695c"><i class="fas fa-comments"></i></div><h3>Comments</h3><p>Communicate on tickets with threaded comments and resolution notes.</p></a>
        </div>
    </div>
</section>

<!-- ROLES -->
<section class="roles-section" id="roles">
    <div class="section-wrap">
        <div class="section-head">
            <h2>User Roles</h2>
            <p>Three levels of access for different responsibilities</p>
        </div>
        <div class="roles-grid">
            <div class="role-card" style="--c:#3949ab">
                <div class="role-icon"><i class="fas fa-user-shield"></i></div>
                <h3>Administrator</h3>
                <ul>
                    <li><i class="fas fa-check"></i> Full system access</li>
                    <li><i class="fas fa-check"></i> Manage all users</li>
                    <li><i class="fas fa-check"></i> View all tickets</li>
                    <li><i class="fas fa-check"></i> Generate reports</li>
                    <li><i class="fas fa-check"></i> Assign technicians</li>
                </ul>
            </div>
            <div class="role-card" style="--c:#00897b">
                <div class="role-icon"><i class="fas fa-tools"></i></div>
                <h3>Technician</h3>
                <ul>
                    <li><i class="fas fa-check"></i> View assigned tickets</li>
                    <li><i class="fas fa-check"></i> Update ticket status</li>
                    <li><i class="fas fa-check"></i> Add resolution notes</li>
                    <li><i class="fas fa-check"></i> Resolve & close tickets</li>
                    <li><i class="fas fa-check"></i> View own performance</li>
                </ul>
            </div>
            <div class="role-card" style="--c:#f9a825">
                <div class="role-icon"><i class="fas fa-user"></i></div>
                <h3>End User</h3>
                <ul>
                    <li><i class="fas fa-check"></i> Submit tickets</li>
                    <li><i class="fas fa-check"></i> Track ticket status</li>
                    <li><i class="fas fa-check"></i> Add comments</li>
                    <li><i class="fas fa-check"></i> View own tickets</li>
                    <li><i class="fas fa-check"></i> Close resolved tickets</li>
                </ul>
            </div>
        </div>
    </div>
</section>

<!-- FOOTER -->
<footer class="home-footer">
    <div class="footer-inner">
        <div class="footer-brand"><i class="fas fa-headset"></i> BURA ICT Helpdesk</div>
        <p>&copy; <?= date('Y') ?> BURA ICT Helpdesk Management System. All rights reserved.</p>
    </div>
</footer>

<script src="pages/assets/js/app.js"></script>
<script>
function togglePwd(){const p=document.getElementById('pwd'),e=document.getElementById('eye');p.type=p.type==='password'?'text':'password';e.className=p.type==='text'?'fas fa-eye-slash':'fas fa-eye';}
function toggleLoginDrop(){document.getElementById('loginDrop').classList.toggle('open');}
// Close dropdown when clicking outside
document.addEventListener('click',function(e){
    const wrap=document.querySelector('.nav-login-wrap');
    if(wrap&&!wrap.contains(e.target)) document.getElementById('loginDrop').classList.remove('open');
});
// Auto open if there's an error
<?php if($error): ?>document.getElementById('loginDrop').classList.add('open');<?php endif; ?>
</script>
</body>
</html>

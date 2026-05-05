
<?php
require_once __DIR__ . '/../config.php';
startSecureSession();

// Already logged in
if (!empty($_SESSION['admin_id'])) {
    header('Location: dashboard.php');
    exit;
}

// Check if admin exists, if not redirect to register
$db = getDB();
$adminExists = (int)$db->query('SELECT COUNT(*) FROM admins')->fetchColumn() > 0;
if (!$adminExists) {
    header('Location: register.php');
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrf($_POST['csrf_token'] ?? '')) {
        $error = 'Invalid request. Please try again.';
    } else {
        $username = clean($_POST['username'] ?? '');
        $password = $_POST['password'] ?? '';

        $db   = getDB();
        $stmt = $db->prepare('SELECT id, password_hash FROM admins WHERE username = ? LIMIT 1');
        $stmt->execute([$username]);
        $admin = $stmt->fetch();

        if ($admin && password_verify($password, $admin['password_hash'])) {
            // Create session token
            $token     = bin2hex(random_bytes(48));
            $expires   = date('Y-m-d H:i:s', time() + SESSION_LIFETIME);
            $ip        = $_SERVER['REMOTE_ADDR'] ?? '';
            $ua        = $_SERVER['HTTP_USER_AGENT'] ?? '';

            $db->prepare('INSERT INTO admin_sessions (session_token, admin_id, ip_address, user_agent, expires_at) VALUES (?,?,?,?,?)')->execute([$token, $admin['id'], $ip, $ua, $expires]);

            $_SESSION['admin_id']    = $admin['id'];
            $_SESSION['admin_token'] = $token;
            session_regenerate_id(true);

            header('Location: dashboard.php');
            exit;
        } else {
            // Simulate delay to slow brute force
            sleep(1);
            $error = 'Incorrect username or password.';
        }
    }
}

$csrf = csrfToken();
$expired = isset($_GET['expired']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8" />
<meta name="viewport" content="width=device-width, initial-scale=1.0" />
<title>Admin Login — CreativeStudio</title>
<link rel="preconnect" href="https://fonts.googleapis.com" />
<link href="https://fonts.googleapis.com/css2?family=Syne:wght@400;600;700;800&family=Space+Mono:wght@400;700&family=DM+Sans:wght@300;400;500&display=swap" rel="stylesheet" />
<style>
*,*::before,*::after{box-sizing:border-box;margin:0;padding:0}
:root{
  --orange:#ff6b00;--orange-light:#ff8c38;--orange-glow:rgba(255,107,0,0.2);
  --black:#0a0a0a;--black-mid:#111;--black-soft:#1a1a1a;
  --border:rgba(255,255,255,0.08);--white:rgba(255,255,255,1);
  --white-mid:rgba(255,255,255,0.55);--grey:rgba(255,255,255,0.08);
  --font-d:'Syne',sans-serif;--font-m:'Space Mono',monospace;--font-b:'DM Sans',sans-serif;
}
html,body{height:100%}
body{font-family:var(--font-b);background:var(--black);color:var(--white);
  display:grid;place-items:center;min-height:100vh;overflow-x:hidden;}
.noise{position:fixed;inset:0;background-image:url("data:image/svg+xml,%3Csvg viewBox='0 0 200 200' xmlns='http://www.w3.org/2000/svg'%3E%3Cfilter id='n'%3E%3CfeTurbulence type='fractalNoise' baseFrequency='0.8' numOctaves='3'/%3E%3C/filter%3E%3Crect width='100%25' height='100%25' filter='url(%23n)' opacity='0.04'/%3E%3C/svg%3E");pointer-events:none;z-index:0;}
.orb{position:fixed;border-radius:50%;filter:blur(100px);opacity:0.12;pointer-events:none;z-index:0;}
.orb1{width:500px;height:500px;background:var(--orange);top:-200px;right:-100px;}
.orb2{width:300px;height:300px;background:var(--orange);bottom:-100px;left:-100px;}
.login-card{
  position:relative;z-index:1;
  width:min(440px,94vw);
  background:var(--black-soft);
  border:1px solid var(--border);
  border-radius:24px;
  padding:2.5rem 2rem;
  box-shadow:0 40px 100px rgba(0,0,0,0.6);
  animation:fadeUp .6s ease both;
}
@keyframes fadeUp{from{opacity:0;transform:translateY(30px)}to{opacity:1;transform:translateY(0)}}
.login-logo{
  font-family:var(--font-d);font-size:2.2rem;font-weight:800;text-align:center;
  margin-bottom:0.3rem;letter-spacing:-1px;
}
.login-logo span{color:var(--orange);}
.login-subtitle{
  text-align:center;color:var(--white-mid);
  font-family:var(--font-m);font-size:.7rem;letter-spacing:2px;
  margin-bottom:2rem;text-transform:uppercase;
}
.alert{
  padding:.75rem 1rem;border-radius:8px;margin-bottom:1.25rem;
  font-size:.82rem;font-family:var(--font-m);
}
.alert-error{background:rgba(255,68,68,.08);border:1px solid rgba(255,68,68,.3);color:#ff6b6b;}
.alert-warn{background:rgba(255,190,0,.08);border:1px solid rgba(255,190,0,.3);color:#ffbe00;}
.form-g{display:flex;flex-direction:column;gap:.4rem;margin-bottom:1.25rem;}
.form-g label{font-family:var(--font-m);font-size:.7rem;color:var(--white-mid);letter-spacing:.5px;}
.form-g input{
  background:var(--black-mid);border:1px solid var(--border);
  border-radius:8px;color:var(--white);padding:.8rem 1rem;
  font-family:var(--font-b);font-size:.9rem;outline:none;
  transition:border-color .2s,box-shadow .2s;
}
.form-g input:focus{border-color:var(--orange);box-shadow:0 0 0 3px var(--orange-glow);}
.toggle-eye{position:relative;}
.toggle-eye input{padding-right:3rem;width:100%;}
.eye-btn{
  position:absolute;right:.75rem;top:50%;transform:translateY(-50%);
  background:none;border:none;color:var(--white-mid);cursor:pointer;
  font-size:1.1rem;padding:0 .25rem;
}
.btn-login{
  width:100%;padding:1rem;
  background:var(--orange);color:var(--white);border:none;
  border-radius:50px;font-family:var(--font-m);font-size:.85rem;
  font-weight:700;letter-spacing:1px;cursor:pointer;
  transition:background .2s,transform .2s,box-shadow .2s;
  margin-top:.5rem;
}
.btn-login:hover{background:var(--orange-light);transform:translateY(-2px);box-shadow:0 12px 40px var(--orange-glow);}
.login-back{
  display:block;text-align:center;margin-top:1.25rem;
  font-family:var(--font-m);font-size:.72rem;color:var(--white-mid);
  letter-spacing:.5px;transition:color .2s;
}
.login-back:hover{color:var(--orange);}
.default-hint{
  text-align:center;margin-top:1.5rem;padding-top:1.25rem;
  border-top:1px solid var(--border);
  font-family:var(--font-m);font-size:.68rem;color:rgba(255,255,255,0.2);
}
.default-hint code{color:rgba(255,107,0,0.5);}
</style>
</head>
<body>
<div class="noise" aria-hidden="true"></div>
<div class="orb orb1" aria-hidden="true"></div>
<div class="orb orb2" aria-hidden="true"></div>

<div class="login-card">
  <div class="login-logo">CS<span>.</span></div>
  <div class="login-subtitle">Admin Portal</div>

  <?php if ($expired): ?>
  <div class="alert alert-warn">⚠ Session expired. Please log in again.</div>
  <?php endif; ?>

  <?php if ($error): ?>
  <div class="alert alert-error">✕ <?= htmlspecialchars($error) ?></div>
  <?php endif; ?>

  <form method="POST" action="" autocomplete="off">
    <input type="hidden" name="csrf_token" value="<?= $csrf ?>"/>
    <div class="form-g">
      <label for="username">Username</label>
      <input type="text" id="username" name="username" placeholder="Enter username" autocomplete="username" required />
    </div>
    <div class="form-g">
      <label for="password">Password</label>
      <div class="toggle-eye">
        <input type="password" id="password" name="password" placeholder="Enter password" autocomplete="current-password" required />
        <button type="button" class="eye-btn" onclick="togglePass()" aria-label="Toggle password">👁</button>
      </div>
    </div>
    <button type="submit" class="btn-login">SIGN IN →</button>
  </form>

  <a href="../index.html" class="login-back">← Back to Portfolio</a>
</div>

<script>
function togglePass() {
  const p = document.getElementById('password');
  p.type = p.type === 'password' ? 'text' : 'password';
}
</script>
</body>
</html>

*/

<?php
require_once __DIR__ . '/../config.php';
startSecureSession();

// Already logged in
if (!empty($_SESSION['admin_id'])) {
    header('Location: dashboard.php');
    exit;
}

// Check if admin already exists
$db = getDB();
$adminExists = (int)$db->query('SELECT COUNT(*) FROM admins')->fetchColumn() > 0;

// If admin already exists, redirect to login
if ($adminExists) {
    header('Location: login.php');
    exit;
}

$error = '';
$success = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrf($_POST['csrf_token'] ?? '')) {
        $error = 'Invalid request. Please try again.';
    } else {
        $username = clean($_POST['username'] ?? '');
        $email = filter_var(trim($_POST['email'] ?? ''), FILTER_VALIDATE_EMAIL);
        $phone = clean($_POST['phone'] ?? '');
        $password = $_POST['password'] ?? '';
        $confirm = $_POST['confirm_password'] ?? '';

        // Validation
        if (strlen($username) < 3) {
            $error = 'Username must be at least 3 characters long.';
        } elseif (strlen($username) > 50) {
            $error = 'Username must not exceed 50 characters.';
        } elseif (!$email) {
            $error = 'Please enter a valid email address.';
        } elseif (strlen($phone) < 7) {
            $error = 'Please enter a valid phone number.';
        } elseif (strlen($password) < 8) {
            $error = 'Password must be at least 8 characters long.';
        } elseif ($password !== $confirm) {
            $error = 'Passwords do not match.';
        } elseif (!preg_match('/[A-Z]/', $password) || !preg_match('/[0-9]/', $password) || !preg_match('/[!@#$%^&*()_\-+=\[\]{};:\'",.<>?\/\\|`~]/', $password)) {
            $error = 'Password must contain uppercase, number, and special character.';
        } else {
            // Check if username exists
            $stmt = $db->prepare('SELECT id FROM admins WHERE username = ? LIMIT 1');
            $stmt->execute([$username]);
            if ($stmt->fetch()) {
                $error = 'Username already exists.';
            } else {
                // Register admin
                $passwordHash = password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]);
                try {
                    $stmt = $db->prepare('INSERT INTO admins (username, password_hash, email, phone) VALUES (?, ?, ?, ?)');
                    $stmt->execute([$username, $passwordHash, $email, $phone]);
                    $success = true;
                } catch (Exception $e) {
                    $error = 'Registration failed: ' . $e->getMessage();
                }
            }
        }
    }
}

$csrf = csrfToken();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8" />
<meta name="viewport" content="width=device-width, initial-scale=1.0" />
<title>Admin Registration — CreativeStudio</title>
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
  display:grid;place-items:center;min-height:100vh;overflow-x:hidden;padding:2rem 1rem;}
.noise{position:fixed;inset:0;background-image:url("data:image/svg+xml,%3Csvg viewBox='0 0 200 200' xmlns='http://www.w3.org/2000/svg'%3E%3Cfilter id='n'%3E%3CfeTurbulence type='fractalNoise' baseFrequency='0.8' numOctaves='3'/%3E%3C/filter%3E%3Crect width='100%25' height='100%25' filter='url(%23n)' opacity='0.04'/%3E%3C/svg%3E");pointer-events:none;z-index:0;}
.orb{position:fixed;border-radius:50%;filter:blur(100px);opacity:0.12;pointer-events:none;z-index:0;}
.orb1{width:500px;height:500px;background:var(--orange);top:-200px;right:-100px;}
.orb2{width:300px;height:300px;background:var(--orange);bottom:-100px;left:-100px;}
.register-card{
  position:relative;z-index:1;
  width:min(460px,100%);
  background:var(--black-soft);
  border:1px solid var(--border);
  border-radius:24px;
  padding:2.5rem 2rem;
  box-shadow:0 40px 100px rgba(0,0,0,0.6);
  animation:fadeUp .6s ease both;
}
@keyframes fadeUp{from{opacity:0;transform:translateY(30px)}to{opacity:1;transform:translateY(0)}}
.register-logo{
  font-family:var(--font-d);font-size:2.2rem;font-weight:800;text-align:center;
  margin-bottom:0.3rem;letter-spacing:-1px;
}
.register-logo span{color:var(--orange);}
.register-subtitle{
  text-align:center;color:var(--white-mid);
  font-family:var(--font-m);font-size:.7rem;letter-spacing:2px;
  margin-bottom:2rem;text-transform:uppercase;
}
.alert{
  padding:.75rem 1rem;border-radius:8px;margin-bottom:1.25rem;
  font-size:.82rem;font-family:var(--font-m);
}
.alert-error{background:rgba(255,68,68,.08);border:1px solid rgba(255,68,68,.3);color:#ff6b6b;}
.alert-success{background:rgba(76,175,80,.08);border:1px solid rgba(76,175,80,.3);color:#4caf50;}
.form-g{display:flex;flex-direction:column;gap:.4rem;margin-bottom:1.25rem;}
.form-g label{font-family:var(--font-m);font-size:.7rem;color:var(--white-mid);letter-spacing:.5px;}
.form-g input{
  background:var(--black-mid);border:1px solid var(--border);
  border-radius:8px;color:var(--white);padding:.8rem 1rem;
  font-family:var(--font-b);font-size:.9rem;outline:none;
  transition:border-color .2s,box-shadow .2s;
}
.form-g input:focus{border-color:var(--orange);box-shadow:0 0 0 3px var(--orange-glow);}
.password-strength{
  margin-top:0.4rem;font-family:var(--font-m);font-size:.68rem;
}
.strength-meter{
  height:4px;background:var(--border);border-radius:2px;
  margin-bottom:0.3rem;overflow:hidden;
}
.strength-bar{
  height:100%;background:#ff6b6b;width:0%;transition:width .2s,background .2s;
}
.strength-text{color:var(--white-mid);}
.toggle-eye{position:relative;}
.toggle-eye input{padding-right:3rem;width:100%;}
.eye-btn{
  position:absolute;right:.75rem;top:50%;transform:translateY(-50%);
  background:none;border:none;color:var(--white-mid);cursor:pointer;
  font-size:1.1rem;padding:0 .25rem;
}
.btn-register{
  width:100%;padding:1rem;
  background:var(--orange);color:var(--white);border:none;
  border-radius:50px;font-family:var(--font-m);font-size:.85rem;
  font-weight:700;letter-spacing:1px;cursor:pointer;
  transition:background .2s,transform .2s,box-shadow .2s;
  margin-top:.5rem;
}
.btn-register:hover{background:var(--orange-light);transform:translateY(-2px);box-shadow:0 12px 40px var(--orange-glow);}
.btn-register:disabled{opacity:.5;cursor:not-allowed;transform:none;}
.register-hint{
  text-align:center;margin-top:1.5rem;
  font-family:var(--font-m);font-size:.72rem;color:var(--white-mid);
}
.register-hint a{color:var(--orange);transition:color .2s;}
.register-hint a:hover{color:var(--orange-light);}
.requirements{
  background:rgba(255,107,0,0.05);border:1px solid rgba(255,107,0,0.1);
  border-radius:8px;padding:1rem;margin-top:1.5rem;
}
.requirements-title{
  font-family:var(--font-m);font-size:.7rem;color:var(--white-mid);
  letter-spacing:.5px;margin-bottom:0.6rem;text-transform:uppercase;
}
.req-item{
  display:flex;align-items:center;gap:0.5rem;
  font-family:var(--font-b);font-size:.8rem;color:var(--white-mid);
  margin-bottom:0.4rem;
}
.req-item.met{color:var(--orange);}
.req-check{width:14px;height:14px;border-radius:2px;border:1px solid currentColor;
  display:flex;align-items:center;justify-content:center;font-size:.6rem;}
.req-check.ok::before{content:'✓';}
.success-message{
  display:flex;align-items:center;gap:1rem;margin-bottom:1.5rem;
}
.success-icon{
  width:40px;height:40px;background:rgba(76,175,80,0.1);
  border-radius:50%;display:flex;align-items:center;justify-content:center;
  color:#4caf50;font-size:1.4rem;flex-shrink:0;
}
</style>
</head>
<body>
<div class="noise" aria-hidden="true"></div>
<div class="orb orb1" aria-hidden="true"></div>
<div class="orb orb2" aria-hidden="true"></div>

<div class="register-card">
  <div class="register-logo">CS<span>.</span></div>
  <div class="register-subtitle">Create Admin Account</div>

  <?php if ($success): ?>
    <div class="alert alert-success">
      <strong>✓ Registration Successful!</strong><br>
      Your account has been created. Redirecting to login...
    </div>
    <script>
      setTimeout(() => window.location.href = 'login.php', 3000);
    </script>
  <?php else: ?>

    <?php if ($error): ?>
      <div class="alert alert-error">
        <strong>⚠ Error:</strong> <?php echo htmlspecialchars($error); ?>
      </div>
    <?php endif; ?>

    <form method="POST" action="" novalidate>
      <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrf); ?>" />

      <div class="form-g">
        <label for="username">Username *</label>
        <input type="text" id="username" name="username" placeholder="Choose a username" required minlength="3" maxlength="50" value="<?php echo htmlspecialchars($_POST['username'] ?? '', ENT_QUOTES); ?>" />
      </div>

      <div class="form-g">
        <label for="email">Email Address *</label>
        <input type="email" id="email" name="email" placeholder="your.email@example.com" required value="<?php echo htmlspecialchars($_POST['email'] ?? '', ENT_QUOTES); ?>" />
      </div>

      <div class="form-g">
        <label for="phone">Phone Number *</label>
        <input type="tel" id="phone" name="phone" placeholder="+255 700 000 000" required value="<?php echo htmlspecialchars($_POST['phone'] ?? '', ENT_QUOTES); ?>" />
      </div>

      <div class="form-g toggle-eye">
        <label for="password">Password *</label>
        <input type="password" id="password" name="password" placeholder="Create a strong password" required minlength="8" />
        <button type="button" class="eye-btn" id="togglePass" aria-label="Show password">👁</button>
      </div>

      <div class="form-g toggle-eye">
        <label for="confirm_password">Confirm Password *</label>
        <input type="password" id="confirm_password" name="confirm_password" placeholder="Re-enter your password" required minlength="8" />
        <button type="button" class="eye-btn" id="toggleConfirm" aria-label="Show password">👁</button>
      </div>

      <div class="requirements">
        <div class="requirements-title">Password Requirements</div>
        <div class="req-item" id="reqLength">
          <div class="req-check">✓</div>
          <span>At least 8 characters</span>
        </div>
        <div class="req-item" id="reqUpper">
          <div class="req-check">✓</div>
          <span>One uppercase letter (A-Z)</span>
        </div>
        <div class="req-item" id="reqNumber">
          <div class="req-check">✓</div>
          <span>One number (0-9)</span>
        </div>
        <div class="req-item" id="reqSpecial">
          <div class="req-check">✓</div>
          <span>One special character (!@#$%^&*)</span>
        </div>
        <div class="req-item" id="reqMatch">
          <div class="req-check">✓</div>
          <span>Passwords match</span>
        </div>
      </div>

      <button type="submit" class="btn-register" id="registerBtn">
        Create Account & Continue
      </button>

      <div class="register-hint">
        <a href="../index.html">← Back to Portfolio</a>
      </div>
    </form>

  <?php endif; ?>
</div>

<script>
const passInput = document.getElementById('password');
const confirmInput = document.getElementById('confirm_password');
const togglePass = document.getElementById('togglePass');
const toggleConfirm = document.getElementById('toggleConfirm');
const registerBtn = document.getElementById('registerBtn');

const requirements = {
  length: document.getElementById('reqLength'),
  upper: document.getElementById('reqUpper'),
  number: document.getElementById('reqNumber'),
  special: document.getElementById('reqSpecial'),
  match: document.getElementById('reqMatch')
};

function togglePasswordVisibility(input, btn) {
  btn.addEventListener('click', (e) => {
    e.preventDefault();
    const isPassword = input.type === 'password';
    input.type = isPassword ? 'text' : 'password';
    btn.textContent = isPassword ? '�' : '👁';
  });
}

function validatePassword() {
  const pass = passInput.value;
  const confirm = confirmInput.value;

  const checks = {
    length: pass.length >= 8,
    upper: /[A-Z]/.test(pass),
    number: /[0-9]/.test(pass),
    special: /[!@#$%^&*()_\-+=\[\]{};:'",./<>?\\|`~]/.test(pass),
    match: pass && confirm && pass === confirm
  };

  Object.entries(checks).forEach(([key, isValid]) => {
    const req = requirements[key];
    if (isValid) {
      req.classList.add('met');
    } else {
      req.classList.remove('met');
    }
  });

  // Enable submit button only if all requirements are met
  const allMet = Object.values(checks).every(v => v);
  registerBtn.disabled = !allMet;
}

togglePasswordVisibility(passInput, togglePass);
togglePasswordVisibility(confirmInput, toggleConfirm);

passInput.addEventListener('input', validatePassword);
confirmInput.addEventListener('input', validatePassword);

// Initial validation
validatePassword();
</script>
</body>
</html>

<?php
session_start();
require_once __DIR__ . '/../config/config.php';

if (isLoggedIn()) redirect(SITE_URL . '/dashboard.php');

$error = '';
$success = '';
$captchaChallenge = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm = $_POST['confirm'] ?? '';
    $role = $_POST['role'] ?? 'junior';
    $department = trim($_POST['department'] ?? '');
    $year = (int)($_POST['year'] ?? 1);
    $captcha_input = trim($_POST['captcha'] ?? '');

    if (!$name || !$email || !$password) {
        $error = 'Please fill in all required fields.';
    } elseif (!validateCaptchaCode($captcha_input)) {
        $error = 'CAPTCHA verification failed. Please enter the code shown.';
    } elseif (strlen($password) < 8) {
        $error = 'Password must be at least 8 characters.';
    } elseif ($password !== $confirm) {
        $error = 'Passwords do not match.';
    } elseif (!in_array($role, ['junior','senior','faculty'])) {
        $error = 'Invalid role selected.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Invalid email address.';
    } else {
        $db = getDB();
        $check = $db->prepare("SELECT id FROM users WHERE email = ?");
        $check->execute([$email]);
        if ($check->fetch()) {
            $error = 'An account with this email already exists.';
        } else {
            $hash = password_hash($password, PASSWORD_BCRYPT, ['cost'=>12]);
            $stmt = $db->prepare("INSERT INTO users (name, email, password, role, department, year) VALUES (?,?,?,?,?,?)");
            $stmt->execute([$name, $email, $hash, $role, $department, $role === 'faculty' ? null : $year]);
            $newId = $db->lastInsertId();
            $_SESSION['user_id'] = $newId;
            $_SESSION['user_role'] = $role;
            redirect(SITE_URL . '/dashboard.php', 'Welcome to CampusP2P, ' . $name . '!', 'success');
        }
    }
}
if (!$captchaChallenge) {
    $captchaChallenge = generateCaptchaCode();
}?>
<!DOCTYPE html>
<html lang="en" data-theme="dark">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Create Account — CampusP2P</title>
<link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700;800&family=Playfair+Display:wght@700;800;900&family=JetBrains+Mono:wght@400;500&display=swap" rel="stylesheet">
<link rel="stylesheet" href="../assets/css/style.css">
<style>
body { display:flex;align-items:center;justify-content:center;min-height:100vh;padding:24px; }
.auth-wrap { width:100%;max-width:460px; }
.auth-card { background:var(--bg-card);border:1px solid var(--border-subtle);border-radius:var(--radius-xl);padding:36px;box-shadow:0 24px 60px rgba(0,0,0,0.5); }
.auth-logo { text-align:center;margin-bottom:28px; }
.auth-logo h1 { font-size:22px;font-weight:800; }
.auth-logo p { font-size:14px;color:var(--text-secondary);margin-top:4px; }
.role-select { display:grid;grid-template-columns:repeat(3,1fr);gap:10px;margin-bottom:18px; }
.role-opt { border:1px solid var(--border-subtle);border-radius:10px;padding:12px 8px;text-align:center;cursor:pointer;transition:all 0.2s; }
.role-opt:hover { border-color:var(--border-glow); }
.role-opt.selected { border-color:var(--accent);background:var(--accent-bg); }
.role-opt input { display:none; }
.role-opt-icon { font-size:24px;margin-bottom:4px; }
.role-opt-label { font-size:12px;font-weight:600;color:var(--text-secondary); }
.role-opt.selected .role-opt-label { color:var(--text-primary); }
.form-row { display:grid;grid-template-columns:1fr 1fr;gap:14px; }
</style>
<script src="/campusp2p/assets/js/theme.js"></script>
</head>
<body>
<div class="auth-wrap">
  <div style="text-align:center;margin-bottom:20px;">
    <a href="../index.php" style="color:var(--text-muted);font-size:13px;text-decoration:none;">← Back to Home</a>
  </div>
  <div class="auth-card">
    <div class="auth-logo">
      <div style="width:44px;height:44px;background:linear-gradient(135deg,var(--indigo),var(--pink));border-radius:12px;display:flex;align-items:center;justify-content:center;color:white;font-weight:800;font-size:14px;margin:0 auto 12px">C2</div>
      <h1>Join CampusP2P</h1>
      <p>Create your free account</p>
    </div>

    <?php if ($error): ?><div class="alert alert-error"><?= sanitize($error) ?></div><?php endif; ?>

    <form method="POST">
      <div class="form-group">
        <label class="form-label">I am a…</label>
        <div class="role-select" id="roleSelect">
          <label class="role-opt selected" id="opt-junior">
            <input type="radio" name="role" value="junior" checked>
            <div class="role-opt-icon">👨‍🎓</div>
            <div class="role-opt-label">Junior</div>
          </label>
          <label class="role-opt" id="opt-senior">
            <input type="radio" name="role" value="senior">
            <div class="role-opt-icon">🎓</div>
            <div class="role-opt-label">Senior</div>
          </label>
          <label class="role-opt" id="opt-faculty">
            <input type="radio" name="role" value="faculty">
            <div class="role-opt-icon">👨‍🏫</div>
            <div class="role-opt-label">Faculty</div>
          </label>
        </div>
      </div>

      <div class="form-group">
        <label class="form-label">Full Name *</label>
        <input class="form-input" type="text" name="name" placeholder="Your full name" required value="<?= isset($_POST['name']) ? sanitize($_POST['name']) : '' ?>">
      </div>

      <div class="form-row">
        <div class="form-group">
          <label class="form-label">Email Address *</label>
          <input class="form-input" type="email" name="email" placeholder="you@campus.edu" required value="<?= isset($_POST['email']) ? sanitize($_POST['email']) : '' ?>">
        </div>
        <div class="form-group">
          <label class="form-label">Department</label>
          <input class="form-input" type="text" name="department" placeholder="e.g. CS, ECE" value="<?= isset($_POST['department']) ? sanitize($_POST['department']) : '' ?>">
        </div>
      </div>

      <div class="form-group" id="yearField">
        <label class="form-label">Year of Study</label>
        <select class="form-input" name="year">
          <option value="1" <?= (($_POST['year']??1)==1)?'selected':'' ?>>1st Year</option>
          <option value="2" <?= (($_POST['year']??1)==2)?'selected':'' ?>>2nd Year</option>
          <option value="3" <?= (($_POST['year']??1)==3)?'selected':'' ?>>3rd Year</option>
          <option value="4" <?= (($_POST['year']??1)==4)?'selected':'' ?>>4th Year</option>
        </select>
      </div>

      <div class="form-row">
        <div class="form-group">
          <label class="form-label">Password *</label>
          <input class="form-input" type="password" name="password" placeholder="Min 8 characters" required>
        </div>
        <div class="form-group">
          <label class="form-label">Confirm Password *</label>
          <input class="form-input" type="password" name="confirm" placeholder="Repeat password" required>
        </div>
      </div>

      <div class="form-group" style="margin-bottom:16px;">
        <label class="form-label">Enter this CAPTCHA *</label>
        <div style="user-select:none;font-weight:700;letter-spacing:3px;margin:8px 0;padding:10px;border:1px solid var(--border-subtle);border-radius:8px;background:var(--bg-elevated);text-align:center;font-size:18px;">
          <?= sanitize($captchaChallenge) ?>
        </div>
        <input class="form-input" type="text" name="captcha" maxlength="6" placeholder="Type code from above" required>
      </div>

      <button type="submit" class="btn-primary" style="width:100%;justify-content:center;padding:13px;">Create Account →</button>
    </form>

    <p style="text-align:center;font-size:13px;color:var(--text-muted);margin-top:16px;">
      Already have an account? <a href="login.php" style="color:var(--text-primary);text-decoration:none;">Sign in</a>
    </p>
  </div>
</div>
<script>
const opts = document.querySelectorAll('.role-opt');
const yearField = document.getElementById('yearField');
opts.forEach(opt => {
  opt.addEventListener('click', () => {
    opts.forEach(o => o.classList.remove('selected'));
    opt.classList.add('selected');
    const val = opt.querySelector('input').value;
    yearField.style.display = val === 'faculty' ? 'none' : '';
  });
});
</script>
</body>
</html>

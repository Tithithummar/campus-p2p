<?php
session_start();
require_once __DIR__ . '/../config/config.php';

if (isLoggedIn()) {
    redirect(SITE_URL . '/dashboard.php');
}

$error = '';
$captchaChallenge = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $captcha_input = trim($_POST['captcha'] ?? '');

    if (!$email || !$password) {
        $error = 'Please fill in all fields.';
    } elseif (!validateCaptchaCode($captcha_input)) {
        $error = 'CAPTCHA verification failed. Please enter the code shown.';
    } else {
        $db = getDB();
        $stmt = $db->prepare("SELECT * FROM users WHERE email = ? AND is_active = 1 LIMIT 1");
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password'])) {
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['user_role'] = $user['role'];
            redirect(SITE_URL . '/dashboard.php', 'Welcome back, ' . $user['name'] . '!', 'success');
        } else {
            $error = 'Invalid email or password.';
        }
    }
}

if (!$captchaChallenge) {
    $captchaChallenge = generateCaptchaCode();
}
?>
<!DOCTYPE html>
<html lang="en" data-theme="dark">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Sign In — CampusP2P</title>
<link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700;800&family=Playfair+Display:wght@700;800;900&family=JetBrains+Mono:wght@400;500&display=swap" rel="stylesheet">
<link rel="stylesheet" href="../assets/css/style.css">
<style>
body { display:flex; align-items:center; justify-content:center; min-height:100vh; padding:24px; }
.auth-wrap { width:100%; max-width:420px; }
.auth-card { background:var(--bg-card); border:1px solid var(--border-subtle); border-radius:var(--radius-xl); padding:40px; box-shadow:0 24px 60px rgba(0,0,0,0.5), 0 0 0 1px var(--accent-bg); }
.auth-logo { text-align:center; margin-bottom:32px; }
.auth-logo .logo-icon { width:48px;height:48px;font-size:16px;border-radius:12px;margin:0 auto 12px; }
.auth-logo h1 { font-size:22px;font-weight:800; }
.auth-logo p { font-size:14px;color:var(--text-secondary);margin-top:4px; }
.auth-footer { text-align:center;margin-top:20px;font-size:13px;color:var(--text-muted); }
.auth-footer a { color:var(--text-primary);text-decoration:none; }
</style>
<script src="/campusp2p/assets/js/theme.js"></script>
</head>
<body>
<div class="auth-wrap">
  <!-- Back link -->
  <div style="text-align:center;margin-bottom:20px;">
    <a href="../index.php" style="color:var(--text-muted);font-size:13px;text-decoration:none;">← Back to Home</a>
  </div>

  <div class="auth-card">
    <div class="auth-logo">
      <div class="logo-icon" style="background:linear-gradient(135deg,var(--indigo),var(--pink));display:flex;align-items:center;justify-content:center;color:white;font-weight:800;margin:0 auto 12px;">C2</div>
      <h1>Welcome back</h1>
      <p>Sign in to your CampusP2P account</p>
    </div>

    <?php if ($error): ?>
    <div class="alert alert-error"><?= sanitize($error) ?></div>
    <?php endif; ?>

    <form method="POST" action="">
      <div class="form-group">
        <label class="form-label" for="email">Email Address</label>
        <input class="form-input" type="email" id="email" name="email" placeholder="you@campus.edu" value="<?= isset($_POST['email']) ? sanitize($_POST['email']) : '' ?>" required>
      </div>
      <div class="form-group">
        <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:7px;">
          <label class="form-label" for="password" style="margin:0">Password</label>
          <a href="#" style="font-size:12px;color:var(--text-primary);text-decoration:none;">Forgot?</a>
        </div>
        <input class="form-input" type="password" id="password" name="password" placeholder="••••••••" required>
      </div>
      <div class="form-group" style="margin-bottom:16px;">
        <label class="form-label">Enter this CAPTCHA *</label>
        <div style="user-select:none;font-weight:700;letter-spacing:3px;margin:8px 0;padding:10px;border:1px solid var(--border-subtle);border-radius:8px;background:var(--bg-elevated);text-align:center;font-size:18px;">
          <?= sanitize($captchaChallenge) ?>
        </div>
        <input class="form-input" type="text" name="captcha" maxlength="6" placeholder="Type code from above" required>
      </div>
      <button type="submit" class="btn-primary" style="width:100%;justify-content:center;padding:13px;">Sign In →</button>
    </form>
  </div>

  <div class="auth-footer">
    Don't have an account? <a href="register.php">Create one free</a>
  </div>
</div>
</body>
</html>

<?php
session_start();
require_once __DIR__ . '/config/config.php';
requireLogin();

$db   = getDB();
$user = currentUser();
$error = $success = '';
$tab  = $_GET['tab'] ?? 'profile';

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (isset($_POST['update_profile'])) {
        $name       = trim($_POST['name'] ?? '');
        $department = trim($_POST['department'] ?? '');
        $year       = (int)($_POST['year'] ?? 0);
        if (!$name) { $error = 'Name cannot be empty.'; }
        else {
            $db->prepare("UPDATE users SET name=?, department=?, year=?, updated_at=NOW() WHERE id=?")
               ->execute([$name, $department, $year ?: null, $user['id']]);
            // Refresh session
            session_regenerate_id();
            $success = 'Profile updated successfully!';
            $user = currentUser(); // refresh
        }
    }

    if (isset($_POST['update_password'])) {
        $current  = $_POST['current_password'] ?? '';
        $new      = $_POST['new_password'] ?? '';
        $confirm  = $_POST['confirm_password'] ?? '';
        if (!password_verify($current, $user['password'])) {
            $error = 'Current password is incorrect.';
        } elseif (strlen($new) < 8) {
            $error = 'New password must be at least 8 characters.';
        } elseif ($new !== $confirm) {
            $error = 'New passwords do not match.';
        } else {
            $db->prepare("UPDATE users SET password=?, updated_at=NOW() WHERE id=?")
               ->execute([password_hash($new, PASSWORD_BCRYPT, ['cost'=>12]), $user['id']]);
            $success = 'Password changed successfully!';
        }
    }

    if (isset($_POST['delete_account'])) {
        $confirm = $_POST['confirm_delete'] ?? '';
        if ($confirm === 'DELETE') {
            $db->prepare("DELETE FROM users WHERE id=?")->execute([$user['id']]);
            session_destroy();
            header('Location: /campusp2p/index.php');
            exit;
        } else { $error = 'Type DELETE to confirm account deletion.'; }
    }
}

// Stats for profile card
$stmt = $db->prepare("SELECT COUNT(*) FROM materials WHERE user_id=?"); $stmt->execute([$user['id']]); $totalMats = $stmt->fetchColumn();
$stmt = $db->prepare("SELECT COUNT(*) FROM doubt_answers WHERE user_id=?"); $stmt->execute([$user['id']]); $totalAnswers = $stmt->fetchColumn();
$stmt = $db->prepare("SELECT COUNT(*) FROM certificates WHERE user_id=?"); $stmt->execute([$user['id']]); $totalCerts = $stmt->fetchColumn();

$currentPage = 'settings';
$pageTitle   = 'Settings';
?>
<!DOCTYPE html>
<html lang="en" data-theme="dark">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Settings — CampusP2P</title>
<link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700;800&family=Playfair+Display:wght@700;800;900&family=JetBrains+Mono:wght@400;500&display=swap" rel="stylesheet">
<link rel="stylesheet" href="/campusp2p/assets/css/style.css">
<link rel="stylesheet" href="/campusp2p/assets/css/dashboard.css">
<style>
.settings-layout { display:grid; grid-template-columns:220px 1fr; gap:24px; }
.settings-nav { background:var(--bg-card); border:1px solid var(--border-subtle); border-radius:var(--radius-lg); padding:14px; height:fit-content; }
.settings-tab { display:flex; align-items:center; gap:10px; padding:10px 12px; border-radius:10px; text-decoration:none; color:var(--text-secondary); font-size:14px; font-weight:500; transition:.15s; margin-bottom:2px; }
.settings-tab:hover { background:rgba(255,255,255,.05); color:var(--text-primary); }
.settings-tab.active { background:var(--accent-bg); color:var(--text-primary); }
.settings-card { background:var(--bg-card); border:1px solid var(--border-subtle); border-radius:var(--radius-lg); padding:28px; }
.settings-card + .settings-card { margin-top:20px; }
.section-heading { font-size:16px; font-weight:700; margin-bottom:20px; display:flex; align-items:center; gap:8px; }
.profile-avatar-large { width:80px; height:80px; border-radius:20px; background:linear-gradient(135deg,var(--accent),var(--indigo)); display:flex; align-items:center; justify-content:center; font-size:32px; font-weight:800; color:#fff; }
.stat-pill { background:var(--bg-elevated); border:1px solid var(--border-subtle); border-radius:10px; padding:10px 16px; text-align:center; }
.stat-pill-num { font-size:20px; font-weight:800; }
.stat-pill-label { font-size:11px; color:var(--text-muted); margin-top:2px; }
.danger-zone { background:rgba(239,68,68,.04); border:1px solid rgba(239,68,68,.15); border-radius:var(--radius-lg); padding:24px; }
.danger-zone h3 { color:#fca5a5; margin-bottom:8px; font-size:15px; }
.danger-zone p { font-size:13px; color:var(--text-muted); margin-bottom:16px; }
@media(max-width:768px){ .settings-layout{grid-template-columns:1fr;} .settings-nav{display:flex;flex-wrap:wrap;gap:4px;padding:10px;} .settings-tab{flex:1;justify-content:center;text-align:center;} }
</style>
<script src="/campusp2p/assets/js/theme.js"></script>
</head>
<body>
<div class="app-layout">
  <?php include __DIR__ . '/includes/sidebar.php'; ?>
  <div class="main-area">
    <?php include __DIR__ . '/includes/topbar.php'; ?>
    <main class="page-content">
      <?= flash() ?>
      <?php if($error): ?><div class="alert alert-error"><?= sanitize($error) ?></div><?php endif; ?>
      <?php if($success): ?><div class="alert alert-success"><?= sanitize($success) ?></div><?php endif; ?>

      <div class="page-header">
        <h1 class="page-title">⚙️ Settings</h1>
        <p class="page-sub">Manage your account and preferences</p>
      </div>

      <div class="settings-layout">
        <!-- Nav -->
        <div class="settings-nav">
          <?php foreach([['profile','👤','Profile'],['password','🔒','Password'],['activity','📊','Activity'],['danger','⚠️','Danger Zone']] as [$k,$icon,$label]): ?>
          <a href="?tab=<?= $k ?>" class="settings-tab <?= $tab===$k?'active':'' ?>"><?= $icon ?> <?= $label ?></a>
          <?php endforeach; ?>
        </div>

        <!-- Content -->
        <div>

          <?php if($tab==='profile'): ?>
          <!-- Profile -->
          <div class="settings-card">
            <div class="section-heading">👤 Profile Information</div>

            <!-- Profile summary -->
            <div style="display:flex;align-items:center;gap:18px;padding:18px;background:var(--bg-elevated);border-radius:14px;margin-bottom:24px;">
              <div class="profile-avatar-large"><?= avatarLetter($user['name']) ?></div>
              <div>
                <div style="font-size:20px;font-weight:800;"><?= sanitize($user['name']) ?></div>
                <div style="margin-top:4px;"><span class="badge badge-<?= $user['role'] ?>"><?= ucfirst($user['role']) ?></span></div>
                <div style="font-size:13px;color:var(--text-muted);margin-top:6px;">Member since <?= date('M Y', strtotime($user['created_at'])) ?></div>
              </div>
            </div>

            <!-- Stats -->
            <div style="display:grid;grid-template-columns:repeat(3,1fr);gap:12px;margin-bottom:24px;">
              <div class="stat-pill"><div class="stat-pill-num"><?= $totalMats ?></div><div class="stat-pill-label">Materials</div></div>
              <div class="stat-pill"><div class="stat-pill-num"><?= $totalAnswers ?></div><div class="stat-pill-label">Answers</div></div>
              <div class="stat-pill"><div class="stat-pill-num"><?= $totalCerts ?></div><div class="stat-pill-label">Certs</div></div>
            </div>

            <form method="POST">
              <div class="form-group">
                <label class="form-label">Full Name</label>
                <input class="form-input" type="text" name="name" value="<?= sanitize($user['name']) ?>" required>
              </div>
              <div class="form-group">
                <label class="form-label">Email Address</label>
                <input class="form-input" type="email" value="<?= sanitize($user['email']) ?>" disabled style="opacity:.5;cursor:not-allowed;">
                <div style="font-size:11px;color:var(--text-muted);margin-top:5px;">Email cannot be changed</div>
              </div>
              <div style="display:grid;grid-template-columns:1fr 1fr;gap:14px;">
                <div class="form-group">
                  <label class="form-label">Department</label>
                  <input class="form-input" type="text" name="department" value="<?= sanitize($user['department']??'') ?>" placeholder="e.g. Computer Science">
                </div>
                <?php if(in_array($user['role'],['junior','senior'])): ?>
                <div class="form-group">
                  <label class="form-label">Year of Study</label>
                  <select class="form-input" name="year">
                    <?php for($y=1;$y<=4;$y++): ?><option value="<?=$y?>" <?= ($user['year']==$y)?'selected':'' ?>>Year <?=$y?></option><?php endfor; ?>
                  </select>
                </div>
                <?php endif; ?>
              </div>
              <button type="submit" name="update_profile" class="btn-primary">Save Changes</button>
            </form>
          </div>

          <?php elseif($tab==='password'): ?>
          <!-- Password -->
          <div class="settings-card">
            <div class="section-heading">🔒 Change Password</div>
            <form method="POST" style="max-width:420px;">
              <div class="form-group">
                <label class="form-label">Current Password</label>
                <input class="form-input" type="password" name="current_password" required>
              </div>
              <div class="form-group">
                <label class="form-label">New Password</label>
                <input class="form-input" type="password" name="new_password" id="newPwd" required>
                <div style="margin-top:8px;display:flex;gap:4px;" id="strengthBar">
                  <div style="flex:1;height:4px;border-radius:99px;background:var(--bg-elevated);"></div>
                  <div style="flex:1;height:4px;border-radius:99px;background:var(--bg-elevated);"></div>
                  <div style="flex:1;height:4px;border-radius:99px;background:var(--bg-elevated);"></div>
                  <div style="flex:1;height:4px;border-radius:99px;background:var(--bg-elevated);"></div>
                </div>
                <div style="font-size:11px;color:var(--text-muted);margin-top:4px;" id="strengthLabel">Minimum 8 characters</div>
              </div>
              <div class="form-group">
                <label class="form-label">Confirm New Password</label>
                <input class="form-input" type="password" name="confirm_password" required>
              </div>
              <button type="submit" name="update_password" class="btn-primary">Update Password</button>
            </form>
          </div>

          <?php elseif($tab==='activity'): ?>
          <!-- Activity overview -->
          <?php
          $stmt = $db->prepare("SELECT * FROM points_log WHERE user_id=? ORDER BY created_at DESC LIMIT 20");
          $stmt->execute([$user['id']]); $recentLogs = $stmt->fetchAll();
          ?>
          <div class="settings-card">
            <div class="section-heading">📊 Account Activity</div>
            <div style="display:grid;grid-template-columns:repeat(2,1fr);gap:14px;margin-bottom:24px;">
              <div style="background:var(--bg-elevated);border-radius:12px;padding:16px;">
                <div style="font-size:12px;color:var(--text-muted);margin-bottom:6px;">Account Created</div>
                <div style="font-size:15px;font-weight:700;"><?= date('M d, Y', strtotime($user['created_at'])) ?></div>
              </div>
              <div style="background:var(--bg-elevated);border-radius:12px;padding:16px;">
                <div style="font-size:12px;color:var(--text-muted);margin-bottom:6px;">Role</div>
                <div style="font-size:15px;font-weight:700;"><?= ucfirst($user['role']) ?></div>
              </div>
              <div style="background:var(--bg-elevated);border-radius:12px;padding:16px;">
                <div style="font-size:12px;color:var(--text-muted);margin-bottom:6px;">Total Points</div>
                <div style="font-size:15px;font-weight:700;color:var(--text-primary);"><?= number_format($user['points']) ?></div>
              </div>
              <div style="background:var(--bg-elevated);border-radius:12px;padding:16px;">
                <div style="font-size:12px;color:var(--text-muted);margin-bottom:6px;">Department</div>
                <div style="font-size:15px;font-weight:700;"><?= sanitize($user['department']??'—') ?></div>
              </div>
            </div>

            <div style="font-size:14px;font-weight:700;margin-bottom:12px;">Recent Activity</div>
            <?php if(empty($recentLogs)): ?>
            <div class="empty-state" style="padding:30px 0;"><div class="empty-icon">📭</div><div class="empty-title">No activity yet</div></div>
            <?php else: ?>
            <?php foreach($recentLogs as $l): ?>
            <div style="display:flex;gap:12px;padding:11px 0;border-bottom:1px solid rgba(255,255,255,.04);">
              <div style="width:8px;height:8px;background:<?= $l['points']>0?'var(--green)':'var(--red)' ?>;border-radius:50%;flex-shrink:0;margin-top:6px;"></div>
              <div style="flex:1;font-size:13px;"><?= sanitize($l['reason']) ?></div>
              <div style="font-weight:700;color:<?= $l['points']>0?'var(--green)':'var(--red)' ?>;white-space:nowrap;"><?= $l['points']>0?'+':'' ?><?= $l['points'] ?> pts</div>
              <div style="font-size:12px;color:var(--text-muted);white-space:nowrap;"><?= timeAgo($l['created_at']) ?></div>
            </div>
            <?php endforeach; ?>
            <?php endif; ?>
          </div>

          <?php elseif($tab==='danger'): ?>
          <!-- Danger Zone -->
          <div class="settings-card">
            <div class="section-heading" style="color:#fca5a5;">⚠️ Danger Zone</div>
            <div class="danger-zone">
              <h3>Delete Account</h3>
              <p>Permanently delete your account and all associated data including materials, doubt answers, and points. <strong style="color:#fca5a5;">This action cannot be undone.</strong></p>
              <form method="POST" onsubmit="return confirm('Are you ABSOLUTELY sure? This will delete everything!')">
                <div class="form-group">
                  <label class="form-label" style="color:#fca5a5;">Type <strong>DELETE</strong> to confirm</label>
                  <input class="form-input" type="text" name="confirm_delete" placeholder="DELETE" style="border-color:rgba(239,68,68,.3);">
                </div>
                <button type="submit" name="delete_account" style="background:rgba(239,68,68,.15);color:#fca5a5;border:1px solid rgba(239,68,68,.3);padding:10px 20px;border-radius:10px;font-family:var(--font-display);font-size:14px;cursor:pointer;transition:.2s;" onmouseover="this.style.background='rgba(239,68,68,.25)'" onmouseout="this.style.background='rgba(239,68,68,.15)'">🗑 Delete My Account</button>
              </form>
            </div>
          </div>
          <?php endif; ?>

        </div>
      </div>
    </main>
  </div>
</div>
<script src="/campusp2p/assets/js/app.js"></script>
<script>
// Password strength indicator
const pwd = document.getElementById('newPwd');
if (pwd) {
  pwd.addEventListener('input', function() {
    const v = this.value;
    let score = 0;
    if (v.length >= 8) score++;
    if (/[A-Z]/.test(v)) score++;
    if (/[0-9]/.test(v)) score++;
    if (/[^A-Za-z0-9]/.test(v)) score++;
    const bars = document.querySelectorAll('#strengthBar > div');
    const colors = ['','#ef4444','#f59e0b','#10b981','var(--accent)'];
    const labels = ['','Weak','Fair','Good','Strong 💪'];
    bars.forEach((b,i) => b.style.background = i < score ? colors[score] : 'var(--bg-elevated)');
    document.getElementById('strengthLabel').textContent = labels[score] || 'Minimum 8 characters';
    document.getElementById('strengthLabel').style.color = colors[score] || 'var(--text-muted)';
  });
}
</script>
</body>
</html>

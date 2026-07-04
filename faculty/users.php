<?php
session_start();
require_once __DIR__ . '/../config/config.php';
requireLogin();
requireRole('faculty');

$db = getDB();
$user = currentUser();

// Handle toggle active/inactive
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['user_id'])) {
    $uid = (int)$_POST['user_id'];
    $cur = $db->prepare("SELECT is_active FROM users WHERE id=?")->execute([$uid])->fetchColumn();
    $db->prepare("UPDATE users SET is_active=? WHERE id=?")->execute([!$cur, $uid]);
    redirect('/campusp2p/faculty/users.php', ($cur?'User deactivated.':'User activated.'), 'success');
}

$search = trim($_GET['q'] ?? '');
$filter = $_GET['filter'] ?? 'all';
$where = '';
$params = [];

if ($search) {
    $where .= "AND (name LIKE ? OR email LIKE ? OR department LIKE ?)";
    $params = ["%$search%", "%$search%", "%$search%"];
}
if ($filter !== 'all') {
    $where .= " AND role = ?";
    $params[] = $filter;
}

$stmt = $db->prepare("SELECT * FROM users WHERE 1=1 $where ORDER BY created_at DESC");
$stmt->execute($params);
$users = $stmt->fetchAll();

// Count by role
$counts = [];
foreach(['all','junior','senior','faculty'] as $r) {
    $s = $db->prepare("SELECT COUNT(*) FROM users WHERE role = ?");
    $s->execute([$r === 'all' ? 'junior' : ($r === 'all' ? 'senior' : $r)]);
    if ($r === 'all') {
        $counts[$r] = $db->query("SELECT COUNT(*) FROM users")->fetchColumn();
    } else {
        $counts[$r] = $s->fetchColumn();
    }
}

$currentPage = 'users';
$pageTitle = 'Manage Users';
?>
<!DOCTYPE html>
<html lang="en" data-theme="dark">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Manage Users — CampusP2P</title>
<link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700;800&family=Playfair+Display:wght@700;800;900&family=JetBrains+Mono:wght@400;500&display=swap" rel="stylesheet">
<link rel="stylesheet" href="/campusp2p/assets/css/style.css">
<link rel="stylesheet" href="/campusp2p/assets/css/dashboard.css">
<style>
.user-row { display:flex; align-items:center; gap:12px; padding:16px; background:var(--bg-card); border:1px solid var(--border-subtle); border-radius:var(--radius); margin-bottom:10px; transition:.2s; }
.user-row:hover { border-color:var(--border); }
.user-avatar { width:40px; height:40px; border-radius:10px; background:linear-gradient(135deg,var(--accent),var(--indigo)); display:flex; align-items:center; justify-content:center; font-size:14px; font-weight:700; color:#fff; flex-shrink:0; }
.user-info { flex:1; min-width:0; }
.user-name { font-size:14px; font-weight:600; }
.user-meta { font-size:12px; color:var(--text-muted); margin-top:2px; }
.user-actions { display:flex; gap:8px; flex-shrink:0; }
.role-badge { display:inline-flex; align-items:center; gap:4px; font-size:11px; font-weight:700; padding:4px 10px; border-radius:99px; }
.role-badge.junior { background:rgba(59,130,246,.15); color:#93c5fd; }
.role-badge.senior { background:rgba(168,85,247,.15); color:#d8b4fe; }
.role-badge.faculty { background:rgba(34,197,94,.15); color:#86efac; }
</style>
<script src="/campusp2p/assets/js/theme.js"></script>
</head>
<body>
<div class="app-layout">
  <?php include __DIR__ . '/../includes/sidebar.php'; ?>
  <div class="main-area">
    <?php include __DIR__ . '/../includes/topbar.php'; ?>
    <main class="page-content">
      <?= flash() ?>
      <div class="page-header">
        <h1 class="page-title">👥 Manage Users</h1>
        <p class="page-sub">View and manage user accounts</p>
      </div>

      <!-- Metrics -->
      <div class="metrics-row" style="grid-template-columns: repeat(4, 1fr); margin-bottom:28px;">
        <div class="metric-card"><div class="metric-icon mi-blue">👥</div><div class="metric-num"><?= $counts['all'] ?></div><div class="metric-label">Total Users</div></div>
        <div class="metric-card"><div class="metric-icon mi-indigo">👨‍🎓</div><div class="metric-num"><?= $counts['junior'] ?></div><div class="metric-label">Juniors</div></div>
        <div class="metric-card"><div class="metric-icon mi-purple">🎓</div><div class="metric-num"><?= $counts['senior'] ?></div><div class="metric-label">Seniors</div></div>
        <div class="metric-card"><div class="metric-icon mi-green">👨‍🏫</div><div class="metric-num"><?= $counts['faculty'] ?></div><div class="metric-label">Faculty</div></div>
      </div>

      <!-- Search & Filter -->
      <div class="section-card" style="margin-bottom:20px;">
        <form method="GET" style="display:flex; gap:12px; align-items:center; flex-wrap:wrap;">
          <input class="form-input" type="text" name="q" placeholder="Search by name, email, department…" value="<?= sanitize($search) ?>" style="flex:1; min-width:200px;">
          <select name="filter" class="form-input" style="min-width:150px;">
            <option value="all" <?= $filter==='all'?'selected':'' ?>>All Roles</option>
            <option value="junior" <?= $filter==='junior'?'selected':'' ?>>Juniors (<?= $counts['junior'] ?>)</option>
            <option value="senior" <?= $filter==='senior'?'selected':'' ?>>Seniors (<?= $counts['senior'] ?>)</option>
            <option value="faculty" <?= $filter==='faculty'?'selected':'' ?>>Faculty (<?= $counts['faculty'] ?>)</option>
          </select>
          <button type="submit" class="btn-primary">Search</button>
          <?php if($search||$filter!=='all'): ?><a href="/campusp2p/faculty/users.php" class="btn-ghost">Clear</a><?php endif; ?>
        </form>
      </div>

      <!-- Users List -->
      <?php if(empty($users)): ?>
      <div class="empty-state" style="background:var(--bg-card);border:1px solid var(--border-subtle);border-radius:var(--radius-lg);padding:60px 20px;">
        <div class="empty-icon">👥</div>
        <div class="empty-title">No users found</div>
      </div>
      <?php else: ?>
      <div>
        <?php foreach($users as $u): ?>
        <div class="user-row">
          <div class="user-avatar"><?= avatarLetter($u['name']) ?></div>
          <div class="user-info">
            <div class="user-name"><?= sanitize($u['name']) ?></div>
            <div class="user-meta"><?= sanitize($u['email']) ?> • <?= sanitize($u['department'] ?? '—') ?></div>
          </div>
          <span class="role-badge <?= $u['role'] ?>"><?= ucfirst($u['role']) ?></span>
          <form method="POST" style="display:inline;">
            <input type="hidden" name="user_id" value="<?= $u['id'] ?>">
            <button type="submit" class="btn-ghost btn-sm"><?= $u['is_active'] ? 'Deactivate' : 'Activate' ?></button>
          </form>
        </div>
        <?php endforeach; ?>
      </div>
      <?php endif; ?>
    </main>
  </div>
</div>
<script src="/campusp2p/assets/js/app.js"></script>
</body>
</html>

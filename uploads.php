<?php
session_start();
require_once __DIR__ . '/config/config.php';
requireLogin();
requireRole('senior','faculty');

$db   = getDB();
$user = currentUser();

// Handle delete actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['delete_material'])) {
        $id = (int)$_POST['delete_material'];
        $stmt = $db->prepare("SELECT file_path FROM materials WHERE id=? AND user_id=?");
        $stmt->execute([$id, $user['id']]);
        $mat = $stmt->fetch();
        if ($mat) {
            $db->prepare("DELETE FROM materials WHERE id=? AND user_id=?")->execute([$id, $user['id']]);
            if ($mat['file_path'] && file_exists(__DIR__.'/uploads/'.$mat['file_path'])) unlink(__DIR__.'/uploads/'.$mat['file_path']);
            redirect('/campusp2p/uploads.php', 'Material deleted.', 'success');
        }
    }
}

// My materials
$stmt = $db->prepare("SELECT * FROM materials WHERE user_id=? ORDER BY created_at DESC");
$stmt->execute([$user['id']]); $materials = $stmt->fetchAll();

$tab = 'materials';

$currentPage = 'uploads';
$pageTitle   = 'My Uploads';
?>
<!DOCTYPE html>
<html lang="en" data-theme="dark">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>My Uploads — CampusP2P</title>
<link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700;800&family=Playfair+Display:wght@700;800;900&family=JetBrains+Mono:wght@400;500&display=swap" rel="stylesheet">
<link rel="stylesheet" href="/campusp2p/assets/css/style.css">
<link rel="stylesheet" href="/campusp2p/assets/css/dashboard.css">
<style>
.upload-row { display:flex; align-items:center; gap:14px; padding:16px; background:var(--bg-card); border:1px solid var(--border-subtle); border-radius:var(--radius); margin-bottom:10px; transition:.2s; }
.upload-row:hover { border-color:var(--border); }
.upload-icon { width:44px; height:44px; border-radius:11px; display:flex; align-items:center; justify-content:center; font-size:20px; flex-shrink:0; }
.upload-info { flex:1; min-width:0; }
.upload-title { font-size:14px; font-weight:700; margin-bottom:3px; white-space:nowrap; overflow:hidden; text-overflow:ellipsis; }
.upload-meta  { font-size:12px; color:var(--text-muted); display:flex; gap:10px; flex-wrap:wrap; }
.upload-actions { display:flex; gap:8px; flex-shrink:0; }
.btn-danger { background:rgba(239,68,68,.12); color:#fca5a5; border:1px solid rgba(239,68,68,.25); border-radius:8px; padding:6px 12px; font-size:12px; cursor:pointer; font-family:var(--font-display); transition:.2s; }
.btn-danger:hover { background:rgba(239,68,68,.2); }
.summary-cards { display:grid; grid-template-columns:repeat(3,1fr); gap:14px; margin-bottom:24px; }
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
      <div class="page-header" style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:12px;">
        <div>
          <h1 class="page-title">📤 My Uploads</h1>
          <p class="page-sub">All your contributed content</p>
        </div>
        <div style="display:flex;gap:8px;">
          <a href="/campusp2p/materials/upload.php" class="btn-primary">+ Material</a>
        </div>
      </div>

      <!-- Summary -->
      <?php
      $approved_m = count(array_filter($materials, fn($m)=>$m['status']==='approved'));
      $pending_m  = count(array_filter($materials, fn($m)=>$m['status']==='pending'));
      $total_dl   = array_sum(array_column($materials,'download_count'));
      ?>
      <div class="summary-cards">
        <div class="metric-card">
          <div class="metric-icon mi-green">✅</div>
          <div class="metric-num"><?= $approved_m ?></div>
          <div class="metric-label">Approved</div>
        </div>
        <div class="metric-card">
          <div class="metric-icon mi-orange">⏳</div>
          <div class="metric-num"><?= $pending_m ?></div>
          <div class="metric-label">Pending Review</div>
        </div>
        <div class="metric-card">
          <div class="metric-icon mi-blue">⬇</div>
          <div class="metric-num"><?= $total_dl ?></div>
          <div class="metric-label">Total Downloads</div>
        </div>
      </div>

      <!-- Materials tab -->
      
      <?php if(empty($materials)): ?>
      <div class="empty-state" style="background:var(--bg-card);border:1px solid var(--border-subtle);border-radius:var(--radius-lg);padding:60px 20px;">
        <div class="empty-icon">📭</div><div class="empty-title">No materials uploaded yet</div>
        <div style="margin-top:16px;"><a href="/campusp2p/materials/upload.php" class="btn-primary">Upload First Material</a></div>
      </div>
      <?php else: ?>
      <?php foreach($materials as $m):
        $ext = strtolower(pathinfo($m['file_path']??'',PATHINFO_EXTENSION));
        $icons = ['pdf'=>'📄','doc'=>'📝','docx'=>'📝','ppt'=>'📊','pptx'=>'📊','zip'=>'🗜️'];
        $icon = $icons[$ext] ?? '📎';
      ?>
      <div class="upload-row">
        <div class="upload-icon" style="background:var(--accent-bg);"><?= $icon ?></div>
        <div class="upload-info">
          <div class="upload-title"><?= sanitize($m['title']) ?></div>
          <div class="upload-meta">
            <?php if($m['subject']): ?><span>📖 <?= sanitize($m['subject']) ?></span><?php endif; ?>
            <span>⬇ <?= $m['download_count'] ?> downloads</span>
            <span>📅 <?= timeAgo($m['created_at']) ?></span>
          </div>
        </div>
        <span class="status status-<?= $m['status'] ?>"><?= ucfirst($m['status']) ?></span>
        <div class="upload-actions">
          <form method="POST" onsubmit="return confirm('Delete this material?')">
            <input type="hidden" name="delete_material" value="<?= $m['id'] ?>">
            <button type="submit" class="btn-danger">🗑</button>
          </form>
        </div>
      </div>
      <?php endforeach; ?>
      <?php endif; ?>

    </main>
  </div>
</div>
<script src="/campusp2p/assets/js/app.js"></script>
</body>
</html>

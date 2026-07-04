<?php
session_start();
require_once __DIR__ . '/../config/config.php';
requireLogin();
requireRole('faculty');

$db   = getDB();
$user = currentUser();

// Handle approve/reject actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $type   = $_POST['type'] ?? '';
    $id     = (int)($_POST['id'] ?? 0);
    $action = $_POST['action'] ?? '';

    if (in_array($action,['approved','rejected']) && $id) {
        if ($type === 'material') {
            $db->prepare("UPDATE materials SET status=?, approved_by=?, approved_at=NOW() WHERE id=?")->execute([$action, $user['id'], $id]);
            if ($action === 'approved') {
                // Get material owner and award points
                $stmt = $db->prepare("SELECT user_id FROM materials WHERE id=?"); $stmt->execute([$id]);
                $ownerId = $stmt->fetchColumn();
                if ($ownerId) {
                    $db->prepare("UPDATE users SET points=points+? WHERE id=?")->execute([POINTS_UPLOAD_MATERIAL, $ownerId]);
                    $db->prepare("INSERT INTO points_log (user_id, points, reason, reference_type, reference_id) VALUES (?,?,?,?,?)")->execute([$ownerId, POINTS_UPLOAD_MATERIAL, 'Material approved by faculty', 'material', $id]);
                    $db->prepare("INSERT INTO notifications (user_id, message, type, link) VALUES (?,?,?,?)")->execute([$ownerId, "Your material was approved! +".POINTS_UPLOAD_MATERIAL." points earned.", 'success', '/campusp2p/uploads.php']);
                }
            }
        }
        redirect('/campusp2p/faculty/approvals.php', ($action==='approved'?'✅':'❌').' '.ucfirst($type).' '.($action==='approved'?'approved':'rejected').'.', $action==='approved'?'success':'info');
    }
}

$tab = $_GET['tab'] ?? 'materials';

// Pending materials
$stmt = $db->query("SELECT m.*, u.name as uploader, u.email as uploader_email, u.department as uploader_dept FROM materials m JOIN users u ON m.user_id=u.id WHERE m.status='pending' ORDER BY m.created_at ASC");
$pendingMaterials = $stmt->fetchAll();

$currentPage = 'approvals';
$pageTitle   = 'Approvals';
?>
<!DOCTYPE html>
<html lang="en" data-theme="dark">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Approvals — CampusP2P</title>
<link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700;800&family=Playfair+Display:wght@700;800;900&family=JetBrains+Mono:wght@400;500&display=swap" rel="stylesheet">
<link rel="stylesheet" href="/campusp2p/assets/css/style.css">
<link rel="stylesheet" href="/campusp2p/assets/css/dashboard.css">
<style>
.approval-card { background:var(--bg-card); border:1px solid var(--border-subtle); border-radius:var(--radius-lg); margin-bottom:14px; overflow:hidden; transition:.2s; }
.approval-card:hover { border-color:var(--border); }
.approval-header { padding:18px 20px; display:flex; align-items:flex-start; gap:14px; }
.approval-info { flex:1; min-width:0; }
.approval-title { font-size:15px; font-weight:700; margin-bottom:4px; }
.approval-meta { font-size:12px; color:var(--text-muted); display:flex; flex-wrap:wrap; gap:10px; margin-bottom:8px; }
.approval-desc { font-size:13px; color:var(--text-secondary); line-height:1.6; }
.approval-actions { display:flex; align-items:center; gap:10px; padding:12px 20px; border-top:1px solid rgba(255,255,255,.04); background:rgba(255,255,255,.01); }
.btn-approve { background:var(--accent-bg); color:var(--green); border:1px solid var(--accent-bg); padding:8px 18px; border-radius:9px; font-family:var(--font-display); font-size:13px; font-weight:600; cursor:pointer; transition:.2s; }
.btn-approve:hover { background:var(--accent-bg); }
.btn-reject { background:rgba(239,68,68,.1); color:#fca5a5; border:1px solid rgba(239,68,68,.2); padding:8px 18px; border-radius:9px; font-family:var(--font-display); font-size:13px; font-weight:600; cursor:pointer; transition:.2s; }
.btn-reject:hover { background:rgba(239,68,68,.18); }
.file-ext { display:inline-flex; align-items:center; gap:5px; font-size:11px; font-weight:700; text-transform:uppercase; padding:3px 9px; border-radius:99px; }
.count-pill { display:inline-flex; align-items:center; justify-content:center; background:var(--accent); color:#fff; font-size:11px; font-weight:700; width:20px; height:20px; border-radius:99px; }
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
        <h1 class="page-title">✅ Approvals Queue</h1>
        <p class="page-sub"><?= count($pendingMaterials) ?> item<?= count($pendingMaterials)!=1?'s':'' ?> waiting for review</p>
      </div>

      <?php if(count($pendingMaterials) === 0): ?>
      <div class="empty-state" style="background:var(--bg-card);border:1px solid var(--border-subtle);border-radius:var(--radius-xl);padding:80px 20px;">
        <div class="empty-icon">🎉</div>
        <div class="empty-title">All caught up!</div>
        <div class="empty-desc">No materials waiting for approval.</div>
      </div>
      <?php else: ?>

      <?php if(empty($pendingMaterials)): ?>
      <div class="empty-state" style="background:var(--bg-card);border:1px solid var(--border-subtle);border-radius:var(--radius-lg);padding:50px 20px;"><div class="empty-icon">✅</div><div class="empty-title">No pending materials</div></div>
      <?php else: ?>
      <?php foreach($pendingMaterials as $m):
        $ext = strtolower(pathinfo($m['file_path']??'', PATHINFO_EXTENSION));
        $fmtSize = $m['file_size'] ? ($m['file_size']>1048576 ? round($m['file_size']/1048576,1).'MB' : round($m['file_size']/1024).'KB') : '—';
      ?>
      <div class="approval-card">
        <div class="approval-header">
          <div style="width:44px;height:44px;border-radius:12px;background:var(--accent-bg);display:flex;align-items:center;justify-content:center;font-size:22px;flex-shrink:0;">📄</div>
          <div class="approval-info">
            <div class="approval-title"><?= sanitize($m['title']) ?></div>
            <div class="approval-meta">
              <span>👤 <?= sanitize($m['uploader']) ?></span>
              <?php if($m['subject']): ?><span>📖 <?= sanitize($m['subject']) ?></span><?php endif; ?>
              <?php if($m['department']): ?><span>🏛 <?= sanitize($m['department']) ?></span><?php endif; ?>
              <?php if($m['year']): ?><span>📅 Year <?= $m['year'] ?></span><?php endif; ?>
              <span>📦 <?= $fmtSize ?></span>
              <span>🕐 <?= timeAgo($m['created_at']) ?></span>
            </div>
            <?php if($m['description']): ?>
            <div class="approval-desc"><?= sanitize(substr($m['description'],0,200)) ?><?= strlen($m['description'])>200?'…':'' ?></div>
            <?php endif; ?>
          </div>
          <?php if($ext): ?>
          <span class="file-ext" style="background:var(--accent-bg);color:#93c5fd;"><?= strtoupper($ext) ?></span>
          <?php endif; ?>
        </div>
        <div class="approval-actions">
          <form method="POST" style="display:flex;gap:8px;">
            <input type="hidden" name="type" value="material">
            <input type="hidden" name="id" value="<?= $m['id'] ?>">
            <button type="submit" name="action" value="approved" class="btn-approve">✅ Approve (+<?= POINTS_UPLOAD_MATERIAL ?>pts)</button>
            <button type="submit" name="action" value="rejected" class="btn-reject" onclick="return confirm('Reject this material?')">❌ Reject</button>
          </form>
          <?php if($m['file_path']): ?>
          <a href="/campusp2p/uploads/<?= sanitize($m['file_path']) ?>" target="_blank" class="btn-ghost btn-sm" style="margin-left:auto;">👁 Preview</a>
          <?php endif; ?>
        </div>
      </div>
      <?php endforeach; ?>
      <?php endif; ?>

      <?php endif; ?>
    </main>
  </div>
</div>
<script src="/campusp2p/assets/js/app.js"></script>
</body>
</html>

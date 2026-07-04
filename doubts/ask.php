<?php
session_start();
require_once __DIR__ . '/../config/config.php';
requireLogin();
requireRole('junior','senior');

$db   = getDB();
$user = currentUser();
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title       = trim($_POST['title'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $subject     = trim($_POST['subject'] ?? '');
    if (!$title || !$description) { $error = 'Title and description are required.'; }
    else {
        $stmt = $db->prepare("INSERT INTO doubts (user_id, title, description, subject, status) VALUES (?,?,?,?,'open')");
        $stmt->execute([$user['id'], $title, $description, $subject]);
        redirect('/campusp2p/doubts/my.php', '❓ Doubt posted! Seniors will answer soon.', 'success');
    }
}

// Recent doubts by this user
$stmt = $db->prepare("SELECT d.*, (SELECT COUNT(*) FROM doubt_answers WHERE doubt_id=d.id) as answers FROM doubts d WHERE d.user_id=? ORDER BY d.created_at DESC LIMIT 5");
$stmt->execute([$user['id']]);
$myDoubts = $stmt->fetchAll();

$currentPage = 'ask';
$pageTitle   = 'Ask a Doubt';
?>
<!DOCTYPE html>
<html lang="en" data-theme="dark">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Ask a Doubt — CampusP2P</title>
<link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700;800&family=Playfair+Display:wght@700;800;900&family=JetBrains+Mono:wght@400;500&display=swap" rel="stylesheet">
<link rel="stylesheet" href="/campusp2p/assets/css/style.css">
<link rel="stylesheet" href="/campusp2p/assets/css/dashboard.css">
<style>
.ask-layout { display:grid; grid-template-columns:1fr 300px; gap:24px; }
.form-card { background:var(--bg-card); border:1px solid var(--border-subtle); border-radius:var(--radius-lg); padding:28px; }
@media(max-width:860px){ .ask-layout{grid-template-columns:1fr;} }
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
        <h1 class="page-title">❓ Ask a Doubt</h1>
        <p class="page-sub">Post your question — seniors will answer, faculty can escalate</p>
      </div>
      <?php if($error): ?><div class="alert alert-error"><?= sanitize($error) ?></div><?php endif; ?>
      <div class="ask-layout">
        <div class="form-card">
          <form method="POST">
            <div class="form-group">
              <label class="form-label">Question Title *</label>
              <input class="form-input" type="text" name="title" placeholder="e.g. How does dynamic programming work?" value="<?= isset($_POST['title'])?sanitize($_POST['title']):'' ?>" required>
            </div>
            <div class="form-group">
              <label class="form-label">Subject</label>
              <input class="form-input" type="text" name="subject" placeholder="e.g. Algorithms, DBMS, Networks…" value="<?= isset($_POST['subject'])?sanitize($_POST['subject']):'' ?>">
            </div>
            <div class="form-group">
              <label class="form-label">Describe your doubt *</label>
              <textarea class="form-input" name="description" rows="6" placeholder="Explain your doubt in detail. Include what you've tried, error messages, or specific concepts you're stuck on." style="resize:vertical;" required><?= isset($_POST['description'])?sanitize($_POST['description']):'' ?></textarea>
            </div>
            <button type="submit" class="btn-primary" style="width:100%;justify-content:center;padding:13px;">📤 Post Doubt</button>
          </form>
        </div>

        <div>
          <div class="form-card">
            <div style="font-size:13px;font-weight:700;text-transform:uppercase;letter-spacing:.06em;color:var(--text-muted);margin-bottom:14px;">💡 Tips for better answers</div>
            <ul style="list-style:none;display:flex;flex-direction:column;gap:10px;">
              <li style="font-size:13px;color:var(--text-secondary);display:flex;gap:8px;"><span>🔍</span><span>Be specific — vague questions get vague answers</span></li>
              <li style="font-size:13px;color:var(--text-secondary);display:flex;gap:8px;"><span>📝</span><span>Mention what you've already tried</span></li>
              <li style="font-size:13px;color:var(--text-secondary);display:flex;gap:8px;"><span>📖</span><span>Include the subject for quicker matching</span></li>
              <li style="font-size:13px;color:var(--text-secondary);display:flex;gap:8px;"><span>⚡</span><span>Unanswered doubts escalate to faculty</span></li>
            </ul>
          </div>

          <?php if($myDoubts): ?>
          <div class="form-card" style="margin-top:16px;">
            <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:14px;">
              <div style="font-size:13px;font-weight:700;text-transform:uppercase;letter-spacing:.06em;color:var(--text-muted);">My Recent Doubts</div>
              <a href="/campusp2p/doubts/my.php" style="font-size:12px;color:var(--text-primary);text-decoration:none;">View all →</a>
            </div>
            <?php foreach($myDoubts as $d): ?>
            <div style="padding:10px 0;border-bottom:1px solid rgba(255,255,255,.04);">
              <div style="font-size:13px;font-weight:600;margin-bottom:3px;"><?= sanitize(substr($d['title'],0,50)) ?><?= strlen($d['title'])>50?'…':'' ?></div>
              <div style="display:flex;gap:8px;align-items:center;">
                <span class="status status-<?= $d['status'] ?>"><?= ucfirst($d['status']) ?></span>
                <span style="font-size:11px;color:var(--text-muted);"><?= $d['answers'] ?> answer<?= $d['answers']!=1?'s':'' ?></span>
              </div>
            </div>
            <?php endforeach; ?>
          </div>
          <?php endif; ?>
        </div>
      </div>
    </main>
  </div>
</div>
<script src="/campusp2p/assets/js/app.js"></script>
</body>
</html>

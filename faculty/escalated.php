<?php
session_start();
require_once __DIR__ . '/../config/config.php';
requireLogin();
requireRole('faculty');

$db = getDB();
$user = currentUser();

// Handle resolve escalated doubt action
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $doubtId = (int)($_POST['doubt_id'] ?? 0);
    $resolution = trim($_POST['resolution'] ?? '');
    $action = $_POST['action'] ?? '';

    if ($doubtId && $action === 'resolve' && $resolution) {
        // Insert faculty answer/resolution
        $stmt = $db->prepare("INSERT INTO doubt_answers (doubt_id, user_id, answer) VALUES (?,?,?)");
        $stmt->execute([$doubtId, $user['id'], $resolution]);

        // Update doubt status to resolved
        $db->prepare("UPDATE doubts SET status='resolved', escalated_to=?, updated_at=NOW() WHERE id=?")->execute([$user['id'], $doubtId]);

        // Notify the student
        $doubt = $db->prepare("SELECT user_id FROM doubts WHERE id=?")->execute([$doubtId]);
        $studentId = $doubt->fetchColumn();
        if ($studentId) {
            $db->prepare("INSERT INTO notifications (user_id, message, type, link) VALUES (?,?,?,?)")
              ->execute([$studentId, "Your escalated doubt has been resolved by faculty!", 'success', '/campusp2p/doubts/my.php']);
        }

        redirect('/campusp2p/faculty/escalated.php', '✅ Doubt resolved successfully!', 'success');
    }
}

// Fetch escalated doubts
$stmt = $db->query(
    "SELECT d.*, u.name as asker, u.email as asker_email, u.department as asker_dept, u.year as asker_year,
            (SELECT COUNT(*) FROM doubt_answers WHERE doubt_id=d.id) as answer_count
     FROM doubts d
     JOIN users u ON d.user_id=u.id
     WHERE d.status='escalated' OR d.status='resolved'
     ORDER BY d.status ASC, d.updated_at DESC"
);
$doubts = $stmt->fetchAll();

$currentPage = 'escalated';
$pageTitle = 'Escalated Doubts';
?>
<!DOCTYPE html>
<html lang="en" data-theme="dark">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Escalated Doubts — CampusP2P</title>
<link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700;800&family=Playfair+Display:wght@700;800;900&family=JetBrains+Mono:wght@400;500&display=swap" rel="stylesheet">
<link rel="stylesheet" href="/campusp2p/assets/css/style.css">
<link rel="stylesheet" href="/campusp2p/assets/css/dashboard.css">
<style>
.filter-tabs { display:flex; gap:8px; flex-wrap:wrap; margin-bottom:20px; }
.filter-tab { padding:8px 18px; border-radius:99px; font-size:13px; font-weight:600;
  text-decoration:none; border:1px solid var(--border-subtle); color:var(--text-secondary); transition:.2s; display:flex; align-items:center; gap:6px; }
.filter-tab:hover { border-color:var(--border-glow); color:var(--text-primary); }
.filter-tab.active { background:var(--accent); border-color:var(--accent); color:#fff; }
.doubt-card { background:var(--bg-card); border:1px solid var(--border-subtle); border-radius:var(--radius-lg); padding:20px; margin-bottom:14px; }
.doubt-card.resolved { border-color:rgba(34,197,94,.3); background:rgba(34,197,94,.05); }
.doubt-header { display:flex; align-items:flex-start; gap:14px; margin-bottom:14px; }
.doubt-avatar { width:44px; height:44px; border-radius:10px; background:linear-gradient(135deg,#7c3aed,#db2777); display:flex; align-items:center; justify-content:center; font-weight:700; color:#fff; font-size:16px; flex-shrink:0; }
.doubt-info { flex:1; }
.doubt-title { font-size:15px; font-weight:700; margin-bottom:4px; }
.doubt-meta { font-size:12px; color:var(--text-muted); display:flex; gap:12px; flex-wrap:wrap; }
.doubt-meta-item { display:flex; gap:4px; align-items:center; }
.doubt-status { display:inline-flex; align-items:center; gap:4px; font-size:11px; font-weight:700; padding:4px 10px; border-radius:6px; }
.doubt-status.escalated { background:rgba(255,107,107,.1); color:#ffb3b3; }
.doubt-status.resolved { background:rgba(34,197,94,.1); color:#86efac; }
.doubt-desc { font-size:14px; color:var(--text-secondary); line-height:1.7; margin:14px 0; }
.doubt-answers { margin-top:16px; padding-top:14px; border-top:1px solid rgba(255,255,255,.04); }
.answer-item { background:var(--bg-elevated); border-radius:10px; padding:12px; margin-bottom:10px; }
.answer-header { font-size:12px; color:var(--text-muted); margin-bottom:6px; display:flex; justify-content:space-between; }
.answer-text { font-size:13px; color:var(--text-secondary); line-height:1.6; }
.resolve-form { background:var(--bg-elevated); border:1px solid var(--border-subtle); border-radius:12px; padding:16px; margin-top:16px; }
.resolve-form textarea { width:100%; background:var(--bg-card); border:1px solid var(--border-subtle); color:var(--text-primary); padding:12px; border-radius:8px; font-family:var(--font-display); font-size:13px; resize:vertical; min-height:100px; outline:none; transition:.2s; margin-bottom:12px; }
.resolve-form textarea:focus { border-color:var(--accent); }
.btn-resolve { background:var(--accent-bg); color:var(--green); border:1px solid var(--accent-bg); padding:10px 18px; border-radius:8px; font-family:var(--font-display); font-size:13px; font-weight:600; cursor:pointer; transition:.2s; }
.btn-resolve:hover { background:var(--accent-bg); opacity:.9; }
.status-pill { display:inline-flex; align-items:center; gap:4px; font-size:11px; font-weight:700; padding:4px 10px; border-radius:6px; }
.status-pill.escalated { background:rgba(255,107,107,.1); color:#ffb3b3; }
.status-pill.resolved { background:rgba(34,197,94,.1); color:#86efac; }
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
        <h1 class="page-title">⚡ Escalated Doubts</h1>
        <p class="page-sub">Review and resolve doubts escalated from students</p>
      </div>

      <?php if(empty($doubts)): ?>
      <div class="empty-state" style="background:var(--bg-card);border:1px solid var(--border-subtle);border-radius:var(--radius-xl);padding:80px 20px;">
        <div class="empty-icon">✨</div>
        <div class="empty-title">No escalated doubts</div>
        <div class="empty-desc">All escalated doubts have been resolved or there are none pending.</div>
      </div>
      <?php else: ?>
      <div style="display:flex; flex-direction:column; gap:14px;">
        <?php foreach($doubts as $d):
          $answers = $db->prepare("SELECT da.*, u.name as answerer, u.role FROM doubt_answers da JOIN users u ON da.user_id=u.id WHERE da.doubt_id=? ORDER BY da.created_at DESC");
          $answers->execute([$d['id']]);
          $allAnswers = $answers->fetchAll();
        ?>
        <div class="doubt-card <?= $d['status'] === 'resolved' ? 'resolved' : '' ?>">
          <div class="doubt-header">
            <div class="doubt-avatar"><?= strtoupper(substr($d['asker'], 0, 1)) ?></div>
            <div class="doubt-info" style="flex:1;">
              <div style="display:flex; justify-content:space-between; align-items:flex-start; gap:12px; flex-wrap:wrap;">
                <div>
                  <div class="doubt-title"><?= sanitize($d['title']) ?></div>
                  <div class="doubt-meta">
                    <div class="doubt-meta-item">👤 <?= sanitize($d['asker']) ?></div>
                    <div class="doubt-meta-item">📧 <?= sanitize($d['asker_email']) ?></div>
                    <div class="doubt-meta-item">🏢 <?= sanitize($d['asker_dept'] ?? 'N/A') ?></div>
                    <div class="doubt-meta-item">📅 Year <?= $d['asker_year'] ?? 'N/A' ?></div>
                  </div>
                </div>
                <span class="status-pill <?= $d['status'] ?>"><?= $d['status'] === 'escalated' ? '⚡ Escalated' : '✅ Resolved' ?></span>
              </div>
              <div class="doubt-desc"><?= sanitize($d['description']) ?></div>
              <?php if($d['subject']): ?><span class="tag" style="margin-top:8px;">📚 <?= sanitize($d['subject']) ?></span><?php endif; ?>
            </div>
          </div>

          <!-- Previous Answers -->
          <?php if(!empty($allAnswers)): ?>
          <div class="doubt-answers">
            <div style="font-size:12px; color:var(--text-muted); margin-bottom:10px; font-weight:700;">📝 Previous Answers (<?= count($allAnswers) ?>)</div>
            <?php foreach($allAnswers as $ans): ?>
            <div class="answer-item">
              <div class="answer-header">
                <div>
                  <strong><?= sanitize($ans['answerer']) ?></strong>
                  <span style="color:var(--text-muted);">• <?= $ans['role'] === 'faculty' ? '👨‍🏫 Faculty' : '👨‍🎓 Senior' ?></span>
                </div>
                <div style="color:var(--text-muted);"><?php 
                $created = strtotime($ans['created_at']);
                $now = time();
                $diff = $now - $created;
                if ($diff < 60) echo "just now";
                elseif ($diff < 3600) echo floor($diff/60) . " min ago";
                elseif ($diff < 86400) echo floor($diff/3600) . " hour" . (floor($diff/3600) > 1 ? "s" : "") . " ago";
                else echo floor($diff/86400) . " day" . (floor($diff/86400) > 1 ? "s" : "") . " ago";
              ?></div>
              </div>
              <div class="answer-text"><?= sanitize($ans['answer']) ?></div>
            </div>
            <?php endforeach; ?>
          </div>
          <?php endif; ?>

          <!-- Resolve Form (only if not yet resolved) -->
          <?php if($d['status'] === 'escalated'): ?>
          <form method="POST" class="resolve-form">
            <input type="hidden" name="doubt_id" value="<?= $d['id'] ?>">
            <input type="hidden" name="action" value="resolve">
            <div style="font-weight:700; margin-bottom:10px; font-size:13px;">📝 Provide Faculty Resolution</div>
            <textarea name="resolution" placeholder="Provide a detailed resolution to help the student understand..." required></textarea>
            <button type="submit" class="btn-resolve">✅ Resolve This Doubt</button>
          </form>
          <?php endif; ?>
        </div>
        <?php endforeach; ?>
      </div>
      <?php endif; ?>
    </main>
  </div>
</div>

<script>
function timeAgo(timestamp) {
  const date = new Date(timestamp);
  const now = new Date();
  const seconds = Math.floor((now - date) / 1000);
  const intervals = {
    year: 31536000, month: 2592000, week: 604800, day: 86400, hour: 3600, minute: 60
  };
  for (const [key, val] of Object.entries(intervals)) {
    const interval = Math.floor(seconds / val);
    if (interval >= 1) return interval + ' ' + key + (interval > 1 ? 's' : '') + ' ago';
  }
  return 'just now';
}
</script>
</body>
</html>

<?php
session_start();
require_once __DIR__ . '/../config/config.php';
requireLogin();
requireRole('junior');

$db   = getDB();
$user = currentUser();

// Accept answer
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['accept_answer'])) {
    $answerId = (int)$_POST['accept_answer'];
    $doubtId  = (int)$_POST['doubt_id'];
    // Verify this doubt belongs to user
    $stmt = $db->prepare("SELECT id FROM doubts WHERE id=? AND user_id=?"); $stmt->execute([$doubtId, $user['id']]);
    if ($stmt->fetch()) {
        $db->prepare("UPDATE doubt_answers SET is_accepted=0 WHERE doubt_id=?")->execute([$doubtId]);
        $db->prepare("UPDATE doubt_answers SET is_accepted=1 WHERE id=? AND doubt_id=?")->execute([$answerId, $doubtId]);
        $db->prepare("UPDATE doubts SET status='resolved' WHERE id=?")->execute([$doubtId]);
        // Award points to answerer
        $stmt = $db->prepare("SELECT user_id FROM doubt_answers WHERE id=?"); $stmt->execute([$answerId]);
        $answererId = $stmt->fetchColumn();
        if ($answererId) {
            $db->prepare("UPDATE users SET points=points+? WHERE id=?")->execute([POINTS_ANSWER_ACCEPTED, $answererId]);
            $db->prepare("INSERT INTO points_log (user_id, points, reason, reference_type, reference_id) VALUES (?,?,?,?,?)")->execute([$answererId, POINTS_ANSWER_ACCEPTED, 'Answer accepted', 'answer', $answerId]);
        }
        redirect('/campusp2p/doubts/my.php', '✅ Answer accepted! Doubt resolved.', 'success');
    }
}

$filter = $_GET['filter'] ?? 'all';
$where  = ["d.user_id = ?"];
$params = [$user['id']];
if ($filter !== 'all') { $where[] = "d.status=?"; $params[] = $filter; }

$stmt = $db->prepare("SELECT d.*, (SELECT COUNT(*) FROM doubt_answers WHERE doubt_id=d.id) as answer_count FROM doubts d WHERE ".implode(' AND ',$where)." ORDER BY d.created_at DESC");
$stmt->execute($params); $doubts = $stmt->fetchAll();

$currentPage = 'ask';
$pageTitle   = 'My Doubts';
?>
<!DOCTYPE html>
<html lang="en" data-theme="dark">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>My Doubts — CampusP2P</title>
<link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700;800&family=Playfair+Display:wght@700;800;900&family=JetBrains+Mono:wght@400;500&display=swap" rel="stylesheet">
<link rel="stylesheet" href="/campusp2p/assets/css/style.css">
<link rel="stylesheet" href="/campusp2p/assets/css/dashboard.css">
<style>
.doubt-card { background:var(--bg-card); border:1px solid var(--border-subtle); border-radius:var(--radius-lg); margin-bottom:14px; overflow:hidden; }
.doubt-header { padding:18px 20px; cursor:pointer; }
.doubt-body { padding:0 20px 20px; border-top:1px solid rgba(255,255,255,.04); }
.answer-block { background:var(--bg-elevated); border-radius:12px; padding:14px; margin-bottom:10px; border:1px solid rgba(255,255,255,.04); }
.answer-block.accepted { border-color:var(--border); background:var(--accent-bg); }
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
      <div class="page-header" style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:12px;">
        <div><h1 class="page-title">❓ My Doubts</h1><p class="page-sub"><?= count($doubts) ?> doubt<?= count($doubts)!=1?'s':'' ?> posted</p></div>
        <a href="/campusp2p/doubts/ask.php" class="btn-primary">+ Ask New Doubt</a>
      </div>

      <!-- Filter -->
      <div style="display:flex;gap:8px;margin-bottom:20px;flex-wrap:wrap;">
        <?php foreach(['all'=>'All','open'=>'🔓 Open','answered'=>'✅ Answered','escalated'=>'⚡ Escalated','resolved'=>'🎉 Resolved'] as $k=>$l): ?>
        <a href="?filter=<?=$k?>" style="padding:7px 16px;border-radius:99px;font-size:13px;font-weight:600;text-decoration:none;border:1px solid <?= $filter===$k?'var(--indigo)':'var(--border-subtle)' ?>;background:<?= $filter===$k?'var(--indigo)':'transparent' ?>;color:<?= $filter===$k?'#fff':'var(--text-secondary)' ?>;transition:.2s;"><?= $l ?></a>
        <?php endforeach; ?>
      </div>

      <?php if(empty($doubts)): ?>
      <div class="empty-state" style="background:var(--bg-card);border:1px solid var(--border-subtle);border-radius:var(--radius-lg);padding:60px 20px;">
        <div class="empty-icon">💬</div><div class="empty-title">No doubts yet</div>
        <div style="margin-top:14px;"><a href="/campusp2p/doubts/ask.php" class="btn-primary">Ask Your First Doubt</a></div>
      </div>
      <?php else: ?>
      <?php foreach($doubts as $d):
        $answers = $db->prepare("SELECT da.*, u.name as answerer, u.role FROM doubt_answers da JOIN users u ON da.user_id=u.id WHERE da.doubt_id=? ORDER BY da.is_accepted DESC, da.created_at ASC");
        $answers->execute([$d['id']]); $answerList = $answers->fetchAll();
      ?>
      <div class="doubt-card">
        <div class="doubt-header" onclick="toggleDoubt(<?= $d['id'] ?>)">
          <div style="display:flex;align-items:flex-start;gap:10px;">
            <div style="flex:1;">
              <div style="display:flex;gap:8px;flex-wrap:wrap;margin-bottom:6px;">
                <span class="status status-<?= $d['status'] ?>"><?= ucfirst($d['status']) ?></span>
                <?php if($d['subject']): ?><span style="font-size:11px;padding:3px 9px;border-radius:99px;background:var(--bg-elevated);color:var(--text-muted);"><?= sanitize($d['subject']) ?></span><?php endif; ?>
                <span style="font-size:12px;color:var(--text-muted);"><?= $d['answer_count'] ?> answer<?= $d['answer_count']!=1?'s':'' ?></span>
              </div>
              <div style="font-size:15px;font-weight:700;"><?= sanitize($d['title']) ?></div>
              <div style="font-size:12px;color:var(--text-muted);margin-top:3px;"><?= timeAgo($d['created_at']) ?></div>
            </div>
            <span style="color:var(--text-muted);font-size:16px;" id="toggle-<?= $d['id'] ?>">▼</span>
          </div>
        </div>
        <div class="doubt-body" id="body-<?= $d['id'] ?>" style="display:none;">
          <div style="font-size:14px;color:var(--text-secondary);line-height:1.7;margin-bottom:16px;"><?= nl2br(sanitize($d['description'])) ?></div>
          <?php if(empty($answerList)): ?>
          <div style="background:var(--accent-bg);border:1px solid var(--accent-bg);border-radius:10px;padding:14px;text-align:center;font-size:13px;color:var(--orange);">
            ⏳ Waiting for answers from seniors…
          </div>
          <?php else: ?>
          <div style="font-size:12px;font-weight:700;text-transform:uppercase;letter-spacing:.06em;color:var(--text-muted);margin-bottom:10px;"><?= count($answerList) ?> Answer<?= count($answerList)!=1?'s':'' ?></div>
          <?php foreach($answerList as $a): ?>
          <div class="answer-block <?= $a['is_accepted']?'accepted':'' ?>">
            <div style="display:flex;align-items:center;gap:8px;margin-bottom:8px;">
              <div class="user-avatar" style="width:28px;height:28px;font-size:12px;"><?= avatarLetter($a['answerer']) ?></div>
              <div style="flex:1;">
                <div style="font-size:13px;font-weight:600;"><?= sanitize($a['answerer']) ?> <span class="badge badge-<?= $a['role'] ?>"><?= ucfirst($a['role']) ?></span></div>
                <div style="font-size:11px;color:var(--text-muted);"><?= timeAgo($a['created_at']) ?></div>
              </div>
              <?php if($a['is_accepted']): ?>
              <span style="color:var(--green);font-size:12px;font-weight:700;">✅ Accepted</span>
              <?php elseif(in_array($d['status'],['answered','open']) && !array_filter($answerList, fn($x)=>$x['is_accepted'])): ?>
              <form method="POST">
                <input type="hidden" name="doubt_id" value="<?= $d['id'] ?>">
                <input type="hidden" name="accept_answer" value="<?= $a['id'] ?>">
                <button type="submit" class="btn-primary btn-sm" onclick="return confirm('Mark this as the best answer?')">✓ Accept</button>
              </form>
              <?php endif; ?>
            </div>
            <div style="font-size:13px;color:var(--text-secondary);line-height:1.7;"><?= nl2br(sanitize($a['answer'])) ?></div>
          </div>
          <?php endforeach; ?>
          <?php endif; ?>
        </div>
      </div>
      <?php endforeach; ?>
      <?php endif; ?>
    </main>
  </div>
</div>
<script src="/campusp2p/assets/js/app.js"></script>
<script>
function toggleDoubt(id) {
  const b = document.getElementById('body-'+id);
  const t = document.getElementById('toggle-'+id);
  const open = b.style.display==='none';
  b.style.display = open?'':'none';
  t.textContent = open?'▲':'▼';
}
</script>
</body>
</html>

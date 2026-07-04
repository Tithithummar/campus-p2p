<?php
session_start();
require_once __DIR__ . '/../config/config.php';
requireLogin();
requireRole('senior','faculty');

$db = getDB();
$user = currentUser();

// Handle answer submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['doubt_id'], $_POST['answer'])) {
    $doubtId = (int)$_POST['doubt_id'];
    $answer  = trim($_POST['answer']);
    if ($answer && $doubtId) {
        // Insert answer
        $stmt = $db->prepare("INSERT INTO doubt_answers (doubt_id, user_id, answer) VALUES (?,?,?)");
        $stmt->execute([$doubtId, $user['id'], $answer]);
        // Update doubt status
        $db->prepare("UPDATE doubts SET status='answered', updated_at=NOW() WHERE id=? AND status='open'")->execute([$doubtId]);
        // Award points
        $db->prepare("UPDATE users SET points = points + ? WHERE id=?")->execute([POINTS_SOLVE_DOUBT, $user['id']]);
        $db->prepare("INSERT INTO points_log (user_id, points, reason, reference_type, reference_id) VALUES (?,?,?,?,?)")->execute([$user['id'], POINTS_SOLVE_DOUBT, 'Answered a doubt', 'doubt', $doubtId]);
        redirect('/campusp2p/doubts/solve.php', '✅ Answer submitted! +'.POINTS_SOLVE_DOUBT.' points earned.', 'success');
    }
}

// Filters
$filter  = $_GET['filter'] ?? 'open';
$subject = trim($_GET['subject'] ?? '');
$search  = trim($_GET['q'] ?? '');

$validFilters = ['open','answered','escalated','all'];
if (!in_array($filter, $validFilters)) $filter = 'open';

$where = []; $params = [];
if ($filter !== 'all') { $where[] = "d.status = ?"; $params[] = $filter; }
if ($subject) { $where[] = "d.subject = ?"; $params[] = $subject; }
if ($search)  { $where[] = "(d.title LIKE ? OR d.description LIKE ?)"; $params[] = "%$search%"; $params[] = "%$search%"; }

$whereStr = $where ? 'WHERE '.implode(' AND ',$where) : '';
$sql = "SELECT d.*, u.name as asker, u.department as asker_dept,
         (SELECT COUNT(*) FROM doubt_answers WHERE doubt_id=d.id) as answer_count
         FROM doubts d JOIN users u ON d.user_id=u.id $whereStr ORDER BY d.created_at DESC";
$stmt = $db->prepare($sql); $stmt->execute($params);
$doubts = $stmt->fetchAll();

$subjects = $db->query("SELECT DISTINCT subject FROM doubts WHERE subject IS NOT NULL AND subject!='' ORDER BY subject")->fetchAll(PDO::FETCH_COLUMN);

// Counts per tab
$counts = [];
foreach(['open','answered','escalated','all'] as $s) {
    $c = $db->prepare($s==='all' ? "SELECT COUNT(*) FROM doubts" : "SELECT COUNT(*) FROM doubts WHERE status=?");
    $s==='all' ? $c->execute() : $c->execute([$s]);
    $counts[$s] = $c->fetchColumn();
}

$currentPage = 'solve';
$pageTitle   = 'Solve Doubts';
?>
<!DOCTYPE html>
<html lang="en" data-theme="dark">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Solve Doubts — CampusP2P</title>
<link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700;800&family=Playfair+Display:wght@700;800;900&family=JetBrains+Mono:wght@400;500&display=swap" rel="stylesheet">
<link rel="stylesheet" href="/campusp2p/assets/css/style.css">
<link rel="stylesheet" href="/campusp2p/assets/css/dashboard.css">
<style>
.filter-tabs { display:flex; gap:8px; flex-wrap:wrap; margin-bottom:20px; }
.filter-tab { padding:8px 18px; border-radius:99px; font-size:13px; font-weight:600;
  text-decoration:none; border:1px solid var(--border-subtle); color:var(--text-secondary); transition:.2s; display:flex; align-items:center; gap:6px; }
.filter-tab:hover { border-color:var(--border-glow); color:var(--text-primary); }
.filter-tab.active { background:var(--accent); border-color:var(--accent); color:#fff; }
.filter-tab .count { background:rgba(255,255,255,.2); padding:1px 7px; border-radius:99px; font-size:11px; }
.doubts-list { display:flex; flex-direction:column; gap:14px; }
.doubt-card { background:var(--bg-card); border:1px solid var(--border-subtle); border-radius:var(--radius-lg); overflow:hidden; transition:border-color .2s; }
.doubt-card:hover { border-color:var(--border); }
.doubt-header { padding:18px 20px; display:flex; align-items:flex-start; gap:14px; cursor:pointer; }
.doubt-body { padding:0 20px 20px; border-top:1px solid rgba(255,255,255,.04); }
.doubt-desc { font-size:14px; color:var(--text-secondary); line-height:1.7; margin-bottom:14px; }
.doubt-body .answers-section { margin-top:14px; }
.answer-item { background:var(--bg-elevated); border-radius:12px; padding:14px; margin-bottom:10px; border:1px solid rgba(255,255,255,.04); }
.answer-item.accepted { border-color:var(--border); background:var(--accent-bg); }
.answer-header { display:flex; align-items:center; gap:8px; margin-bottom:8px; }
.answer-av { width:28px; height:28px; border-radius:8px; background:linear-gradient(135deg,#7c3aed,var(--indigo)); display:flex; align-items:center; justify-content:center; font-size:12px; font-weight:700; color:#fff; }
.answer-text { font-size:13px; color:var(--text-secondary); line-height:1.7; }
.answer-form { margin-top:16px; }
.answer-form textarea { width:100%; background:var(--bg-elevated); border:1px solid var(--border-subtle); color:var(--text-primary); padding:12px; border-radius:10px; font-family:var(--font-display); font-size:14px; resize:vertical; min-height:100px; outline:none; transition:.2s; }
.answer-form textarea:focus { border-color:var(--accent); box-shadow:0 0 0 3px var(--accent-bg); }
.tag { font-size:11px; padding:3px 9px; border-radius:99px; background:var(--bg-elevated); color:var(--text-muted); }
.pts-badge { font-size:11px; padding:3px 9px; border-radius:99px; background:var(--accent-bg); color:var(--green); font-weight:700; }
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

      <div class="page-header" style="display:flex;justify-content:space-between;align-items:flex-start;flex-wrap:wrap;gap:12px;">
        <div>
          <h1 class="page-title">💬 Solve Doubts</h1>
          <p class="page-sub">Help juniors learn and earn +<?= POINTS_SOLVE_DOUBT ?> points per answer</p>
        </div>
        <span class="pts-badge" style="font-size:13px;padding:6px 14px;">+<?= POINTS_SOLVE_DOUBT ?> pts per answer</span>
      </div>

      <!-- Filter tabs -->
      <div class="filter-tabs">
        <?php foreach(['open'=>'🔓 Open','answered'=>'✅ Answered','escalated'=>'⚡ Escalated','all'=>'📋 All'] as $k=>$label): ?>
        <a href="?filter=<?=$k?><?= $subject?"&subject=".urlencode($subject):'' ?><?= $search?"&q=".urlencode($search):'' ?>"
           class="filter-tab <?= $filter===$k?'active':'' ?>">
          <?= $label ?> <span class="count"><?= $counts[$k] ?></span>
        </a>
        <?php endforeach; ?>
      </div>

      <!-- Search + subject -->
      <form style="display:flex;gap:10px;margin-bottom:20px;flex-wrap:wrap;" method="GET">
        <input type="hidden" name="filter" value="<?= $filter ?>">
        <input class="form-input" type="text" name="q" placeholder="🔍 Search doubts…" value="<?= sanitize($search) ?>" style="flex:1;min-width:200px;">
        <select class="form-input" name="subject" style="min-width:160px;">
          <option value="">All Subjects</option>
          <?php foreach($subjects as $s): ?><option value="<?= sanitize($s) ?>" <?= $subject===$s?'selected':'' ?>><?= sanitize($s) ?></option><?php endforeach; ?>
        </select>
        <button type="submit" class="btn-primary">Filter</button>
        <?php if($search||$subject): ?><a href="?filter=<?=$filter?>" class="btn-ghost">Clear</a><?php endif; ?>
      </form>

      <!-- Doubts List -->
      <div class="doubts-list">
        <?php if(empty($doubts)): ?>
        <div class="empty-state" style="background:var(--bg-card);border:1px solid var(--border-subtle);border-radius:var(--radius-lg);padding:60px 20px;">
          <div class="empty-icon">🎉</div>
          <div class="empty-title">No <?= $filter ?> doubts</div>
          <div class="empty-desc"><?= $filter==='open' ? 'All doubts have been answered!' : 'Nothing here yet.' ?></div>
        </div>
        <?php else: ?>
        <?php foreach($doubts as $d):
          $answers = $db->prepare("SELECT da.*, u.name as answerer, u.role FROM doubt_answers da JOIN users u ON da.user_id=u.id WHERE da.doubt_id=? ORDER BY da.is_accepted DESC, da.created_at ASC");
          $answers->execute([$d['id']]);
          $answerList = $answers->fetchAll();
          $alreadyAnswered = array_filter($answerList, fn($a) => $a['user_id'] == $user['id']);
        ?>
        <div class="doubt-card" id="doubt-<?= $d['id'] ?>">
          <div class="doubt-header" onclick="toggleDoubt(<?= $d['id'] ?>)">
            <div style="flex:1;min-width:0;">
              <div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;margin-bottom:8px;">
                <span class="status status-<?= $d['status'] ?>"><?= ucfirst($d['status']) ?></span>
                <?php if($d['subject']): ?><span class="tag"><?= sanitize($d['subject']) ?></span><?php endif; ?>
                <span style="font-size:12px;color:var(--text-muted);"><?= $d['answer_count'] ?> answer<?= $d['answer_count']!=1?'s':'' ?></span>
              </div>
              <div style="font-size:15px;font-weight:700;margin-bottom:4px;"><?= sanitize($d['title']) ?></div>
              <div style="font-size:12px;color:var(--text-muted);">by <?= sanitize($d['asker']) ?> · <?= timeAgo($d['created_at']) ?></div>
            </div>
            <span style="color:var(--text-muted);font-size:18px;flex-shrink:0;" id="toggle-<?= $d['id'] ?>">▼</span>
          </div>

          <div class="doubt-body" id="body-<?= $d['id'] ?>" style="display:none;">
            <div class="doubt-desc"><?= nl2br(sanitize($d['description'])) ?></div>

            <!-- Existing Answers -->
            <?php if($answerList): ?>
            <div class="answers-section">
              <div style="font-size:12px;font-weight:700;text-transform:uppercase;letter-spacing:.06em;color:var(--text-muted);margin-bottom:10px;"><?= count($answerList) ?> Answer<?= count($answerList)!=1?'s':'' ?></div>
              <?php foreach($answerList as $a): ?>
              <div class="answer-item <?= $a['is_accepted']?'accepted':'' ?>">
                <div class="answer-header">
                  <div class="answer-av"><?= avatarLetter($a['answerer']) ?></div>
                  <div>
                    <div style="font-size:13px;font-weight:600;"><?= sanitize($a['answerer']) ?> <span class="badge badge-<?= $a['role'] ?>"><?= ucfirst($a['role']) ?></span></div>
                    <div style="font-size:11px;color:var(--text-muted);"><?= timeAgo($a['created_at']) ?></div>
                  </div>
                  <?php if($a['is_accepted']): ?><span style="margin-left:auto;color:var(--green);font-size:12px;font-weight:700;">✅ Accepted</span><?php endif; ?>
                </div>
                <div class="answer-text"><?= nl2br(sanitize($a['answer'])) ?></div>
              </div>
              <?php endforeach; ?>
            </div>
            <?php endif; ?>

            <!-- Answer form (if not already answered and doubt is open) -->
            <?php if(empty($alreadyAnswered) && in_array($d['status'],['open','escalated'])): ?>
            <div class="answer-form">
              <form method="POST">
                <input type="hidden" name="doubt_id" value="<?= $d['id'] ?>">
                <textarea name="answer" placeholder="Type your answer here… Be clear and detailed!" required></textarea>
                <div style="display:flex;align-items:center;justify-content:space-between;margin-top:10px;flex-wrap:wrap;gap:8px;">
                  <span style="font-size:12px;color:var(--text-muted);">Earn +<?= POINTS_SOLVE_DOUBT ?> points for answering</span>
                  <button type="submit" class="btn-primary">Submit Answer ✈</button>
                </div>
              </form>
            </div>
            <?php elseif(!empty($alreadyAnswered)): ?>
            <div style="background:var(--accent-bg);border:1px solid var(--accent-bg);border-radius:10px;padding:12px;text-align:center;font-size:13px;color:var(--green);margin-top:12px;">✅ You've already answered this doubt</div>
            <?php endif; ?>
          </div>
        </div>
        <?php endforeach; ?>
        <?php endif; ?>
      </div>
    </main>
  </div>
</div>
<script src="/campusp2p/assets/js/app.js"></script>
<script>
function toggleDoubt(id) {
  const body   = document.getElementById('body-'+id);
  const toggle = document.getElementById('toggle-'+id);
  const open   = body.style.display === 'none';
  body.style.display   = open ? '' : 'none';
  toggle.textContent   = open ? '▲' : '▼';
}
</script>
</body>
</html>

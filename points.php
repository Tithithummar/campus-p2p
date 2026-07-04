<?php
session_start();
require_once __DIR__ . '/config/config.php';
requireLogin();

$db   = getDB();
$user = currentUser();

// Points log
$stmt = $db->prepare("SELECT * FROM points_log WHERE user_id=? ORDER BY created_at DESC LIMIT 30");
$stmt->execute([$user['id']]); $logs = $stmt->fetchAll();

// Leaderboard (top 10 seniors)
$stmt = $db->query("SELECT id, name, points, department, (SELECT COUNT(*) FROM materials WHERE user_id=u.id AND status='approved') as materials, (SELECT COUNT(*) FROM doubt_answers WHERE user_id=u.id) as answers FROM users u WHERE role='senior' ORDER BY points DESC LIMIT 10");
$leaderboard = $stmt->fetchAll();

$myRank = null;
foreach($leaderboard as $i=>$u) {
    if ($u['id'] == $user['id']) { $myRank = $i+1; break; }
}
if (!$myRank) {
    // rank for display also forced to bottom when hiding points
    $myRank = '—';
}

// Milestones
$milestones = [
    ['pts'=>25,  'label'=>'Bronze',  'icon'=>'🥉', 'color'=>'#cd7f32'],
    ['pts'=>50,  'label'=>'Silver',  'icon'=>'🥈', 'color'=>'#94a3b8'],
    ['pts'=>75,  'label'=>'Gold',    'icon'=>'🥇', 'color'=>'#f59e0b'],
    ['pts'=>100, 'label'=>'Platinum','icon'=>'💎', 'color'=>'#67e8f9'],
];


// use actual user points for progress tracking
$currentPts = intval($user['points'] ?? 0);
$nextMilestone = null;
foreach($milestones as $m) { if($currentPts < $m['pts']) { $nextMilestone=$m; break; } }

$currentPage = 'points';
$pageTitle   = 'My Points';
?>
<!DOCTYPE html>
<html lang="en" data-theme="dark">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>My Points — CampusP2P</title>
<link href="https://fonts.googleapis.com/css2?family=Outfit:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">
<link rel="stylesheet" href="/campusp2p/assets/css/style.css">
<link rel="stylesheet" href="/campusp2p/assets/css/dashboard.css">
<style>
.points-hero { background:var(--accent-bg); border:1px solid var(--border); border-radius:var(--radius-xl); padding:36px; text-align:center; margin-bottom:24px; position:relative; overflow:hidden; }
.points-hero::before { content:''; position:absolute; inset:0; background:radial-gradient(ellipse at 50% 0%,var(--accent-bg),transparent 70%); pointer-events:none; }
.points-big { font-size:72px; font-weight:900; letter-spacing:-3px; color:var(--text-primary); }
.rank-badge { display:inline-flex; align-items:center; gap:6px; background:var(--accent-bg); border:1px solid var(--border); border-radius:99px; padding:6px 16px; font-size:13px; font-weight:700; color:var(--text-primary); margin-top:8px; }
.milestone-row { display:flex; gap:10px; flex-wrap:wrap; margin-bottom:24px; }
.milestone-item { flex:1; min-width:100px; background:var(--bg-card); border:1px solid var(--border-subtle); border-radius:var(--radius); padding:14px; text-align:center; transition:.2s; }
.milestone-item.achieved { border-color:var(--border-glow); background:var(--accent-bg); }
.milestone-icon { font-size:28px; margin-bottom:6px; }
.milestone-label { font-size:12px; font-weight:700; }
.milestone-pts { font-size:11px; color:var(--text-muted); margin-top:2px; }
.two-col { display:grid; grid-template-columns:1fr 1fr; gap:20px; }
.log-item { display:flex; align-items:center; gap:12px; padding:12px 0; border-bottom:1px solid rgba(255,255,255,.04); }
.log-item:last-child { border-bottom:none; }
.log-pts { font-weight:700; font-size:15px; white-space:nowrap; }
.log-pts.pos { color:var(--green); }
.log-pts.neg { color:var(--red); }
.lb-row { display:flex; align-items:center; gap:12px; padding:12px 0; border-bottom:1px solid rgba(255,255,255,.04); }
.lb-row:last-child { border-bottom:none; }
.lb-rank { width:28px; text-align:center; font-size:14px; font-weight:800; }
.lb-you { background:var(--accent-bg); margin:-12px 0; padding:12px; border-radius:10px; }
.progress-wrap { margin-top:24px; }
.progress-label { display:flex; justify-content:space-between; font-size:13px; margin-bottom:8px; }
.progress-bar { height:12px; background:var(--bg-elevated); border-radius:99px; overflow:hidden; }
.progress-fill { height:100%; background:var(--accent); border-radius:99px; transition:width 1.2s cubic-bezier(.34,1.56,.64,1); }
.earn-card { background:var(--bg-card); border:1px solid var(--border-subtle); border-radius:var(--radius-lg); padding:20px; }
.earn-row { display:flex; justify-content:space-between; align-items:center; padding:10px 0; border-bottom:1px solid rgba(255,255,255,.04); font-size:14px; }
.earn-row:last-child { border-bottom:none; }
@media(max-width:768px){ .two-col{grid-template-columns:1fr;} .points-big{font-size:52px;} }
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

      <!-- Points Hero -->
      <div class="points-hero">
        <div style="font-size:14px;color:var(--text-secondary);margin-bottom:4px;font-weight:600;letter-spacing:.05em;text-transform:uppercase;">Your Total Points</div>
        <div class="points-big" id="pointsCount" style="color:var(--text-primary);background:none;-webkit-text-fill-color:var(--text-primary);"><?= number_format($currentPts) ?></div>
        <div style="display:flex;gap:10px;justify-content:center;flex-wrap:wrap;margin-top:10px;">
          <div class="rank-badge">🏆 Rank #<?= $myRank ?></div>
          <?php
          $tier = null;
          foreach(array_reverse($milestones) as $m) { if($currentPts >= $m['pts']) { $tier=$m; break; } }
          if($tier): ?>
          <div class="rank-badge" style="background:rgba(<?= hexdec(substr($tier['color'],1,2)).','.hexdec(substr($tier['color'],3,2)).','.hexdec(substr($tier['color'],5,2)) ?>,.15);border-color:<?= $tier['color'] ?>;color:<?= $tier['color'] ?>"><?= $tier['icon'] ?> <?= $tier['label'] ?></div>
          <?php endif; ?>
        </div>
        <?php if($nextMilestone): ?>
        <div class="progress-wrap">
          <div class="progress-label">
            <span style="color:var(--text-secondary)"><?= $nextMilestone['icon'] ?> Next: <?= $nextMilestone['label'] ?></span>
            <span style="color:var(--text-primary);font-weight:600"><?= $currentPts ?> / <?= $nextMilestone['pts'] ?> pts</span>
          </div>
          <div class="progress-bar">
            <div class="progress-fill" style="width:<?= min(100,round($currentPts/$nextMilestone['pts']*100)) ?>%"></div>
          </div>
          <div style="font-size:12px;color:var(--text-muted);margin-top:6px;"><?= $nextMilestone['pts']-$currentPts ?> more points to <?= $nextMilestone['label'] ?></div>
        </div>
        <?php endif; ?>
      </div>

      <!-- Milestones -->
      <div style="font-size:12px;font-weight:700;text-transform:uppercase;letter-spacing:.06em;color:var(--text-muted);margin-bottom:12px;">Tiers & Milestones</div>
      <div class="milestone-row">
        <?php foreach($milestones as $m):
          $achieved = $currentPts >= $m['pts'];
        ?>
        <div class="milestone-item <?= $achieved?'achieved':'' ?>">
          <div class="milestone-icon" style="<?= !$achieved?'filter:grayscale(1);opacity:.4':'' ?>"><?= $m['icon'] ?></div>
          <div class="milestone-label" style="color:<?= $achieved?$m['color']:'var(--text-muted)' ?>"><?= $m['label'] ?></div>
          <div class="milestone-pts"><?= number_format($m['pts']) ?> pts</div>
          <?php if($achieved): ?><div style="font-size:10px;color:var(--green);margin-top:3px;font-weight:700;">✓ Achieved</div><?php endif; ?>
        </div>
        <?php endforeach; ?>
      </div>

      <div class="two-col">
        <!-- Points History -->
        <div class="section-card">
          <div class="section-card-header"><h2 class="section-card-title">📋 Points History</h2></div>
          <div class="section-card-body">
            <?php if(empty($logs)): ?>
            <div class="empty-state" style="padding:30px 0"><div class="empty-icon">🎯</div><div class="empty-title">No activity yet</div><div class="empty-desc">Start contributing to earn points!</div></div>
            <?php else: ?>
            <?php foreach($logs as $l): ?>
            <div class="log-item">
              <div style="width:36px;height:36px;border-radius:9px;background:var(--accent-bg);display:flex;align-items:center;justify-content:center;font-size:16px;flex-shrink:0;">🏅</div>
              <div style="flex:1;min-width:0;">
                <div style="font-size:13px;font-weight:600;"><?= sanitize($l['reason']) ?></div>
                <div style="font-size:12px;color:var(--text-muted);"><?= timeAgo($l['created_at']) ?></div>
              </div>
              <div class="log-pts <?= $l['points']>=0?'pos':'neg' ?>"><?= $l['points']>=0?'+':'' ?><?= $l['points'] ?></div>
            </div>
            <?php endforeach; ?>
            <?php endif; ?>
          </div>
        </div>

        <div>
          <!-- Leaderboard -->
          <div class="section-card" style="margin-bottom:20px;">
            <div class="section-card-header"><h2 class="section-card-title">🏆 Senior Leaderboard</h2></div>
            <div class="section-card-body">
              <?php foreach($leaderboard as $i=>$lb):
                $isMe = $lb['id']==$user['id'];
                $medal = ['🥇','🥈','🥉'][$i] ?? ($i+1);
              ?>
              <div class="lb-row <?= $isMe?'lb-you':'' ?>">
                <div class="lb-rank"><?= is_string($medal)?$medal:$medal ?></div>
                <div class="user-avatar" style="width:30px;height:30px;font-size:12px;border-radius:8px;"><?= avatarLetter($lb['name']) ?></div>
                <div style="flex:1;min-width:0;">
                  <div style="font-size:13px;font-weight:<?= $isMe?'800':'600' ?>;"><?= sanitize($lb['name']) ?> <?= $isMe?'(you)':'' ?></div>
                  <div style="font-size:11px;color:var(--text-muted);"><?= $lb['materials'] ?> materials · <?= $lb['answers'] ?> answers</div>
                </div>
                <div style="font-weight:800;font-size:14px;color:<?= $isMe?'var(--text-primary)':'var(--text-primary)' ?>"><?= number_format($lb['points']) ?></div>
              </div>
              <?php endforeach; ?>
            </div>
          </div>

          <!-- How to earn more -->
          <div class="earn-card">
            <div style="font-size:13px;font-weight:700;text-transform:uppercase;letter-spacing:.06em;color:var(--text-muted);margin-bottom:14px;">💡 How to Earn More</div>
            <?php foreach([
              ['Upload a material','✅ Approved','+' . POINTS_UPLOAD_MATERIAL],
              ['Solve a doubt','Answer posted','+' . POINTS_SOLVE_DOUBT],
              ['Answer accepted','By junior','+' . POINTS_ANSWER_ACCEPTED],
              ['Every 10 downloads','Auto','+ 5']
            ] as $e): ?>
            <div class="earn-row">
              <div>
                <div style="font-size:13px;font-weight:600;"><?= $e[0] ?></div>
                <div style="font-size:11px;color:var(--text-muted);"><?= $e[1] ?></div>
              </div>
              <span style="color:var(--green);font-weight:700;font-size:14px;"><?= $e[2] ?> pts</span>
            </div>
            <?php endforeach; ?>
          </div>
        </div>
      </div>
    </main>
  </div>
</div>
<script src="/campusp2p/assets/js/app.js"></script>
</body>
</html>

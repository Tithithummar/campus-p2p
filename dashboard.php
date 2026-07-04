<?php
session_start();
require_once __DIR__ . '/config/config.php';
requireLogin();

$user = currentUser();
$role = $user['role'];
$db = getDB();

// Fetch role-specific data
$data = [];

if ($role === 'junior') {
    $stmt = $db->prepare("SELECT COUNT(*) as cnt FROM materials WHERE status='approved'");
    $stmt->execute(); $data['total_materials'] = $stmt->fetchColumn();

    $stmt = $db->prepare("SELECT COUNT(*) as cnt FROM doubts WHERE user_id=?");
    $stmt->execute([$user['id']]); $data['my_doubts'] = $stmt->fetchColumn();

    $stmt = $db->prepare("SELECT COUNT(*) as cnt FROM doubts WHERE user_id=? AND status='open'");
    $stmt->execute([$user['id']]); $data['pending'] = $stmt->fetchColumn();

    $stmt = $db->prepare("SELECT COUNT(*) as cnt FROM doubts WHERE user_id=? AND status='answered'");
    $stmt->execute([$user['id']]); $data['answered'] = $stmt->fetchColumn();

    $stmt = $db->prepare("SELECT m.*, u.name as uploader FROM materials m JOIN users u ON m.user_id=u.id WHERE m.status='approved' ORDER BY m.created_at DESC LIMIT 5");
    $stmt->execute(); $data['recent_materials'] = $stmt->fetchAll();

    $stmt = $db->prepare("SELECT * FROM doubts WHERE user_id=? ORDER BY created_at DESC LIMIT 5");
    $stmt->execute([$user['id']]); $data['my_doubt_list'] = $stmt->fetchAll();

} elseif ($role === 'senior') {
    // seniors no longer show total points on dashboard
    $stmt = $db->prepare("SELECT COUNT(*) FROM materials WHERE user_id=?");
    $stmt->execute([$user['id']]); $data['materials_uploaded'] = $stmt->fetchColumn();

    $stmt = $db->prepare("SELECT COUNT(*) FROM doubt_answers WHERE user_id=?");
    $stmt->execute([$user['id']]); $data['doubts_solved'] = $stmt->fetchColumn();

} elseif ($role === 'faculty') {
    $dept = $user['department'];
    $stmt = $db->prepare("SELECT COUNT(*) FROM materials WHERE status='approved'");
    $stmt->execute(); $data['total_materials'] = $stmt->fetchColumn();

    $stmt = $db->prepare("SELECT COUNT(*) FROM doubt_answers");
    $stmt->execute(); $data['doubts_solved'] = $stmt->fetchColumn();

    $stmt = $db->prepare("SELECT COUNT(*) FROM users WHERE role='junior' AND is_active=1");
    $stmt->execute(); $data['active_juniors'] = $stmt->fetchColumn();

    $stmt = $db->prepare("SELECT COUNT(*) FROM users WHERE role='senior' AND is_active=1");
    $stmt->execute(); $data['active_seniors'] = $stmt->fetchColumn();

    $stmt = $db->prepare("SELECT COUNT(*) FROM materials WHERE status='pending'");
    $stmt->execute(); $data['pending_approvals'] = $stmt->fetchColumn();
}

$currentPage = 'dashboard';
$pageTitle = 'Dashboard';
?>
<!DOCTYPE html>
<html lang="en" data-theme="dark">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= $pageTitle ?> — CampusP2P</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@300;400;500;600;700;800;900&family=Playfair+Display:ital,wght@0,700;0,800;0,900;1,700&family=JetBrains+Mono:wght@400;500&display=swap" rel="stylesheet">
<link rel="stylesheet" href="/campusp2p/assets/css/style.css">
<link rel="stylesheet" href="/campusp2p/assets/css/dashboard.css">
<script src="/campusp2p/assets/js/theme.js"></script>
</head>
<body>
<div class="app-layout">

  <?php include __DIR__ . '/includes/sidebar.php'; ?>

  <div class="main-area">
    <?php include __DIR__ . '/includes/topbar.php'; ?>

    <main class="page-content">
      <?= flash() ?>

      <?php if ($role === 'junior'): ?>
        <!-- ============================
             JUNIOR DASHBOARD
             ============================ -->
        <div class="page-header">
          <h1 class="page-title">Welcome back, <?= sanitize(explode(' ', $user['name'])[0]) ?> 👋</h1>
          <p class="page-sub">Here's your learning progress and activity today.</p>
        </div>

        <!-- Metrics -->
        <div class="metrics-row" style="grid-template-columns: repeat(4, 1fr);">
          <div class="metric-card">
            <div class="metric-icon mi-blue">📚</div>
            <div class="metric-num"><?= $data['total_materials'] ?></div>
            <div class="metric-label">Approved Materials</div>
          </div>
          <div class="metric-card">
            <div class="metric-icon mi-indigo">❓</div>
            <div class="metric-num"><?= $data['my_doubts'] ?></div>
            <div class="metric-label">My Doubts</div>
          </div>
          <div class="metric-card">
            <div class="metric-icon mi-orange">⏳</div>
            <div class="metric-num"><?= $data['pending'] ?></div>
            <div class="metric-label">Pending</div>
          </div>
          <div class="metric-card">
            <div class="metric-icon mi-green">✅</div>
            <div class="metric-num"><?= $data['answered'] ?></div>
            <div class="metric-label">Answered</div>
          </div>
        </div>

        <!-- Content Grid -->
        <div class="content-grid">
          <!-- Recent Materials -->
          <div class="section-card">
            <div class="section-card-header">
              <h2 class="section-card-title">📚 Recent Materials</h2>
              <a href="/campusp2p/materials.php" class="btn-ghost btn-sm">View All</a>
            </div>
            <div class="section-card-body">
              <?php if (empty($data['recent_materials'])): ?>
              <div class="empty-state">
                <div class="empty-icon">📭</div>
                <div class="empty-title">No materials yet</div>
                <div class="empty-desc">Approved materials will appear here</div>
              </div>
              <?php else: ?>
              <?php foreach($data['recent_materials'] as $m): ?>
              <div class="list-item">
                <div class="list-item-icon mi-blue" style="background:var(--accent-bg);">📄</div>
                <div class="list-item-info">
                  <div class="list-item-title"><?= sanitize($m['title']) ?></div>
                  <div class="list-item-sub">by <?= sanitize($m['uploader']) ?> · <?= sanitize($m['subject'] ?? '—') ?></div>
                </div>
                <div class="list-item-meta"><?= timeAgo($m['created_at']) ?></div>
              </div>
              <?php endforeach; ?>
              <?php endif; ?>
            </div>
          </div>

          <!-- My Doubts -->
          <div class="section-card">
            <div class="section-card-header">
              <h2 class="section-card-title">❓ My Doubts</h2>
              <a href="/campusp2p/doubts/ask.php" class="btn-primary btn-sm">+ Ask</a>
            </div>
            <div class="section-card-body">
              <?php if (empty($data['my_doubt_list'])): ?>
              <div class="empty-state">
                <div class="empty-icon">💬</div>
                <div class="empty-title">No doubts asked yet</div>
                <div class="empty-desc">Ask your first question and get help from seniors</div>
              </div>
              <?php else: ?>
              <?php foreach($data['my_doubt_list'] as $d): ?>
              <div class="list-item">
                <div class="list-item-icon" style="background:var(--accent-bg);color:var(--text-primary);">💬</div>
                <div class="list-item-info">
                  <div class="list-item-title"><?= sanitize($d['title']) ?></div>
                  <div class="list-item-sub"><?= sanitize($d['subject'] ?? '—') ?></div>
                </div>
                <span class="status status-<?= $d['status'] ?>"><?= ucfirst($d['status']) ?></span>
              </div>
              <?php endforeach; ?>
              <?php endif; ?>
            </div>
          </div>
        </div>

      <?php elseif ($role === 'senior'): ?>
        <!-- ============================
             SENIOR DASHBOARD
             ============================ -->
        <div class="page-header">
          <h1 class="page-title">Senior Hub — <?= sanitize(explode(' ', $user['name'])[0]) ?> 🚀</h1>
          <p class="page-sub">Your contributions make a difference. Keep earning!</p>
        </div>

        <!-- Metrics -->
        <div class="metrics-row" style="grid-template-columns: repeat(2, 1fr);">
          <div class="metric-card">
            <div class="metric-icon mi-blue">📤</div>
            <div class="metric-num"><?= $data['materials_uploaded'] ?></div>
            <div class="metric-label">Materials Uploaded</div>
          </div>
          <div class="metric-card">
            <div class="metric-icon mi-green">💬</div>
            <div class="metric-num"><?= $data['doubts_solved'] ?></div>
            <div class="metric-label">Doubts Solved</div>
          </div>
        </div>

        <!-- Quick Actions -->
        <div class="section-card" style="margin-bottom:20px;">
          <div class="section-card-header">
            <h2 class="section-card-title">⚡ Quick Actions</h2>
          </div>
          <div class="section-card-body">
            <div class="quick-actions">
              <a href="/campusp2p/materials/upload.php" class="quick-action">
                <span class="quick-action-icon">📤</span>
                <span class="quick-action-label">Upload Material</span>
              </a>
              <a href="/campusp2p/doubts/solve.php" class="quick-action">
                <span class="quick-action-icon">💬</span>
                <span class="quick-action-label">Solve Doubts</span>
              </a>
              <a href="/campusp2p/uploads.php" class="quick-action">
                <span class="quick-action-icon">📋</span>
                <span class="quick-action-label">My Uploads</span>
              </a>
              <a href="/campusp2p/points.php" class="quick-action">
                <span class="quick-action-icon">🏆</span>
                <span class="quick-action-label">My Points</span>
              </a>
              <a href="/campusp2p/certificates.php" class="quick-action">
                <span class="quick-action-icon">🎓</span>
                <span class="quick-action-label">Certificates</span>
              </a>
            </div>
          </div>
        </div>

        <!-- Points progress -->
        <div class="section-card">
          <div class="section-card-header">
            <h2 class="section-card-title">📈 Points Progress</h2>
          </div>
          <div class="section-card-body">
            <?php
            $pts = $user['points'];
            $milestones = [25=>'Bronze',50=>'Silver',75=>'Gold',100=>'Platinum'];
            $next = null; $nextLabel = null;
            foreach($milestones as $threshold => $label) {
              if ($pts < $threshold) { $next = $threshold; $nextLabel = $label; break; }
            }
            $progress = $next ? min(100, round($pts / $next * 100)) : 100;
            ?>
            <div style="display:flex;justify-content:space-between;font-size:13px;margin-bottom:8px;">
              <span style="color:var(--text-secondary)"><?= $next ? "Progress to $nextLabel" : 'Max tier reached!' ?></span>
              <span style="color:var(--text-primary);font-weight:700"><?= $pts ?> / <?= $next ?? '∞' ?> pts</span>
            </div>
            <div style="height:10px;background:var(--bg-elevated);border-radius:99px;overflow:hidden;">
              <div style="height:100%;width:<?= $progress ?>%;background:linear-gradient(90deg,var(--indigo),var(--pink));border-radius:99px;transition:width 1s ease;"></div>
            </div>
            <div style="display:flex;gap:8px;flex-wrap:wrap;margin-top:14px;">
              <?php foreach($milestones as $threshold => $label): ?>
              <span style="font-size:11px;padding:3px 10px;border-radius:99px;background:<?= $pts >= $threshold ? 'var(--accent-bg)' : 'var(--bg-elevated)' ?>;color:<?= $pts >= $threshold ? 'var(--text-primary)' : 'var(--text-muted)' ?>;border:1px solid <?= $pts >= $threshold ? 'var(--border)' : 'transparent' ?>;">
                <?= $pts >= $threshold ? '✓ ' : '' ?><?= $label ?> (<?= number_format($threshold) ?>)
              </span>
              <?php endforeach; ?>
            </div>
          </div>
        </div>

      <?php elseif ($role === 'faculty'): ?>
        <!-- ============================
             FACULTY DASHBOARD
             ============================ -->
        <div class="page-header">
          <div style="display:flex;align-items:center;gap:12px;">
            <div style="font-size:28px;">📊</div>
            <div>
              <h1 class="page-title">Department Analytics</h1>
              <p class="page-sub"><?= sanitize($user['department'] ?? 'Department') ?> · Faculty View</p>
            </div>
          </div>
        </div>

        <?php if($data['pending_approvals'] > 0): ?>
        <div class="alert alert-info" style="display:flex;align-items:center;gap:10px;">
          ⚡ You have <strong><?= $data['pending_approvals'] ?></strong> materials waiting for approval.
          <a href="/campusp2p/faculty/approvals.php" style="color:inherit;text-decoration:underline;margin-left:auto;">Review now →</a>
        </div>
        <?php endif; ?>

        <!-- Faculty Metrics -->
        <div class="metrics-row" style="grid-template-columns: repeat(4, 1fr); margin-bottom:28px;">
          <div class="metric-card">
            <div class="metric-icon mi-blue">📚</div>
            <div class="metric-num"><?= $data['total_materials'] ?></div>
            <div class="metric-label">Total Materials</div>
            <div class="metric-delta">↑ Verified &amp; approved</div>
          </div>
          <div class="metric-card">
            <div class="metric-icon mi-green">💬</div>
            <div class="metric-num"><?= $data['doubts_solved'] ?></div>
            <div class="metric-label">Doubts Solved</div>
            <div class="metric-delta">↑ Platform-wide</div>
          </div>
          <div class="metric-card">
            <div class="metric-icon mi-purple">👨‍🎓</div>
            <div class="metric-num"><?= $data['active_juniors'] ?></div>
            <div class="metric-label">Active Juniors</div>
          </div>
          <div class="metric-card">
            <div class="metric-icon mi-orange">🎓</div>
            <div class="metric-num"><?= $data['active_seniors'] ?></div>
            <div class="metric-label">Active Seniors</div>
          </div>
        </div>

        <!-- Tabs: Overview / Subject Performance -->
        <div class="section-card">
          <div class="section-card-header">
            <h2 class="section-card-title">Performance Overview</h2>
          </div>
          <div class="section-card-body">
            <div class="tab-bar" id="facultyTabs">
              <button class="tab-btn active" data-tab="overview">Overview</button>
              <button class="tab-btn" data-tab="subjects">Subject Performance</button>
            </div>

            <!-- Overview Tab -->
            <div id="tab-overview">
              <div class="content-grid">
                <div>
                  <div style="font-size:13px;font-weight:600;margin-bottom:12px;color:var(--text-secondary);">Engagement Trend</div>
                  <div class="chart-placeholder">
                    <div class="empty-state" style="padding:0">
                      <div class="empty-icon">📈</div>
                      <div class="empty-title">No data yet</div>
                      <div class="empty-desc">Charts will populate as students engage</div>
                    </div>
                  </div>
                </div>
                <div>
                  <div style="font-size:13px;font-weight:600;margin-bottom:12px;color:var(--text-secondary);">Contribution Breakdown</div>
                  <div class="chart-placeholder">
                    <div class="empty-state" style="padding:0">
                      <div class="empty-icon">🥧</div>
                      <div class="empty-title">No data yet</div>
                      <div class="empty-desc">Contribution data will appear here</div>
                    </div>
                  </div>
                </div>
              </div>
            </div>

            <!-- Subject Performance Tab -->
            <div id="tab-subjects" style="display:none;">
              <div class="chart-placeholder" style="height:280px;">
                <div class="empty-state">
                  <div class="empty-icon">📊</div>
                  <div class="empty-title">Subject data not yet available</div>
                  <div class="empty-desc">Bar charts for each subject's material &amp; doubt metrics will appear here once students start participating.</div>
                </div>
              </div>
            </div>
          </div>
        </div>

      <?php endif; ?>
    </main>
  </div><!-- end main-area -->
</div><!-- end app-layout -->

<script src="/campusp2p/assets/js/app.js"></script>
</body>
</html>

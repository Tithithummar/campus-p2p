<?php
session_start();
require_once __DIR__ . '/config/config.php';
requireLogin();

$db = getDB();
$user = currentUser();
$role = $user['role'];

// Filters
$subject = trim($_GET['subject'] ?? '');
$dept    = trim($_GET['dept'] ?? '');
$search  = trim($_GET['q'] ?? '');
$year    = (int)($_GET['year'] ?? 0);

// Build query
$where = ["m.status = 'approved'"];
$params = [];
if ($subject) { $where[] = "m.subject = ?"; $params[] = $subject; }
if ($dept)    { $where[] = "m.department = ?"; $params[] = $dept; }
if ($year)    { $where[] = "m.year = ?"; $params[] = $year; }
if ($search)  { $where[] = "(m.title LIKE ? OR m.description LIKE ?)"; $params[] = "%$search%"; $params[] = "%$search%"; }

$sql = "SELECT m.*, u.name as uploader FROM materials m JOIN users u ON m.user_id = u.id WHERE " . implode(' AND ', $where) . " ORDER BY m.created_at DESC";
$stmt = $db->prepare($sql);
$stmt->execute($params);
$materials = $stmt->fetchAll();

// Get filter options
$subjects = $db->query("SELECT DISTINCT subject FROM materials WHERE status='approved' AND subject IS NOT NULL AND subject != '' ORDER BY subject")->fetchAll(PDO::FETCH_COLUMN);
$depts    = $db->query("SELECT DISTINCT department FROM materials WHERE status='approved' AND department IS NOT NULL AND department != '' ORDER BY department")->fetchAll(PDO::FETCH_COLUMN);

$currentPage = 'materials';
$pageTitle   = 'Materials';
?>
<!DOCTYPE html>
<html lang="en" data-theme="dark">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Materials — CampusP2P</title>
<link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@300;400;500;600;700;800;900&family=Playfair+Display:ital,wght@0,700;0,800;0,900;1,700&family=JetBrains+Mono:wght@400;500&display=swap" rel="stylesheet">
<link rel="stylesheet" href="/campusp2p/assets/css/style.css">
<link rel="stylesheet" href="/campusp2p/assets/css/dashboard.css">
<style>
.filter-bar { display:flex; gap:10px; flex-wrap:wrap; margin-bottom:24px; align-items:center; }
.filter-bar input, .filter-bar select {
  background:var(--bg-card); border:1px solid var(--border-subtle); color:var(--text-primary);
  padding:9px 14px; border-radius:10px; font-family:var(--font-display); font-size:13px; outline:none;
  transition:border-color .2s;
}
.filter-bar input:focus, .filter-bar select:focus { border-color:var(--accent); }
.filter-bar input { flex:1; min-width:200px; }
.materials-grid { display:grid; grid-template-columns:repeat(auto-fill,minmax(300px,1fr)); gap:16px; }
.material-card {
  background:var(--bg-card); border:1px solid var(--border-subtle); border-radius:var(--radius-lg);
  padding:22px; transition:all .25s; display:flex; flex-direction:column; gap:12px;
}
.material-card:hover { border-color:var(--border-glow); transform:translateY(-2px); box-shadow:0 12px 32px rgba(0,0,0,.4); }
.material-type { display:inline-flex; align-items:center; gap:6px; font-size:11px; font-weight:700;
  text-transform:uppercase; letter-spacing:.08em; padding:3px 10px; border-radius:99px; }
.type-pdf  { background:rgba(239,68,68,.12); color:#fca5a5; }
.type-doc  { background:var(--accent-bg); color:#93c5fd; }
.type-ppt  { background:var(--accent-bg); color:#fcd34d; }
.type-zip  { background:var(--accent-bg); color:#d8b4fe; }
.type-other{ background:rgba(100,116,139,.12); color:var(--text-secondary); }
.material-title { font-size:15px; font-weight:700; line-height:1.4; }
.material-meta  { font-size:12px; color:var(--text-muted); display:flex; flex-wrap:wrap; gap:8px; }
.material-meta span { display:flex; align-items:center; gap:4px; }
.material-footer { display:flex; align-items:center; justify-content:space-between; margin-top:auto; padding-top:12px; border-top:1px solid rgba(255,255,255,.04); }
.material-uploader { display:flex; align-items:center; gap:8px; }
.uploader-av { width:26px; height:26px; border-radius:7px; background:linear-gradient(135deg,var(--accent),var(--indigo)); display:flex; align-items:center; justify-content:center; font-size:11px; font-weight:700; color:#fff; }
.uploader-name { font-size:12px; color:var(--text-muted); }
.dl-count { font-size:12px; color:var(--text-muted); }
.empty-grid { grid-column:1/-1; }
.upload-fab { position:fixed; bottom:28px; right:28px; z-index:30; }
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
          <h1 class="page-title">📚 Study Materials</h1>
          <p class="page-sub"><?= count($materials) ?> materials available<?= $search ? " for \"".sanitize($search)."\"" : '' ?></p>
        </div>
        <?php if($role === 'senior'): ?>
        <a href="/campusp2p/materials/upload.php" class="btn-primary">+ Upload Material</a>
        <?php endif; ?>
      </div>

      <!-- Filters -->
      <form class="filter-bar" method="GET">
        <input type="text" name="q" placeholder="🔍 Search materials…" value="<?= sanitize($search) ?>">
        <select name="subject">
          <option value="">All Subjects</option>
          <?php foreach($subjects as $s): ?>
          <option value="<?= sanitize($s) ?>" <?= $subject===$s?'selected':'' ?>><?= sanitize($s) ?></option>
          <?php endforeach; ?>
        </select>
        <select name="dept">
          <option value="">All Departments</option>
          <?php foreach($depts as $d): ?>
          <option value="<?= sanitize($d) ?>" <?= $dept===$d?'selected':'' ?>><?= sanitize($d) ?></option>
          <?php endforeach; ?>
        </select>
        <select name="year">
          <option value="0">All Years</option>
          <?php for($y=1;$y<=4;$y++): ?>
          <option value="<?=$y?>" <?=$year===$y?'selected':''?>><?=$y?><?= $y==1?'st':($y==2?'nd':($y==3?'rd':'th')) ?> Year</option>
          <?php endfor; ?>
        </select>
        <button type="submit" class="btn-primary">Filter</button>
        <?php if($search||$subject||$dept||$year): ?>
        <a href="/campusp2p/materials.php" class="btn-ghost">Clear</a>
        <?php endif; ?>
      </form>

      <!-- Materials Grid -->
      <div class="materials-grid">
        <?php if(empty($materials)): ?>
        <div class="empty-grid">
          <div class="empty-state" style="background:var(--bg-card);border:1px solid var(--border-subtle);border-radius:var(--radius-lg);padding:60px 20px;">
            <div class="empty-icon">📭</div>
            <div class="empty-title">No materials found</div>
            <div class="empty-desc"><?= $search ? 'Try a different search term.' : 'No approved materials yet. Check back soon!' ?></div>
            <?php if($role==='senior'): ?><div style="margin-top:16px;"><a href="/campusp2p/materials/upload.php" class="btn-primary">Be the first to upload</a></div><?php endif; ?>
          </div>
        </div>
        <?php else: ?>
        <?php foreach($materials as $m):
          $ext = strtolower(pathinfo($m['file_path'] ?? '', PATHINFO_EXTENSION));
          $typeClass = in_array($ext,['pdf']) ? 'type-pdf' : (in_array($ext,['doc','docx']) ? 'type-doc' : (in_array($ext,['ppt','pptx']) ? 'type-ppt' : (in_array($ext,['zip','rar']) ? 'type-zip' : 'type-other')));
          $typeIcon = ['pdf'=>'📄','doc'=>'📝','docx'=>'📝','ppt'=>'📊','pptx'=>'📊','zip'=>'🗜️','rar'=>'🗜️'][$ext] ?? '📎';
        ?>
        <div class="material-card">
          <div style="display:flex;align-items:flex-start;justify-content:space-between;gap:8px;">
            <span class="material-type <?= $typeClass ?>"><?= $typeIcon ?> <?= strtoupper($ext ?: 'FILE') ?></span>
            <?php if($m['year']): ?><span style="font-size:11px;color:var(--text-muted);padding:3px 8px;background:var(--bg-elevated);border-radius:99px;">Y<?= $m['year'] ?></span><?php endif; ?>
          </div>
          <div>
            <div class="material-title"><?= sanitize($m['title']) ?></div>
            <?php if($m['description']): ?>
            <div style="font-size:13px;color:var(--text-secondary);margin-top:6px;line-height:1.6;"><?= sanitize(substr($m['description'],0,100)) ?><?= strlen($m['description'])>100?'…':'' ?></div>
            <?php endif; ?>
          </div>
          <div class="material-meta">
            <?php if($m['subject']): ?><span>📖 <?= sanitize($m['subject']) ?></span><?php endif; ?>
            <?php if($m['department']): ?><span>🏛 <?= sanitize($m['department']) ?></span><?php endif; ?>
          </div>
          <div class="material-footer">
            <div class="material-uploader">
              <div class="uploader-av"><?= avatarLetter($m['uploader']) ?></div>
              <div>
                <div class="uploader-name"><?= sanitize($m['uploader']) ?></div>
                <div style="font-size:11px;color:var(--text-muted);"><?= timeAgo($m['created_at']) ?></div>
              </div>
            </div>
            <div style="display:flex;align-items:center;gap:8px;">
              <span class="dl-count">⬇ <?= $m['download_count'] ?></span>
              <?php if($m['file_path']): ?>
              <a href="/campusp2p/materials/download.php?id=<?= $m['id'] ?>" class="btn-primary btn-sm">Download</a>
              <?php endif; ?>
            </div>
          </div>
        </div>
        <?php endforeach; ?>
        <?php endif; ?>
      </div>
    </main>
  </div>
</div>

<?php if($role==='senior'): ?>
<div class="upload-fab">
  <a href="/campusp2p/materials/upload.php" class="btn-primary" style="border-radius:99px;padding:14px 22px;box-shadow:0 8px 24px var(--accent-bg);">+ Upload</a>
</div>
<?php endif; ?>

<script src="/campusp2p/assets/js/app.js"></script>
</body>
</html>

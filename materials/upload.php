<?php
session_start();
require_once __DIR__ . '/../config/config.php';
requireLogin();
requireRole('senior');

$db   = getDB();
$user = currentUser();
$error = $success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title       = trim($_POST['title'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $subject     = trim($_POST['subject'] ?? '');
    $department  = trim($_POST['department'] ?? $user['department'] ?? '');
    $year        = (int)($_POST['year'] ?? 1);

    if (!$title) {
        $error = 'Title is required.';
    } elseif (empty($_FILES['file']['name'])) {
        $error = 'Please select a file to upload.';
    } else {
        $file      = $_FILES['file'];
        $ext       = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        $allowed   = ['pdf','doc','docx','ppt','pptx','zip','rar','txt','png','jpg'];
        $maxSize   = 20 * 1024 * 1024; // 20MB

        if (!in_array($ext, $allowed)) {
            $error = 'File type not allowed. Allowed: ' . implode(', ', $allowed);
        } elseif ($file['size'] > $maxSize) {
            $error = 'File too large. Maximum size is 20MB.';
        } elseif ($file['error'] !== UPLOAD_ERR_OK) {
            $error = 'Upload error. Please try again.';
        } else {
            $uploadDir = __DIR__ . '/../uploads/materials/';
            if (!is_dir($uploadDir)) mkdir($uploadDir, 0755, true);
            $filename  = uniqid('mat_') . '.' . $ext;
            $filepath  = $uploadDir . $filename;

            if (move_uploaded_file($file['tmp_name'], $filepath)) {
                $stmt = $db->prepare("INSERT INTO materials (user_id, title, description, subject, department, year, file_path, file_type, file_size, status) VALUES (?,?,?,?,?,?,?,?,?,'pending')");
                $stmt->execute([$user['id'], $title, $description, $subject, $department, $year, 'materials/'.$filename, $ext, $file['size']]);

                // Award points (pending approval)
                redirect('/campusp2p/uploads.php', '✅ Material uploaded! It will be visible after faculty approval.', 'success');
            } else {
                $error = 'Failed to save file. Check folder permissions.';
            }
        }
    }
}

$currentPage = 'uploads';
$pageTitle   = 'Upload Material';
?>
<!DOCTYPE html>
<html lang="en" data-theme="dark">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Upload Material — CampusP2P</title>
<link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700;800&family=Playfair+Display:wght@700;800;900&family=JetBrains+Mono:wght@400;500&display=swap" rel="stylesheet">
<link rel="stylesheet" href="/campusp2p/assets/css/style.css">
<link rel="stylesheet" href="/campusp2p/assets/css/dashboard.css">
<style>
.upload-layout { display:grid; grid-template-columns:1fr 340px; gap:24px; }
.upload-form-card { background:var(--bg-card); border:1px solid var(--border-subtle); border-radius:var(--radius-lg); padding:28px; }
.dropzone {
  border:2px dashed var(--accent-bg); border-radius:var(--radius); padding:40px 20px;
  text-align:center; cursor:pointer; transition:all .2s; background:var(--accent-bg);
}
.dropzone:hover, .dropzone.drag-over { border-color:var(--accent); background:var(--accent-bg); }
.dropzone-icon { font-size:40px; margin-bottom:12px; }
.dropzone-title { font-size:15px; font-weight:600; margin-bottom:6px; }
.dropzone-sub { font-size:13px; color:var(--text-muted); }
.file-preview { display:none; align-items:center; gap:12px; background:var(--bg-elevated); border-radius:10px; padding:14px; margin-top:12px; }
.form-row { display:grid; grid-template-columns:1fr 1fr; gap:14px; }
.info-card { background:var(--bg-card); border:1px solid var(--border-subtle); border-radius:var(--radius-lg); padding:22px; height:fit-content; }
.info-list { list-style:none; display:flex; flex-direction:column; gap:10px; }
.info-list li { display:flex; gap:10px; font-size:13px; color:var(--text-secondary); }
.info-list li span:first-child { font-size:16px; flex-shrink:0; }
@media(max-width:900px){ .upload-layout{ grid-template-columns:1fr; } }
</style>
<script src="/campusp2p/assets/js/theme.js"></script>
</head>
<body>
<div class="app-layout">
  <?php include __DIR__ . '/../includes/sidebar.php'; ?>
  <div class="main-area">
    <?php include __DIR__ . '/../includes/topbar.php'; ?>
    <main class="page-content">
      <div class="page-header" style="display:flex;align-items:center;gap:12px;">
        <a href="/campusp2p/materials.php" class="topbar-icon-btn">←</a>
        <div>
          <h1 class="page-title">📤 Upload Material</h1>
          <p class="page-sub">Share study resources with juniors and earn points</p>
        </div>
      </div>

      <?php if($error): ?><div class="alert alert-error"><?= sanitize($error) ?></div><?php endif; ?>

      <div class="upload-layout">
        <div class="upload-form-card">
          <form method="POST" enctype="multipart/form-data" id="uploadForm">

            <!-- Dropzone -->
            <div class="form-group">
              <label class="form-label">File *</label>
              <div class="dropzone" id="dropzone" onclick="document.getElementById('fileInput').click()">
                <div class="dropzone-icon">📁</div>
                <div class="dropzone-title">Drop your file here or click to browse</div>
                <div class="dropzone-sub">PDF, DOC, DOCX, PPT, PPTX, ZIP, RAR, TXT — Max 20MB</div>
              </div>
              <input type="file" name="file" id="fileInput" style="display:none" accept=".pdf,.doc,.docx,.ppt,.pptx,.zip,.rar,.txt,.png,.jpg">
              <div class="file-preview" id="filePreview">
                <span style="font-size:24px;" id="previewIcon">📄</span>
                <div>
                  <div id="previewName" style="font-size:14px;font-weight:600;"></div>
                  <div id="previewSize" style="font-size:12px;color:var(--text-muted);"></div>
                </div>
                <button type="button" onclick="clearFile()" style="margin-left:auto;background:none;border:none;cursor:pointer;color:var(--text-muted);font-size:18px;">✕</button>
              </div>
            </div>

            <div class="form-group">
              <label class="form-label">Title *</label>
              <input class="form-input" type="text" name="title" placeholder="e.g. Data Structures Notes — Unit 3" value="<?= isset($_POST['title'])?sanitize($_POST['title']):'' ?>" required>
            </div>

            <div class="form-group">
              <label class="form-label">Description</label>
              <textarea class="form-input" name="description" rows="3" placeholder="Briefly describe what this material covers…" style="resize:vertical;"><?= isset($_POST['description'])?sanitize($_POST['description']):'' ?></textarea>
            </div>

            <div class="form-row">
              <div class="form-group">
                <label class="form-label">Subject</label>
                <input class="form-input" type="text" name="subject" placeholder="e.g. Data Structures" value="<?= isset($_POST['subject'])?sanitize($_POST['subject']):'' ?>">
              </div>
              <div class="form-group">
                <label class="form-label">Department</label>
                <input class="form-input" type="text" name="department" placeholder="e.g. Computer Science" value="<?= isset($_POST['department'])?sanitize($_POST['department']):sanitize($user['department']??'') ?>">
              </div>
            </div>

            <div class="form-group">
              <label class="form-label">Relevant Year</label>
              <select class="form-input" name="year">
                <?php for($y=1;$y<=4;$y++): ?>
                <option value="<?=$y?>" <?= (($_POST['year']??1)==$y)?'selected':'' ?>>Year <?=$y?></option>
                <?php endfor; ?>
              </select>
            </div>

            <button type="submit" class="btn-primary" style="width:100%;justify-content:center;padding:13px;font-size:15px;">
              🚀 Submit for Approval
            </button>
            <p style="text-align:center;font-size:12px;color:var(--text-muted);margin-top:10px;">Faculty will review your material before it's published. You'll earn <strong style="color:var(--text-primary)">+20 points</strong> on approval.</p>
          </form>
        </div>

        <!-- Info sidebar -->
        <div>
          <div class="info-card">
            <div style="font-size:13px;font-weight:700;color:var(--text-secondary);margin-bottom:16px;text-transform:uppercase;letter-spacing:.06em;">📋 Guidelines</div>
            <ul class="info-list">
              <li><span>✅</span><span>Content must be original or properly attributed</span></li>
              <li><span>✅</span><span>No pirated textbooks or copyrighted content</span></li>
              <li><span>✅</span><span>Include subject &amp; year for better discoverability</span></li>
              <li><span>✅</span><span>Clear, descriptive title helps juniors find it</span></li>
              <li><span>⚡</span><span>Faculty approval usually takes 1-2 business days</span></li>
            </ul>
          </div>

          <div class="info-card" style="margin-top:16px;">
            <div style="font-size:13px;font-weight:700;color:var(--text-secondary);margin-bottom:16px;text-transform:uppercase;letter-spacing:.06em;">🏆 Points Reward</div>
            <div style="display:flex;flex-direction:column;gap:10px;">
              <div style="display:flex;justify-content:space-between;font-size:13px;">
                <span style="color:var(--text-secondary)">Upload approved</span>
                <span style="color:var(--green);font-weight:700;">+20 pts</span>
              </div>
              <div style="display:flex;justify-content:space-between;font-size:13px;">
                <span style="color:var(--text-secondary)">Per 10 downloads</span>
                <span style="color:var(--green);font-weight:700;">+5 pts</span>
              </div>
            </div>
          </div>
        </div>
      </div>
    </main>
  </div>
</div>

<script src="/campusp2p/assets/js/app.js"></script>
<script>
const fileInput = document.getElementById('fileInput');
const dropzone  = document.getElementById('dropzone');
const preview   = document.getElementById('filePreview');

const icons = { pdf:'📄', doc:'📝', docx:'📝', ppt:'📊', pptx:'📊', zip:'🗜️', rar:'🗜️', txt:'📃', png:'🖼️', jpg:'🖼️' };
const fmtSize = b => b>1048576 ? (b/1048576).toFixed(1)+'MB' : (b/1024).toFixed(0)+'KB';

fileInput.addEventListener('change', () => showPreview(fileInput.files[0]));
dropzone.addEventListener('dragover', e => { e.preventDefault(); dropzone.classList.add('drag-over'); });
dropzone.addEventListener('dragleave', () => dropzone.classList.remove('drag-over'));
dropzone.addEventListener('drop', e => {
  e.preventDefault(); dropzone.classList.remove('drag-over');
  const file = e.dataTransfer.files[0];
  if (file) { fileInput.files = e.dataTransfer.files; showPreview(file); }
});

function showPreview(file) {
  if (!file) return;
  const ext = file.name.split('.').pop().toLowerCase();
  document.getElementById('previewIcon').textContent = icons[ext] || '📎';
  document.getElementById('previewName').textContent = file.name;
  document.getElementById('previewSize').textContent = fmtSize(file.size);
  preview.style.display = 'flex';
  dropzone.style.display = 'none';
}
function clearFile() {
  fileInput.value = '';
  preview.style.display = 'none';
  dropzone.style.display = '';
}
</script>
</body>
</html>

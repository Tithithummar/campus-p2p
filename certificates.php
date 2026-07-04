<?php
session_start();
require_once __DIR__ . '/config/config.php';
requireLogin();

$db   = getDB();
$user = currentUser();

// Auto-generate certificates for milestones
$pts = $user['points'];
$stmt = $db->prepare("SELECT COUNT(*) FROM materials WHERE user_id=? AND status='approved'"); $stmt->execute([$user['id']]); $mats = $stmt->fetchColumn();
$stmt = $db->prepare("SELECT COUNT(*) FROM doubt_answers WHERE user_id=?"); $stmt->execute([$user['id']]); $answers = $stmt->fetchColumn();

$autoMilestones = [
    ['code'=>'pts_25',  'title'=>'Certificate of Participation',  'desc'=>'Earned for early contributions to the community.',  'icon'=>'🏆', 'condition'=>$pts>=25],
    ['code'=>'pts_50',  'title'=>'Certificate of Academic Contribution',  'desc'=>'Recognizing consistent help and quality materials.',  'icon'=>'🏆', 'condition'=>$pts>=50],
    ['code'=>'pts_75',  'title'=>'Certificate of Excellence',   'desc'=>'Outstanding contribution and leadership in academics.',  'icon'=>'🏆', 'condition'=>$pts>=75],
    ['code'=>'pts_100', 'title'=>'Certificate of Outstanding Achievement',   'desc'=>'The highest honor for our top contributors and mentors.', 'icon'=>'🏆', 'condition'=>$pts>=100],
];

foreach($autoMilestones as $m) {
    if (!$m['condition']) continue;
    $exists = $db->prepare("SELECT id FROM certificates WHERE user_id=? AND milestone=?");
    $exists->execute([$user['id'], $m['code']]);
    if (!$exists->fetch()) {
        $code = strtoupper(substr(md5($user['id'].$m['code'].time()), 0, 12));
        $db->prepare("INSERT INTO certificates (user_id, title, description, milestone, certificate_code) VALUES (?,?,?,?,?)")
           ->execute([$user['id'], $m['title'], $m['desc'], $m['code'], $code]);
    }
}

// Fetch user's certificates
$stmt = $db->prepare("SELECT * FROM certificates WHERE user_id=? ORDER BY issued_at DESC");
$stmt->execute([$user['id']]); $certs = $stmt->fetchAll();

// Locked milestones (ones not earned yet)
$earnedCodes = array_column($certs, 'milestone');
$locked = array_filter($autoMilestones, fn($m) => !$m['condition'] && !in_array($m['code'], $earnedCodes));

$currentPage = 'certs';
$pageTitle   = 'Certificates';
?>
<!DOCTYPE html>
<html lang="en" data-theme="dark">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Certificates — CampusP2P</title>
<link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700;800;900&family=Playfair+Display:wght@700;900&family=Cinzel:wght@400;600;700&family=JetBrains+Mono:wght@400;500&display=swap" rel="stylesheet">
<link rel="stylesheet" href="/campusp2p/assets/css/style.css">
<link rel="stylesheet" href="/campusp2p/assets/css/dashboard.css">
<style>
/* Page-specific light certificate design */
body { background:#f5f8fb; }
.sidebar { background: linear-gradient(180deg,#072144 0%, #05203a 100%); }
.sidebar .logo-icon { background: #ffd54a; color:#072144; }
.sidebar .logo-text { color:#ffffff; }
.nav-item { color: rgba(255,255,255,0.85); }
.nav-item.active { background: #0b5ed7; color: #fff; border-radius: 999px; padding-left: 18px; padding-right: 18px; }

.certs-grid { display:grid; grid-template-columns:repeat(auto-fit,minmax(480px,1fr)); gap:28px; margin-bottom:40px; }
.cert-card {
  background: #ffffff; border: 1px solid #e5e7eb;
  border-radius: 12px; padding:32px; position:relative; overflow:hidden;
  transition: transform .25s ease, box-shadow .25s ease; color:#1f2937;
  box-shadow: 0 1px 3px rgba(0,0,0,0.05);
}
.cert-card:hover { transform: translateY(-2px); box-shadow: 0 4px 12px rgba(0,0,0,0.08); }
.cert-header { display:flex; align-items:flex-start; justify-content:space-between; margin-bottom:20px; }
.cert-icon { font-size:48px; width:64px; height:64px; display:flex; align-items:center; justify-content:center; }
.cert-badge { font-size:12px; font-weight:600; color:#059669; background: #d1fae5; padding:6px 12px; border-radius:20px; border:1px solid #6ee7b7; white-space:nowrap; }
.cert-title { font-size:20px; font-weight:700; color:#111827; margin-top:12px; margin-bottom:8px; }
.cert-desc { font-size:14px; color:#6b7280; line-height:1.5; margin-bottom:16px; }
.cert-item { font-size:13px; color:#374151; margin:10px 0; }
.cert-item strong { color:#2563eb; font-weight:700; }
.cert-footer { display:flex; justify-content:space-between; align-items:center; margin-top:24px; padding-top:16px; border-top:1px solid #e5e7eb; }
.cert-name { font-size:14px; color:#374151; }
.cert-name strong { display:block; color:#111827; font-weight:700; margin-top:4px; }
.download-btn { background: #3b82f6; color:#fff; padding:10px 20px; border-radius:8px; font-weight:600; border:none; cursor:pointer; box-shadow: 0 2px 8px rgba(59,130,246,0.15); font-size:14px; }
.download-btn:hover { background: #2563eb; }
.cert-watermark { position:absolute; bottom:-10px; right:-10px; font-size:110px; opacity:0.04; pointer-events:none; }


.locked-grid { display:grid; grid-template-columns:repeat(auto-fit,minmax(480px,1fr)); gap:28px; margin-top:20px; }
.locked-card { position:relative; background:#ffffff; border:1px solid #e5e7eb; border-radius:12px; padding:32px; min-height:auto; color:#9ca3af; display:block; opacity:0.65; }
.locked-card .icon { font-size:48px; display:inline-block; filter:grayscale(1); opacity:0.4; margin-bottom:16px; }
.locked-card .card-title { font-size:20px; font-weight:700; color:#6b7280; margin-bottom:8px; }
.locked-card .card-desc { font-size:14px; color:#9ca3af; line-height:1.5; margin-bottom:16px; }
.locked-card .card-required { font-size:13px; color:#6b7280; margin-bottom:0px; }
.locked-card .locked-badge { display:inline-block; font-size:12px; font-weight:600; color:#6b7280; background: #f3f4f6; padding:8px 12px; border-radius:6px; line-height:1.5; text-align:center; }


@media (max-width: 900px) { .certs-grid { grid-template-columns: 1fr; } .locked-grid { grid-template-columns: 1fr; } }

/* Printable certificate (A4 landscape) */
.print-certificate {
  width: 297mm; height: 210mm; box-sizing: border-box; padding: 20mm; background: #ffffff; color: #0b1220; font-family: var(--font-display);
  position: relative; border: 12px solid #223047; /* outer frame */
}
.print-certificate .inner-frame { height: 100%; border: 6px solid #ffffff; box-sizing: border-box; padding: 18mm; display:flex; flex-direction:column; justify-content:space-between; }
.cert-title-large { font-family: 'Cinzel', serif; font-size:36px; text-align:center; color:#d96a14; font-weight:800; letter-spacing:1px; }
.cert-sub { text-align:center; font-size:14px; color:#334155; margin-top:6px; }
.cert-recipient { text-align:center; font-size:32px; font-weight:800; margin-top:18px; text-decoration:underline; }
.cert-text { text-align:center; font-size:16px; color:#334155; margin-top:12px; max-width:800px; margin-left:auto; margin-right:auto; }
.cert-footer-row { display:flex; justify-content:space-between; align-items:flex-end; margin-top:24px; }
.cert-issue { font-size:12px; color:#334155; }
.cert-sign { text-align:right; width:260px; }
.cert-sign .line { border-top:2px solid #223047; margin-top:40px; }

@media print { body { background: #fff; } .no-print { display:none !important; } }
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

      <div class="page-header" style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:12px;margin-bottom:28px;">
        <div>
          <h1 class="page-title">🏅 Certificates</h1>
          <p class="page-sub">Official recognition for your academic contributions (Total Points: <?php echo number_format($user['points']) ?>)</p>
        </div>
      </div>

      <?php if(empty($certs)): ?>
      <div class="empty-state" style="background:var(--bg-card);border:1px solid var(--border-subtle);border-radius:var(--radius-xl);padding:70px 20px;margin-bottom:28px;">
        <div class="empty-icon">🎓</div>
        <div class="empty-title">No certificates yet</div>
        <div class="empty-desc">Upload materials, solve doubts, and earn points to unlock certificates</div>
        <?php if($user['role']==='senior'): ?>
        <div style="margin-top:20px;display:flex;gap:10px;justify-content:center;flex-wrap:wrap;">
          <a href="/campusp2p/materials/upload.php" class="btn-primary">Upload Material</a>
          <a href="/campusp2p/doubts/solve.php" class="btn-ghost">Solve Doubts</a>
        </div>
        <?php endif; ?>
      </div>
      <?php else: ?>

      <div style="font-size:12px;font-weight:700;text-transform:uppercase;letter-spacing:.06em;color:var(--text-muted);margin-bottom:14px;">🏆 Earned Certificates</div>
      <div class="certs-grid" style="margin-bottom:36px;">
        <?php foreach($certs as $cert): ?>
        <div class="cert-card">
          <div style="position:relative;z-index:1;">
            <div class="cert-header">
              <div class="cert-icon">�</div>
              <span class="cert-badge">✓ Achievement Unlocked</span>
            </div>
            <div class="cert-title"><?php echo sanitize($cert['title']) ?></div>
            <div class="cert-desc"><?php echo sanitize($cert['description']) ?></div>
            <div class="cert-item"><strong>Required: <?php echo preg_replace('/[^0-9]/', '', $cert['milestone']) ?> pts</strong></div>
            <div class="cert-footer">
              <div class="cert-name">
                Recipient
                <strong><?php echo sanitize($user['name']) ?></strong>
              </div>
              <button class="download-btn" onclick="document.getElementById('cert-modal-<?php echo $cert['id'] ?>').classList.add('open'); document.body.style.overflow='hidden';">⬇ Download PDF</button>
            </div>
          </div>
          <div class="cert-watermark">🏆</div>
        </div>

        <div class="modal-overlay" id="cert-modal-<?php echo $cert['id'] ?>" onclick="if(event.target===this)document.getElementById('cert-modal-<?php echo $cert['id'] ?>').classList.remove('open')">
          <div class="modal-card">
            <button onclick="document.getElementById('cert-modal-<?php echo $cert['id'] ?>').classList.remove('open')" style="position:absolute;top:16px;right:20px;background:none;border:none;color:var(--text-muted);font-size:24px;cursor:pointer;">✕</button>
            <div class="print-certificate" id="print-cert-<?php echo $cert['id'] ?>">
              <div class="inner-frame">
                <div>
                  <div style="text-align:center;margin-bottom:6px;color:#0b1220;font-weight:800;font-size:20px;">Campus Mentor</div>
                  <div class="cert-sub">Peer-to-Peer Learning & Contribution Platform</div>
                  <div class="cert-title-large">CERTIFICATE OF PARTICIPATION</div>
                </div>

                <div>
                  <div style="text-align:center;margin-top:8mm;color:#374151;font-size:14px;">This is to certify that</div>
                  <div class="cert-recipient"><?php echo sanitize($user['name']) ?></div>
                  <div class="cert-text">has achieved a milestone of <strong><?php echo htmlentities($cert['description']) ?></strong> by actively contributing to the academic community through materials and peer doubt-solving support.</div>
                </div>

                <div class="cert-footer-row">
                  <div class="cert-issue">Issued Date: <?php echo date('n/j/Y', strtotime($cert['issued_at'])) ?><br>Certificate ID: <?php echo $cert['certificate_code'] ?></div>
                  <div class="cert-sign">
                    <div class="line"></div>
                    <div style="text-align:right;font-size:12px;margin-top:6px;color:#334155;">Authorized Signature</div>
                  </div>
                </div>
              </div>
            </div>
            <div style="display:flex;gap:8px;justify-content:center;margin-top:18px;" class="no-print">
              <button onclick="downloadCertificate(<?php echo $cert['id'] ?>)" class="btn-primary">⬇ Download PDF</button>
            </div>
          </div>
        </div>
        <?php endforeach; ?>
      </div>
      <?php endif; ?>

      <?php if($locked): ?>
      <div style="font-size:13px;font-weight:600;text-transform:uppercase;letter-spacing:.05em;color:#9ca3af;margin-bottom:20px;">🔒 Locked Certificates (<?php echo count($locked) ?>)</div>
      <div class="locked-grid">
        <?php foreach($locked as $m): ?>
        <div class="locked-card">
          <div class="icon"><?php echo $m['icon'] ?></div>
          <div class="card-title"><?php echo $m['title'] ?></div>
          <div class="card-desc"><?php echo $m['desc'] ?></div>
          <div class="card-required">
            <span class="locked-badge">🔒 Locked<br>Reach <?php echo preg_replace('/[^0-9]/', '', $m['code']) ?> points to unlock</span>
          </div>
        </div>
        <?php endforeach; ?>
      </div>
      <?php endif; ?>

    </main>
  </div>
</div>
<script src="/campusp2p/assets/js/app.js"></script>
<!-- Libraries for client-side PDF export -->
<script src="https://cdnjs.cloudflare.com/ajax/libs/html2canvas/1.4.1/html2canvas.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js"></script>
<script>
function openCert(id)  { document.getElementById('cert-modal-'+id).classList.add('open'); document.body.style.overflow='hidden'; }
function closeCert(id) { document.getElementById('cert-modal-'+id).classList.remove('open'); document.body.style.overflow=''; }
function printCertificate(id) {
  const modal = document.getElementById('cert-modal-'+id);
  if (!modal) return window.print();
  const card = modal.querySelector('.modal-card');
  if (!card) return window.print();
  const html = `<!doctype html><html><head><meta charset="utf-8"><title>Certificate</title>`
    + '<link rel="stylesheet" href="/campusp2p/assets/css/style.css">'
    + '<link rel="stylesheet" href="/campusp2p/assets/css/dashboard.css">'
    + `<style>html,body{height:100%;margin:0;background:#fff;color:#111;font-family:var(--font-display);} .modal-card{max-width:900px;margin:40px auto;padding:40px;border-radius:12px;background:#fff;border:none;box-shadow:none;} @media print{ .no-print{display:none!important} }</style>`
    + '</head><body>' + card.innerHTML + '</body></html>';
  const w = window.open('', '_blank');
  w.document.write(html);
  w.document.close();
  w.focus();
  setTimeout(()=>{ w.print(); w.close(); }, 300);
}

async function downloadCertificate(id) {
  const modal = document.getElementById('cert-modal-'+id);
  if (!modal) return alert('Certificate not found');
  const card = modal.querySelector('.modal-card');
  if (!card) return alert('Certificate content missing');

  // Clone and prepare node for capture as A4 landscape (mm-based)
  const clone = card.cloneNode(true);
  clone.style.width = '297mm';
  clone.style.height = '210mm';
  clone.style.boxSizing = 'border-box';
  clone.querySelectorAll('.no-print').forEach(n=>n.remove());

  // Create container offscreen
  const wrap = document.createElement('div');
  wrap.style.position = 'fixed'; wrap.style.left = '-9999px'; wrap.style.top = '0';
  wrap.appendChild(clone);
  document.body.appendChild(wrap);

  // Capture at higher scale for quality
  const canvas = await html2canvas(clone, { scale: 2, useCORS: true, backgroundColor: '#ffffff' });
  const imgData = canvas.toDataURL('image JPEG', 0.95);

  // Generate PDF (A4 landscape in mm)
  const { jsPDF } = window.jspdf;
  const pdf = new jsPDF('landscape', 'mm', 'a4');
  // Add the image to fill the page (297 x 210 mm)
  pdf.addImage(imgData, 'JPEG', 0, 0, 297, 210);
  pdf.save('certificate-<?php echo date("Ymd") ?>-<?php echo ($user['id'] ?? 'user') ?>.pdf');

  // Clean up
  document.body.removeChild(wrap);
}
</script>
</body>
</html>

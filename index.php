<?php
session_start();
// If already logged in, redirect to dashboard
if (isset($_SESSION['user_id'])) {
    header('Location: dashboard.php');
    exit;
}
?>
<!DOCTYPE html>
<html lang="en" data-theme="dark">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>CampusP2P — Peer‑to‑Peer Academic Platform</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@300;400;500;600;700;800;900&family=Playfair+Display:ital,wght@0,700;0,800;0,900;1,700&family=JetBrains+Mono:wght@400;500&display=swap" rel="stylesheet">
<link rel="stylesheet" href="assets/css/style.css">
<link rel="stylesheet" href="assets/css/landing.css">
<script src="/campusp2p/assets/js/theme.js"></script>
</head>
<body class="landing-body">

<!-- NAV -->
<nav class="landing-nav">
  <div class="nav-inner">
    <div class="logo">
      <div class="logo-icon">C2</div>
      <span class="logo-text">CampusP2P</span>
    </div>
    <div class="nav-links">
      <a href="#features">Features</a>
      <a href="#stats">Stats</a>
      <a href="auth/login.php" class="btn-ghost">Sign In</a>
      <a href="auth/register.php" class="btn-primary">Get Started</a>
    </div>
    <button class="theme-toggle" onclick="toggleTheme()" style="margin-left:8px;" title="Toggle theme">☀</button>
    <button class="mobile-menu-btn" id="mobileMenuBtn"><button class="mobile-menu-btn" id="mobileMenuBtn">&#9776;</button>#9776;</button>
  </div>
</nav>

<!-- HERO -->
<section class="hero">
  <div class="hero-bg">
    <div class="orb orb-1"></div>
    <div class="orb orb-2"></div>
    <div class="orb orb-3"></div>
    <div class="grid-overlay"></div>
  </div>
  <div class="hero-content">
    <div class="hero-badge">🎓 Academic Excellence Network</div>
    <h1 class="hero-title">
      Peer‑to‑Peer Learning<br>
      <span class="gradient-text">&amp; Activity Rewards</span>
    </h1>
    <p class="hero-sub">
      Connect with verified seniors, access curated study materials, resolve doubts in real‑time,
      and earn points &amp; certificates for every contribution you make to your campus community.
    </p>
    <div class="hero-actions">
      <a href="auth/register.php" class="btn-primary btn-lg">
        <span>Get Started</span>
        <svg width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M5 12h14M12 5l7 7-7 7"/></svg>
      </a>
      <a href="auth/login.php" class="btn-ghost btn-lg">Sign In</a>
    </div>
  </div>
</section>

<!-- STATS STRIP -->
<section class="stats-strip" id="stats">
  <div class="stats-inner">
    <div class="stat-item">
      <div class="stat-num" data-target="2847">0</div>
      <div class="stat-label">Active Students</div>
    </div>
    <div class="stat-divider"></div>
    <div class="stat-item">
      <div class="stat-num" data-target="1243">0</div>
      <div class="stat-label">Study Materials</div>
    </div>
    <div class="stat-divider"></div>

    <div class="stat-item">
      <div class="stat-num" data-target="94">0</div>
      <div class="stat-label">% Doubt Resolution</div>
    </div>
  </div>
</section>

<!-- FEATURES -->
<section class="features" id="features">
  <div class="section-header">
    <div class="section-tag">Platform Features</div>
    <h2 class="section-title">Everything you need to excel</h2>
    <p class="section-sub">Built for students, powered by peers, verified by faculty.</p>
  </div>
  <div class="features-grid">
    <?php
    $features = [
      ['icon'=>'📚','title'=>'Verified Materials','desc'=>'Faculty-verified study materials, notes, and resources curated by top seniors.','color'=>'blue'],
      ['icon'=>'💬','title'=>'Doubt Resolution','desc'=>'Ask questions, get answers from seniors in real‑time with escalation to faculty.','color'=>'green'],
      ['icon'=>'🏆','title'=>'Points & Rewards','desc'=>'Earn points for every contribution — uploads, answers, and verifications.','color'=>'orange'],
      ['icon'=>'🎓','title'=>'Certificates','desc'=>'Auto-generated certificates for milestones, contributions, and achievements.','color'=>'pink'],
      ['icon'=>'✅','title'=>'Faculty Verification','desc'=>'All content reviewed and approved by department faculty ensuring quality.','color'=>'teal'],
    ];
    foreach($features as $f): ?>
    <div class="feature-card feature-<?= $f['color'] ?>">
      <div class="feature-icon"><?= $f['icon'] ?></div>
      <h3><?= $f['title'] ?></h3>
      <p><?= $f['desc'] ?></p>
    </div>
    <?php endforeach; ?>
  </div>
</section>

<!-- ROLE PREVIEW -->
<section class="role-preview">
  <div class="section-header">
    <div class="section-tag">Role-Based Dashboards</div>
    <h2 class="section-title">Tailored for every user</h2>
  </div>
  <div class="roles-grid">
    <div class="role-card">
      <div class="role-badge junior">Junior</div>
      <h3>Learn & Grow</h3>
      <ul>
        <li>✦ Access verified study materials</li>
        <li>✦ Ask doubts, get answers fast</li>

        <li>✦ Earn reward points</li>
      </ul>
    </div>
    <div class="role-card role-featured">
      <div class="role-badge senior">Senior</div>
      <h3>Teach & Earn</h3>
      <ul>
        <li>✦ Upload study materials</li>
        <li>✦ Solve junior doubts</li>
        <li>✦ Earn certificates</li>
      </ul>
    </div>
    <div class="role-card">
      <div class="role-badge faculty">Faculty</div>
      <h3>Monitor & Manage</h3>
      <ul>
        <li>✦ Review and approve materials</li>
        <li>✦ Resolve escalated doubts</li>
        <li>✦ Monitor platform analytics</li>
      </ul>
    </div>
  </div>
</section>

<!-- CTA -->
<section class="cta-section">
  <div class="cta-inner">
    <h2>Ready to transform your learning?</h2>
    <p>Join thousands of students already building a better campus community.</p>
    <a href="auth/register.php" class="btn-primary btn-lg">Join CampusP2P Free →</a>
  </div>
</section>

<!-- FOOTER -->
<footer class="landing-footer">
  <div class="logo">
    <div class="logo-icon">C2</div>
    <span class="logo-text">CampusP2P</span>
  </div>
  <p>© <?= date('Y') ?> CampusP2P. Built for students, by students.</p>
</footer>

<script src="assets/js/landing.js"></script>
</body>
</html>

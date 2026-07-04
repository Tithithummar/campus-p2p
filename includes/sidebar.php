<?php
// includes/sidebar.php
$user = currentUser();
$role = $user['role'] ?? 'junior';

$navItems = [
  'all' => [
    ['icon'=>'🏠','label'=>'Dashboard','href'=>'/campusp2p/dashboard.php','key'=>'dashboard'],
    ['icon'=>'📚','label'=>'Materials','href'=>'/campusp2p/materials.php','key'=>'materials'],
  ],
  'junior' => [
    ['icon'=>'❓','label'=>'Ask a Doubt','href'=>'/campusp2p/doubts/ask.php','key'=>'ask'],
    ['icon'=>'🏆','label'=>'My Points','href'=>'/campusp2p/points.php','key'=>'points'],
  ],
  'senior' => [
    ['icon'=>'💬','label'=>'Solve Doubts','href'=>'/campusp2p/doubts/solve.php','key'=>'solve'],
    ['icon'=>'📤','label'=>'My Uploads','href'=>'/campusp2p/uploads.php','key'=>'uploads'],
    ['icon'=>'🏆','label'=>'My Points','href'=>'/campusp2p/points.php','key'=>'points'],
    ['icon'=>'🎓','label'=>'Certificates','href'=>'/campusp2p/certificates.php','key'=>'certs'],
  ],
  'faculty' => [
    ['icon'=>'✅','label'=>'Approvals','href'=>'/campusp2p/faculty/approvals.php','key'=>'approvals'],
    ['icon'=>'⚡','label'=>'Escalated Doubts','href'=>'/campusp2p/faculty/escalated.php','key'=>'escalated'],
    ['icon'=>'📊','label'=>'Analytics','href'=>'/campusp2p/faculty/analytics.php','key'=>'analytics'],
    ['icon'=>'👥','label'=>'Manage Users','href'=>'/campusp2p/faculty/users.php','key'=>'users'],
  ],
];

$currentPage = $currentPage ?? 'dashboard';
?>

<aside class="sidebar" id="sidebar">
  <div class="sidebar-glow"></div>

  <!-- HEADER -->
  <div class="sidebar-header">
    <a href="/campusp2p/index.php" class="sidebar-logo">
      <div class="logo-icon">C2</div>
      <span class="logo-text">CampusP2P</span>
    </a>

    <div class="sidebar-user">
      <div class="user-avatar"><?= avatarLetter($user['name'] ?? 'U') ?></div>
      <div class="user-info">
        <div class="user-name"><?= sanitize($user['name'] ?? 'User') ?></div>
        <div class="user-role-wrap">
          <span class="badge badge-<?= $role ?>"><?= ucfirst($role) ?></span>
        </div>
      </div>
    </div>
  </div>

  <!-- NAV -->
  <nav class="sidebar-nav">
    <!-- Common -->
    <div class="nav-section">
      <div class="nav-section-label">Main</div>
      <?php foreach($navItems['all'] as $item): ?>
      <a href="<?= $item['href'] ?>" class="nav-item <?= $currentPage === $item['key'] ? 'active' : '' ?>">
        <span class="nav-icon"><?= $item['icon'] ?></span>
        <span><?= $item['label'] ?></span>
      </a>
      <?php endforeach; ?>
    </div>

    <!-- Role-specific -->
    <?php if(!empty($navItems[$role])): ?>
    <div class="nav-section" style="margin-top:8px;">
      <div class="nav-section-label"><?= ucfirst($role) ?> Menu</div>
      <?php foreach($navItems[$role] as $item): ?>
      <a href="<?= $item['href'] ?>" class="nav-item <?= $currentPage === $item['key'] ? 'active' : '' ?>">
        <span class="nav-icon"><?= $item['icon'] ?></span>
        <span><?= $item['label'] ?></span>
        <?php if(!empty($item['badge'])): ?>
        <span class="nav-badge"><?= $item['badge'] ?></span>
        <?php endif; ?>
      </a>
      <?php endforeach; ?>
    </div>
    <?php endif; ?>

    <!-- Settings always shown -->
    <div class="nav-section" style="margin-top:8px;">
      <div class="nav-section-label">Account</div>
      <a href="/campusp2p/settings.php" class="nav-item <?= $currentPage === 'settings' ? 'active' : '' ?>">
        <span class="nav-icon">⚙️</span>
        <span>Settings</span>
      </a>
    </div>
  </nav>

  <!-- FOOTER -->
  <div class="sidebar-footer">
    <!-- removed point summary for seniors per request -->
    <a href="/campusp2p/auth/logout.php" class="nav-item" style="color:var(--red)">
      <span class="nav-icon">🚪</span>
      <span>Sign Out</span>
    </a>
  </div>
</aside>
<div class="sidebar-overlay" id="sidebarOverlay"></div>

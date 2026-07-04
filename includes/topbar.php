<?php
// includes/topbar.php
$user = currentUser();
$pageTitle = $pageTitle ?? 'Dashboard';
?>
<header class="topbar">
  <button class="topbar-icon-btn sidebar-toggle" id="sidebarToggle" style="display:none;">☰</button>

  <div class="topbar-pill">
    <span style="opacity:0.4;font-size:13px;">⌕</span>
    <input type="text" placeholder="Search materials, doubts…" id="globalSearch">
  </div>

  <div class="topbar-right">
    <button class="theme-toggle" aria-pressed="false" aria-label="Toggle theme" title="Toggle theme">☀</button>
    
    <a href="/campusp2p/settings.php" class="topbar-icon-btn" title="Settings">⚙</a>
    <div class="user-avatar" style="cursor:pointer;width:34px;height:34px;font-size:13px;" title="<?= sanitize($user['name'] ?? '') ?>">
      <?= avatarLetter($user['name'] ?? 'U') ?>
    </div>
  </div>
</header>

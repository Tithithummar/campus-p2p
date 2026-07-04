<?php
session_start();
require_once __DIR__ . '/../config/config.php';
requireLogin();
requireRole('faculty');

$db = getDB();
$user = currentUser();

$currentPage = 'analytics';
$pageTitle = 'Analytics';
?>
<!DOCTYPE html>
<html lang="en" data-theme="dark">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Analytics — CampusP2P</title>
<link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700;800&family=Playfair+Display:wght@700;800;900&family=JetBrains+Mono:wght@400;500&display=swap" rel="stylesheet">
<link rel="stylesheet" href="/campusp2p/assets/css/style.css">
<link rel="stylesheet" href="/campusp2p/assets/css/dashboard.css">
<script src="/campusp2p/assets/js/theme.js"></script>
</head>
<body>
<div class="app-layout">
  <?php include __DIR__ . '/../includes/sidebar.php'; ?>
  <div class="main-area">
    <?php include __DIR__ . '/../includes/topbar.php'; ?>
    <main class="page-content">
      <?= flash() ?>
      <div class="page-header">
        <h1 class="page-title">📊 Analytics</h1>
        <p class="page-sub">Platform performance and engagement metrics</p>
      </div>

      <div class="empty-state" style="background:var(--bg-card);border:1px solid var(--border-subtle);border-radius:var(--radius-lg);padding:60px 20px;">
        <div class="empty-icon">📈</div>
        <div class="empty-title">Analytics coming soon</div>
        <div class="empty-desc">Detailed platform analytics will be available here</div>
      </div>
    </main>
  </div>
</div>
<script src="/campusp2p/assets/js/app.js"></script>
</body>
</html>

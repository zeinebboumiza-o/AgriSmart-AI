<?php
/**
 * Layout de l'espace connecté. Attend : $title, $content, $space (farmer|admin|specialist),
 * $currentUser (UserModel), $unread (int), $flashes.
 * Les trois espaces sont visuellement distincts (workshop 6.2).
 */
$navAll = require __DIR__ . '/../partials/nav.php';
$items = array_filter($navAll[$space] ?? [], fn($i) => route_exists($i[0]));
$spaceLabel = ['farmer' => 'ESPACE AGRICULTEUR', 'admin' => 'BACKOFFICE', 'specialist' => 'ESPACE SPÉCIALISTE'][$space] ?? '';
$activeAction = $_GET['action'] ?? '';
?><!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= e($title ?? 'AgriSmart AI') ?> · AgriSmart AI</title>
<link rel="icon" type="image/svg+xml" href="<?= e(asset('img/logo.svg')) ?>">
<link rel="stylesheet" href="<?= e(asset('css/app.css')) ?>">
<script src="<?= e(asset('js/app.js')) ?>" defer></script>
</head>
<body class="app space-<?= e($space) ?>">
<?php require __DIR__ . '/../partials/icons.php'; ?>
<div class="shell">
  <aside class="sidebar" id="sidebar">
    <a class="brand brand-light" href="<?= e(url(home_action_for_role($_SESSION['role'] ?? 'agriculteur'))) ?>">
      <img src="<?= e(asset('img/logo.svg')) ?>" alt="" width="36" height="36">
      <span class="brand-name">AgriSmart<small><?= $space === 'admin' ? 'Administration' : ($space === 'specialist' ? 'Spécialiste' : 'Mon exploitation') ?></small></span>
    </a>
    <nav aria-label="Navigation de l'espace">
      <?php foreach ($items as [$act, $label, $icon]): ?>
        <a href="<?= e(url($act)) ?>" class="<?= $activeAction === $act ? 'active' : '' ?>">
          <svg class="ico"><use href="#i-<?= e($icon) ?>"/></svg><span><?= e($label) ?></span>
        </a>
      <?php endforeach; ?>
    </nav>
    <div class="sidebar-foot">
      <div class="who"><?= e($currentUser ? $currentUser->getFullName() : '') ?></div>
      <div class="role-tag"><?= e(role_label($_SESSION['role'] ?? '')) ?></div>
      <a class="logout" href="<?= e(url('logout')) ?>"><svg class="ico"><use href="#i-logout"/></svg> Déconnexion</a>
    </div>
  </aside>
  <div class="main">
    <header class="topbar">
      <button class="menu-toggle" type="button" aria-label="Menu" data-toggle="#sidebar">☰</button>
      <h1><?= e($title ?? '') ?></h1>
      <div class="topbar-right">
        <span class="space-tag"><?= e($spaceLabel) ?></span>
        <a class="bell" href="<?= e(url('notifications')) ?>" title="Notifications" aria-label="Notifications"><svg class="ico"><use href="#i-bell"/></svg><?php if (!empty($unread)): ?><b><?= (int) $unread ?></b><?php endif; ?></a>
      </div>
    </header>
    <div class="content">
      <?php foreach (($flashes ?? []) as $f): ?><div class="alert alert-<?= e($f['type']) ?>"><?= e($f['message']) ?></div><?php endforeach; ?>
      <?= $content ?>
    </div>
  </div>
</div>
</body>
</html>

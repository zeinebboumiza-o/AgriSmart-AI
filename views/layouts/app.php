<?php
$navAll = require __DIR__ . '/../partials/nav.php';
$items = array_filter($navAll[$space] ?? [], fn($i) => route_exists($i[0]));
$activeAction = $_GET['action'] ?? '';
$role = $_SESSION['role'] ?? 'agriculteur';
$fullName = $currentUser ? $currentUser->getFullName() : '';
$firstName = $currentUser ? ($currentUser->getPrenom() ?: $currentUser->getUsername()) : '';
$badges = $navBadges ?? [];

$parent = [
    'exploitation_show' => 'exploitations', 'exploitation_create' => 'exploitations', 'exploitation_edit' => 'exploitations',
    'consultation_show' => 'consultations', 'consultation_create' => 'consultations',
    'expert_request' => 'expert_requests', 'agri_farmer' => 'agri_data',
    'user_show' => 'users', 'user_create' => 'users', 'user_edit' => 'users',
    'admin_exploitation' => 'admin_exploitations', 'admin_consultation' => 'admin_consultations',
    'observation_show' => 'observations', 'observation_create' => 'observations', 'observation_edit' => 'observations',
    'expert_observation' => 'expert_observations', 'conseil_edit' => 'expert_observations', 'admin_observation' => 'admin_observations', 'admin_observation_create' => 'admin_observations', 'admin_observation_edit' => 'admin_observations', 'admin_conseil_edit' => 'admin_observations',
][$activeAction] ?? $activeAction;
$search = ['admin' => ['users', 'Rechercher un utilisateur, un e-mail…'], 'specialist' => ['expert_requests', 'Rechercher une demande…']][$space] ?? null;
?><!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= e($title ?? 'AgriSmart AI') ?> · AgriSmart AI</title>
<meta name="theme-color" content="#1f4a2b">
<link rel="icon" type="image/svg+xml" href="<?= e(asset('img/logo.svg')) ?>">
<link rel="preload" href="<?= e(asset('fonts/dmsans-var.woff')) ?>" as="font" type="font/woff" crossorigin>
<link rel="stylesheet" href="<?= e(asset('css/app.css')) ?>">
<script src="<?= e(asset('js/app.js')) ?>" defer></script>
</head>
<body class="app space-<?= e($space) ?>">
<?php require __DIR__ . '/../partials/icons.php'; ?>
<?php if ($space === 'farmer'): ?>

<header class="topnav">
  <div class="topnav-row">
    <a class="brand" href="<?= e(url('dashboard')) ?>"><span class="app-mark"><?= lp_mark() ?></span><span class="brand-name">AgriSmart <b>IA</b></span></a>
    <nav class="pills" aria-label="Navigation de l'espace">
      <?php foreach ($items as [$act, $label, $icon]): ?>
        <a class="pill-link <?= $parent === $act ? 'active' : '' ?>" href="<?= e(url($act)) ?>"<?= $parent === $act ? ' aria-current="page"' : '' ?>><svg class="ico"><use href="#i-<?= e($icon) ?>"/></svg><?= e($label) ?><?php if (!empty($badges[$act])): ?> <span class="badge badge-gold plain"><?= (int) $badges[$act] ?></span><?php endif; ?></a>
      <?php endforeach; ?>
    </nav>
    <div class="topnav-right">
      <a class="icon-btn bell" href="<?= e(url('notifications')) ?>" title="Notifications" aria-label="Notifications"><svg class="ico"><use href="#i-bell"/></svg><?php if (!empty($unread)): ?><b><?= (int) $unread ?></b><?php endif; ?></a>
      <details class="profile-menu">
        <summary><span class="av"><?= e(initial($fullName ?: 'A')) ?></span><span class="pm-name"><b><?= e($firstName) ?></b><span><?= e(role_label($role)) ?></span></span><svg class="ico"><use href="#i-chevron"/></svg></summary>
        <div class="pm-pop">
          <div class="pm-head"><span class="av"><?= e(initial($fullName ?: 'A')) ?></span><div><b><?= e($fullName) ?></b><span><?= e($currentUser ? $currentUser->getEmail() : '') ?></span></div></div>
          <a href="<?= e(url('profil')) ?>"><svg class="ico"><use href="#i-user"/></svg>Mon profil</a>
          <a href="<?= e(url('notifications')) ?>"><svg class="ico"><use href="#i-bell"/></svg>Notifications</a>
          <a href="<?= e(url('home')) ?>"><svg class="ico"><use href="#i-home"/></svg>Site public</a>
          <hr><a class="danger" href="<?= e(url('logout')) ?>"><svg class="ico"><use href="#i-logout"/></svg>Déconnexion</a>
        </div>
      </details>
    </div>
  </div>
</header>
<main class="farmer-main">
  <?php foreach (($flashes ?? []) as $f): ?><div class="alert alert-<?= e($f['type']) ?>"><?= e($f['message']) ?></div><?php endforeach; ?>
  <?php if (!in_array($activeAction, ['dashboard', ''], true)): ?>
    <div class="page-head"><div><div class="crumbs"><a href="<?= e(url('dashboard')) ?>">Accueil</a><span>/</span><span><?= e($title ?? '') ?></span></div><h1><?= e($title ?? '') ?></h1></div></div>
  <?php endif; ?>
  <?= $content ?>
</main>
<?php else: ?>

<div class="shell">
  <aside class="sidebar" id="sidebar" aria-label="Menu principal">
    <a class="brand" href="<?= e(url(home_action_for_role($role))) ?>">
      <span class="app-mark"><?= lp_mark() ?></span>
      <span class="brand-name"><span>AgriSmart <b>IA</b></span><small><?= $space === 'admin' ? 'Administration' : 'Espace expert' ?></small></span>
    </a>
    <div class="side-label">Menu</div>
    <nav aria-label="Navigation de l'espace">
      <?php foreach ($items as [$act, $label, $icon]): ?>
        <a href="<?= e(url($act)) ?>" class="<?= $parent === $act ? 'active' : '' ?>"<?= $parent === $act ? ' aria-current="page"' : '' ?>>
          <svg class="ico"><use href="#i-<?= e($icon) ?>"/></svg><span><?= e($label) ?></span><?php if (!empty($badges[$act])): ?><span class="n"><?= (int) $badges[$act] ?></span><?php endif; ?>
        </a>
      <?php endforeach; ?>
    </nav>
    <div class="side-card" style="margin-top:22px">
      <span class="sc-ico"><svg class="ico"><use href="#i-leaf"/></svg></span>
      <b>AgriSmart AI</b>
      <p><?= $space === 'admin' ? 'Ensemble pour une agriculture durable.' : 'Vos conseils font pousser l\'avenir.' ?></p>
      <svg class="landscape" viewBox="0 0 240 84" preserveAspectRatio="none" aria-hidden="true">
        <defs><linearGradient id="sky" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#e6f1db" stop-opacity="0"/><stop offset="1" stop-color="#d5e9c4"/></linearGradient></defs>
        <rect width="240" height="84" fill="url(#sky)"/>
        <path d="M0 52 C40 30 70 34 104 46 S170 28 240 40 V84 H0Z" fill="#b9d89f"/>
        <path d="M0 64 C50 48 92 56 130 62 S200 50 240 56 V84 H0Z" fill="#8cbf6a"/>
        <path d="M0 74 C60 66 120 72 160 74 S220 68 240 70 V84 H0Z" fill="#5f9e47"/>
        <g fill="#3f7a3a"><circle cx="40" cy="50" r="7"/><rect x="39" y="52" width="2" height="9" fill="#6b4a2a"/><circle cx="196" cy="44" r="8"/><rect x="195" y="47" width="2" height="10" fill="#6b4a2a"/><circle cx="212" cy="49" r="5"/></g>
        <circle cx="186" cy="18" r="9" fill="#f6d27a" opacity=".85"/>
      </svg>
    </div>
    <a class="side-logout" href="<?= e(url('logout')) ?>"><svg class="ico"><use href="#i-logout"/></svg>Déconnexion</a>
  </aside>
  <div class="main">
    <header class="topbar">
      <button class="menu-toggle icon-btn" type="button" aria-label="Menu" data-toggle="#sidebar"><svg class="ico"><use href="#i-menu"/></svg></button>
      <?php if ($search && route_exists($search[0])): ?>
      <form class="search" method="GET" action="<?= e(url($search[0])) ?>" role="search">
        <input type="hidden" name="action" value="<?= e($search[0]) ?>">
        <svg class="ico"><use href="#i-search"/></svg>
        <input type="search" name="q" maxlength="100" placeholder="<?= e($search[1]) ?>" aria-label="Rechercher" value="<?= e(is_string($_GET['q'] ?? null) && $activeAction === $search[0] ? $_GET['q'] : '') ?>">
        <kbd>/</kbd>
      </form>
      <?php endif; ?>
      <div class="topbar-right">
        <a class="icon-btn bell" href="<?= e(url('notifications')) ?>" title="Notifications" aria-label="Notifications"><svg class="ico"><use href="#i-bell"/></svg><?php if (!empty($unread)): ?><b><?= (int) $unread ?></b><?php endif; ?></a>
        <details class="profile-menu">
          <summary><span class="av r-<?= e($role) ?>"><?= e(initial($fullName ?: 'A')) ?></span><span class="pm-name"><b><?= e($fullName) ?></b><span><?= e(role_label($role)) ?></span></span><svg class="ico"><use href="#i-chevron"/></svg></summary>
          <div class="pm-pop">
            <div class="pm-head"><span class="av r-<?= e($role) ?>"><?= e(initial($fullName ?: 'A')) ?></span><div><b><?= e($fullName) ?></b><span><?= e($currentUser ? $currentUser->getEmail() : '') ?></span></div></div>
            <a href="<?= e(url('profil')) ?>"><svg class="ico"><use href="#i-user"/></svg>Mon profil</a>
            <?php if ($space === 'specialist'): ?><a href="<?= e(url('specialist_profile')) ?>"><svg class="ico"><use href="#i-expert"/></svg>Profil professionnel</a><?php endif; ?>
            <a href="<?= e(url('notifications')) ?>"><svg class="ico"><use href="#i-bell"/></svg>Notifications<?php if (!empty($unread)): ?> <span class="badge badge-gold plain" style="margin-left:auto"><?= (int) $unread ?></span><?php endif; ?></a>
            <?php if ($space === 'admin' && route_exists('admin_settings')): ?><a href="<?= e(url('admin_settings')) ?>"><svg class="ico"><use href="#i-cog"/></svg>Paramètres</a><?php endif; ?>
            <a href="<?= e(url('home')) ?>"><svg class="ico"><use href="#i-home"/></svg>Site public</a>
            <hr><a class="danger" href="<?= e(url('logout')) ?>"><svg class="ico"><use href="#i-logout"/></svg>Déconnexion</a>
          </div>
        </details>
      </div>
    </header>
    <div class="content">
      <?php foreach (($flashes ?? []) as $f): ?><div class="alert alert-<?= e($f['type']) ?>"><?= e($f['message']) ?></div><?php endforeach; ?>
      <?php if (!in_array($activeAction, ['admin', 'specialist'], true)): ?>
        <div class="page-head"><div><div class="crumbs"><a href="<?= e(url(home_action_for_role($role))) ?>">Tableau de bord</a><span>/</span><span><?= e($title ?? '') ?></span></div><h1><?= e($title ?? '') ?></h1></div></div>
      <?php endif; ?>
      <?= $content ?>
    </div>
  </div>
</div>
<?php endif; ?>
</body>
</html>

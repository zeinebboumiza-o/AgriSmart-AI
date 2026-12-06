<?php require_once __DIR__ . '/../../config/config.php'; ?>
<?php
$currentPage = $currentPage ?? '';
$nomUtilisateur = !empty($nomUtilisateur) ? $nomUtilisateur : 'Admin';
$__nav = [
    ['dashboard', 'dashboard.php',     'grid',     'Tableau de bord'],
    ['activite',  'listActivite.php',  'calendar', 'Activités'],
    ['ressource', 'listRessource.php', 'flask',    'Ressources'],
    ['recolte',   'listRecolte.php',   'sprout',   'Récoltes'],
];
?><!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= h($title ?? 'AgriSmart IA') ?> · AgriSmart AI</title>
<meta name="theme-color" content="#1f4a2b">
<base href="<?= h(m3_base_url() . 'View/BackOffice/') ?>">
<link rel="icon" type="image/svg+xml" href="../../assets/img/logo.svg">
<link rel="preload" href="../../assets/fonts/dmsans-var.woff" as="font" type="font/woff" crossorigin>
<link rel="stylesheet" href="../../assets/css/app.css">
<link rel="stylesheet" href="../../assets/css/m3.css">
<script src="../../assets/js/app.js" defer></script>
</head>
<body class="app space-admin">
<?php require __DIR__ . '/../partials/icons.php'; ?>

<div class="shell">
  <aside class="sidebar" id="sidebar" aria-label="Menu principal">
    <a class="brand" href="dashboard.php">
      <span class="app-mark"><?= lp_mark() ?></span>
      <span class="brand-name"><span>AgriSmart <b>IA</b></span><small>Administration</small></span>
    </a>
    <div class="side-label">Menu</div>
    <nav aria-label="Navigation de l'espace">
      <?php foreach ($__nav as [$k, $href, $ic, $label]): ?>
        <a href="<?= $href ?>" class="<?= $currentPage === $k ? 'active' : '' ?>"<?= $currentPage === $k ? ' aria-current="page"' : '' ?>>
          <?= ico($ic) ?><span><?= h($label) ?></span>
        </a>
      <?php endforeach; ?>
    </nav>
    <div class="side-card" style="margin-top:22px">
      <span class="sc-ico"><?= ico('leaf') ?></span>
      <b>AgriSmart AI</b>
      <p>Ensemble pour une agriculture durable.</p>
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
    <a class="side-logout" href="../FrontOffice/index.php"><?= ico('logout') ?>Espace agriculteur</a>
  </aside>
  <div class="main">
    <header class="topbar">
      <button class="menu-toggle icon-btn" type="button" aria-label="Menu" data-toggle="#sidebar"><?= ico('menu') ?></button>
      <div class="topbar-right">
        <a class="icon-btn bell" href="listActivite.php" title="Activités" aria-label="Activités"><?= ico('bell') ?></a>
        <details class="profile-menu">
          <summary><span class="av r-admin"><?= h(initiale($nomUtilisateur)) ?></span><span class="pm-name"><b><?= h($nomUtilisateur) ?></b><span>Administrateur</span></span><?= ico('chevron') ?></summary>
          <div class="pm-pop">
            <div class="pm-head"><span class="av r-admin"><?= h(initiale($nomUtilisateur)) ?></span><div><b><?= h($nomUtilisateur) ?></b><span>Espace administration</span></div></div>
            <a href="dashboard.php"><?= ico('grid') ?>Tableau de bord</a>
            <a href="../FrontOffice/index.php"><?= ico('home') ?>Espace agriculteur</a>
          </div>
        </details>
      </div>
    </header>
    <div class="content">
      <?php if ($currentPage !== 'dashboard'): ?>
        <div class="page-head"><div><div class="crumbs"><a href="dashboard.php">Tableau de bord</a><span>/</span><span><?= h($title ?? '') ?></span></div><h1><?= h($title ?? '') ?></h1></div></div>
      <?php endif; ?>

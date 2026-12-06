<?php require_once __DIR__ . '/../../config/config.php'; ?>
<?php
$currentPage = $currentPage ?? '';
$nomUtilisateur = !empty($nomUtilisateur) ? $nomUtilisateur : 'Karim';
$badgeActivites = 0;
try {
    require_once __DIR__ . '/../../Controller/ActiviteController.php';
    $__today = date('Y-m-d');
    foreach ((new ActiviteController())->liste() as $__a) {
        if (($__a['date_prevue'] ?? '') >= $__today && ($__a['statut'] ?? '') !== 'Terminée') { $badgeActivites++; }
    }
} catch (Throwable $e) { $badgeActivites = 0; }
$__nav = [
    ['accueil',   'index.php',        'home',     'Accueil'],
    ['activites', 'mesActivites.php', 'calendar', 'Mes activités'],
    ['ressources','mesRessources.php','flask',    'Mes ressources'],
    ['recoltes',  'mesRecoltes.php',  'sprout',   'Mes récoltes'],
];
?><!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= h($title ?? 'AgriSmart IA') ?> · AgriSmart AI</title>
<meta name="theme-color" content="#1f4a2b">
<base href="<?= h(m3_base_url() . 'View/FrontOffice/') ?>">
<link rel="icon" type="image/svg+xml" href="../../assets/img/logo.svg">
<link rel="preload" href="../../assets/fonts/dmsans-var.woff" as="font" type="font/woff" crossorigin>
<link rel="stylesheet" href="../../assets/css/app.css">
<link rel="stylesheet" href="../../assets/css/m3.css">
<script src="../../assets/js/app.js" defer></script>
</head>
<body class="app space-farmer">
<?php require __DIR__ . '/../partials/icons.php'; ?>

<header class="topnav">
  <div class="topnav-row">
    <a class="brand" href="index.php"><span class="app-mark"><?= lp_mark() ?></span><span class="brand-name">AgriSmart <b>IA</b></span></a>
    <nav class="pills" aria-label="Navigation de l'espace">
      <?php foreach ($__nav as [$k, $href, $ic, $label]): ?>
        <a class="pill-link <?= $currentPage === $k ? 'active' : '' ?>" href="<?= $href ?>"<?= $currentPage === $k ? ' aria-current="page"' : '' ?>><?= ico($ic) ?><?= h($label) ?><?php if ($k === 'activites' && $badgeActivites > 0): ?> <span class="badge badge-gold plain"><?= (int)$badgeActivites ?></span><?php endif; ?></a>
      <?php endforeach; ?>
    </nav>
    <div class="topnav-right">
      <a class="icon-btn bell" href="mesActivites.php" title="Activités à venir" aria-label="Activités à venir"><?= ico('bell') ?><?php if ($badgeActivites > 0): ?><b><?= (int)$badgeActivites ?></b><?php endif; ?></a>
      <details class="profile-menu">
        <summary><span class="av"><?= h(initiale($nomUtilisateur)) ?></span><span class="pm-name"><b><?= h($nomUtilisateur) ?></b><span>Agriculteur</span></span><?= ico('chevron') ?></summary>
        <div class="pm-pop">
          <div class="pm-head"><span class="av"><?= h(initiale($nomUtilisateur)) ?></span><div><b><?= h($nomUtilisateur) ?></b><span>Espace agriculteur</span></div></div>
          <a href="index.php"><?= ico('home') ?>Mon exploitation</a>
          <a href="../BackOffice/dashboard.php"><?= ico('shield') ?>Espace administration</a>
        </div>
      </details>
    </div>
  </div>
</header>
<main class="farmer-main">
  <?php if ($currentPage !== 'accueil'): ?>
    <div class="page-head"><div><div class="crumbs"><a href="index.php">Accueil</a><span>/</span><span><?= h($title ?? '') ?></span></div><h1><?= h($title ?? '') ?></h1></div></div>
  <?php endif; ?>

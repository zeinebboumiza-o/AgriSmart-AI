<?php
$logged = BaseController::isAuthenticated();
$act = $_GET['action'] ?? 'home';
$isAuth = in_array($act, ['login', 'register', 'forgot', 'reset'], true);
?><!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= e($title ?? 'AgriSmart IA') ?></title>
<meta name="description" content="AgriSmart IA rassemble vos terres, vos cultures, votre eau et la santé de vos plantes, et vous met en relation avec des experts agricoles.">
<meta name="theme-color" content="#0d3b22">
<link rel="icon" type="image/svg+xml" href="<?= e(asset('img/logo.svg')) ?>">
<link rel="preload" href="<?= e(asset('fonts/cardo-bold.woff')) ?>" as="font" type="font/woff" crossorigin>
<link rel="stylesheet" href="<?= e(asset('css/app.css')) ?>">
<link rel="stylesheet" href="<?= e(asset('css/landing.css')) ?>">
<script src="<?= e(asset('js/app.js')) ?>" defer></script>
</head>
<body class="lp public page-<?= e($act) ?>">
<?php require __DIR__ . '/../partials/icons.php'; ?>
<?php if ($isAuth): ?>
<?php foreach (($flashes ?? []) as $f): ?><div class="alert alert-<?= e($f['type']) ?>" style="position:fixed;top:16px;right:16px;z-index:90;max-width:420px"><?= e($f['message']) ?></div><?php endforeach; ?>
<main><?= $content ?></main>
<?php else: ?>
<div class="lp-bg">
<header class="lp-nav">
  <a class="lp-logo" href="<?= e(url('home')) ?>"><span class="mark"><?= lp_mark() ?></span>AgriSmart <b>IA</b></a>
  <nav class="lp-links" id="lp-links" aria-label="Navigation principale">
    <a href="<?= e(url('home')) ?>#fonctionnalites">Fonctionnalités</a>
    <a href="<?= e(url('home')) ?>#fonctionnement">Comment ça marche</a>
    <a href="<?= e(url('home')) ?>#ia">IA</a>
    <a href="<?= e(url('home')) ?>#avantages">Avantages</a>
  </nav>
  <div class="lp-actions">
    <?php if ($logged): ?>
      <a class="lp-login" href="<?= e(url('logout')) ?>">Déconnexion</a>
      <a class="lp-btn lp-btn-dark lp-btn-sm" href="<?= e(url(home_action_for_role($_SESSION['role'] ?? 'agriculteur'))) ?>">Mon espace <svg class="ico"><use href="#i-arrow"/></svg></a>
    <?php else: ?>
      <a class="lp-login" href="<?= e(url('login')) ?>">Se connecter</a>
      <a class="lp-btn lp-btn-dark lp-btn-sm" href="<?= e(url('register')) ?>">Commencer <svg class="ico"><use href="#i-arrow"/></svg></a>
    <?php endif; ?>
  </div>
  <button class="lp-burger" type="button" aria-label="Ouvrir le menu" aria-expanded="false" data-toggle="#lp-links"><svg class="ico"><use href="#i-menu"/></svg></button>
</header>
<?php if (!empty($flashes)): ?><div class="lp-wrap" style="padding-top:14px"><?php foreach ($flashes as $f): ?><div class="alert alert-<?= e($f['type']) ?>"><?= e($f['message']) ?></div><?php endforeach; ?></div><?php endif; ?>
<main><?= $content ?></main>
<footer class="lp-footer">
  <div class="lp-wrap lp-footer-grid">
    <div>
      <a class="lp-logo" href="<?= e(url('home')) ?>"><span class="mark"><?= lp_mark() ?></span>AgriSmart <b>IA</b></a>
      <p>Gestion agricole intelligente pour les agriculteurs, les experts et les administrateurs.</p>
    </div>
    <div>
      <h4>Plateforme</h4>
      <a href="<?= e(url('home')) ?>#fonctionnalites">Fonctionnalités</a>
      <a href="<?= e(url('home')) ?>#fonctionnement">Comment ça marche</a>
      <a href="<?= e(url('home')) ?>#ia">IA</a>
      <a href="<?= e(url('home')) ?>#avantages">Avantages</a>
    </div>
    <div>
      <h4>Compte</h4>
      <a href="<?= e(url('login')) ?>">Se connecter</a>
      <a href="<?= e(url('register')) ?>">Créer un compte</a>
      <a href="<?= e(url('forgot')) ?>">Réinitialiser le mot de passe</a>
    </div>
  </div>
  <div class="lp-copy">© <?= date('Y') ?> AgriSmart AI. Tous droits réservés.</div>
</footer>
</div>
<?php endif; ?>
</body>
</html>

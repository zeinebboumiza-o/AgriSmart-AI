<?php
/** Layout du site public et des pages d'authentification. Attend : $title, $content, $flashes */
$logged = BaseController::isAuthenticated();
?><!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= e($title ?? 'AgriSmart AI') ?></title>
<meta name="description" content="AgriSmart AI : plateforme de gestion agricole intelligente pour les petits et moyens agriculteurs tunisiens.">
<link rel="icon" type="image/svg+xml" href="<?= e(asset('img/logo.svg')) ?>">
<link rel="stylesheet" href="<?= e(asset('css/app.css')) ?>">
<script src="<?= e(asset('js/app.js')) ?>" defer></script>
</head>
<body class="public">
<?php require __DIR__ . '/../partials/icons.php'; ?>
<header class="site-header">
  <div class="wrap header-row">
    <a class="brand" href="<?= e(url('home')) ?>">
      <img src="<?= e(asset('img/logo.svg')) ?>" alt="" width="40" height="40">
      <span class="brand-name"><b class="g">Agri</b><b class="b">Smart</b> <b class="o">AI</b></span>
    </a>
    <button class="menu-toggle" type="button" aria-label="Menu" aria-expanded="false" data-toggle="#main-nav">☰</button>
    <nav id="main-nav" class="main-nav" aria-label="Navigation principale">
      <a href="<?= e(url('home')) ?>#concept">Le concept</a>
      <a href="<?= e(url('home')) ?>#modules">Fonctionnalités</a>
      <a href="<?= e(url('home')) ?>#eau">Agriculture intelligente</a>
      <a href="<?= e(url('home')) ?>#avantages">Avantages</a>
      <?php if ($logged): ?>
        <a class="btn btn-primary" href="<?= e(url(home_action_for_role($_SESSION['role'] ?? 'agriculteur'))) ?>">Mon espace</a>
        <a class="btn btn-ghost" href="<?= e(url('logout')) ?>">Déconnexion</a>
      <?php else: ?>
        <a class="btn btn-ghost" href="<?= e(url('login')) ?>">Connexion</a>
        <a class="btn btn-gold" href="<?= e(url('register')) ?>">Créer un compte</a>
      <?php endif; ?>
    </nav>
  </div>
</header>

<?php if (!empty($flashes)): ?>
  <div class="wrap flash-zone">
    <?php foreach ($flashes as $f): ?><div class="alert alert-<?= e($f['type']) ?>"><?= e($f['message']) ?></div><?php endforeach; ?>
  </div>
<?php endif; ?>

<main><?= $content ?></main>

<footer class="site-footer">
  <div class="wrap footer-grid">
    <div>
      <div class="brand brand-light"><img src="<?= e(asset('img/logo.svg')) ?>" alt="" width="36" height="36"><span class="brand-name">AgriSmart AI</span></div>
      <p class="muted-light">Écouter la terre. Décider mieux. Préserver demain.</p>
    </div>
    <div>
      <h4>Plateforme</h4>
      <a href="<?= e(url('home')) ?>#modules">Fonctionnalités</a>
      <a href="<?= e(url('login')) ?>">Connexion</a>
      <a href="<?= e(url('register')) ?>">Inscription</a>
    </div>
    <div>
      <h4>Projet</h4>
      <p class="muted-light">Équipe KEY UNIT · Projet Technologies Web 2A, ESPRIT.<br>Thématique : transition écologique, agriculture et gestion durable des ressources.</p>
    </div>
  </div>
  <div class="wrap footer-bottom">© <?= date('Y') ?> AgriSmart AI · Une aide à la décision, jamais un diagnostic infaillible.</div>
</footer>
</body>
</html>

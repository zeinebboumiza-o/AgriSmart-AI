<?php /** Attend : $errors, $csrfToken */ ?>
<section class="auth-wrap">
  <div class="auth-card">
    <img class="auth-logo" src="<?= e(asset('img/logo.svg')) ?>" alt="" width="64" height="64">
    <h1>Connexion</h1>
    <p class="muted">Retrouvez votre exploitation en un clic.</p>
    <?php if (!empty($errors)): ?><div class="alert alert-error"><?php foreach ($errors as $er): ?><div><?= e($er) ?></div><?php endforeach; ?></div><?php endif; ?>
    <?php if (!empty($_GET['registered'])): ?><div class="alert alert-success">Compte créé avec succès, vous pouvez vous connecter.</div><?php endif; ?>
    <form method="POST" action="<?= e(url('login')) ?>">
      <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
      <label for="email">Adresse e-mail</label>
      <input type="email" id="email" name="email" required autocomplete="email">
      <label for="password">Mot de passe</label>
      <input type="password" id="password" name="password" required autocomplete="current-password">
      <button type="submit" class="btn btn-primary btn-block">Se connecter</button>
    </form>
    <p class="switch-link"><a href="<?= e(url('forgot')) ?>">Mot de passe oublié ?</a></p>
    <p class="switch-link">Pas encore de compte ? <a href="<?= e(url('register')) ?>">Créer un compte</a></p>
  </div>
</section>

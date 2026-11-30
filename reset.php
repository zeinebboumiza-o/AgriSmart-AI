<section class="auth-wrap">
  <div class="auth-card">
    <h1>Nouveau mot de passe</h1>
    <?php if (!$valid): ?>
      <div class="alert alert-error">Ce lien est invalide ou a expiré.</div>
      <p class="switch-link"><a href="<?= e(url('forgot')) ?>">Demander un nouveau lien</a></p>
    <?php else: ?>
      <?php if (!empty($errors)): ?><div class="alert alert-error"><?php foreach ($errors as $er): ?><div><?= e($er) ?></div><?php endforeach; ?></div><?php endif; ?>
      <form method="POST" action="<?= e(url('reset')) ?>">
        <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
        <input type="hidden" name="token" value="<?= e($token) ?>">
        <label for="password">Nouveau mot de passe (min. 8 caractères)</label>
        <input type="password" id="password" name="password" required autocomplete="new-password">
        <label for="password_confirm">Confirmer</label>
        <input type="password" id="password_confirm" name="password_confirm" required autocomplete="new-password">
        <button type="submit" class="btn btn-primary btn-block">Enregistrer</button>
      </form>
    <?php endif; ?>
  </div>
</section>

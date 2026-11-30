<section class="auth-wrap">
  <div class="auth-card">
    <h1>Mot de passe oublié</h1>
    <?php if (!empty($errors)): ?><div class="alert alert-error"><?php foreach ($errors as $er): ?><div><?= e($er) ?></div><?php endforeach; ?></div><?php endif; ?>
    <?php if ($sent): ?>
      <div class="alert alert-success">Si cette adresse correspond à un compte actif, un lien de réinitialisation valable 1 heure a été envoyé.</div>
    <?php else: ?>
      <p class="muted">Saisissez votre e-mail pour recevoir un lien de réinitialisation.</p>
      <form method="POST" action="<?= e(url('forgot')) ?>">
        <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
        <label for="email">Adresse e-mail</label>
        <input type="email" id="email" name="email" required>
        <button type="submit" class="btn btn-primary btn-block">Envoyer le lien</button>
      </form>
    <?php endif; ?>
    <p class="switch-link"><a href="<?= e(url('login')) ?>">Retour à la connexion</a></p>
  </div>
</section>

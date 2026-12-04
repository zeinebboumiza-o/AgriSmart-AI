<div class="lp-auth">
  <?php require __DIR__ . '/../partials/auth-side.php'; ?>
  <section class="lp-auth-main lp-bg">
    <div class="lp-auth-box lp-auth-card">
      <h1>Mot de passe oublié</h1>
      <p class="sub">Saisissez votre courriel pour recevoir un lien de réinitialisation valable 1 heure.</p>
      <?php if (!empty($errors)): ?><div class="alert alert-error"><?php foreach ($errors as $er): ?><div><?= e($er) ?></div><?php endforeach; ?></div><?php endif; ?>
      <?php if ($sent): ?>
        <div class="alert alert-success"><svg class="ico sm"><use href="#i-check-circle"/></svg><div>Si cette adresse correspond à un compte actif, un lien de réinitialisation valable 1 heure a été envoyé.</div></div>
      <?php else: ?>
        <form method="POST" action="<?= e(url('forgot')) ?>">
          <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
          <label for="email">Courriel</label>
          <input type="email" id="email" name="email" required>
          <button type="submit" class="lp-btn lp-btn-dark lp-submit">Envoyer le lien</button>
        </form>
      <?php endif; ?>
      <p class="lp-switch"><a href="<?= e(url('login')) ?>">← Retour à la connexion</a></p>
    </div>
  </section>
</div>

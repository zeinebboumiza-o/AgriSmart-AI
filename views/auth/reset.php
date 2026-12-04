<div class="lp-auth">
  <?php require __DIR__ . '/../partials/auth-side.php'; ?>
  <section class="lp-auth-main lp-bg">
    <div class="lp-auth-box lp-auth-card">
      <h1>Nouveau mot de passe</h1>
      <?php if (!$valid): ?>
        <div class="alert alert-error">Ce lien est invalide ou a expiré.</div>
        <p class="lp-switch"><a href="<?= e(url('forgot')) ?>">Demander un nouveau lien</a></p>
      <?php else: ?>
        <p class="sub">Choisissez un nouveau mot de passe (8 caractères minimum).</p>
        <?php if (!empty($errors)): ?><div class="alert alert-error"><?php foreach ($errors as $er): ?><div><?= e($er) ?></div><?php endforeach; ?></div><?php endif; ?>
        <form method="POST" action="<?= e(url('reset')) ?>">
          <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
          <input type="hidden" name="token" value="<?= e($token) ?>">
          <label for="password">Nouveau mot de passe</label>
          <input type="password" id="password" name="password" required autocomplete="new-password">
          <label for="password_confirm">Confirmer le mot de passe</label>
          <input type="password" id="password_confirm" name="password_confirm" required autocomplete="new-password">
          <button type="submit" class="lp-btn lp-btn-dark lp-submit">Enregistrer</button>
        </form>
      <?php endif; ?>
    </div>
  </section>
</div>

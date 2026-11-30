<?php /** Attend : $errors, $old, $csrfToken */ $old = $old ?? []; ?>
<section class="auth-wrap">
  <div class="auth-card wide">
    <img class="auth-logo" src="<?= e(asset('img/logo.svg')) ?>" alt="" width="64" height="64">
    <h1>Créer un compte agriculteur</h1>
    <p class="muted">Un seul espace pour toute votre exploitation.</p>
    <?php if (!empty($errors)): ?><div class="alert alert-error"><?php foreach ($errors as $er): ?><div><?= e($er) ?></div><?php endforeach; ?></div><?php endif; ?>
    <form method="POST" action="<?= e(url('register')) ?>">
      <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
      <div class="grid-2">
        <div><label for="prenom">Prénom</label><input type="text" id="prenom" name="prenom" maxlength="80" value="<?= e($old['prenom'] ?? '') ?>"></div>
        <div><label for="nom">Nom</label><input type="text" id="nom" name="nom" maxlength="80" value="<?= e($old['nom'] ?? '') ?>"></div>
      </div>
      <label for="username">Nom d'utilisateur</label>
      <input type="text" id="username" name="username" required maxlength="50" value="<?= e($old['username'] ?? '') ?>">
      <label for="email">Adresse e-mail</label>
      <input type="email" id="email" name="email" required value="<?= e($old['email'] ?? '') ?>">
      <label for="gouvernorat">Gouvernorat</label>
      <select id="gouvernorat" name="gouvernorat">
        <option value="">-- Choisir --</option>
        <?php foreach (tn_governorates() as $g): ?><option value="<?= e($g) ?>" <?= ($old['gouvernorat'] ?? '') === $g ? 'selected' : '' ?>><?= e($g) ?></option><?php endforeach; ?>
      </select>
      <div class="grid-2">
        <div><label for="password">Mot de passe (min. 8 caractères)</label><input type="password" id="password" name="password" required autocomplete="new-password"></div>
        <div><label for="password_confirm">Confirmer</label><input type="password" id="password_confirm" name="password_confirm" required autocomplete="new-password"></div>
      </div>
      <button type="submit" class="btn btn-primary btn-block">Créer mon compte</button>
    </form>
    <p class="switch-link">Déjà inscrit ? <a href="<?= e(url('login')) ?>">Se connecter</a></p>
  </div>
</section>

<div class="two-col">
  <div class="card">
    <h2>Mes informations</h2>
    <?php if ($errors): ?><div class="alert alert-error"><?php foreach ($errors as $er): ?><div><?= e($er) ?></div><?php endforeach; ?></div><?php endif; ?>
    <form method="POST" action="<?= e(url('profil')) ?>">
      <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
      <div class="grid-2">
        <div><label for="prenom">Prénom</label><input type="text" id="prenom" name="prenom" maxlength="80" value="<?= e($old['prenom']) ?>"></div>
        <div><label for="nom">Nom</label><input type="text" id="nom" name="nom" maxlength="80" value="<?= e($old['nom']) ?>"></div>
        <div><label for="username">Nom d'utilisateur</label><input type="text" id="username" name="username" required maxlength="50" value="<?= e($old['username']) ?>"></div>
        <div><label for="email">Adresse e-mail</label><input type="email" id="email" name="email" required maxlength="150" value="<?= e($old['email']) ?>"></div>
        <div><label for="telephone">Téléphone</label><input type="text" id="telephone" name="telephone" maxlength="30" value="<?= e($old['telephone']) ?>"></div>
        <div><label for="gouvernorat">Gouvernorat</label>
          <select id="gouvernorat" name="gouvernorat"><option value="">-- Choisir --</option>
            <?php foreach ($govs as $g): ?><option value="<?= e($g) ?>" <?= $old['gouvernorat'] === $g ? 'selected' : '' ?>><?= e($g) ?></option><?php endforeach; ?></select></div>
        <div><label for="langue">Langue</label>
          <select id="langue" name="langue"><?php foreach (['fr', 'ar'] as $l): ?><option value="<?= e($l) ?>" <?= $old['langue'] === $l ? 'selected' : '' ?>><?= e(lang_label($l)) ?></option><?php endforeach; ?></select></div>
      </div>
      <div class="form-actions"><button type="submit" class="btn btn-primary">Enregistrer</button></div>
    </form>
  </div>
  <div>
    <div class="card">
      <h2>Mon compte</h2>
      <table class="kv">
        <tr><th>Rôle</th><td><span class="badge badge-<?= e($me->getRole()) ?>"><?= e(role_label($me->getRole())) ?></span></td></tr>
        <tr><th>Statut</th><td><span class="badge badge-ok"><?= e(statut_label($me->getStatut())) ?></span></td></tr>
        <tr><th>Membre depuis</th><td><?= e(substr($me->getCreatedAt(), 0, 10)) ?></td></tr>
        <tr><th>Dernière connexion</th><td><?= e($me->getLastLoginAt() ?: '—') ?></td></tr>
      </table>
      <p class="muted small">Votre rôle et votre statut ne peuvent être modifiés que par un administrateur.</p>
    </div>
    <div class="card" style="margin-top:18px">
      <h2>Changer mon mot de passe</h2>
      <?php if ($pwdErrors): ?><div class="alert alert-error"><?php foreach ($pwdErrors as $er): ?><div><?= e($er) ?></div><?php endforeach; ?></div><?php endif; ?>
      <form method="POST" action="<?= e(url('profil_password')) ?>">
        <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
        <label for="current_password">Mot de passe actuel</label><input type="password" id="current_password" name="current_password" required autocomplete="current-password">
        <label for="new_password">Nouveau mot de passe (8 caractères min.)</label><input type="password" id="new_password" name="new_password" required autocomplete="new-password">
        <label for="new_password_confirm">Confirmer</label><input type="password" id="new_password_confirm" name="new_password_confirm" required autocomplete="new-password">
        <div class="form-actions"><button type="submit" class="btn btn-gold">Modifier le mot de passe</button></div>
      </form>
    </div>
  </div>
</div>

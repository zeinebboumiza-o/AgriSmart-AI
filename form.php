<?php
/** Attend : $target (UserModel|null), $old, $errors, $roles, $statuts, $govs, $me, $csrfToken */
$isEdit = $target !== null;
$selfEdit = $isEdit && $target->getId() === $me;
?>
<div class="card form-card">
  <?php if ($errors): ?><div class="alert alert-error"><?php foreach ($errors as $er): ?><div><?= e($er) ?></div><?php endforeach; ?></div><?php endif; ?>
  <form method="POST" action="<?= e($isEdit ? url('user_edit', ['id' => $target->getId()]) : url('user_create')) ?>">
    <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
    <div class="grid-2">
      <div><label for="prenom">Prénom</label><input type="text" id="prenom" name="prenom" maxlength="80" value="<?= e($old['prenom'] ?? '') ?>"></div>
      <div><label for="nom">Nom</label><input type="text" id="nom" name="nom" maxlength="80" value="<?= e($old['nom'] ?? '') ?>"></div>
      <div><label for="username">Nom d'utilisateur *</label><input type="text" id="username" name="username" required maxlength="50" value="<?= e($old['username'] ?? '') ?>"></div>
      <div><label for="email">Adresse e-mail *</label><input type="email" id="email" name="email" required maxlength="150" value="<?= e($old['email'] ?? '') ?>"></div>
      <div><label for="telephone">Téléphone</label><input type="text" id="telephone" name="telephone" maxlength="30" value="<?= e($old['telephone'] ?? '') ?>"></div>
      <div><label for="gouvernorat">Gouvernorat</label>
        <select id="gouvernorat" name="gouvernorat"><option value="">-- Choisir --</option>
          <?php foreach ($govs as $g): ?><option value="<?= e($g) ?>" <?= ($old['gouvernorat'] ?? '') === $g ? 'selected' : '' ?>><?= e($g) ?></option><?php endforeach; ?></select></div>
      <div><label for="role">Rôle *</label>
        <select id="role" name="role"><?php foreach ($roles as $r): ?><option value="<?= e($r) ?>" <?= ($old['role'] ?? '') === $r ? 'selected' : '' ?>><?= e(role_label($r)) ?></option><?php endforeach; ?></select></div>
      <div><label for="statut">Statut *</label>
        <select id="statut" name="statut"><?php foreach ($statuts as $s): ?><option value="<?= e($s) ?>" <?= ($old['statut'] ?? '') === $s ? 'selected' : '' ?>><?= e(statut_label($s)) ?></option><?php endforeach; ?></select></div>
      <div><label for="langue">Langue</label>
        <select id="langue" name="langue"><?php foreach (['fr', 'ar'] as $l): ?><option value="<?= e($l) ?>" <?= ($old['langue'] ?? 'fr') === $l ? 'selected' : '' ?>><?= e(lang_label($l)) ?></option><?php endforeach; ?></select></div>
    </div>
    <?php if ($selfEdit): ?><p class="muted">Vous modifiez votre propre compte : vous ne pouvez pas vous désactiver.</p><?php endif; ?>
    <h3 class="sub">Mot de passe</h3>
    <div class="grid-2">
      <div><label for="password"><?= $isEdit ? 'Nouveau mot de passe (laisser vide pour ne pas changer)' : 'Mot de passe * (8 caractères min.)' ?></label>
        <input type="password" id="password" name="password" autocomplete="new-password" <?= $isEdit ? '' : 'required' ?>></div>
      <?php if (!$isEdit): ?><div><label for="password_confirm">Confirmer *</label><input type="password" id="password_confirm" name="password_confirm" required autocomplete="new-password"></div><?php endif; ?>
    </div>
    <div class="form-actions">
      <button type="submit" class="btn btn-primary"><?= $isEdit ? 'Enregistrer' : 'Créer le compte' ?></button>
      <a class="btn btn-ghost" href="<?= e($isEdit ? url('user_show', ['id' => $target->getId()]) : url('users')) ?>">Annuler</a>
    </div>
  </form>
</div>

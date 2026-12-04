<?php
$old = $old ?? [];
$type = ($old['account_type'] ?? '') === 'specialiste' ? 'specialiste' : 'agriculteur';
$nomComplet = $old['nom_complet'] ?? trim(($old['prenom'] ?? '') . ' ' . ($old['nom'] ?? ''));
?>
<div class="lp-auth">
  <?php require __DIR__ . '/../partials/auth-side.php'; ?>
  <section class="lp-auth-main lp-bg">
    <div class="lp-auth-box">
      <h1>Créez votre compte</h1>
      <p class="sub">Dites-nous qui vous êtes et nous vous préparerons un espace de travail adapté.</p>
      <?php if (!empty($errors)): ?><div class="alert alert-error"><svg class="ico sm"><use href="#i-alert"/></svg><div><?php foreach ($errors as $er): ?><div><?= e($er) ?></div><?php endforeach; ?></div></div><?php endif; ?>
      <form method="POST" action="<?= e(url('register')) ?>" data-account data-validate novalidate class="<?= $type === 'specialiste' ? 'is-expert' : '' ?>">
        <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
        <fieldset class="lp-roles">
          <legend class="sr-only">Profil</legend>
          <label class="lp-role"><input type="radio" name="account_type" value="agriculteur" <?= $type === 'agriculteur' ? 'checked' : '' ?>>
            <span class="card-r"><span class="r-ico"><svg class="ico"><use href="#i-sprout"/></svg></span><b>Agriculteur</b><small>Gérer les exploitations agricoles, les parcelles, l'irrigation et la santé des cultures.</small></span></label>
          <label class="lp-role"><input type="radio" name="account_type" value="specialiste" <?= $type === 'specialiste' ? 'checked' : '' ?>>
            <span class="card-r"><span class="r-ico"><svg class="ico"><use href="#i-expert"/></svg></span><b>Expert agricole</b><small>Examiner les demandes et conseiller les agriculteurs.</small></span></label>
          <label class="lp-role is-disabled" title="Les comptes administrateur sont créés par un administrateur existant."><input type="radio" name="account_type" value="admin" disabled>
            <span class="card-r"><span class="r-ico"><svg class="ico"><use href="#i-shield"/></svg></span><b>Administrateur</b><small>Créé uniquement par un administrateur existant.</small></span></label>
        </fieldset>
        <div class="lp-note pending-note" style="margin:0 0 6px"><svg class="ico"><use href="#i-clock"/></svg><span>Les comptes experts sont validés par un administrateur avant leur activation. Vous serez notifié dès la validation.</span></div>
        <div class="grid-2">
          <div><label for="nom_complet">Nom complet</label><input type="text" id="nom_complet" name="nom_complet" maxlength="160" value="<?= e($nomComplet) ?>" autocomplete="name"></div>
          <div><label for="gouvernorat">Région</label>
            <select id="gouvernorat" name="gouvernorat"><option value="">Par exemple Nabeul</option>
              <?php foreach (tn_governorates() as $g): ?><option value="<?= e($g) ?>" <?= ($old['gouvernorat'] ?? '') === $g ? 'selected' : '' ?>><?= e($g) ?></option><?php endforeach; ?></select></div>
        </div>
        <label for="email">Courriel</label>
        <input type="email" id="email" name="email" required maxlength="150" value="<?= e($old['email'] ?? '') ?>" autocomplete="email">
        <div class="expert-only">
          <div class="grid-2">
            <div><label for="specialite">Spécialité</label>
              <select id="specialite" name="specialite" data-req><option value="">-- Choisir --</option>
                <?php foreach ($specialites as $s): ?><option value="<?= e($s) ?>" <?= ($old['specialite'] ?? '') === $s ? 'selected' : '' ?>><?= e($s) ?></option><?php endforeach; ?></select></div>
            <div><label for="annees_experience">Années d'expérience</label><input type="number" id="annees_experience" name="annees_experience" min="0" max="60" step="1" data-req value="<?= e($old['annees_experience'] ?? '') ?>"></div>
          </div>
          <label for="zone_gouvernorat">Zone d'intervention</label>
          <select id="zone_gouvernorat" name="zone_gouvernorat"><option value="">Toute la Tunisie</option>
            <?php foreach (tn_governorates() as $g): ?><option value="<?= e($g) ?>" <?= ($old['zone_gouvernorat'] ?? '') === $g ? 'selected' : '' ?>><?= e($g) ?></option><?php endforeach; ?></select>
          <label for="bio">Présentation</label>
          <textarea id="bio" name="bio" rows="3" maxlength="600" placeholder="Votre parcours, vos domaines d'intervention…"><?= e($old['bio'] ?? '') ?></textarea>
        </div>
        <div class="grid-2">
          <div><label for="password">Mot de passe</label><input type="password" id="password" name="password" required minlength="8" autocomplete="new-password"></div>
          <div><label for="password_confirm">Confirmer le mot de passe</label><input type="password" id="password_confirm" name="password_confirm" required minlength="8" autocomplete="new-password"></div>
        </div>
        <button type="submit" class="lp-btn lp-btn-dark lp-submit" data-submit-label>Créer un compte</button>
      </form>
      <div class="lp-note"><svg class="ico"><use href="#i-flask"/></svg><span>Mot de passe : 8 caractères minimum. Votre nom d'utilisateur est créé automatiquement à partir de votre courriel.</span></div>
      <p class="lp-switch">Vous avez déjà un compte ? <a href="<?= e(url('login')) ?>">Connectez-vous</a></p>
    </div>
  </section>
</div>

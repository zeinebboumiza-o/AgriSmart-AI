<?php
$info = [
    'agriculteur' => ['sprout', 'Agriculteur', 'Gérer les exploitations agricoles, les parcelles, l\'irrigation et la santé des cultures.', 'qu\'agriculteur'],
    'specialiste' => ['expert', 'Expert agricole', 'Examiner les demandes et conseiller les agriculteurs.', 'qu\'expert agricole'],
    'admin' => ['shield', 'Administrateur', 'Superviser les comptes, les exploitations agricoles et l\'activité de la plateforme.', 'qu\'administrateur'],
];
$label = $info[$old['role']][3] ?? $info['agriculteur'][3];
?>
<div class="lp-auth">
  <?php require __DIR__ . '/../partials/auth-side.php'; ?>
  <section class="lp-auth-main lp-bg">
    <div class="lp-auth-box">
      <h1>Bienvenue</h1>
      <p class="sub">Choisissez votre profil, puis connectez-vous à votre espace de travail.</p>
      <?php if (!empty($errors)): ?><div class="alert alert-error"><svg class="ico sm"><use href="#i-alert"/></svg><div><?php foreach ($errors as $er): ?><div><?= e($er) ?></div><?php endforeach; ?></div></div><?php endif; ?>
      <?php if (($_GET['registered'] ?? '') === 'expert'): ?><div class="alert alert-info"><svg class="ico sm"><use href="#i-clock"/></svg><div>Demande d'inscription expert envoyée. Un administrateur va vérifier votre profil : vous pourrez vous connecter dès sa validation.</div></div>
      <?php elseif (!empty($_GET['registered'])): ?><div class="alert alert-success"><svg class="ico sm"><use href="#i-check-circle"/></svg><div>Compte créé avec succès, vous pouvez vous connecter.</div></div><?php endif; ?>
      <form method="POST" action="<?= e(url('login')) ?>" data-login novalidate>
        <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
        <fieldset class="lp-roles">
          <legend class="sr-only">Profil</legend>
          <?php foreach ($roles as $value => $unused): [$ic, $t, $d, $l] = $info[$value]; ?>
            <label class="lp-role"><input type="radio" name="role" value="<?= e($value) ?>" data-label="<?= e($l) ?>" <?= $old['role'] === $value ? 'checked' : '' ?> required>
              <span class="card-r"><span class="r-ico"><svg class="ico"><use href="#i-<?= e($ic) ?>"/></svg></span><b><?= e($t) ?></b><small><?= e($d) ?></small></span></label>
          <?php endforeach; ?>
        </fieldset>
        <label for="email">Courriel</label>
        <input type="email" id="email" name="email" required autocomplete="email" value="<?= e($old['email']) ?>">
        <label for="password">Mot de passe</label>
        <input type="password" id="password" name="password" required autocomplete="current-password">
        <a class="lp-forgot" href="<?= e(url('forgot')) ?>">Mot de passe oublié ?</a>
        <button type="submit" class="lp-btn lp-btn-dark lp-submit">Se connecter en tant <span data-role-label><?= e($label) ?></span></button>
      </form>
      <div class="lp-note"><svg class="ico"><use href="#i-shield"/></svg><span>Le profil choisi est vérifié : il doit correspondre au rôle de votre compte. Chaque profil accède uniquement à son propre espace de travail.</span></div>
      <p class="lp-switch">Vous n'avez pas de compte AgriSmart AI ? <a href="<?= e(url('register')) ?>">Créez un compte</a></p>
    </div>
  </section>
</div>

<?php /** Attend : $old, $errors, $specialites, $govs, $exists, $csrfToken */ ?>
<?php if (!$exists): ?><div class="alert alert-info">Complétez votre profil professionnel pour apparaître dans l'annuaire consulté par les agriculteurs.</div><?php endif; ?>
<div class="card form-card">
  <?php if ($errors): ?><div class="alert alert-error"><?php foreach ($errors as $er): ?><div><?= e($er) ?></div><?php endforeach; ?></div><?php endif; ?>
  <form method="POST" data-validate novalidate action="<?= e(url('specialist_profile')) ?>">
    <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
    <div class="grid-2">
      <div><label for="specialite">Spécialité *</label>
        <select id="specialite" name="specialite" required><option value="">-- Choisir --</option>
          <?php foreach ($specialites as $s): ?><option value="<?= e($s) ?>" <?= $old['specialite'] === $s ? 'selected' : '' ?>><?= e($s) ?></option><?php endforeach; ?></select></div>
      <div><label for="annees_experience">Années d'expérience *</label>
        <input type="number" id="annees_experience" name="annees_experience" required min="0" max="60" step="1" value="<?= e($old['annees_experience']) ?>"></div>
      <div><label for="zone_gouvernorat">Zone d'intervention</label>
        <select id="zone_gouvernorat" name="zone_gouvernorat"><option value="">-- Toute la Tunisie --</option>
          <?php foreach ($govs as $g): ?><option value="<?= e($g) ?>" <?= $old['zone_gouvernorat'] === $g ? 'selected' : '' ?>><?= e($g) ?></option><?php endforeach; ?></select></div>
      <div class="check"><label style="margin-top:28px"><input type="checkbox" name="disponible" value="1" <?= $old['disponible'] === '1' ? 'checked' : '' ?>> Disponible pour de nouvelles demandes</label></div>
    </div>
    <label for="bio">Présentation (600 caractères max.)</label>
    <textarea id="bio" name="bio" rows="5" maxlength="600" placeholder="Votre parcours, vos domaines d'intervention…"><?= e($old['bio']) ?></textarea>
    <div class="form-actions"><button type="submit" class="btn btn-primary">Enregistrer</button></div>
  </form>
</div>

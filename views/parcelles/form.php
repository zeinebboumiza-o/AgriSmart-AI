<?php $isEdit = $x !== null; ?>
<div class="card form-card">
  <?php if ($errors): ?><div class="alert alert-error"><?php foreach ($errors as $er): ?><div><?= e($er) ?></div><?php endforeach; ?></div><?php endif; ?>
  <?php if (!$exploitations): ?><div class="alert alert-error">Vous devez d'abord <a href="<?= e(url('exploitation_create')) ?>">créer une exploitation</a> pour y ajouter des parcelles.</div><?php endif; ?>
  <form method="POST" data-validate novalidate action="<?= e($isEdit ? url('parcelle_edit', ['id' => $x->getId()]) : url('parcelle_create')) ?>">
    <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
    <div class="grid-2">
      <div><label for="exploitation_id">Exploitation *</label>
        <select id="exploitation_id" name="exploitation_id" required><option value="">-- Choisir --</option>
          <?php foreach ($exploitations as $ex): ?><option value="<?= (int) $ex['id'] ?>" <?= (string) $old['exploitation_id'] === (string) $ex['id'] ? 'selected' : '' ?>><?= e($ex['nom']) ?></option><?php endforeach; ?></select></div>
      <div><label for="nom">Nom de la parcelle *</label><input type="text" id="nom" name="nom" required minlength="2" maxlength="120" placeholder="ex. Oliviers Nord" value="<?= e($old['nom']) ?>"></div>
      <div><label for="surface_ha">Surface (ha) *</label><input type="text" inputmode="decimal" id="surface_ha" name="surface_ha" required placeholder="ex. 4.5" value="<?= e($old['surface_ha']) ?>"></div>
      <div><label for="statut">Statut *</label><select id="statut" name="statut" required><?php $opts = Parcelle::STATUTS; $sel = $old['statut']; require __DIR__ . '/../partials/m2_select.php'; ?></select></div>
      <div><label for="type_sol">Type de sol *</label><select id="type_sol" name="type_sol" required><?php $opts = Parcelle::TYPES_SOL; $sel = $old['type_sol']; require __DIR__ . '/../partials/m2_select.php'; ?></select></div>
      <div><label for="source_eau">Source d'eau *</label><select id="source_eau" name="source_eau" required><?php $opts = Parcelle::SOURCES_EAU; $sel = $old['source_eau']; require __DIR__ . '/../partials/m2_select.php'; ?></select></div>
      <div><label for="methode_irrigation">Méthode d'irrigation *</label><select id="methode_irrigation" name="methode_irrigation" required><?php $opts = Parcelle::METHODES; $sel = $old['methode_irrigation']; require __DIR__ . '/../partials/m2_select.php'; ?></select></div>
      <div class="grid-2">
        <div><label for="latitude">Latitude</label><input type="text" inputmode="decimal" id="latitude" name="latitude" placeholder="34.7432" value="<?= e($old['latitude']) ?>"></div>
        <div><label for="longitude">Longitude</label><input type="text" inputmode="decimal" id="longitude" name="longitude" placeholder="10.5310" value="<?= e($old['longitude']) ?>"></div>
      </div>
    </div>
    <div class="form-actions">
      <button type="submit" class="btn btn-primary"><?= $isEdit ? 'Enregistrer' : 'Ajouter la parcelle' ?></button>
      <a class="btn btn-ghost" href="<?= e($isEdit ? url('parcelle_show', ['id' => $x->getId()]) : url('parcelles')) ?>">Annuler</a>
    </div>
  </form>
</div>

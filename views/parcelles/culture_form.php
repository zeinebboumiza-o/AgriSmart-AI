<?php $isEdit = $pc !== null; $pid = $parcelle->getId(); ?>
<div class="card form-card">
  <p class="muted">Parcelle <b><?= e($parcelle->getNom()) ?></b> · <?= e(num_fr($parcelle->getSurfaceHa(), 2)) ?> ha</p>
  <?php if ($errors): ?><div class="alert alert-error"><?php foreach ($errors as $er): ?><div><?= e($er) ?></div><?php endforeach; ?></div><?php endif; ?>
  <form method="POST" data-validate novalidate action="<?= e($isEdit ? url('parcelle_culture_edit', ['id' => $pc->getId()]) : url('parcelle_culture_add', ['parcelle' => $pid])) ?>">
    <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
    <div class="grid-2">
      <div><label for="culture_id">Culture *</label>
        <select id="culture_id" name="culture_id" required><option value="">-- Choisir --</option>
          <?php foreach ($cultures as $c): ?><option value="<?= (int) $c->getId() ?>" <?= (string) $old['culture_id'] === (string) $c->getId() ? 'selected' : '' ?>><?= e($c->getNom()) ?> (<?= e($c->getCategorieLabel()) ?>)</option><?php endforeach; ?></select></div>
      <div><label for="surface_ha">Surface cultivée (ha) *</label><input type="text" inputmode="decimal" id="surface_ha" name="surface_ha" required value="<?= e($old['surface_ha']) ?>"></div>
      <div><label for="date_semis">Date de semis / plantation *</label><input type="date" id="date_semis" name="date_semis" required value="<?= e($old['date_semis']) ?>"></div>
      <div><label for="date_recolte_prevue">Récolte prévue</label><input type="date" id="date_recolte_prevue" name="date_recolte_prevue" value="<?= e($old['date_recolte_prevue']) ?>"></div>
      <div><label for="stade">Stade *</label><select id="stade" name="stade"><?php $opts = ParcelleCulture::STADES; $sel = $old['stade']; require __DIR__ . '/../partials/m2_select.php'; ?></select></div>
      <div><label for="statut">Statut *</label><select id="statut" name="statut"><?php $opts = ParcelleCulture::STATUTS; $sel = $old['statut']; require __DIR__ . '/../partials/m2_select.php'; ?></select></div>
    </div>
    <div class="form-actions">
      <button type="submit" class="btn btn-primary"><?= $isEdit ? 'Enregistrer' : 'Associer la culture' ?></button>
      <a class="btn btn-ghost" href="<?= e(url('parcelle_show', ['id' => $pid])) ?>">Annuler</a>
    </div>
  </form>
</div>

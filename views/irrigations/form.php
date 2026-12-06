<?php $isEdit = $x !== null; ?>
<div class="card form-card">
  <?php if ($errors): ?><div class="alert alert-error"><?php foreach ($errors as $er): ?><div><?= e($er) ?></div><?php endforeach; ?></div><?php endif; ?>
  <?php if (!$parcelles): ?><div class="alert alert-error">Aucune parcelle disponible. <a href="<?= e(url('parcelle_create')) ?>">Créez d'abord une parcelle</a>.</div><?php endif; ?>
  <form method="POST" data-validate novalidate action="<?= e($isEdit ? url('irrigation_edit', ['id' => $x->getId()]) : url('irrigation_create')) ?>">
    <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
    <div class="grid-2">
      <div><label for="parcelle_id">Parcelle *</label>
        <select id="parcelle_id" name="parcelle_id" required><option value="">-- Choisir --</option>
          <?php foreach ($parcelles as $p): ?><option value="<?= (int) $p['id'] ?>" <?= (string) $old['parcelle_id'] === (string) $p['id'] ? 'selected' : '' ?>><?= e($p['nom']) ?></option><?php endforeach; ?></select></div>
      <div><label for="parcelle_culture_id">Culture concernée</label>
        <select id="parcelle_culture_id" name="parcelle_culture_id"><option value="">-- Toute la parcelle --</option>
          <?php foreach ($cultures as $c): ?><option value="<?= (int) $c['id'] ?>" data-parcelle="<?= (int) $c['parcelle_id'] ?>" <?= (string) $old['parcelle_culture_id'] === (string) $c['id'] ? 'selected' : '' ?>><?= e($c['nom']) ?> (parcelle #<?= (int) $c['parcelle_id'] ?>)</option><?php endforeach; ?></select>
        <p class="hint">Doit être installée sur la parcelle choisie.</p></div>
      <div><label for="date_irrigation">Date *</label><input type="date" id="date_irrigation" name="date_irrigation" required value="<?= e($old['date_irrigation']) ?>"></div>
      <div><label for="type">Type *</label><select id="type" name="type" required><?php $opts = Irrigation::TYPES; $sel = $old['type']; require __DIR__ . '/../partials/m2_select.php'; ?></select></div>
      <div><label for="volume_m3">Volume (m³) *</label><input type="text" inputmode="decimal" id="volume_m3" name="volume_m3" required value="<?= e($old['volume_m3']) ?>"></div>
      <div><label for="duree_min">Durée (minutes)</label><input type="text" inputmode="numeric" id="duree_min" name="duree_min" value="<?= e($old['duree_min']) ?>"></div>
      <div><label for="methode">Méthode *</label><select id="methode" name="methode" required><?php $opts = Irrigation::METHODES; $sel = $old['methode']; require __DIR__ . '/../partials/m2_select.php'; ?></select></div>
      <div><label for="cout_dt">Coût (DT)</label><input type="text" inputmode="decimal" id="cout_dt" name="cout_dt" value="<?= e($old['cout_dt']) ?>">
        <p class="hint">Laissez vide pour calculer avec le tarif de l'eau (<?= e(num_fr($prixEau, 3)) ?> DT/m³).</p></div>
    </div>
    <label for="notes">Notes</label><input type="text" id="notes" name="notes" maxlength="255" value="<?= e($old['notes']) ?>">
    <div class="form-actions">
      <button type="submit" class="btn btn-primary"><?= $isEdit ? 'Enregistrer' : 'Enregistrer l\'irrigation' ?></button>
      <a class="btn btn-ghost" href="<?= e(url('irrigations')) ?>">Annuler</a>
    </div>
  </form>
</div>

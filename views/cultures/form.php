<?php $isEdit = $x !== null; ?>
<div class="card form-card">
  <?php if ($errors): ?><div class="alert alert-error"><?php foreach ($errors as $er): ?><div><?= e($er) ?></div><?php endforeach; ?></div><?php endif; ?>
  <form method="POST" data-validate novalidate action="<?= e($isEdit ? url('culture_edit', ['id' => $x->getId()]) : url('culture_create')) ?>">
    <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
    <div class="grid-2">
      <div><label for="nom">Nom *</label><input type="text" id="nom" name="nom" required minlength="2" maxlength="80" value="<?= e($old['nom']) ?>"></div>
      <div><label for="categorie">Catégorie *</label><select id="categorie" name="categorie" required><option value="">-- Choisir --</option><?php $opts = Culture::CATEGORIES; $sel = $old['categorie']; require __DIR__ . '/../partials/m2_select.php'; ?></select></div>
      <div><label for="cycle_jours">Cycle (jours) *</label><input type="text" inputmode="numeric" id="cycle_jours" name="cycle_jours" required value="<?= e($old['cycle_jours']) ?>"></div>
      <div><label for="besoin_eau">Besoin en eau (m³/ha/saison) *</label><input type="text" inputmode="decimal" id="besoin_eau" name="besoin_eau" required value="<?= e($old['besoin_eau']) ?>"></div>
      <div><label for="kc_moyen">Coefficient cultural Kc moyen</label><input type="text" inputmode="decimal" id="kc_moyen" name="kc_moyen" placeholder="ex. 0.85" value="<?= e($old['kc_moyen']) ?>"></div>
      <div><label for="besoin_engrais">Besoin en engrais (DT/ha)</label><input type="text" inputmode="decimal" id="besoin_engrais" name="besoin_engrais" value="<?= e($old['besoin_engrais']) ?>"></div>
    </div>
    <label class="check"><input type="checkbox" name="actif" value="1" <?= $old['actif'] === '1' ? 'checked' : '' ?>> Culture active (proposée aux agriculteurs)</label>
    <div class="form-actions">
      <button type="submit" class="btn btn-primary"><?= $isEdit ? 'Enregistrer' : 'Ajouter la culture' ?></button>
      <a class="btn btn-ghost" href="<?= e(url('cultures_admin')) ?>">Annuler</a>
    </div>
  </form>
</div>

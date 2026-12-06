<?php $isEdit = $x !== null; require __DIR__ . '/_tabs.php'; ?>
<div class="card form-card">
  <?php if ($errors): ?><div class="alert alert-error"><?php foreach ($errors as $er): ?><div><?= e($er) ?></div><?php endforeach; ?></div><?php endif; ?>
  <form method="POST" data-validate novalidate action="<?= e($isEdit ? url('intrant_edit', ['id' => $x->getId()]) : url('intrant_create')) ?>">
    <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
    <div class="grid-2">
      <div><label for="nom_intrant">Nom de l'intrant *</label>
        <input type="text" id="nom_intrant" name="nom_intrant" required minlength="2" maxlength="120" placeholder="ex. Engrais NPK 15-15-15" value="<?= e($old['nom_intrant']) ?>"></div>
      <div><label for="categorie">Catégorie *</label>
        <select id="categorie" name="categorie" required><option value="">-- Choisir --</option>
          <?php foreach (Intrant::CATEGORIES as $k => $lbl): ?><option value="<?= e($k) ?>" <?= $old['categorie'] === $k ? 'selected' : '' ?>><?= e($lbl) ?></option><?php endforeach; ?></select></div>
      <div><label for="unite">Unité de mesure *</label>
        <select id="unite" name="unite" required><option value="">-- Choisir --</option>
          <?php foreach (Intrant::UNITES as $u): ?><option value="<?= e($u) ?>" <?= $old['unite'] === $u ? 'selected' : '' ?>><?= e($u) ?></option><?php endforeach; ?></select>
        <?php if ($isEdit && $x->getNbStocks() > 0): ?><p class="hint">Non modifiable tant que l'intrant est utilisé dans un stock.</p><?php endif; ?></div>
    </div>
    <label for="description">Description</label>
    <textarea id="description" name="description" rows="4" maxlength="1000" placeholder="Composition, fournisseur, conditions de stockage…"><?= e($old['description']) ?></textarea>
    <div class="form-actions">
      <button type="submit" class="btn btn-primary"><?= $isEdit ? 'Enregistrer' : 'Ajouter l\'intrant' ?></button>
      <a class="btn btn-ghost" href="<?= e(url('intrants')) ?>">Annuler</a>
    </div>
  </form>
</div>

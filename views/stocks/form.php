<?php $isEdit = $x !== null; require __DIR__ . '/_tabs.php'; ?>
<div class="card form-card">
  <?php if ($errors): ?><div class="alert alert-error"><?php foreach ($errors as $er): ?><div><?= e($er) ?></div><?php endforeach; ?></div><?php endif; ?>

  <?php if (!$isEdit && (!$exploitations || !$intrants)): ?>
    <div class="alert alert-info"><div>
      <?php if (!$exploitations): ?>Vous n'avez pas encore d'exploitation : <a href="<?= e(url('exploitation_create')) ?>">créez-en une</a> pour y enregistrer un stock.<br><?php endif; ?>
      <?php if (!$intrants): ?>Vous n'avez pas encore d'intrant : <a href="<?= e(url('intrant_create')) ?>">ajoutez-en un</a> avant de créer un stock.<?php endif; ?>
    </div></div>
  <?php endif; ?>

  <form method="POST" data-validate novalidate action="<?= e($isEdit ? url('stock_edit', ['id' => $x->getId()]) : url('stock_create')) ?>">
    <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
    <div class="grid-2">
      <?php if ($isEdit): ?>
        <div><label>Exploitation</label><div class="stk-readonly"><?= e($x->getExploitationNom()) ?></div></div>
        <div><label>Intrant</label><div class="stk-readonly"><?= e($x->getIntrantNom()) ?><small><?= e($x->getCategorieLabel()) ?> · unité : <?= e($x->getUnite()) ?></small></div></div>
      <?php else: ?>
        <div><label for="id_exploitation">Exploitation *</label>
          <select id="id_exploitation" name="id_exploitation" required><option value="">-- Choisir --</option>
            <?php foreach ($exploitations as $ex): ?><option value="<?= (int) $ex['id'] ?>" <?= (string) $old['id_exploitation'] === (string) $ex['id'] ? 'selected' : '' ?>><?= e($ex['nom']) ?></option><?php endforeach; ?></select></div>
        <div><label for="id_intrant">Intrant *</label>
          <select id="id_intrant" name="id_intrant" required><option value="">-- Choisir --</option>
            <?php foreach ($intrants as $in): ?><option value="<?= (int) $in['id_intrant'] ?>" <?= (string) $old['id_intrant'] === (string) $in['id_intrant'] ? 'selected' : '' ?>><?= e($in['nom_intrant']) ?> (<?= e($in['unite']) ?>)</option><?php endforeach; ?></select></div>
      <?php endif; ?>
      <div><label for="quantite_disponible">Quantité disponible<?= $isEdit ? ' (' . e($x->getUnite()) . ')' : '' ?> *</label>
        <input type="text" inputmode="decimal" id="quantite_disponible" name="quantite_disponible" required data-type="number" data-min="0" data-max="999999999.99" placeholder="ex. 120,5" value="<?= e($old['quantite_disponible']) ?>"></div>
      <div><label for="seuil_alerte">Seuil d'alerte<?= $isEdit ? ' (' . e($x->getUnite()) . ')' : '' ?> *</label>
        <input type="text" inputmode="decimal" id="seuil_alerte" name="seuil_alerte" required data-type="number" data-min="0" data-max="999999999.99" placeholder="ex. 20" value="<?= e($old['seuil_alerte']) ?>">
        <p class="hint">Une alerte s'affiche dès que la quantité disponible est inférieure ou égale à ce seuil ; à 0, c'est une rupture.</p></div>
    </div>
    <?php if ($isEdit): ?><p class="muted small">Dernière mise à jour : <?= e(date('d/m/Y à H:i', (int) strtotime($x->getDateMiseAJour()))) ?></p><?php endif; ?>
    <div class="form-actions">
      <button type="submit" class="btn btn-primary"><?= $isEdit ? 'Enregistrer' : 'Enregistrer le stock' ?></button>
      <a class="btn btn-ghost" href="<?= e(url('stocks')) ?>">Annuler</a>
    </div>
  </form>
</div>

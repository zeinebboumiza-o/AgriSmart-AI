<?php
require_once __DIR__ . '/../../Controller/ActiviteController.php';
$c = new ActiviteController();
$id = (int)($_GET['id'] ?? 0);
$row = $c->getOne($id);
if (!$row) { header('Location: listActivite.php'); exit; }
$errors = [];
$data = $row;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $data = $_POST;
    $errors = ActiviteController::valider($_POST);
    if (!$errors) {
        $c->update(Activite::fromArray($_POST), $id);
        header('Location: listActivite.php?msg=modifie');
        exit;
    }
}
$opts = $c->options();
$title = 'Modifier une activité';
$currentPage = 'activite';
include __DIR__ . '/header.php';
?>
<div class="card form-card">
  <form method="post" novalidate>
    <div class="grid-2">
    <div class="field"><label for="type_activite">Type *</label>
  <select id="type_activite" name="type_activite">
    <option value="">-- Choisir --</option>
    <option value="Fertilisation" <?= ($data['type_activite'] ?? '') === 'Fertilisation' ? 'selected' : '' ?>>Fertilisation</option>
    <option value="Irrigation" <?= ($data['type_activite'] ?? '') === 'Irrigation' ? 'selected' : '' ?>>Irrigation</option>
    <option value="Traitement" <?= ($data['type_activite'] ?? '') === 'Traitement' ? 'selected' : '' ?>>Traitement</option>
    <option value="Entretien" <?= ($data['type_activite'] ?? '') === 'Entretien' ? 'selected' : '' ?>>Entretien</option>
  </select>
  <?php if (isset($errors['type_activite'])): ?><span class="field-error"><?= h($errors['type_activite']) ?></span><?php endif; ?>
</div>
<div class="field full"><label for="description">Description</label>
  <textarea id="description" name="description" rows="3"><?= h($data['description'] ?? '') ?></textarea>
  <?php if (isset($errors['description'])): ?><span class="field-error"><?= h($errors['description']) ?></span><?php endif; ?>
</div>
<div class="field"><label for="date_prevue">Date prévue *</label>
  <input type="date" id="date_prevue" name="date_prevue" value="<?= h($data['date_prevue'] ?? '') ?>">
  <?php if (isset($errors['date_prevue'])): ?><span class="field-error"><?= h($errors['date_prevue']) ?></span><?php endif; ?>
</div>
<div class="field"><label for="statut">Statut *</label>
  <select id="statut" name="statut">
    <option value="">-- Choisir --</option>
    <option value="Planifiée" <?= ($data['statut'] ?? '') === 'Planifiée' ? 'selected' : '' ?>>Planifiée</option>
    <option value="En cours" <?= ($data['statut'] ?? '') === 'En cours' ? 'selected' : '' ?>>En cours</option>
    <option value="Terminée" <?= ($data['statut'] ?? '') === 'Terminée' ? 'selected' : '' ?>>Terminée</option>
  </select>
  <?php if (isset($errors['statut'])): ?><span class="field-error"><?= h($errors['statut']) ?></span><?php endif; ?>
</div>
<?php
$pcSel = (string)($data['id_parcelle_culture'] ?? '');
$parcelleSel = '';
foreach ($opts['id_parcelle_culture'] as $o) {
    if ((string)$o['v'] === $pcSel) { $parcelleSel = $o['p']; }
}
$parcelles = array_unique(array_column($opts['id_parcelle_culture'], 'p'));
?>
<div class="field">
  <label for="parcelle_choix">Parcelle *</label>
  <select id="parcelle_choix">
    <option value="">-- Choisir une parcelle --</option>
    <?php foreach ($parcelles as $p): ?>
      <option value="<?= h($p) ?>" <?= $p === $parcelleSel ? 'selected' : '' ?>><?= h($p) ?></option>
    <?php endforeach; ?>
  </select>
</div>
<div class="field">
  <label for="id_parcelle_culture">Culture *</label>
  <select id="id_parcelle_culture" name="id_parcelle_culture">
    <option value="">-- Choisir une culture --</option>
    <?php foreach ($opts['id_parcelle_culture'] as $o): ?>
      <option value="<?= h($o['v']) ?>" data-parcelle="<?= h($o['p']) ?>" <?= (string)$o['v'] === $pcSel ? 'selected' : '' ?>><?= h($o['c']) ?></option>
    <?php endforeach; ?>
  </select>
  <?php if (isset($errors['id_parcelle_culture'])): ?><span class="field-error"><?= h($errors['id_parcelle_culture']) ?></span><?php endif; ?>
</div>
<script>
(function () {
  var p = document.getElementById('parcelle_choix');
  var c = document.getElementById('id_parcelle_culture');
  function filtrer(garder) {
    for (var i = 0; i < c.options.length; i++) {
      var o = c.options[i];
      var ok = o.value === '' || o.dataset.parcelle === p.value;
      o.hidden = !ok;
      o.disabled = !ok;
    }
    if (!garder) { c.value = ''; }
  }
  p.addEventListener('change', function () { filtrer(false); });
  filtrer(true);
})();
</script>
    </div>
    <div class="form-actions"><button class="btn btn-primary" type="submit">Mettre à jour</button><a class="btn btn-ghost" href="listActivite.php">Annuler</a></div>
  </form>
</div>
<?php include __DIR__ . '/footer.php'; ?>

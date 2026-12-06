<?php
require_once __DIR__ . '/../../Controller/RecolteController.php';
$c = new RecolteController();
$id = (int)($_GET['id'] ?? 0);
$row = $c->getOne($id);
if (!$row) { header('Location: listRecolte.php'); exit; }
$errors = [];
$data = $row;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $data = $_POST;
    $errors = RecolteController::valider($_POST);
    if (!$errors) {
        $c->update(Recolte::fromArray($_POST), $id);
        header('Location: listRecolte.php?msg=modifie');
        exit;
    }
}
$opts = $c->options();
$title = 'Modifier une récolte';
$currentPage = 'recolte';
include __DIR__ . '/header.php';
?>
<div class="card form-card">
  <form method="post" novalidate>
    <div class="grid-2">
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

<div class="field"><label for="id_activite">Activité de récolte (optionnel)</label>
  <select id="id_activite" name="id_activite">
    <option value="">-- Choisir --</option>
    <?php foreach ($opts['id_activite'] as $o): ?>
      <option value="<?= h($o['v']) ?>" <?= ((string)($data['id_activite'] ?? '') === (string)$o['v']) ? 'selected' : '' ?>><?= h($o['l']) ?></option>
    <?php endforeach; ?>
  </select>
  <?php if (isset($errors['id_activite'])): ?><span class="field-error"><?= h($errors['id_activite']) ?></span><?php endif; ?>
</div>
<div class="field"><label for="date_recolte">Date de récolte *</label>
  <input type="date" id="date_recolte" name="date_recolte" value="<?= h($data['date_recolte'] ?? '') ?>">
  <?php if (isset($errors['date_recolte'])): ?><span class="field-error"><?= h($errors['date_recolte']) ?></span><?php endif; ?>
</div>
<div class="field"><label for="quantite">Quantité récoltée *</label>
  <input type="number" step="any" min="0" id="quantite" name="quantite" value="<?= h($data['quantite'] ?? '') ?>">
  <?php if (isset($errors['quantite'])): ?><span class="field-error"><?= h($errors['quantite']) ?></span><?php endif; ?>
</div>
<div class="field"><label for="unite">Unité *</label>
  <select id="unite" name="unite">
    <option value="">-- Choisir --</option>
    <option value="kg" <?= ($data['unite'] ?? '') === 'kg' ? 'selected' : '' ?>>kg</option>
    <option value="tonne" <?= ($data['unite'] ?? '') === 'tonne' ? 'selected' : '' ?>>tonne</option>
    <option value="caisse" <?= ($data['unite'] ?? '') === 'caisse' ? 'selected' : '' ?>>caisse</option>
  </select>
  <?php if (isset($errors['unite'])): ?><span class="field-error"><?= h($errors['unite']) ?></span><?php endif; ?>
</div>
<div class="field"><label for="qualite">Qualité *</label>
  <select id="qualite" name="qualite">
    <option value="">-- Choisir --</option>
    <option value="Excellente" <?= ($data['qualite'] ?? '') === 'Excellente' ? 'selected' : '' ?>>Excellente</option>
    <option value="Bonne" <?= ($data['qualite'] ?? '') === 'Bonne' ? 'selected' : '' ?>>Bonne</option>
    <option value="Moyenne" <?= ($data['qualite'] ?? '') === 'Moyenne' ? 'selected' : '' ?>>Moyenne</option>
  </select>
  <?php if (isset($errors['qualite'])): ?><span class="field-error"><?= h($errors['qualite']) ?></span><?php endif; ?>
</div>
    </div>
    <div class="form-actions"><button class="btn btn-primary" type="submit">Mettre à jour</button><a class="btn btn-ghost" href="listRecolte.php">Annuler</a></div>
  </form>
</div>
<?php include __DIR__ . '/footer.php'; ?>

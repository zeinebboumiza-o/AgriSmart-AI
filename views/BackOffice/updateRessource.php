<?php
require_once __DIR__ . '/../../Controller/RessourceController.php';
$c = new RessourceController();
$id = (int)($_GET['id'] ?? 0);
$row = $c->getOne($id);
if (!$row) { header('Location: listRessource.php'); exit; }
$errors = [];
$data = $row;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $data = $_POST;
    $errors = RessourceController::valider($_POST);
    if (!$errors) {
        $c->update(Ressource::fromArray($_POST), $id);
        header('Location: listRessource.php?msg=modifie');
        exit;
    }
}
$opts = $c->options();
$title = 'Modifier une ressource';
$currentPage = 'ressource';
include __DIR__ . '/header.php';
?>
<div class="card form-card">
  <form method="post" novalidate>
    <div class="grid-2">
    <div class="field"><label for="id_activite">Activité *</label>
  <select id="id_activite" name="id_activite">
    <option value="">-- Choisir --</option>
    <?php foreach ($opts['id_activite'] as $o): ?>
      <option value="<?= h($o['v']) ?>" <?= ((string)($data['id_activite'] ?? '') === (string)$o['v']) ? 'selected' : '' ?>><?= h($o['l']) ?></option>
    <?php endforeach; ?>
  </select>
  <?php if (isset($errors['id_activite'])): ?><span class="field-error"><?= h($errors['id_activite']) ?></span><?php endif; ?>
</div>
<div class="field"><label for="nom">Nom de la ressource *</label>
  <input type="text" id="nom" name="nom" value="<?= h($data['nom'] ?? '') ?>">
  <?php if (isset($errors['nom'])): ?><span class="field-error"><?= h($errors['nom']) ?></span><?php endif; ?>
</div>
<div class="field"><label for="type_ressource">Type *</label>
  <select id="type_ressource" name="type_ressource">
    <option value="">-- Choisir --</option>
    <option value="Engrais" <?= ($data['type_ressource'] ?? '') === 'Engrais' ? 'selected' : '' ?>>Engrais</option>
    <option value="Semence" <?= ($data['type_ressource'] ?? '') === 'Semence' ? 'selected' : '' ?>>Semence</option>
    <option value="Produit agricole" <?= ($data['type_ressource'] ?? '') === 'Produit agricole' ? 'selected' : '' ?>>Produit agricole</option>
  </select>
  <?php if (isset($errors['type_ressource'])): ?><span class="field-error"><?= h($errors['type_ressource']) ?></span><?php endif; ?>
</div>
<div class="field"><label for="quantite_necessaire">Quantité nécessaire *</label>
  <input type="number" step="any" min="0" id="quantite_necessaire" name="quantite_necessaire" value="<?= h($data['quantite_necessaire'] ?? '') ?>">
  <?php if (isset($errors['quantite_necessaire'])): ?><span class="field-error"><?= h($errors['quantite_necessaire']) ?></span><?php endif; ?>
</div>
<div class="field"><label for="unite">Unité *</label>
  <select id="unite" name="unite">
    <option value="">-- Choisir --</option>
    <option value="kg" <?= ($data['unite'] ?? '') === 'kg' ? 'selected' : '' ?>>kg</option>
    <option value="L" <?= ($data['unite'] ?? '') === 'L' ? 'selected' : '' ?>>L</option>
    <option value="sac" <?= ($data['unite'] ?? '') === 'sac' ? 'selected' : '' ?>>sac</option>
    <option value="unité" <?= ($data['unite'] ?? '') === 'unité' ? 'selected' : '' ?>>unité</option>
  </select>
  <?php if (isset($errors['unite'])): ?><span class="field-error"><?= h($errors['unite']) ?></span><?php endif; ?>
</div>
<div class="field"><label for="id_produit">Réf. produit (module Intrants, optionnel)</label>
  <input type="number" step="any" min="0" id="id_produit" name="id_produit" value="<?= h($data['id_produit'] ?? '') ?>">
  <?php if (isset($errors['id_produit'])): ?><span class="field-error"><?= h($errors['id_produit']) ?></span><?php endif; ?>
</div>
    </div>
    <div class="form-actions"><button class="btn btn-primary" type="submit">Mettre à jour</button><a class="btn btn-ghost" href="listRessource.php">Annuler</a></div>
  </form>
</div>
<?php include __DIR__ . '/footer.php'; ?>

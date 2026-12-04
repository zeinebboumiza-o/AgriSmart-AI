<?php
$modif = $obs !== null;
$err = fn(string $k) => isset($erreurs[$k]) ? '<span class="field-error">' . e($erreurs[$k]) . '</span>' : '';
$cls = fn(string $k) => isset($erreurs[$k]) ? ' class="invalid"' : '';
?>
<script src="<?= e(asset('js/sante.js')) ?>" defer></script>
<div class="card form-card">
  <?php if ($erreurs): ?><div class="alert alert-error"><div><b>Le formulaire contient <?= count($erreurs) ?> erreur<?= count($erreurs) > 1 ? 's' : '' ?> :</b>
    <?php foreach ($erreurs as $m): ?><div>• <?= e($m) ?></div><?php endforeach; ?></div></div><?php endif; ?>

  <?php if (!$cultures): ?>
    <div class="alert alert-warn"><?= $avecAgriculteur ? 'Aucune culture' : 'Vous n\'avez aucune culture' ?> <b>en cours</b>. Une observation se rattache toujours à une culture en place sur une de vos parcelles.</div>
    <a class="btn btn-ghost" href="<?= e($annulerUrl) ?>">Retour</a>
  <?php else: ?>
  <form method="POST" enctype="multipart/form-data" data-validate data-observation novalidate
        action="<?= e($formAction) ?>">
    <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
    <input type="hidden" name="MAX_FILE_SIZE" value="<?= (int) $photoMax ?>">
    <div class="grid-2">
      <div><label for="parcelle_culture_id">Culture concernée *</label>
        <select id="parcelle_culture_id" name="parcelle_culture_id" required<?= $cls('parcelle_culture_id') ?>>
          <option value="">-- Choisir une culture --</option>
          <?php foreach ($cultures as $id => $c): ?>
            <option value="<?= (int) $id ?>" data-semis="<?= e($c['date_semis']) ?>" <?= (string) $old['parcelle_culture_id'] === (string) $id ? 'selected' : '' ?>>
              <?= e(($avecAgriculteur ? full_name($c['agri_prenom'], $c['agri_nom'], $c['agri_username']) . ' : ' : '') . $c['culture'] . ' · ' . $c['parcelle'] . ' (' . $c['exploitation'] . ')') ?></option>
          <?php endforeach; ?>
        </select><?= $err('parcelle_culture_id') ?>
        <p class="hint"><?= $avecAgriculteur ? 'Cultures en cours des agriculteurs : l\'observation appartiendra à l\'agriculteur concerné.' : 'Seules vos cultures en cours sont proposées.' ?></p></div>
      <div><label for="date_observation">Date de l'observation *</label>
        <input type="date" id="date_observation" name="date_observation" required max="<?= e(date('Y-m-d')) ?>" value="<?= e($old['date_observation']) ?>"<?= $cls('date_observation') ?>><?= $err('date_observation') ?>
        <p class="hint">Ni dans le futur, ni avant le semis de la culture.</p></div>
    </div>

    <div class="sym-group<?= isset($erreurs['symptomes']) ? ' invalid' : '' ?>" data-symptomes>
      <label>Symptômes observés * <span class="muted small">(au moins un)</span></label>
      <div class="sym-grid">
        <?php foreach ($symptomesListe as $code => $libelle): ?>
          <label class="check"><input type="checkbox" name="symptomes[]" value="<?= e($code) ?>" <?= in_array($code, $old['symptomes'], true) ? 'checked' : '' ?>> <?= e($libelle) ?></label>
        <?php endforeach; ?>
      </div><?= $err('symptomes') ?>
    </div>

    <div class="field"><label for="description">Description * <span class="counter" data-counter-for="description"></span></label>
    <textarea id="description" name="description" rows="5" required minlength="10" maxlength="1000" data-counter
              placeholder="Où, depuis quand, quelle proportion des plants est touchée…"<?= $cls('description') ?>><?= e($old['description']) ?></textarea><?= $err('description') ?></div>

    <div class="field"><label for="photo">Photo (facultative)</label>
    <input type="file" id="photo" name="photo" accept="image/jpeg,image/png,image/webp" data-max="<?= (int) $photoMax ?>"<?= $cls('photo') ?>><?= $err('photo') ?></div>
    <p class="hint">JPG, PNG ou WEBP, 2 Mo maximum.<?= $erreurs ? ' En cas d\'erreur, sélectionnez à nouveau la photo.' : '' ?></p>
    <?php if ($modif && $obs['photo']): ?>
      <div style="display:flex;gap:12px;align-items:center;margin-top:8px">
        <img class="obs-photo-sm" src="<?= e(url('observation_photo', ['id' => $obs['id']])) ?>" alt="Photo actuelle">
        <label class="check"><input type="checkbox" name="retirer_photo" value="1"> Retirer la photo actuelle</label>
      </div>
    <?php endif; ?>

    <div class="form-actions">
      <button type="submit" class="btn btn-primary"><?= $modif ? 'Enregistrer les modifications' : 'Enregistrer l\'observation' ?></button>
      <a class="btn btn-ghost" href="<?= e($annulerUrl) ?>">Annuler</a>
    </div>
  </form>
  <?php endif; ?>
</div>
